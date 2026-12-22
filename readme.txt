=== PixKeel ===
Contributors: pixkeel
Tags: meta pixel, facebook pixel, google analytics, google ads, woocommerce
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add the Meta Pixel, Google Analytics 4 and a Google Ads conversion tag, with the standard WooCommerce events.

== Description ==

PixKeel adds the basic tracking tags most stores and sites need, without any coding:

* **Meta Pixel**: PageView on every page, plus ViewContent, AddToCart, InitiateCheckout and Purchase in WooCommerce. Optional <noscript> fallback and domain verification tag.
* **Google Analytics 4** through gtag.js: page_view, plus view_item, add_to_cart, begin_checkout and purchase in WooCommerce, with GA4 items.
* **Google Ads**: the global site tag and a purchase conversion (value, currency and transaction ID) when you add a conversion label.
* **WooCommerce** is optional. Ecommerce events are only added when WooCommerce is active. Compatible with High-Performance Order Storage (HPOS) and the cart and checkout blocks.
* **Consent**: works with any consent plugin that supports the [WP Consent API](https://wordpress.org/plugins/wp-consent-api/). Meta and Google Ads wait for "marketing" consent, Google Analytics for "statistics" consent.
* Logged-in administrators are not tracked (you can change this).
* Nothing is tracked until you enter an ID on the settings page.

PixKeel Pro, sold separately, adds server-side events, more platforms and advanced options on top of this plugin through its public hooks. This plugin is complete on its own and contains no locked features.

= Developers =

PixKeel has a documented extension API: an integration registry, event filters, settings sections and admin tabs, and a JavaScript API (`window.PixKeel`). See `docs/HOOKS.md` in the plugin folder.

== External services ==

PixKeel connects visitors' browsers to the services you set up. Nothing is sent until you enter an ID for a service, and, when consent is required, until the visitor gives consent through a WP Consent API compatible consent plugin. PixKeel itself sends no data to the plugin authors and makes no server-side requests.

= Meta Pixel (Meta Platforms, Inc.) =

Used to measure visits and purchases for Meta (Facebook and Instagram) ads. Loaded only when a Meta Pixel ID is entered and the Meta Pixel is switched on.

* When: on every front-end page view, and when a visitor views a product, adds a product to the cart, starts the checkout or completes an order.
* What: the browser loads `https://connect.facebook.net/en_US/fbevents.js`, which sends the page URL, referrer, browser information, IP address and Meta cookies (`_fbp`, `_fbc`) to Meta, together with event data: product IDs or SKUs, names, prices, quantities, order value, currency and order number. With the <noscript> fallback, visitors without JavaScript load an image from `https://www.facebook.com/tr`.
* Meta Business Tools Terms: https://www.facebook.com/legal/businesstech
* Meta Privacy Policy: https://www.facebook.com/privacy/policy/

= Google Analytics 4 and Google Ads (Google LLC) =

Used to measure visits and conversions in Google Analytics and Google Ads. Loaded only when a GA4 measurement ID or a Google Ads conversion ID is entered and switched on.

* When: on every front-end page view, and for the WooCommerce events listed above. Google Ads receives a conversion only on the order-received page, and only when a purchase conversion label is set.
* What: the browser loads `https://www.googletagmanager.com/gtag/js`, which sends the page URL, referrer, browser information, IP address and Google cookies (`_ga`, `_gcl_*`) to Google, together with event data: product IDs or SKUs, names, categories, prices, quantities, order value, tax, shipping, coupon, currency and order number.
* Google Analytics Terms of Service: https://marketingplatform.google.com/about/analytics/terms/us/
* Google Ads Terms: https://ads.google.com/intl/en/home/terms-of-service/
* Google Privacy Policy: https://policies.google.com/privacy

You are responsible for informing your visitors and, where the law requires it, asking for their consent.

== Installation ==

1. Install PixKeel from Plugins → Add New, or upload the `pixkeel` folder to `/wp-content/plugins/`.
2. Activate it.
3. Open PixKeel in the admin menu, enter your Meta Pixel ID, GA4 measurement ID and/or Google Ads conversion ID, and save.
4. With WooCommerce, choose which events to send under PixKeel → WooCommerce.

== Frequently Asked Questions ==

= Nothing shows up when I test the site =

Logged-in administrators are not tracked by default. Log out, use a private window, or switch off "Do not track logged-in administrators".

= Does PixKeel wait for cookie consent? =

Yes, with a consent plugin that supports the WP Consent API. Under PixKeel → Pixels → Consent you can also make pixels always wait for consent, or never.

= Is the Purchase event sent twice when the customer reloads the order page? =

No. It is printed once per order.

= Does PixKeel send events from the server (Conversions API)? =

No. This plugin only uses the browser tags. Server-side events are part of PixKeel Pro.

== Screenshots ==

1. Pixel settings with the integration status.
2. WooCommerce event settings.

== Credits ==

The settings pages use the Inter font, bundled with the plugin (no font is loaded from an external server). Copyright The Inter Project Authors (https://github.com/rsms/inter), SIL Open Font License 1.1; see `assets/fonts/OFL.txt`.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
