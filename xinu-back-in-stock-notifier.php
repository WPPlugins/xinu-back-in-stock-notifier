<?php
/**
 * Plugin Name: Xinu Back in Stock Notifier for Ecommerce Stores
 * Description: Let shoppers join a waitlist for out-of-stock products and variations and email them automatically when stock returns.
 * Version: 1.0.1
 * Author: Xinu
 * Author URI: https://www.xinureturns.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: xinu-back-in-stock-notifier
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 *
 * @package Sitetrail\BISN
 */

defined( 'ABSPATH' ) || exit;

define( 'SITETRAIL_BISN_FILE', __FILE__ );
define( 'SITETRAIL_BISN_PATH', plugin_dir_path( __FILE__ ) );
define( 'SITETRAIL_BISN_VERSION', '1.0.1' );

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Sitetrail\\BISN\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$path = SITETRAIL_BISN_PATH . 'includes/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

register_activation_hook( __FILE__, array( Sitetrail\BISN\Install::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Sitetrail\BISN\Install::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( Sitetrail\BISN\Plugin::class, 'boot' ), 20 );
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SITETRAIL_BISN_FILE, true );
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SITETRAIL_BISN_FILE, true );
		}
	}
);
