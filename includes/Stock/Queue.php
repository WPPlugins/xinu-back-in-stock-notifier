<?php
/**
 * Stock detection, scheduling and delivery.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Stock;

use Sitetrail\BISN\Email\BackInStock;
use Sitetrail\BISN\Frontend\Form;
use Sitetrail\BISN\Install;
use Sitetrail\BISN\Plugin;
use Sitetrail\BISN\Repository;
use Sitetrail\BISN\Settings;

defined( 'ABSPATH' ) || exit;

/** Stock detection, scheduling and delivery. */
final class Queue {
	const GROUP   = 'sitetrail-bisn';
	const PRODUCT = 'sitetrail_bisn_queue_product';
	const BATCH   = 'sitetrail_bisn_send_batch';
	const DAILY   = 'sitetrail_bisn_daily';
	const LEASE   = 15 * MINUTE_IN_SECONDS;

	/** Register stock hooks and background callbacks. */
	public static function register(): void {
		add_action( 'woocommerce_product_set_stock_status', array( self::class, 'restock' ), 10, 2 );
		add_action( 'woocommerce_variation_set_stock_status', array( self::class, 'restock' ), 10, 2 );
		add_action( self::PRODUCT, array( self::class, 'queue_product' ) );
		add_action( self::BATCH, array( self::class, 'send_batch' ) );
		add_action( self::DAILY, array( self::class, 'daily' ) );
		add_action( 'before_delete_post', array( self::class, 'deleted' ), 10, 2 );
	}

	/**
	 * Queue only genuine transitions to stock.
	 *
	 * @param int    $id ID of the WooCommerce product or variation.
	 * @param string $status Product stock or waitlist status.
	 */
	public static function restock( $id, $status ): void {
		if ( 'instock' === $status ) {
			self::enqueue( (int) $id );
		}
	}

	/**
	 * Schedule work for waiting products and deduplicate by exact product args.
	 *
	 * @param int $id ID of the WooCommerce product or variation.
	 */
	public static function enqueue( int $id ): void {
		if ( ! $id || ! Plugin::active() || ! function_exists( 'as_enqueue_async_action' ) || ! Install::ensure() || ! Repository::has_waiting( $id ) ) {
			return;
		}
		$args = array( $id );
		if ( ! self::pending( self::PRODUCT, $args ) ) {
			// The scheduler's unique flag may consider only hook and group.
			as_enqueue_async_action( self::PRODUCT, $args, self::GROUP );
		}
	}

	/**
	 * Check pending actions. A currently running action is allowed a successor.
	 *
	 * @param string $hook Action Scheduler hook name.
	 * @param array  $args Action Scheduler arguments.
	 * @return bool
	 */
	private static function pending( string $hook, array $args ): bool {
		return (bool) as_get_scheduled_actions(
			array(
				'hook'     => $hook,
				'group'    => self::GROUP,
				'args'     => $args,
				'status'   => 'pending',
				'per_page' => 1,
			),
			'ids'
		);
	}

	/**
	 * Only published, purchasable stock can receive alerts.
	 *
	 * @param \WC_Product|false|null $product WooCommerce product, when available.
	 * @return bool
	 */
	public static function in_stock( $product ): bool {
		if ( ! $product instanceof \WC_Product || ! Form::published( $product ) || 'instock' !== $product->get_stock_status() ) {
			return false;
		}
		if ( $product->is_type( 'variation' ) && (int) $product->get_stock_managed_by_id() === (int) $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			return $parent && 'instock' === $parent->get_stock_status();
		}
		return true;
	}

	/**
	 * Queue a product and any in-stock children whose stock it manages.
	 *
	 * @param int $id ID of the WooCommerce product or variation.
	 */
	public static function queue_product( $id ): void {
		if ( ! Plugin::active() || ! Install::ensure() ) {
			return;
		}
		$product = wc_get_product( $id );
		if ( ! self::in_stock( $product ) ) {
			return;
		}
		$queued = 0;
		if ( Form::supported( $product ) ) {
			$queued = Repository::queue( (int) $id );
		}
		if ( $product->is_type( 'variable' ) && $product->managing_stock() ) {
			$cursor = 0;
			do {
				$children = Repository::waiting_products( $cursor, (int) $id );
				foreach ( $children as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( self::in_stock( $child ) && (int) $child->get_stock_managed_by_id() === (int) $id ) {
						$queued += Repository::queue( $child_id );
					}
					$cursor = $child_id;
				}
				$more = count( $children ) === 200;
			} while ( $more );
		}
		if ( $queued ) {
			self::schedule_batch( (int) Settings::get( 'batch_delay' ) );
		}
	}

