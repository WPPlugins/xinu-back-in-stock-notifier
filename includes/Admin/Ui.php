<?php
/**
 * Waitlist settings and subscriber screen.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Admin;

use Sitetrail\BISN\Nonces;
use Sitetrail\BISN\Plugin;
use Sitetrail\BISN\Settings;

defined( 'ABSPATH' ) || exit;

/** Waitlist settings and subscriber screen. */
final class Ui {
	/**
	 * Return the translated labels for waitlist statuses.
	 *
	 * @return array
	 */
	public static function statuses(): array {
		return array(
			'pending' => __( 'Pending', 'xinu-back-in-stock-notifier' ),
			'waiting' => __( 'Waiting', 'xinu-back-in-stock-notifier' ),
			'queued'  => __( 'Queued', 'xinu-back-in-stock-notifier' ),
			'sending' => __( 'Sending', 'xinu-back-in-stock-notifier' ),
			'sent'    => __( 'Sent', 'xinu-back-in-stock-notifier' ),
			'failed'  => __( 'Failed', 'xinu-back-in-stock-notifier' ),
		);
	}

	/**
	 * Render the waitlist admin page for an authorized user.
	 *
	 * @param ListTable $table Subscriber table already prepared for this request.
	 */
	public static function render( ListTable $table ): void {
		$passive = Plugin::handoff_active();
		?>
		<div class="wrap sitetrail-bisn-settings-page">
			<?php $enabled = Plugin::active(); ?>
			<header class="sitetrail-bisn-welcome">
				<div class="sitetrail-bisn-welcome-copy">
					<div class="sitetrail-bisn-welcome-brand">
						<span class="sitetrail-bisn-brand-name">Sitetrail</span>
						<span class="sitetrail-bisn-status-badge <?php echo $enabled ? 'enabled' : 'disabled'; ?>"><?php $enabled ? esc_html_e( 'Enabled', 'xinu-back-in-stock-notifier' ) : esc_html_e( 'Disabled', 'xinu-back-in-stock-notifier' ); ?></span>
					</div>
					<h1><?php esc_html_e( 'Back in Stock Notifier', 'xinu-back-in-stock-notifier' ); ?></h1>
					<p><?php esc_html_e( 'Let shoppers join a waitlist and email them when their item is back in stock.', 'xinu-back-in-stock-notifier' ); ?></p>
					<div class="sitetrail-bisn-welcome-actions">
						<a class="button sitetrail-bisn-welcome-primary" href="#sitetrail-bisn-entries"><?php esc_html_e( 'View waitlist entries', 'xinu-back-in-stock-notifier' ); ?></a>
						<a class="button sitetrail-bisn-welcome-secondary" href="<?php echo esc_url( Page::email_url() ); ?>"><?php esc_html_e( 'Edit stock alert email', 'xinu-back-in-stock-notifier' ); ?></a>
					</div>
				</div>
				<div class="sitetrail-bisn-welcome-art" aria-hidden="true">
					<img src="<?php echo esc_url( add_query_arg( 'ver', SITETRAIL_BISN_VERSION, plugins_url( 'assets/images/notifier-mark.png', SITETRAIL_BISN_FILE ) ) ); ?>" alt="" width="128" height="128">
				</div>
			</header>
			<?php self::notices( $passive ); ?>
			<details class="sitetrail-bisn-context-help">
				<summary><?php esc_html_e( 'Quick help for this screen', 'xinu-back-in-stock-notifier' ); ?></summary>
				<div class="sitetrail-bisn-help-grid">
					<div><h3><?php esc_html_e( 'When alerts send', 'xinu-back-in-stock-notifier' ); ?></h3><p><?php esc_html_e( 'Alerts go into the WooCommerce queue when a product or variation returns to stock.', 'xinu-back-in-stock-notifier' ); ?></p></div>
					<div><h3><?php esc_html_e( 'Quick start', 'xinu-back-in-stock-notifier' ); ?></h3><ol><li><?php esc_html_e( 'Enable the waitlist and save your settings.', 'xinu-back-in-stock-notifier' ); ?></li><li><?php esc_html_e( 'Join the waitlist on a sold-out product.', 'xinu-back-in-stock-notifier' ); ?></li><li><?php esc_html_e( 'Restock the product and check the alert.', 'xinu-back-in-stock-notifier' ); ?></li></ol></div>
					<div><h3><?php esc_html_e( 'On your storefront', 'xinu-back-in-stock-notifier' ); ?></h3><p><?php esc_html_e( 'Display the form automatically or add it with the shortcode.', 'xinu-back-in-stock-notifier' ); ?> <code>[sitetrail_bisn_form]</code></p></div>
				</div>
			</details>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sitetrail_bisn_save">
				<?php wp_nonce_field( Nonces::SAVE, Nonces::FIELD ); ?>
				<fieldset class="sitetrail-bisn-fields" <?php disabled( $passive ); ?>>
					<?php
					foreach ( Settings::sections() as $legend => $fields ) {
						self::section( $legend, $fields );
					}
					?>
				</fieldset>
				<?php if ( ! $passive ) : ?>
					<div class="sitetrail-bisn-sticky-save">
						<div class="sitetrail-bisn-sticky-inner"><?php submit_button( __( 'Save settings', 'xinu-back-in-stock-notifier' ), 'primary large', 'sitetrail_bisn_save', false ); ?></div>
					</div>
				<?php endif; ?>
			</form>
			<?php self::entries( $table, $passive ); ?>
			<?php Recommendations::render(); ?>
		</div>
		<?php
	}

