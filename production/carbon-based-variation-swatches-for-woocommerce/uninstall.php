<?php
/**
 * Uninstall cleanup.
 *
 * @package Carbon_Based_Variation_Swatches
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'cbs_variation_swatches_settings', [] );
if ( ! is_array( $settings ) || empty( $settings['uninstall_remove_data'] ) ) {
	return;
}

delete_option( 'cbs_variation_swatches_settings' );
delete_option( 'cbsvs_options' );