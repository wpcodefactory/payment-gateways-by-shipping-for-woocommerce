=== Payment Gateways by Shipping for WooCommerce ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas
Tags: woocommerce, payment gateways, payment gateway, shipping, ecommerce
Requires at least: 4.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.0
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Set "enable for shipping methods" for WooCommerce payment gateways.

== Description ==

**Payment Gateways by Shipping for WooCommerce** is a lightweight plugin that lets you set the **"enable for shipping methods"** option for WooCommerce payment gateways, i.e., gateways will be shown/hidden on the checkout page depending on which shipping method your customer selects.

You can choose if you want to enable/disable payment gateways by shipping methods or by shipping method instances (e.g., by shipping zones).

You can set shipping methods for any payment gateway (including custom gateways).

### 🗘 Feedback ###

* We are open to your suggestions and feedback. Thank you for using or trying out one of our plugins!
* Visit [plugin site](https://wpfactory.com/item/payment-gateways-by-shipping-for-woocommerce/).

### ℹ More ###

* The plugin is **"High-Performance Order Storage (HPOS)"** compatible.
* The plugin works with the classic checkout and the Checkout block.

== Installation ==

1. Upload the entire plugin folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Start by visiting plugin settings at "WooCommerce > Settings > Payment Gateways by Shipping".

== Frequently Asked Questions ==

= Does it work with the Checkout block? =

Yes, and with the classic checkout.

= WooCommerce already has "Enable for shipping methods". Why do I need this? =

WooCommerce has it for bank transfer, check and cash on delivery. This plugin has it for every gateway, on one page.

= Does it work when a customer pays for an order I created? =

Yes, enable "Payment links", so that the shipping method of that order is checked.

= Can it hide Apple Pay, Google Pay or PayPal buttons? =

Not always. Those buttons are added by the gateway plugin, outside of the list of payment gateways. Turn them off in that plugin.

= Why is a gateway missing? =

Enable "Log hidden gateways", open the checkout, then see "WooCommerce > Status > Logs".

== Changelog ==

= 1.7.0 - 27/12/2026 =
* Fix - Fatal error without a customer session fixed.
* Fix - "Order properties should not be accessed directly" notice fixed.
* Fix - Gateways are no longer hidden when the chosen shipping method is stored under another key.
* Feature - "Payment links" option added: check the shipping method of the order on the "Pay for order" page (disabled by default for existing stores).
* Feature - "Improved matching" option added: several packages, pickup locations and methods with similar names (disabled by default for existing stores).
* Feature - "Log hidden gateways" option added.
* Feature - Pickup locations of the Checkout block can be chosen when shipping instances are used.
* Feature - Pro - "Hide for Shipping Methods" added.
* Feature - Pro - Rules for single pickup locations added.
* Feature - Pro - "Fallback gateway" and "Message" options added for when no gateway is left.
* Dev - Admin settings restyled. All settings are in the same place.
* Dev - Admin settings - Notes added for gateways that are switched off or also limited in the WooCommerce settings.
* Dev - Cart and Checkout blocks compatibility declared.
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.4).
* Dev - WPFactory Key Manager - Library updated (to v1.1.2).
* Tested up to: 7.2.

= 1.6.1 - 23/11/2026 =
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.7).
* WC tested up to: 11.3.
* Requires PHP: 7.4.

= 1.6.0 - 11/09/2026 =
* Dev - Free version now can handle any payment gateway.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.2).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.5).
* Dev - WPFactory Key Manager - Library updated (to v1.1.1).
* WC tested up to: 11.1.
* Tested up to: 7.1.

= 1.5.2 - 23/05/2026 =
* WC tested up to: 10.7.
* Tested up to: 7.0.

= 1.5.1 - 12/09/2025 =
* WC tested up to: 10.1.

= 1.5.0 - 26/06/2025 =
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - WPFactory "Recommendations" added.
* Dev - WPFactory "Key Manager" added.
* Dev - "High-Performance Order Storage (HPOS)" compatibility.
* Dev - PHP v8.2 compatibility (dynamic properties).
* Dev - Code refactoring.
* Dev - Coding standards improved.
* WC tested up to: 9.9.
* Tested up to: 6.8.

= 1.4.5 - 30/07/2023 =
* WC tested up to: 9.1.
* Tested up to: 6.6.

= 1.4.4 - 26/09/2023 =
* WC tested up to: 8.1.
* Tested up to: 6.3.
* Update plugin icon, banner.

= 1.4.3 - 18/06/2023 =
* WC tested up to: 7.8.
* Tested up to: 6.2.

= 1.4.2 - 03/11/2022 =
* WC tested up to: 7.0.
* Tested up to: 6.1.
* Readme.txt updated.
* Deploy script added.

= 1.4.1 - 01/03/2022 =
* Fix - Admin settings - "Select all" and "Deselect all" buttons added to *all* gateways now.
* Dev - Admin settings restyled.
* Dev - Minor code refactoring.
* WC tested up to: 6.2.
* Tested up to: 5.9.

= 1.4.0 - 11/08/2021 =
* Dev - Admin settings - "Select all" and "Deselect all" buttons added.
* Dev - Plugin is initialized on the `plugins_loaded` action now.
* Dev - Localisation - `load_plugin_textdomain()` function  moved to the `init` action.
* Dev - Code refactoring.
* WC tested up to: 5.5.
* Tested up to: 5.8.

= 1.3.0 - 02/12/2020 =
* Dev - Advanced - "Reset chosen payment method" option added.
* Dev - Code refactoring.
* WC tested up to: 4.7.
* Tested up to: 5.5.

= 1.2.1 - 26/05/2020 =
* Dev - Use shipping instances - "WooCommerce Advanced Shipping" plugin compatibility added.
* WC tested up to: 4.1.
* Tested up to: 5.4.

= 1.2.0 - 19/03/2020 =
* Dev - Admin settings - Descriptions updated.
* Dev - Code refactoring.
* WC tested up to: 4.0.
* Tested up to: 5.3.

= 1.1.0 - 27/07/2019 =
* Dev - "PayPal" and "Check payments" payment gateways moved to free version.
* Dev - `alg_wc_pgbsm_shipping_methods_settings_options` filter added.
* Dev - Code refactoring.
* Dev - Admin settings - Descriptions updated; "Your settings have been reset" notice added.
* Plugin URI updated.
* WC tested up to: 3.6.
* Tested up to: 5.2.

= 1.0.0 - 25/04/2018 =
* Initial Release.

== Upgrade Notice ==

= 1.0.0 =
This is the first release of the plugin.