	/**
	 * Display the result of administrative actions and delivery warnings.
	 *
	 * @param bool $passive Whether the waitlist is in read-only mode.
	 */
	private static function notices( bool $passive ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice using fixed text.
		$saved = isset( $_GET['settings-saved'] ) && is_string( $_GET['settings-saved'] ) ? sanitize_key( wp_unslash( $_GET['settings-saved'] ) ) : '';
		if ( '1' === $saved ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Settings saved.', 'xinu-back-in-stock-notifier' ) . '</p></div>';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice. Operation is allowlisted below.
		$operation = isset( $_GET['operation'] ) && is_string( $_GET['operation'] ) ? sanitize_key( wp_unslash( $_GET['operation'] ) ) : '';
		if ( in_array( $operation, array( 'delete', 'send' ), true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only integer count.
			$done = isset( $_GET['processed'] ) && is_string( $_GET['processed'] ) ? absint( wp_unslash( $_GET['processed'] ) ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only integer count.
			$skipped = isset( $_GET['skipped'] ) && is_string( $_GET['skipped'] ) ? absint( wp_unslash( $_GET['skipped'] ) ) : 0;
			/* translators: 1: processed entries, 2: skipped entries. */
			$format = 'delete' === $operation ? __( '%1$d deleted, %2$d skipped.', 'xinu-back-in-stock-notifier' ) : __( '%1$d queued, %2$d skipped.', 'xinu-back-in-stock-notifier' );
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( $format, $done, $skipped ) ) . '</p></div>';
		}
		$email = WC()->mailer()->get_emails()['Sitetrail_BISN_Back_In_Stock'] ?? null;
		if ( $email && ! $email->is_enabled() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'WooCommerce currently has the stock alert email disabled.', 'xinu-back-in-stock-notifier' ) . ' <a href="' . esc_url( Page::email_url() ) . '">' . esc_html__( 'Email settings', 'xinu-back-in-stock-notifier' ) . '</a></p></div>';
		}
		if ( $passive ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Back-in-stock alerts on this store are handled elsewhere. Your existing entries are available here in read-only mode.', 'xinu-back-in-stock-notifier' ) . '</p>';
			$date = ListTable::date( (string) get_option( 'sitetrail_bisn_handoff_at', '' ) );
			if ( '' !== $date ) {
				/* translators: %s: date the entries were copied. */
				echo '<p>' . esc_html( sprintf( __( 'Entries were copied on %s.', 'xinu-back-in-stock-notifier' ), $date ) ) . '</p>';
			}
			echo '</div>';
		}
	}

	/**
	 * Render the settings fields for a section.
	 *
	 * @param string $legend Translated section heading.
	 * @param array  $fields Field definitions for the section.
	 */
	private static function section( string $legend, array $fields ): void {
		?>
		<section class="sitetrail-bisn-card">
			<h2><?php echo esc_html( $legend ); ?></h2>
			<?php if ( isset( $fields['batch_size'] ) ) : ?>
				<p><?php esc_html_e( 'Edit email subjects, headings, and wording in WooCommerce.', 'xinu-back-in-stock-notifier' ); ?>
					<a href="<?php echo esc_url( Page::email_url() ); ?>"><?php esc_html_e( 'Restock alert', 'xinu-back-in-stock-notifier' ); ?></a>
					<span aria-hidden="true">·</span>
					<a href="<?php echo esc_url( Page::email_url( 'confirm' ) ); ?>"><?php esc_html_e( 'Signup confirmation', 'xinu-back-in-stock-notifier' ); ?></a>
				</p>
			<?php elseif ( isset( $fields['delete_data'] ) ) : ?>
				<p><?php esc_html_e( 'Deleting the plugin keeps your data by default. Enable the option below if you want that action to erase your data permanently.', 'xinu-back-in-stock-notifier' ); ?></p>
			<?php endif; ?>
			<table class="form-table" role="presentation"><tbody>
				<?php foreach ( $fields as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( 'sitetrail-bisn-' . $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td>
							<input id="<?php echo esc_attr( 'sitetrail-bisn-' . $key ); ?>" name="<?php echo esc_attr( 'settings[' . $key . ']' ); ?>" type="<?php echo esc_attr( $field[2] ); ?>"
							<?php if ( 'checkbox' === $field[2] ) : ?>
								value="yes" <?php checked( Settings::get( $key ), 'yes' ); ?>
							<?php elseif ( 'number' === $field[2] ) : ?>
								min="<?php echo esc_attr( (string) $field[3] ); ?>" max="<?php echo esc_attr( (string) $field[4] ); ?>" value="<?php echo esc_attr( (string) Settings::get( $key ) ); ?>"
							<?php else : ?>
								class="regular-text" value="<?php echo esc_attr( Settings::get( $key ) ); ?>"
							<?php endif; ?>>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody></table>
		</section>
		<?php
	}

	/**
	 * Render the subscriber list and its filters and actions.
	 *
	 * @param ListTable $table Subscriber table already prepared for this request.
	 * @param bool      $passive Whether the waitlist is in read-only mode.
	 */
	private static function entries( ListTable $table, bool $passive ): void {
		$filters = Page::filters();
		$export  = wp_nonce_url( add_query_arg( array_merge( $filters, array( 'action' => 'sitetrail_bisn_export' ) ), admin_url( 'admin-post.php' ) ), Nonces::EXPORT );
		$product = isset( $filters['product'] ) ? wc_get_product( $filters['product'] ) : null;
		?>
		<section id="sitetrail-bisn-entries" class="sitetrail-bisn-card">
			<div class="sitetrail-bisn-title"><h2><?php esc_html_e( 'Waitlist entries', 'xinu-back-in-stock-notifier' ); ?></h2><a class="button" href="<?php echo esc_url( $export ); ?>"><?php esc_html_e( 'Export CSV', 'xinu-back-in-stock-notifier' ); ?></a></div>
			<form class="sitetrail-bisn-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>#sitetrail-bisn-entries">
				<input type="hidden" name="page" value="sitetrail-bisn">
				<select name="status" aria-label="<?php esc_attr_e( 'Filter by status', 'xinu-back-in-stock-notifier' ); ?>">
					<option value=""><?php esc_html_e( 'All statuses', 'xinu-back-in-stock-notifier' ); ?></option>
					<?php foreach ( self::statuses() as $status => $label ) : ?>
						<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $filters['status'] ?? '', $status ); ?>><?php echo esc_html( $label . ' (' . number_format_i18n( $table->counts()[ $status ] ?? 0 ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
				<select class="wc-product-search sitetrail-bisn-product-search" name="product" data-placeholder="<?php esc_attr_e( 'Find a product…', 'xinu-back-in-stock-notifier' ); ?>" data-allow_clear="true" data-action="woocommerce_json_search_products_and_variations" aria-label="<?php esc_attr_e( 'Filter by product', 'xinu-back-in-stock-notifier' ); ?>">
					<?php
					if ( $product ) :
						?>
						<option value="<?php echo esc_attr( (string) $product->get_id() ); ?>" selected><?php echo esc_html( $product->get_formatted_name() ); ?></option><?php endif; ?>
				</select>
				<input type="search" name="email" value="<?php echo esc_attr( $filters['email'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Search email', 'xinu-back-in-stock-notifier' ); ?>" aria-label="<?php esc_attr_e( 'Search email', 'xinu-back-in-stock-notifier' ); ?>">
				<button class="button"><?php esc_html_e( 'Filter', 'xinu-back-in-stock-notifier' ); ?></button>
			</form>
			<?php if ( $passive ) : ?>
				<?php $table->display(); ?>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-sitetrail-bisn-confirm-delete="<?php esc_attr_e( 'Delete the selected waitlist entries?', 'xinu-back-in-stock-notifier' ); ?>">
					<input type="hidden" name="action" value="sitetrail_bisn_manage">
					<?php
					wp_nonce_field( Nonces::BULK, Nonces::FIELD );
					wp_nonce_field( Nonces::DELETE, 'nonce_delete', false );
					wp_nonce_field( Nonces::SEND_NOW, 'nonce_send', false );
					?>
					<div class="sitetrail-bisn-filters">
						<select name="bulk_action" aria-label="<?php esc_attr_e( 'Bulk actions', 'xinu-back-in-stock-notifier' ); ?>">
							<option value=""><?php esc_html_e( 'Bulk actions', 'xinu-back-in-stock-notifier' ); ?></option>
							<option value="delete"><?php esc_html_e( 'Delete', 'xinu-back-in-stock-notifier' ); ?></option>
							<option value="send"><?php esc_html_e( 'Send now', 'xinu-back-in-stock-notifier' ); ?></option>
						</select>
						<button class="button" type="submit"><?php esc_html_e( 'Apply', 'xinu-back-in-stock-notifier' ); ?></button>
					</div>
					<?php $table->display(); ?>
				</form>
			<?php endif; ?>
		</section>
		<?php
	}
}
