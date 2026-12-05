/**
 * CBS Variation Swatches â€” v2.0.6
 *
 * Changelog:
 * v2.0.6 - Version bumped to match PHP (cbs_variation_ids). No JS changes.
 * v2.0.5 - Version bumped to match PHP logic changes. No JS changes.
 * v2.0.3 - Hardening: populateCache() now guards against undefined cbsVariationSwatches global
 *          with typeof check before accessing cbsVariationSwatches.preresolved, preventing a
 *          fatal TypeError if localization were to fail or be delayed.
 *        - Hardening: populateCache() no longer overwrites an existing varCache
 *          entry. Guards with typeof varCache[key] === 'undefined' before writing,
 *          preventing a richer AJAX-resolved entry from being downgraded to the
 *          leaner PHP-preresolved shape on re-invocation.
 *        - Hardening: resolveVariation() calls populateCache() JIT (just-in-time)
 *          before the cache lookup. Defensive measure for edge cases where
 *          optimization plugins defer or relocate inline scripts, potentially
 *          causing footer-injected preresolved data (related products) to arrive
 *          after document.ready. No active bug in standard WP loading order â€”
 *          added as a low-cost safety net.
 * v2.0.2 - Version bumped to match PHP logic changes. No JS changes.
 * v2.0.0 - Production release. Version bump only â€” no functional changes.
 * v1.7.0 - Renamed from cbs-archive-variations.js.
 *          JS object renamed cbsAV â†’ cbsVariationSwatches throughout.
 * v1.6.0 - Added single product page variation swatches module.
 *          Replaces WPC Variation Swatches for WooCommerce entirely.
 *
 *          initSingleProduct(): builds .cbs-vs-single-row button rows from native WC
 *          <select> elements. Hides selects. Adds cbs-vs-single-initialized to the
 *          variations table for CSS scoping. Guards against double-init.
 *
 *          woocommerce_update_variation_values handler: WC fires this on the
 *          .variations_form after updating which option elements have class
 *          'enabled'. We read those classes and sync cbs-vs-btn--disabled state
 *          on our buttons. WC handles all price/image/ATC updates natively â€”
 *          no additional JS needed for those.
 *
 *          reset_data handler: WC fires this on the .variations_form when the
 *          form is reset (e.g. "Clear" link). Re-syncs active state on buttons
 *          to match the newly reset select values.
 *
 *          Single product click handler: on button click, updates hidden select
 *          value and fires 'change' â€” WC's wc-add-to-cart-variation.js takes
 *          over from there.
 *
 * v1.5.0 - Zero page-load AJAX: PHP pre-resolves default variations server-side
 *          and injects results as cbsVariationSwatches.preresolved. JS pre-populates varCache
 *          from this data at init so all page-load cards apply instantly with
 *          no AJAX. AJAX only fires when a customer actively switches variation.
 * v1.4.1 - IntersectionObserver lazy-resolves variations as cards enter viewport.
 * v1.4.0 - Client-side varCache keyed by productId:attr_string.
 * v1.3.x - ATC button manipulation follows direct <li> sibling DOM position.
 * v1.0.0 - Initial release.
 */
