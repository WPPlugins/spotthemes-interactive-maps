<?php
/**
 * Wires everything together.
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	const CPT = 'spotthemes_map';

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'init' ) );
		Frontend::boot();
		Block::boot();
		Abilities::boot();
		if ( is_admin() ) {
			Admin::boot();
			Settings::boot();
			Upsell::boot();
		}
	}

	public static function init() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Maps', 'spotthemes-interactive-maps' ),
					'singular_name' => __( 'Map', 'spotthemes-interactive-maps' ),
					'add_new'       => __( 'Add map', 'spotthemes-interactive-maps' ),
					'add_new_item'  => __( 'Add map', 'spotthemes-interactive-maps' ),
					'edit_item'     => __( 'Edit map', 'spotthemes-interactive-maps' ),
					'all_items'     => __( 'All maps', 'spotthemes-interactive-maps' ),
					'not_found'     => __( 'No maps yet.', 'spotthemes-interactive-maps' ),
					'menu_name'     => __( 'Maps', 'spotthemes-interactive-maps' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-location-alt',
				'menu_position'   => 58,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	public static function activate() {
		self::init();
	}

	public static function deactivate() {
		// Nothing to clean up in the free plugin.
	}
}
