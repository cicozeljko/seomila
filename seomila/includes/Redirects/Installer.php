<?php
/**
 * Redirect table installation and removal.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades the redirect rules and 404 log tables through dbDelta().
 */
final class Installer {

	/**
	 * Schema version option.
	 */
	public const OPTION = 'seomila_redirect_db_version';

	/**
	 * Current schema version.
	 */
	public const DB_VERSION = '1.3.0';

	/**
	 * Whether the schema version option matches the current schema.
	 *
	 * The option is set only after the table was verified to exist.
	 *
	 * @return bool
	 */
	public static function isInstalled(): bool {
		return get_option( self::OPTION ) === self::DB_VERSION;
	}

	/**
	 * Install or upgrade the redirect table.
	 *
	 * Safe to call repeatedly; dbDelta() compares the existing schema.
	 *
	 * @return bool True when the table exists after installation.
	 */
	public static function install(): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( ! function_exists( 'dbDelta' ) ) {
			$upgrade_file = realpath( ABSPATH . 'wp-admin/includes/upgrade.php' );

			if ( is_string( $upgrade_file ) ) {
				require_once $upgrade_file;
			}
		}

		if ( ! function_exists( 'dbDelta' ) ) {
			return false;
		}

		$table           = RedirectRepository::tableName();
		$logs_table      = LogRepository::tableName();
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source_path varchar(1024) NOT NULL,
			source_hash char(64) NOT NULL,
			path_hash char(64) NOT NULL DEFAULT '',
			match_type varchar(20) NOT NULL DEFAULT 'exact',
			source_query varchar(1024) NOT NULL DEFAULT '',
			query_match varchar(20) NOT NULL DEFAULT 'any',
			target_url varchar(2048) NOT NULL DEFAULT '',
			status_code smallint(5) unsigned NOT NULL DEFAULT 301,
			query_mode varchar(20) NOT NULL DEFAULT 'preserve',
			append_path tinyint(1) unsigned NOT NULL DEFAULT 0,
			is_external tinyint(1) unsigned NOT NULL DEFAULT 0,
			is_active tinyint(1) unsigned NOT NULL DEFAULT 1,
			origin varchar(20) NOT NULL DEFAULT 'manual',
			object_type varchar(32) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			starts_at datetime DEFAULT NULL,
			ends_at datetime DEFAULT NULL,
			hits bigint(20) unsigned NOT NULL DEFAULT 0,
			last_hit_at datetime DEFAULT NULL,
			note varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY source_match (match_type,source_hash),
			KEY active_lookup (is_active,match_type,source_hash),
			KEY path_lookup (is_active,match_type,path_hash),
			KEY schedule_lookup (is_active,starts_at,ends_at),
			KEY object_lookup (object_type,object_id),
			KEY hits (hits)
		) {$charset_collate};";
		$logs_sql        = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url_hash char(64) NOT NULL,
			path varchar(1024) NOT NULL,
			hits bigint(20) unsigned NOT NULL DEFAULT 1,
			first_seen_at datetime NOT NULL,
			last_seen_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash),
			KEY last_seen (last_seen_at),
			KEY hits (hits)
		) {$charset_collate};";

		dbDelta( $sql );
		dbDelta( $logs_sql );

		if ( ! RedirectRepository::tableExists() || ! LogRepository::tableExists() ) {
			return false;
		}

		// Backfill path lookup hashes for rows created before schema 1.3.0.
		// Earlier releases stored source_hash = hash(path) or hash('regex:' . pattern).
		$backfill_query = $wpdb->prepare( 'UPDATE %i SET path_hash = source_hash WHERE path_hash = %s', $table, '' );

		if ( is_string( $backfill_query ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Fixed plugin table, schema upgrade backfill; query is prepared.
			$wpdb->query( $backfill_query );
		}

		update_option( self::OPTION, self::DB_VERSION, true );

		return true;
	}

	/**
	 * Install the table when the stored schema version is missing or stale.
	 *
	 * Runs on init. The autoloaded option check is a single in-memory read on
	 * normal requests; dbDelta only runs after activation or an update.
	 *
	 * @return void
	 */
	public static function maybeInstall(): void {
		if ( self::isInstalled() ) {
			return;
		}

		self::install();
	}

	/**
	 * Remove the redirect rules table, 404 log table and schema option.
	 *
	 * @return void
	 */
	public static function uninstall(): void {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table      = RedirectRepository::tableName();
		$logs_table = LogRepository::tableName();
		$drop_table = $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table );
		$drop_logs  = $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $logs_table );

		if ( is_string( $drop_table ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Fixed plugin table names; destructive cleanup only when retention is disabled; query is prepared.
			$wpdb->query( $drop_table );
		}

		if ( is_string( $drop_logs ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Fixed plugin table names; destructive cleanup only when retention is disabled; query is prepared.
			$wpdb->query( $drop_logs );
		}
		delete_option( self::OPTION );
	}
}
