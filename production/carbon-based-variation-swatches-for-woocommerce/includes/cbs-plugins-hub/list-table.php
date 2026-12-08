<?php
/**
 * Shared list-table pagination: per-page options, user-meta persist, sibling chrome.
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Standard CBS list pagination (20 / 50 / 100, default 20).
 */
final class CBSHUB_Plugins_Hub_List_Table {

	public const PER_PAGE_DEFAULT = 20;

	/** Nonce for saving the current user's per-page preference. */
	public const PER_PAGE_NONCE_ACTION = 'cbshub_list_per_page';

	public const PER_PAGE_NONCE_NAME = 'cbshub_list_per_page_nonce';

	/** GET form class: WordPress pager then Per page on the far right. */
	public const PAGINATION_FORM_CLASS = 'cbs-admin-list-pagination-form';

	/** @var list<int> */
	public const PER_PAGE_OPTIONS = [ 20, 50, 100 ];

	/**
	 * @return list<int>
	 */
	public static function per_page_options(): array {
		return self::PER_PAGE_OPTIONS;
	}

	public static function sanitize_per_page( int $per_page ): int {
		if ( ! in_array( $per_page, self::PER_PAGE_OPTIONS, true ) ) {
			return self::PER_PAGE_DEFAULT;
		}

		return $per_page;
	}

	public static function get_user_per_page( string $meta_key ): int {
		$meta_key = sanitize_key( $meta_key );
		if ( $meta_key === '' ) {
			return self::PER_PAGE_DEFAULT;
		}

		$uid = get_current_user_id();
		$n   = $uid > 0 ? (int) get_user_meta( $uid, $meta_key, true ) : 0;

		return self::sanitize_per_page( $n );
	}

	public static function set_user_per_page( string $meta_key, int $per_page ): void {
		$meta_key = sanitize_key( $meta_key );
		$uid      = get_current_user_id();
		if ( $meta_key === '' || $uid < 1 ) {
			return;
		}

		update_user_meta( $uid, $meta_key, self::sanitize_per_page( $per_page ) );
	}

	/**
	 * Save from GET when present; always return the stored (or default) value.
	 *
	 * @return array{per_page: int, changed: bool}
	 */
	public static function consume_request( string $query_arg, string $meta_key ): array {
		$query_arg = sanitize_key( $query_arg );
		$stored    = [
			'per_page' => self::get_user_per_page( $meta_key ),
			'changed'  => false,
		];

		if ( '' === $query_arg || ! isset( $_GET[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presence only. The value is read after the nonce check below.
			return $stored;
		}

		if ( ! current_user_can( 'read' ) ) {
			return $stored;
		}

		$nonce = isset( $_GET[ self::PER_PAGE_NONCE_NAME ] )
			? sanitize_text_field( wp_unslash( (string) $_GET[ self::PER_PAGE_NONCE_NAME ] ) )
			: '';
		if ( ! wp_verify_nonce( $nonce, self::PER_PAGE_NONCE_ACTION ) ) {
			return $stored;
		}

		$per_page = absint( wp_unslash( (string) $_GET[ $query_arg ] ) );
		self::set_user_per_page( $meta_key, $per_page );

		return [
			'per_page' => self::get_user_per_page( $meta_key ),
			'changed'  => true,
		];
	}

	/**
	 * Row count from a WP_List_Table after set_pagination_args().
	 * Official key is total_items: https://developer.wordpress.org/reference/classes/wp_list_table/get_pagination_arg/
	 *
	 * @param object|null $table WP_List_Table (or subclass).
	 */
	public static function total_items_from_table( $table ): int {
		if ( ! is_object( $table ) || ! method_exists( $table, 'get_pagination_arg' ) ) {
			return 0;
		}

		return absint( $table->get_pagination_arg( 'total_items' ) );
	}

	/**
	 * Per page is needed when the current list has more rows than the default page size.
	 * Do not key this on total_pages: 48 items at 50 per page is one page, but the control must stay.
	 */
	public static function per_page_is_needed( int $total_items ): bool {
		return $total_items > self::PER_PAGE_DEFAULT;
	}

	public static function per_page_control_html( string $query_arg, int $current, string $control_id, string $label = '' ): string {
		$query_arg  = sanitize_key( $query_arg );
		$control_id = sanitize_html_class( $control_id );
		if ( $query_arg === '' || $control_id === '' ) {
			return '';
		}

		$current = self::sanitize_per_page( $current );
		if ( $label === '' ) {
			$label = __( 'Per page', 'carbon-based-variation-swatches-for-woocommerce' );
		}

		$html  = '<span class="cbs-admin-list-per-page">';
		$html .= '<label for="' . esc_attr( $control_id ) . '">' . esc_html( $label ) . '</label> ';
		$html .= '<select class="cbs-admin-list-per-page__select" name="' . esc_attr( $query_arg ) . '" id="' . esc_attr( $control_id ) . '">';
		foreach ( self::PER_PAGE_OPTIONS as $opt ) {
			$html .= '<option value="' . esc_attr( (string) $opt ) . '"' . selected( $current, $opt, false ) . '>' . esc_html( (string) $opt ) . '</option>';
		}
		$html .= '</select>';
		$html .= wp_nonce_field( self::PER_PAGE_NONCE_ACTION, self::PER_PAGE_NONCE_NAME, false, false );
		$html .= '</span>';

		return $html;
	}

	/**
	 * Append Per page after the WordPress pager markup (sibling, far right). Do not inject inside it.
	 */
	public static function inject_per_page_control( string $pagination_html, string $control_html ): string {
		if ( $control_html === '' ) {
			return $pagination_html;
		}
		if ( $pagination_html === '' ) {
			return $control_html;
		}

		return $pagination_html . $control_html;
	}

	public static function decorate_pagination_html(
		string $pagination_html,
		string $query_arg,
		int $current,
		string $control_id,
		string $label = '',
		int $total_items = 0
	): string {
		if ( ! self::per_page_is_needed( $total_items ) ) {
			return $pagination_html;
		}

		return self::inject_per_page_control(
			$pagination_html,
			self::per_page_control_html( $query_arg, $current, $control_id, $label )
		);
	}

	/**
	 * @return array<string, array<string, bool>>
	 */
	public static function kses_pagination(): array {
		return [
			'div'    => [
				'class' => true,
				'style' => true,
			],
			'span'   => [
				'class'       => true,
				'style'       => true,
				'id'          => true,
				'aria-hidden' => true,
			],
			'a'      => [
				'class'            => true,
				'href'             => true,
				'aria-describedby' => true,
				'aria-label'       => true,
				'aria-current'     => true,
				'title'            => true,
			],
			'label'  => [
				'class' => true,
				'for'   => true,
			],
			'select' => [
				'class' => true,
				'name'  => true,
				'id'    => true,
			],
			'option' => [
				'value'    => true,
				'selected' => true,
			],
			'input'  => [
				'type'             => true,
				'class'            => true,
				'name'             => true,
				'id'               => true,
				'value'            => true,
				'size'             => true,
				'maxlength'        => true,
				'aria-describedby' => true,
				'aria-label'       => true,
				'inputmode'        => true,
				'autocomplete'     => true,
			],
			'strong' => [
				'class' => true,
			],
		];
	}
}
