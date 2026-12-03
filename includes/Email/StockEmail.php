<?php
/**
 * WooCommerce email handling with the subscriber's locale and templates.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Email;

use Sitetrail\BISN\Frontend\Links;
use Sitetrail\BISN\Repository;

defined( 'ABSPATH' ) || exit;

/** WooCommerce email handling with the subscriber's locale and templates. */
abstract class StockEmail extends \WC_Email {
	/**
	 * Entry being rendered for the current email.
	 *
	 * @var object|null
	 */
	protected $entry;
	/**
	 * Template basename for this email.
	 *
	 * @var string
	 */
	protected $kind;

	/** Initialize the object and its settings. */
	public function __construct() {
		$this->customer_email = true;
		$this->template_base  = SITETRAIL_BISN_PATH . 'templates/';
		$this->template_html  = 'emails/' . $this->kind . '.php';
		$this->template_plain = 'emails/plain/' . $this->kind . '.php';
		$this->placeholders   = array_merge(
			$this->placeholders,
			array_fill_keys( array( '{product_name}', '{product_url}', '{product_price}', '{add_to_cart_url}', '{customer_email}', '{unsubscribe_url}', '{confirm_url}', '{expiry_days}' ), '' )
		);
		parent::__construct();
	}

	/** Leave the subscriber locale in place during mail setup. */
	public function setup_locale() {
		// The subscriber's locale is chosen in trigger().
	}

	/** Leave locale restoration to the dispatch that selected it. */
	public function restore_locale() {
		// The subscriber's locale is restored in trigger().
	}

	/**
	 * Render the HTML email template.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return $this->render_template( $this->template_html );
	}

	/**
	 * Render the plain-text email template.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return $this->render_template( $this->template_plain );
	}

	/**
	 * Add one-click unsubscribe headers to stock alerts on an HTTPS site.
	 *
	 * @param array|string   $headers Headers already provided by WooCommerce.
	 * @param string         $id ID of the product or waitlist entry.
	 * @param mixed          $email_object Object contextualizing this WooCommerce message.
	 * @param \WC_Email|null $email Email instance passed by WooCommerce.
	 * @return array|string
	 */
	public static function unsubscribe_headers( $headers, string $id, $email_object, $email ) {
		if ( 'sitetrail_bisn_back_in_stock' !== $id || ! $email instanceof BackInStock || ! $email->entry ) {
			return $headers;
		}
		$url = Links::one_click( $email->entry->token );
		if ( '' === $url ) {
			return $headers;
		}
		$fields = array(
			'List-Unsubscribe: <' . esc_url_raw( $url ) . '>',
			'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
		);
		return is_array( $headers ) ? array_merge( $headers, $fields ) : rtrim( $headers ) . "\r\n" . implode( "\r\n", $fields ) . "\r\n";
	}

	/**
	 * Render and send the email for one waitlist entry.
	 *
	 * @param int $entry_id ID of the subscriber’s waitlist entry.
	 * @return bool
	 */
	public function trigger( int $entry_id ): bool {
		$row    = Repository::entry( $entry_id );
		$status = 'confirm-stock-alert' === $this->kind ? 'pending' : 'sending';
		if ( ! $row || $status !== $row->status || ! is_email( $row->email ) || ! $this->is_enabled() ) {
			return false;
		}
		$product = wc_get_product( $row->product_id );
		if ( ! $product ) {
			return false;
		}
		$switched           = $row->locale && switch_to_locale( $row->locale );
		$this->entry        = $row;
		$this->object       = $product;
		$this->recipient    = $row->email;
		$this->placeholders = array_replace(
			$this->placeholders,
			array(
				'{product_name}'    => wp_strip_all_tags( $product->get_name() ),
				'{product_url}'     => $product->get_permalink(),
				'{product_price}'   => self::plain( $product->get_price_html() ),
				'{add_to_cart_url}' => $product->add_to_cart_url(),
				'{customer_email}'  => $row->email,
				'{unsubscribe_url}' => Links::url( 'unsubscribe', $row->token ),
				'{confirm_url}'     => Links::url( 'confirm', $row->token ),
				'{expiry_days}'     => (string) \Sitetrail\BISN\Settings::get( 'pending_expiry_days' ),
			)
		);
		try {
			return (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		} finally {
			$this->entry     = null;
			$this->object    = false;
			$this->recipient = '';
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Convert rendered text to plain email text.
	 *
	 * @param string $text Rendered text to convert.
	 * @return string
	 */
	public static function plain( string $text ): string {
		return html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Render the selected WooCommerce template with the alert details.
	 *
	 * @param string $template Template name relative to the WooCommerce templates directory.
	 * @return string
	 */
	private function render_template( string $template ): string {
		if ( ! $this->entry || ! $this->object instanceof \WC_Product ) {
			return '';
		}
		return wc_get_template_html(
			$template,
			array(
				'product'            => $this->object,
				'email'              => $this,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'unsubscribe_url'    => $this->placeholders['{unsubscribe_url}'],
				'confirm_url'        => $this->placeholders['{confirm_url}'],
				'expiry_days'        => (int) $this->placeholders['{expiry_days}'],
			),
			'',
			$this->template_base
		);
	}
}
