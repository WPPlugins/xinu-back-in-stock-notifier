<?php
/**
 * Paginated subscriber list.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Admin;

use Sitetrail\BISN\Plugin;
use Sitetrail\BISN\Repository;
use Sitetrail\BISN\Stock\Queue;

defined( 'ABSPATH' ) || exit;

/** Paginated subscriber list. */
final class ListTable extends \WP_List_Table {
	/**
	 * Validated search and sorting filters.
	 *
	 * @var array
	 */
	private $filters;
	/**
	 * Whether subscriber changes are disabled.
	 *
	 * @var bool
	 */
	private $read_only;
	/**
	 * Subscriber counts grouped by status.
	 *
	 * @var array
	 */
	private $counts;

	/**
	 * Initialize the object and its settings.
	 *
	 * @param array $filters Validated subscriber list filters.
	 */
	public function __construct( array $filters ) {
		$this->filters   = $filters;
		$this->read_only = Plugin::handoff_active();
		parent::__construct(
			array(
				'singular' => 'stock alert',
				'plural'   => 'stock alerts',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Return the subscriber counts grouped by status.
	 *
	 * @return array
	 */
	public function counts(): array {
		return $this->counts;
	}

	/**
	 * Define the waitlist table columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		$columns = array(
			'product'     => __( 'Product', 'xinu-back-in-stock-notifier' ),
			'sku'         => __( 'SKU', 'xinu-back-in-stock-notifier' ),
			'email'       => __( 'Email', 'xinu-back-in-stock-notifier' ),
			'status'      => __( 'Status', 'xinu-back-in-stock-notifier' ),
			'created_at'  => __( 'Signed up', 'xinu-back-in-stock-notifier' ),
			'notified_at' => __( 'Notified', 'xinu-back-in-stock-notifier' ),
		);
		return $this->read_only ? $columns : array( 'cb' => '<input type="checkbox">' ) + $columns;
	}

	/**
	 * Define the columns the store manager can sort.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'product'    => array( 'product', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/** Load the current page and count the matches for pagination. */
	public function prepare_items() {
		$page_size             = min( 200, $this->get_items_per_page( 'sitetrail_bisn_per_page', 25 ) );
		$this->counts          = Repository::status_counts( $this->filters );
		$total                 = isset( $this->filters['status'] ) ? ( $this->counts[ $this->filters['status'] ] ?? 0 ) : array_sum( $this->counts );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'product' );
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $page_size,
			)
		);
		$this->items = Repository::rows( $this->filters, $page_size, ( $this->get_pagenum() - 1 ) * $page_size );
	}

	/** Print the empty waitlist message. */
	public function no_items() {
		esc_html_e( 'No waitlist entries match these filters.', 'xinu-back-in-stock-notifier' );
	}

	/**
	 * Render the selection checkbox.
	 *
	 * @param object $item Waitlist entry.
	 * @return string
	 */
	public function column_cb( $item ) {
		return '<input type="checkbox" name="entry[]" value="' . esc_attr( (string) $item->id ) . '" aria-label="' . esc_attr__( 'Select waitlist entry', 'xinu-back-in-stock-notifier' ) . '">';
	}

	/**
	 * Render the product name and row actions.
	 *
	 * @param object $item Waitlist entry.
	 * @return string
	 */
	public function column_product( $item ) {
		$product = wc_get_product( $item->product_id );
		/* translators: %d: ID of the deleted product. */
		$name      = $product ? $product->get_name() : sprintf( __( '#%d (deleted)', 'xinu-back-in-stock-notifier' ), $item->product_id );
		$parent_id = $product ? $product->get_parent_id() : 0;
		$url       = $product ? get_edit_post_link( $parent_id ? $parent_id : $product->get_id(), '' ) : '';
		$html      = $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
		if ( ! $this->read_only ) {
			$actions = array(
				'delete' => '<button class="button-link button-link-delete" name="row_action" value="delete:' . esc_attr( (string) $item->id ) . '">' . esc_html__( 'Delete', 'xinu-back-in-stock-notifier' ) . '</button>',
			);
			if ( 'waiting' === $item->status && Queue::in_stock( $product ) ) {
				$actions['send'] = '<button class="button-link" name="row_action" value="send:' . esc_attr( (string) $item->id ) . '">' . esc_html__( 'Send now', 'xinu-back-in-stock-notifier' ) . '</button>';
			}
			$html .= $this->row_actions( $actions );
		}
		return $html;
	}

	/**
	 * Render the delivery status.
	 *
	 * @param object $item Waitlist entry.
	 * @return string
	 */
	public function column_status( $item ) {
		$status = Ui::statuses()[ $item->status ] ?? $item->status;
		$colour = 'sent' === $item->status ? 'enabled' : ( in_array( $item->status, array( 'waiting', 'queued', 'sending' ), true ) ? 'ready' : 'disabled' );
		$detail = $item->delivery_uncertain ? '<br>' . esc_html__( 'Delivery unconfirmed', 'xinu-back-in-stock-notifier' ) : '';
		return '<span class="sitetrail-bisn-status-badge ' . esc_attr( $colour ) . '">' . esc_html( $status ) . '</span>' . $detail;
	}

	/**
	 * Render a text column.
	 *
	 * @param object $item Waitlist entry.
	 * @param string $column_name Column key.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'sku':
				$product = wc_get_product( $item->product_id );
				return $product ? esc_html( $product->get_sku() ) : '—';
			case 'email':
				return esc_html( $item->email );
			case 'created_at':
			case 'notified_at':
				return $item->$column_name ? esc_html( self::date( $item->$column_name ) ) : '—';
		}
		return '';
	}

	/**
	 * Display a UTC database timestamp in the store time zone.
	 *
	 * @param string $utc Database timestamp in UTC.
	 * @return string
	 */
	public static function date( string $utc ): string {
		$time = strtotime( $utc . ' UTC' );
		return $time ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) : '';
	}
}
