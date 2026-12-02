<?php
/**
 * The few places WordPress.org allows a Pro mention: a card on this plugin's own settings page,
 * and "Settings" / "Get Pro" / "Live demo" links on the Plugins screen.
 * Plain text and local CSS only: no remote calls, no tracking, no notices elsewhere, nothing locked.
 * All of it is hidden while the Pro add-on is active.
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Upsell {

	const DEMO_URL  = 'https://spotthemes.com/maps/';
	const BUY_URL = 'https://spotthemes.com/maps/#buy';

	public static function boot() {
		add_filter( 'plugin_action_links_' . plugin_basename( SPOTTHEMES_MAPS_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/** The Pro add-on is active on this site. */
	public static function has_pro() {
		return (bool) apply_filters( 'spotthemes_maps_has_pro', defined( 'SPOTTHEMES_MAPS_PRO_VERSION' ) );
	}

	private static function link( $url, $text, $class = '' ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . esc_html( $text ) . '</a>';
	}

	public static function action_links( $links ) {
		$add = array( '<a href="' . esc_url( Settings::url() ) . '">' . esc_html__( 'Settings', 'spotthemes-interactive-maps' ) . '</a>' );
		if ( ! self::has_pro() ) {
			$add[] = self::link( self::BUY_URL, __( 'Get Pro', 'spotthemes-interactive-maps' ), 'spotthemes-get-pro' );
		}
		return array_merge( $add, (array) $links );
	}

	public static function row_meta( $meta, $file ) {
		if ( plugin_basename( SPOTTHEMES_MAPS_FILE ) === $file && ! self::has_pro() ) {
			$meta[] = self::link( self::DEMO_URL, __( 'Live demo', 'spotthemes-interactive-maps' ) );
		}
		return $meta;
	}

	public static function assets( $hook ) {
		if ( 'plugins.php' === $hook && ! self::has_pro() ) {
			wp_add_inline_style( 'common', '.plugins .spotthemes-get-pro{font-weight:600;color:#1f8a4c}' );
		}
		if ( false === strpos( (string) $hook, Settings::PAGE ) || self::has_pro() ) {
			return;
		}
		wp_enqueue_style( 'spotthemes-interactive-maps-upsell', SPOTTHEMES_MAPS_URL . 'assets/css/upsell.css', array(), SPOTTHEMES_MAPS_VERSION );
	}

	/** Pro features that exist in the Pro add-on (keep in step with its code). */
	private static function rows() {
		return array(
			array( __( 'US states and country maps', 'spotthemes-interactive-maps' ), __( 'UK, Europe, Canada, Germany and more, with drilldown', 'spotthemes-interactive-maps' ) ),
			array( __( 'Heat map', 'spotthemes-interactive-maps' ), __( 'Countries shaded by your numbers, with a top list', 'spotthemes-interactive-maps' ) ),
			array( __( 'Store locator', 'spotthemes-interactive-maps' ), __( 'Search, distance, near me, open now, directions', 'spotthemes-interactive-maps' ) ),
			array( __( 'Google Sheets and CSV import', 'spotthemes-interactive-maps' ), __( 'Pins stay in sync with your sheet', 'spotthemes-interactive-maps' ) ),
			array( __( 'Your own SVG map', 'spotthemes-interactive-maps' ), __( 'Floor plans, campuses, sales regions', 'spotthemes-interactive-maps' ) ),
			array( __( 'Elementor widget', 'spotthemes-interactive-maps' ), __( 'Plus dark and auto styles and pin grouping', 'spotthemes-interactive-maps' ) ),
		);
	}

	/** Card on this plugin's own settings page. */
	public static function card() {
		if ( self::has_pro() ) {
			return;
		}
		echo '<section class="spotthemes-upsell" aria-labelledby="spotthemes-upsell-h">';
		echo '<div class="spotthemes-upsell-ch"><span class="ic" aria-hidden="true">◇</span><span id="spotthemes-upsell-h">' . esc_html__( 'Pro', 'spotthemes-interactive-maps' ) . '</span></div>';
		echo '<p class="spotthemes-upsell-story">' . esc_html__( 'Your maps, with more power.', 'spotthemes-interactive-maps' ) . ' <span>' . esc_html__( 'Pro adds heat maps, a store locator and US states.', 'spotthemes-interactive-maps' ) . '</span></p>';
		echo '<ul class="spotthemes-upsell-rows">';
		foreach ( self::rows() as $i => $r ) {
			echo '<li><span class="n">' . esc_html( sprintf( '%02d', $i + 1 ) ) . '</span><span class="t">' . esc_html( $r[0] ) . '</span><span class="d">' . esc_html( $r[1] ) . '</span><span class="ok" aria-hidden="true">✓</span></li>';
		}
		echo '</ul>';
		echo '<p class="spotthemes-upsell-price">' . esc_html__( 'From $59 a year', 'spotthemes-interactive-maps' ) . '<i aria-hidden="true">·</i>' . esc_html__( 'Your maps keep working if you stop paying', 'spotthemes-interactive-maps' ) . '</p>';
		echo wp_kses_post( '<p class="spotthemes-upsell-btns">' . self::link( self::BUY_URL, __( 'Get Pro', 'spotthemes-interactive-maps' ), 'button button-primary' ) . ' ' . self::link( self::DEMO_URL, __( 'See live demo', 'spotthemes-interactive-maps' ), 'button' ) . '</p>' );
		echo '</section>';
	}

}
