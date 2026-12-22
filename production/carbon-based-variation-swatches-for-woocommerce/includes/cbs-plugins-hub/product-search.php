<?php
/**
 * Title-only WooCommerce product search for CBS admin settings (Select2 + product tables).
 *
 * @package CBSHUB_Plugins_Hub
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param mixed $raw Request value (string comma list or array).
 * @return array<int, int>
 */
function cbshub_plugins_hub_parse_product_search_exclude( $raw ): array {
	$exclude = array();
	if ( empty( $raw ) ) {
		return $exclude;
	}
	if ( ! is_array( $raw ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint() below.
		$raw = explode( ',', (string) wp_unslash( $raw ) );
	}
	foreach ( $raw as $id ) {
		$id = absint( $id );
		if ( $id > 0 ) {
			$exclude[] = $id;
		}
	}

	return $exclude;
}

/**
 * Search published products by post_title only (not SKU / content).
 *
 * @param array<string, mixed> $args exclude (int[]), limit (int), post_status (string), post_type (string).
 * @return array<string, string> Product ID string => plain title (Woo json_search shape).
 */
function cbshub_plugins_hub_product_title_search_map( string $term, array $args = array() ): array {
	$term = trim( $term );
	if ( strlen( $term ) < 2 ) {
		return array();
	}

	$exclude     = isset( $args['exclude'] ) && is_array( $args['exclude'] ) ? array_map( 'absint', $args['exclude'] ) : array();
	$limit       = isset( $args['limit'] ) ? max( 1, min( 100, (int) $args['limit'] ) ) : 30;
	$post_type   = isset( $args['post_type'] ) ? sanitize_key( (string) $args['post_type'] ) : 'product';
	$post_status = isset( $args['post_status'] ) ? (string) $args['post_status'] : 'publish';
	if ( ! in_array( $post_type, array( 'product', 'product_variation' ), true ) ) {
		$post_type = 'product';
	}

	global $wpdb;
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	$sql  = "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s AND post_title LIKE %s";
	$bind = array( $post_type, $post_status, $like );

	if ( array() !== $exclude ) {
		$placeholders = implode( ',', array_fill( 0, count( $exclude ), '%d' ) );
		$sql         .= " AND ID NOT IN ({$placeholders})";
		$bind         = array_merge( $bind, $exclude );
	}

	$sql   .= ' ORDER BY post_title ASC LIMIT %d';
	$bind[] = $limit;

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic IN uses counted absint placeholders.
	$ids = $wpdb->get_col( $wpdb->prepare( $sql, $bind ) );
	if ( ! is_array( $ids ) ) {
		return array();
	}

	$products = array();
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			continue;
		}
		$products[ (string) $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	}

	return $products;
}

/**
 * Circle remove control for admin product tables (hover cross).
 *
 * @param string $button_type submit|button
 */
function cbshub_plugins_hub_render_table_remove_button( string $aria_label, string $button_type = 'submit', string $extra_class = '' ): string {
	$type = 'button' === $button_type ? 'button' : 'submit';
	$class = trim( 'cbs-admin-table-remove ' . $extra_class );
	$html  = '<button type="' . esc_attr( $type ) . '" class="' . esc_attr( $class ) . '" aria-label="' . esc_attr( $aria_label ) . '">';
	$html .= '<svg class="cbs-admin-table-remove__icon" xmlns="http://www.w3.org/2000/svg" width="8" height="8" viewBox="0 0 10 10" aria-hidden="true" focusable="false">';
	$html .= '<path fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" d="M2 2 8 8M8 2 2 8" />';
	$html .= '</svg></button>';

	return $html;
}

/**
 * Verify nonce + capability, read term/exclude from $_GET, wp_send_json map.
 *
 * @param array<string, mixed> $search_args Passed to cbshub_plugins_hub_product_title_search_map().
 */
function cbshub_plugins_hub_ajax_json_product_title_search(
	string $nonce_action,
	string $capability,
	array $search_args = array()
): void {
	check_ajax_referer( $nonce_action, 'security' );

	if ( ! current_user_can( $capability ) ) {
		wp_send_json( array() );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified above.
	$term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['term'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified above.
	$exclude_raw = $_GET['exclude'] ?? null;
	$exclude     = cbshub_plugins_hub_parse_product_search_exclude( $exclude_raw );

	$search_args['exclude'] = array_merge( $exclude, isset( $search_args['exclude'] ) && is_array( $search_args['exclude'] ) ? $search_args['exclude'] : array() );

	wp_send_json( cbshub_plugins_hub_product_title_search_map( $term, $search_args ) );
}