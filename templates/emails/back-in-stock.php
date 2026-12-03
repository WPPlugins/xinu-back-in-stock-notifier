<?php
/**
 * HTML restock notice.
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
 * @var string $unsubscribe_url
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
	echo esc_html( sprintf( __( 'Good news! %1$s is back in stock at %2$s.', 'xinu-back-in-stock-notifier' ), $product->get_name(), get_bloginfo( 'name' ) ) );
?>
</p>
<p><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?></a><br>
<strong><?php echo esc_html( $product->get_name() ); ?></strong><br>
<?php echo wp_kses_post( $product->get_price_html() ); ?>
<?php if ( $product instanceof \WC_Product_Variation ) : ?>
	<br><?php echo esc_html( wc_get_formatted_variation( $product, true, true, true ) ); ?>
<?php endif; ?>
</p>
<p><a style="display:inline-block;padding:9px 14px;border:1px solid;border-radius:4px;text-decoration:none;font-weight:bold" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php esc_html_e( 'View product', 'xinu-back-in-stock-notifier' ); ?></a></p>
<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); }
?>
<p><?php esc_html_e( 'You’re getting this email because you asked to be told when this item was back in stock.', 'xinu-back-in-stock-notifier' ); ?> <a href="<?php echo esc_url( $unsubscribe_url ); ?>"><?php esc_html_e( 'Remove my alert', 'xinu-back-in-stock-notifier' ); ?></a></p>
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
