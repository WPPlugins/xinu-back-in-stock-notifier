<?php
/**
 * Optional partner tools shown only below the plugin's waitlist screen.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN\Admin;

defined( 'ABSPATH' ) || exit;

/** Locally rendered information with ordinary external links. */
final class Recommendations {
    /** Render the partner information without external requests. */
    public static function render(): void {
        ?>
<section id="xinu-tools-promotion" aria-label="<?php echo esc_attr__( 'Optional tools from our partner Sitetrail', 'xinu-back-in-stock-notifier' ); ?>">
  

  <div class="xp-section-heading">
    <h2><?php esc_html_e( 'More tools. More possibilities.', 'xinu-back-in-stock-notifier' ); ?></h2>
    <p><?php esc_html_e( 'Optional tools from our partner Sitetrail', 'xinu-back-in-stock-notifier' ); ?></p>
  </div>

  <article class="xp-woo-panel" aria-label="<?php echo esc_attr__( 'WooToolbox promotion', 'xinu-back-in-stock-notifier' ); ?>">
    <div class="xp-woo-intro">
      <div>
        <div class="xp-woo-brand">
          <img src="<?php echo esc_url( plugins_url( 'assets/images/partner-wootoolbox.png', SITETRAIL_BISN_FILE ) ); ?>" alt="<?php echo esc_attr__( 'WooToolbox icon', 'xinu-back-in-stock-notifier' ); ?>" width="76" height="76">
          <div>
            <p class="xp-kicker"><?php esc_html_e( 'The WooCommerce toolkit', 'xinu-back-in-stock-notifier' ); ?></p>
            <h3><?php esc_html_e( 'WooToolbox', 'xinu-back-in-stock-notifier' ); ?></h3>
            <p class="xp-byline"><?php esc_html_e( 'by Sitetrail', 'xinu-back-in-stock-notifier' ); ?></p>
          </div>
        </div>
        <h4><?php esc_html_e( 'More sales tools.', 'xinu-back-in-stock-notifier' ); ?><br><?php esc_html_e( 'Less plugin clutter.', 'xinu-back-in-stock-notifier' ); ?></h4>
        <p class="xp-summary"><?php esc_html_e( 'Improve shopping, streamline orders and bring customers back. One modular plugin. Enable only what your store needs.', 'xinu-back-in-stock-notifier' ); ?></p>
      </div>
      <div class="xp-woo-action">
        <a class="xp-link-button xp-woo-button" href="<?php echo esc_url( 'https://www.sitetrail.com/plugins/woo-toolbox/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Try WooToolbox free', 'xinu-back-in-stock-notifier' ); ?> <span aria-hidden="true">→</span></a>
        <span class="xp-trial"><?php esc_html_e( '30-day trial.', 'xinu-back-in-stock-notifier' ); ?><br><?php esc_html_e( 'Paid licence required afterwards.', 'xinu-back-in-stock-notifier' ); ?></span>
      </div>
    </div>

    <div class="xp-features">
      <section class="xp-feature-group" aria-label="<?php echo esc_attr__( 'Shopping and conversion features', 'xinu-back-in-stock-notifier' ); ?>">
        <h4><?php esc_html_e( 'Shopping & checkout', 'xinu-back-in-stock-notifier' ); ?></h4>
        <ul>
          <li><?php esc_html_e( 'Product badges', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Free-shipping progress bar', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Catalog mode & quote requests', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Product tabs & size guides', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Add to Cart text & trust messages', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Classic checkout fields, delivery notes & referral question', 'xinu-back-in-stock-notifier' ); ?></li>
        </ul>
      </section>
      <section class="xp-feature-group" aria-label="<?php echo esc_attr__( 'Order and fulfillment features', 'xinu-back-in-stock-notifier' ); ?>">
        <h4><?php esc_html_e( 'Orders & fulfilment', 'xinu-back-in-stock-notifier' ); ?></h4>
        <ul>
          <li><?php esc_html_e( 'Branded HTML invoices to download, email or print to PDF', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Customer company & tax details', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Separate order & invoice numbers', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Minimum order amount or quantity', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Custom thank-you redirects', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Supplier & dropship order emails', 'xinu-back-in-stock-notifier' ); ?></li>
        </ul>
      </section>
      <section class="xp-feature-group" aria-label="<?php echo esc_attr__( 'Customer and reporting features', 'xinu-back-in-stock-notifier' ); ?>">
        <h4><?php esc_html_e( 'Customers & reporting', 'xinu-back-in-stock-notifier' ); ?></h4>
        <ul>
          <li><?php esc_html_e( 'Product & variation restock alerts', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Customer CSV exports', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'One-time bulk email campaigns', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Per-product follow-up emails', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Monthly sales reports by email', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Staff activity feed & notification bell', 'xinu-back-in-stock-notifier' ); ?></li>
        </ul>
      </section>
    </div>
  </article>

  <div class="xp-secondary">
    <article class="xp-product xp-studio" aria-label="<?php echo esc_attr__( 'Sitetrail PR SEO and AI Search Studio promotion', 'xinu-back-in-stock-notifier' ); ?>">
      <header class="xp-product-brand">
        <img src="<?php echo esc_url( plugins_url( 'assets/images/partner-seo-studio.png', SITETRAIL_BISN_FILE ) ); ?>" alt="<?php echo esc_attr__( 'Sitetrail PR, SEO and AI Search Studio icon', 'xinu-back-in-stock-notifier' ); ?>" width="54" height="54">
        <h3><?php esc_html_e( 'Sitetrail PR, SEO &', 'xinu-back-in-stock-notifier' ); ?><br><?php esc_html_e( 'AI Search Studio', 'xinu-back-in-stock-notifier' ); ?></h3>
      </header>
      <div class="xp-product-body">
        <h4><?php esc_html_e( 'Build visibility', 'xinu-back-in-stock-notifier' ); ?><br><?php esc_html_e( 'beyond your website.', 'xinu-back-in-stock-notifier' ); ?></h4>
        <ul>
          <li><?php esc_html_e( 'AI ideas & a business-focused content calendar', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Explore 100+ independent news sites & niche blogs through NewsPass', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Templates, coverage tracking & an “As featured in” showcase', 'xinu-back-in-stock-notifier' ); ?></li>
        </ul>
        <div class="xp-product-action">
          <a class="xp-link-button" href="<?php echo esc_url( 'https://wordpress.org/plugins/sitetrail-pr-seo-ai-search-studio/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get Studio on WordPress.org', 'xinu-back-in-stock-notifier' ); ?> <span aria-hidden="true">↗</span></a>
          <span class="xp-note"><?php esc_html_e( 'Free local tools. Account and plan requirements apply to connected features.', 'xinu-back-in-stock-notifier' ); ?></span>
        </div>
      </div>
    </article>

    <article class="xp-product xp-connector" aria-label="<?php echo esc_attr__( 'Sitetrail Google Workspace Studio connector promotion', 'xinu-back-in-stock-notifier' ); ?>">
      <header class="xp-product-brand">
        <img src="<?php echo esc_url( plugins_url( 'assets/images/partner-workspace-connector.png', SITETRAIL_BISN_FILE ) ); ?>" alt="<?php echo esc_attr__( 'Sitetrail Connector for Google Workspace Studio icon', 'xinu-back-in-stock-notifier' ); ?>" width="54" height="54">
        <h3><?php esc_html_e( 'Sitetrail Connector for', 'xinu-back-in-stock-notifier' ); ?><br><?php esc_html_e( 'Google Workspace™ Studio', 'xinu-back-in-stock-notifier' ); ?></h3>
      </header>
      <div class="xp-product-body">
        <h4><?php esc_html_e( 'Automate the work', 'xinu-back-in-stock-notifier' ); ?><br><?php esc_html_e( 'behind your store.', 'xinu-back-in-stock-notifier' ); ?></h4>
        <ul>
          <li><?php esc_html_e( 'Log new WooCommerce orders in Google Sheets', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Send low-stock alerts through Gmail', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><?php esc_html_e( 'Use Gemini to prepare product drafts and WordPress content', 'xinu-back-in-stock-notifier' ); ?></li>
          <li><a class="xp-ideas-link" href="<?php echo esc_url( 'https://www.sitetrail.com/woocommerce-automations-google-workspace-studio/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( '100 Automation ideas', 'xinu-back-in-stock-notifier' ); ?></a></li>
        </ul>
        <div class="xp-product-action">
          <a class="xp-link-button" href="<?php echo esc_url( 'https://wordpress.org/plugins/sitetrail-connector-google-workspace-studio/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View connector on WordPress.org', 'xinu-back-in-stock-notifier' ); ?> <span aria-hidden="true">↗</span></a>
          <span class="xp-note"><?php esc_html_e( 'Free plugin. Paid connector service and Google Workspace Studio required.', 'xinu-back-in-stock-notifier' ); ?></span>
        </div>
      </div>
    </article>
  </div>
</section>
        <?php
    }
}
