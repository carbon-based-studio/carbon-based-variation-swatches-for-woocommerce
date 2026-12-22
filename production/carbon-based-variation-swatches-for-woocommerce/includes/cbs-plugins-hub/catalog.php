<?php
/**
 * Static Carbon Based Studio product catalog for the admin dashboard.
 *
 * Auction Manager - NZ is the Trade Me marketplace plugin. There is no separate
 * Trade Me product. Do not add auction-manager-trade-me (or similar) here.
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Customer-facing CBS products shown on the hub dashboard.
 */
final class CBSHUB_Plugins_Hub_Catalog {

	public const SHOP_HOME     = 'https://carbonbasedstudio.com';
	public const DOCS_INDEX    = 'https://carbonbasedstudio.com/documentation/';
	public const SUPPORT_PAGE  = 'https://carbonbasedstudio.com/support/';
	public const FAQS_PAGE     = 'https://carbonbasedstudio.com/faqs/';
	public const SUPPORT_EMAIL = 'support@carbonbasedstudio.com';
	public const SALES_EMAIL   = 'sales@carbonbasedstudio.com';
	public const BILLING_EMAIL = 'billing@carbonbasedstudio.com';

	/**
	 * Admin page slugs that must never appear on Installed / Plugins / Guides.
	 *
	 * @return list<string>
	 */
	public static function hidden_page_slugs(): array {
		return [
			'cbsl-licensing',
			'cbss-subscriptions',
		];
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public static function products(): array {
		$shop = self::SHOP_HOME;

		$products = [
			[
				'id'                       => 'menu-search',
				'name'                     => __( 'Menu Search', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsms_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'free',
				'requires_woocommerce'     => false,
				'one_liner'                => __( 'Adds a search toggle to classic WordPress menus, with a branded dropdown panel.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-menu-search/',
				'guide_url'                => $shop . '/documentation/menu-search/',
				'wporg_url'                => 'https://wordpress.org/plugins/carbon-based-menu-search/',
				'plugin_files'             => [
					'carbon-based-menu-search/carbon-based-menu-search.php',
					'carbon-based-studio-menu-search/carbon-based-studio-menu-search.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'menu-side-cart',
				'name'                     => __( 'Menu Side Cart', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsmsc_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'free',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Adds a cart icon to classic menus and an off-canvas mini cart that updates without a reload.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-menu-side-cart/',
				'guide_url'                => $shop . '/documentation/menu-side-cart/',
				'wporg_url'                => 'https://wordpress.org/plugins/carbon-based-menu-side-cart/',
				'plugin_files'             => [
					'carbon-based-menu-side-cart/carbon-based-menu-side-cart.php',
					'carbon-based-studio-menu-side-cart/carbon-based-studio-menu-side-cart.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'ajax-add-to-cart',
				'name'                     => __( 'AJAX Add to Cart', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbajaxatc_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'free',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'AJAX add-to-cart on WooCommerce product pages so shoppers stay on the page.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-ajax-add-to-cart/',
				'guide_url'                => $shop . '/documentation/ajax-add-to-cart/',
				'wporg_url'                => 'https://wordpress.org/plugins/carbon-based-ajax-add-to-cart/',
				'plugin_files'             => [
					'carbon-based-ajax-add-to-cart/carbon-based-ajax-add-to-cart.php',
					'carbon-based-studio-ajax-add-to-cart/carbon-based-studio-ajax-add-to-cart.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'auto-category-thumbnails-for-woocommerce',
				'name'                     => __( 'Auto Category Thumbnails', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsacat_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'free',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Fills empty WooCommerce category images from a product in that category.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-auto-category-thumbnails-for-woocommerce/',
				'guide_url'                => $shop . '/documentation/auto-category-thumbnails-for-woocommerce/',
				'wporg_url'                => 'https://wordpress.org/plugins/carbon-based-auto-category-thumbnails-for-woocommerce/',
				'plugin_files'             => [
					'carbon-based-auto-category-thumbnails-for-woocommerce/carbon-based-auto-category-thumbnails-for-woocommerce.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'email-customizer-for-woocommerce',
				'name'                     => __( 'Email Customizer', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbswec-woocommerce-email-customizer',
				'in_catalog'               => true,
				'tier'                     => 'free',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Design WooCommerce customer emails in WordPress, with live preview and a test send.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-email-customizer-for-woocommerce/',
				'guide_url'                => $shop . '/documentation/email-customizer-for-woocommerce/',
				'wporg_url'                => 'https://wordpress.org/plugins/carbon-based-email-customizer-for-woocommerce/',
				'plugin_files'             => [
					'carbon-based-email-customizer-for-woocommerce/carbon-based-email-customizer-for-woocommerce.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'image-controller',
				'name'                     => __( 'Image Controller', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsic_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'premium',
				'requires_woocommerce'     => false,
				'one_liner'                => __( 'Smaller next-gen images, fewer unused thumbnails, and upload limits from one plugin.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-image-controller/',
				'guide_url'                => $shop . '/documentation/image-controller/',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-image-controller/carbon-based-image-controller.php',
					'carbon-based-studio-image-controller/carbon-based-studio-image-controller.php',
				],
				'license_option'           => 'cbsic_license_key',
				'license_transient_prefix' => 'cbsic_license_status_',
				'license_slug'             => 'image-controller',
			],
			[
				'id'                       => 'agentic-shop',
				'name'                     => __( 'Agentic Shop', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsas_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'premium',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Accept crypto and agent checkout flows on WooCommerce.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-agentic-shop/',
				'guide_url'                => $shop . '/documentation/agentic-shop/',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-agentic-shop/carbon-based-agentic-shop.php',
				],
				'license_option'           => 'cbsas_license_key',
				'license_transient_prefix' => 'cbsas_license_status_',
				'license_slug'             => 'agentic-shop',
			],
			[
				'id'                       => 'auction-manager-nz',
				'name'                     => __( 'Auction Manager - NZ', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsam-nz-listings',
				'in_catalog'               => true,
				'tier'                     => 'premium',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Connect WooCommerce to Trade Me: prepare, publish, revise, and import sales as orders.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-auction-manager-nz/',
				'guide_url'                => $shop . '/documentation/auction-manager-nz/',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-auction-manager-nz/carbon-based-auction-manager-nz.php',
					'carbon-based-studio-auction-manager-nz/carbon-based-studio-auction-manager-nz.php',
				],
				'license_option'           => 'cbsam_nz_license_key',
				'license_transient_prefix' => 'cbsam_nz_license_status_',
				'license_slug'             => 'auction-manager-nz',
			],
			[
				'id'                       => 'auction-manager-ebay-au',
				'name'                     => __( 'Auction Manager - eBay AU', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsam-ebay-au-listings',
				'in_catalog'               => true,
				'tier'                     => 'premium',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Connect WooCommerce to eBay Australia: listings, policies, and order import.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-auction-manager-ebay-au/',
				'guide_url'                => $shop . '/documentation/auction-manager-ebay-au/',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-auction-manager-ebay-au/carbon-based-auction-manager-ebay-au.php',
					'carbon-based-studio-auction-manager-ebay-au/carbon-based-studio-auction-manager-ebay-au.php',
				],
				'license_option'           => 'cbsam_ebay_au_license_key',
				'license_transient_prefix' => 'cbsam_ebay_au_license_status_',
				'license_slug'             => 'auction-manager-ebay-au',
			],
			[
				'id'                       => 'mobile-menu',
				'name'                     => __( 'Mobile Menu', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsmm_settings_page',
				'in_catalog'               => true,
				'tier'                     => 'free',
				'requires_woocommerce'     => false,
				'one_liner'                => __( 'Fixed bottom bar and slide-out menu for mobile, with optional product search.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-mobile-menu/',
				'guide_url'                => $shop . '/documentation/mobile-menu/',
				'wporg_url'                => 'https://wordpress.org/plugins/carbon-based-mobile-menu/',
				'plugin_files'             => [
					'carbon-based-mobile-menu/carbon-based-mobile-menu.php',
					'carbon-based-studio-mobile-menu/carbon-based-studio-mobile-menu.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'admin-menu',
				'name'                     => __( 'Admin Menu', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbs_admin_menu_settings_page',
				'in_catalog'               => false,
				'tier'                     => 'free',
				'requires_woocommerce'     => false,
				'one_liner'                => __( 'Hide and tidy the WordPress admin menu and admin bar for staff without a full white-label suite.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => '',
				'guide_url'                => '',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-admin-menu/carbon-based-admin-menu.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'coming-soon',
				'name'                     => __( 'Coming Soon', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbscs_settings_page',
				'in_catalog'               => false,
				'tier'                     => 'free',
				'requires_woocommerce'     => false,
				'one_liner'                => __( 'A branded coming soon page with admin bypass.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => '',
				'guide_url'                => '',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-coming-soon/carbon-based-coming-soon.php',
					'carbon-based-studio-coming-soon/carbon-based-studio-coming-soon.php',
				],
				'license_option'           => '',
				'license_transient_prefix' => '',
				'license_slug'             => '',
			],
			[
				'id'                       => 'auction-manager-ebay-us',
				'name'                     => __( 'Auction Manager - eBay US', 'carbon-based-variation-swatches-for-woocommerce' ),
				'page_slug'                => 'cbsam-ebay-us-listings',
				'in_catalog'               => true,
				'tier'                     => 'premium',
				'requires_woocommerce'     => true,
				'one_liner'                => __( 'Connect WooCommerce to eBay United States: listings, policies, and order import.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url'              => $shop . '/product/carbon-based-auction-manager-ebay-us/',
				'guide_url'                => $shop . '/documentation/auction-manager-ebay-us/',
				'wporg_url'                => '',
				'plugin_files'             => [
					'carbon-based-auction-manager-ebay-us/carbon-based-auction-manager-ebay-us.php',
					'carbon-based-studio-auction-manager-ebay-us/carbon-based-studio-auction-manager-ebay-us.php',
				],
				'license_option'           => 'cbsam_ebay_us_license_key',
				'license_transient_prefix' => 'cbsam_ebay_us_license_status_',
				'license_slug'             => 'auction-manager-ebay-us',
			],
		];

		/**
		 * Filter the hub dashboard product catalog.
		 *
		 * @param list<array<string, mixed>> $products Catalog rows.
		 */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared hub hook name.
		return apply_filters( 'cbshub_plugins_hub_catalog_products', $products );
	}

	/**
	 * Products shown on Plugins / Guides (not shop-only or unpublished).
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function catalog_products(): array {
		$out = [];
		foreach ( self::products() as $product ) {
			if ( ! empty( $product['in_catalog'] ) ) {
				$out[] = $product;
			}
		}

		return $out;
	}

	/**
	 * Catalog products that have a non-empty link for one dashboard tab.
	 *
	 * @param 'product_url'|'guide_url' $url_key Plugins tab needs product_url; Guides tab needs guide_url.
	 * @return list<array<string, mixed>>
	 */
	public static function catalog_products_with( string $url_key ): array {
		$out = [];
		foreach ( self::catalog_products() as $product ) {
			if ( (string) ( $product[ $url_key ] ?? '' ) !== '' ) {
				$out[] = $product;
			}
		}

		return $out;
	}

	/**
	 * Catalog products A–Z by name. Installed state does not affect order.
	 *
	 * @param list<array<string, mixed>> $products Catalog rows.
	 * @return list<array<string, mixed>>
	 */
	public static function sort_by_name( array $products ): array {
		usort(
			$products,
			static function ( array $a, array $b ): int {
				return strcasecmp( (string) ( $a['name'] ?? '' ), (string) ( $b['name'] ?? '' ) );
			}
		);

		return $products;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function by_page_slug( string $page_slug ): ?array {
		$page_slug = sanitize_key( $page_slug );
		foreach ( self::products() as $product ) {
			if ( (string) ( $product['page_slug'] ?? '' ) === $page_slug ) {
				return $product;
			}
		}

		return null;
	}

	/**
	 * Whether this product’s settings page is in the Carbon Based submenu.
	 *
	 * @param array<string, mixed> $product Catalog row.
	 * @param list<string>         $installed_page_slugs Submenu page slugs on this site.
	 */
	public static function is_installed( array $product, array $installed_page_slugs ): bool {
		$slug = (string) ( $product['page_slug'] ?? '' );

		return $slug !== '' && in_array( $slug, $installed_page_slugs, true );
	}

	/**
	 * First matching active plugin basename, if any.
	 *
	 * @param array<string, mixed> $product Catalog row.
	 */
	public static function active_plugin_file( array $product ): string {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$files = $product['plugin_files'] ?? [];
		if ( ! is_array( $files ) ) {
			return '';
		}

		foreach ( $files as $file ) {
			$file = (string) $file;
			if ( $file !== '' && is_plugin_active( $file ) ) {
				return $file;
			}
		}

		return '';
	}

	/**
	 * Version: from an active catalog plugin file. No shop HTTP.
	 *
	 * @param array<string, mixed> $product Catalog row.
	 */
	public static function plugin_version( array $product ): string {
		$file = self::active_plugin_file( $product );
		if ( $file === '' ) {
			return '';
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$path = WP_PLUGIN_DIR . '/' . $file;
		if ( ! is_readable( $path ) ) {
			return '';
		}

		$data = get_plugin_data( $path, false, false );

		return isset( $data['Version'] ) ? (string) $data['Version'] : '';
	}

	/**
	 * Licence chip from local option + cached status transient only. No shop HTTP.
	 *
	 * @param array<string, mixed> $product Catalog row.
	 * @return array{status: string, label: string}|null
	 */
	public static function local_license_state( array $product ): ?array {
		$option = (string) ( $product['license_option'] ?? '' );
		if ( $option === '' ) {
			return null;
		}

		$key = trim( (string) get_option( $option, '' ) );
		if ( $key === '' ) {
			return [
				'status' => 'not_activated',
				'label'  => __( 'Not activated', 'carbon-based-variation-swatches-for-woocommerce' ),
			];
		}

		$prefix = (string) ( $product['license_transient_prefix'] ?? '' );
		$slug   = (string) ( $product['license_slug'] ?? '' );
		if ( $prefix !== '' && $slug !== '' ) {
			$cached = get_transient( $prefix . md5( $key . '|' . $slug ) );
			if ( is_array( $cached ) && isset( $cached['status'] ) ) {
				$status = sanitize_key( (string) $cached['status'] );
				$label  = isset( $cached['label'] ) ? (string) $cached['label'] : '';
				if ( $label === '' ) {
					$label = self::license_status_label( $status );
				}

				return [
					'status' => $status,
					'label'  => $label,
				];
			}
		}

		// Key is stored but status has not been cached yet (Licence tab / update
		// check). Do not show “Key saved” on the dashboard — it looks broken next
		// to cards that already show Active. Silence until we have a real status.
		return null;
	}

	/**
	 * Update available from the existing update_plugins transient only.
	 *
	 * @param array<string, mixed> $product Catalog row.
	 * @return array{available: bool, latest: string, upgrade_url: string}
	 */
	public static function local_update_state( array $product ): array {
		$empty = [
			'available'   => false,
			'latest'      => '',
			'upgrade_url' => '',
		];

		$file = self::active_plugin_file( $product );
		if ( $file === '' ) {
			return $empty;
		}

		$transient = get_site_transient( 'update_plugins' );
		if ( ! is_object( $transient ) || ! isset( $transient->response[ $file ] ) ) {
			return $empty;
		}

		$update = $transient->response[ $file ];
		$latest = is_object( $update ) ? (string) ( $update->new_version ?? '' ) : '';
		if ( $latest === '' ) {
			return $empty;
		}

		$upgrade_url = '';
		if ( current_user_can( 'update_plugins' ) ) {
			$upgrade_url = wp_nonce_url(
				self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $file ) ),
				'upgrade-plugin_' . $file
			);
		}

		return [
			'available'   => true,
			'latest'      => $latest,
			'upgrade_url' => $upgrade_url,
		];
	}

	/**
	 * Complementary pairings for the Installed tab (max two). Easy to remove.
	 *
	 * @param list<string> $installed_page_slugs Submenu page slugs on this site.
	 * @return list<array{text: string, product_url: string, name: string}>
	 */
	public static function suggestions( array $installed_page_slugs ): array {
		$have = array_fill_keys( $installed_page_slugs, true );
		$out  = [];

		$ajax = self::by_page_slug( 'cbajaxatc_settings_page' );
		$cart = self::by_page_slug( 'cbsmsc_settings_page' );
		$ic   = self::by_page_slug( 'cbsic_settings_page' );

		if ( isset( $have['cbsmsc_settings_page'] ) && ! isset( $have['cbajaxatc_settings_page'] ) && is_array( $ajax ) ) {
			$out[] = [
				'text'        => __( 'Product-page add to cart will not open the side cart without AJAX Add to Cart.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url' => (string) ( $ajax['product_url'] ?? '' ),
				'name'        => (string) ( $ajax['name'] ?? '' ),
			];
		}

		if ( isset( $have['cbajaxatc_settings_page'] ) && ! isset( $have['cbsmsc_settings_page'] ) && is_array( $cart ) ) {
			$out[] = [
				'text'        => __( 'AJAX Add to Cart pairs with Menu Side Cart for an off-canvas cart after add.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url' => (string) ( $cart['product_url'] ?? '' ),
				'name'        => (string) ( $cart['name'] ?? '' ),
			];
		}

		$has_auction = isset( $have['cbsam-nz-listings'] ) || isset( $have['cbsam-ebay-au-listings'] );
		if ( $has_auction && ! isset( $have['cbsic_settings_page'] ) && is_array( $ic ) ) {
			$out[] = [
				'text'        => __( 'Image Controller keeps listing photos smaller without a separate image plugin.', 'carbon-based-variation-swatches-for-woocommerce' ),
				'product_url' => (string) ( $ic['product_url'] ?? '' ),
				'name'        => (string) ( $ic['name'] ?? '' ),
			];
		}

		return array_slice( $out, 0, 2 );
	}

	private static function license_status_label( string $status ): string {
		$labels = [
			'not_activated' => __( 'Not activated', 'carbon-based-variation-swatches-for-woocommerce' ),
			'active'        => __( 'Active', 'carbon-based-variation-swatches-for-woocommerce' ),
			'expired'       => __( 'Expired', 'carbon-based-variation-swatches-for-woocommerce' ),
			'revoked'       => __( 'Revoked', 'carbon-based-variation-swatches-for-woocommerce' ),
			'invalid'       => __( 'Invalid', 'carbon-based-variation-swatches-for-woocommerce' ),
			'unknown'       => __( 'Unable to verify', 'carbon-based-variation-swatches-for-woocommerce' ),
			'key_saved'     => __( 'Key saved', 'carbon-based-variation-swatches-for-woocommerce' ),
		];

		return $labels[ $status ] ?? $status;
	}
}
