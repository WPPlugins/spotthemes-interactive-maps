<?php
/**
 * Front-end output: shortcode [spotthemes_map id="123"], shared renderer for the block.
 * Assets load only on pages that show a map.
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Frontend {

	/** @var int */
	private static $n = 0;

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_shortcode( 'spotthemes_map', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_early' ) );
	}

	public static function register_assets() {
		wp_register_style( 'spotthemes-interactive-maps', SPOTTHEMES_MAPS_URL . 'assets/css/front.css', array(), SPOTTHEMES_MAPS_VERSION );
		wp_register_script(
			'spotthemes-interactive-maps',
			SPOTTHEMES_MAPS_URL . 'assets/js/front.js',
			array(),
			SPOTTHEMES_MAPS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/** Put the stylesheet in <head> when we can already see a map in the post content. */
	public static function maybe_enqueue_early() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( $post && ( has_shortcode( $post->post_content, 'spotthemes_map' ) || has_block( 'spotthemes/map', $post ) ) ) {
			wp_enqueue_style( 'spotthemes-interactive-maps' );
		}
	}

	public static function enqueue() {
		wp_enqueue_style( 'spotthemes-interactive-maps' );
		wp_enqueue_script( 'spotthemes-interactive-maps' );
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'spotthemes_map' );
		return self::render( (int) $atts['id'] );
	}

	public static function labels() {
		return array(
			'zoomIn'  => __( 'Zoom in', 'spotthemes-interactive-maps' ),
			'zoomOut' => __( 'Zoom out', 'spotthemes-interactive-maps' ),
			'reset'   => __( 'Reset view', 'spotthemes-interactive-maps' ),
			'caption' => __( 'drag to move · pinch or + to zoom', 'spotthemes-interactive-maps' ),
			'open'    => __( 'Open', 'spotthemes-interactive-maps' ),
			'close'   => __( 'Close', 'spotthemes-interactive-maps' ),
			'map'     => __( 'Interactive map', 'spotthemes-interactive-maps' ),
			'failed'  => __( 'The map could not load.', 'spotthemes-interactive-maps' ),
		);
	}

	public static function config( array $d ) {
		$cfg = array(
			'src'     => SPOTTHEMES_MAPS_URL . 'assets/maps/world.json?v=' . SPOTTHEMES_MAPS_VERSION,
			'vb'      => array( 0, 36, 1000, 448 ),
			'zoom'    => (bool) $d['zoom'],
			'caption' => (bool) $d['caption'],
			'markers' => array_values( $d['markers'] ),
			'i18n'    => self::labels(),
		);
		// Add-ons add their own settings for the front-end script here (for example their own map files).
		return apply_filters( 'spotthemes_maps_config', $cfg, $d );
	}

	public static function render( $id ) {
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || Plugin::CPT !== $post->post_type ) {
			return current_user_can( 'edit_posts' ) ? '<p class="spotthemes-map-note">' . esc_html__( 'Map not found. Pick a map in the block settings.', 'spotthemes-interactive-maps' ) . '</p>' : '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
			return '';
		}
		self::enqueue();
		$d   = Data::get( $post->ID );
		$cfg = self::config( $d );
		$set = Settings::get();
		++self::$n;

		$cls = array( 'spotthemes-map', 'spotthemes-t-' . sanitize_html_class( $d['theme'] ) );
		if ( 'theme' === $set['font'] ) {
			$cls[] = 'spotthemes-tf';
		}
		// Add-ons may add their own classes.
		$cls   = (array) apply_filters( 'spotthemes_maps_classes', $cls, $d );
		$ratio = $cfg['vb'][2] . ' / ' . $cfg['vb'][3];
		$name  = get_the_title( $post ) ? get_the_title( $post ) : $cfg['i18n']['map'];
		$box   = '<div class="spotthemes-map-box" style="aspect-ratio:' . esc_attr( $ratio ) . '" role="region" aria-label="' . esc_attr( $name ) . '"></div>';
		// Add-ons may place their own escaped HTML around the map box.
		$inner = (string) apply_filters( 'spotthemes_maps_inner_html', $box, $d, $cfg, $post );

		$html  = '<div class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $cls ) ) ) . '" data-spotthemes-map="' . esc_attr( wp_json_encode( $cfg ) ) . '">';
		$html .= $inner;
		$html .= self::fallback_list( $d );
		$html .= '</div>';
		return $html;
	}

	/** Plain list of places for visitors without JavaScript. */
	private static function fallback_list( array $d ) {
		$items = array();
		foreach ( $d['markers'] as $m ) {
			if ( '' !== $m['title'] ) {
				$items[] = array( $m['title'], $m['url'] );
			}
		}
		// Add-ons may add their own [ name, url ] rows.
		$items = (array) apply_filters( 'spotthemes_maps_fallback_items', $items, $d );
		if ( ! $items ) {
			return '';
		}
		$out = '<noscript><ul class="spotthemes-map-list">';
		foreach ( $items as $it ) {
			$out .= '<li>' . ( $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : esc_html( $it[0] ) ) . '</li>';
		}
		return $out . '</ul></noscript>';
	}
}
