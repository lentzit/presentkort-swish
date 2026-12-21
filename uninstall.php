<?php
/**
 * Körs när tillägget raderas i WP-admin.
 * Data behålls som standard om inte "Radera alla presentkort och inställningar" är ikryssat.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'pks_settings', array() );
if ( is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	$table = $wpdb->prefix . 'presentkort_swish';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	delete_option( 'pks_settings' );
	delete_option( 'pks_db_version' );
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_pks\\_%' OR option_name LIKE '\\_transient\\_timeout\\_pks\\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}
