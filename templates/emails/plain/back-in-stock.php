<?php
/**
 * Plain-text restock notice.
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
 * @var string $unsubscribe_url
 */
defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The plain-text converter strips tags and decodes entities.
echo StockEmail::plain( $email_heading ) . "\n\n";
/* translators: 1: product name, 2: store name. */
echo StockEmail::plain( sprintf( esc_html__( 'Good news! %1$s is back in stock at %2$s.', 'xinu-back-in-stock-notifier' ), $product->get_name(), get_bloginfo( 'name' ) ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Convert WooCommerce price markup to plain text.
echo StockEmail::plain( $product->get_price_html() ) . "\n";
if ( $product instanceof \WC_Product_Variation ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Convert WooCommerce attributes to plain text.
	echo StockEmail::plain( wc_get_formatted_variation( $product, true, true, true ) ) . "\n";
}
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text needs literal punctuation and URL separators.
echo StockEmail::plain( esc_html__( 'View product', 'xinu-back-in-stock-notifier' ) ) . ': ' . esc_url_raw( $product->get_permalink() ) . "\n\n";
if ( $additional_content ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Convert WooCommerce email settings to plain text.
	echo StockEmail::plain( $additional_content ) . "\n\n";
}
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The plain-text converter decodes translated punctuation.
echo StockEmail::plain( esc_html__( 'You’re getting this email because you asked to be told when this item was back in stock.', 'xinu-back-in-stock-notifier' ) ) . "\n";
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text needs literal punctuation and URL separators.
echo StockEmail::plain( esc_html__( 'Remove my alert', 'xinu-back-in-stock-notifier' ) ) . ': ' . esc_url_raw( $unsubscribe_url ) . "\n";
/**
 * Use the native WooCommerce footer text in the plain message.
 *
 * @since 1.0.0
 * @param string $footer Store email footer text.
 * @param \WC_Email $email Current email instance.
 */
echo StockEmail::plain( (string) apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ), $email ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
