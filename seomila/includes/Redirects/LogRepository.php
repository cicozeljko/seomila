<?php
/**
 * 404 log persistence.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Data access for grouped 404 request paths.
 *
 * Only the normalized path, a hash, hit count and first/last seen timestamps
 * are stored. No IP address, user agent, referrer or query string is recorded.
 */
final class LogRepository {

	/**
	 * Custom table suffix.
	 */
	private const TABLE = 'seomila_404_logs';

	/**
	 * Fully prefixed table name.
	 *
	 * @return string
	 */
	public static function tableName(): string {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Whether the 404 log table exists.
	 *
	 * @return bool
	 */
	public static function tableExists(): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Schema check; Query is prepared with $wpdb->prepare().
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return $found === $table;
	}

	/**
	 * Record one 404 hit for a normalized path.
	 *
	 * Uses an atomic upsert so concurrent requests increment the same row.
	 *
	 * @param string $path Normalized site-relative path.
	 * @return bool
	 */
	public function record( string $path ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( '' === $path || ! self::tableExists() ) {
			return false;
		}

		$table = self::tableName();
		$now   = self::now();
		$hash  = PathNormalizer::hash( $path );

		$sql = $wpdb->prepare(
			'INSERT INTO %i (url_hash, path, hits, first_seen_at, last_seen_at) VALUES (%s, %s, 1, %s, %s) ON DUPLICATE KEY UPDATE hits = hits + 1, path = VALUES(path), last_seen_at = VALUES(last_seen_at)',
			$table,
			$hash,
			$path,
			$now,
			$now
		);

		$suppress = $wpdb->suppress_errors( true );
		$result   = false;

		if ( is_string( $sql ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Upsert query prepared above.
			$result = $wpdb->query( $sql );
		}

		$wpdb->suppress_errors( $suppress );

		return false !== $result;
	}

	/**
	 * Query grouped 404 entries for the admin table.
	 *
	 * @param array<string, mixed> $args Search, order and pagination arguments.
	 * @return array{items: array<int, array<string, mixed>>, total: int}
	 */
	public function query( array $args = array() ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( ! self::tableExists() ) {
			return array(
				'items' => array(),
				'total' => 0,
			);
		}

		$table             = self::tableName();
		$per_page          = min( 200, max( 1, \SeoMila\Core\Value::int( ( $args['per_page'] ?? 50 ) ) ) );
		$page              = max( 1, \SeoMila\Core\Value::int( ( $args['page'] ?? 1 ) ) );
		$search            = trim( \SeoMila\Core\Value::string( ( $args['search'] ?? '' ) ) );
		$orderby_map       = array(
			'hits'         => 'hits',
			'last_seen_at' => 'last_seen_at',
			'path'         => 'path',
		);
		$orderby_raw       = \SeoMila\Core\Value::string( ( $args['orderby'] ?? 'hits' ) );
		$orderby_candidate = sanitize_sql_orderby( $orderby_map[ $orderby_raw ] ?? 'hits' );
		$orderby           = (string) ( false !== $orderby_candidate ? $orderby_candidate : 'hits' );
		$order_candidate   = sanitize_sql_orderby( 'asc' === strtolower( \SeoMila\Core\Value::string( ( $args['order'] ?? 'desc' ) ) ) ? 'ASC' : 'DESC' );
		$order             = (string) ( false !== $order_candidate ? $order_candidate : 'DESC' );
		$params            = array();

		if ( '' !== $search ) {
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$where_sql = implode(
			' AND ',
			array_filter(
				array(
					'1=1',
					'' !== $search ? 'path LIKE %s' : '',
				)
			)
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Where fragments are fixed; value is prepared.
		$count_prepared = $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE ' . $where_sql, array_merge( array( $table ), $params ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Count query prepared above.
		$total       = is_string( $count_prepared ) ? \SeoMila\Core\Value::int( $wpdb->get_var( $count_prepared ) ) : 0;
		$offset      = ( $page - 1 ) * $per_page;
		$list_params = array_merge( array( $table ), $params, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Where and order fragments are whitelisted; values are prepared.
		$list_prepared = $wpdb->prepare( 'SELECT * FROM %i WHERE ' . $where_sql . ' ORDER BY ' . $orderby . ' ' . $order . ', id ' . $order . ' LIMIT %d OFFSET %d', $list_params );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- List query prepared above.
		$rows = is_string( $list_prepared ) ? $wpdb->get_results( $list_prepared, 'ARRAY_A' ) : array();

		return array(
			'items' => self::hydrateRows( $rows ),
			'total' => $total,
		);
	}

	/**
	 * Find one log row by ID.
	 *
	 * @param int $id Log row ID.
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 || ! self::tableExists() ) {
			return null;
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared ID; Query is prepared with $wpdb->prepare().
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), 'ARRAY_A' );

		return is_array( $row ) ? self::hydrate( $row ) : null;
	}

	/**
	 * Delete one log row.
	 *
	 * @param int $id Log row ID.
	 * @return bool
	 */
	public function delete( int $id ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 || ! self::tableExists() ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; log rows can be removed at any time.
		return false !== $wpdb->delete( self::tableName(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Delete several log rows.
	 *
	 * @param int[] $ids Log row IDs.
	 * @return int Number of deleted rows.
	 */
	public function deleteMany( array $ids ): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( array() === $ids || ! self::tableExists() ) {
			return 0;
		}

		$table        = self::tableName();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the ID count; query is prepared.
		$query  = $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . $placeholders . ')', array_merge( array( $table ), $ids ) );
		$result = false;

		if ( is_string( $query ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared above.
			$result = $wpdb->query( $query );
		}

		return false === $result ? 0 : \SeoMila\Core\Value::int( $result );
	}

	/**
	 * Delete the log entry matching a normalized path (for example after a rule is saved).
	 *
	 * @param string $path Normalized path.
	 * @return bool
	 */
	public function deleteByPath( string $path ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( '' === $path || ! self::tableExists() ) {
			return false;
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table, prepared hash.
		$result = $wpdb->delete( $table, array( 'url_hash' => PathNormalizer::hash( $path ) ), array( '%s' ) );

		return false !== $result && $result > 0;
	}

	/**
	 * Delete every log row.
	 *
	 * @return int Number of deleted rows.
	 */
	public function clear(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( ! self::tableExists() ) {
			return 0;
		}

		$table = self::tableName();
		$query = $wpdb->prepare( 'DELETE FROM %i', $table );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Fixed table, explicit clear action; query is prepared.
		$result = is_string( $query ) ? $wpdb->query( $query ) : false;

		return false === $result ? 0 : \SeoMila\Core\Value::int( $result );
	}

	/**
	 * Number of grouped log rows.
	 *
	 * @return int
	 */
	public function count(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( ! self::tableExists() ) {
			return 0;
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table, no user input.
		return \SeoMila\Core\Value::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ) );
	}

	/**
	 * Sum of all hit counters.
	 *
	 * @return int
	 */
	public function sumHits(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( ! self::tableExists() ) {
			return 0;
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table, no user input.
		return \SeoMila\Core\Value::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(hits), 0) FROM %i', $table ) ) );
	}

	/**
	 * Apply retention and row limits. Oldest entries are removed first.
	 *
	 * @param int $retention_days Delete rows not seen for this many days.
	 * @param int $max_rows       Keep at most this many rows.
	 * @return int Number of removed rows.
	 */
	public function cleanup( int $retention_days, int $max_rows ): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( ! self::tableExists() ) {
			return 0;
		}

		$table          = self::tableName();
		$retention_days = max( 1, $retention_days );
		$max_rows       = max( 1, $max_rows );
		$cutoff         = gmdate( 'Y-m-d H:i:s', time() - ( $retention_days * DAY_IN_SECONDS ) );
		$removed        = 0;

		$delete_query = $wpdb->prepare( 'DELETE FROM %i WHERE last_seen_at < %s', $table, $cutoff );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared cutoff; Query is prepared with $wpdb->prepare().
		$deleted = is_string( $delete_query ) ? $wpdb->query( $delete_query ) : false;

		if ( false !== $deleted ) {
			$removed += \SeoMila\Core\Value::int( $deleted );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table, no user input.
		$remaining = \SeoMila\Core\Value::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ) );

		if ( $remaining > $max_rows ) {
			$overflow   = $remaining - $max_rows;
			$trim_query = $wpdb->prepare( 'DELETE FROM %i ORDER BY last_seen_at ASC, id ASC LIMIT %d', $table, $overflow );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared limit; Query is prepared with $wpdb->prepare().
			$trimmed = is_string( $trim_query ) ? $wpdb->query( $trim_query ) : false;

			if ( false !== $trimmed ) {
				$removed += \SeoMila\Core\Value::int( $trimmed );
			}
		}

		return $removed;
	}

	/**
	 * Hydrate a list of raw log rows.
	 *
	 * @param mixed $rows Raw database rows.
	 * @return array<int, array{
	 *     id: int,
	 *     url_hash: string,
	 *     path: string,
	 *     hits: int,
	 *     first_seen_at: string,
	 *     last_seen_at: string
	 * }>
	 */
	private static function hydrateRows( $rows ): array {
		$out = array();

		if ( ! is_array( $rows ) ) {
			return $out;
		}

		foreach ( $rows as $row ) {
			if ( is_array( $row ) ) {
				$out[] = self::hydrate( $row );
			}
		}

		return $out;
	}
	/**
	 * Convert a database row into a typed array.
	 *
	 * @param array<mixed> $row Raw row.
	 * @return array{
	 *     id: int,
	 *     url_hash: string,
	 *     path: string,
	 *     hits: int,
	 *     first_seen_at: string,
	 *     last_seen_at: string
	 * }
	 */
	public static function hydrate( array $row ): array {
		return array(
			'id'            => \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) ),
			'url_hash'      => \SeoMila\Core\Value::string( ( $row['url_hash'] ?? '' ) ),
			'path'          => \SeoMila\Core\Value::string( ( $row['path'] ?? '' ) ),
			'hits'          => \SeoMila\Core\Value::int( ( $row['hits'] ?? 0 ) ),
			'first_seen_at' => \SeoMila\Core\Value::string( ( $row['first_seen_at'] ?? '' ) ),
			'last_seen_at'  => \SeoMila\Core\Value::string( ( $row['last_seen_at'] ?? '' ) ),
		);
	}

	/**
	 * Current UTC timestamp in MySQL format.
	 *
	 * @return string
	 */
	private static function now(): string {
		return gmdate( 'Y-m-d H:i:s' );
	}
}
