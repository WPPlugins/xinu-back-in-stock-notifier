<?php
/**
 * WooCommerce submenu and protected waitlist management actions.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Admin;

use Sitetrail\BISN\Install;
use Sitetrail\BISN\Nonces;
use Sitetrail\BISN\Plugin;
use Sitetrail\BISN\Repository;
use Sitetrail\BISN\Settings;
use Sitetrail\BISN\Stock\Queue;

defined( 'ABSPATH' ) || exit;

/** WooCommerce submenu and protected waitlist management actions. */
final class Page {
	const SLUG = 'sitetrail-bisn';
	/**
	 * List table for the current admin request.
	 *
	 * @var ListTable|null
	 */
	private static $table;
	/**
	 * WordPress submenu hook suffix.
	 *
	 * @var string|false|null
	 */
	private static $screen;

	/** Register the WordPress and WooCommerce callbacks for this module. */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SITETRAIL_BISN_FILE ), array( self::class, 'plugin_links' ) );
		add_filter( 'set_screen_option_sitetrail_bisn_per_page', array( self::class, 'per_page' ), 10, 3 );
		foreach ( array( 'save', 'manage', 'export', 'notify' ) as $action ) {
			add_action( 'admin_post_sitetrail_bisn_' . $action, array( self::class, $action ) );
		}
	}

	/**
	 * Build the URL for the requested screen or email action.
	 *
	 * @param array $query Query arguments for the admin URL.
	 * @return string
	 */
	public static function url( array $query = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $query ), admin_url( 'admin.php' ) );
	}

	/**
	 * Build the native WooCommerce email settings URL.
	 *
	 * @param string $which Internal name of the WooCommerce notification.
	 * @return string
	 */
	public static function email_url( string $which = 'back_in_stock' ): string {
		return add_query_arg(
			array(
				'page'    => 'wc-settings',
				'tab'     => 'email',
				'section' => sanitize_title( 'Sitetrail_BISN_' . ( 'confirm' === $which ? 'Confirm' : 'Back_In_Stock' ) ),
			),
			admin_url( 'admin.php' )
		);
	}

	/** Register the waitlist submenu under WooCommerce. */
	public static function menu(): void {
		self::$screen = add_submenu_page(
			'woocommerce',
			__( 'Back in Stock Notifier', 'xinu-back-in-stock-notifier' ),
			__( 'Back in Stock', 'xinu-back-in-stock-notifier' ),
			Plugin::capability(),
			self::SLUG,
			array( self::class, 'render' )
		);
		if ( self::$screen ) {
			add_action( 'load-' . self::$screen, array( self::class, 'load' ) );
		}
	}

	/**
	 * Clamp the requested number of rows per admin page.
	 *
	 * @param mixed  $status Previous value of the screen option filter.
	 * @param string $option Screen option being stored.
	 * @param mixed  $value Value received from the caller.
	 * @return int
	 */
	public static function per_page( $status, string $option, $value ): int {
		return max( 1, min( 200, (int) $value ) );
	}

	/** Initialize the waitlist admin screen and verify the table is available. */
	public static function load(): void {
		self::allow();
		Install::ensure();
		Install::schedule();
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Waitlist entries per page', 'xinu-back-in-stock-notifier' ),
				'default' => 25,
				'option'  => 'sitetrail_bisn_per_page',
			)
		);
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		self::$table = new ListTable( self::filters() );
		self::$table->prepare_items();
	}

	/**
	 * Load the styles and scripts for this admin screen.
	 *
	 * @param string $screen Current WordPress admin page hook.
	 */
	public static function assets( string $screen ): void {
		if ( self::$screen !== $screen ) {
			return;
		}
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'sitetrail-bisn-admin', plugins_url( 'assets/css/admin.css', SITETRAIL_BISN_FILE ), array(), SITETRAIL_BISN_VERSION );
		wp_enqueue_script( 'sitetrail-bisn-admin', plugins_url( 'assets/js/admin.js', SITETRAIL_BISN_FILE ), array(), SITETRAIL_BISN_VERSION, true );
	}

	/**
	 * Add a settings link for authorized store managers.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public static function plugin_links( array $links ): array {
		if ( current_user_can( Plugin::capability() ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'xinu-back-in-stock-notifier' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * Require the waitlist capability and enforce read-only mode for writes.
	 *
	 * @param bool $write Whether the action changes data.
	 */
	private static function allow( bool $write = false ): void {
		if ( ! current_user_can( Plugin::capability() ) || ( $write && Plugin::handoff_active() ) ) {
			wp_die( esc_html__( 'You cannot change this waitlist.', 'xinu-back-in-stock-notifier' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Read the allowed status, product, email, and sort filters from the request.
	 *
	 * @return array
	 */
	public static function filters(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$product = isset( $_GET['product'] ) && is_string( $_GET['product'] ) ? absint( wp_unslash( $_GET['product'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only partial email search.
		$email = isset( $_GET['email'] ) && is_string( $_GET['email'] ) ? sanitize_text_field( wp_unslash( $_GET['email'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sort.
		$orderby = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sort.
		$order = isset( $_GET['order'] ) && is_string( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : '';
		return array_filter(
			array(
				'status'  => in_array( $status, Repository::STATUSES, true ) ? $status : '',
				'product' => $product,
				'email'   => $email,
				'orderby' => 'product' === $orderby ? 'product' : '',
				'order'   => 'asc' === $order ? 'asc' : '',
			)
		);
	}

	/** Render the waitlist admin page for an authorized user. */
	public static function render(): void {
		self::allow();
		Ui::render( self::$table );
	}

	/** Authorize and save posted waitlist settings. */
	public static function save(): void {
		self::allow( true );
		check_admin_referer( Nonces::SAVE, Nonces::FIELD );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Settings::save sanitises every whitelisted value with its own type.
		$settings = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		Settings::save( $settings );
		self::redirect( array( 'settings-saved' => 1 ) );
	}

	/** Handle a single or bulk action on waitlist rows. */
	public static function manage(): void {
		self::allow( true );
		check_admin_referer( Nonces::BULK, Nonces::FIELD );
		$row_action = isset( $_POST['row_action'] ) && is_string( $_POST['row_action'] ) ? sanitize_text_field( wp_unslash( $_POST['row_action'] ) ) : '';
		$row        = explode( ':', $row_action, 2 );
		if ( 2 === count( $row ) && in_array( $row[0], array( 'delete', 'send' ), true ) ) {
			$action = $row[0];
			check_admin_referer( 'delete' === $action ? Nonces::DELETE : Nonces::SEND_NOW, 'nonce_' . $action );
			$ids = array( absint( $row[1] ) );
		} else {
			$action = isset( $_POST['bulk_action'] ) && is_string( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : '';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Drop non-string elements and sanitize each submitted ID.
			$ids = isset( $_POST['entry'] ) && is_array( $_POST['entry'] ) ? array_filter( array_map( 'absint', array_filter( wp_unslash( $_POST['entry'] ), 'is_string' ) ) ) : array();
		}
		$done = 0;
		foreach ( array_unique( $ids ) as $id ) {
			if ( 'delete' === $action ) {
				$done += (int) Repository::remove( $id );
			} elseif ( 'send' === $action ) {
				$row   = Repository::entry( $id );
				$done += (int) ( $row && Queue::queue_entry( $row ) );
			}
		}
		self::redirect(
			array(
				'processed' => $done,
				'skipped'   => count( array_unique( $ids ) ) - $done,
				'operation' => 'delete' === $action ? 'delete' : 'send',
			),
			true
		);
	}

	/** Queue alerts for the eligible products on the product edit screen. */
	public static function notify(): void {
		self::allow( true );
		check_admin_referer( Nonces::NOTIFY, Nonces::FIELD );
		$id = isset( $_POST['product_id'] ) && is_string( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		// phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce registers the product capability.
		if ( ! current_user_can( 'edit_product', $id ) ) {
			wp_die( esc_html__( 'You cannot edit this product.', 'xinu-back-in-stock-notifier' ), '', array( 'response' => 403 ) );
		}
		$count = 0;
		foreach ( ProductCount::notify_targets( Repository::detail_counts( $id ) ) as $product_id => $amount ) {
			Queue::enqueue( $product_id );
			$count += $amount;
		}
		self::redirect(
			array(
				'processed' => $count,
				'operation' => 'send',
				'product'   => $id,
			),
			true
		);
	}

	/** Export the waitlist entries matching the selected request or list filters. */
	public static function export(): void {
		self::allow();
		check_admin_referer( Nonces::EXPORT );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="back-in-stock-waitlist-' . gmdate( 'Y-m-d' ) . '.csv"' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Write to the response, not the filesystem.
		$stream = fopen( 'php://output', 'w' );
		if ( ! $stream ) {
			exit;
		}
		$headings = array(
			__( 'Product ID', 'xinu-back-in-stock-notifier' ),
			__( 'Parent ID', 'xinu-back-in-stock-notifier' ),
			__( 'Product', 'xinu-back-in-stock-notifier' ),
			__( 'SKU', 'xinu-back-in-stock-notifier' ),
			__( 'Email', 'xinu-back-in-stock-notifier' ),
			__( 'Status', 'xinu-back-in-stock-notifier' ),
			__( 'Locale', 'xinu-back-in-stock-notifier' ),
			__( 'Consent (UTC)', 'xinu-back-in-stock-notifier' ),
			__( 'Confirmed (UTC)', 'xinu-back-in-stock-notifier' ),
			__( 'Signed up (UTC)', 'xinu-back-in-stock-notifier' ),
			__( 'Notified (UTC)', 'xinu-back-in-stock-notifier' ),
		);
		fputcsv( $stream, $headings, ',', '"', '' );
		$filter = self::filters();
		$cursor = 0;
		do {
			$rows = Repository::rows( $filter, 200, 0, $cursor );
			foreach ( $rows as $row ) {
				$product = wc_get_product( $row->product_id );
				$values  = array( $row->product_id, $row->parent_id, $product ? $product->get_name() : '', $product ? $product->get_sku() : '', $row->email, $row->status, $row->locale, $row->consent_at, $row->confirmed_at, $row->created_at, $row->notified_at );
				fputcsv( $stream, array_map( array( self::class, 'csv_cell' ), $values ), ',', '"', '' );
				$cursor = (int) $row->id;
			}
			$more = count( $rows ) === 200;
		} while ( $more );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the response stream.
		fclose( $stream );
		exit;
	}

	/**
	 * Protect text cells against spreadsheet formula interpretation.
	 *
	 * @param mixed $value Value received from the caller.
	 * @return string
	 */
	private static function csv_cell( $value ): string {
		$value = (string) $value;
		return preg_match( '/^\s*[=+@-]|^[\t\r\n]/u', $value ) ? "'" . $value : $value;
	}

	/**
	 * Return to the waitlist screen after processing an action.
	 *
	 * @param array $query Query arguments for the admin URL.
	 * @param bool  $entries Whether to jump to the subscriber list.
	 */
	private static function redirect( array $query, bool $entries = false ): void {
		wp_safe_redirect( self::url( $query ) . ( $entries ? '#sitetrail-bisn-entries' : '' ) );
		exit;
	}
}
