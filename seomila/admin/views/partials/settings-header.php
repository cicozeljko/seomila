<?php
/**
 * Settings page header adapter.
 *
 * @package SeoMila
 */

defined( 'ABSPATH' ) || exit;

if ( isset( $seomila_settings_header ) && is_array( $seomila_settings_header ) && ! isset( $seomila_app_header ) ) {
	$seomila_app_header = $seomila_settings_header;
}

include SEOMILA_DIR . 'admin/views/partials/app-header.php';
