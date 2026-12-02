<?php
/**
 * WordPress Abilities (WordPress 6.9+), used by AI assistants through the official MCP Adapter plugin.
 *
 * All free, nothing locked, no outside requests. Every write goes through Data::save() / Data::clean(),
 * the same path the builder uses. On WordPress older than 6.9 nothing here runs.
 * Add-ons may register more abilities in the same category.
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Abilities {

	const CAT   = 'spotthemes-maps';
	const NS    = 'spotthemes-maps/';
	const BATCH = 500;

	public static function boot() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return; // WordPress older than 6.9.
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	public static function category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CAT,
				array(
					'label'       => __( 'Interactive Maps', 'spotthemes-interactive-maps' ),
					'description' => __( 'Read and build interactive maps: create maps, add, change and remove pins.', 'spotthemes-interactive-maps' ),
				)
			);
		}
	}

	/**
	 * Registers one ability with the shared settings (public for REST and MCP, annotations).
	 * Public so add-ons can use it for their own abilities.
	 */
	public static function add( $name, array $args, $readonly, $destructive = false, $idempotent = false ) {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		wp_register_ability(
			self::NS . $name,
			array_merge(
				array(
					'category'      => self::CAT,
					'output_schema' => array( 'type' => 'object' ),
					'meta'          => array(
						'public'       => true,
						'show_in_rest' => true,
						'mcp'          => array(
							'public' => true,
							'type'   => 'tool',
						),
						'annotations'  => array(
							'readonly'    => (bool) $readonly,
							'destructive' => (bool) $destructive,
							'idempotent'  => (bool) $idempotent,
						),
					),
				),
				$args
			)
		);
	}

	public static function obj( array $props, array $required = array() ) {
		$s = array(
			'type'                 => 'object',
			'properties'           => $props,
			'additionalProperties' => false,
		);
		if ( $required ) {
			$s['required'] = $required;
		} else {
			$s['default'] = array();
		}
		return $s;
	}

	public static function id_prop() {
		return array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => __( 'Map id (from list-maps).', 'spotthemes-interactive-maps' ),
		);
	}

	private static function str( $desc, $max ) {
		return array(
			'type'        => 'string',
			'maxLength'   => $max,
			'description' => $desc,
		);
	}

	/** Pin fields. Add-ons may add their own (filter). */
	private static function pin_props( $with_index ) {
		$p = array(
			'lat'   => array(
				'type'    => 'number',
				'minimum' => -90,
				'maximum' => 90,
			),
			'lng'   => array(
				'type'    => 'number',
				'minimum' => -180,
				'maximum' => 180,
			),
			'title' => self::str( __( 'Pin name.', 'spotthemes-interactive-maps' ), 200 ),
			'html'  => self::str( __( 'Popup text (basic HTML allowed).', 'spotthemes-interactive-maps' ), 5000 ),
			'url'   => self::str( __( 'Link opened from the popup.', 'spotthemes-interactive-maps' ), 500 ),
			'size'  => array(
				'type'    => 'integer',
				'minimum' => 8,
				'maximum' => 40,
			),
			'color' => array(
				'type' => 'string',
				'enum' => array( 'ink', 'green' ),
			),
		);
		if ( $with_index ) {
			$p = array(
				'index' => array(
					'type'        => 'integer',
					'minimum'     => 0,
					'description' => __( 'Pin position in the list from get-map (0 = first).', 'spotthemes-interactive-maps' ),
				),
			) + $p;
		}
		return apply_filters( 'spotthemes_maps_ability_pin_props', $p );
	}

	public static function register() {
		$id   = array( 'id' => self::id_prop() );
		$srcs = Data::features()['sources'];

		self::add(
			'list-maps',
			array(
				'label'               => __( 'List maps', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Lists maps with id, title, status, map type and number of pins.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj(
					array(
						'search'   => self::str( '', 100 ),
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
						),
					)
				),
				'execute_callback'    => array( __CLASS__, 'list_maps' ),
				'permission_callback' => array( __CLASS__, 'can_create' ),
			),
			true,
			false,
			true
		);

		self::add(
			'get-map',
			array(
				'label'               => __( 'Get a map', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Returns one map: type, style and its pins (500 per call; use offset for more). Pin index = position in this list; x/y are map units worked out from lat/lng. Popup text is returned as plain text.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj(
					$id + array(
						'offset' => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'limit'  => array(
							'type'    => 'integer',
							'minimum' => 0,
							'maximum' => self::BATCH,
						),
					),
					array( 'id' )
				),
				'execute_callback'    => array( __CLASS__, 'get_map' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			true,
			false,
			true
		);

		self::add(
			'create-map',
			array(
				'label'               => __( 'Create a map', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Creates an empty map and returns its id. It stays a draft unless publish is true.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj(
					array(
						'title'   => self::str( __( 'Map name.', 'spotthemes-interactive-maps' ), 200 ),
						'map'     => array(
							'type'        => 'string',
							'enum'        => $srcs,
							'description' => __( 'Map type. Default: world.', 'spotthemes-interactive-maps' ),
						),
						'theme'   => array(
							'type' => 'string',
							'enum' => Data::features()['themes'],
						),
						'publish' => array( 'type' => 'boolean' ),
					),
					array( 'title' )
				),
				'execute_callback'    => array( __CLASS__, 'create_map' ),
				'permission_callback' => array( __CLASS__, 'can_create' ),
			),
			false
		);

		self::add(
			'add-pins',
			array(
				'label'               => __( 'Add pins', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Adds pins (up to 500 per call) by latitude and longitude. Find the coordinates first; addresses are not looked up.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj(
					$id + array(
						'pins' => array(
							'type'     => 'array',
							'minItems' => 1,
							'maxItems' => self::BATCH,
							'items'    => array(
								'type'       => 'object',
								'properties' => self::pin_props( false ),
								'required'   => array( 'lat', 'lng' ),
							),
						),
					),
					array( 'id', 'pins' )
				),
				'execute_callback'    => array( __CLASS__, 'add_pins' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			false
		);

		self::add(
			'update-pins',
			array(
				'label'               => __( 'Update pins', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Changes pins found by index (from get-map). Only the fields you send change; new lat/lng moves the pin.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj(
					$id + array(
						'pins' => array(
							'type'     => 'array',
							'minItems' => 1,
							'maxItems' => self::BATCH,
							'items'    => array(
								'type'       => 'object',
								'properties' => self::pin_props( true ),
								'required'   => array( 'index' ),
							),
						),
					),
					array( 'id', 'pins' )
				),
				'execute_callback'    => array( __CLASS__, 'update_pins' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			false,
			false,
			true
		);

		self::add(
			'remove-pins',
			array(
				'label'               => __( 'Remove pins', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Removes pins by index (from get-map). The other pins move up, so read the map again before the next change.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj(
					$id + array(
						'indexes' => array(
							'type'     => 'array',
							'minItems' => 1,
							'maxItems' => self::BATCH,
							'items'    => array(
								'type'    => 'integer',
								'minimum' => 0,
							),
						),
					),
					array( 'id', 'indexes' )
				),
				'execute_callback'    => array( __CLASS__, 'remove_pins' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			false,
			true,
			false
		);

		self::add(
			'get-embed',
			array(
				'label'               => __( 'Get the embed code', 'spotthemes-interactive-maps' ),
				'description'         => __( 'Returns the shortcode, block name and block markup to show this map on a page.', 'spotthemes-interactive-maps' ),
				'input_schema'        => self::obj( $id, array( 'id' ) ),
				'execute_callback'    => array( __CLASS__, 'get_embed' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			true,
			false,
			true
		);
	}

	/* ---------- permissions ---------- */

	public static function int( $in, $key, $def = 0 ) {
		return is_array( $in ) && isset( $in[ $key ] ) && is_numeric( $in[ $key ] ) ? (int) $in[ $key ] : $def;
	}

	public static function flag( $in, $key ) {
		if ( ! is_array( $in ) || ! isset( $in[ $key ] ) ) {
			return false;
		}
		$v = $in[ $key ];
		return is_string( $v ) ? in_array( strtolower( $v ), array( '1', 'true', 'yes' ), true ) : (bool) $v;
	}

	public static function can_create() {
		$o = get_post_type_object( Plugin::CPT );
		return $o && current_user_can( $o->cap->edit_posts );
	}

	public static function can_edit( $in = null ) {
		$id = self::int( $in, 'id' );
		return $id > 0 && Plugin::CPT === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	}

	/* ---------- helpers ---------- */

	/**
	 * Lat/lng to map units. World map here (same math as assets/js/proj.js); add-ons handle their maps.
	 *
	 * @return array{0: float, 1: float}|null
	 */
	public static function project( $map, $lat, $lng ) {
		$xy = apply_filters( 'spotthemes_maps_project', null, $map, (float) $lng, (float) $lat );
		if ( null !== $xy || 'world' !== $map ) {
			return is_array( $xy ) ? $xy : null;
		}
		$lam = deg2rad( (float) $lng );
		$m   = sqrt( 3 ) / 2;
		$l   = asin( $m * sin( deg2rad( (float) $lat ) ) );
		$l2  = $l * $l;
		$l6  = $l2 * $l2 * $l2;
		$x   = $lam * cos( $l ) / ( $m * ( 1.340264 + 3 * -0.081106 * $l2 + $l6 * ( 7 * 0.000893 + 9 * 0.003796 * $l2 ) ) );
		$y   = $l * ( 1.340264 + -0.081106 * $l2 + $l6 * ( 0.000893 + 0.003796 * $l2 ) );
		return array( round( 500 + 186.74837507712687 * $x, 1 ), round( 286.017321720731 - 186.74837507712687 * $y, 1 ) );
	}

	/**
	 * Saves through Data::save(). Add-ons may check the data and return a WP_Error to cancel the save.
	 * Data saved by another plugin that is not active now (fields this site does not know) is never
	 * rewritten here, because cleaning would delete those fields.
	 *
	 * @return array|\WP_Error Clean data.
	 */
	public static function save( $id, array $d ) {
		$stop = apply_filters( 'spotthemes_maps_ability_before_save', null, $id, $d );
		if ( is_wp_error( $stop ) ) {
			return $stop;
		}
		if ( self::has_unknown_fields( $id ) ) {
			return new \WP_Error( 'spotthemes_maps_unknown_fields', __( 'This map has settings from another plugin that is not active, so it was not changed. It keeps showing on your pages.', 'spotthemes-interactive-maps' ), array( 'status' => 409 ) );
		}
		return Data::save( $id, $d );
	}

	/** True when the saved data holds values that Data::clean() on this site would remove. */
	private static function has_unknown_fields( $id ) {
		$raw = get_post_meta( (int) $id, Data::META, true );
		$old = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : null;
		if ( ! is_array( $old ) ) {
			return false;
		}
		$new = Data::clean( $old );
		foreach ( $old as $k => $v ) {
			if ( 'markers' === $k || 'v' === $k || '' === $v || null === $v || false === $v || 0 === $v || array() === $v ) {
				continue;
			}
			if ( ! array_key_exists( $k, $new ) || ( is_scalar( $v ) && (string) $v !== (string) $new[ $k ] ) ) {
				return true;
			}
		}
		$rows = isset( $old['markers'] ) && is_array( $old['markers'] ) ? array_values( $old['markers'] ) : array();
		foreach ( $rows as $i => $row ) {
			if ( ! is_array( $row ) || ! isset( $new['markers'][ $i ] ) ) {
				continue;
			}
			foreach ( $row as $k => $v ) {
				if ( '' !== $v && null !== $v && false !== $v && 0 !== $v && array() !== $v && ! array_key_exists( $k, $new['markers'][ $i ] ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Copies the sent pin fields onto a pin. Null when lat/lng cannot be placed on this map. */
	private static function fill_pin( array $m, array $p, $map ) {
		if ( isset( $p['lat'], $p['lng'] ) ) {
			$xy = self::project( $map, $p['lat'], $p['lng'] );
			if ( ! $xy ) {
				return null;
			}
			$m['x']   = $xy[0];
			$m['y']   = $xy[1];
			$m['lat'] = (float) $p['lat'];
			$m['lng'] = (float) $p['lng'];
		}
		foreach ( array_keys( self::pin_props( false ) ) as $k ) {
			if ( 'lat' !== $k && 'lng' !== $k && array_key_exists( $k, $p ) && ( is_scalar( $p[ $k ] ) || null === $p[ $k ] ) ) {
				$m[ $k ] = $p[ $k ];
			}
		}
		return $m;
	}

	/* ---------- reads ---------- */

	public static function list_maps( $in = null ) {
		$q     = new \WP_Query(
			array(
				'post_type'      => Plugin::CPT,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => max( 1, min( 100, self::int( $in, 'per_page', 50 ) ) ),
				'paged'          => max( 1, self::int( $in, 'page', 1 ) ),
				's'              => is_array( $in ) && isset( $in['search'] ) && is_scalar( $in['search'] ) ? sanitize_text_field( (string) $in['search'] ) : '',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$items = array();
		foreach ( $q->posts as $p ) {
			if ( ! current_user_can( 'edit_post', $p->ID ) ) {
				continue;
			}
			$d       = Data::get( $p->ID );
			$items[] = array(
				'id'     => $p->ID,
				'title'  => get_the_title( $p ),
				'status' => $p->post_status,
				'map'    => $d['map'],
				'pins'   => count( $d['markers'] ),
			);
		}
		return array(
			'maps'  => $items,
			'total' => (int) $q->found_posts,
		);
	}

	public static function get_map( $in ) {
		$id   = self::int( $in, 'id' );
		$d    = Data::get( $id );
		$off  = max( 0, self::int( $in, 'offset', 0 ) );
		$lim  = max( 0, min( self::BATCH, self::int( $in, 'limit', self::BATCH ) ) );
		$pins = array();
		foreach ( array_slice( $d['markers'], $off, $lim, true ) as $i => $m ) {
			$m['index'] = $i;
			$m['html']  = wp_strip_all_tags( (string) $m['html'] );
			$pins[] = $m;
		}
		$out = array(
			'id'         => $id,
			'title'      => get_the_title( $id ),
			'status'     => get_post_status( $id ),
			'map'        => $d['map'],
			'theme'      => $d['theme'],
			'zoom'       => (bool) $d['zoom'],
			'pins'       => $pins,
			'pins_total' => count( $d['markers'] ),
			'offset'     => $off,
			'available'  => Data::features(),
		);
		return apply_filters( 'spotthemes_maps_ability_get_map', $out, $d, $id );
	}

	public static function get_embed( $in ) {
		$id = self::int( $in, 'id' );
		return array(
			'id'           => $id,
			'status'       => get_post_status( $id ),
			'shortcode'    => '[spotthemes_map id="' . $id . '"]',
			'block'        => 'spotthemes/map',
			'block_markup' => '<!-- wp:spotthemes/map {"id":' . $id . '} /-->',
			'options'      => array(
				'id'    => __( 'Map id (the only shortcode option; style and pins are saved with the map).', 'spotthemes-interactive-maps' ),
				'align' => __( 'Block only: wide or full.', 'spotthemes-interactive-maps' ),
			),
			'note'         => 'publish' === get_post_status( $id ) ? '' : __( 'Publish the map so visitors can see it.', 'spotthemes-interactive-maps' ),
		);
	}

	/* ---------- writes ---------- */

	public static function create_map( $in ) {
		$f   = Data::features();
		$map = is_array( $in ) && isset( $in['map'] ) ? sanitize_key( $in['map'] ) : 'world';
		if ( ! in_array( $map, $f['sources'], true ) ) {
			return new \WP_Error( 'spotthemes_maps_type', __( 'This map type is not available on this site.', 'spotthemes-interactive-maps' ) );
		}
		$o       = get_post_type_object( Plugin::CPT );
		$publish = self::flag( $in, 'publish' ) && current_user_can( $o->cap->publish_posts );
		$title   = is_array( $in ) && isset( $in['title'] ) && is_scalar( $in['title'] ) ? sanitize_text_field( (string) $in['title'] ) : '';
		$id      = wp_insert_post(
			array(
				'post_type'   => Plugin::CPT,
				'post_title'  => '' !== $title ? $title : __( 'Map', 'spotthemes-interactive-maps' ),
				'post_status' => $publish ? 'publish' : 'draft',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$d        = Data::defaults();
		$d['map'] = $map;
		if ( isset( $in['theme'] ) ) {
			$d['theme'] = $in['theme'];
		}
		$clean = Data::save( $id, $d );
		return array(
			'id'     => (int) $id,
			'status' => get_post_status( $id ),
			'map'    => $clean['map'],
			'theme'  => $clean['theme'],
		);
	}

	public static function add_pins( $in ) {
		$id   = self::int( $in, 'id' );
		$d    = Data::get( $id );
		$bad  = 0;
		$want = 0;
		foreach ( isset( $in['pins'] ) && is_array( $in['pins'] ) ? array_slice( $in['pins'], 0, self::BATCH ) : array() as $p ) {
			if ( ! is_array( $p ) ) {
				continue;
			}
			$m = self::fill_pin(
				array(
					'title' => '',
					'html'  => '',
					'url'   => '',
					'size'  => 14,
					'color' => 'ink',
				),
				$p,
				$d['map']
			);
			if ( ! $m || ! isset( $m['x'] ) ) {
				++$bad;
				continue;
			}
			$d['markers'][] = $m;
			++$want;
		}
		if ( ! $want ) {
			return new \WP_Error( 'spotthemes_maps_pins', __( 'No pin could be placed: latitude/longitude is missing or outside the map.', 'spotthemes-interactive-maps' ) );
		}
		$before = count( Data::get( $id )['markers'] );
		$clean  = self::save( $id, $d );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		return array(
			'added'   => count( $clean['markers'] ) - $before,
			'skipped' => $bad,
			'pins'    => count( $clean['markers'] ),
		);
	}

	public static function update_pins( $in ) {
		$id   = self::int( $in, 'id' );
		$d    = Data::get( $id );
		$done = 0;
		$miss = array();
		foreach ( isset( $in['pins'] ) && is_array( $in['pins'] ) ? array_slice( $in['pins'], 0, self::BATCH ) : array() as $p ) {
			$i = self::int( $p, 'index', -1 );
			if ( ! isset( $d['markers'][ $i ] ) ) {
				$miss[] = $i;
				continue;
			}
			$m = self::fill_pin( $d['markers'][ $i ], $p, $d['map'] );
			if ( ! $m ) {
				$miss[] = $i;
				continue;
			}
			$d['markers'][ $i ] = $m;
			++$done;
		}
		$clean = self::save( $id, $d );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		return array(
			'updated'   => $done,
			'not_found' => $miss,
			'pins'      => count( $clean['markers'] ),
		);
	}

	public static function remove_pins( $in ) {
		$id   = self::int( $in, 'id' );
		$d    = Data::get( $id );
		$gone = 0;
		foreach ( isset( $in['indexes'] ) && is_array( $in['indexes'] ) ? $in['indexes'] : array() as $i ) {
			if ( is_numeric( $i ) && isset( $d['markers'][ (int) $i ] ) ) {
				unset( $d['markers'][ (int) $i ] );
				++$gone;
			}
		}
		$d['markers'] = array_values( $d['markers'] );
		$clean        = self::save( $id, $d );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		return array(
			'removed' => $gone,
			'pins'    => count( $clean['markers'] ),
		);
	}
}
