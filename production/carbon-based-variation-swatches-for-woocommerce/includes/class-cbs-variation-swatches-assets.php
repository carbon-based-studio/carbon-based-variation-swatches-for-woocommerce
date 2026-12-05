<?php
/**
 * Registered asset handles and storefront object name.
 *
 * @package Carbon_Based_Variation_Swatches
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class CBS_Variation_Swatches_Assets {

	public const STYLE_HANDLE        = 'cbs-variation-swatches';
	public const SCRIPT_HANDLE       = 'cbs-variation-swatches';

	/**
	 * Name of the object passed to wp_localize_script() (window.cbsVariationSwatches).
	 */
	public const JS_OBJECT_NAME      = 'cbsVariationSwatches';

	public const CSS_VAR_INACTIVE    = '--cbs-vs-inactive';
	public const CSS_VAR_ACTIVE      = '--cbs-vs-active';
	public const CSS_VAR_TEXT        = '--cbs-vs-text';
	public const CSS_VAR_DISABLED    = '--cbs-vs-disabled';
	public const CSS_VAR_FONT_SIZE   = '--cbs-vs-font-size';
}