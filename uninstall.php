<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package AdminMenuMarker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'admin_menu_marker_settings' );
delete_option( 'admin_menu_marker_general_settings' );
delete_metadata( 'user', 0, 'admin_menu_marker_recent', '', true );
delete_metadata( 'user', 0, 'admin_menu_marker_usage', '', true );

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		delete_option( 'admin_menu_marker_settings' );
		delete_option( 'admin_menu_marker_general_settings' );
		restore_current_blog();
	}
}
