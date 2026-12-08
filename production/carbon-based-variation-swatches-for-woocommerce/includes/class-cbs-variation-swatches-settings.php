<?php
/**
 * Settings option storage and sanitisation.
 *
 * @package Carbon_Based_Variation_Swatches
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

final class CBS_Variation_Swatches_Settings {

	public const OPTION_KEY   = 'cbs_variation_swatches_settings';
	public const LEGACY_KEY   = 'cbsvs_options';
	public const OPTION_GROUP = 'cbs_variation_swatches_settings_group';

	/**
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'placement'             => 'after_price',
			'enable_shop'           => 1,
			'enable_category'       => 1,
			'enable_home'           => 1,
			'enable_related'        => 0,
			'color_inactive'        => '#adadad',
			'color_active'          => '#555555',
			'color_text'            => '#ffffff',
			'color_disabled'        => '#bf0202',
			'font_size'             => 16,
			'uninstall_remove_data' => 0,
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION_KEY, null );
		if ( null === $stored ) {
			$legacy = get_option( self::LEGACY_KEY, [] );
			if ( is_array( $legacy ) && $legacy !== [] ) {
				return self::apply_defaults( self::strip_disallowed_legacy_keys( $legacy ) );
			}
			$stored = [];
		}

		if ( ! is_array( $stored ) ) {
			$stored = [];
		}

		return self::apply_defaults( self::strip_disallowed_legacy_keys( $stored ) );
	}

	/**
	 * @param array<string, mixed> $partial
	 * @return array<string, mixed>
	 */
	private static function apply_defaults( array $partial ): array {
		return wp_parse_args( $partial, self::defaults() );
	}

	/**
	 * Drop retired keys (custom CSS, one-off migration fields).
	 *
	 * @param array<string, mixed> $partial
	 * @return array<string, mixed>
	 */
	private static function strip_disallowed_legacy_keys( array $partial ): array {
		unset(
			$partial['custom_css'],
			$partial['swatch_button_height'],
			$partial['swatch_border_radius'],
			$partial['archive_center_swatch_rows']
		);

		return $partial;
	}

	public static function migrate_legacy_on_activation(): void {
		$current = get_option( self::OPTION_KEY, null );
		if ( is_array( $current ) && $current !== [] ) {
			return;
		}
		$legacy = get_option( self::LEGACY_KEY, null );
		if ( ! is_array( $legacy ) || $legacy === [] ) {
			return;
		}
		update_option( self::OPTION_KEY, self::apply_defaults( self::strip_disallowed_legacy_keys( $legacy ) ) );
	}

	/**
	 * @param mixed $input Raw settings from options form.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::defaults();
		}

		$valid_placements = [ 'before_title', 'after_title', 'after_price', 'after_atc' ];
		$out              = [];
		$out['placement'] = in_array( $input['placement'] ?? '', $valid_placements, true )
			? $input['placement']
			: 'after_price';
		$out['enable_shop']     = empty( $input['enable_shop'] ) ? 0 : 1;
		$out['enable_category'] = empty( $input['enable_category'] ) ? 0 : 1;
		$out['enable_home']     = empty( $input['enable_home'] ) ? 0 : 1;
		$out['enable_related']  = empty( $input['enable_related'] ) ? 0 : 1;
		$out['color_inactive']  = sanitize_hex_color( (string) ( $input['color_inactive'] ?? '' ) ) ?: '#adadad';
		$out['color_active']    = sanitize_hex_color( (string) ( $input['color_active'] ?? '' ) ) ?: '#555555';
		$out['color_text']      = sanitize_hex_color( (string) ( $input['color_text'] ?? '' ) ) ?: '#ffffff';
		$out['color_disabled']  = sanitize_hex_color( (string) ( $input['color_disabled'] ?? '' ) ) ?: '#bf0202';
		$out['font_size']       = self::clamp_font_size( absint( $input['font_size'] ?? 16 ) );
		$out['uninstall_remove_data'] = empty( $input['uninstall_remove_data'] ) ? 0 : 1;

		return $out;
	}

	public static function clamp_font_size( int $size ): int {
		if ( $size < 10 ) {
			return 10;
		}
		if ( $size > 24 ) {
			return 24;
		}
		return $size;
	}
}