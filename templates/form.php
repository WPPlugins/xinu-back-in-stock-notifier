<?php
/**
 * The stock alert form, used inside WooCommerce variation forms too.
 *
 * @package Sitetrail\BISN
 * @version 1.0.0
 */

use Sitetrail\BISN\Settings;

/**
 * Values supplied by the WooCommerce template loader.
 *
 * @var string $heading
 * @var array<int, string> $choices
 * @var int $product_id
 * @var string $nonce
 * @var string $signature
 * @var string $locale
 * @var string $count_label
 * @var array<int, string> $variation_counts
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="sitetrail-bisn-form" data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-error="<?php esc_attr_e( 'We couldn’t submit your request. Please try again.', 'xinu-back-in-stock-notifier' ); ?>" data-prefill="<?php echo is_user_logged_in() ? 'yes' : 'no'; ?>">
	<?php if ( $heading ) : ?>
		<p class="sitetrail-bisn-form__heading"><?php echo esc_html( $heading ); ?></p>
	<?php endif; ?>
	<?php if ( $choices ) : ?>
		<label><?php esc_html_e( 'Sold-out option', 'xinu-back-in-stock-notifier' ); ?>
			<select name="sitetrail_bisn_product_id" required>
				<option value=""><?php esc_html_e( 'Choose an option', 'xinu-back-in-stock-notifier' ); ?></option>
				<?php foreach ( $choices as $sitetrail_bisn_choice_id => $sitetrail_bisn_choice_name ) : ?>
					<option value="<?php echo esc_attr( (string) $sitetrail_bisn_choice_id ); ?>"><?php echo esc_html( $sitetrail_bisn_choice_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	<?php else : ?>
		<input type="hidden" name="sitetrail_bisn_product_id" value="<?php echo esc_attr( (string) $product_id ); ?>">
	<?php endif; ?>
	<label><?php echo esc_html( Settings::get( 'email_label' ) ); ?>
		<input type="email" name="sitetrail_bisn_email" autocomplete="email" required maxlength="190">
	</label>
	<?php if ( 'yes' === Settings::get( 'require_consent' ) ) : ?>
		<label class="sitetrail-bisn-form__consent"><input type="checkbox" name="sitetrail_bisn_consent" value="yes" required> <?php echo esc_html( Settings::get( 'consent_text' ) ); ?></label>
	<?php endif; ?>
	<input type="hidden" name="sitetrail_bisn_nonce" value="<?php echo esc_attr( $nonce ); ?>">
	<input type="hidden" name="sitetrail_bisn_ts" value="<?php echo esc_attr( $signature ); ?>">
	<input type="hidden" name="sitetrail_bisn_locale" value="<?php echo esc_attr( $locale ); ?>">
	<label class="sitetrail-bisn-form__hp" aria-hidden="true"><?php esc_html_e( 'Leave this field empty', 'xinu-back-in-stock-notifier' ); ?><input name="sitetrail_bisn_hp" tabindex="-1" autocomplete="off"></label>
	<button class="button" type="button"><?php echo esc_html( Settings::get( 'btn_text' ) ); ?></button>
	<?php if ( ! empty( $variation_counts ) ) : ?>
		<p class="sitetrail-bisn-form__count" data-variation-counts="<?php echo esc_attr( wp_json_encode( $variation_counts ) ); ?>" hidden></p>
	<?php elseif ( ! empty( $count_label ) ) : ?>
		<p class="sitetrail-bisn-form__count"><?php echo esc_html( $count_label ); ?></p>
	<?php endif; ?>
	<p class="sitetrail-bisn-form__message" role="status" aria-live="polite" tabindex="-1"></p>
</div>
