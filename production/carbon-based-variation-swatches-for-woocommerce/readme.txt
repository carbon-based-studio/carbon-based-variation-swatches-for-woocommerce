=== Carbon Based Variation Swatches for WooCommerce ===
Contributors: carbonbasedstudio
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
Updated: 2026-12-09
WC requires at least: 8.0
WC tested up to: 11.3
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

= 1.0.2 =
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