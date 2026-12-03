<?php
/**
 * Stock alert counts on WooCommerce product screens.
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

/** Stock alert counts on WooCommerce product screens. */
final class ProductCount {
	/**
	 * Counts for products on the current list page.
	 *
	 * @var array|null
	 */
	private static $counts;

	/** Register the WordPress and WooCommerce callbacks for this module. */
	public static function register(): void {
		add_filter( 'manage_edit-product_columns', array( self::class, 'columns' ) );
		add_action( 'manage_product_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		add_action( 'add_meta_boxes_product', array( self::class, 'metabox' ) );
		add_action( 'admin_footer-post.php', array( self::class, 'notify_form' ) );
	}

	/**
	 * Add the waitlist column for users with access.
	 *
	 * @param array $columns Current Products table columns.
	 * @return array
	 */
	public static function columns( array $columns ): array {
		if ( current_user_can( Plugin::capability() ) && 'yes' === Settings::get( 'products_column' ) ) {
			$columns['sitetrail_bisn'] = __( 'Waitlist', 'xinu-back-in-stock-notifier' );
		}
		return $columns;
	}

	/**
	 * Display the waiting count for a product on the Products screen.
	 *
	 * @param string $column Column key being rendered.
	 * @param int    $id ID of the product or waitlist entry.
	 */
	public static function column( string $column, int $id ): void {
		if ( 'sitetrail_bisn' !== $column || ! current_user_can( Plugin::capability() ) ) {
			return;
		}
		if ( null === self::$counts ) {
			global $wp_query;
			$ids          = wp_list_pluck( $wp_query->posts ?? array(), 'ID' );
			self::$counts = Install::ensure() ? Repository::product_counts( $ids ) : array();
		}
		echo '<a href="' . esc_url( Page::url( array( 'product' => $id ) ) . '#sitetrail-bisn-entries' ) . '">' . esc_html( number_format_i18n( self::$counts[ $id ]->amount ?? 0 ) ) . '</a>';
	}

	/** Add the waitlist summary to the classic product editor. */
	public static function metabox(): void {
		if ( current_user_can( Plugin::capability() ) ) {
			add_meta_box( 'sitetrail-bisn-waitlist-count', __( 'Back in stock waitlist', 'xinu-back-in-stock-notifier' ), array( self::class, 'panel' ), 'product', 'side' );
		}
	}

	/**
	 * Display current waitlist counts and the product notification button.
	 *
	 * @param \WP_Post $post WordPress product or variation post.
	 */
	public static function panel( \WP_Post $post ): void {
		$rows   = Install::ensure() ? Repository::detail_counts( $post->ID ) : array();
		$labels = Ui::statuses();
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ $row->product_id ][ $row->status ] = $row->amount;
		}
		if ( ! $counts ) {
			echo '<p>' . esc_html__( 'No waitlist entries for this product.', 'xinu-back-in-stock-notifier' ) . '</p>';
		}
		foreach ( $counts as $id => $by_status ) {
			if ( $id !== $post->ID ) {
				$product = wc_get_product( $id );
				if ( $product ) {
					$variation = $product instanceof \WC_Product_Variation ? wc_get_formatted_variation( $product, true, true ) : '';
					echo '<h4>' . esc_html( $variation ? $variation : $product->get_name() ) . '</h4>';
				}
			}
			echo '<ul>';
			foreach ( $by_status as $status => $amount ) {
				echo '<li>' . esc_html( ( $labels[ $status ] ?? $status ) . ' · ' . number_format_i18n( $amount ) ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p><a href="' . esc_url( Page::url( array( 'product' => $post->ID ) ) . '#sitetrail-bisn-entries' ) . '">' . esc_html__( 'View entries', 'xinu-back-in-stock-notifier' ) . '</a></p>';
		if ( ! Plugin::handoff_active() ) {
			$can_send = (bool) self::notify_targets( $rows );
			?>
			<button class="button" type="submit" form="sitetrail-bisn-notify-form" <?php disabled( ! $can_send ); ?>><?php esc_html_e( 'Notify now', 'xinu-back-in-stock-notifier' ); ?></button>
			<?php if ( ! $can_send ) : ?>
				<p class="description"><?php esc_html_e( 'Available when an in-stock item has shoppers waiting.', 'xinu-back-in-stock-notifier' ); ?></p>
			<?php endif; ?>
			<?php
		}
	}

	/**
	 * Find in-stock product IDs with waiting subscribers.
	 *
	 * @param array $rows Waitlist counts by product and status.
	 * @return array
	 */
	public static function notify_targets( array $rows ): array {
		$targets = array();
		if ( ! Plugin::active() ) {
			return $targets;
		}
		foreach ( $rows as $row ) {
			$id = (int) $row->product_id;
			if ( 'waiting' === $row->status && Queue::in_stock( wc_get_product( $id ) ) ) {
				$targets[ $id ] = (int) $row->amount;
			}
		}
		return $targets;
	}

	/** Render the product notification POST form outside the product edit form. */
	public static function notify_form(): void {
		global $post;
		if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type || ! current_user_can( Plugin::capability() ) || Plugin::handoff_active() ) {
			return;
		}
		?>
		<form hidden id="sitetrail-bisn-notify-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="sitetrail_bisn_notify">
			<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $post->ID ); ?>">
			<?php wp_nonce_field( Nonces::NOTIFY, Nonces::FIELD ); ?>
		</form>
		<?php
	}
}
