<?php
/**
 * Shared Carbon Based admin menu parent and dashboard.
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Carbon Based parent menu and dashboard for CBS feature plugins.
 */
final class CBSHUB_Plugins_Hub {

	private static bool $initialized = false;

	private static string $hub_dir = '';

	private static string $plugin_file = '';

	/** @var array<string, string> Admin page slug => text domain for toast message. */
	private static array $settings_toast_screens = [];

	/**
	 * Registered branded admin screens.
	 *
	 * @var array<string, array{type: string, subnav: bool, text_domain: string}>
	 */
	private static array $branded_admin_screens = [];

	/** @var array<string, string> Admin page slug => dashboard card icon URL. */
	private static array $dashboard_card_icons = [];

	/**
	 * All registered hub bundles, ranked for cross-plugin asset resolution.
	 *
	 * @var array<int, array{dir: string, plugin_file: string}>
	 */
	private static array $asset_candidates = [];

	/**
	 * @param string $version     Bundled hub version being loaded.
	 * @param string $hub_dir     Absolute path to this hub directory.
	 * @param string $plugin_file Main plugin file for asset URLs.
	 */
	/**
	 * @param array<int, array{dir: string, version?: string, plugin_file?: string, effective_version?: string, class_mtime?: int}> $ranked Ranked registrations.
	 */
	public static function register_asset_candidates( array $ranked ): void {
		$out = [];
		foreach ( $ranked as $candidate ) {
			$dir = isset( $candidate['dir'] ) ? (string) $candidate['dir'] : '';
			if ( $dir === '' ) {
				continue;
			}
			$plugin_file = isset( $candidate['plugin_file'] ) ? (string) $candidate['plugin_file'] : '';
			if ( $plugin_file === '' ) {
				continue;
			}
			$out[] = [
				'dir'         => trailingslashit( $dir ),
				'plugin_file' => $plugin_file,
			];
		}
		self::$asset_candidates = $out;
	}

	/**
	 * Enqueue the shared admin colour picker (core Iris, optional alpha).
	 *
	 * Default is alpha-capable so every CBS admin screen can use one widget.
	 * Opacity still stays at 100% unless the input has data-alpha-enabled="true"
	 * and the setting sanitizes as a CSS colour (hex or rgba). Do not use alpha
	 * for HTML email colours.
	 *
	 * @return array<int, string> Script handles to depend on.
	 */
	public static function enqueue_admin_color_picker( bool $with_alpha = true ): array {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		$deps = [ 'jquery', 'wp-color-picker' ];
		if ( ! $with_alpha ) {
			return $deps;
		}

		$relative = 'assets/js/wp-color-picker-alpha.min.js';
		$url      = '';
		$path     = '';
		foreach ( self::$asset_candidates as $candidate ) {
			$dir         = isset( $candidate['dir'] ) ? (string) $candidate['dir'] : '';
			$plugin_file = isset( $candidate['plugin_file'] ) ? (string) $candidate['plugin_file'] : '';
			if ( $dir === '' || $plugin_file === '' ) {
				continue;
			}
			$candidate_path = $dir . $relative;
			if ( ! is_readable( $candidate_path ) ) {
				continue;
			}
			$path = $candidate_path;
			$url  = plugins_url( 'includes/cbs-plugins-hub/' . $relative, $plugin_file );
			break;
		}

		if ( $url === '' && self::$hub_dir !== '' && self::$plugin_file !== '' ) {
			$candidate_path = self::$hub_dir . $relative;
			if ( is_readable( $candidate_path ) ) {
				$path = $candidate_path;
				$url  = plugins_url( 'includes/cbs-plugins-hub/' . $relative, self::$plugin_file );
			}
		}

		if ( $url === '' ) {
			return $deps;
		}

		$ver = defined( 'CBSHUB_PLUGINS_HUB_VERSION' ) ? CBSHUB_PLUGINS_HUB_VERSION : '0.0.0';
		if ( ! wp_script_is( 'wp-color-picker-alpha', 'registered' ) ) {
			wp_register_script(
				'wp-color-picker-alpha',
				$url,
				[ 'wp-color-picker' ],
				cbshub_plugins_hub_asset_version( $path, $ver ),
				true
			);
		}
		wp_enqueue_script( 'wp-color-picker-alpha' );
		$deps[] = 'wp-color-picker-alpha';

		return $deps;
	}

