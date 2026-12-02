<?php
/**
 * Map data: defaults, features and strict sanitising. Every save goes through clean().
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Data {

	const META = '_spotthemes_map_data';

	/** Map sources and their coordinate space (must match assets/maps/*.json). */
	const SOURCES = array(
		'world' => array( 'w' => 1000, 'h' => 520 ),
	);

	/**
	 * Map types and styles this plugin can draw. This plugin draws the world map in the light style.
	 * Add-ons that bring their own map files or styles add them through the filter.
	 *
	 * @return array{sources:string[],themes:string[]}
	 */
	public static function features() {
		$f   = apply_filters(
			'spotthemes_maps_features',
			array(
				'sources' => array( 'world' ),
				'themes'  => array( 'light' ),
			)
		);
		$src = array_values( array_intersect( (array) ( $f['sources'] ?? array() ), array_keys( self::sources() ) ) );
		$thm = array_values( array_filter( array_map( 'sanitize_key', (array) ( $f['themes'] ?? array() ) ) ) );
		return array(
			'sources' => $src ? $src : array( 'world' ),
			'themes'  => $thm ? $thm : array( 'light' ),
		);
	}

	/** Map sources with their size in map units. Add-ons may add their own. */
	public static function sources() {
		$s = apply_filters( 'spotthemes_maps_sources', self::SOURCES );
		return is_array( $s ) && $s ? $s : self::SOURCES;
	}

	public static function defaults() {
		return apply_filters(
			'spotthemes_maps_defaults',
			array(
				'v'       => 1,
				'map'     => 'world',
				'theme'   => 'light',
				'zoom'    => true,
				'caption' => true,
				'markers' => array(),
			)
		);
	}

	public static function get( $post_id ) {
		$raw = get_post_meta( (int) $post_id, self::META, true );
		$arr = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : null;
		// Data was fully cleaned on save; reading it back is cheap (no kses per page view).
		// Saved data is shown as it was saved.
		if ( ! is_array( $arr ) ) {
			return self::defaults();
		}
		$d = array_merge( self::defaults(), $arr );
		if ( ! is_array( $d['markers'] ) ) {
			$d['markers'] = array();
		}
		$pin = array(
			'x'     => 0,
			'y'     => 0,
			'lat'   => null,
			'lng'   => null,
			'title' => '',
			'html'  => '',
			'url'   => '',
			'size'  => 14,
			'color' => 'ink',
		);
		$d['markers'] = array_values(
			array_map(
				static function ( $m ) use ( $pin ) {
					return array_merge( $pin, $m );
				},
				array_filter( $d['markers'], 'is_array' )
			)
		);
		if ( ! is_string( $d['map'] ) || ! isset( self::sources()[ $d['map'] ] ) ) {
			$d['map'] = 'world';
		}
		// Add-ons check the shape of their own saved fields here.
		return apply_filters( 'spotthemes_maps_get', $d );
	}

	public static function save( $post_id, array $data ) {
		$clean = self::clean( $data );
		update_post_meta( (int) $post_id, self::META, wp_slash( wp_json_encode( $clean ) ) );
		return $clean;
	}

	/**
	 * Cleans untrusted map data before it is saved.
	 *
	 * @param array $in Untrusted data.
	 */
	public static function clean( array $in ) {
		$d   = self::defaults();
		$f   = self::features();
		$map = isset( $in['map'] ) ? sanitize_key( $in['map'] ) : 'world';
		$d['map']     = in_array( $map, $f['sources'], true ) ? $map : 'world';
		$map          = $d['map'];
		$theme        = isset( $in['theme'] ) ? sanitize_key( $in['theme'] ) : 'light';
		$d['theme']   = in_array( $theme, $f['themes'], true ) ? $theme : 'light';
		$d['zoom']    = ! empty( $in['zoom'] );
		$d['caption'] = ! empty( $in['caption'] );

		$size = self::sources()[ $map ];
		$max  = 5000; // Sanity cap for page weight, not a plan limit.
		if ( isset( $in['markers'] ) && is_array( $in['markers'] ) ) {
			foreach ( $in['markers'] as $m ) {
				if ( ! is_array( $m ) || ! isset( $m['x'], $m['y'] ) || ! is_numeric( $m['x'] ) || ! is_numeric( $m['y'] ) ) {
					continue;
				}
				$x = round( (float) $m['x'], 1 );
				$y = round( (float) $m['y'], 1 );
				if ( $x < 0 || $y < 0 || $x > $size['w'] || $y > $size['h'] ) {
					continue;
				}
				$lat = isset( $m['lat'] ) && is_numeric( $m['lat'] ) ? max( -90, min( 90, round( (float) $m['lat'], 5 ) ) ) : null;
				$lng = isset( $m['lng'] ) && is_numeric( $m['lng'] ) ? max( -180, min( 180, round( (float) $m['lng'], 5 ) ) ) : null;
				if ( null === $lat || null === $lng ) {
					$lat = null;
					$lng = null;
				}
				$d['markers'][] = array(
					'x'     => $x,
					'y'     => $y,
					'lat'   => $lat,
					'lng'   => $lng,
					'title' => isset( $m['title'] ) && is_scalar( $m['title'] ) ? sanitize_text_field( (string) $m['title'] ) : '',
					'html'  => isset( $m['html'] ) && is_scalar( $m['html'] ) ? wp_kses_post( (string) $m['html'] ) : '',
					'url'   => isset( $m['url'] ) && is_scalar( $m['url'] ) ? esc_url_raw( (string) $m['url'] ) : '',
					'size'  => isset( $m['size'] ) ? max( 8, min( 40, (int) $m['size'] ) ) : 14,
					'color' => isset( $m['color'] ) && 'green' === $m['color'] ? 'green' : 'ink',
				);
				// Add-ons keep their own pin fields (they must clean them).
				$d['markers'][ count( $d['markers'] ) - 1 ] = apply_filters( 'spotthemes_maps_clean_marker', end( $d['markers'] ), $m );
				if ( count( $d['markers'] ) >= $max ) {
					break;
				}
			}
		}
		// Add-ons clean their own fields here.
		return apply_filters( 'spotthemes_maps_clean', $d, $in );
	}

}
