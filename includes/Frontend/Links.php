<?php
/**
 * Scanner-safe email links and RFC 8058 unsubscribe.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Frontend;

use Sitetrail\BISN\Install;
use Sitetrail\BISN\Repository;
use Sitetrail\BISN\Stock\Queue;

defined( 'ABSPATH' ) || exit;

/** Scanner-safe email links and RFC 8058 unsubscribe. */
final class Links {
	/** Register the WordPress and WooCommerce callbacks for this module. */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'landing' ), 0 );
		foreach ( array( 'confirm', 'unsubscribe' ) as $action ) {
			add_action( 'admin_post_sitetrail_bisn_' . $action, array( self::class, $action ) );
			add_action( 'admin_post_nopriv_sitetrail_bisn_' . $action, array( self::class, $action ) );
		}
	}

	/**
	 * Build the URL for the requested screen or email action.
	 *
	 * @param string $action Confirmation or unsubscribe action name.
	 * @param string $token Email token or worker claim token.
	 * @return string
	 */
	public static function url( string $action, string $token ): string {
		return add_query_arg(
			array(
				'sitetrail_bisn' => $action,
				't'              => $token,
			),
			home_url( '/' )
		);
	}

	/**
	 * Build the HTTPS endpoint for mail clients.
	 *
	 * @param string $token Email token or worker claim token.
	 * @return string
	 */
	public static function one_click( string $token ): string {
		$url       = admin_url( 'admin-post.php', 'https' );
		$has_https = 'https' === wp_parse_url( (string) get_option( 'siteurl' ), PHP_URL_SCHEME ) || force_ssl_admin();
		return $has_https ? add_query_arg(
			array(
				'action' => 'sitetrail_bisn_unsubscribe',
				't'      => $token,
			),
			$url
		) : '';
	}

	/** Render a confirmation page for a link opened in a browser. */
	public static function landing(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only landing page. The action is allowlisted below.
		$action = isset( $_GET['sitetrail_bisn'] ) && is_string( $_GET['sitetrail_bisn'] ) ? sanitize_key( wp_unslash( $_GET['sitetrail_bisn'] ) ) : '';
		if ( ! in_array( $action, array( 'confirm', 'unsubscribe' ), true ) ) {
			return;
		}
		self::headers();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only landing page. Verify the shape of the email token below.
		$token = isset( $_GET['t'] ) && is_string( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';
		$title = 'confirm' === $action ? __( 'Confirm your stock alert', 'xinu-back-in-stock-notifier' ) : __( 'Remove your stock alert', 'xinu-back-in-stock-notifier' );
		if ( ! self::valid( $token ) ) {
			self::done( $action );
		}
		$form = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sitetrail_bisn_' . esc_attr( $action ) . '"><input type="hidden" name="t" value="' . esc_attr( $token ) . '"><button class="button" type="submit">' . esc_html( $title ) . '</button></form>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All dynamic form components are escaped above.
		wp_die( $form, esc_html( $title ), array( 'response' => 200 ) );
	}

	/** Process the confirmation POST from the alert email. */
	public static function confirm(): void {
		self::process( 'confirm' );
	}

	/** Process an unsubscribe POST. */
	public static function unsubscribe(): void {
		self::process( 'unsubscribe' );
	}

	/**
	 * Authorize the email link token and apply the requested change.
	 *
	 * @param string $action Confirmation or unsubscribe action name.
	 */
	private static function process( string $action ): void {
		self::headers();
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( esc_html__( 'Use the link in your email to manage your stock alert.', 'xinu-back-in-stock-notifier' ), '', array( 'response' => 405 ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The email token authorizes the request, including POSTs from mail clients.
		$one_click_value = isset( $_POST['List-Unsubscribe'] ) && is_string( $_POST['List-Unsubscribe'] ) ? sanitize_text_field( wp_unslash( $_POST['List-Unsubscribe'] ) ) : '';
		$one_click       = 'unsubscribe' === $action && 'One-Click' === $one_click_value;
		if ( $one_click ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- RFC 8058 puts the credential in the HTTPS URL.
			$token = isset( $_GET['t'] ) && is_string( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';
		} else {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Token in the confirmation form authorizes the request.
			$token = isset( $_POST['t'] ) && is_string( $_POST['t'] ) ? sanitize_text_field( wp_unslash( $_POST['t'] ) ) : '';
		}
		$row = self::valid( $token ) && Install::ensure() ? Repository::by_token( $token ) : null;
		if ( $row && 'unsubscribe' === $action ) {
			Repository::remove( (int) $row->id, $token );
		} elseif ( $row && Repository::confirm( $row ) && Queue::in_stock( wc_get_product( $row->product_id ) ) ) {
			Queue::enqueue( (int) $row->product_id );
		}
		if ( $one_click ) {
			status_header( 200 );
			exit;
		}
		self::done( $action );
	}

	/**
	 * Check the form of a randomly generated email token.
	 *
	 * @param string $token Email token or worker claim token.
	 * @return bool
	 */
	private static function valid( string $token ): bool {
		return 1 === preg_match( '/^[a-f0-9]{32}$/D', $token );
	}

	/** Prevent caching and suppress referral data from email-link pages. */
	private static function headers(): void {
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
	}

	/**
	 * Show the same completion page for known and unknown email tokens.
	 *
	 * @param string $action Confirmation or unsubscribe action name.
	 */
	private static function done( string $action ): void {
		$message = 'confirm' === $action ? __( 'If this alert was still awaiting confirmation, it is now confirmed.', 'xinu-back-in-stock-notifier' ) : __( 'If this stock alert existed, it has been removed.', 'xinu-back-in-stock-notifier' );
		wp_die( esc_html( $message ), '', array( 'response' => 200 ) );
	}
}
