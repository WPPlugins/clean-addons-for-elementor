<?php
/**
 * Removes our options when the plugin is deleted. Pages keep their widget data: it's the
 * user's content (spec §6).
 *
 * @package CleanAddons
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$clad_options = array( 'clad_modules' );

if ( is_multisite() ) {
	// Every site: get_sites() returns only the first 100 unless told otherwise.
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $clad_site_id ) {
		switch_to_blog( $clad_site_id );
		foreach ( $clad_options as $clad_option ) {
			delete_option( $clad_option );
		}
		restore_current_blog();
	}
} else {
	foreach ( $clad_options as $clad_option ) {
		delete_option( $clad_option );
	}
}