( function ( $ ) {
    'use strict';

    // =========================================================================
    // ARCHIVE â€” Client-side variation cache
    // =========================================================================

    var varCache = {};

    function cacheKey( $wrap ) {
        var id    = $wrap.data( 'product_id' );
        var parts = [];
        $wrap.find( '.cbs-vs-input' ).each( function () {
            parts.push( $( this ).attr( 'name' ) + '=' + $( this ).val() );
        } );
        return id + ':' + parts.join( '&' );
    }

    function getCard( el )      { return $( el ).closest( '.product' ); }
    function getAtcBtn( $wrap ) { return getCard( $wrap ).find( '.cbs-vs-atc-btn' ); }
    function getProductId( $w ) { return $w.data( 'product_id' ); }

    function getProductUrl( $wrap ) {
        return $wrap.closest( '.product' )
                    .find( 'a.woocommerce-loop-product__link' )
                    .attr( 'href' ) || '#';
    }

    function getSelectedAttrs( $wrap ) {
        var data      = { product_id: getProductId( $wrap ) };
        var allFilled = true;
        $wrap.find( '.cbs-vs-input' ).each( function () {
            var val = $( this ).val();
            if ( val ) {
                data[ $( this ).attr( 'name' ) ] = val;
            } else {
                allFilled = false;
            }
        } );
        return allFilled ? data : null;
    }

    // =========================================================================
    // ARCHIVE â€” Cache pre-population from PHP pre-resolved data
    // =========================================================================

    function populateCache() {
        // Safety check: guard against undefined cbsVariationSwatches global (e.g. failed localization)
        if ( typeof cbsVariationSwatches === 'undefined' || ! cbsVariationSwatches.preresolved ) return;

        var preresolved = cbsVariationSwatches.preresolved;

        $( '.cbs-vs-wrap' ).each( function () {
            var pid      = getProductId( $( this ) );
            var variants = preresolved[ pid ];
            if ( ! variants || ! variants.length ) return;

            $.each( variants, function( i, data ) {
                var key = pid + ':' + data.attr_string;
                // Do not overwrite an existing entry â€” an AJAX-resolved entry may
                // carry a richer payload than the PHP-preresolved shape.
                if ( typeof varCache[ key ] === 'undefined' ) {
                    varCache[ key ] = {
                        variation_id: data.variation_id,
                        price_html:   data.price_html,
                    };
                }
            } );
        } );
    }

    // =========================================================================
    // ARCHIVE â€” Button state helpers
    // =========================================================================

    function resetAtcBtn( $wrap ) {
        getAtcBtn( $wrap )
            .attr( 'href', getProductUrl( $wrap ) )
            .attr( 'data-product_id', getProductId( $wrap ) )
            .removeAttr( 'data-variation_id' )
            .removeClass( 'ajax_add_to_cart add_to_cart_button product_type_simple loading' )
            .text( cbsVariationSwatches.i18n.select_options )
            .show();
        $wrap.removeData( 'resolved' );
    }

    function applyVariationData( $wrap, res ) {
        var $btn   = getAtcBtn( $wrap );
        var $price = $wrap.find( '.cbs-vs-price' );
        var $card  = getCard( $wrap );

        $price.css( 'opacity', '' );

        if ( res.price_html ) {
            $price.html( res.price_html );
        }

        $btn
            .attr( 'href', '?add-to-cart=' + res.variation_id )
            .attr( 'data-product_id', res.variation_id )
            .attr( 'data-variation_id', res.variation_id )
            .addClass( 'ajax_add_to_cart add_to_cart_button product_type_simple' )
            .removeClass( 'loading added' )
            .text( cbsVariationSwatches.i18n.add_to_cart )
            .show();

        $card.find( '.added_to_cart' ).remove();
        $wrap.data( 'resolved', true );

        $wrap.find( '.cbs-vs-row' ).each( function () {
            var val = $( this ).find( '.cbs-vs-input' ).val();
            $( this ).find( '.cbs-vs-btn' )
                .removeClass( 'cbs-vs-btn--active' )
                .filter( '[data-value="' + val + '"]' )
                .addClass( 'cbs-vs-btn--active' );
        } );
    }

    // =========================================================================
    // ARCHIVE â€” Variation resolution
    // =========================================================================

    function resolveVariation( $wrap ) {
        var attrs = getSelectedAttrs( $wrap );
        if ( ! attrs ) return;

        var key    = cacheKey( $wrap );
        var $btn   = getAtcBtn( $wrap );
        var $price = $wrap.find( '.cbs-vs-price' );

        // JIT cache population: defensive check for edge cases where inline scripts
        // injecting preresolved data (e.g. related products at wp_footer p22) may
        // have been deferred or relocated by optimization plugins. Idempotent â€”
        // the no-overwrite guard in populateCache() makes repeat calls safe.
        populateCache();

        if ( varCache[ key ] ) {
            applyVariationData( $wrap, varCache[ key ] );
            return;
        }

        $btn.addClass( 'loading' ).text( cbsVariationSwatches.i18n.select_options );
        $price.css( 'opacity', '0.4' );

        $.ajax( {
            url:     cbsVariationSwatches.endpoint,
            type:    'POST',
            data:    attrs,
            success: function ( res ) {
                if ( ! res || res.error || ! res.variation_id ) {
                    $price.css( 'opacity', '' );
                    resetAtcBtn( $wrap );
                    return;
                }
                varCache[ key ] = res;
                applyVariationData( $wrap, res );
            },
            error: function () {
                $price.css( 'opacity', '' );
                resetAtcBtn( $wrap );
            }
        } );
    }

    // =========================================================================
    // ARCHIVE â€” Swatch button click
    // =========================================================================

    $( document ).on( 'click', '.cbs-vs-row .cbs-vs-btn', function () {
        var $btn  = $( this );
        var $row  = $btn.closest( '.cbs-vs-row' );
        var $wrap = $btn.closest( '.cbs-vs-wrap' );

        $row.find( '.cbs-vs-btn' ).removeClass( 'cbs-vs-btn--active' );
        $btn.addClass( 'cbs-vs-btn--active' );
        $row.find( '.cbs-vs-input' ).val( $btn.data( 'value' ) );

        resolveVariation( $wrap );
    } );

    // =========================================================================
    // ARCHIVE â€” Viewport observer
    // =========================================================================

    function initObserver() {
        var $targets = $( '.cbs-vs-wrap' ).filter( function () {
            return getSelectedAttrs( $( this ) ) !== null && ! $( this ).data( 'resolved' );
        } );
        if ( ! $targets.length ) return;
        if ( ! ( 'IntersectionObserver' in window ) ) {
            $targets.each( function () { resolveVariation( $( this ) ); } );
            return;
        }
        var observer = new IntersectionObserver( function ( entries ) {
            entries.forEach( function ( entry ) {
                if ( ! entry.isIntersecting ) return;
                var $wrap = $( entry.target );
                if ( ! $wrap.data( 'resolved' ) ) resolveVariation( $wrap );
                observer.unobserve( entry.target );
            } );
        }, { rootMargin: '200px 0px' } );
        $targets.each( function () { observer.observe( this ); } );
    }


    // =========================================================================
    // SINGLE PRODUCT PAGE â€” Variation swatches
    //
    // Replaces WPC Variation Swatches on single product pages.
    // Reads the native WC <select> elements inside .variations_form and builds
    // .cbs-vs-single-row button rows alongside them. The selects are hidden but kept
    // in the DOM â€” WC's wc-add-to-cart-variation.js reads and updates them
    // and fires the events we listen to below.
    //
    // WC handles automatically (no extra JS needed from us):
    //   - Price HTML update on found_variation
    //   - Product image swap on found_variation
    //   - Add to Cart button enable/disable on found_variation / reset_data
    //   - Updating option.enabled classes on woocommerce_update_variation_values
    // =========================================================================

    function initSingleProduct() {
        var $form = $( '.variations_form' );

        // Guard against double-init (wc_variation_form can fire more than once)
        if ( ! $form.length || $form.data( 'cbs-vs-single-init' ) ) return;
        $form.data( 'cbs-vs-single-init', true );

        $form.find( 'select[name^="attribute_"]' ).each( function () {
            var $select  = $( this );
            var attrName = $select.attr( 'name' );
            var current  = $select.val();

            var $row = $( '<div>', { 'class': 'cbs-vs-single-row' } );
            $row.attr( 'data-attr_name', attrName );

            $select.find( 'option' ).each( function () {
                var val   = $( this ).val();
                var label = $( this ).text();
                if ( ! val ) return; // skip "Choose an option"

                var cls = 'cbs-vs-btn button';
                if ( val === current ) cls += ' cbs-vs-btn--active';

                var $btn = $( '<button>', { type: 'button', 'class': cls } );
                $btn.attr( 'data-value', val ).text( label );
                $row.append( $btn );
            } );

            // Insert button row before the select, then hide the select.
            // WC still reads and updates the select â€” we just don't show it.
            $select.before( $row ).hide();
        } );

        // Add class for CSS scoping of table layout overrides
        $form.find( 'table.variations' ).addClass( 'cbs-vs-single-initialized' );
    }

    // -------------------------------------------------------------------------
    // Single product button click
    // Set the hidden select value and fire 'change' â€” WC does everything else.
    // Disabled buttons (unavailable combinations) silently do nothing.
    // -------------------------------------------------------------------------
    $( document ).on( 'click', '.cbs-vs-single-row .cbs-vs-btn', function () {
        var $btn     = $( this );
        var $row     = $btn.closest( '.cbs-vs-single-row' );
        var attrName = $row.attr( 'data-attr_name' );
        var val      = $btn.attr( 'data-value' );

        if ( $btn.hasClass( 'cbs-vs-btn--disabled' ) ) return;

        $row.find( '.cbs-vs-btn' ).removeClass( 'cbs-vs-btn--active' );
        $btn.addClass( 'cbs-vs-btn--active' );

        $row.closest( 'td.value' ).find( 'select' ).filter( function () {
            return this.name === attrName;
        } ).val( val ).trigger( 'change' );
    } );

    // -------------------------------------------------------------------------
    // Sync disabled state from WC's native option classes
    //
    // WC fires 'woocommerce_update_variation_values' on the .variations_form
    // after a selection changes. It updates each <select> so that only valid
    // options for the current combination have class 'enabled'. We read those
    // and mirror the state onto our buttons.
    // -------------------------------------------------------------------------
    $( document ).on( 'woocommerce_update_variation_values', function ( e ) {
        $( e.target ).find( 'select[name^="attribute_"]' ).each( function () {
            var $select  = $( this );
            var attrName = $select.attr( 'name' );
            var $row = $select.closest( 'td.value' ).find( '.cbs-vs-single-row' ).filter( function () {
                return $( this ).attr( 'data-attr_name' ) === attrName;
            } );
            if ( ! $row.length ) return;

            // Mark all buttons as disabled first
            $row.find( '.cbs-vs-btn' ).addClass( 'cbs-vs-btn--disabled' );

            // Re-enable only the available ones
            $select.find( 'option.enabled' ).each( function () {
                var val = $( this ).val();
                if ( val ) {
                    $row.find( '.cbs-vs-btn' ).filter( function () {
                        return $( this ).attr( 'data-value' ) === val;
                    } ).removeClass( 'cbs-vs-btn--disabled' );
                }
            } );
        } );
    } );

    // -------------------------------------------------------------------------
    // Re-sync active state when WC resets the form
    //
    // WC fires 'reset_data' on the .variations_form when the user clicks
    // "Clear selections". WC resets the select values â€” we re-read them and
    // update button active states to match.
    // -------------------------------------------------------------------------
    $( document ).on( 'reset_data', function ( e ) {
        $( e.target ).find( 'select[name^="attribute_"]' ).each( function () {
            var $select  = $( this );
            var attrName = $select.attr( 'name' );
            var val      = $select.val();
            var $row = $select.closest( 'td.value' ).find( '.cbs-vs-single-row' ).filter( function () {
                return $( this ).attr( 'data-attr_name' ) === attrName;
            } );
            if ( ! $row.length ) return;

            $row.find( '.cbs-vs-btn' ).removeClass( 'cbs-vs-btn--active' );
            if ( val ) {
                $row.find( '.cbs-vs-btn' ).filter( function () {
                    return $( this ).attr( 'data-value' ) === val;
                } ).addClass( 'cbs-vs-btn--active' );
            }
        } );
    } );


    // =========================================================================
    // INIT
    // =========================================================================

    $( document ).ready( function () {
        // Archive: pre-populate cache and resolve default variations
        populateCache();
        initObserver();

        // Single product: init if .variations_form is already in the DOM
        // (handles case where wc_variation_form has already fired)
        if ( $( '.variations_form' ).length ) {
            initSingleProduct();
        }

        // Re-run after AJAX page updates (filters, infinite scroll)
        $( document.body ).on( 'wc_fragments_refreshed woocommerce_page_updated', function () {
            populateCache();
            initObserver();
        } );
    } );

    // Single product: WC fires wc_variation_form on the form element when
    // its variation JS initialises. Event bubbles up to document.
    // The initSingleProduct guard prevents double-init if DOMReady already ran it.
    $( document ).on( 'wc_variation_form', function () {
        initSingleProduct();
    } );

} )( jQuery );