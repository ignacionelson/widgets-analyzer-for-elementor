<?php
/**
 * Remove the plugin's data when it is deleted from the Plugins screen.
 *
 * @package Widgets_Analyzer_For_Elementor
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Drop the table and delete the options of the current site.
 */
function wafe_uninstall_site() {
	global $wpdb;

	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wafe_widget_analysis' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	delete_option( 'wafe_db_version' );
}

if ( is_multisite() ) {
	$wafe_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $wafe_site_ids as $wafe_site_id ) {
		switch_to_blog( $wafe_site_id );
		wafe_uninstall_site();
		restore_current_blog();
	}
} else {
	wafe_uninstall_site();
}
