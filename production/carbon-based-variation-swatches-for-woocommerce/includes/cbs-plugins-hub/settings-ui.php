<?php
/**
 * Settings UI persist: active tab in the URL, open disclosures through save.
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Opt-in per admin page via CBSHUB_Plugins_Hub::register_settings_ui_persist().
 */
final class CBSHUB_Plugins_Hub_Settings_UI {

	public const FIELD_TAB          = 'cbshub_active_tab';
	public const FIELD_DISCLOSURES  = 'cbshub_open_disclosures';
	public const QUERY_TAB          = 'tab';
	public const QUERY_DISCLOSURES  = 'disclosures';
	public const HTML_TAB_ATTR      = 'data-cbs-tab';
	public const DISCLOSURE_CLASS   = 'cbs-admin-disclosure';
	public const TAB_PANEL_CLASS    = 'cbs-admin-tab';

	/**
	 * @var array<string, array{
	 *   option_group: string,
	 *   admin_post_actions: array<int, string>,
	 *   tabs: array<int, string>,
	 *   tab_aliases: array<string, string>,
	 *   default_tab: string,
	 *   storage_prefix: string,
	 *   id_prefix: string,
	 *   form_selector: string
	 * }>
	 */
	private static array $screens = [];

	public static function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue_assets' ], 20 );
		add_filter( 'wp_redirect', [ self::class, 'filter_redirect' ] );
	}

	/**
	 * @param string               $page_slug Admin page query arg.
	 * @param array<string, mixed> $args      Persist contract (see CBS-PLUGINS-HUB.md).
	 */
	public static function register( string $page_slug, array $args = [] ): void {
		$page_slug = sanitize_key( $page_slug );
		if ( $page_slug === '' ) {
			return;
		}

		$tabs = [];
		if ( isset( $args['tabs'] ) && is_array( $args['tabs'] ) ) {
			foreach ( $args['tabs'] as $tab ) {
				$tab = sanitize_key( (string) $tab );
				if ( $tab !== '' ) {
					$tabs[] = $tab;
				}
			}
		}

		$aliases = [];
		if ( isset( $args['tab_aliases'] ) && is_array( $args['tab_aliases'] ) ) {
			foreach ( $args['tab_aliases'] as $from => $to ) {
				$from = sanitize_key( (string) $from );
				$to   = sanitize_key( (string) $to );
				if ( $from !== '' && $to !== '' ) {
					$aliases[ $from ] = $to;
				}
			}
		}

		$actions = [];
		if ( isset( $args['admin_post_actions'] ) && is_array( $args['admin_post_actions'] ) ) {
			foreach ( $args['admin_post_actions'] as $action ) {
				$action = sanitize_key( (string) $action );
				if ( $action !== '' ) {
					$actions[] = $action;
				}
			}
		}

		$default = isset( $args['default_tab'] ) ? sanitize_key( (string) $args['default_tab'] ) : '';
		if ( $default === '' && $tabs !== [] ) {
			$default = $tabs[0];
		}

		$prefix = isset( $args['storage_prefix'] ) ? sanitize_key( (string) $args['storage_prefix'] ) : $page_slug;
		if ( $prefix === '' ) {
			$prefix = $page_slug;
		}

		$id_prefix = isset( $args['id_prefix'] ) ? sanitize_key( (string) $args['id_prefix'] ) : $prefix;
		if ( $id_prefix !== '' && substr( $id_prefix, -1 ) !== '-' ) {
			$id_prefix .= '-';
		}

		self::$screens[ $page_slug ] = [
			'option_group'       => isset( $args['option_group'] ) ? sanitize_key( (string) $args['option_group'] ) : '',
			'admin_post_actions' => $actions,
			'tabs'               => $tabs,
			'tab_aliases'        => $aliases,
			'default_tab'        => $default,
			'storage_prefix'     => $prefix,
			'id_prefix'          => $id_prefix,
			'form_selector'      => isset( $args['form_selector'] ) ? (string) $args['form_selector'] : '',
		];
	}

	public static function print_persist_fields(): void {
		$config = self::current_screen();
		if ( $config === null ) {
			return;
		}
		$tab = $config['default_tab'] !== '' ? $config['default_tab'] : '';
		echo '<input type="hidden" name="' . esc_attr( self::FIELD_TAB ) . '" id="' . esc_attr( self::FIELD_TAB ) . '" value="' . esc_attr( $tab ) . '" />';
		echo '<input type="hidden" name="' . esc_attr( self::FIELD_DISCLOSURES ) . '" id="' . esc_attr( self::FIELD_DISCLOSURES ) . '" value="" />';
	}

	public static function echo_disclosure_open( string $id, string $label, bool $open = false, string $extra_class = '' ): void {
		$class = self::DISCLOSURE_CLASS;
		if ( $extra_class !== '' ) {
			$class .= ' ' . $extra_class;
		}
		if ( strpos( $extra_class, 'warning' ) !== false && strpos( $class, 'cbs-admin-disclosure--warning' ) === false ) {
			$class .= ' cbs-admin-disclosure--warning';
		}
		$open = self::disclosure_should_open( $id, $open );
		echo '<details id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '"' . ( $open ? ' open' : '' ) . '>';
		echo '<summary class="cbs-admin-disclosure-summary">';
		echo '<span class="cbs-admin-disclosure-summary__label">' . esc_html( $label ) . '</span>';
		echo '<span class="cbs-admin-disclosure-summary__toggle" aria-hidden="true"></span>';
		echo '</summary>';
		echo '<div class="cbs-admin-disclosure-inner">';
	}

	public static function echo_disclosure_close(): void {
		echo '</div></details>';
	}

	public static function disclosure_should_open( string $id, bool $default_open ): bool {
		$config = self::current_screen();
		if ( $config === null ) {
			return $default_open;
		}

		if ( isset( $_GET[ self::QUERY_DISCLOSURES ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ids = self::sanitize_disclosure_id_list(
				wp_unslash( (string) $_GET[ self::QUERY_DISCLOSURES ] ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$config['id_prefix']
			);
			return in_array( $id, $ids, true );
		}

		if ( self::request_after_settings_save() ) {
			return false;
		}

		return $default_open;
	}

	/**
	 * Whether the current request is the redirect right after options.php save.
	 */
	private static function request_after_settings_save(): bool {
		if ( ! isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		$flag = strtolower( wp_unslash( (string) $_GET['settings-updated'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return in_array( $flag, [ 'true', '1', 'yes' ], true );
	}

	/**
	 * Append tab + open disclosures from POST onto a redirect URL (admin-post saves).
	 */
	public static function append_redirect_args( string $location ): string {
		$config = self::config_for_current_post();
		if ( $config === null || $location === '' ) {
			return $location;
		}

		$tab = isset( $_POST[ self::FIELD_TAB ] ) ? sanitize_key( wp_unslash( (string) $_POST[ self::FIELD_TAB ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$tab = self::normalize_tab( $tab, $config );
		if ( $tab !== '' ) {
			$location = add_query_arg( self::QUERY_TAB, $tab, $location );
		}

		$open = self::sanitize_disclosure_id_list(
			self::posted_disclosure_raw(),
			$config['id_prefix']
		);
		// options.php redirects to wp_get_referer(), which still has disclosures=
		// from the previous save. Empty POST must strip that arg or closed
		// sections reopen.
		if ( $open !== [] ) {
			$location = add_query_arg( self::QUERY_DISCLOSURES, implode( ',', $open ), $location );
		} else {
			$location = remove_query_arg( self::QUERY_DISCLOSURES, $location );
		}

		return $location;
	}

	/**
	 * @param string $location Redirect URL.
	 * @return string
	 */
	public static function filter_redirect( $location ) {
		if ( ! is_string( $location ) || $location === '' ) {
			return $location;
		}
		$config = self::config_for_current_post();
		if ( $config === null ) {
			return $location;
		}
		if ( false !== strpos( $location, 'options.php' ) ) {
			$slug = self::page_slug_for_config( $config );
			if ( $slug !== '' ) {
				$query = [];
				$parts = wp_parse_url( $location );
				if ( is_array( $parts ) && isset( $parts['query'] ) ) {
					parse_str( (string) $parts['query'], $query );
				}
				$location = admin_url( 'admin.php?page=' . $slug );
				if ( isset( $query['settings-updated'] ) ) {
					$location = add_query_arg( 'settings-updated', $query['settings-updated'], $location );
				}
			}
		}
		return self::append_redirect_args( $location );
	}

	/**
	 * @param array<string, mixed> $config Registered screen config.
	 */
	private static function page_slug_for_config( array $config ): string {
		foreach ( self::$screens as $page_slug => $screen ) {
			if ( $screen === $config ) {
				return (string) $page_slug;
			}
			if ( isset( $config['option_group'], $screen['option_group'] )
				&& (string) $config['option_group'] !== ''
				&& (string) $screen['option_group'] === (string) $config['option_group'] ) {
				return (string) $page_slug;
			}
		}
		return '';
	}

	/**
	 * Enqueue settings-tab CSS/JS (no raw admin_head / admin_footer tags).
	 */
	public static function enqueue_assets(): void {
		$config = self::current_screen();
		if ( $config === null || ! defined( 'CBSHUB_PLUGINS_HUB_DIR' ) ) {
			return;
		}

		$hub_file = CBSHUB_PLUGINS_HUB_DIR . 'bootstrap.php';
		$ver      = defined( 'CBSHUB_PLUGINS_HUB_VERSION' ) ? (string) CBSHUB_PLUGINS_HUB_VERSION : '0.0.0';

		$tabs_css_rel  = 'assets/admin-settings-ui-tabs.css';
		$boot_js_rel   = 'assets/admin-settings-ui-boot.js';
		$footer_js_rel = 'assets/admin-settings-ui-footer.js';

		$tabs_css_path  = CBSHUB_PLUGINS_HUB_DIR . $tabs_css_rel;
		$boot_js_path   = CBSHUB_PLUGINS_HUB_DIR . $boot_js_rel;
		$footer_js_path = CBSHUB_PLUGINS_HUB_DIR . $footer_js_rel;

		if ( ! is_readable( $tabs_css_path ) || ! is_readable( $boot_js_path ) || ! is_readable( $footer_js_path ) ) {
			return;
		}

		$tabs_css_ver  = function_exists( 'cbshub_plugins_hub_asset_version' ) ? cbshub_plugins_hub_asset_version( $tabs_css_path, $ver ) : $ver;
		$boot_js_ver   = function_exists( 'cbshub_plugins_hub_asset_version' ) ? cbshub_plugins_hub_asset_version( $boot_js_path, $ver ) : $ver;
		$footer_js_ver = function_exists( 'cbshub_plugins_hub_asset_version' ) ? cbshub_plugins_hub_asset_version( $footer_js_path, $ver ) : $ver;

		$style_handle  = 'cbshub-plugins-hub-settings-ui-tabs';
		$boot_handle   = 'cbshub-plugins-hub-settings-ui-boot';
		$footer_handle = 'cbshub-plugins-hub-settings-ui-footer';

		wp_enqueue_style(
			$style_handle,
			plugins_url( $tabs_css_rel, $hub_file ),
			[],
			$tabs_css_ver
		);

		$tabs = $config['tabs'];
		$inline_css = '';
		foreach ( $tabs as $tab ) {
			$tab_esc     = esc_attr( $tab );
			$inline_css .= 'html[data-cbs-tab="' . $tab_esc . '"] .cbs-admin-wrap .cbs-admin-tab[data-cbs-tab-panel="' . $tab_esc . '"]{display:block;}';
		}
		if ( $inline_css !== '' ) {
			wp_add_inline_style( $style_handle, $inline_css );
		}

		wp_enqueue_script(
			$boot_handle,
			plugins_url( $boot_js_rel, $hub_file ),
			[],
			$boot_js_ver,
			false
		);

		$boot_config = [
			'tabs'             => array_values( $tabs ),
			'aliases'          => (object) $config['tab_aliases'],
			'defaultTab'       => $config['default_tab'],
			'storagePrefix'    => $config['storage_prefix'],
			'formSelector'     => $config['form_selector'],
			'idPrefix'         => $config['id_prefix'],
			'fieldTab'         => self::FIELD_TAB,
			'fieldDisclosures' => self::FIELD_DISCLOSURES,
		];

		$boot_inline  = 'window.cbshubAdminPersist = ' . wp_json_encode( $boot_config ) . ';';
		$boot_inline .= '(function(){var cfg=window.cbshubAdminPersist;var allowed={};(cfg.tabs||[]).forEach(function(t){allowed[t]=1;});var tab=cfg.defaultTab||"";try{var q=new URLSearchParams(window.location.search).get("tab");if(q&&cfg.aliases&&cfg.aliases[q]){q=cfg.aliases[q];}if(q&&allowed[q]){tab=q;}}catch(e){}try{if(cfg.storagePrefix){localStorage.removeItem(cfg.storagePrefix+"_tab");}}catch(eTab){}if(tab){document.documentElement.setAttribute("data-cbs-tab",tab);}})();';
		wp_add_inline_script( $boot_handle, $boot_inline, 'after' );

		wp_enqueue_script(
			$footer_handle,
			plugins_url( $footer_js_rel, $hub_file ),
			[ $boot_handle ],
			$footer_js_ver,
			true
		);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function current_screen(): ?array {
		if ( ! is_admin() || self::$screens === [] ) {
			return null;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $page === '' || ! isset( self::$screens[ $page ] ) ) {
			return null;
		}
		return self::$screens[ $page ];
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function config_for_current_post(): ?array {
		if ( self::$screens === [] ) {
			return null;
		}
		$option_page = isset( $_POST['option_page'] ) ? sanitize_key( wp_unslash( (string) $_POST['option_page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$action      = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( (string) $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		foreach ( self::$screens as $config ) {
			if ( $option_page !== '' && $config['option_group'] !== '' && $option_page === $config['option_group'] ) {
				return $config;
			}
			if ( $action !== '' && in_array( $action, $config['admin_post_actions'], true ) ) {
				return $config;
			}
		}
		return null;
	}

	/**
	 * @param array<string, mixed> $config Screen config.
	 */
	private static function normalize_tab( string $tab, array $config ): string {
		if ( isset( $config['tab_aliases'][ $tab ] ) ) {
			$tab = $config['tab_aliases'][ $tab ];
		}
		if ( $tab !== '' && in_array( $tab, $config['tabs'], true ) ) {
			return $tab;
		}
		return '';
	}

	/**
	 * Hidden field from the settings form (options.php referer save).
	 */
	private static function posted_disclosure_raw(): string {
		if ( ! isset( $_POST[ self::FIELD_DISCLOSURES ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return '';
		}
		$posted = wp_unslash( $_POST[ self::FIELD_DISCLOSURES ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_array( $posted ) ) {
			return implode( ',', array_map( 'strval', $posted ) );
		}
		return (string) $posted;
	}

	/**
	 * @return array<int, string>
	 */
	private static function sanitize_disclosure_id_list( $raw, string $id_prefix ): array {
		if ( ! is_string( $raw ) || $raw === '' ) {
			return [];
		}
		$ids = [];
		foreach ( explode( ',', $raw ) as $item ) {
			$item = sanitize_key( $item );
			if ( $item === '' ) {
				continue;
			}
			if ( $id_prefix !== '' && strpos( $item, $id_prefix ) !== 0 ) {
				continue;
			}
			$ids[] = $item;
		}
		return array_values( array_unique( $ids ) );
	}
}
