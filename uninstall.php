<?php
/**
 * Removes data only when the user chose "Also delete all maps and settings".
 *
 * @package SpotThemes\Maps
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/** Deletes this site's maps and settings when the site owner asked for it. */
function spotthemes_maps_uninstall_site() {
	$settings = get_option( 'spotthemes_maps_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['remove_data'] ) ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'spotthemes_map',
			'post_status'    => array_keys( get_post_stati() ), // Also trash and auto-drafts.
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
	delete_option( 'spotthemes_maps_settings' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $spotthemes_maps_site ) {
		switch_to_blog( $spotthemes_maps_site );
		spotthemes_maps_uninstall_site();
		restore_current_blog();
	}
} else {
	spotthemes_maps_uninstall_site();
}
