<?php
/**
 * Settings page (Maps → Settings): font choice and data removal. Add-ons can add their own settings below.
 *
 * @package SpotThemes\Maps
 */

namespace SpotThemes\Maps;

defined( 'ABSPATH' ) || exit;

final class Settings {

	const OPT  = 'spotthemes_maps_settings';
	const PAGE        = 'spotthemes-interactive-maps-settings';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function get() {
		$o = get_option( self::OPT, array() );
		return wp_parse_args(
			is_array( $o ) ? $o : array(),
			array(
				'font'        => 'geist',
				'remove_data' => false,
			)
		);
	}

	public static function url() {
		return admin_url( 'edit.php?post_type=' . Plugin::CPT . '&page=' . self::PAGE );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . Plugin::CPT,
			__( 'Map settings', 'spotthemes-interactive-maps' ),
			__( 'Settings', 'spotthemes-interactive-maps' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	public static function register() {
		register_setting(
			'spotthemes_maps',
			self::OPT,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		return array(
			'font'        => isset( $in['font'] ) && 'theme' === $in['font'] ? 'theme' : 'geist',
			'remove_data' => ! empty( $in['remove_data'] ),
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get();
		echo '<div class="wrap"><h1>' . esc_html__( 'Map settings', 'spotthemes-interactive-maps' ) . '</h1>';
		settings_errors();
		do_action( 'spotthemes_maps_settings_notices' );
		echo '<form method="post" action="options.php">';
		settings_fields( 'spotthemes_maps' );
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row">' . esc_html__( 'Font', 'spotthemes-interactive-maps' ) . '</th><td><fieldset>';
		echo '<label><input type="radio" name="' . esc_attr( self::OPT ) . '[font]" value="geist" ' . checked( 'geist', $s['font'], false ) . '> ' . esc_html__( 'Geist (built in, recommended)', 'spotthemes-interactive-maps' ) . '</label><br>';
		echo '<label><input type="radio" name="' . esc_attr( self::OPT ) . '[font]" value="theme" ' . checked( 'theme', $s['font'], false ) . '> ' . esc_html__( 'Use my theme font', 'spotthemes-interactive-maps' ) . '</label>';
		echo '</fieldset></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'When deleting the plugin', 'spotthemes-interactive-maps' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( self::OPT ) . '[remove_data]" value="1" ' . checked( $s['remove_data'], true, false ) . '> ' . esc_html__( 'Also delete all maps and settings', 'spotthemes-interactive-maps' ) . '</label></td></tr>';
		echo '</table>';
		submit_button();
		echo '</form>';
		if ( has_action( 'spotthemes_maps_settings_after' ) ) {
			do_action( 'spotthemes_maps_settings_after', self::url() );
		} else {
			Upsell::card();
		}
		echo '</div>';
	}
}