	/**
	 * Shared admin Select2 multi/tags (static options) assets.
	 *
	 * @return array<int, string> Script handles for dependency lists.
	 */
	public static function enqueue_admin_selects(): array {
		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
		if ( wp_style_is( 'select2', 'registered' ) ) {
			wp_enqueue_style( 'select2' );
		}
		if ( wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
		} elseif ( wp_script_is( 'selectWoo', 'registered' ) ) {
			wp_enqueue_script( 'selectWoo' );
		}

		$js_rel   = 'assets/cbs-admin-selects.js';
		$css_rel  = 'assets/cbs-admin-selects.css';
		$js_url   = self::hub_asset_url( $js_rel );
		if ( $js_url === '' ) {
			return array( 'jquery' );
		}

		$handle    = 'cbshub-plugins-hub-admin-selects';
		$js_ver    = self::hub_asset_cache_ver( $js_rel );
		$css_ver   = self::hub_asset_cache_ver( $css_rel );
		$css_url   = self::hub_asset_url( $css_rel );
		$style_h   = $handle . '-style';
		$style_dep = array();
		if ( wp_style_is( 'woocommerce_admin_styles', 'enqueued' ) ) {
			$style_dep[] = 'woocommerce_admin_styles';
		} elseif ( wp_style_is( 'select2', 'enqueued' ) ) {
			$style_dep[] = 'select2';
		}

		if ( $css_url !== '' && ! wp_style_is( $style_h, 'registered' ) ) {
			wp_register_style( $style_h, $css_url, $style_dep, $css_ver );
		}
		if ( wp_style_is( $style_h, 'registered' ) ) {
			wp_enqueue_style( $style_h );
		}

		$script_deps = array( 'jquery' );
		if ( wp_script_is( 'wc-enhanced-select', 'enqueued' ) || wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			$script_deps[] = 'wc-enhanced-select';
		} elseif ( wp_script_is( 'selectWoo', 'enqueued' ) || wp_script_is( 'selectWoo', 'registered' ) ) {
			$script_deps[] = 'selectWoo';
		}

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, $js_url, $script_deps, $js_ver, true );
		}
		wp_enqueue_script( $handle );
		$script_deps[] = $handle;

		return $script_deps;
	}

	/**
	 * Shared admin product search (Select2 title-only ajax + table remove button styles).
	 *
	 * @return array<int, string> Script handles for dependency lists.
	 */
	public static function enqueue_admin_product_search(): array {
		$script_deps = self::enqueue_admin_selects();

		$js_rel  = 'assets/cbs-admin-product-search.js';
		$css_rel = 'assets/cbs-admin-product-search.css';
		$js_url  = self::hub_asset_url( $js_rel );
		if ( $js_url === '' ) {
			return $script_deps;
		}

		$handle   = 'cbshub-plugins-hub-admin-product-search';
		$js_ver   = self::hub_asset_cache_ver( $js_rel );
		$css_ver  = self::hub_asset_cache_ver( $css_rel );
		$css_url  = self::hub_asset_url( $css_rel );
		$style_h  = $handle . '-style';
		$selects_style = 'cbshub-plugins-hub-admin-selects-style';
		$style_dep     = wp_style_is( $selects_style, 'enqueued' ) || wp_style_is( $selects_style, 'registered' )
			? array( $selects_style )
			: array();

		if ( $css_url !== '' && ! wp_style_is( $style_h, 'registered' ) ) {
			wp_register_style( $style_h, $css_url, $style_dep, $css_ver );
		}
		if ( wp_style_is( $style_h, 'registered' ) ) {
			wp_enqueue_style( $style_h );
		}

		$search_deps = array( 'cbshub-plugins-hub-admin-selects' );
		if ( wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			$search_deps[] = 'wc-enhanced-select';
		}

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, $js_url, $search_deps, $js_ver, true );
		}
		wp_enqueue_script( $handle );
		$script_deps[] = $handle;

		return array_values( array_unique( $script_deps ) );
	}

	/**
	 * Public URL for a file in the winning hub bundle (admin enqueue).
	 */
	public static function hub_asset_url( string $relative ): string {
		return ( new self() )->asset_url( $relative );
	}

	/**
	 * Cache-bust version for a file in the winning hub bundle.
	 */
	public static function hub_asset_cache_ver( string $relative ): string {
		return ( new self() )->asset_cache_ver( $relative );
	}

	public static function init( string $version, string $hub_dir = '', string $plugin_file = '' ): void {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;

		self::$hub_dir      = trailingslashit( $hub_dir );
		self::$plugin_file  = $plugin_file;

		if ( ! defined( 'CBSHUB_PLUGINS_HUB_VERSION' ) ) {
			define( 'CBSHUB_PLUGINS_HUB_VERSION', $version );
		}
		if ( ! defined( 'CBSHUB_PLUGINS_PARENT_SLUG' ) ) {
			define( 'CBSHUB_PLUGINS_PARENT_SLUG', 'carbon-based-plugins' );
		}

		$hub = new self();
		$hub->register_hooks();

		$settings_ui = self::$hub_dir . 'settings-ui.php';
		if ( is_readable( $settings_ui ) ) {
			require_once $settings_ui;
			CBSHUB_Plugins_Hub_Settings_UI::register_hooks();
		}

		$list_table = self::$hub_dir . 'list-table.php';
		if ( is_readable( $list_table ) ) {
			require_once $list_table;
		}

		$catalog = self::$hub_dir . 'catalog.php';
		if ( is_readable( $catalog ) ) {
			require_once $catalog;
		}

		$license_ui = self::$hub_dir . 'license-settings.php';
		if ( is_readable( $license_ui ) ) {
			require_once $license_ui;
			CBSHUB_Plugins_Hub_License_Settings::flush_queue();
		}

		$product_search = self::$hub_dir . 'product-search.php';
		if ( is_readable( $product_search ) ) {
			require_once $product_search;
		}
	}

	/**
	 * Keep the active settings tab and open disclosures through options.php / admin-post save.
	 *
	 * @param string               $page_slug Admin page query arg.
	 * @param array<string, mixed> $args      option_group, admin_post_actions, tabs, tab_aliases, default_tab, storage_prefix, id_prefix, form_selector.
	 */
	public static function register_settings_ui_persist( string $page_slug, array $args = [] ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub_Settings_UI', false ) ) {
			return;
		}
		CBSHUB_Plugins_Hub_Settings_UI::register( $page_slug, $args );
	}

	/**
	 * Register a branded settings screen that uses the shared save toast.
	 *
	 * @param string $page_slug    Admin page query arg.
	 * @param string $text_domain  Plugin text domain for translations.
	 */
	public static function register_settings_toast_screen( string $page_slug, string $text_domain = 'carbon-based-variation-swatches-for-woocommerce' ): void {
		$page_slug = sanitize_key( $page_slug );
		if ( $page_slug === '' ) {
			return;
		}
		self::$settings_toast_screens[ $page_slug ] = $text_domain !== '' ? $text_domain : 'carbon-based-variation-swatches-for-woocommerce';
	}

	/**
	 * Register a Carbon Based branded wp-admin screen (shell CSS + buttons).
	 *
	 * @param string               $page_slug Admin page query arg.
	 * @param array<string, mixed> $args      Optional: type (settings|app), subnav (bool), text_domain (string), toast (bool).
	 */
	public static function register_admin_branded_screen( string $page_slug, array $args = [] ): void {
		$page_slug = sanitize_key( $page_slug );
		if ( $page_slug === '' ) {
			return;
		}

		$type = isset( $args['type'] ) ? sanitize_key( (string) $args['type'] ) : 'app';
		if ( ! in_array( $type, [ 'settings', 'app' ], true ) ) {
			$type = 'app';
		}

		$subnav = ! empty( $args['subnav'] );
		$domain = isset( $args['text_domain'] ) ? (string) $args['text_domain'] : 'carbon-based-variation-swatches-for-woocommerce';
		$domain = $domain !== '' ? $domain : 'carbon-based-variation-swatches-for-woocommerce';

		self::$branded_admin_screens[ $page_slug ] = [
			'type'         => $type,
			'subnav'       => $subnav,
			'text_domain'  => $domain,
		];

		$use_toast = array_key_exists( 'toast', $args ) ? (bool) $args['toast'] : ( 'settings' === $type );
		if ( $use_toast ) {
			self::register_settings_toast_screen( $page_slug, 'carbon-based-variation-swatches-for-woocommerce' );
		}
	}

	/**
	 * Register a custom dashboard card icon for a plugin submenu page.
	 *
	 * @param string $page_slug Admin page query arg.
	 * @param string $icon_url  Absolute or plugins_url icon (SVG/PNG).
	 */
	public static function register_dashboard_card_icon( string $page_slug, string $icon_url ): void {
		$page_slug = sanitize_key( $page_slug );
		$icon_url  = esc_url_raw( $icon_url );
		if ( $page_slug === '' || $icon_url === '' ) {
			return;
		}
		self::$dashboard_card_icons[ $page_slug ] = $icon_url;
	}

	private function register_hooks(): void {
		add_action( 'admin_init', [ $this, 'register_dashboard_branded_screen' ], 5 );
		add_action( 'admin_menu', [ $this, 'register_parent_menu' ], 9 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_branded_admin_assets' ], 10 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_dashboard_assets' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_settings_toast_assets' ], 15 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_notice_preview' ], 20 );
		add_action( 'admin_enqueue_scripts', [ $this, 'sort_submenus' ], 9999 );
		add_filter( 'admin_body_class', [ $this, 'filter_admin_body_class' ] );
	}

	/**
	 * @param string $classes Space-prefixed admin body classes.
	 */
	public function filter_admin_body_class( string $classes ): string {
		$branded = $this->current_branded_admin_screen();
		if ( $branded !== null ) {
			$classes .= ' cbs-admin-screen';
			if ( ! empty( $branded['subnav'] ) ) {
				$classes .= ' cbs-admin-screen--subnav';
			}
		}

		$screen = $this->current_settings_toast_screen();
		if ( $screen !== null ) {
			$classes .= ' cbs-settings-screen';

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- options.php redirect flag.
			if ( isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'] ) {
				$classes .= ' cbs-settings-saved';
			}
		}

		return $classes;
	}

	/**
	 * Design preview: inject a branded notice into the plugin notice band.
	 *
	 * Append `?cbshub_preview_notice=warning` (or success|error|info) on any hub-branded
	 * admin screen. manage_options only. Not a customer feature.
	 */
	public function enqueue_notice_preview(): void {
		if ( $this->current_branded_admin_screen() === null ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- design preview query flag.
		$raw = isset( $_GET['cbshub_preview_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['cbshub_preview_notice'] ) ) : '';
		if ( in_array( $raw, [ '1', 'true', 'yes' ], true ) ) {
			$raw = 'warning';
		}
		$allowed = [ 'success', 'warning', 'error', 'info' ];
		if ( ! in_array( $raw, $allowed, true ) ) {
			return;
		}

		$rel  = 'assets/admin-notice-preview.js';
		$path = $this->asset_path( $rel );
		$url  = $this->asset_url( $rel );
		if ( $url === '' || $path === '' ) {
			return;
		}

		$ver    = defined( 'CBSHUB_PLUGINS_HUB_VERSION' ) ? (string) CBSHUB_PLUGINS_HUB_VERSION : '0.0.0';
		$handle = 'cbshub-plugins-hub-notice-preview';
		wp_enqueue_script(
			$handle,
			$url,
			[],
			cbshub_plugins_hub_asset_version( $path, $ver ),
			true
		);

		$notice_class = 'notice notice-' . $raw . ' inline cbs-admin-plugin-notice';
		$message      = sprintf(
			/* translators: %s: notice type (success, warning, error, info) */
			__( 'Preview notice (%s). Remove cbshub_preview_notice from the URL when finished.', 'carbon-based-variation-swatches-for-woocommerce' ),
			$raw
		);

		wp_localize_script(
			$handle,
			'cbshubNoticePreview',
			[
				'noticeClass' => $notice_class,
				'message'     => $message,
			]
		);
	}

	/**
	 * @return array{type: string, subnav: bool, text_domain: string}|null
	 */
	private function current_branded_admin_screen(): ?array {
		if ( ! is_admin() || self::$branded_admin_screens === [] ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page === '' || ! isset( self::$branded_admin_screens[ $page ] ) ) {
			return null;
		}

		return self::$branded_admin_screens[ $page ];
	}

	/**
	 * @return array{slug: string, text_domain: string}|null
	 */
	private function current_settings_toast_screen(): ?array {
		if ( ! is_admin() || self::$settings_toast_screens === [] ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page === '' || ! isset( self::$settings_toast_screens[ $page ] ) ) {
			return null;
		}

		return [
			'slug'        => $page,
			'text_domain' => self::$settings_toast_screens[ $page ],
		];
	}

	public function enqueue_branded_admin_assets(): void {
		$branded = $this->current_branded_admin_screen();
		if ( $branded === null ) {
			return;
		}

		$deps = [];
		$chain = [
			'cbs-admin-tokens'  => 'assets/cbs-admin-tokens.css',
			'cbs-admin-shell'   => 'assets/cbs-admin-shell.css',
			'cbs-admin-header'  => 'assets/cbs-admin-header.css',
			'cbs-admin-nav'     => 'assets/cbs-admin-nav.css',
		];

		if ( ! empty( $branded['subnav'] ) ) {
			$chain['cbs-admin-subnav'] = 'assets/cbs-admin-subnav.css';
		}

		$chain['cbs-admin-notices']        = 'assets/cbs-admin-notices.css';
		$chain['cbs-admin-settings-form']  = 'assets/cbs-admin-settings-form.css';
		$chain['cbs-admin-settings-ui']    = 'assets/cbs-admin-settings-ui.css';
		$chain['cbs-admin-buttons']        = 'assets/admin-buttons.css';
		$chain['cbs-admin-bulk-progress'] = 'assets/cbs-admin-bulk-progress.css';

		foreach ( $chain as $handle => $relative ) {
			$url = $this->asset_url( $relative );
			if ( $url === '' ) {
				continue;
			}

			wp_enqueue_style(
				'cbshub-plugins-hub-' . $handle,
				$url,
				$deps,
				$this->asset_cache_ver( $relative )
			);
			$deps = [ 'cbshub-plugins-hub-' . $handle ];
		}

		$list_js = $this->asset_url( 'assets/cbs-admin-list-table.js' );
		if ( $list_js !== '' ) {
			wp_enqueue_script(
				'cbshub-plugins-hub-list-table',
				$list_js,
				[],
				$this->asset_cache_ver( 'assets/cbs-admin-list-table.js' ),
				true
			);
		}
	}

	public function enqueue_settings_toast_assets(): void {
		$screen = $this->current_settings_toast_screen();
		if ( $screen === null ) {
			return;
		}

		$toast_css = $this->asset_url( 'assets/admin-settings-toast.css' );
		$js_url    = $this->asset_url( 'assets/admin-settings-toast.js' );
		if ( $toast_css === '' || $js_url === '' ) {
			return;
		}

		wp_enqueue_style(
			'cbshub-plugins-hub-settings-toast',
			$toast_css,
			[],
			$this->asset_cache_ver( 'assets/admin-settings-toast.css' )
		);

		wp_enqueue_script(
			'cbshub-plugins-hub-settings-toast',
			$js_url,
			[ 'jquery' ],
			$this->asset_cache_ver( 'assets/admin-settings-toast.js' ),
			true
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- post-save redirect flag.
		$settings_saved = isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'];

		$message = __( 'Settings saved', 'carbon-based-variation-swatches-for-woocommerce' );
		/**
		 * Filter the settings saved toast message on a CBS branded settings screen.
		 *
		 * @param string $message   Translated message.
		 * @param string $page_slug Admin page slug.
		 */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared hub hook name.
		$message = apply_filters( 'cbshub_plugins_hub_settings_saved_message', $message, $screen['slug'] );

		wp_localize_script(
			'cbshub-plugins-hub-settings-toast',
			'cbshubPluginsHubToast',
			[
				'settingsSaved' => $settings_saved,
				'message'       => $message,
			]
		);
	}

	private function asset_url( string $relative ): string {
		$relative = ltrim( $relative, '/' );
		$candidates = self::$asset_candidates;
		if ( $candidates === [] && self::$hub_dir !== '' && self::$plugin_file !== '' ) {
			$candidates = [
				[
					'dir'         => self::$hub_dir,
					'plugin_file' => self::$plugin_file,
				],
			];
		}

		foreach ( $candidates as $candidate ) {
			$dir         = isset( $candidate['dir'] ) ? (string) $candidate['dir'] : '';
			$plugin_file = isset( $candidate['plugin_file'] ) ? (string) $candidate['plugin_file'] : '';
			if ( $dir === '' || $plugin_file === '' ) {
				continue;
			}
			if ( ! is_readable( $dir . $relative ) ) {
				continue;
			}

			return plugins_url( 'includes/cbs-plugins-hub/' . $relative, $plugin_file );
		}

		return '';
	}

	/**
	 * Absolute path to a hub asset in the winning bundle.
	 */
	private function asset_path( string $relative ): string {
		$relative   = ltrim( $relative, '/' );
		$candidates = self::$asset_candidates;
		if ( $candidates === [] && self::$hub_dir !== '' ) {
			$candidates = [
				[ 'dir' => self::$hub_dir ],
			];
		}

		foreach ( $candidates as $candidate ) {
			$dir = isset( $candidate['dir'] ) ? (string) $candidate['dir'] : '';
			if ( $dir === '' ) {
				continue;
			}
			$path = $dir . $relative;
			if ( is_readable( $path ) ) {
				return $path;
			}
		}

		return '';
	}

	/**
	 * Cache-bust hub CSS/JS: hub VERSION plus filemtime of the winning file.
	 */
	private function asset_cache_ver( string $relative ): string {
		$fallback = defined( 'CBSHUB_PLUGINS_HUB_VERSION' ) ? CBSHUB_PLUGINS_HUB_VERSION : '0.0.0';

		return cbshub_plugins_hub_asset_version( $this->asset_path( $relative ), $fallback );
	}

	public function enqueue_admin_assets(): void {
		$icon_url = $this->asset_url( 'assets/menu-icon.svg' );
		$css_url  = $this->asset_url( 'assets/admin-menu-icon.css' );
		if ( $icon_url === '' || $css_url === '' ) {
			return;
		}

		wp_register_style( 'cbshub-plugins-hub-menu-icon', $css_url, [], $this->asset_cache_ver( 'assets/admin-menu-icon.css' ) );
		wp_enqueue_style( 'cbshub-plugins-hub-menu-icon' );
		wp_add_inline_style(
			'cbshub-plugins-hub-menu-icon',
			':root { --cbs-menu-icon-mask: url("' . esc_url( $icon_url ) . '"); }'
		);
	}

	public function enqueue_dashboard_assets(): void {
		if ( ! is_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin screen routing only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page !== CBSHUB_PLUGINS_PARENT_SLUG ) {
			return;
		}

		$css_url = $this->asset_url( 'assets/dashboard.css' );
		if ( $css_url === '' ) {
			return;
		}

		$deps = [];
		if ( wp_style_is( 'cbshub-plugins-hub-cbs-admin-buttons', 'registered' ) || wp_style_is( 'cbshub-plugins-hub-cbs-admin-buttons', 'enqueued' ) ) {
			$deps = [ 'cbshub-plugins-hub-cbs-admin-buttons' ];
		}

		wp_enqueue_style( 'cbshub-plugins-hub-dashboard', $css_url, $deps, $this->asset_cache_ver( 'assets/dashboard.css' ) );

		$js_url = $this->asset_url( 'assets/dashboard.js' );
		if ( $js_url === '' ) {
			return;
		}

		wp_enqueue_script(
			'cbshub-plugins-hub-dashboard',
			$js_url,
			[],
			$this->asset_cache_ver( 'assets/dashboard.js' ),
			true
		);
		wp_localize_script(
			'cbshub-plugins-hub-dashboard',
			'cbshubPluginsHubDashboard',
			[
				'copied' => __( 'Copied', 'carbon-based-variation-swatches-for-woocommerce' ),
			]
		);
	}

	/**
	 * Register the Carbon Based dashboard with the shared branded admin shell.
	 */
	public function register_dashboard_branded_screen(): void {
		self::register_admin_branded_screen(
			CBSHUB_PLUGINS_PARENT_SLUG,
			[
				'type'        => 'app',
				'subnav'      => false,
				'text_domain' => 'carbon-based-variation-swatches-for-woocommerce',
				'toast'       => false,
			]
		);
		self::register_settings_ui_persist(
			CBSHUB_PLUGINS_PARENT_SLUG,
			[
				'tabs'           => [ 'installed', 'plugins', 'guides', 'support' ],
				'default_tab'    => 'installed',
				'storage_prefix' => 'cbshub-plugins-hub-dashboard',
				'id_prefix'      => 'cbshub-plugins-hub-dashboard-',
			]
		);
	}

	/**
	 * Default CBS dashboard card icon (framed studio mark; sits on the teal card tile).
	 */
	private function default_dashboard_card_icon_url(): string {
		return $this->asset_url( 'assets/cbs-header-logo.svg' );
	}

	/**
	 * Resolve dashboard card icon URL for a submenu page.
	 *
	 * @param string $page_slug Submenu page slug.
	 */
	private function dashboard_card_icon_url( string $page_slug ): string {
		$default = $this->default_dashboard_card_icon_url();
		$icon    = self::$dashboard_card_icons[ $page_slug ] ?? $this->catalog_card_icon_url( $page_slug );
		if ( $icon === '' ) {
			$icon = $default;
		}

		/**
		 * Filter dashboard card icon for a CBS plugin submenu.
		 *
		 * @param string $icon_url  Image URL (hub default when empty).
		 * @param string $page_slug Submenu page slug.
		 */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared hub hook name.
		$icon = apply_filters( 'cbshub_plugins_hub_dashboard_card_icon', $icon, $page_slug );

		if ( $icon === '' ) {
			$icon = $default;
		}

		return $icon;
	}

	/**
	 * Hub-bundled icon for a catalog product (assets/plugin-icons/{catalog id}.svg).
	 * Used when the plugin is not active, so it has not registered its own icon.
	 *
	 * @param string $page_slug Submenu page slug.
	 */
	private function catalog_card_icon_url( string $page_slug ): string {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub_Catalog', false ) ) {
			return '';
		}

		$product = CBSHUB_Plugins_Hub_Catalog::by_page_slug( $page_slug );
		$id      = is_array( $product ) ? sanitize_key( (string) ( $product['id'] ?? '' ) ) : '';

		return $id !== '' ? $this->asset_url( 'assets/plugin-icons/' . $id . '.svg' ) : '';
	}

	public function register_parent_menu(): void {
		$slug = CBSHUB_PLUGINS_PARENT_SLUG;
		if ( ! empty( $GLOBALS['admin_page_hooks'][ $slug ] ) ) {
			return;
		}

		add_menu_page(
			'Carbon Based Plugins',
			'Carbon Based',
			'manage_options',
			$slug,
			[ $this, 'render_dashboard' ],
			'none',
			65
		);
	}

	public function render_dashboard(): void {
		$slug        = CBSHUB_PLUGINS_PARENT_SLUG;
		$header_logo = $this->asset_url( 'assets/cbs-header-logo.svg' );
		$tab         = $this->dashboard_tab();
		$base        = admin_url( 'admin.php?page=' . $slug );
		$installed   = $this->dashboard_installed_items();
		$installed_slugs = [];
		foreach ( $installed as $item ) {
			$installed_slugs[] = $item['page_slug'];
		}

		?>
		<div class="wrap cbsh-admin-wrap cbs-admin-wrap">
			<div class="wp-header-end" aria-hidden="true"></div>
			<header class="cbsh-page-header cbs-admin-page-header">
				<div class="cbsh-page-header__inner cbs-admin-page-header__inner">
					<div class="cbsh-page-header__title-wrap cbs-admin-page-header__title-wrap cbsh-dashboard-header-brand">
						<div class="cbsh-dashboard-header-brand__row">
							<?php if ( $header_logo !== '' ) : ?>
								<img
									class="cbsh-page-header__logo cbs-admin-page-header__logo"
									src="<?php echo esc_url( $header_logo ); ?>"
									width="48"
									height="48"
									alt=""
								/>
							<?php endif; ?>
							<h1 class="cbsh-page-header__title cbs-admin-page-header__title">
								<span class="cbsh-page-header__brand"><?php esc_html_e( 'Carbon Based', 'carbon-based-variation-swatches-for-woocommerce' ); ?></span>
								<span class="cbsh-page-header__product cbs-admin-page-header__product"><?php esc_html_e( 'Studio', 'carbon-based-variation-swatches-for-woocommerce' ); ?></span>
							</h1>
						</div>
						<p class="cbsh-dashboard-header-tagline"><?php esc_html_e( 'Performance-focused WordPress & WooCommerce plugins.', 'carbon-based-variation-swatches-for-woocommerce' ); ?></p>
					</div>
				</div>
			</header>
			<nav class="nav-tab-wrapper cbsh-tab-nav cbs-admin-nav wp-clearfix" aria-label="<?php esc_attr_e( 'Carbon Based Studio sections', 'carbon-based-variation-swatches-for-woocommerce' ); ?>">
				<?php
				$dashboard_tabs = [
					'installed' => __( 'Installed', 'carbon-based-variation-swatches-for-woocommerce' ),
					'plugins'   => __( 'Plugins', 'carbon-based-variation-swatches-for-woocommerce' ),
					'guides'    => __( 'Guides', 'carbon-based-variation-swatches-for-woocommerce' ),
					'support'   => __( 'Support', 'carbon-based-variation-swatches-for-woocommerce' ),
				];
				foreach ( $dashboard_tabs as $dashboard_tab_key => $dashboard_tab_label ) :
					$dashboard_tab_url = 'installed' === $dashboard_tab_key ? $base : add_query_arg( 'tab', $dashboard_tab_key, $base );
					$dashboard_tab_on  = $dashboard_tab_key === $tab;
					?>
					<a href="<?php echo esc_url( $dashboard_tab_url ); ?>" class="nav-tab<?php echo $dashboard_tab_on ? ' nav-tab-active' : ''; ?>" data-tab="<?php echo esc_attr( $dashboard_tab_key ); ?>"<?php echo $dashboard_tab_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $dashboard_tab_label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="cbsh-dashboard-shell cbs-admin-app-shell">
				<div class="cbs-admin-tab<?php echo 'installed' === $tab ? ' cbs-admin-tab-active' : ''; ?>" data-cbs-tab-panel="installed">
					<?php $this->render_dashboard_installed_tab( $installed ); ?>
				</div>
				<div class="cbs-admin-tab<?php echo 'plugins' === $tab ? ' cbs-admin-tab-active' : ''; ?>" data-cbs-tab-panel="plugins">
					<?php $this->render_dashboard_plugins_tab( $installed_slugs ); ?>
				</div>
				<div class="cbs-admin-tab<?php echo 'guides' === $tab ? ' cbs-admin-tab-active' : ''; ?>" data-cbs-tab-panel="guides">
					<?php $this->render_dashboard_guides_tab( $installed_slugs ); ?>
				</div>
				<div class="cbs-admin-tab<?php echo 'support' === $tab ? ' cbs-admin-tab-active' : ''; ?>" data-cbs-tab-panel="support">
					<?php $this->render_dashboard_support_tab( $installed ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * @return 'installed'|'plugins'|'guides'|'support'
	 */
	private function dashboard_tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin tab routing only.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : '';
		if ( in_array( $tab, [ 'plugins', 'guides', 'support' ], true ) ) {
			return $tab;
		}

		return 'installed';
	}

	/**
	 * Active CBS submenu items for the Installed tab (shop-only plugins omitted).
	 *
	 * @return list<array{title: string, page_slug: string, url: string}>
	 */
	private function dashboard_installed_items(): array {
		global $submenu;

		$slug   = CBSHUB_PLUGINS_PARENT_SLUG;
		$hidden = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
			? CBSHUB_Plugins_Hub_Catalog::hidden_page_slugs()
			: [ 'cbsl-licensing', 'cbss-subscriptions' ];
		$out    = [];

		if ( empty( $submenu[ $slug ] ) || ! is_array( $submenu[ $slug ] ) ) {
			return $out;
		}

		foreach ( $submenu[ $slug ] as $item ) {
			if ( ! is_array( $item ) || ! isset( $item[0], $item[2] ) ) {
				continue;
			}
			$page_slug = (string) $item[2];
			if ( $page_slug === $slug || in_array( $page_slug, $hidden, true ) ) {
				continue;
			}

			$out[] = [
				'title'     => wp_strip_all_tags( (string) $item[0] ),
				'page_slug' => $page_slug,
				'url'       => admin_url( 'admin.php?page=' . $page_slug ),
			];
		}

		return $out;
	}

	/**
	 * @param list<array{title: string, page_slug: string, url: string}> $installed Installed submenu rows.
	 */
	private function render_dashboard_installed_tab( array $installed ): void {
		if ( $installed === [] ) {
			echo '<p class="cbs-dashboard-empty">' . esc_html__( 'No Carbon Based Studio plugins are active on this site.', 'carbon-based-variation-swatches-for-woocommerce' ) . '</p>';
			return;
		}

		echo '<div class="cbs-plugin-grid">';
		foreach ( $installed as $item ) {
			$product = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
				? CBSHUB_Plugins_Hub_Catalog::by_page_slug( $item['page_slug'] )
				: null;
			$this->render_dashboard_card(
				[
					'title'      => $item['title'],
					'page_slug'  => $item['page_slug'],
					'settings'   => $item['url'],
					'product'    => is_array( $product ) ? $product : [],
					'installed'  => true,
					'show_tier'  => true,
					'context'    => 'installed',
				]
			);
		}
		echo '</div>';

		if ( ! class_exists( 'CBSHUB_Plugins_Hub_Catalog', false ) ) {
			return;
		}

		$slugs       = [];
		foreach ( $installed as $item ) {
			$slugs[] = $item['page_slug'];
		}
		$suggestions = CBSHUB_Plugins_Hub_Catalog::suggestions( $slugs );
		if ( $suggestions === [] ) {
			return;
		}

		echo '<div class="cbs-dashboard-suggest">';
		echo '<h2 class="cbs-dashboard-suggest__title">' . esc_html__( 'Works well with', 'carbon-based-variation-swatches-for-woocommerce' ) . '</h2>';
		echo '<ul class="cbs-dashboard-suggest__list">';
		foreach ( $suggestions as $row ) {
			echo '<li>';
			echo esc_html( (string) ( $row['text'] ?? '' ) );
			$url  = (string) ( $row['product_url'] ?? '' );
			$name = (string) ( $row['name'] ?? '' );
			if ( $url !== '' && $name !== '' ) {
				echo ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $name ) . '</a>';
			}
			echo '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * @param list<string> $installed_slugs Installed submenu page slugs.
	 */
	private function render_dashboard_plugins_tab( array $installed_slugs ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub_Catalog', false ) ) {
			return;
		}

		$products = CBSHUB_Plugins_Hub_Catalog::sort_by_name(
			CBSHUB_Plugins_Hub_Catalog::catalog_products_with( 'product_url' )
		);
		echo '<div class="cbs-plugin-grid">';
		foreach ( $products as $product ) {
			$page_slug = (string) ( $product['page_slug'] ?? '' );
			$is_on     = CBSHUB_Plugins_Hub_Catalog::is_installed( $product, $installed_slugs );
			$this->render_dashboard_card(
				[
					'title'     => (string) ( $product['name'] ?? '' ),
					'page_slug' => $page_slug,
					'settings'  => '',
					'product'   => $product,
					'installed' => $is_on,
					'show_tier' => true,
					'context'   => 'plugins',
				]
			);
		}
		echo '</div>';
	}

	/**
	 * @param list<string> $installed_slugs Installed submenu page slugs.
	 */
	private function render_dashboard_guides_tab( array $installed_slugs ): void {
		if ( ! class_exists( 'CBSHUB_Plugins_Hub_Catalog', false ) ) {
			return;
		}

		$docs     = CBSHUB_Plugins_Hub_Catalog::DOCS_INDEX;
		$products = CBSHUB_Plugins_Hub_Catalog::sort_by_name(
			CBSHUB_Plugins_Hub_Catalog::catalog_products_with( 'guide_url' )
		);

		echo '<div class="cbs-plugin-grid">';
		foreach ( $products as $product ) {
			$page_slug = (string) ( $product['page_slug'] ?? '' );
			$is_on     = CBSHUB_Plugins_Hub_Catalog::is_installed( $product, $installed_slugs );
			$this->render_dashboard_card(
				[
					'title'     => (string) ( $product['name'] ?? '' ),
					'page_slug' => $page_slug,
					'settings'  => '',
					'product'   => $product,
					'installed' => $is_on,
					'show_tier' => true,
					'context'   => 'guides',
				]
			);
		}
		echo '</div>';

		echo '<p class="cbs-dashboard-guides-index"><a class="button" href="' . esc_url( $docs ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'All user guides', 'carbon-based-variation-swatches-for-woocommerce' ) . '</a></p>';
	}

	/**
	 * Static Support tab: website contact details plus a local copy-for-support block.
	 *
	 * @param list<array{title: string, page_slug: string, url: string}> $installed Installed submenu rows.
	 */
	private function render_dashboard_support_tab( array $installed ): void {
		$support = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
			? CBSHUB_Plugins_Hub_Catalog::SUPPORT_PAGE
			: 'https://carbonbasedstudio.com/support/';
		$faqs    = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
			? CBSHUB_Plugins_Hub_Catalog::FAQS_PAGE
			: 'https://carbonbasedstudio.com/faqs/';
		$guides  = admin_url( 'admin.php?page=' . CBSHUB_PLUGINS_PARENT_SLUG . '&tab=guides' );
		$env_id  = 'cbs-dashboard-support-env';
		$env     = $this->dashboard_support_environment_text( $installed );

		$email_support = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
			? CBSHUB_Plugins_Hub_Catalog::SUPPORT_EMAIL
			: 'support@carbonbasedstudio.com';
		$email_sales   = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
			? CBSHUB_Plugins_Hub_Catalog::SALES_EMAIL
			: 'sales@carbonbasedstudio.com';
		$email_billing = class_exists( 'CBSHUB_Plugins_Hub_Catalog', false )
			? CBSHUB_Plugins_Hub_Catalog::BILLING_EMAIL
			: 'billing@carbonbasedstudio.com';

		echo '<div class="cbs-dashboard-support">';

		echo '<section class="cbs-dashboard-panel">';
		echo '<h3 class="cbs-dashboard-panel__title">' . esc_html__( 'Get help', 'carbon-based-variation-swatches-for-woocommerce' ) . '</h3>';
		echo '<p class="cbs-dashboard-support__lead">';
		echo esc_html__( 'Please review the Guides tab and our FAQs first. If you still need help, contact us - we will be happy to help.', 'carbon-based-variation-swatches-for-woocommerce' );
		echo '</p>';
		echo '<p class="cbs-dashboard-support__actions">';
		echo '<a class="button button-primary" href="' . esc_url( $support ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open support page', 'carbon-based-variation-swatches-for-woocommerce' ) . '</a>';
		echo '<a class="button" href="' . esc_url( $faqs ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open FAQs', 'carbon-based-variation-swatches-for-woocommerce' ) . '</a>';
		echo '<a class="button" href="' . esc_url( $guides ) . '">' . esc_html__( 'Open Guides', 'carbon-based-variation-swatches-for-woocommerce' ) . '</a>';
		echo '</p>';
		echo '<ul class="cbs-dashboard-support__emails">';
		echo '<li><strong>' . esc_html__( 'General support:', 'carbon-based-variation-swatches-for-woocommerce' ) . '</strong> <a href="' . esc_url( 'mailto:' . $email_support ) . '">' . esc_html( $email_support ) . '</a></li>';
		echo '<li><strong>' . esc_html__( 'Sales & licensing:', 'carbon-based-variation-swatches-for-woocommerce' ) . '</strong> <a href="' . esc_url( 'mailto:' . $email_sales ) . '">' . esc_html( $email_sales ) . '</a></li>';
		echo '<li><strong>' . esc_html__( 'Accounts & billing:', 'carbon-based-variation-swatches-for-woocommerce' ) . '</strong> <a href="' . esc_url( 'mailto:' . $email_billing ) . '">' . esc_html( $email_billing ) . '</a></li>';
		echo '</ul>';
		echo '<p>' . esc_html__( 'Please include your order number for billing or refund questions. We aim to reply within 1-2 business days.', 'carbon-based-variation-swatches-for-woocommerce' ) . '</p>';
		echo '</section>';

		echo '<section class="cbs-dashboard-panel">';
		echo '<h3 class="cbs-dashboard-panel__title">' . esc_html__( 'When you write to us', 'carbon-based-variation-swatches-for-woocommerce' ) . '</h3>';
		echo '<p class="cbs-dashboard-support__lead">' . esc_html__( 'Include the following so we can help faster:', 'carbon-based-variation-swatches-for-woocommerce' ) . '</p>';
		echo '<ul class="cbs-dashboard-support__list">';
		echo '<li>' . esc_html__( 'Which plugin you were using, and what you were trying to do.', 'carbon-based-variation-swatches-for-woocommerce' ) . '</li>';
		echo '<li>' . esc_html__( 'The plugin version from that plugin\'s settings header.', 'carbon-based-variation-swatches-for-woocommerce' ) . '</li>';
		echo '<li>' . esc_html__( 'Licence status, if it is a paid plugin.', 'carbon-based-variation-swatches-for-woocommerce' ) . '</li>';
		echo '<li>' . esc_html__( 'For WooCommerce plugins, useful lines from WooCommerce > Status > Logs.', 'carbon-based-variation-swatches-for-woocommerce' ) . '</li>';
		echo '</ul>';
		echo '<p class="cbs-dashboard-support__copy-row">';
		echo '<label class="screen-reader-text" for="' . esc_attr( $env_id ) . '">' . esc_html__( 'Environment details for support', 'carbon-based-variation-swatches-for-woocommerce' ) . '</label>';
		echo '<button type="button" class="button" data-cbs-copy-target="' . esc_attr( $env_id ) . '">' . esc_html__( 'Copy environment', 'carbon-based-variation-swatches-for-woocommerce' ) . '</button>';
		echo '</p>';
		echo '<textarea id="' . esc_attr( $env_id ) . '" class="cbs-dashboard-support__env" readonly="readonly" rows="12" spellcheck="false">' . esc_textarea( $env ) . '</textarea>';
		echo '</section>';

		echo '</div>';
	}

	/**
	 * Local facts only: WP / PHP / WooCommerce / theme / active CBS plugin versions. No keys or site URL.
	 *
	 * @param list<array{title: string, page_slug: string, url: string}> $installed Installed submenu rows.
	 */
	private function dashboard_support_environment_text( array $installed ): string {
		$woo        = defined( 'WC_VERSION' ) ? (string) WC_VERSION : 'not active';
		$theme      = wp_get_theme();
		$theme_line = trim( (string) $theme->get( 'Name' ) . ' ' . (string) $theme->get( 'Version' ) );

		$lines   = [];
		$lines[] = 'Carbon Based Studio environment';
		$lines[] = 'WordPress: ' . (string) get_bloginfo( 'version' );
		$lines[] = 'PHP: ' . PHP_VERSION;
		$lines[] = 'WooCommerce: ' . $woo;
		$lines[] = 'Theme: ' . $theme_line;

		$plugin_lines = [];
		foreach ( $installed as $item ) {
			$name    = (string) ( $item['title'] ?? '' );
			$version = '';
			if ( class_exists( 'CBSHUB_Plugins_Hub_Catalog', false ) ) {
				$product = CBSHUB_Plugins_Hub_Catalog::by_page_slug( (string) ( $item['page_slug'] ?? '' ) );
				if ( is_array( $product ) ) {
					$version = CBSHUB_Plugins_Hub_Catalog::plugin_version( $product );
					$catalog_name = (string) ( $product['name'] ?? '' );
					if ( $catalog_name !== '' ) {
						$name = $catalog_name;
					}
				}
			}
			if ( $name === '' ) {
				continue;
			}
			$plugin_lines[] = $version !== '' ? ( $name . ' ' . $version ) : $name;
		}
		natcasesort( $plugin_lines );
		$plugin_lines = array_values( $plugin_lines );

		$lines[] = 'CBS plugins:';
		if ( $plugin_lines === [] ) {
			$lines[] = '- none listed';
		} else {
			foreach ( $plugin_lines as $row ) {
				$lines[] = '- ' . $row;
			}
		}

		$hub = defined( 'CBSHUB_PLUGINS_HUB_VERSION' ) ? CBSHUB_PLUGINS_HUB_VERSION : '';
		if ( $hub !== '' ) {
			$lines[] = 'CBS Plugins Hub: ' . $hub;
		}

		return implode( "\n", $lines );
	}

	/**
	 * @param array{
	 *   title: string,
	 *   page_slug: string,
	 *   settings: string,
	 *   product: array<string, mixed>,
	 *   installed: bool,
	 *   show_tier: bool,
	 *   context: 'installed'|'plugins'|'guides'
	 * } $args Card view model.
	 */
	private function render_dashboard_card( array $args ): void {
		$product     = $args['product'];
		$title       = $args['title'];
		$page_slug   = $args['page_slug'];
		$context     = $args['context'];
		$installed   = $args['installed'];
		$one_liner   = isset( $product['one_liner'] ) ? (string) $product['one_liner'] : '';
		$guide_url   = isset( $product['guide_url'] ) ? (string) $product['guide_url'] : '';
		$product_url = isset( $product['product_url'] ) ? (string) $product['product_url'] : '';
		$tier        = isset( $product['tier'] ) ? (string) $product['tier'] : '';
		$needs_woo   = ! empty( $product['requires_woocommerce'] );
		$icon_url    = $this->dashboard_card_icon_url( $page_slug );

		$update = ( $installed && $product !== [] && class_exists( 'CBSHUB_Plugins_Hub_Catalog', false ) )
			? CBSHUB_Plugins_Hub_Catalog::local_update_state( $product )
			: [ 'available' => false, 'latest' => '', 'upgrade_url' => '' ];

		$primary_url       = '';
		$primary_label     = '';
		$primary_external  = false;
		$secondary_url     = '';
		$secondary_label   = '';
		$secondary_external = false;

		if ( 'guides' === $context ) {
			$primary_url      = $guide_url;
			$primary_label    = __( 'Open user guide', 'carbon-based-variation-swatches-for-woocommerce' );
			$primary_external = true;
		} elseif ( 'plugins' === $context ) {
			$primary_url      = $product_url;
			$primary_label    = __( 'View product', 'carbon-based-variation-swatches-for-woocommerce' );
			$primary_external = true;
		} else {
			$primary_url        = $args['settings'];
			$primary_label      = __( 'Open settings', 'carbon-based-variation-swatches-for-woocommerce' );
			$secondary_url      = $guide_url;
			$secondary_label    = __( 'User guide', 'carbon-based-variation-swatches-for-woocommerce' );
			$secondary_external = true;
		}

		echo '<article class="cbs-plugin-card">';
		echo '<div class="cbs-plugin-card__top">';
		if ( $icon_url !== '' ) {
			echo '<span class="cbs-plugin-card__icon" aria-hidden="true"><img src="' . esc_url( $icon_url ) . '" alt="" width="64" height="64" decoding="async" /></span>';
		}
		echo '<div class="cbs-plugin-card__heading">';
		echo '<h2 class="cbs-plugin-card__title">' . esc_html( $title ) . '</h2>';
		$show_premium   = $args['show_tier'] && 'premium' === $tier;
		$show_free      = $args['show_tier'] && 'free' === $tier;
		$show_installed = $args['show_tier'] && $installed && 'installed' !== $context;
		if ( $show_premium || $show_free || $show_installed ) {
			echo '<span class="cbs-plugin-card__badges">';
			if ( $show_premium ) {
				echo '<span class="cbs-plugin-card__badge cbs-plugin-card__badge--premium">' . esc_html__( 'Premium', 'carbon-based-variation-swatches-for-woocommerce' ) . '</span>';
			} elseif ( $show_free ) {
				echo '<span class="cbs-plugin-card__badge">' . esc_html__( 'Free', 'carbon-based-variation-swatches-for-woocommerce' ) . '</span>';
			}
			if ( $show_installed ) {
				echo '<span class="cbs-plugin-card__badge cbs-plugin-card__badge--installed">' . esc_html__( 'Installed', 'carbon-based-variation-swatches-for-woocommerce' ) . '</span>';
			}
			echo '</span>';
		}
		echo '</div></div>';

		echo '<p class="cbs-plugin-card__blurb">';
		if ( $one_liner !== '' ) {
			echo esc_html( $one_liner );
		}
		echo '</p>';

		$has_details = ! empty( $update['available'] ) || $needs_woo;
		if ( $has_details ) {
			echo '<div class="cbs-plugin-card__details">';
			if ( ! empty( $update['available'] ) ) {
				$latest = (string) ( $update['latest'] ?? '' );
				$label  = $latest !== ''
					? sprintf( /* translators: %s: new version */ __( 'Update available (%s)', 'carbon-based-variation-swatches-for-woocommerce' ), $latest )
					: __( 'Update available', 'carbon-based-variation-swatches-for-woocommerce' );
				$upgrade = (string) ( $update['upgrade_url'] ?? '' );
				if ( $upgrade !== '' ) {
					echo '<a class="cbs-plugin-card__chip cbs-plugin-card__chip--update" href="' . esc_url( $upgrade ) . '">' . esc_html( $label ) . '</a>';
				} else {
					echo '<span class="cbs-plugin-card__chip cbs-plugin-card__chip--update">' . esc_html( $label ) . '</span>';
				}
			}
			if ( $needs_woo ) {
				echo '<span class="cbs-plugin-card__meta">' . esc_html__( 'Requires WooCommerce', 'carbon-based-variation-swatches-for-woocommerce' ) . '</span>';
			}
			echo '</div>';
		}

		echo '<div class="cbs-plugin-card__actions">';
		$this->render_dashboard_card_button( $primary_url, $primary_label, true, $primary_external );
		$this->render_dashboard_card_button( $secondary_url, $secondary_label, false, $secondary_external );
		echo '</div>';

		echo '</article>';
	}

	/**
	 * One card action. Two actions share the row 50/50; a lone action runs full width.
	 */
	private function render_dashboard_card_button( string $url, string $label, bool $primary, bool $external ): void {
		$class = $primary ? 'button button-primary' : 'button';
		if ( $url === '' || $label === '' ) {
			return;
		}

		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"';
		if ( $external ) {
			echo ' target="_blank" rel="noopener noreferrer"';
		}
		echo '>' . esc_html( $label ) . '</a>';
	}

	public function sort_submenus(): void {
		global $submenu;
		$slug = CBSHUB_PLUGINS_PARENT_SLUG;

		if ( empty( $submenu[ $slug ] ) ) {
			return;
		}

		$dashboard = null;
		$others    = [];

		foreach ( $submenu[ $slug ] as $item ) {
			if ( $item[2] === $slug ) {
				$item[0]   = 'Dashboard';
				$dashboard = $item;
			} else {
				$others[] = $item;
			}
		}

		usort(
			$others,
			static function ( array $a, array $b ): int {
				return strcasecmp(
					trim( wp_strip_all_tags( $a[0] ) ),
					trim( wp_strip_all_tags( $b[0] ) )
				);
			}
		);

		if ( $dashboard ) {
			array_unshift( $others, $dashboard );
		}

		$submenu[ $slug ] = $others;
	}
}
