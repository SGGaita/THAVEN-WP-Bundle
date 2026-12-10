<?php
/**
 * Uninstall: remove THAVEN data only when "Delete THAVEN data" is ticked in THAVEN › Settings.
 * Products and orders are never deleted.
 *
 * @package THAVEN
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$thaven_settings = get_option( 'thaven_settings', array() );
if ( empty( $thaven_settings['delete_data'] ) ) {
	return;
}

$thaven_repairs = get_posts(
	array(
		'post_type'      => 'thaven_repair',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $thaven_repairs as $thaven_id ) {
	wp_delete_post( $thaven_id, true );
}
foreach ( array( 'thaven_settings', 'thaven_wa_stats', 'thaven_zones', 'thaven_setup_done', 'thaven_demo_menus', 'thaven_demo_imported', 'thaven_core_version', 'thaven_repair_deposit_product' ) as $thaven_opt ) {
	delete_option( $thaven_opt );
}
