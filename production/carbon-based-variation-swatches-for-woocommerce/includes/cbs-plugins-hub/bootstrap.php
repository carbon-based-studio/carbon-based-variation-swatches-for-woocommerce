<?php
/**
 * Carbon Based Studio plugins hub — bootstrap (bundled in feature plugins).
 *
 * Safe to require from multiple CBS plugins: each plugin ships its own copy under
 * includes/cbs-plugins-hub/ (different paths), so definitions are guarded once globally.
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'cbshub_plugins_hub_register' ) ) {
	/**
	 * Register a bundled hub copy shipped with a feature plugin.
	 * The newest version among all registered copies is loaded on plugins_loaded.
	 *
	 * Prefixed cbshub_plugins_hub_* (not per-plugin prefix) so every Carbon Based plugin bundles the same API.
	 *
	 * @param string $hub_dir      Absolute path to the includes/cbs-plugins-hub directory.
	 * @param string $version      Semver bundled with this feature plugin.
	 * @param string $plugin_file  Main plugin file path (for asset URLs). Default empty.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_register( string $hub_dir, string $version, string $plugin_file = '' ): void {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared hub registry key.
		if ( ! isset( $GLOBALS['cbshub_plugins_hub_candidates'] ) ) {
			$GLOBALS['cbshub_plugins_hub_candidates'] = [];
		}
		$GLOBALS['cbshub_plugins_hub_candidates'][] = [
			'dir'         => trailingslashit( $hub_dir ),
			'version'     => $version,
			'plugin_file' => $plugin_file,
		];
		// phpcs:enable
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_plugin_version' ) ) {
	/**
	 * Feature plugin version from the main file header (Plugins list source of truth).
	 *
	 * Use for CBS*_VERSION constants so settings headers cannot drift from Version:.
	 *
	 * @param string $plugin_file Absolute path to the main plugin PHP file.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_plugin_version( string $plugin_file ): string {
		static $cache = [];

		if ( isset( $cache[ $plugin_file ] ) ) {
			return $cache[ $plugin_file ];
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$data    = get_plugin_data( $plugin_file, false, false );
		$version = isset( $data['Version'] ) ? trim( (string) $data['Version'] ) : '';
		if ( $version === '' ) {
			$version = '0.0.0';
		}

		$cache[ $plugin_file ] = $version;
		return $version;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_asset_version' ) ) {
	/**
	 * Cache-bust enqueued CSS/JS: plugin Version: plus filemtime.
	 *
	 * Use as the $ver argument to wp_enqueue_style/script for plugin-owned files.
	 * WordPress core / WooCommerce handles stay on their own versions.
	 *
	 * @param string $file_path      Absolute path to the CSS/JS file.
	 * @param string $plugin_version Feature plugin Version: (CBS*_VERSION).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_asset_version( string $file_path, string $plugin_version ): string {
		$plugin_version = trim( $plugin_version );
		if ( $plugin_version === '' ) {
			$plugin_version = '0.0.0';
		}
		if ( $file_path !== '' && is_readable( $file_path ) ) {
			$mtime = filemtime( $file_path );
			if ( $mtime !== false ) {
				return $plugin_version . '.' . (string) $mtime;
			}
		}

		return $plugin_version;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_effective_version' ) ) {
	/**
	 * Hub semver for arbitration: on-disk VERSION file wins over the register() string.
	 *
	 * @param array{dir: string, version?: string} $candidate Registered hub bundle.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_effective_version( array $candidate ): string {
		$dir = isset( $candidate['dir'] ) ? (string) $candidate['dir'] : '';
		if ( $dir !== '' ) {
			$version_file = $dir . 'VERSION';
			if ( is_readable( $version_file ) ) {
				$disk = trim( (string) file_get_contents( $version_file ) );
				if ( $disk !== '' ) {
					return $disk;
				}
			}
		}

		return isset( $candidate['version'] ) ? (string) $candidate['version'] : '';
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_candidate_class_mtime' ) ) {
	/**
	 * Tie-breaker when multiple bundles share the same effective hub version.
	 *
	 * @param array{dir: string} $candidate Registered hub bundle.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_candidate_class_mtime( array $candidate ): int {
		$dir  = isset( $candidate['dir'] ) ? (string) $candidate['dir'] : '';
		$file = $dir . 'class-cbs-plugins-hub.php';
		return is_readable( $file ) ? (int) filemtime( $file ) : 0;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_rank_candidates' ) ) {
	/**
	 * Rank hub bundles: highest effective version, then newest class-cbs-plugins-hub.php.
	 *
	 * @param array<int, array{dir: string, version?: string, plugin_file?: string}> $candidates Raw registrations.
	 * @return array<int, array{dir: string, version: string, plugin_file: string, effective_version: string, class_mtime: int}>
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_rank_candidates( array $candidates ): array {
		$ranked = [];
		foreach ( $candidates as $candidate ) {
			if ( ! isset( $candidate['dir'] ) || ! is_string( $candidate['dir'] ) || $candidate['dir'] === '' ) {
				continue;
			}
			$ranked[] = [
				'dir'               => $candidate['dir'],
				'version'           => isset( $candidate['version'] ) ? (string) $candidate['version'] : '',
				'plugin_file'       => isset( $candidate['plugin_file'] ) ? (string) $candidate['plugin_file'] : '',
				'effective_version' => cbshub_plugins_hub_effective_version( $candidate ),
				'class_mtime'       => cbshub_plugins_hub_candidate_class_mtime( $candidate ),
			];
		}

		usort(
			$ranked,
			static function ( array $a, array $b ): int {
				$version_cmp = version_compare( $b['effective_version'], $a['effective_version'] );
				if ( 0 !== $version_cmp ) {
					return $version_cmp;
				}
				return $b['class_mtime'] <=> $a['class_mtime'];
			}
		);

		return $ranked;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_load_newest' ) ) {
	/**
	 * Load the best registered hub bundle once per request (version + filemtime arbitration).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_load_newest(): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared hub registry key.
		$candidates = $GLOBALS['cbshub_plugins_hub_candidates'] ?? [];
		if ( empty( $candidates ) ) {
			return;
		}

		$ranked = cbshub_plugins_hub_rank_candidates( $candidates );
		if ( $ranked === [] ) {
			return;
		}

		$best = $ranked[0];

		if ( defined( 'CBSHUB_PLUGINS_HUB_VERSION' )
			&& version_compare( CBSHUB_PLUGINS_HUB_VERSION, $best['effective_version'], '>=' ) ) {
			return;
		}

		$file = $best['dir'] . 'class-cbs-plugins-hub.php';
		if ( ! is_readable( $file ) ) {
			return;
		}

		if ( ! defined( 'CBSHUB_PLUGINS_HUB_DIR' ) ) {
			define( 'CBSHUB_PLUGINS_HUB_DIR', $best['dir'] );
		}

		if ( ! class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			require_once $file;
		}

		CBSHUB_Plugins_Hub::register_asset_candidates( $ranked );
		CBSHUB_Plugins_Hub::init( $best['effective_version'], $best['dir'], $best['plugin_file'] );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_register_admin_branded_screen' ) ) {
	/**
	 * Register a branded Carbon Based admin screen (shared shell, header, nav, buttons).
	 *
	 * @param string               $page_slug Admin page query arg.
	 * @param array<string, mixed> $args      type (settings|app), subnav (bool), text_domain, toast (bool).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_register_admin_branded_screen( string $page_slug, array $args = [] ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return;
		}
		CBSHUB_Plugins_Hub::register_admin_branded_screen( $page_slug, $args );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_register_settings_ui_persist' ) ) {
	/**
	 * Keep the active tab and open disclosures through settings save.
	 *
	 * @param string               $page_slug Admin page query arg.
	 * @param array<string, mixed> $args      option_group, admin_post_actions, tabs, tab_aliases, default_tab, storage_prefix, id_prefix, form_selector.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_register_settings_ui_persist( string $page_slug, array $args = [] ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return;
		}
		CBSHUB_Plugins_Hub::register_settings_ui_persist( $page_slug, $args );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_echo_disclosure_open' ) ) {
	/**
	 * Shared +/− disclosure markup (native details/summary).
	 *
	 * @param string $id          Element id.
	 * @param string $label       Summary label (already translated).
	 * @param bool   $open        Force open (also opened from the save redirect).
	 * @param string $extra_class Optional extra class (warning variant, plugin prefix).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_echo_disclosure_open( string $id, string $label, bool $open = false, string $extra_class = '' ): void {
		if ( class_exists( 'CBSHUB_Plugins_Hub_Settings_UI', false ) ) {
			CBSHUB_Plugins_Hub_Settings_UI::echo_disclosure_open( $id, $label, $open, $extra_class );
			return;
		}
		echo '<details id="' . esc_attr( $id ) . '"' . ( $open ? ' open' : '' ) . '>';
		echo '<summary>' . esc_html( $label ) . '</summary>';
		echo '<div>';
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_echo_disclosure_close' ) ) {
	/**
	 * Close a disclosure opened with cbshub_plugins_hub_echo_disclosure_open().
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_echo_disclosure_close(): void {
		if ( class_exists( 'CBSHUB_Plugins_Hub_Settings_UI', false ) ) {
			CBSHUB_Plugins_Hub_Settings_UI::echo_disclosure_close();
			return;
		}
		echo '</div></details>';
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_print_settings_persist_fields' ) ) {
	/**
	 * Hidden fields for active tab and open disclosures (inside the settings form).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_print_settings_persist_fields(): void {
		if ( class_exists( 'CBSHUB_Plugins_Hub_Settings_UI', false ) ) {
			CBSHUB_Plugins_Hub_Settings_UI::print_persist_fields();
		}
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_append_settings_persist_args' ) ) {
	/**
	 * Append tab + disclosures query args onto an admin-post redirect URL.
	 *
	 * @param string $location Redirect URL.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_append_settings_persist_args( string $location ): string {
		if ( class_exists( 'CBSHUB_Plugins_Hub_Settings_UI', false ) ) {
			return CBSHUB_Plugins_Hub_Settings_UI::append_redirect_args( $location );
		}
		return $location;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_register_settings_toast_screen' ) ) {
	/**
	 * Register a plugin settings admin page for the shared “Settings saved.” toast.
	 *
	 * Call from admin_init (or earlier). Requires options.php + settings-updated redirect.
	 *
	 * @param string $page_slug    Admin page query arg (e.g. cbsms_settings_page).
	 * @param string $text_domain  Optional plugin text domain for the message string.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_register_settings_toast_screen( string $page_slug, string $text_domain = 'carbon-based-variation-swatches-for-woocommerce' ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return;
		}
		CBSHUB_Plugins_Hub::register_settings_toast_screen( $page_slug, $text_domain );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_enqueue_admin_selects' ) ) {
	/**
	 * Enqueue shared admin Select2 static multi/tags assets.
	 *
	 * @return array<int, string> Script handles for the plugin admin JS dependency list.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_enqueue_admin_selects(): array {
		if ( class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return CBSHUB_Plugins_Hub::enqueue_admin_selects();
		}

		return array( 'jquery' );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_enqueue_admin_product_search' ) ) {
	/**
	 * Enqueue shared title-only product search assets (Select2 + remove-button CSS).
	 *
	 * @return array<int, string> Script handles for the plugin admin JS dependency list.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_enqueue_admin_product_search(): array {
		if ( class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return CBSHUB_Plugins_Hub::enqueue_admin_product_search();
		}

		return array( 'jquery' );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_enqueue_admin_color_picker' ) ) {
	/**
	 * Enqueue the shared admin colour picker (alpha by default).
	 *
	 * @return array<int, string> Script handles for the plugin admin JS dependency list.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_enqueue_admin_color_picker( bool $with_alpha = true ): array {
		if ( class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return CBSHUB_Plugins_Hub::enqueue_admin_color_picker( $with_alpha );
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		return [ 'jquery', 'wp-color-picker' ];
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_sanitize_css_color' ) ) {
	/**
	 * Sanitize an admin colour: hex, 8-digit hex, or rgb/rgba.
	 *
	 * Use for storefront / admin chrome colours. Do not use for HTML email colours
	 * (email clients handle rgba poorly) — keep those on sanitize_hex_color().
	 *
	 * @param string $value    Raw posted or stored colour.
	 * @param string $fallback Returned when the value is empty or invalid.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_sanitize_css_color( string $value, string $fallback = '' ): string {
		$value = trim( $value );
		if ( $value === '' ) {
			return $fallback;
		}

		if ( preg_match(
			'/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([\d.]+)\s*)?\)$/i',
			$value,
			$matches
		) ) {
			$r     = min( 255, max( 0, (int) $matches[1] ) );
			$g     = min( 255, max( 0, (int) $matches[2] ) );
			$b     = min( 255, max( 0, (int) $matches[3] ) );
			$alpha = isset( $matches[4] ) ? max( 0.0, min( 1.0, (float) $matches[4] ) ) : 1.0;

			return sprintf( 'rgba(%d,%d,%d,%.2f)', $r, $g, $b, $alpha );
		}

		if ( preg_match( '/^#[0-9a-f]{8}$/i', $value ) ) {
			return strtolower( $value );
		}

		$hex = sanitize_hex_color( $value );

		return is_string( $hex ) && $hex !== '' ? $hex : $fallback;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_register_license_settings_panel' ) ) {
	/**
	 * Register the shared customer licence activation / updates panel.
	 *
	 * Safe to call at plugin include time: args are queued until the hub class loads.
	 * The Licensing shop plugin (keys, GitHub, MAD) must not use this.
	 *
	 * Updater duck type: activate_license( string ), deactivate_license( string ),
	 * get_update_state( bool ): array.
	 *
	 * @param array<string, mixed> $args updater, license_option, plugin_file, text_domain,
	 *                                   capability, hook_contains, render_action, notice_action,
	 *                                   ajax_action, nonce_save, nonce_ajax, field_prefix, id_prefix,
	 *                                   notice_transient, redirect_args, form_class, panel_class,
	 *                                   panel_title_class, wrap_settings_rows, settings_rows_class,
	 *                                   notice_class, is_screen.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_register_license_settings_panel( array $args ): void {
		if ( class_exists( 'CBSHUB_Plugins_Hub_License_Settings', false ) ) {
			CBSHUB_Plugins_Hub_License_Settings::register( $args );
			return;
		}

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared hub registry key.
		if ( ! isset( $GLOBALS['cbshub_plugins_hub_license_panel_queue'] ) ) {
			$GLOBALS['cbshub_plugins_hub_license_panel_queue'] = [];
		}
		$GLOBALS['cbshub_plugins_hub_license_panel_queue'][] = $args;
		// phpcs:enable
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_consume_list_per_page' ) ) {
	/**
	 * Read/save a per-screen list per-page preference (20 / 50 / 100, default 20).
	 *
	 * @return array{per_page: int, changed: bool}
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_consume_list_per_page( string $query_arg, string $meta_key ): array {
		if ( class_exists( 'CBSHUB_Plugins_Hub_List_Table', false ) ) {
			return CBSHUB_Plugins_Hub_List_Table::consume_request( $query_arg, $meta_key );
		}

		return [
			'per_page' => 20,
			'changed'  => false,
		];
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_get_user_list_per_page' ) ) {
	/**
	 * Stored per-page for a screen, or 20 when unset / invalid (including legacy 250).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_get_user_list_per_page( string $meta_key ): int {
		if ( class_exists( 'CBSHUB_Plugins_Hub_List_Table', false ) ) {
			return CBSHUB_Plugins_Hub_List_Table::get_user_per_page( $meta_key );
		}

		return 20;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_list_table_total_items' ) ) {
	/**
	 * WP_List_Table row count (core key total_items). Missing table or arg is 0.
	 *
	 * @param object|null $table WP_List_Table (or subclass).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_list_table_total_items( $table ): int {
		if ( class_exists( 'CBSHUB_Plugins_Hub_List_Table', false ) ) {
			return CBSHUB_Plugins_Hub_List_Table::total_items_from_table( $table );
		}
		if ( ! is_object( $table ) || ! method_exists( $table, 'get_pagination_arg' ) ) {
			return 0;
		}

		return absint( $table->get_pagination_arg( 'total_items' ) );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_list_per_page_is_needed' ) ) {
	/**
	 * True when the current list has more rows than the default of 20.
	 *
	 * @param mixed $total_items Row count; null/invalid is treated as 0.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_list_per_page_is_needed( $total_items = 0 ): bool {
		$total_items = absint( $total_items );
		if ( class_exists( 'CBSHUB_Plugins_Hub_List_Table', false ) ) {
			return CBSHUB_Plugins_Hub_List_Table::per_page_is_needed( $total_items );
		}

		return $total_items > 20;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_decorate_list_pagination' ) ) {
	/**
	 * Append Per page after the WordPress pager when the list has more than 20 rows.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_decorate_list_pagination(
		string $pagination_html,
		string $query_arg,
		int $current,
		string $control_id,
		string $label = '',
		$total_items = 0
	): string {
		$total_items = absint( $total_items );
		if ( class_exists( 'CBSHUB_Plugins_Hub_List_Table', false ) ) {
			return CBSHUB_Plugins_Hub_List_Table::decorate_pagination_html( $pagination_html, $query_arg, $current, $control_id, $label, $total_items );
		}

		return $pagination_html;
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_kses_list_pagination' ) ) {
	/**
	 * Allowed HTML for WP_List_Table pagination plus the CBS Per page select.
	 *
	 * @return array<string, array<string, bool>>
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_kses_list_pagination(): array {
		if ( class_exists( 'CBSHUB_Plugins_Hub_List_Table', false ) ) {
			return CBSHUB_Plugins_Hub_List_Table::kses_pagination();
		}

		return [];
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_licensed_plugin_update_icons' ) ) {
	/**
	 * Plugin icon URLs for licensed (shop) plugins on Dashboard → Updates.
	 *
	 * WordPress reads $update->icons on the update_plugins transient (svg, 2x, 1x).
	 * Free .org plugins get icons from the directory API; premium updaters must supply these.
	 *
	 * @param string $plugin_basename  Plugin basename, e.g. carbon-based-image-controller/carbon-based-image-controller.php.
	 * @param string $catalog_icon_id  License / catalog id for hub fallback, e.g. image-controller.
	 * @return array<string, string>
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_licensed_plugin_update_icons( string $plugin_basename, string $catalog_icon_id = '' ): array {
		$plugin_basename = wp_normalize_path( ltrim( $plugin_basename, '/' ) );
		if ( $plugin_basename === '' || str_contains( $plugin_basename, '..' ) ) {
			return array();
		}

		$main_file = WP_PLUGIN_DIR . '/' . $plugin_basename;
		if ( ! is_readable( $main_file ) ) {
			return array();
		}

		$icons      = array();
		$candidates = array(
			'svg' => 'assets/admin/dashboard-icon.svg',
			'2x'  => 'assets/admin/icon-256x256.png',
			'1x'  => 'assets/admin/icon-128x128.png',
		);

		foreach ( $candidates as $key => $relative ) {
			$disk = plugin_dir_path( $main_file ) . $relative;
			if ( is_readable( $disk ) ) {
				$icons[ $key ] = plugins_url( $relative, $main_file );
			}
		}

		$catalog_icon_id = sanitize_key( $catalog_icon_id );
		if ( $catalog_icon_id !== '' && ! isset( $icons['svg'] ) ) {
			$relative = 'includes/cbs-plugins-hub/assets/plugin-icons/' . $catalog_icon_id . '.svg';
			$disk     = plugin_dir_path( $main_file ) . $relative;
			if ( is_readable( $disk ) ) {
				$icons['svg'] = plugins_url( $relative, $main_file );
			}
		}

		if ( ! isset( $icons['svg'] ) ) {
			$relative = 'includes/cbs-plugins-hub/assets/cbs-default-licensed-update-icon.svg';
			$disk     = plugin_dir_path( $main_file ) . $relative;
			if ( is_readable( $disk ) ) {
				$icons['svg'] = plugins_url( $relative, $main_file );
			}
		}

		/**
		 * Filter update-screen icon URLs for a licensed CBS plugin.
		 *
		 * @param array<string, string> $icons             svg / 1x / 2x URLs.
		 * @param string                $plugin_basename   Plugin basename path.
		 * @param string                $catalog_icon_id   License catalog id passed to the helper.
		 */
		return apply_filters( 'cbshub_plugins_hub_licensed_plugin_update_icons', $icons, $plugin_basename, $catalog_icon_id );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_licensed_plugin_information_sections' ) ) {
	/**
	 * plugins_api sections for licensed (shop) plugins (Description + full Changelog).
	 *
	 * Values are HTML from the licensing update-check response (parsed readme.txt in the offered zip).
	 *
	 * @param array<string, mixed> $update_check Response from CBS licensing update-check.
	 * @return array<string, string>
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_licensed_plugin_information_sections( array $update_check ): array {
		$sections = array();

		$description = trim( (string) ( $update_check['description'] ?? '' ) );
		if ( $description !== '' ) {
			$sections['description'] = $description;
		}

		$changelog = trim( (string) ( $update_check['changelog'] ?? '' ) );
		if ( $changelog !== '' ) {
			$sections['changelog'] = $changelog;
		}

		/**
		 * Filter plugins_api sections for a licensed CBS plugin.
		 *
		 * @param array<string, string> $sections     Description and changelog HTML.
		 * @param array<string, mixed>  $update_check Licensing update-check payload.
		 */
		return apply_filters( 'cbshub_plugins_hub_licensed_plugin_information_sections', $sections, $update_check );
	}
}

if ( ! function_exists( 'cbshub_plugins_hub_register_dashboard_card_icon' ) ) {
	/**
	 * Register a custom dashboard card icon for a plugin submenu page.
	 *
	 * @param string $page_slug Admin page query arg.
	 * @param string $icon_url  Absolute or plugins_url icon (SVG/PNG).
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared hub API across CBS plugins.
	function cbshub_plugins_hub_register_dashboard_card_icon( string $page_slug, string $icon_url ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub', false ) ) {
			return;
		}
		CBSHUB_Plugins_Hub::register_dashboard_card_icon( $page_slug, $icon_url );
	}
}

if ( ! has_action( 'plugins_loaded', 'cbshub_plugins_hub_load_newest' ) ) {
	add_action( 'plugins_loaded', 'cbshub_plugins_hub_load_newest', 1 );
}
