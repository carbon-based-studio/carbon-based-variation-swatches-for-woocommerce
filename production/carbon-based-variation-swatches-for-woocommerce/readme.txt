=== Carbon Based Variation Swatches for WooCommerce ===
Contributors: carbonbasedstudio
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.6
Updated: 2026-12-28
WC requires at least: 8.0
WC tested up to: 11.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires Plugins: woocommerce

Lightweight variation swatches for WooCommerce product pages and archives.

== Description ==

Variation swatches for WooCommerce shop loops, category archives, homepage product shortcodes, related products, and single product attribute tables. Pre-warms term caches and pre-resolves default variations server-side to avoid extra queries and page-load AJAX on archives.

Settings live under **Carbon Based → Variation Swatches** when other Carbon Based Studio plugins are installed.

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/` or install from the WordPress.org plugin directory.
2. Activate **Carbon Based Variation Swatches for WooCommerce**.
3. Ensure WooCommerce is active.
4. Open **Carbon Based → Variation Swatches** to choose where swatches appear and how they look.

== Changelog ==

= 1.0.6 =
* Archive loops: show Add to Cart / Select options for variable products again (loop button was hidden by overly broad CSS).

= 1.0.5 =
* Declared compatibility with WordPress 7.2 and WooCommerce 11.4.

= 1.0.4 =
* Hub update (1.4.45): WordPress 7.2 admin menu icon alignment for the Carbon Based parent menu.

= 1.0.3 =
* Restored Appearance and Advanced settings controls on the admin screen.
* Archive button placement setting now moves swatches and the loop Add to Cart control on shop, category, and related product loops.
* Faster default variation prices on archives when products use custom attribute labels.
* Variable products that cannot show swatches keep the normal price and Add to Cart link.
* Single product variation dropdowns stay available when JavaScript is turned off.

= 1.0.2 =
* Hub update (1.4.44): adds Auto Category Thumbnails to the Carbon Based dashboard catalog.
* Tested with WordPress 7.2.

= 1.0.1 =
* Do not boot when Comic Book Shop Variation Swatches is active; settings honour an empty saved option; uninstall can remove legacy option key.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Deactivate Comic Book Shop Variation Swatches before relying on this plugin. Saves honour an empty settings row; uninstall can remove legacy option data when you opt in under Advanced.

= 1.0.0 =
First public release.