<?php
/**
 * Schema, site lifecycle and recurring maintenance.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN;

use Sitetrail\BISN\Stock\Queue;

defined( 'ABSPATH' ) || exit;

/** Schema, site lifecycle and recurring maintenance. */
final class Install {
	const VERSION     = 1;
	const OPTION      = 'sitetrail_bisn_db_version';
	const MAINTENANCE = 'sitetrail_bisn_maintenance';

	/**
	 * Set up each relevant site at activation.
	 *
	 * @param bool $network_wide Whether the plugin action applies to the entire network.
	 */
	public static function activate( $network_wide ): void {
		self::for_sites(
			static function () {
				self::ensure();
				self::schedule();
			},
			(bool) $network_wide
		);
	}

	/**
	 * Remove this plugin's scheduled jobs, retaining customer entries.
	 *
	 * @param bool $network_wide Whether the plugin action applies to the entire network.
	 */
	public static function deactivate( $network_wide ): void {
		self::for_sites( array( self::class, 'unschedule' ), (bool) $network_wide );
	}

	/**
	 * Install schema for a new site when network active.
	 *
	 * @param \WP_Site $site Newly initialized WordPress site.
	 */
	public static function new_site( \WP_Site $site ): void {
		if ( ! isset( get_site_option( 'active_sitewide_plugins', array() )[ plugin_basename( SITETRAIL_BISN_FILE ) ] ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		try {
			self::ensure();
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * Install or upgrade the custom table on an explicit lifecycle event.
	 *
	 * @return bool
	 */
	public static function ensure(): bool {
		if ( self::VERSION === (int) get_option( self::OPTION, 0 ) ) {
			return true;
		}
		if ( ! Repository::install() ) {
			return false;
		}
		add_option( Settings::OPTION, array(), '', true );
		update_option( self::OPTION, self::VERSION, true );
		return true;
	}

	/** Ensure the scheduled maintenance exists after the scheduler starts. */
	public static function schedule(): void {
		if ( ( is_multisite() && ms_is_switched() ) || ! function_exists( 'as_has_scheduled_action' ) || ! did_action( 'action_scheduler_init' ) ) {
			return;
		}
		if ( ! as_has_scheduled_action( Queue::DAILY, array(), Queue::GROUP ) ) {
			if ( ! as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, Queue::DAILY, array(), Queue::GROUP, true ) ) {
				return;
			}
		}
		if ( is_multisite() && ! get_option( self::MAINTENANCE ) ) {
			update_option( self::MAINTENANCE, 1, true );
		}
	}

	/** Start maintenance when an individual network site runs WooCommerce. */
	public static function schedule_network_site(): void {
		if ( ! get_option( self::MAINTENANCE ) ) {
			self::schedule();
		}
	}

	/** Remove scheduler actions for the current site. */
	public static function unschedule(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) && did_action( 'action_scheduler_init' ) && ( ! ( is_multisite() && ms_is_switched() ) || get_option( self::MAINTENANCE ) ) ) {
			as_unschedule_all_actions( '', array(), Queue::GROUP );
			delete_option( self::MAINTENANCE );
		}
	}

	/**
	 * Apply lifecycle actions in bounded pages for large networks.
	 *
	 * @param callable $callback Operation to run for each applicable site.
	 * @param bool     $network Whether to process every site in the network.
	 */
	public static function for_sites( callable $callback, bool $network ): void {
		if ( ! $network || ! is_multisite() ) {
			$callback();
			return;
		}
		$offset = 0;
		do {
			$ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 100,
					'offset' => $offset,
				)
			);
			foreach ( $ids as $id ) {
				if ( get_current_blog_id() === (int) $id ) {
					$callback();
					continue;
				}
				switch_to_blog( (int) $id );
				try {
					$callback();
				} finally {
					restore_current_blog();
				}
			}
			$count   = count( $ids );
			$offset += $count;
		} while ( 100 === $count );
	}
}
