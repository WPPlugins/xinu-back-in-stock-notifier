<?php
/**
 * Remove opted-in site data and clear scheduled jobs.
 *
 * @package Sitetrail\BISN
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/Install.php';
require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Repository.php';
require_once __DIR__ . '/includes/Stock/Queue.php';

Sitetrail\BISN\Install::for_sites(
	static function () {
		Sitetrail\BISN\Install::unschedule();
		Sitetrail\BISN\Repository::clear_transients();
		if ( 'yes' !== Sitetrail\BISN\Settings::get( 'delete_data' ) ) {
			return;
		}
		Sitetrail\BISN\Repository::drop();
		foreach ( array(
			'sitetrail_bisn_settings',
			'sitetrail_bisn_db_version',
			'sitetrail_bisn_handoff_at',
			'woocommerce_sitetrail_bisn_back_in_stock_settings',
			'woocommerce_sitetrail_bisn_confirm_settings',
		) as $option ) {
			delete_option( $option );
		}
	},
	is_multisite()
);
