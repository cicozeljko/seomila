<?php
/**
 * SeoMila data cleanup.
 *
 * @package SeoMila
 */

namespace SeoMila\Core;

use SeoMila\Redirects\Installer as RedirectInstaller;
use SeoMila\Redirects\LogCleanup as RedirectLogCleanup;

defined( 'ABSPATH' ) || exit;

/**
 * Removes SeoMila-owned options, metadata and transients.
 *
 * Shared by uninstall.php and plugin deactivation when the administrator has
 * explicitly turned off data retention. Only SeoMila-owned data is removed.
 */
final class DataCleanup {

	/**
	 * Remove SeoMila-owned data and nothing else.
	 *
	 * @return void
	 */
	public static function run(): void {
		delete_option( 'seomila_settings' );
		delete_option( 'seomila_ai_settings' );
		delete_option( 'seomila_ai_llms' );
		delete_option( 'seomila_ai_visibility' );
		delete_option( 'seomila_ai_recommendation_status' );
		delete_option( 'seomila_redirect_settings' );

		// Stop redirect log cleanup and drop stored rewrite rules so the removed llms.txt route does not linger.
		RedirectLogCleanup::unschedule();
		delete_option( 'rewrite_rules' );

		// Remove the redirect rules/log tables and their schema option.
		RedirectInstaller::uninstall();

		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		// Remove cached results stored as transients with the SeoMila AI or redirect prefix.
		// Delete through the options API so cached option values are invalidated too.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- One-time uninstall cleanup of SeoMila transients; query is prepared.
		$transient_options = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_seomila_ai_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_seomila_ai_' ) . '%',
				$wpdb->esc_like( '_transient_seomila_redirect_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_seomila_redirect_' ) . '%'
			)
		);
		$transients        = array();

		foreach ( is_array( $transient_options ) ? $transient_options : array() as $transient_option ) {
			$transient_name = Value::string( preg_replace( '/^_transient_(?:timeout_)?/', '', Value::string( $transient_option ) ) );

			if ( '' !== $transient_name ) {
				$transients[ $transient_name ] = true;
			}
		}

		foreach ( array_keys( $transients ) as $transient_name ) {
			delete_transient( (string) $transient_name );
		}

		// Clear known SeoMila transients even when an external object cache is used.
		delete_transient( 'seomila_ai_crawl' );
		delete_transient( 'seomila_ai_llms_probe' );

		// Remove only the SeoMila post metadata keys.
		$meta_keys    = array(
			'_seomila_title',
			'_seomila_description',
			'_seomila_focus_keyword',
			'_seomila_canonical',
			'_seomila_robots_index',
			'_seomila_robots_follow',
			'_seomila_social_image',
			'_seomila_social_title',
			'_seomila_social_description',
		);
		$placeholders = implode( ', ', array_fill( 0, count( $meta_keys ), '%s' ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the fixed key list; query is prepared.
		$postmeta_query = $wpdb->prepare( 'DELETE FROM %i WHERE meta_key IN ( ' . $placeholders . ' )', array_merge( array( $wpdb->postmeta ), $meta_keys ) );

		if ( is_string( $postmeta_query ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall cleanup deletes only SeoMila-owned metadata; query is prepared.
			$wpdb->query( $postmeta_query );
		}

		// Remove only the SeoMila term metadata keys.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the fixed key list; query is prepared.
		$termmeta_query = $wpdb->prepare( 'DELETE FROM %i WHERE meta_key IN ( ' . $placeholders . ' )', array_merge( array( $wpdb->termmeta ), $meta_keys ) );

		if ( is_string( $termmeta_query ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Uninstall cleanup deletes only SeoMila-owned metadata; query is prepared.
			$wpdb->query( $termmeta_query );
		}
	}
}
