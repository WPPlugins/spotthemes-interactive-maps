<?php
/**
 * Block "spotthemes/map" (server-rendered, same output as the shortcode).
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Block {

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'editor_canvas_assets' ) );
	}

	public static function register() {
		wp_register_script(
			'spotthemes-interactive-maps-block',
			SPOTTHEMES_MAPS_URL . 'blocks/map/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			SPOTTHEMES_MAPS_VERSION,
			true
		);
		wp_set_script_translations( 'spotthemes-interactive-maps-block', 'spotthemes-interactive-maps' );
		register_block_type(
			SPOTTHEMES_MAPS_DIR . 'blocks/map',
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	public static function render( $attrs ) {
		$id = isset( $attrs['id'] ) ? (int) $attrs['id'] : 0;
		return Frontend::render( $id );
	}

	/** List of maps for the block's picker. */
	public static function editor_data() {
		$posts = get_posts(
			array(
				'post_type'      => Plugin::CPT,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$maps = array();
		foreach ( $posts as $p ) {
			// Drafts and private maps are listed only for people who may edit them.
			if ( 'publish' !== $p->post_status && ! current_user_can( 'edit_post', $p->ID ) ) {
				continue;
			}
			$maps[] = array(
				'id'    => $p->ID,
				'title' => $p->post_title ? $p->post_title : '#' . $p->ID,
			);
		}
		wp_add_inline_script(
			'spotthemes-interactive-maps-block',
			'window.SpotThemesMapsBlock=' . wp_json_encode(
				array(
					'maps'   => $maps,
					'newUrl' => admin_url( 'post-new.php?post_type=' . Plugin::CPT ),
				)
			) . ';',
			'before'
		);
	}

	/** The editor canvas is an iframe: load the renderer there so the preview is live. */
	public static function editor_canvas_assets() {
		if ( is_admin() ) {
			Frontend::enqueue();
		}
	}
}
