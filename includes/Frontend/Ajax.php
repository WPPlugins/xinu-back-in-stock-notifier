<?php
/**
 * Storefront subscription requests.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Frontend;

use Sitetrail\BISN\Install;
use Sitetrail\BISN\Nonces;
use Sitetrail\BISN\Plugin;
use Sitetrail\BISN\Repository;
use Sitetrail\BISN\Settings;
use Sitetrail\BISN\Stock\Queue;

defined( 'ABSPATH' ) || exit;

/** Storefront subscription requests. */
final class Ajax {
	/** Register the WordPress and WooCommerce callbacks for this module. */
	public static function register(): void {
		foreach ( array( 'subscribe', 'refresh' ) as $action ) {
			add_action( 'wp_ajax_sitetrail_bisn_' . $action, array( self::class, $action ) );
			add_action( 'wp_ajax_nopriv_sitetrail_bisn_' . $action, array( self::class, $action ) );
		}
	}

	/** Return an uncached nonce and the current account email when signed in. */
	public static function refresh(): void {
		nocache_headers();
		wp_send_json_success(
			array(
				'nonce' => wp_create_nonce( Nonces::SUBSCRIBE ),
				'email' => is_user_logged_in() ? wp_get_current_user()->user_email : '',
			)
		);
	}

	/**
	 * Send a localized error as an AJAX response.
	 *
	 * @param string $message Translated error message.
	 * @param int    $status Product stock or waitlist status.
	 * @param string $code Machine-readable response code.
	 */
	private static function error( string $message, int $status = 400, string $code = '' ): void {
		wp_send_json_error(
			array(
				'message' => $message,
				'code'    => $code,
			),
			$status
		);
	}

	/**
	 * Count a request in the rate-limit window if the bucket allows it.
	 *
	 * @param string $kind Rate-limit bucket type.
	 * @param string $value Value received from the caller.
	 * @param int    $maximum Number of requests permitted in one hour.
	 * @return bool
	 */
	private static function limit( string $kind, string $value, int $maximum ): bool {
		$key     = 'sitetrail_bisn_rl_' . wp_hash( $kind . '|' . $value );
		$now     = time();
		$counter = get_transient( $key );
		if ( ! is_array( $counter ) || $counter['until'] <= $now ) {
			$counter = array(
				'count' => 0,
				'until' => $now + HOUR_IN_SECONDS,
			);
		}
		if ( $counter['count'] >= $maximum ) {
			return false;
		}
		++$counter['count'];
		set_transient( $key, $counter, $counter['until'] - $now );
		return true;
	}

