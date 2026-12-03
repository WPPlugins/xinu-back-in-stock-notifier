<?php
/**
 * HTML opt-in confirmation.
 *
 * @package Sitetrail\BISN
 * @version 1.0.0
 */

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

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's native email template hook.
/**
 * Render the store’s WooCommerce email header.
 *
 * @since 1.0.0
 * @param string $email_heading Heading shown inside the message.
 * @param \WC_Email $email Current email instance.
 */
do_action( 'woocommerce_email_header', $email_heading, $email );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
?>
<p>
<?php
	/* translators: 1: product name, 2: store name. */
	echo esc_html( sprintf( __( 'Please confirm you want an email when %1$s is back in stock at %2$s.', 'xinu-back-in-stock-notifier' ), $product->get_name(), get_bloginfo( 'name' ) ) );
?>
</p>
<p><a style="display:inline-block;padding:9px 14px;border:1px solid;border-radius:4px;text-decoration:none;font-weight:bold" href="<?php echo esc_url( $confirm_url ); ?>"><?php esc_html_e( 'Confirm alert', 'xinu-back-in-stock-notifier' ); ?></a></p>
<p>
<?php
	/* translators: %s: number of days before confirmation expires. */
	echo esc_html( sprintf( _n( 'If you didn’t ask for this, ignore this email. The request expires in %s day.', 'If you didn’t ask for this, ignore this email. The request expires in %s days.', $expiry_days, 'xinu-back-in-stock-notifier' ), number_format_i18n( $expiry_days ) ) );
?>
</p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); }
?>
<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's native email template hook.
/**
 * Render the store’s WooCommerce email footer.
 *
 * @since 1.0.0
 * @param \WC_Email $email Current email instance.
 */
do_action( 'woocommerce_email_footer', $email );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
