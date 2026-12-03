=== Xinu Back in Stock Notifier for Ecommerce Stores ===
Contributors: tessapilot
Tags: back in stock, out of stock, waitlist, stock alert, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let WooCommerce shoppers join a waitlist and receive an email when a product or variation is back in stock.

== Description ==
Don’t lose the sale when an item sells out. Back in Stock Notifier adds a simple “Notify me” form to out-of-stock products and variations. When stock comes back, everyone on the waitlist gets one email, sent in small batches through your normal WooCommerce email template.

= Features =
* Waitlist form on out-of-stock simple products and variations, in classic and block themes
* Works for guests and logged-in customers
* Automatic alerts when a product changes to “In stock”, including stock imports and bulk edits
* Batched sending with WooCommerce’s Action Scheduler
* Edit the email under WooCommerce > Settings > Emails
* Optional consent checkbox and double opt-in
* An unsubscribe link in every alert, plus one-click unsubscribe on eligible HTTPS mail setups
* Subscriber list with filters, CSV export and “Notify now”
* Waitlist count per product
* Spam protection without captchas: honeypot and rate limits
* Privacy tools: personal data export and erasure, suggested privacy policy text, automatic clean-up
* Compatible with High-Performance Order Storage and the Cart & Checkout blocks
* No tracking or additional service required. The plugin uses the store’s existing mail setup.

= Shortcode =
`[sitetrail_bisn_form]` shows the form for the current product. Use `[sitetrail_bisn_form product_id="123"]` for a specific product or variation.

== Installation ==
1. Install and activate WooCommerce.
2. Install and activate Xinu Back in Stock Notifier for Ecommerce Stores.
3. Go to WooCommerce > Back in Stock to review the form settings.
4. Optionally, edit the email under WooCommerce > Settings > Emails > Back in stock alert.

== Frequently Asked Questions ==

= Does it work with variable products? =
Yes. Shoppers can join the waitlist for a specific sold-out variation, like one size or color, and only get an email when that exact option is back in stock. Simple products are supported too. For grouped products, the form appears on each child product's page. External/affiliate products have no stock, so they aren't supported.

= Where does the "Notify me" form appear? =
Automatically on out-of-stock products and variations, in both classic and block themes. To place it somewhere else, use the shortcode [sitetrail_bisn_form], or [sitetrail_bisn_form product_id="123"] for a specific product or variation.

= My store hides out-of-stock products. Can shoppers still sign up? =
Yes. Out-of-stock products stay reachable at their own URL, and on variable products the form lists the sold-out options your store hides from the dropdown.

= Do guests need an account? =
No. Guests and logged-in customers can both join a waitlist with just their email address.

= When are the back-in-stock emails sent? =
As soon as a product or variation changes to "In stock", whether by manual edit, bulk edit or stock import. Emails go out in small batches through WooCommerce's Action Scheduler, so large waitlists don't slow your site. You can see the queue under WooCommerce > Status > Scheduled Actions.

= Can I customize the email? =
Yes. Alerts use your normal WooCommerce email template, and you can edit the text under WooCommerce > Settings > Emails.

= Can I see who is waiting and notify them manually? =
Yes. The subscriber list shows every signup with filters, a waitlist count per product, CSV export and a "Notify now" button.

= Do I need an external email service or account? =
No. There's no signup, API key or tracking. Alerts are sent through your store's existing mail setup, and entries are stored in your own WordPress database.

= Is it GDPR friendly? =
Yes. You can add an optional consent checkbox and double opt-in. The plugin stores only the email address, product, dates, language, account ID if logged in, and consent time if used. It supports WordPress's personal data export and erasure tools, suggests privacy policy text, and cleans up old entries automatically.

= How do shoppers unsubscribe? =
Every alert includes an unsubscribe link. Mail apps can also show one-click unsubscribe on HTTPS stores whose mail provider DKIM-signs the List-Unsubscribe headers.

= How does it stop spam signups? =
With a hidden honeypot field and rate limits, so there are no captchas to annoy real shoppers.

= Does it work with caching, HPOS and the block checkout? =
Yes. On cached pages the form refreshes its security token automatically, and the plugin is compatible with High-Performance Order Storage and the Cart & Checkout blocks.

= Is there a version with more features? =
This plugin covers the essentials of back-in-stock alerts. For deeper WooCommerce features, such as product badges, catalog mode and quote requests, a free-shipping progress bar, sequential order numbers and PDF invoices, we recommend [Woo Toolbox by Sitetrail](https://www.sitetrail.com/plugins/woo-toolbox/).

== Screenshots ==
1. The waitlist form on an out-of-stock product.
2. The form on a variable product with a sold-out option.
3. The settings screen.
4. The subscriber list with filters and export.
5. The back-in-stock email in the store’s WooCommerce template.
6. The waitlist count on the product edit screen, with Notify now.

== Changelog ==
= 1.0.1 =
* Prepare the Xinu-branded plugin for directory review and shorten its listing description.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==
= 1.0.1 =
Updates the plugin’s directory listing and translation metadata.

= 1.0.0 =
Initial release.