	/** Validate a submitted alert request and save it or return an error. */
	public static function subscribe(): void {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			self::error( __( 'Submit your request using the stock alert form.', 'xinu-back-in-stock-notifier' ), 405 );
		}
		if ( ! check_ajax_referer( Nonces::SUBSCRIBE, Nonces::FIELD, false ) ) {
			self::error( __( 'Please refresh the page and try again.', 'xinu-back-in-stock-notifier' ), 403, 'invalid_nonce' );
		}
		if ( ! Plugin::active() ) {
			self::error( __( 'Stock notifications are not available right now.', 'xinu-back-in-stock-notifier' ), 503 );
		}
		$pending   = 'yes' === Settings::get( 'double_optin' );
		$message   = Settings::get( $pending ? 'pending_msg' : 'success_msg' );
		$locale    = isset( $_POST['sitetrail_bisn_locale'] ) && is_string( $_POST['sitetrail_bisn_locale'] ) ? sanitize_text_field( wp_unslash( $_POST['sitetrail_bisn_locale'] ) ) : '';
		$timestamp = isset( $_POST['sitetrail_bisn_ts'] ) && is_string( $_POST['sitetrail_bisn_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['sitetrail_bisn_ts'] ) ) : '';
		$signature = explode( '.', $timestamp, 2 );
		$now       = time();
		if (
			// Only check whether the honeypot is empty. The value is never used.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			( isset( $_POST['sitetrail_bisn_hp'] ) && '' !== $_POST['sitetrail_bisn_hp'] ) ||
			count( $signature ) !== 2 || ! ctype_digit( $signature[0] ) ||
			! preg_match( '/^[a-zA-Z0-9_@-]{1,32}$/D', $locale ) ||
			! hash_equals( wp_hash( $signature[0] . '|' . $locale ), $signature[1] ) ||
			$now - (int) $signature[0] < (int) Settings::get( 'min_submit_seconds' )
		) {
			wp_send_json_success( array( 'message' => $message ) );
		}
		$raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Supply a client address from a trusted upstream proxy.
		 *
		 * @since 1.0.0
		 * @param string $raw_ip Address provided by the PHP server.
		 */
		$ip      = filter_var( apply_filters( 'sitetrail_bisn_client_ip', $raw_ip ), FILTER_VALIDATE_IP );
		$limited = __( 'Too many requests. Please try again later.', 'xinu-back-in-stock-notifier' );
		if ( ! self::limit( 'ip', false === $ip ? 'unknown' : $ip, (int) Settings::get( 'rate_ip' ) ) ) {
			self::error( $limited, 429 );
		}
		$email = isset( $_POST['sitetrail_bisn_email'] ) && is_string( $_POST['sitetrail_bisn_email'] ) ? sanitize_email( wp_unslash( $_POST['sitetrail_bisn_email'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compare with the submitted address. Never subscribe a different address after sanitization.
		if ( '' === $email || strlen( $email ) > 190 || trim( wp_unslash( $_POST['sitetrail_bisn_email'] ) ) !== $email || ! is_email( $email ) ) {
			self::error( __( 'Please enter a valid email address.', 'xinu-back-in-stock-notifier' ) );
		}
		$email = strtolower( $email );
		if ( ! self::limit( 'email', $email, (int) Settings::get( 'rate_email' ) ) ) {
			self::error( $limited, 429 );
		}
		$require_consent = 'yes' === Settings::get( 'require_consent' );
		$consent_value   = isset( $_POST['sitetrail_bisn_consent'] ) && is_string( $_POST['sitetrail_bisn_consent'] ) ? sanitize_text_field( wp_unslash( $_POST['sitetrail_bisn_consent'] ) ) : '';
		$consent         = $require_consent && 'yes' === $consent_value;
		if ( $require_consent && ! $consent ) {
			self::error( __( 'Please agree to receive this stock alert.', 'xinu-back-in-stock-notifier' ) );
		}
		$product_id = isset( $_POST['sitetrail_bisn_product_id'] ) && is_string( $_POST['sitetrail_bisn_product_id'] ) ? absint( wp_unslash( $_POST['sitetrail_bisn_product_id'] ) ) : 0;
		$product    = wc_get_product( $product_id );
		if ( ! $product || ! Form::eligible( $product ) ) {
			self::error( __( 'This item is not eligible for a stock alert. Refresh the page and check its availability.', 'xinu-back-in-stock-notifier' ), 409 );
		}
		if ( ! Install::ensure() ) {
			self::error( __( 'Stock notifications are not available right now.', 'xinu-back-in-stock-notifier' ), 503 );
		}
		$user    = wp_get_current_user();
		$user_id = $user->exists() && strtolower( $user->user_email ) === $email ? $user->ID : 0;
		$id      = Repository::subscribe( $product->get_id(), $product->is_type( 'variation' ) ? $product->get_parent_id() : 0, $email, $user_id, $pending, $consent, $locale );
		if ( ! $id ) {
			self::error( __( 'We couldn’t save your request. Please try again.', 'xinu-back-in-stock-notifier' ), 503 );
		}
		if ( $pending && Repository::claim_confirmation( $id ) ) {
			$mail = WC()->mailer()->get_emails()['Sitetrail_BISN_Confirm'] ?? null;
			if ( $mail instanceof \Sitetrail\BISN\Email\Confirm ) {
				try {
					$mail->trigger( $id );
				} catch ( \Throwable $exception ) {
					// Keep the request pending and allow a retry after the cooldown.
					wp_send_json_success( array( 'message' => $message ) );
				}
			}
		} elseif ( Queue::in_stock( wc_get_product( $product->get_id() ) ) ) {
			Queue::enqueue( $product->get_id() );
		}
		wp_send_json_success( array( 'message' => $message ) );
	}
}
