<?php
/**
 * Storefront variation swatches (ported from Comic Book Shop Variation Swatches 2.0.10).
 *
 * @package Carbon_Based_Variation_Swatches
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class CBS_Variation_Swatches_Plugin {

	/** @var array<string, mixed> */
	private $opts;

    /**
     * Stores pre-resolved variation data for related products.
     * Populated during woocommerce_related_products filter (mid-template).
     * Output as inline <script> in wp_footer priority 22 — after wp_localize_script
     * outputs the cbsVS object at priority 20, and before document.ready fires.
     */
    private $related_preresolved = [];

	public function __construct() {
		$this->opts = CBS_Variation_Swatches_Settings::get();
		add_action( 'update_option_' . CBS_Variation_Swatches_Settings::OPTION_KEY, [ $this, 'reload_options' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ], 5 );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ], 100 );
        add_action( 'woocommerce_before_shop_loop', [ $this, 'prewarm_term_cache' ] );

        add_action( 'woocommerce_after_shop_loop_item', [ $this, 'render_buttons' ], 9 );

        add_filter( 'woocommerce_loop_add_to_cart_link',    [ $this, 'replace_atc_button' ], 10, 3 );
        add_filter( 'woocommerce_variable_sale_price_html', [ $this, 'suppress_price_range' ], 10, 2 );
        add_filter( 'woocommerce_variable_price_html',      [ $this, 'suppress_price_range' ], 10, 2 );

        // Related products
        // Priority 21: ORP runs at priority 20 — alphabetical load order means CBSVS
        // would run first at priority 20 and receive an empty array. Priority 21
        // guarantees ORP has already populated the IDs before our callback runs.
        add_filter( 'woocommerce_related_products', [ $this, 'prewarm_related_term_cache' ], 21 );
        add_action( 'wp_footer',                    [ $this, 'inject_related_preresolved' ], 22 );

        // Shortcode products (e.g. homepage [random_products] — see prewarm_shortcode_products
        // docblock for notes on CBS Random Products Shortcode v4.3.1+ compatibility).
        add_filter( 'woocommerce_shortcode_products_query', [ $this, 'prewarm_shortcode_products' ], 10, 3 );
    }

    // =========================================================================
    // CONTEXT CHECK
    // =========================================================================

	public function reload_options(): void {
		$this->opts = CBS_Variation_Swatches_Settings::get();
	}

    private function is_enabled() {
        if ( is_shop()             && $this->opts['enable_shop'] )     return true;
        if ( is_product_category() && $this->opts['enable_category'] ) return true;
        if ( is_front_page()       && $this->opts['enable_home'] )     return true;
        if ( is_product()          && $this->opts['enable_related'] )  return true;
        return false;
    }

    /**
     * Swatch label font size in px (Appearance setting). Clamped 10–24.
     */
    private function get_font_size(): int {
        $size = (int) ( $this->opts['font_size'] ?? 16 );
        if ( $size < 10 ) {
            return 10;
        }
        if ( $size > 24 ) {
            return 24;
        }
        return $size;
    }

    // =========================================================================
    // HELPER: PRE-RESOLVE PRODUCT DATA
    //
    // Shared method for resolving variation data across prewarm_term_cache(),
    // prewarm_shortcode_products(), and prewarm_related_term_cache().
    //
    // IMPORTANT: wc_get_product($product_id) MUST be called here for variable
    // products. It triggers read_price_data() which writes the
    // _transient_wc_var_prices_{id} transient as a side-effect. Without this
    // call the render loop hits the DB for price data on every variation.
    // This is the confirmed cause of ~100 extra queries in loop_end.
    // Confirmed necessary via query debugger (02-Mar-2026) — do not remove.
    // =========================================================================

    private function get_preresolved_product_data( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_type( 'variable' ) ) return [];

        $variation_ids = $product->get_children();
        if ( empty( $variation_ids ) ) return [];

        $data = [];
        foreach ( $variation_ids as $variation_id ) {
            $variation = wc_get_product( $variation_id );
            if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
                continue;
            }

            $price_html = $variation->get_price_html();
            if ( strpos( $price_html, '<span class="price">' ) === false ) {
                $price_html = '<span class="price">' . $price_html . '</span>';
            }

            $attr_parts = [];
            foreach ( $variation->get_variation_attributes() as $attr_name => $attr_value ) {
                $key          = ( strpos( $attr_name, 'attribute_' ) === 0 )
                                ? $attr_name
                                : 'attribute_' . $attr_name;
                $attr_parts[] = $key . '=' . rawurlencode( $attr_value );
            }
            if ( empty( $attr_parts ) ) continue;

            $data[] = [
                'variation_id' => $variation_id,
                'price_html'   => $price_html,
                'attr_string'  => implode( '&', $attr_parts ),
            ];
        }
        return $data;
    }

    // =========================================================================
    // CACHE PRE-WARMING + DEFAULT VARIATION PRE-RESOLUTION (archive pages)
    //
    // NOTE: The critical wc_get_product() call that writes _transient_wc_var_prices_*
    // occurs inside get_preresolved_product_data() — not directly in this method.
    // Do not bypass the helper or call it conditionally before Job 2 runs.
    // =========================================================================

    public function prewarm_term_cache() {
        global $wp_query;
        if ( empty( $wp_query->posts ) ) return;

        $product_ids = wp_list_pluck( $wp_query->posts, 'ID' );

        // --- Job 1: warm term object cache for ALL products on the page ---
        $attr_taxes = wc_get_attribute_taxonomies();
        if ( ! empty( $attr_taxes ) ) {
            $taxonomies = array_map( function( $tax ) {
                return wc_attribute_taxonomy_name( $tax->attribute_name );
            }, $attr_taxes );
            wp_get_object_terms( $product_ids, $taxonomies );
        }

        if ( ! $this->is_enabled() ) return;

        // --- Job 2: pre-resolve ALL variations ---
        $preresolved = [];
        foreach ( $product_ids as $product_id ) {
            $var_data = $this->get_preresolved_product_data( $product_id );
            if ( ! empty( $var_data ) ) {
                $preresolved[ $product_id ] = $var_data;
            }
        }

        if ( ! empty( $preresolved ) ) {
            wp_add_inline_script(
                CBS_Variation_Swatches_Assets::SCRIPT_HANDLE,
                CBS_Variation_Swatches_Assets::JS_OBJECT_NAME . '.preresolved = ' . wp_json_encode( $preresolved ) . ';',
                'after'
            );
        }
    }

    // =========================================================================
    // SHORTCODE PRODUCTS — VARIATION PRE-RESOLUTION
    //
    // Hooks into woocommerce_shortcode_products_query which fires inside WC's
    // native [products] shortcode before the query runs.
    //
    // CBS Random Products Shortcode v4.3.1+ compatibility: that shortcode fires
    // apply_filters('woocommerce_shortcode_products_query', ...) manually before
    // its native render loop, which triggers this callback. In v4.2.x the shortcode
    // delegated to [products ids='...'] which fired this hook naturally; v4.3.0
    // removed that delegation. v4.3.1 restores the explicit trigger.
    //
    // cbsvs is footer-enqueued (true), so wp_add_inline_script() is safe here —
    // the script tag has not yet been printed when shortcodes run during template
    // rendering. Uses Object.assign() to merge with any existing preresolved data.
    //
    // Child variation IDs are fetched in a single query and merged with parent IDs
    // before calling _prime_post_caches(). This warms post, meta, and term caches
    // for both parents and their variations in one shot, preventing the N+1 meta
    // reads that NYP (Name Your Price) and YITH Pre-Order trigger when iterating
    // variation IDs during product instantiation.
    // =========================================================================

    public function prewarm_shortcode_products( $query_args, $attributes, $type ) {
        if ( empty( $query_args['post__in'] ) ) return $query_args;

        $product_ids = array_map( 'absint', $query_args['post__in'] );

        // Use variation IDs from filter when provided (e.g. CBS Random Product Shortcode v4.4.6+)
        // so we skip the duplicate query. Otherwise fetch ourselves — keeps plugin independent.
        if ( isset( $query_args['cbs_variation_ids'] ) && is_array( $query_args['cbs_variation_ids'] ) ) {
            $child_ids = array_map( 'absint', $query_args['cbs_variation_ids'] );
        } else {
            global $wpdb;
            $placeholders = implode( ',', array_fill( 0, count( $product_ids ), '%d' ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk variation IDs; dynamic IN via prepare() with spread.
            $child_ids    = $wpdb->get_col( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_parent IN ($placeholders) AND post_type = 'product_variation'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                ...$product_ids
            ) );
            $child_ids = array_map( 'absint', (array) $child_ids );
        }

        // Prime post, meta, and term caches for parents + children in one shot.
        // _prime_post_caches() is the correct WP-native bulk loader.
        $all_ids = array_unique( array_merge( $product_ids, $child_ids ) );
        if ( function_exists( '_prime_post_caches' ) ) {
            _prime_post_caches( $all_ids, true, true ); // params: IDs, update_terms, update_meta
        }

        $preresolved = [];
        foreach ( $product_ids as $product_id ) {
            $var_data = $this->get_preresolved_product_data( $product_id );
            if ( ! empty( $var_data ) ) {
                $preresolved[ $product_id ] = $var_data;
            }
        }

        if ( ! empty( $preresolved ) ) {
            wp_add_inline_script(
                CBS_Variation_Swatches_Assets::SCRIPT_HANDLE,
                CBS_Variation_Swatches_Assets::JS_OBJECT_NAME . '.preresolved=Object.assign(' . CBS_Variation_Swatches_Assets::JS_OBJECT_NAME . '.preresolved||{},' . wp_json_encode( $preresolved ) . ');',
                'after'
            );
        }

        return $query_args;
    }

    // =========================================================================
    // RELATED PRODUCTS — TERM CACHE WARMUP + VARIATION PRE-RESOLUTION
    //
    // Fires on woocommerce_related_products (priority 21) — mid-template, after
    // wp_head has already run. Priority 21 ensures ORP (priority 20) has already
    // populated the IDs before our callback runs.
    //
    // wp_add_inline_script() cannot be used here — footer-enqueued scripts are
    // printed before wp_footer actions run. Data is stored on $related_preresolved
    // and output from wp_footer priority 22 via inject_related_preresolved().
    //
    // This is the earliest possible hook point where resolved IDs are available.
    // Confirmed against WooCommerce source — no earlier hook exists.
    // =========================================================================

    public function prewarm_related_term_cache( $related_ids ) {
        if ( empty( $related_ids ) || ! $this->opts['enable_related'] ) return $related_ids;

        // Warm term object cache for all related IDs in one query
        $attr_taxes = wc_get_attribute_taxonomies();
        if ( ! empty( $attr_taxes ) ) {
            $taxonomies = array_map( function( $tax ) {
                return wc_attribute_taxonomy_name( $tax->attribute_name );
            }, $attr_taxes );
            wp_get_object_terms( array_map( 'absint', $related_ids ), $taxonomies );
        }

        // Pre-resolve all variations for related variable products
        foreach ( $related_ids as $product_id ) {
            $var_data = $this->get_preresolved_product_data( $product_id );
            if ( ! empty( $var_data ) ) {
                $this->related_preresolved[ $product_id ] = $var_data;
            }
        }

        return $related_ids;
    }

    // =========================================================================
    // RELATED PRODUCTS — INJECT PRERESOLVED DATA INTO FOOTER
    //
    // Outputs an inline <script> at wp_footer priority 22 — after wp_localize_script
    // outputs the cbsVS object at priority 20, and before document.ready fires.
    // Priority 1 (previous value) caused a ReferenceError because cbsVS did not
    // yet exist when Object.assign ran.
    //
    // wp_print_inline_script_tag() (WP 5.7+) is used instead of raw echo —
    // handles the <script> tag correctly and is CSP-friendly.
    // =========================================================================

    public function inject_related_preresolved() {
        if ( empty( $this->related_preresolved ) ) return;
        wp_print_inline_script_tag(
            CBS_Variation_Swatches_Assets::JS_OBJECT_NAME . '.preresolved=Object.assign(' . CBS_Variation_Swatches_Assets::JS_OBJECT_NAME . '.preresolved||{},' . wp_json_encode( $this->related_preresolved ) . ');'
        );
    }

    // =========================================================================
    // ASSETS
    // =========================================================================

	public function register_assets(): void {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return;
		}

		wp_register_style(
			CBS_Variation_Swatches_Assets::STYLE_HANDLE,
			CBS_VARIATION_SWATCHES_PLUGIN_URL . 'assets/variation-swatches.css',
			[ 'woocommerce-general' ],
			CBS_VARIATION_SWATCHES_VERSION
		);
	}

    public function enqueue_assets() {
        if ( ! function_exists( 'is_woocommerce' ) ) {
            return;
        }
        if ( ! is_woocommerce() && ! is_front_page() ) {
			return;
		}

		wp_enqueue_style( CBS_Variation_Swatches_Assets::STYLE_HANDLE );

        wp_add_inline_style(
            CBS_Variation_Swatches_Assets::STYLE_HANDLE,
            sprintf(
                ':root { %1$s: %2$s; %3$s: %4$s; %5$s: %6$s; %7$s: %8$s; %9$s: %10$dpx; }',
                CBS_Variation_Swatches_Assets::CSS_VAR_INACTIVE,
                esc_attr( (string) $this->opts['color_inactive'] ),
                CBS_Variation_Swatches_Assets::CSS_VAR_ACTIVE,
                esc_attr( (string) $this->opts['color_active'] ),
                CBS_Variation_Swatches_Assets::CSS_VAR_TEXT,
                esc_attr( (string) $this->opts['color_text'] ),
                CBS_Variation_Swatches_Assets::CSS_VAR_DISABLED,
                esc_attr( (string) $this->opts['color_disabled'] ),
                CBS_Variation_Swatches_Assets::CSS_VAR_FONT_SIZE,
                $this->get_font_size()
            )
        );

        wp_enqueue_script(
            CBS_Variation_Swatches_Assets::SCRIPT_HANDLE,
            CBS_VARIATION_SWATCHES_PLUGIN_URL . 'assets/variation-swatches.js',
            [ 'jquery' ],
            CBS_VARIATION_SWATCHES_VERSION,
            true
        );

        wp_localize_script(
            CBS_Variation_Swatches_Assets::SCRIPT_HANDLE,
            CBS_Variation_Swatches_Assets::JS_OBJECT_NAME,
            [
            'endpoint'    => add_query_arg( 'wc-ajax', 'get_variation', home_url( '/' ) ),
            'placement'   => $this->opts['placement'],
            'preresolved' => [],
            'i18n'        => [
                'add_to_cart'    => __( 'Add to Cart', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WC strings for consistency.
                'select_options' => __( 'Select options', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WC strings for consistency.
            ],
            ]
        );
    }

    // =========================================================================
    // RENDER BUTTONS (archive/shop pages + related products)
    //
    // Uses WC product API ($product->get_attributes(), get_default_attributes(),
    // WC_Product_Attribute methods) rather than direct get_post_meta() calls.
    // This goes through WC's data store layer, benefiting from any caching WC
    // applies to product objects and is more forward-compatible.
    // =========================================================================

    public function render_buttons() {
        if ( ! $this->is_enabled() ) return;
        global $product;
        if ( ! $product || ! $product->is_type( 'variable' ) ) return;

        $product_id = $product->get_id();
        $attributes = $product->get_attributes();
        if ( empty( $attributes ) ) return;

        $defaults      = $product->get_default_attributes();
        $has_variation = false;
        foreach ( $attributes as $attr ) {
            if ( $attr->get_variation() ) { $has_variation = true; break; }
        }
        if ( ! $has_variation ) return;

        echo '<div class="cbs-vs-wrap" data-product_id="' . esc_attr( $product_id ) . '">';
        echo '<div class="cbs-vs-price"></div>';

        foreach ( $attributes as $attr ) {
            if ( ! $attr->get_variation() ) continue;

            $attr_key    = sanitize_title( $attr->get_name() );
            $input_name  = 'attribute_' . $attr_key;
            $default_val = $defaults[ $attr_key ] ?? '';

            echo '<div class="cbs-vs-row" data-attr_name="' . esc_attr( $input_name ) . '">';

            if ( $attr->is_taxonomy() ) {
                $terms = $attr->get_terms();
                if ( empty( $terms ) ) { echo '</div>'; continue; }
                if ( ! $default_val ) $default_val = $terms[0]->slug;
                usort( $terms, function( $a, $b ) use ( $default_val ) {
                    if ( $a->slug === $default_val ) return -1;
                    if ( $b->slug === $default_val ) return  1;
                    return 0;
                } );
                foreach ( $terms as $term ) {
                    $active = ( $default_val === $term->slug ) ? ' cbs-vs-btn--active' : '';
                    printf(
                        '<button type="button" class="cbs-vs-btn button%s" data-value="%s">%s</button>',
                        esc_attr( $active ), esc_attr( $term->slug ), esc_html( $term->name )
                    );
                }
            } else {
                // Custom (non-taxonomy) attribute — get_options() returns array directly,
                // no pipe-splitting needed (unlike raw _product_attributes meta).
                $options = $attr->get_options();
                if ( ! $default_val && ! empty( $options ) ) $default_val = sanitize_title( reset( $options ) );
                foreach ( $options as $option ) {
                    $slug   = sanitize_title( $option );
                    $active = ( $default_val === $slug ) ? ' cbs-vs-btn--active' : '';
                    printf(
                        '<button type="button" class="cbs-vs-btn button%s" data-value="%s">%s</button>',
                        esc_attr( $active ), esc_attr( $slug ), esc_html( $option )
                    );
                }
            }

            printf(
                '<input type="hidden" class="cbs-vs-input" name="%s" value="%s">',
                esc_attr( $input_name ), esc_attr( $default_val )
            );
            echo '</div>';
        }

        echo '</div>';

        printf(
            '<a href="%s" class="button cbs-vs-atc-btn" data-product_id="%d" data-quantity="1">%s</a>',
            esc_url( get_permalink( $product_id ) ),
            absint( $product_id ),
            esc_html__( 'Select options', 'woocommerce' ) // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WC string for consistency.
        );
    }

    // =========================================================================
    // FILTERS
    // =========================================================================

    public function replace_atc_button( $html, $product, $args ) {
        if ( ! $product->is_type( 'variable' ) || ! $this->is_enabled() ) return $html;
        return '';
    }

    /**
     * Suppress WC price range for variable products in our swatch loops.
     *
     * On archive pages: suppress whenever is_enabled() is true.
     * On product pages: suppress only inside WC loops (related products section).
     *   wc_get_loop_prop('loop') is an integer counter set by WC when inside a
     *   product loop, and false outside one — so the main product price is safe.
     */
    public function suppress_price_range( $price_html, $product ) {
        if ( is_product() ) {
            if ( ! $this->opts['enable_related'] ) return $price_html;
            if ( ! wc_get_loop_prop( 'loop' ) )    return $price_html;
            return '';
        }
        if ( ! $this->is_enabled() ) return $price_html;
        return '';
    }
}