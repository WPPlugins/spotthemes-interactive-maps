<?php
/**
 * Map builder screen (classic edit screen of the spotthemes_map post type).
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Admin {

	public static function boot() {
		add_action( 'add_meta_boxes_' . Plugin::CPT, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . Plugin::CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . Plugin::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Plugin::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
	}

	private static function is_screen() {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $s && 'post' === $s->base && Plugin::CPT === $s->post_type;
	}

	public static function boxes() {
		add_meta_box( 'spotthemes-map-builder', __( 'Map builder', 'spotthemes-interactive-maps' ), array( __CLASS__, 'builder' ), Plugin::CPT, 'normal', 'high' );
		add_meta_box( 'spotthemes-map-embed', __( 'Show this map', 'spotthemes-interactive-maps' ), array( __CLASS__, 'embed' ), Plugin::CPT, 'side', 'default' );
	}

	public static function builder( $post ) {
		wp_nonce_field( 'spotthemes_map_save', 'spotthemes_map_nonce' );
		$d = Data::get( $post->ID );
		echo '<div id="spotthemes-builder" class="spotthemes-builder"><p>' . esc_html__( 'Loading builder…', 'spotthemes-interactive-maps' ) . '</p></div>';
		echo '<textarea name="spotthemes_map_data" id="spotthemes-map-data" hidden>' . esc_textarea( wp_json_encode( $d ) ) . '</textarea>';
		echo '<noscript><p>' . esc_html__( 'The map builder needs JavaScript.', 'spotthemes-interactive-maps' ) . '</p></noscript>';
	}

	public static function embed( $post ) {
		$sc = '[spotthemes_map id="' . (int) $post->ID . '"]';
		echo '<p>' . esc_html__( 'Add the "Interactive map" block, or paste this shortcode:', 'spotthemes-interactive-maps' ) . '</p>';
		echo '<p><input type="text" readonly class="widefat code spotthemes-sc" value="' . esc_attr( $sc ) . '"></p>';
	}

	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['spotthemes_map_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['spotthemes_map_nonce'] ) ), 'spotthemes_map_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['spotthemes_map_data'] ) || ! is_string( $_POST['spotthemes_map_data'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the type is read here.
			return;
		}
		// JSON is decoded, then every field is sanitised in Data::clean().
		$raw  = wp_unslash( $_POST['spotthemes_map_data'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = json_decode( (string) $raw, true );
		if ( is_array( $data ) ) {
			Data::save( $post_id, $data );
		}
	}

	public static function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! self::is_screen() ) {
			return;
		}
		Frontend::register_assets();
		wp_enqueue_style( 'spotthemes-interactive-maps' );
		wp_enqueue_style( 'spotthemes-interactive-maps-admin', SPOTTHEMES_MAPS_URL . 'assets/css/admin.css', array( 'spotthemes-interactive-maps' ), SPOTTHEMES_MAPS_VERSION );
		wp_enqueue_script( 'spotthemes-interactive-maps-proj', SPOTTHEMES_MAPS_URL . 'assets/js/proj.js', array(), SPOTTHEMES_MAPS_VERSION, true );
		wp_enqueue_script( 'spotthemes-interactive-maps-front', SPOTTHEMES_MAPS_URL . 'assets/js/front.js', array(), SPOTTHEMES_MAPS_VERSION, true );
		wp_enqueue_script( 'spotthemes-interactive-maps-admin', SPOTTHEMES_MAPS_URL . 'assets/js/admin.js', array( 'spotthemes-interactive-maps-proj', 'spotthemes-interactive-maps-front' ), SPOTTHEMES_MAPS_VERSION, true );
		wp_localize_script(
			'spotthemes-interactive-maps-admin',
			'SpotThemesMapsAdmin',
			array(
				'base'    => SPOTTHEMES_MAPS_URL . 'assets/maps/',
				'ver'     => SPOTTHEMES_MAPS_VERSION,
				'front'   => Frontend::labels(),
				'i18n'    => array(
					'zoom'         => __( 'Zoom buttons and pinch', 'spotthemes-interactive-maps' ),
					'caption'      => __( 'Show "drag to move" hint', 'spotthemes-interactive-maps' ),
					'pins'         => __( 'Pins', 'spotthemes-interactive-maps' ),
					'addPin'       => __( 'Add pin', 'spotthemes-interactive-maps' ),
					'placeHint'    => __( 'Click on the map to drop a pin.', 'spotthemes-interactive-maps' ),
					'cancel'       => __( 'Cancel', 'spotthemes-interactive-maps' ),
					'search'       => __( 'Find a place', 'spotthemes-interactive-maps' ),
					'searchHint'   => __( 'City or address. Search by OpenStreetMap (© OpenStreetMap contributors), only when you press Find.', 'spotthemes-interactive-maps' ),
					'find'         => __( 'Find', 'spotthemes-interactive-maps' ),
					'noResult'     => __( 'No place found. Try a different spelling, or enter latitude and longitude.', 'spotthemes-interactive-maps' ),
					'outside'      => __( 'This place is outside this map.', 'spotthemes-interactive-maps' ),
					'lat'          => __( 'Latitude', 'spotthemes-interactive-maps' ),
					'lng'          => __( 'Longitude', 'spotthemes-interactive-maps' ),
					'useLatLng'    => __( 'Place by coordinates', 'spotthemes-interactive-maps' ),
					'title'        => __( 'Title', 'spotthemes-interactive-maps' ),
					'popup'        => __( 'Popup text (HTML allowed)', 'spotthemes-interactive-maps' ),
					'link'         => __( 'Link (optional)', 'spotthemes-interactive-maps' ),
					'size'         => __( 'Size', 'spotthemes-interactive-maps' ),
					'color'        => __( 'Color', 'spotthemes-interactive-maps' ),
					'ink'          => __( 'Ink', 'spotthemes-interactive-maps' ),
					'green'        => __( 'Green', 'spotthemes-interactive-maps' ),
					'delete'       => __( 'Delete', 'spotthemes-interactive-maps' ),
					'done'         => __( 'Done', 'spotthemes-interactive-maps' ),
					'empty'        => __( 'Use "Add pin" to place pins on the map.', 'spotthemes-interactive-maps' ),
					'noPins'       => __( 'No pins yet.', 'spotthemes-interactive-maps' ),
					'untitled'     => __( 'Untitled pin', 'spotthemes-interactive-maps' ),
				),
			)
		);
	}

	public static function columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['spotthemes_sc'] = __( 'Shortcode', 'spotthemes-interactive-maps' );
			}
		}
		return $out;
	}

	public static function column( $col, $post_id ) {
		if ( 'spotthemes_sc' === $col ) {
			echo '<code>[spotthemes_map id="' . (int) $post_id . '"]</code>';
		}
	}

	public static function messages( $m ) {
		$m[ Plugin::CPT ] = array(
			1  => __( 'Map saved.', 'spotthemes-interactive-maps' ),
			4  => __( 'Map saved.', 'spotthemes-interactive-maps' ),
			6  => __( 'Map published.', 'spotthemes-interactive-maps' ),
			7  => __( 'Map saved.', 'spotthemes-interactive-maps' ),
			8  => __( 'Map submitted.', 'spotthemes-interactive-maps' ),
			9  => __( 'Map scheduled.', 'spotthemes-interactive-maps' ),
			10 => __( 'Draft saved.', 'spotthemes-interactive-maps' ),
		);
		return $m;
	}
}
