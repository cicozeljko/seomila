<?php
/**
 * Plugin Name:       SeoMila
 * Plugin URI:        https://artcentar.org/
 * Description:       Lightweight, independent SEO plugin: SEO metadata, social tags, structured data, native sitemap integration, local content analysis and redirects.
 * Version:           0.7.0
 * Requires at least: 7.0
 * Requires PHP:      8.0
 * Author:            Cico Zeljko
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       seomila
 * Domain Path:       /languages
 *
 * @package SeoMila
 */

namespace SeoMila;

defined( 'ABSPATH' ) || exit;

define( 'SEOMILA_VERSION', '0.7.0' );
define( 'SEOMILA_FILE', __FILE__ );
define( 'SEOMILA_DIR', plugin_dir_path( __FILE__ ) );
define( 'SEOMILA_URL', plugin_dir_url( __FILE__ ) );
define( 'SEOMILA_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoload SeoMila\* classes from the includes directory.
 *
 * The plugin must run without Composer, so a small PSR-4 style autoloader is
 * registered here instead of relying on a generated class map.
 *
 * @param string $class_name Fully qualified class name.
 * @return void
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'SeoMila\\';

		if ( 0 !== strncmp( $class_name, $prefix, strlen( $prefix ) ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );

		if ( 1 !== preg_match( '/^[A-Za-z0-9_\\\\]+$/', $relative ) ) {
			return;
		}

		$path = SEOMILA_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

register_activation_hook( __FILE__, array( Core\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Core\Plugin::class, 'deactivate' ) );

if ( did_action( 'plugins_loaded' ) ) {
	Core\Plugin::instance()->boot();
} else {
	add_action(
		'plugins_loaded',
		static function () {
			Core\Plugin::instance()->boot();
		}
	);
}
/**
 * Update manager for the plugin. This is a custom implementation that checks for updates from a GitHub repository.
 */
require_once plugin_dir_path( __FILE__ ) . 'admin/views/update/update-mila.php';
