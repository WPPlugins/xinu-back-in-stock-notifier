<?php
/**
 * Settings schema and persistence.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN;

defined( 'ABSPATH' ) || exit;

/** Settings schema and persistence. */
final class Settings {
	const OPTION = 'sitetrail_bisn_settings';

	/**
	 * Settings grouped by the screen that owns them.
	 *
	 * @return array
	 */
	public static function sections(): array {
		return array(
			__( 'Signup form', 'xinu-back-in-stock-notifier' ) => array(
				'enabled'           => array( __( 'Enable back-in-stock waitlist', 'xinu-back-in-stock-notifier' ), 'yes', 'checkbox' ),
				'auto_placement'    => array( __( 'Show the form on product pages', 'xinu-back-in-stock-notifier' ), 'yes', 'checkbox' ),
				'form_heading'      => array( __( 'Form heading', 'xinu-back-in-stock-notifier' ), __( 'Out of stock? Get an email when it’s back.', 'xinu-back-in-stock-notifier' ), 'text' ),
				'email_label'       => array( __( 'Email field label', 'xinu-back-in-stock-notifier' ), __( 'Email for a stock alert', 'xinu-back-in-stock-notifier' ), 'text' ),
				'btn_text'          => array( __( 'Button text', 'xinu-back-in-stock-notifier' ), __( 'Notify me', 'xinu-back-in-stock-notifier' ), 'text' ),
				'success_msg'       => array( __( 'Signup message', 'xinu-back-in-stock-notifier' ), __( 'Thanks. We’ll email you when this item returns.', 'xinu-back-in-stock-notifier' ), 'text' ),
				'show_count'        => array( __( 'Show the number of people waiting', 'xinu-back-in-stock-notifier' ), 'no', 'checkbox' ),
				'count_min'         => array( __( 'Minimum to display the count', 'xinu-back-in-stock-notifier' ), 3, 'number', 1, 1000 ),
				'hidden_variations' => array( __( 'Offer alerts for sold-out options hidden by WooCommerce', 'xinu-back-in-stock-notifier' ), 'yes', 'checkbox' ),
				'allow_backorder'   => array( __( 'Allow signups for backordered items', 'xinu-back-in-stock-notifier' ), 'no', 'checkbox' ),
			),
			__( 'Privacy and spam protection', 'xinu-back-in-stock-notifier' ) => array(
				'require_consent'     => array( __( 'Require a consent checkbox', 'xinu-back-in-stock-notifier' ), 'yes', 'checkbox' ),
				'consent_text'        => array( __( 'Consent text', 'xinu-back-in-stock-notifier' ), __( 'Email me once when this item is back in stock.', 'xinu-back-in-stock-notifier' ), 'text' ),
				'double_optin'        => array( __( 'Require confirmation by email', 'xinu-back-in-stock-notifier' ), 'no', 'checkbox' ),
				'pending_msg'         => array( __( 'Confirmation instructions', 'xinu-back-in-stock-notifier' ), __( 'Check your inbox to confirm your stock alert.', 'xinu-back-in-stock-notifier' ), 'text' ),
				'rate_ip'             => array( __( 'Signups per IP per hour', 'xinu-back-in-stock-notifier' ), 5, 'number', 1, 100 ),
				'rate_email'          => array( __( 'Signups per email address per hour', 'xinu-back-in-stock-notifier' ), 3, 'number', 1, 50 ),
				'min_submit_seconds'  => array( __( 'Minimum seconds before submission', 'xinu-back-in-stock-notifier' ), 2, 'number', 0, 30 ),
				'pending_expiry_days' => array( __( 'Days to keep unconfirmed requests', 'xinu-back-in-stock-notifier' ), 7, 'number', 1, 30 ),
				'waiting_max_days'    => array( __( 'Days to keep waiting requests (0 keeps them indefinitely)', 'xinu-back-in-stock-notifier' ), 365, 'number', 0, 1825 ),
				'retention_days'      => array( __( 'Days to keep sent or failed requests', 'xinu-back-in-stock-notifier' ), 30, 'number', 7, 365 ),
			),
			__( 'Delivery', 'xinu-back-in-stock-notifier' ) => array(
				'batch_size'  => array( __( 'Emails per batch', 'xinu-back-in-stock-notifier' ), 20, 'number', 5, 100 ),
				'batch_delay' => array( __( 'Seconds to wait after a restock', 'xinu-back-in-stock-notifier' ), 60, 'number', 0, 3600 ),
			),
			__( 'Products list', 'xinu-back-in-stock-notifier' ) => array(
				'products_column' => array( __( 'Show the waitlist count column', 'xinu-back-in-stock-notifier' ), 'yes', 'checkbox' ),
			),
			__( 'Data on uninstall', 'xinu-back-in-stock-notifier' ) => array(
				'delete_data' => array( __( 'Delete waitlist entries and settings when the plugin is deleted', 'xinu-back-in-stock-notifier' ), 'no', 'checkbox' ),
			),
		);
	}

	/**
	 * Return filtered defaults.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		static $translated = array();
		$site              = get_current_blog_id();
		$locale            = determine_locale();
		if ( ! isset( $translated[ $site ][ $locale ] ) ) {
			$defaults = array();
			foreach ( self::sections() as $section ) {
				foreach ( $section as $key => $definition ) {
					$defaults[ $key ] = $definition[1];
				}
			}
			$translated[ $site ][ $locale ] = $defaults;
		}
		$defaults = $translated[ $site ][ $locale ];
		/**
		 * Filter the default waitlist settings for this site.
		 *
		 * @since 1.0.0
		 * @param array $defaults Default setting values by key.
		 */
		return array_replace( $defaults, (array) apply_filters( 'sitetrail_bisn_default_settings', $defaults ) );
	}

	/**
	 * Read a single setting without loading defaults for an already saved key.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$settings = (array) get_option( self::OPTION, array() );
		return $settings[ $key ] ?? self::defaults()[ $key ] ?? null;
	}

	/**
	 * Save only the supported, sanitised fields.
	 *
	 * @param array $values Query values accumulated for prepared SQL.
	 */
	public static function save( array $values ): void {
		$settings = array();
		foreach ( self::sections() as $section ) {
			foreach ( $section as $key => $definition ) {
				$value = isset( $values[ $key ] ) && is_string( $values[ $key ] ) ? $values[ $key ] : '';
				if ( 'checkbox' === $definition[2] ) {
					$settings[ $key ] = 'yes' === $value ? 'yes' : 'no';
				} elseif ( 'number' === $definition[2] ) {
					$settings[ $key ] = min( $definition[4], max( $definition[3], (int) $value ) );
				} else {
					$settings[ $key ] = sanitize_text_field( $value );
					if ( 'email_label' === $key || 'btn_text' === $key || 'consent_text' === $key ) {
						if ( '' === $settings[ $key ] ) {
							$settings[ $key ] = $definition[1];
						}
					}
				}
			}
		}
		update_option( self::OPTION, $settings, true );
	}
}
