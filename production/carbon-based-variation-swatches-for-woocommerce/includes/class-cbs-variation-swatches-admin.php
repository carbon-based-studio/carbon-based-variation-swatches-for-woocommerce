<?php
/**
 * Admin settings (Carbon Based hub + CBS branding).
 *
 * @package Carbon_Based_Variation_Swatches
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class CBS_Variation_Swatches_Admin {

	public const PAGE_SLUG = 'cbs-variation-swatches';

	public function __construct() {
		add_action( 'admin_init', [ $this, 'register_settings' ], 10 );
		add_action( 'admin_init', [ $this, 'register_hub_branded_admin_screen' ], 5 );
		add_action( 'admin_menu', [ $this, 'register_admin_menu' ], 20 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_filter(
			'plugin_action_links_' . plugin_basename( CBS_VARIATION_SWATCHES_PLUGIN_FILE ),
			[ $this, 'plugin_action_links' ]
		);
	}

	public function register_hub_branded_admin_screen(): void {
		if ( ! function_exists( 'cbshub_plugins_hub_register_admin_branded_screen' ) ) {
			return;
		}

		cbshub_plugins_hub_register_admin_branded_screen(
			self::PAGE_SLUG,
			[
				'type'        => 'settings',
				'subnav'      => false,
				'text_domain' => 'carbon-based-variation-swatches-for-woocommerce',
			]
		);

		if ( function_exists( 'cbshub_plugins_hub_register_settings_ui_persist' ) ) {
			cbshub_plugins_hub_register_settings_ui_persist(
				self::PAGE_SLUG,
				[
					'option_group'   => CBS_Variation_Swatches_Settings::OPTION_GROUP,
					'tabs'           => [ 'locations', 'appearance', 'advanced' ],
					'default_tab'    => 'locations',
					'storage_prefix' => 'cbs_variation_swatches',
					'id_prefix'      => 'cbs-vs-',
					'form_selector'  => '#cbs-vs-settings-form',
				]
			);
		}
	}

	public function register_admin_menu(): void {
		$parent = defined( 'CBSHUB_PLUGINS_PARENT_SLUG' ) ? CBSHUB_PLUGINS_PARENT_SLUG : 'carbon-based-plugins';

		add_submenu_page(
			$parent,
			__( 'Variation Swatches for WooCommerce', 'carbon-based-variation-swatches-for-woocommerce' ),
			__( 'Variation Swatches', 'carbon-based-variation-swatches-for-woocommerce' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render_settings_page' ]
		);
	}

	public function register_settings(): void {
		register_setting(
			CBS_Variation_Swatches_Settings::OPTION_GROUP,
			CBS_Variation_Swatches_Settings::OPTION_KEY,
			[
				'type'              => 'array',
				'sanitize_callback' => [ CBS_Variation_Swatches_Settings::class, 'sanitize' ],
			]
		);
	}

	/**
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( strpos( $hook_suffix, self::PAGE_SLUG ) === false ) {
			return;
		}

		wp_enqueue_style(
			'cbs-vs-admin-settings',
			CBS_VARIATION_SWATCHES_PLUGIN_URL . 'assets/admin/settings.css',
			[],
			CBS_VARIATION_SWATCHES_VERSION
		);

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script(
			'wp-color-picker',
			'jQuery(function($){ $(".cbs-vs-color-picker").wpColorPicker(); });'
		);
	}

	/**
	 * @param array<int, string> $links Plugin action links.
	 * @return array<int, string>
	 */
	public function plugin_action_links( array $links ): array {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'carbon-based-variation-swatches-for-woocommerce' ) . '</a>'
		);
		return $links;
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$o           = CBS_Variation_Swatches_Settings::get();
		$header_logo = plugins_url( 'includes/cbs-plugins-hub/assets/cbs-header-logo.svg', CBS_VARIATION_SWATCHES_PLUGIN_FILE );
		$font_size   = CBS_Variation_Swatches_Settings::clamp_font_size( (int) ( $o['font_size'] ?? 16 ) );

		$tabs = [
			'locations'  => __( 'Locations', 'carbon-based-variation-swatches-for-woocommerce' ),
			'appearance' => __( 'Appearance', 'carbon-based-variation-swatches-for-woocommerce' ),
			'advanced'   => __( 'Advanced', 'carbon-based-variation-swatches-for-woocommerce' ),
		];

		$placements = [
			'before_title' => __( 'Before title', 'carbon-based-variation-swatches-for-woocommerce' ),
			'after_title'  => __( 'After title, before price', 'carbon-based-variation-swatches-for-woocommerce' ),
			'after_price'  => __( 'After price, before Add to Cart (default)', 'carbon-based-variation-swatches-for-woocommerce' ),
			'after_atc'    => __( 'After Add to Cart button', 'carbon-based-variation-swatches-for-woocommerce' ),
		];

		$option_key = CBS_Variation_Swatches_Settings::OPTION_KEY;
		?>
		<div class="wrap cbs-vs-admin-wrap cbs-admin-wrap">
			<div class="wp-header-end" aria-hidden="true"></div>
			<header class="cbs-vs-page-header cbs-admin-page-header">
				<div class="cbs-vs-page-header__inner cbs-admin-page-header__inner">
					<div class="cbs-vs-page-header__title-wrap cbs-admin-page-header__title-wrap">
						<img class="cbs-vs-page-header__logo cbs-admin-page-header__logo" src="<?php echo esc_url( $header_logo ); ?>" width="48" height="48" alt="" />
						<h1 class="cbs-vs-page-header__title cbs-admin-page-header__title">
							<span class="cbs-vs-page-header__brand"><?php esc_html_e( 'Carbon Based', 'carbon-based-variation-swatches-for-woocommerce' ); ?></span>
							<span class="cbs-vs-page-header__product cbs-admin-page-header__product"><?php esc_html_e( 'Variation Swatches', 'carbon-based-variation-swatches-for-woocommerce' ); ?></span>
							<span class="cbs-vs-page-header__version cbs-admin-page-header__version">v<?php echo esc_html( CBS_VARIATION_SWATCHES_VERSION ); ?></span>
						</h1>
					</div>
				</div>
			</header>

			<nav class="nav-tab-wrapper cbs-vs-tab-nav cbs-admin-nav wp-clearfix" id="cbs-vs-tab-nav" aria-label="<?php esc_attr_e( 'Variation Swatches settings sections', 'carbon-based-variation-swatches-for-woocommerce' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="#" class="nav-tab cbs-vs-nav-tab" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="cbs-vs-settings-shell cbs-admin-settings-shell">
				<form method="post" action="options.php" id="cbs-vs-settings-form" class="cbs-admin-settings-form">
					<?php settings_fields( CBS_Variation_Swatches_Settings::OPTION_GROUP ); ?>
					<?php
					if ( function_exists( 'cbshub_plugins_hub_print_settings_persist_fields' ) ) {
						cbshub_plugins_hub_print_settings_persist_fields();
					}
					?>

					<div class="cbs-vs-tab cbs-vs-tab-active cbs-admin-tab" id="cbs-vs-tab-locations" data-cbs-tab-panel="locations">
						<div class="cbs-vs-panel">
							<div class="cbs-vs-settings-rows">
								<?php
								foreach (
									[
										'enable_shop'     => __( 'Shop page', 'carbon-based-variation-swatches-for-woocommerce' ),
										'enable_category' => __( 'Category and archive pages', 'carbon-based-variation-swatches-for-woocommerce' ),
										'enable_home'     => __( 'Homepage', 'carbon-based-variation-swatches-for-woocommerce' ),
										'enable_related'  => __( 'Related products on single product pages', 'carbon-based-variation-swatches-for-woocommerce' ),
									] as $key => $label
								) {
									$this->render_checkbox_row( $option_key, $key, ! empty( $o[ $key ] ), $label );
								}
								?>
							</div>
						</div>
					</div>

					<div class="cbs-vs-tab cbs-admin-tab" id="cbs-vs-tab-appearance" data-cbs-tab-panel="appearance">
						<?php $this->echo_disclosure_open( 'cbs-vs-appearance-layout', __( 'Archive and loop layout', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
							<div class="cbs-vs-settings-rows">
								<?php
								$placement_select = '<select class="cbs-vs-field-input" name="' . esc_attr( $option_key ) . '[placement]" id="cbs-vs_placement">';
								foreach ( $placements as $val => $label ) {
									$placement_select .= '<option value="' . esc_attr( $val ) . '"' . selected( $o['placement'], $val, false ) . '>' . esc_html( $label ) . '</option>';
								}
								$placement_select .= '</select>';
								$this->render_row(
									__( 'Button placement', 'carbon-based-variation-swatches-for-woocommerce' ),
									$placement_select,
									'cbs-vs_placement',
									__( 'Applies to shop loops and related products. Single product layout is automatic.', 'carbon-based-variation-swatches-for-woocommerce' )
								);

								$font_control = '<input type="number" class="cbs-vs-field-input small-text" name="' . esc_attr( $option_key ) . '[font_size]" id="cbs-vs_font_size" min="10" max="24" step="1" value="' . esc_attr( (string) $font_size ) . '" />';
								$this->render_row(
									__( 'Swatch font size (px)', 'carbon-based-variation-swatches-for-woocommerce' ),
									$font_control,
									'cbs-vs_font_size',
									__( 'Swatch labels on archives and the product page. Default 16. Does not change Add to Cart.', 'carbon-based-variation-swatches-for-woocommerce' )
								);
								?>
							</div>
						<?php $this->echo_disclosure_close(); ?>
						<?php $this->echo_disclosure_open( 'cbs-vs-appearance-colours', __( 'Button colours', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
							<div class="cbs-vs-settings-rows">
								<?php
								foreach (
									[
										'color_inactive' => __( 'Inactive', 'carbon-based-variation-swatches-for-woocommerce' ),
										'color_active'   => __( 'Active and hover', 'carbon-based-variation-swatches-for-woocommerce' ),
										'color_text'     => __( 'Button text', 'carbon-based-variation-swatches-for-woocommerce' ),
										'color_disabled' => __( 'Disabled combination (product page)', 'carbon-based-variation-swatches-for-woocommerce' ),
									] as $key => $label
								) {
									$control = '<input type="text" class="cbs-vs-color-picker cbs-vs-field-input" name="' . esc_attr( $option_key ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $o[ $key ] ) . '" />';
									$this->render_row( $label, $control, 'cbs-vs_' . $key, '' );
								}
								?>
							</div>
						<?php $this->echo_disclosure_close(); ?>
					</div>

					<div class="cbs-vs-tab cbs-admin-tab" id="cbs-vs-tab-advanced" data-cbs-tab-panel="advanced">
						<?php $this->echo_disclosure_open( 'cbs-vs-adv-uninstall', __( 'Uninstall', 'carbon-based-variation-swatches-for-woocommerce' ), false, 'cbs-vs-disclosure-details--warning' ); ?>
							<div class="cbs-vs-settings-rows">
								<?php $this->render_uninstall_field(); ?>
							</div>
						<?php $this->echo_disclosure_close(); ?>
					</div>

					<?php submit_button( __( 'Save settings', 'carbon-based-variation-swatches-for-woocommerce' ) ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	private function render_row(
		string $label_text,
		string $control_html,
		string $label_for = '',
		string $description = '',
		bool $full_help = false
	): void {
		$row_class = 'cbs-vs-setting-row' . ( $full_help ? ' cbs-vs-setting-row--full-help' : '' );
		echo '<div class="' . esc_attr( $row_class ) . '">';
		echo '<div class="cbs-vs-setting-row__label">';
		if ( $label_for !== '' ) {
			echo '<label for="' . esc_attr( $label_for ) . '"><strong>' . esc_html( $label_text ) . '</strong></label>';
		} else {
			echo '<strong>' . esc_html( $label_text ) . '</strong>';
		}
		if ( ! $full_help && $description !== '' ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</div><div class="cbs-vs-setting-row__control">';
		echo $control_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller builds escaped markup.
		echo '</div>';
		if ( $full_help && $description !== '' ) {
			echo '<div class="cbs-vs-setting-row__help"><p class="description">' . esc_html( $description ) . '</p></div>';
		}
		echo '</div>';
	}

	private function render_uninstall_field(): void {
		$o  = CBS_Variation_Swatches_Settings::get();
		$on = ! empty( $o['uninstall_remove_data'] );
		$option_key = CBS_Variation_Swatches_Settings::OPTION_KEY;

		$control  = '<label class="cbs-vs-label-check" for="cbs-vs_uninstall_remove_data">';
		$control .= sprintf(
			'<input type="hidden" name="%1$s[uninstall_remove_data]" value="0" /><input type="checkbox" id="cbs-vs_uninstall_remove_data" name="%1$s[uninstall_remove_data]" value="1" %2$s />',
			esc_attr( $option_key ),
			checked( $on, true, false )
		);
		$control .= ' ' . esc_html__( 'Remove all plugin data when the plugin is deleted', 'carbon-based-variation-swatches-for-woocommerce' );
		$control .= '</label>';

		$uninstall_help  = __( 'Deactivate does not remove data. When enabled, deleting this plugin from the Plugins screen permanently removes plugin settings.', 'carbon-based-variation-swatches-for-woocommerce' );
		$uninstall_help .= ' ' . __( 'Cart contents and WooCommerce products are not affected. When disabled (default), uninstall leaves settings on the site.', 'carbon-based-variation-swatches-for-woocommerce' );

		$this->render_row(
			__( 'Delete plugin data', 'carbon-based-variation-swatches-for-woocommerce' ),
			$control,
			'',
			$uninstall_help,
			true
		);
	}

	private function echo_disclosure_open( string $id, string $label, bool $open = false, string $extra_class = '' ): void {
		if ( function_exists( 'cbshub_plugins_hub_echo_disclosure_open' ) ) {
			cbshub_plugins_hub_echo_disclosure_open( $id, $label, $open, $extra_class );
			return;
		}
		echo '<details id="' . esc_attr( $id ) . '"' . ( $open ? ' open' : '' ) . '>';
		echo '<summary>' . esc_html( $label ) . '</summary>';
		echo '<div>';
	}

	private function echo_disclosure_close(): void {
		if ( function_exists( 'cbshub_plugins_hub_echo_disclosure_close' ) ) {
			cbshub_plugins_hub_echo_disclosure_close();
			return;
		}
		echo '</div></details>';
	}

	private function render_checkbox_row(
		string $option_key,
		string $key,
		bool $checked,
		string $label_text,
		string $description = ''
	): void {
		echo '<div class="cbs-vs-setting-row cbs-vs-setting-row--checkbox">';
		echo '<div class="cbs-vs-setting-row__label">';
		echo '<label for="cbs-vs_' . esc_attr( $key ) . '"><strong>' . esc_html( $label_text ) . '</strong></label>';
		if ( $description !== '' ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</div><div class="cbs-vs-setting-row__control">';
		printf(
			'<input type="hidden" name="%1$s[%2$s]" value="0" /><input type="checkbox" id="cbs-vs_%2$s" name="%1$s[%2$s]" value="1" %3$s />',
			esc_attr( $option_key ),
			esc_attr( $key ),
			checked( $checked, true, false )
		);
		echo '</div></div>';
	}
}