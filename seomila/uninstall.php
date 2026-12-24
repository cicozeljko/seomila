<?php
/**
 * Uninstall SeoMila.
 *
 * Settings, post metadata and term metadata are preserved by default. Only when
 * the administrator turned off "Keep settings and metadata when SeoMila is
 * deactivated or uninstalled" does this file delete SeoMila-owned data. Nothing
 * else is touched.
 *
 * @package SeoMila
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/Core/DataCleanup.php';

wp_clear_scheduled_hook( 'seomila_redirects_cleanup_404' );

$seomila_settings = get_option( 'seomila_settings', array() );

if ( ! is_array( $seomila_settings ) ) {
	$seomila_settings = array();
}

$seomila_preserve = array_key_exists( 'preserve_data_on_uninstall', $seomila_settings )
	? (bool) $seomila_settings['preserve_data_on_uninstall']
	: true;

if ( $seomila_preserve ) {
	return;
}

\SeoMila\Core\DataCleanup::run();
