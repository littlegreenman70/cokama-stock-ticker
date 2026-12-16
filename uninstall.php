<?php
/**
 * Uninstall. Never boots the plugin: only constants, the database and the
 * option that says whether the owner asked for removal.
 *
 * @package Cokama\StockTicker
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$cokama_tk_settings = get_option( 'cokama_tk_settings', array() );
$cokama_tk_remove   = is_array( $cokama_tk_settings ) && ! empty( $cokama_tk_settings['remove_on_uninstall'] );

if ( ! $cokama_tk_remove ) {
	return;
}

delete_option( 'cokama_tk_settings' );
delete_option( 'cokama_tk_state' );
delete_option( 'cokama_tk_header' );
delete_option( 'cokama_tk_last_test' );

$cokama_tk_timestamp = wp_next_scheduled( 'cokama_tk_refresh' );
while ( false !== $cokama_tk_timestamp ) {
	wp_unschedule_event( $cokama_tk_timestamp, 'cokama_tk_refresh' );
	$cokama_tk_timestamp = wp_next_scheduled( 'cokama_tk_refresh' );
}

$cokama_tk_users = get_users( array( 'fields' => 'ID' ) );
foreach ( $cokama_tk_users as $cokama_tk_user_id ) {
	delete_user_meta( (int) $cokama_tk_user_id, 'cokama_tk_pro_dismissed' );
}
