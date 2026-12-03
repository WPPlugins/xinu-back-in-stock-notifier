<?php
/**
 * Runtime hook registration.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN;

defined( 'ABSPATH' ) || exit;

/** Runtime hook registration. */
final class Plugin {
	/** Register the independent modules after WooCommerce is available. */
	public static function boot(): void {
		if ( ! class_exists( 'WooCommerce' ) || ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, '8.0', '<' ) ) {
			return;
		}
		Frontend\Form::register();
		Frontend\Ajax::register();
		Frontend\Links::register();
		Stock\Queue::register();
		Privacy::register();
		add_action( 'wp_initialize_site', array( Install::class, 'new_site' ), 20 );
		if ( is_multisite() ) {
			add_action( 'action_scheduler_init', array( Install::class, 'schedule_network_site' ) );
		}
		add_action( 'action_scheduler_ensure_recurring_actions', array( Install::class, 'schedule' ) );
		add_filter( 'woocommerce_email_classes', array( self::class, 'email_classes' ) );
		if ( is_admin() ) {
			Admin\Page::register();
			Admin\ProductCount::register();
		}
	}

	/**
	 * Register the emails when WooCommerce first constructs its mailer.
	 *
	 * @param array $emails WooCommerce email instances indexed by their registered keys.
	 * @return array
	 */
	public static function email_classes( array $emails ): array {
		$emails['Sitetrail_BISN_Back_In_Stock'] = new Email\BackInStock();
		add_filter( 'woocommerce_email_headers', array( Email\StockEmail::class, 'unsubscribe_headers' ), 10, 4 );
		$emails['Sitetrail_BISN_Confirm'] = new Email\Confirm();
		return $emails;
	}

	/**
	 * Whether a merchant integration has made the waitlist passive.
	 *
	 * @return bool
	 */
	public static function handoff_active(): bool {
		/**
		 * Allow an integration to make registration and delivery passive.
		 *
		 * @since 1.0.0
		 * @param bool $passive Whether waitlist signup and delivery are disabled.
		 */
		return (bool) apply_filters( 'sitetrail_bisn_handoff', false );
	}

	/**
	 * Whether shoppers and stock jobs should use this waitlist.
	 *
	 * @return bool
	 */
	public static function active(): bool {
		return 'yes' === Settings::get( 'enabled' ) && ! self::handoff_active();
	}

	/**
	 * Return the permission used by the waitlist admin screens.
	 *
	 * @return string
	 */
	public static function capability(): string {
		/**
		 * Change the capability required to manage the waitlist.
		 *
		 * @since 1.0.0
		 * @param string $capability WordPress capability used by default.
		 */
		return (string) apply_filters( 'sitetrail_bisn_capability', 'manage_woocommerce' );
	}
}
