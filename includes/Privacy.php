<?php
/**
 * WordPress privacy export, erasure and policy text.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN;

defined( 'ABSPATH' ) || exit;

/** WordPress privacy export, erasure and policy text. */
final class Privacy {
	/** Register the WordPress and WooCommerce callbacks for this module. */
	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'policy' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'eraser' ) );
	}

	/** Suggest privacy policy wording and the store’s current retention periods. */
	public static function policy(): void {
		$waiting_days = (int) Settings::get( 'waiting_max_days' );
		/* translators: %s: number of days. */
		$waiting = $waiting_days ? sprintf( __( 'Waiting requests expire after %s days.', 'xinu-back-in-stock-notifier' ), number_format_i18n( $waiting_days ) ) : __( 'Waiting requests do not expire.', 'xinu-back-in-stock-notifier' );
		/* translators: 1: days to retain unconfirmed requests, 2: days to retain sent and failed alerts. */
		$retention = sprintf( __( 'Unconfirmed requests expire after %1$s days. Sent and failed alerts are kept for %2$s days.', 'xinu-back-in-stock-notifier' ), number_format_i18n( Settings::get( 'pending_expiry_days' ) ), number_format_i18n( Settings::get( 'retention_days' ) ) );
		$policy    = __( 'When you request a stock alert, we store your email address, the selected item, your language, when you signed up, and when you consented or confirmed if applicable. We also link the signup to your account when you use your account email while signed in. We use this information with your consent to deliver the requested alert through our store’s email provider. Use the unsubscribe link to remove your alert or contact us to request access to or erasure of your data.', 'xinu-back-in-stock-notifier' );
		wp_add_privacy_policy_content(
			__( 'Back in Stock Notifier for WooCommerce', 'xinu-back-in-stock-notifier' ),
			wpautop( esc_html( $policy . "\n\n" . $retention . ' ' . $waiting ) )
		);
	}

	/**
	 * Register the waitlist with the WordPress personal data exporter.
	 *
	 * @param array $exporters WordPress personal data exporters.
	 * @return array
	 */
	public static function exporter( array $exporters ): array {
		$exporters['sitetrail-bisn'] = array(
			'exporter_friendly_name' => __( 'Stock alerts', 'xinu-back-in-stock-notifier' ),
			'callback'               => array( self::class, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register the waitlist with the WordPress personal data eraser.
	 *
	 * @param array $erasers WordPress personal data erasers.
	 * @return array
	 */
	public static function eraser( array $erasers ): array {
		$erasers['sitetrail-bisn'] = array(
			'eraser_friendly_name' => __( 'Stock alerts', 'xinu-back-in-stock-notifier' ),
			'callback'             => array( self::class, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export the waitlist entries matching the selected request or list filters.
	 *
	 * @param string $email Subscriber email address.
	 * @param int    $page Privacy export page number.
	 * @return array
	 */
	public static function export( string $email, int $page = 1 ): array {
		$rows = Install::ensure() ? Repository::by_email( strtolower( $email ), 50, ( max( 1, $page ) - 1 ) * 50 ) : array();
		$data = array();
		foreach ( $rows as $row ) {
			$product = wc_get_product( $row->product_id );
			$data[]  = array(
				'group_id'    => 'sitetrail-bisn',
				'group_label' => __( 'Stock alerts', 'xinu-back-in-stock-notifier' ),
				'item_id'     => 'sitetrail-bisn-' . $row->id,
				'data'        => array(
					array(
						'name'  => __( 'Product', 'xinu-back-in-stock-notifier' ),
						'value' => $product ? $product->get_name() : $row->product_id,
					),
					array(
						'name'  => __( 'Email', 'xinu-back-in-stock-notifier' ),
						'value' => $row->email,
					),
					array(
						'name'  => __( 'Status', 'xinu-back-in-stock-notifier' ),
						'value' => $row->status,
					),
					array(
						'name'  => __( 'Language', 'xinu-back-in-stock-notifier' ),
						'value' => $row->locale,
					),
					array(
						'name'  => __( 'Consent (UTC)', 'xinu-back-in-stock-notifier' ),
						'value' => $row->consent_at ?? '',
					),
					array(
						'name'  => __( 'Confirmed (UTC)', 'xinu-back-in-stock-notifier' ),
						'value' => $row->confirmed_at ?? '',
					),
					array(
						'name'  => __( 'Signed up (UTC)', 'xinu-back-in-stock-notifier' ),
						'value' => $row->created_at,
					),
					array(
						'name'  => __( 'Notified (UTC)', 'xinu-back-in-stock-notifier' ),
						'value' => $row->notified_at ?? '',
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => count( $rows ) < 50,
		);
	}

	/**
	 * Delete a batch of waitlist entries for a data erasure request.
	 *
	 * @param string $email Subscriber email address.
	 * @return array
	 */
	public static function erase( string $email ): array {
		$rows     = Install::ensure() ? Repository::by_email( strtolower( $email ), 50 ) : array();
		$removed  = false;
		$retained = false;
		foreach ( $rows as $row ) {
			if ( Repository::remove( (int) $row->id ) ) {
				$removed = true;
			} else {
				$retained = true;
			}
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $retained ? array( __( 'Some stock alerts could not be erased.', 'xinu-back-in-stock-notifier' ) ) : array(),
			'done'           => count( $rows ) < 50 || $retained,
		);
	}
}
