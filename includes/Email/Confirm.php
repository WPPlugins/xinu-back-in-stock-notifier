<?php
/**
 * Optional double opt-in confirmation email.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Email;

defined( 'ABSPATH' ) || exit;

/** Optional double opt-in confirmation email. */
final class Confirm extends StockEmail {
	/** Initialize the object and its settings. */
	public function __construct() {
		$this->id          = 'sitetrail_bisn_confirm';
		$this->kind        = 'confirm-stock-alert';
		$this->title       = __( 'Confirm stock alert', 'xinu-back-in-stock-notifier' );
		$this->description = __( 'Asks the shopper to confirm their signup when double opt-in is enabled.', 'xinu-back-in-stock-notifier' );
		parent::__construct();
	}

	/**
	 * Return the default email subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Confirm your stock alert for {product_name}', 'xinu-back-in-stock-notifier' );
	}

	/**
	 * Return the default email heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Confirm your stock alert', 'xinu-back-in-stock-notifier' );
	}
}
