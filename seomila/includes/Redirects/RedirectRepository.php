<?php
/**
 * Redirect rule persistence.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Data access for the SeoMila redirect rules table.
 *
 * Table names are derived from the WordPress table prefix and never from
 * request input. Every value is passed through $wpdb->prepare() or the
 * insert/update/delete helpers with explicit formats.
 */
final class RedirectRepository {

	/**
	 * Custom table suffix.
	 */
	private const TABLE = 'seomila_redirects';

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
	 * Whether the redirect table currently exists.
	 *
	 * @return bool
	 */
	public static function tableExists(): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching , WordPress.DB.PreparedSQL.NotPrepared -- Schema check.; query is prepared.
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return $found === $table;
	}

	/**
	 * Find one rule by ID.
	 *
	 * @param int $id Rule ID.
	 * @return array{
	 *     id: int,
	 *     source_path: string,
	 *     source_hash: string,
	 *     path_hash: string,
	 *     match_type: string,
	 *     source_query: string,
	 *     query_match: string,
	 *     target_url: string,
	 *     status_code: int,
	 *     query_mode: string,
	 *     append_path: int,
	 *     is_external: int,
	 *     is_active: int,
	 *     origin: string,
	 *     object_type: string,
	 *     object_id: int,
	 *     starts_at: string,
	 *     ends_at: string,
	 *     hits: int,
	 *     last_hit_at: string,
	 *     note: string,
	 *     created_at: string,
	 *     updated_at: string,
	 *     created_by: int
	 * }|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 ) {
			return null;
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared ID.; query is prepared.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ), 'ARRAY_A' );

		return is_array( $row ) ? self::hydrate( $row ) : null;
	}

	/**
	 * Find several rules by ID.
	 *
	 * @param int[] $ids Rule IDs.
	 * @return array<int, array<string, mixed>>
	 */
	public function findMany( array $ids ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( array() === $ids ) {
			return array();
		}

		$table        = self::tableName();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare , WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the ID count.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id IN (' . $placeholders . ') ORDER BY id ASC', array_merge( array( $table ), $ids ) ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * Find a rule by match type and source hash.
	 *
	 * @param string $match_type  Match type.
	 * @param string $source_hash Source hash.
	 * @return array<string, mixed>|null
	 */
	public function findBySource( string $match_type, string $source_hash ): ?array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( '' === $match_type || '' === $source_hash ) {
			return null;
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared values.; query is prepared.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE match_type = %s AND source_hash = %s LIMIT 1', $table, $match_type, $source_hash ), 'ARRAY_A' );

		return is_array( $row ) ? self::hydrate( $row ) : null;
	}

	/**
	 * Find auto-managed rules for a content object (post or term).
	 *
	 * @param string $object_type Object type (post or term).
	 * @param int    $object_id   Object ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function findByObject( string $object_type, int $object_id ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( '' === $object_type || $object_id <= 0 ) {
			return array();
		}

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared values.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE object_type = %s AND object_id = %d ORDER BY id ASC', $table, $object_type, $object_id ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * Find an active exact rule by source hash.
	 *
	 * @param string $source_hash Source hash.
	 * @return array<string, mixed>|null
	 */
	public function findActiveExact( string $source_hash ): ?array {
		$candidates = $this->findActiveExactCandidates( $source_hash );

		return array() !== $candidates ? $candidates[0] : null;
	}

	/**
	 * Find all active exact rules for a path hash inside their schedule window.
	 *
	 * Multiple rows may exist for the same path when they use different query
	 * conditions; callers choose the winning rule with Matcher::chooseRule().
	 *
	 * @param string $path_hash Source path hash.
	 * @return array<int, array<string, mixed>>
	 */
	public function findActiveExactCandidates( string $path_hash ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( '' === $path_hash ) {
			return array();
		}

		$table = self::tableName();
		$now   = self::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared values.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE match_type = \'exact\' AND path_hash = %s AND is_active = 1 AND (starts_at IS NULL OR starts_at <= %s) AND (ends_at IS NULL OR ends_at >= %s) ORDER BY id ASC', $table, $path_hash, $now, $now ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * Find active prefix rules matching candidate ancestor path hashes.
	 *
	 * @param string[] $hashes Path hashes of request path ancestors.
	 * @return array<int, array<string, mixed>>
	 */
	public function findActivePrefixes( array $hashes ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$hashes = array_values( array_unique( array_filter( array_map( 'strval', $hashes ) ) ) );

		if ( array() === $hashes ) {
			return array();
		}

		$table        = self::tableName();
		$placeholders = implode( ',', array_fill( 0, count( $hashes ), '%s' ) );
		$now          = self::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber , WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the hash count; schedule values are prepared.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE match_type = \'prefix\' AND is_active = 1 AND (starts_at IS NULL OR starts_at <= %s) AND (ends_at IS NULL OR ends_at >= %s) AND path_hash IN (' . $placeholders . ')', array_merge( array( $table, $now, $now ), $hashes ) ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * Find active regex rules that are inside their schedule window.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function findActiveRegex(): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		$now   = self::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared values.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE match_type = \'regex\' AND is_active = 1 AND (starts_at IS NULL OR starts_at <= %s) AND (ends_at IS NULL OR ends_at >= %s) ORDER BY id ASC', $table, $now, $now ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * All rules ordered by ID, used for export.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function all(): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, no user input.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $table ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * All active rules ordered by ID, used for diagnostics.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function allActive(): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, no user input.; query is prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE is_active = 1 ORDER BY id ASC', $table ), 'ARRAY_A' );

		return self::hydrateRows( $rows );
	}

	/**
	 * Query rules for the admin list table.
	 *
	 * @param array<string, mixed> $args Filter, search, order and pagination arguments.
	 * @return array{items: array<int, array<string, mixed>>, total: int}
	 */
	public function query( array $args = array() ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table             = self::tableName();
		$per_page          = min( 200, max( 1, \SeoMila\Core\Value::int( ( $args['per_page'] ?? 50 ) ) ) );
		$page              = max( 1, \SeoMila\Core\Value::int( ( $args['page'] ?? 1 ) ) );
		$status            = \SeoMila\Core\Value::string( ( $args['active'] ?? 'all' ) );
		$match_type        = \SeoMila\Core\Value::string( ( $args['match_type'] ?? 'all' ) );
		$status_code       = \SeoMila\Core\Value::int( ( $args['status_code'] ?? 0 ) );
		$search            = trim( \SeoMila\Core\Value::string( ( $args['search'] ?? '' ) ) );
		$orderby_map       = array(
			'id'          => 'id',
			'source_path' => 'source_path',
			'status_code' => 'status_code',
			'is_active'   => 'is_active',
			'hits'        => 'hits',
			'last_hit_at' => 'last_hit_at',
			'updated_at'  => 'updated_at',
		);
		$orderby_raw       = \SeoMila\Core\Value::string( ( $args['orderby'] ?? 'id' ) );
		$orderby_candidate = sanitize_sql_orderby( $orderby_map[ $orderby_raw ] ?? 'id' );
		$orderby           = (string) ( false !== $orderby_candidate ? $orderby_candidate : 'id' );
		$order_candidate   = sanitize_sql_orderby( 'asc' === strtolower( \SeoMila\Core\Value::string( ( $args['order'] ?? 'desc' ) ) ) ? 'ASC' : 'DESC' );
		$order             = (string) ( false !== $order_candidate ? $order_candidate : 'DESC' );
		$params            = array();
		$now               = self::now();

		if ( 'active' === $status ) {
			$params[] = 1;
		} elseif ( 'inactive' === $status ) {
			$params[] = 0;
		} elseif ( 'scheduled' === $status || 'expired' === $status ) {
			$params[] = $now;
		}

		if ( in_array( $match_type, RuleValidator::MATCH_TYPES, true ) ) {
			$params[] = $match_type;
		}

		if ( in_array( $status_code, RuleValidator::STATUS_CODES, true ) ) {
			$params[] = $status_code;
		}

		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode(
			' AND ',
			array_filter(
				array(
					'1=1',
					( 'active' === $status || 'inactive' === $status ) ? 'is_active = %d' : '',
					'scheduled' === $status ? 'is_active = 1 AND starts_at IS NOT NULL AND starts_at > %s' : '',
					'expired' === $status ? 'is_active = 1 AND ends_at IS NOT NULL AND ends_at < %s' : '',
					in_array( $match_type, RuleValidator::MATCH_TYPES, true ) ? 'match_type = %s' : '',
					in_array( $status_code, RuleValidator::STATUS_CODES, true ) ? 'status_code = %d' : '',
					'' !== $search ? '(source_path LIKE %s OR source_query LIKE %s OR target_url LIKE %s OR note LIKE %s)' : '',
				)
			)
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Where fragments are fixed, values are prepared below.
		$count_prepared = $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE ' . $where_sql, array_merge( array( $table ), $params ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Count query prepared above.
		$total       = is_string( $count_prepared ) ? \SeoMila\Core\Value::int( $wpdb->get_var( $count_prepared ) ) : 0;
		$offset      = ( $page - 1 ) * $per_page;
		$list_params = array_merge( array( $table ), $params, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Where and order fragments are whitelisted, values are prepared.
		$list_prepared = $wpdb->prepare( 'SELECT * FROM %i WHERE ' . $where_sql . ' ORDER BY ' . $orderby . ' ' . $order . ', id ' . $order . ' LIMIT %d OFFSET %d', $list_params );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- List query prepared above.
		$rows = is_string( $list_prepared ) ? $wpdb->get_results( $list_prepared, 'ARRAY_A' ) : array();

		return array(
			'items' => self::hydrateRows( $rows ),
			'total' => $total,
		);
	}

	/**
	 * Total number of rules.
	 *
	 * @return int
	 */
	public function count(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, no user input.; query is prepared.
		return \SeoMila\Core\Value::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ) );
	}

	/**
	 * Sum of all rule hit counters.
	 *
	 * @return int
	 */
	public function sumHits(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, no user input.; query is prepared.
		return \SeoMila\Core\Value::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(hits), 0) FROM %i', $table ) ) );
	}

	/**
	 * Number of currently effective active rules.
	 *
	 * @return int
	 */
	public function countActive(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$table = self::tableName();
		$now   = self::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared timestamp.; query is prepared.
		return \SeoMila\Core\Value::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= %s) AND (ends_at IS NULL OR ends_at >= %s)', $table, $now, $now ) ) );
	}

	/**
	 * Insert a normalized rule.
	 *
	 * @param array<mixed> $rule    Normalized rule.
	 * @param int          $user_id Creating user ID.
	 * @return int|\WP_Error Insert ID or error.
	 */
	public function insert( array $rule, int $user_id = 0 ) {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$now               = self::now();
		$row               = self::rowData( $rule );
		$row['created_at'] = $now;
		$row['updated_at'] = $now;
		$row['created_by'] = $user_id;
		$formats           = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; writes are authoritative and read on later requests.
		$inserted = $wpdb->insert( self::tableName(), $row, $formats );

		if ( false === $inserted ) {
			$message = strtolower( \SeoMila\Core\Value::string( $wpdb->last_error ) );

			if ( str_contains( $message, 'duplicate' ) ) {
				return new \WP_Error( 'seomila_redirect_duplicate', __( 'A redirect rule for this source and match type already exists.', 'seomila' ) );
			}

			return new \WP_Error( 'seomila_redirect_db_error', __( 'The redirect rule could not be saved because of a database error.', 'seomila' ) );
		}

		return \SeoMila\Core\Value::int( $wpdb->insert_id );
	}

	/**
	 * Update a normalized rule.
	 *
	 * @param int          $id   Rule ID.
	 * @param array<mixed> $rule Normalized rule.
	 * @return true|\WP_Error
	 */
	public function update( int $id, array $rule ) {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 ) {
			return new \WP_Error( 'seomila_redirect_not_found', __( 'The redirect rule could not be found.', 'seomila' ) );
		}

		$row               = self::rowData( $rule );
		$row['updated_at'] = self::now();
		$formats           = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; writes are authoritative and read on later requests.
		$updated = $wpdb->update( self::tableName(), $row, array( 'id' => $id ), $formats, array( '%d' ) );

		if ( false === $updated ) {
			$message = strtolower( \SeoMila\Core\Value::string( $wpdb->last_error ) );

			if ( str_contains( $message, 'duplicate' ) ) {
				return new \WP_Error( 'seomila_redirect_duplicate', __( 'A redirect rule for this source and match type already exists.', 'seomila' ) );
			}

			return new \WP_Error( 'seomila_redirect_db_error', __( 'The redirect rule could not be saved because of a database error.', 'seomila' ) );
		}

		return true;
	}

	/**
	 * Delete a rule.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public function delete( int $id ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; writes are authoritative and read on later requests.
		return false !== $wpdb->delete( self::tableName(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Activate or deactivate one rule.
	 *
	 * @param int  $id     Rule ID.
	 * @param bool $active Target state.
	 * @return bool
	 */
	public function setActive( int $id, bool $active ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin table; writes are authoritative and read on later requests.
		$updated = $wpdb->update(
			self::tableName(),
			array(
				'is_active'  => $active ? 1 : 0,
				'updated_at' => self::now(),
			),
			array( 'id' => $id ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Apply a bulk action to several rules.
	 *
	 * @param string $action One of activate, deactivate, delete.
	 * @param int[]  $ids    Rule IDs.
	 * @return int Number of affected rows.
	 */
	public function bulk( string $action, array $ids ): int {
		// Supported actions: activate, deactivate, delete, reset_hits.
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( array() === $ids ) {
			return 0;
		}

		$table        = self::tableName();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$result       = false;

		if ( 'delete' === $action ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the ID count; query is prepared.
			$query = $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . $placeholders . ')', array_merge( array( $table ), $ids ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Delete query prepared above.
			$result = is_string( $query ) ? $wpdb->query( $query ) : false;
		} elseif ( 'reset_hits' === $action ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from the ID count; query is prepared.
			$query = $wpdb->prepare( 'UPDATE %i SET hits = 0, last_hit_at = NULL WHERE id IN (' . $placeholders . ')', array_merge( array( $table ), $ids ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Update query prepared above.
			$result = is_string( $query ) ? $wpdb->query( $query ) : false;
		} elseif ( 'activate' === $action || 'deactivate' === $action ) {
			$active = 'activate' === $action ? 1 : 0;
			$params = array_merge( array( $table, $active, self::now() ), $ids );
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- SQL uses fixed fragments and generated placeholders from the ID count.
			$prepared = $wpdb->prepare( 'UPDATE %i SET is_active = %d, updated_at = %s WHERE id IN (' . $placeholders . ')', $params );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Update query prepared above.
			$result = is_string( $prepared ) ? $wpdb->query( $prepared ) : false;
		} else {
			return 0;
		}

		return false === $result ? 0 : \SeoMila\Core\Value::int( $result );
	}

	/**
	 * Increment the hit counter for a rule and store the last hit UTC timestamp.
	 *
	 * Only aggregate counts are stored; no visitor or request data is saved.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public function recordHit( int $id ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( $id <= 0 ) {
			return false;
		}

		$table = self::tableName();
		$query = $wpdb->prepare( 'UPDATE %i SET hits = hits + 1, last_hit_at = %s WHERE id = %d', $table, self::now(), $id );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared , WordPress.DB.PreparedSQL.NotPrepared -- Custom table, prepared values.; query is prepared.
		$result = is_string( $query ) ? $wpdb->query( $query ) : false;

		return false !== $result && $result > 0;
	}

	/**
	 * Convert a database row into a typed rule array.
	 *
	 * @param array<mixed> $row Raw row.
	 * @return array{
	 *     id: int,
	 *     source_path: string,
	 *     source_hash: string,
	 *     path_hash: string,
	 *     match_type: string,
	 *     source_query: string,
	 *     query_match: string,
	 *     target_url: string,
	 *     status_code: int,
	 *     query_mode: string,
	 *     append_path: int,
	 *     is_external: int,
	 *     is_active: int,
	 *     origin: string,
	 *     object_type: string,
	 *     object_id: int,
	 *     starts_at: string,
	 *     ends_at: string,
	 *     hits: int,
	 *     last_hit_at: string,
	 *     note: string,
	 *     created_at: string,
	 *     updated_at: string,
	 *     created_by: int
	 * }
	 */
	public static function hydrate( array $row ): array {
		return array(
			'id'           => \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) ),
			'source_path'  => \SeoMila\Core\Value::string( ( $row['source_path'] ?? '' ) ),
			'source_hash'  => \SeoMila\Core\Value::string( ( $row['source_hash'] ?? '' ) ),
			'path_hash'    => \SeoMila\Core\Value::string( ( $row['path_hash'] ?? '' ) ),
			'match_type'   => \SeoMila\Core\Value::string( ( $row['match_type'] ?? 'exact' ) ),
			'source_query' => \SeoMila\Core\Value::string( ( $row['source_query'] ?? '' ) ),
			'query_match'  => \SeoMila\Core\Value::string( ( $row['query_match'] ?? 'any' ) ),
			'target_url'   => \SeoMila\Core\Value::string( ( $row['target_url'] ?? '' ) ),
			'status_code'  => \SeoMila\Core\Value::int( ( $row['status_code'] ?? 301 ) ),
			'query_mode'   => \SeoMila\Core\Value::string( ( $row['query_mode'] ?? 'preserve' ) ),
			'append_path'  => \SeoMila\Core\Value::int( ( $row['append_path'] ?? 0 ) ),
			'is_external'  => \SeoMila\Core\Value::int( ( $row['is_external'] ?? 0 ) ),
			'is_active'    => \SeoMila\Core\Value::int( ( $row['is_active'] ?? 1 ) ),
			'origin'       => \SeoMila\Core\Value::string( ( $row['origin'] ?? 'manual' ) ),
			'object_type'  => \SeoMila\Core\Value::string( ( $row['object_type'] ?? '' ) ),
			'object_id'    => \SeoMila\Core\Value::int( ( $row['object_id'] ?? 0 ) ),
			'starts_at'    => \SeoMila\Core\Value::string( ( $row['starts_at'] ?? '' ) ),
			'ends_at'      => \SeoMila\Core\Value::string( ( $row['ends_at'] ?? '' ) ),
			'hits'         => \SeoMila\Core\Value::int( ( $row['hits'] ?? 0 ) ),
			'last_hit_at'  => \SeoMila\Core\Value::string( ( $row['last_hit_at'] ?? '' ) ),
			'note'         => \SeoMila\Core\Value::string( ( $row['note'] ?? '' ) ),
			'created_at'   => \SeoMila\Core\Value::string( ( $row['created_at'] ?? '' ) ),
			'updated_at'   => \SeoMila\Core\Value::string( ( $row['updated_at'] ?? '' ) ),
			'created_by'   => \SeoMila\Core\Value::int( ( $row['created_by'] ?? 0 ) ),
		);
	}

	/**
	 * Hydrate a list of raw database rows.
	 *
	 * @param mixed $rows Raw rows from $wpdb.
	 * @return array<int, array{
	 *     id: int, source_path: string, source_hash: string, path_hash: string, match_type: string,
	 *     source_query: string, query_match: string, target_url: string, status_code: int, query_mode: string,
	 *     append_path: int, is_external: int, is_active: int, origin: string, object_type: string,
	 *     object_id: int, starts_at: string, ends_at: string, hits: int, last_hit_at: string, note: string,
	 *     created_at: string, updated_at: string, created_by: int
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
	 * Build the writable row payload from a normalized rule.
	 *
	 * @param array<mixed> $rule Normalized rule.
	 * @return array<string, mixed>
	 */
	private static function rowData( array $rule ): array {
		$match_type = \SeoMila\Core\Value::string( ( $rule['match_type'] ?? 'exact' ) );
		$source     = \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) );
		$path_hash  = \SeoMila\Core\Value::string( ( $rule['path_hash'] ?? '' ) );

		if ( '' === $path_hash && '' !== $source ) {
			$path_hash = 'regex' === $match_type ? PathNormalizer::hash( 'regex:' . $source ) : PathNormalizer::hash( $source );
		}

		$query_match = \SeoMila\Core\Value::string( ( $rule['query_match'] ?? 'any' ) );
		$query_match = in_array( $query_match, RuleValidator::QUERY_MATCH_MODES, true ) ? $query_match : 'any';
		$source_hash = \SeoMila\Core\Value::string( ( $rule['source_hash'] ?? '' ) );

		if ( '' === $source_hash ) {
			$source_hash = $path_hash;
		}

		return array(
			'source_path'  => $source,
			'source_hash'  => $source_hash,
			'path_hash'    => $path_hash,
			'match_type'   => $match_type,
			'source_query' => 'any' === $query_match ? '' : \SeoMila\Core\Value::string( ( $rule['source_query'] ?? '' ) ),
			'query_match'  => $query_match,
			'target_url'   => \SeoMila\Core\Value::string( ( $rule['target_url'] ?? '' ) ),
			'status_code'  => \SeoMila\Core\Value::int( ( $rule['status_code'] ?? 301 ) ),
			'query_mode'   => \SeoMila\Core\Value::string( ( $rule['query_mode'] ?? 'preserve' ) ),
			'append_path'  => empty( $rule['append_path'] ) ? 0 : 1,
			'is_external'  => empty( $rule['is_external'] ) ? 0 : 1,
			'is_active'    => empty( $rule['is_active'] ) ? 0 : 1,
			'origin'       => \SeoMila\Core\Value::string( ( $rule['origin'] ?? 'manual' ) ),
			'object_type'  => sanitize_key( \SeoMila\Core\Value::string( ( $rule['object_type'] ?? '' ) ) ),
			'object_id'    => \SeoMila\Core\Value::absint( ( $rule['object_id'] ?? 0 ) ),
			'starts_at'    => self::nullableDate( \SeoMila\Core\Value::string( ( $rule['starts_at'] ?? '' ) ) ),
			'ends_at'      => self::nullableDate( \SeoMila\Core\Value::string( ( $rule['ends_at'] ?? '' ) ) ),
			'note'         => \SeoMila\Core\Value::string( ( $rule['note'] ?? '' ) ),
		);
	}

	/**
	 * Convert an empty schedule string to NULL for a nullable datetime column.
	 *
	 * @param string $value UTC datetime or empty string.
	 * @return string|null
	 */
	private static function nullableDate( string $value ): ?string {
		$value = trim( $value );

		return '' === $value ? null : $value;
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
