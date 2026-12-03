<?php
/**
 * Plain-text opt-in confirmation.
 *
 * @package Sitetrail\BISN
 * @version 1.0.0
 */

use Sitetrail\BISN\Email\StockEmail;

/**
 * Values supplied by the WooCommerce email template loader.
 *
 * @var \WC_Product $product
 * @var \WC_Email $email
 * @var string $email_heading
 * @var string $additional_content
 * @var string $confirm_url
 * @var int $expiry_days
 */
defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The plain-text converter strips tags and decodes entities.
echo StockEmail::plain( $email_heading ) . "\n\n";
/* translators: 1: product name, 2: store name. */
echo StockEmail::plain( sprintf( esc_html__( 'Please confirm you want an email when %1$s is back in stock at %2$s.', 'xinu-back-in-stock-notifier' ), $product->get_name(), get_bloginfo( 'name' ) ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text needs literal punctuation and URL separators.
echo StockEmail::plain( esc_html__( 'Confirm alert', 'xinu-back-in-stock-notifier' ) ) . ': ' . esc_url_raw( $confirm_url ) . "\n\n";
/* translators: %s: number of days before confirmation expires. */
echo StockEmail::plain( sprintf( _n( 'If you didn’t ask for this, ignore this email. The request expires in %s day.', 'If you didn’t ask for this, ignore this email. The request expires in %s days.', $expiry_days, 'xinu-back-in-stock-notifier' ), number_format_i18n( $expiry_days ) ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( $additional_content ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Convert WooCommerce email settings to plain text.
	echo StockEmail::plain( $additional_content ) . "\n";
}
/**
 * Use the native WooCommerce footer text in the plain message.
 *
 * @since 1.0.0
 * @param string $footer Store email footer text.
 * @param \WC_Email $email Current email instance.
 */
echo StockEmail::plain( (string) apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ), $email ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
