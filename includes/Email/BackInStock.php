<?php
/**
 * Storefront restock alert email.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Email;

defined( 'ABSPATH' ) || exit;

/** Storefront restock alert email. */
final class BackInStock extends StockEmail {
	/** Initialize the object and its settings. */
	public function __construct() {
		$this->id          = 'sitetrail_bisn_back_in_stock';
		$this->kind        = 'back-in-stock';
		$this->title       = __( 'Back in stock alert', 'xinu-back-in-stock-notifier' );
		$this->description = __( 'Sent to shoppers on a product’s waitlist when it is back in stock.', 'xinu-back-in-stock-notifier' );
		parent::__construct();
	}

	/**
	 * Return the default email subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( '{product_name} is back in stock', 'xinu-back-in-stock-notifier' );
	}

	/**
	 * Return the default email heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'It’s back in stock', 'xinu-back-in-stock-notifier' );
	}

	/**
	 * Return the default text below the main email content.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'Stock can sell out again quickly, so don’t wait too long.', 'xinu-back-in-stock-notifier' );
	}
}