	/**
	 * Schedule a bounded send without relying on a running job's uniqueness.
	 *
	 * @param int $seconds Delay before the batch may run.
	 */
	public static function schedule_batch( int $seconds ): void {
		if ( function_exists( 'as_schedule_single_action' ) && ! self::pending( self::BATCH, array() ) ) {
			as_schedule_single_action( time() + $seconds, self::BATCH, array(), self::GROUP );
		}
	}

	/**
	 * Queue one waiting row without resending already completed entries.
	 *
	 * @param object $row Stored waitlist entry.
	 * @return bool
	 */
	public static function queue_entry( object $row ): bool {
		$product = wc_get_product( $row->product_id );
		if ( ! Plugin::active() || ! self::in_stock( $product ) || ! Form::supported( $product ) ) {
			return false;
		}
		if ( ! Repository::queue( (int) $row->product_id, (int) $row->id ) ) {
			return false;
		}
		self::schedule_batch( 0 );
		return true;
	}

	/** Process only the rows claimed by this worker. */
	public static function send_batch(): void {
		if ( ! Plugin::active() || ! Install::ensure() ) {
			return;
		}
		$email = WC()->mailer()->get_emails()['Sitetrail_BISN_Back_In_Stock'] ?? null;
		$token = wp_generate_uuid4();
		$limit = max( 5, min( 100, (int) Settings::get( 'batch_size' ) ) );
		foreach ( Repository::claim( $token, $limit ) as $row ) {
			$product = wc_get_product( $row->product_id );
			if ( ! $product ) {
				Repository::remove_claim( $row, $token );
				continue;
			}
			if ( ! Form::supported( $product ) ) {
				Repository::finish( $row, $token, 'failed' );
				continue;
			}
			if ( ! self::in_stock( $product ) || ! $email instanceof BackInStock || ! $email->is_enabled() ) {
				Repository::finish( $row, $token, 'waiting' );
				continue;
			}
			if ( ! Repository::begin_dispatch( (int) $row->id, $token ) ) {
				continue;
			}
			try {
				$sent = $email->trigger( (int) $row->id );
			} catch ( \Throwable $exception ) {
				// The transport may already have accepted the message.
				Repository::finish( $row, $token, 'failed', true );
				continue;
			}
			Repository::finish( $row, $token, $sent ? 'sent' : ( (int) $row->attempts < 2 ? 'queued' : 'failed' ) );
		}
		if ( Repository::has_queue() ) {
			self::schedule_batch( MINUTE_IN_SECONDS );
		}
	}

	/** Clean expired entries and find stock changes missed by normal hooks. */
	public static function daily(): void {
		if ( Plugin::handoff_active() || ! Install::ensure() ) {
			return;
		}
		Repository::cleanup();
		if ( ! Plugin::active() ) {
			return;
		}
		Repository::recover( self::LEASE );
		$cursor = 0;
		do {
			$products = Repository::waiting_products( $cursor );
			foreach ( $products as $id ) {
				self::queue_product( $id );
				$cursor = $id;
			}
			$more = count( $products ) === 200;
		} while ( $more );
		if ( Repository::has_queue() ) {
			self::schedule_batch( 0 );
		}
	}

	/**
	 * Honour permanent product and variation deletion.
	 *
	 * @param int      $id ID of the WooCommerce product or variation.
	 * @param \WP_Post $post WordPress product or variation post.
	 */
	public static function deleted( $id, \WP_Post $post ): void {
		if ( in_array( $post->post_type, array( 'product', 'product_variation' ), true ) && (int) get_option( Install::OPTION ) === Install::VERSION ) {
			Repository::remove_product( (int) $id );
		}
	}
}
