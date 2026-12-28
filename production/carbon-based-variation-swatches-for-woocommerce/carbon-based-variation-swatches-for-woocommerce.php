<?php
/**
 * Plugin Name: Carbon Based Variation Swatches for WooCommerce
 * Description: Lightweight variation swatches for WooCommerce product pages and archives with pre-warmed caches and server-side default variation resolution.
 * Version:     1.0.6
 * Updated:     2026-12-28
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 * Author: Carbon Based Studio
 * Author URI: https://carbonbasedstudio.com/
 * Text Domain: carbon-based-variation-swatches-for-woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Carbon_Based_Variation_Swatches
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Whether the legacy Comic Book Shop variation swatches plugin should take precedence.
 */
function cbs_variation_swatches_legacy_plugin_active(): bool {
	if ( defined( 'CBSVS_PLUGIN_FILE' ) && false !== strpos( (string) CBSVS_PLUGIN_FILE, 'comic-book-shop-variation-swatches' ) ) {
		return true;
	}
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( 'comic-book-shop-variation-swatches/cbsvs-variation-swatches.php' );
}

/**
 * Admin notice when both plugins are on the active list during cutover.
 */
function cbs_variation_swatches_register_legacy_conflict_notice(): void {
	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'Carbon Based Variation Swatches for WooCommerce is paused while Comic Book Shop Variation Swatches is active. Deactivate the Comic Book Shop plugin to use this one.', 'carbon-based-variation-swatches-for-woocommerce' );
			echo '</p></div>';
		}
	);
}

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

require_once __DIR__ . '/includes/cbs-plugins-hub/bootstrap.php';
cbshub_plugins_hub_register( __DIR__ . '/includes/cbs-plugins-hub', '1.4.53', __FILE__ );

define( 'CBS_VARIATION_SWATCHES_VERSION', cbshub_plugins_hub_plugin_version( __FILE__ ) );
define( 'CBS_VARIATION_SWATCHES_PLUGIN_FILE', __FILE__ );
define( 'CBS_VARIATION_SWATCHES_PLUGIN_DIR', __DIR__ );
define( 'CBS_VARIATION_SWATCHES_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CBS_VARIATION_SWATCHES_PLUGIN_DIR . '/includes/class-cbs-variation-swatches-assets.php';
require_once CBS_VARIATION_SWATCHES_PLUGIN_DIR . '/includes/class-cbs-variation-swatches-settings.php';
require_once CBS_VARIATION_SWATCHES_PLUGIN_DIR . '/includes/class-cbs-variation-swatches-plugin.php';
require_once CBS_VARIATION_SWATCHES_PLUGIN_DIR . '/includes/class-cbs-variation-swatches-admin.php';

/**
 * @return CBS_Variation_Swatches_Plugin
 */
function cbs_variation_swatches_plugin(): CBS_Variation_Swatches_Plugin {
	static $instance = null;
	if ( null === $instance ) {
		$instance = new CBS_Variation_Swatches_Plugin();
	}
	return $instance;
}

register_activation_hook( __FILE__, [ 'CBS_Variation_Swatches_Settings', 'migrate_legacy_on_activation' ] );

add_action(
	'plugins_loaded',
	static function (): void {
		if ( cbs_variation_swatches_legacy_plugin_active() ) {
			cbs_variation_swatches_register_legacy_conflict_notice();
			return;
		}
		cbs_variation_swatches_plugin();
		new CBS_Variation_Swatches_Admin();
	},
	5
);