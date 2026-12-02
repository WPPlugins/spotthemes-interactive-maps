<?php
/**
 * Plugin Name:       SpotThemes Interactive Maps
 * Description:       Clickable world map with pins and popups. Fast, mobile friendly, no API keys.
 * Version:           1.0.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            SpotThemes
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       spotthemes-interactive-maps
 *
 * @package SpotThemes\Maps
 */

defined( 'ABSPATH' ) || exit;

define( 'SPOTTHEMES_MAPS_VERSION', '1.0.2' );
define( 'SPOTTHEMES_MAPS_FILE', __FILE__ );
define( 'SPOTTHEMES_MAPS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPOTTHEMES_MAPS_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( $class ) {
		$base = 'SpotThemes\\Maps\\';
		if ( 0 !== strpos( $class, $base ) ) {
			return;
		}
		$path = SPOTTHEMES_MAPS_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $base ) ) ) . '.php';
		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

add_action( 'plugins_loaded', array( 'SpotThemes\\Maps\\Plugin', 'boot' ) );
register_activation_hook( __FILE__, array( 'SpotThemes\\Maps\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SpotThemes\\Maps\\Plugin', 'deactivate' ) );
