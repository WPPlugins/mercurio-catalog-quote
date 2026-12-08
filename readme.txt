=== Mercurio Catalog & Quote for WooCommerce ===
Contributors: mercuriocreations
Tags: catalog mode, request a quote, enquiry, inquiry, hide prices
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires Plugins: woocommerce
WC requires at least: 11.3
WC tested up to: 11.3

Catalog mode for WooCommerce: hide add-to-cart and prices, close the cart, and take quote enquiries or inquiries from product pages.

== Description ==

Mercurio Catalog & Quote turns a WooCommerce shop into a product catalog (catalogue). It is for shops that sell on enquiry or inquiry, sell to trade customers, or do not take payment online.

**Free features**

* **Catalog mode.** One switch removes add-to-cart buttons from the shop, product pages and block templates, and sends visitors who open the cart or checkout to the shop page. Thank-you and pay-for-order pages keep working for existing orders.
* **Hide prices.** One switch hides product prices, including variable product price ranges. It works with or without catalog mode.
* **Request a quote.** A short form on each product page: name, email, optional phone, message. Each enquiry (or inquiry) is stored as a private "Quote request" under WooCommerce and emailed to the enquiry address (the site admin email by default). The form has a spam trap, a per-connection limit of five enquiries per ten minutes. It keeps only a salted hash of the connection address, for ten minutes.
* **No nag screens, no tracking, no external requests.** The plugin makes no calls to other services.
* **HPOS compatible.** Enquiries are not stored as WooCommerce orders.

**Limits**

* Catalog mode closes the add-to-cart paths that WooCommerce and the block editor expose. Theme-specific cart icons are not always covered. Site owners can hide them with custom CSS.
* The enquiry form appears under the product summary on classic themes, and in place of the add-to-cart block on block themes.

== Installation ==

1. Install and activate WooCommerce 11.3 or later.
2. Upload the plugin in Plugins > Add New, or use the zip from this page. Activate it.
3. Open WooCommerce > Catalog & Quote. Choose the options you need and enter the enquiry email address.

Clean uninstall: deleting the plugin removes its settings and all stored quote requests.

== Frequently Asked Questions ==

= Can customers still check out? =

Not while catalog mode is on. Cart and checkout pages redirect to the shop. Turn catalog mode off to restore ordering. Existing orders can still be paid and viewed on their thank-you and pay pages.

= How do catalog mode and quote requests work together? =

With catalog mode on, add-to-cart is removed from product pages. If the request-a-quote form is switched on, it appears under the product summary on classic themes and replaces the add-to-cart block on block themes. Cart and checkout redirect to the shop. A quote request is not added to a cart and does not create an order. To hide the form, turn off "Request a quote" under WooCommerce > Catalog & Quote. To restore add-to-cart, turn catalog mode off.

= Where are enquiries and inquiries stored? =

In WooCommerce > Quote requests, as private posts. Only users who can manage WooCommerce can read them. Deleting the plugin deletes them.

= Does it need WooCommerce's own quote or B2B plugin? =

No. It works alone. It does not change prices, tax or shipping.

= Does it work with my theme? =

It uses WooCommerce's own hooks and block filters, so it should work with any theme that follows WooCommerce's templates. It was tested on the default WordPress theme with WordPress 7.1.5 and WooCommerce 11.3.1.

== Changelog ==

= 0.1.1 =
* Readme only: search tags, enquiry and inquiry wording, a FAQ on how catalog mode and quote requests work together, and the block theme placement of the form corrected. No functional code change; version number bumped.

= 0.1.0 =
* First release: catalog mode, hide prices, request-a-quote form, quote requests stored as private posts and emailed to the admin.
