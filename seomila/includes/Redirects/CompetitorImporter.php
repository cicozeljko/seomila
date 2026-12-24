<?php
/**
 * Read-only import of redirect rules from supported third-party managers.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Reads rules from supported competitor plugins and converts them to SeoMila
 * import rows. Source data is never modified or deleted.
 */
final class CompetitorImporter {

	/**
	 * Supported providers and their translated labels.
	 *
	 * @return array<string, string>
	 */
	public static function supported(): array {
		return array(
			'redirection'  => __( 'Redirection', 'seomila' ),
			'rankmath'     => __( 'Rank Math', 'seomila' ),
			'yoast'        => __( 'Yoast SEO Premium', 'seomila' ),
			'seopress'     => __( 'SEOPress PRO', 'seomila' ),
			'aioseo'       => __( 'All in One SEO', 'seomila' ),
			'simple301'    => __( 'Simple 301 Redirects', 'seomila' ),
			'saferedirect' => __( 'Safe Redirect Manager', 'seomila' ),
			'eps301'       => __( 'EPS 301 Redirects', 'seomila' ),
			'quickppr'     => __( 'Quick Page/Post Redirect', 'seomila' ),
			'prettylinks'  => __( 'Pretty Links', 'seomila' ),
			'slimseo'      => __( 'Slim SEO', 'seomila' ),
			'redirect404'  => __( '404 to 301', 'seomila' ),
		);
	}

	/**
	 * Detect available supported providers that contain importable rules.
	 *
	 * @return array<string, array{label: string, count: int}>
	 */
	public static function detect(): array {
		$found = array();

		foreach ( self::supported() as $provider => $label ) {
			$count = 0;

			if ( 'yoast' === $provider ) {
				$count = count( self::yoastEntries() );
			} elseif ( 'seopress' === $provider ) {
				$count = self::seopressCount();
			} elseif ( 'simple301' === $provider ) {
				$count = count( self::optionArray( '301_redirects' ) );
			} elseif ( 'slimseo' === $provider ) {
				$count = count( self::optionArray( 'ss_redirects' ) );
			} elseif ( 'quickppr' === $provider ) {
				$count = self::quickpprCount();
			} elseif ( 'saferedirect' === $provider ) {
				$count = self::postTypeCount( 'redirect_rule' );
			} else {
				$table = self::tableName( $provider );

				if ( null !== $table && self::tableExists( $table ) ) {
					$count = self::rowCount( $table );
				}
			}

			if ( $count > 0 ) {
				$found[ $provider ] = array(
					'label' => $label,
					'count' => $count,
				);
			}
		}

		return $found;
	}

	/**
	 * Read import rows from a supported provider.
	 *
	 * @param string $provider Provider key.
	 * @return array{rows: array<int, array{row: int, data: array<string, string>}>, skipped: int, label: string}|\WP_Error
	 */
	public static function rows( string $provider ) {
		$providers = self::supported();

		if ( ! isset( $providers[ $provider ] ) ) {
			return new \WP_Error( 'seomila_redirect_source_unknown', __( 'This redirect source is not supported.', 'seomila' ) );
		}

		$label = $providers[ $provider ];

		if ( 'yoast' === $provider ) {
			$result = self::readYoast();
		} elseif ( 'seopress' === $provider ) {
			$result = self::readSeopress();
		} elseif ( 'simple301' === $provider ) {
			$result = self::readSimple301();
		} elseif ( 'slimseo' === $provider ) {
			$result = self::readSlimSeo();
		} elseif ( 'quickppr' === $provider ) {
			$result = self::readQuickPpr();
		} elseif ( 'saferedirect' === $provider ) {
			$result = self::readSafeRedirect();
		} else {
			$table = self::tableName( $provider );

			if ( null === $table || ! self::tableExists( $table ) ) {
				return new \WP_Error( 'seomila_redirect_source_missing', __( 'No redirect rules were found for this source.', 'seomila' ) );
			}

			$result = self::readTable( $provider, $table );
		}

		if ( array() === $result['items'] ) {
			return new \WP_Error( 'seomila_redirect_source_empty', __( 'No importable redirect rules were found for this source. Unsupported rule types were skipped.', 'seomila' ) );
		}

		$rows = array();

		foreach ( $result['items'] as $index => $data ) {
			$rows[] = array(
				'row'  => $index + 1,
				'data' => $data,
			);
		}

		return array(
			'rows'    => $rows,
			'skipped' => \SeoMila\Core\Value::int( $result['skipped'] ),
			'label'   => $label,
		);
	}

	/**
	 * Read rows from a database table provider and convert them.
	 *
	 * @param string $provider Provider key.
	 * @param string $table    Prefixed table name.
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readTable( string $provider, string $table ): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$limit = Importer::MAX_ROWS;
		$query = $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC LIMIT %d', $table, $limit );

		if ( ! is_string( $query ) ) {
			return array(
				'items'   => array(),
				'skipped' => 0,
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Fixed plugin table name derived from $wpdb->prefix; query is prepared.
		$raw_rows = $wpdb->get_results( $query, 'ARRAY_A' );

		if ( ! is_array( $raw_rows ) || array() === $raw_rows ) {
			return array(
				'items'   => array(),
				'skipped' => 0,
			);
		}

		$columns = array();

		if ( 'aioseo' === $provider ) {
			$describe = $wpdb->prepare( 'DESCRIBE %i', $table );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Schema introspection for a fixed plugin table; query is prepared.
			$columns = is_string( $describe ) ? array_flip( \SeoMila\Core\Value::strings( $wpdb->get_col( $describe ) ) ) : array();
		}

		$items   = array();
		$skipped = max( 0, self::rowCount( $table ) - count( $raw_rows ) );

		foreach ( $raw_rows as $raw ) {
			if ( 'redirection' === $provider ) {
				$converted = self::convertRedirection( $raw );
			} elseif ( 'rankmath' === $provider ) {
				$converted = self::convertRankMath( $raw );
			} elseif ( 'eps301' === $provider ) {
				$converted = self::convertEps301( $raw );
			} elseif ( 'prettylinks' === $provider ) {
				$converted = self::convertPrettyLinks( $raw );
			} elseif ( 'redirect404' === $provider ) {
				$converted = self::convert404To301( $raw );
			} else {
				$converted = self::convertAioseo( $raw, $columns );
			}

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			foreach ( $converted as $data ) {
				if ( count( $items ) >= Importer::MAX_ROWS ) {
					++$skipped;
					continue;
				}

				$items[] = $data;
			}
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Convert one Redirection item row into SeoMila import rows.
	 *
	 * @param array<mixed> $row Redirection row.
	 * @return array<int, array<string, string>>
	 */
	private static function convertRedirection( array $row ): array {
		$source = trim( \SeoMila\Core\Value::string( ( $row['url'] ?? '' ) ) );

		if ( '' === $source ) {
			return array();
		}

		$is_regex = ! empty( $row['regex'] ) || 'regex' === \SeoMila\Core\Value::string( ( $row['match_type'] ?? '' ) );
		$action   = strtolower( \SeoMila\Core\Value::string( ( $row['action_type'] ?? 'url' ) ) );

		if ( ! in_array( $action, array( 'url', 'error' ), true ) ) {
			return array();
		}

		$code       = \SeoMila\Core\Value::int( ( $row['action_code'] ?? 0 ) );
		$status_raw = $code > 0 ? $code : \SeoMila\Core\Value::int( ( $row['status_code'] ?? 301 ) );

		if ( 'error' === $action ) {
			if ( ! RuleValidator::isNoTargetStatus( $status_raw ) ) {
				return array();
			}

			$target = '';
		} else {
			if ( ! in_array( $status_raw, RuleValidator::STATUS_CODES, true ) ) {
				if ( in_array( $status_raw, array( 404, 0 ), true ) ) {
					return array();
				}

				$status_raw = 301;
			}

			$target = trim( \SeoMila\Core\Value::string( ( $row['action_data'] ?? '' ) ) );
		}

		$flag       = strtolower( \SeoMila\Core\Value::string( ( $row['flag_query'] ?? '' ) ) );
		$query_mode = '' === $flag || 'pass' === $flag ? 'preserve' : 'ignore';
		$q_match    = 'any';
		$q_source   = '';

		if ( $is_regex ) {
			$match_type = 'regex';
		} else {
			$match_type           = 'exact';
			list( $path, $query ) = self::splitSource( $source );

			if ( '' !== $query && 'ignore' !== $flag ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$source = self::normalizePlainPath( $path );
		}

		$id = \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) );

		return array(
			self::rowData(
				$source,
				$match_type,
				$target,
				$status_raw,
				$query_mode,
				0,
				$target,
				1,
				'Imported from Redirection #' . $id,
				$q_match,
				$q_source
			),
		);
	}

	/**
	 * Convert one Rank Math redirection row into SeoMila import rows.
	 *
	 * @param array<mixed> $row Rank Math row.
	 * @return array<int, array<string, string>>
	 */
	private static function convertRankMath( array $row ): array {
		$sources_raw = $row['sources'] ?? '';
		$sources     = array();

		if ( is_string( $sources_raw ) && '' !== trim( $sources_raw ) ) {
			$decoded = json_decode( $sources_raw, true );

			if ( is_array( $decoded ) ) {
				$sources = $decoded;
			} elseif ( is_serialized( trim( $sources_raw ) ) ) {
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- Reading third-party redirect data; object instantiation is disabled.
				$decoded = @unserialize( trim( $sources_raw ), array( 'allowed_classes' => false ) );
				$sources = is_array( $decoded ) ? $decoded : array();
			}
		} elseif ( is_array( $sources_raw ) ) {
			$sources = $sources_raw;
		}

		if ( array() === $sources ) {
			return array();
		}

		$status = \SeoMila\Core\Value::int( ( $row['header_code'] ?? 0 ) );

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			if ( in_array( $status, array( 404, 0 ), true ) ) {
				return array();
			}

			$status = 301;
		}

		$target     = RuleValidator::isNoTargetStatus( $status ) ? '' : trim( \SeoMila\Core\Value::string( ( $row['url_to'] ?? '' ) ) );
		$is_active  = 1;
		$row_status = strtolower( \SeoMila\Core\Value::string( ( $row['status'] ?? 'active' ) ) );

		if ( '' !== $row_status && ! in_array( $row_status, array( 'active', 'enabled', '1' ), true ) ) {
			$is_active = 0;
		}

		$id       = \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) );
		$imported = array();

		foreach ( $sources as $source_item ) {
			if ( ! is_array( $source_item ) ) {
				continue;
			}

			$pattern    = trim( \SeoMila\Core\Value::string( ( $source_item['pattern'] ?? $source_item['url'] ?? '' ) ) );
			$comparison = strtolower( \SeoMila\Core\Value::string( ( $source_item['comparison'] ?? 'exact' ) ) );

			if ( '' === $pattern ) {
				continue;
			}

			$match_type = 'exact';
			$q_match    = 'any';
			$q_source   = '';

			if ( in_array( $comparison, array( 'regex', 'regexp' ), true ) ) {
				$match_type = 'regex';
			} elseif ( in_array( $comparison, array( 'start', 'prefix' ), true ) ) {
				$pattern              = rtrim( $pattern, '*' );
				$match_type           = 'prefix';
				list( $path, $query ) = self::splitSource( $pattern );

				if ( '' !== $query ) {
					$q_match  = 'exact';
					$q_source = $query;
					$pattern  = $path;
				}

				$pattern = self::normalizePlainPath( $pattern );
			} elseif ( in_array( $comparison, array( 'contains', 'end' ), true ) ) {
				$match_type = 'regex';
				$pattern    = '.*' . preg_quote( $pattern, '#' ) . ( 'end' === $comparison ? '' : '.*' );
			} else {
				list( $path, $query ) = self::splitSource( $pattern );

				if ( '' !== $query ) {
					$q_match  = 'exact';
					$q_source = $query;
					$pattern  = $path;
				}

				$pattern = self::normalizePlainPath( $pattern );
			}

			$imported[] = self::rowData(
				$pattern,
				$match_type,
				$target,
				$status,
				'preserve',
				0,
				$target,
				$is_active,
				'Imported from Rank Math #' . $id,
				$q_match,
				$q_source
			);
		}

		return $imported;
	}

	/**
	 * Read Yoast SEO Premium redirects from their option arrays.
	 *
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readYoast(): array {
		$entries = self::yoastEntries();
		$items   = array();
		$skipped = 0;

		foreach ( $entries as $entry ) {
			$converted = self::convertYoast( $entry['item'], $entry['format'], $entry['key'] );

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			if ( count( $items ) >= Importer::MAX_ROWS ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Collect Yoast redirect entries from known options.
	 *
	 * @return array<int, array{item: array<mixed>, format: string, key: string}>
	 */
	private static function yoastEntries(): array {
		$entries = array();
		$options = array(
			'wpseo-premium-redirects-base'  => '',
			'wpseo-premium-redirects-regex' => 'regex',
		);

		foreach ( $options as $option_name => $forced_format ) {
			$data = get_option( $option_name, array() );

			if ( ! is_array( $data ) ) {
				continue;
			}

			foreach ( $data as $key => $item ) {
				if ( is_array( $item ) ) {
					$entries[] = array(
						'item'   => $item,
						'format' => $forced_format,
						'key'    => \SeoMila\Core\Value::string( $key ),
					);
				}
			}
		}

		return $entries;
	}

	/**
	 * Convert one Yoast redirect entry into a SeoMila import row.
	 *
	 * @param array<mixed> $item         Yoast redirect entry.
	 * @param string       $forced_format Forced regex format from option.
	 * @param string       $key          Entry key.
	 * @return array<string, string>
	 */
	private static function convertYoast( array $item, string $forced_format, string $key ): array {
		$origin = trim( \SeoMila\Core\Value::string( ( $item['origin'] ?? '' ) ) );
		$target = trim( \SeoMila\Core\Value::string( ( $item['url'] ?? $item['target'] ?? '' ) ) );
		$status = \SeoMila\Core\Value::int( ( $item['type'] ?? $item['redirect_type'] ?? 301 ) );
		$format = strtolower( \SeoMila\Core\Value::string( ( $item['format'] ?? $forced_format ) ) );

		if ( '' === $origin ) {
			return array();
		}

		if ( 0 === $status ) {
			$status = 301;
		}

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );

		if ( ! $no_target && '' === $target ) {
			return array();
		}

		$is_regex   = 'regex' === $format || 'regexp' === $format;
		$query_mode = 'preserve';
		$q_match    = 'any';
		$q_source   = '';

		if ( $is_regex ) {
			$match_type = 'regex';
			$source     = $origin;
		} else {
			$match_type           = 'exact';
			list( $path, $query ) = self::splitSource( $origin );

			if ( '' !== $query ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$source = self::normalizePlainPath( $path );
		}

		$is_active = 1;

		if ( array_key_exists( 'enabled', $item ) && ! $item['enabled'] ) {
			$is_active = 0;
		} elseif ( array_key_exists( 'active', $item ) && ! $item['active'] ) {
			$is_active = 0;
		}

		$note = 'Imported from Yoast SEO Premium';
		$key  = trim( $key );

		if ( '' !== $key ) {
			$note .= ' #' . mb_substr( $key, 0, 120 );
		}

		return self::rowData(
			$source,
			$match_type,
			$no_target ? '' : self::normalizePlainTarget( $target ),
			$status,
			$query_mode,
			0,
			$no_target ? '' : $target,
			$is_active,
			$note,
			$q_match,
			$q_source
		);
	}

	/**
	 * Count SEOPress PRO redirection posts.
	 *
	 * @return int
	 */
	private static function seopressCount(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- WordPress core tables; value is prepared.
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID) FROM %i p INNER JOIN %i pm ON pm.post_id = p.ID AND pm.meta_key = '_seopress_redirections_type' AND pm.meta_value <> '' WHERE p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft','inherit')",
				$wpdb->posts,
				$wpdb->postmeta,
				'seopress_404'
			)
		);

		return \SeoMila\Core\Value::int( $count );
	}

	/**
	 * Read SEOPress PRO redirection posts and their meta.
	 *
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readSeopress(): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$limit = Importer::MAX_ROWS;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- WordPress core tables; fixed post type, limit from constant; Query is prepared with $wpdb->prepare().
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title FROM %i WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft','inherit') ORDER BY ID ASC LIMIT %d",
				$wpdb->posts,
				'seopress_404',
				$limit
			),
			'ARRAY_A'
		);

		if ( ! is_array( $posts ) || array() === $posts ) {
			return array(
				'items'   => array(),
				'skipped' => 0,
			);
		}

		$ids  = array_map( array( \SeoMila\Core\Value::class, 'int' ), wp_list_pluck( $posts, 'ID' ) );
		$meta = array();

		if ( array() !== $ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$meta_keys    = array(
				'_seopress_redirections_type',
				'_seopress_redirections_value',
				'_seopress_redirections_enabled',
				'_seopress_redirections_enabled_regex',
				'_seopress_redirections_param',
				'_seopress_redirections_logged_status',
			);
			$params       = array_merge( array( $wpdb->postmeta ), $ids, $meta_keys );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from ID count; values prepared; Query is prepared with $wpdb->prepare().
			$meta_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, meta_key, meta_value FROM %i WHERE post_id IN (' . $placeholders . ') AND meta_key IN (%s,%s,%s,%s,%s,%s)', ...$params ), 'ARRAY_A' );

			foreach ( is_array( $meta_rows ) ? $meta_rows : array() as $meta_row ) {
				$meta[ \SeoMila\Core\Value::int( $meta_row['post_id'] ) ][ \SeoMila\Core\Value::string( $meta_row['meta_key'] ) ] = \SeoMila\Core\Value::string( $meta_row['meta_value'] );
			}
		}

		$items   = array();
		$skipped = max( 0, self::seopressCount() - count( $posts ) );

		foreach ( $posts as $post ) {
			$id        = \SeoMila\Core\Value::int( $post['ID'] );
			$row_meta  = $meta[ $id ] ?? array();
			$converted = self::convertSeopress( $post, $row_meta );

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			if ( count( $items ) >= Importer::MAX_ROWS ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Convert one SEOPress PRO redirection post into a SeoMila import row.
	 *
	 * @param array<mixed>          $post     Post row.
	 * @param array<string, string> $meta     Redirection post meta.
	 * @return array<string, string>
	 */
	private static function convertSeopress( array $post, array $meta ): array {
		$origin = trim( \SeoMila\Core\Value::string( ( $post['post_title'] ?? '' ) ) );
		$status = \SeoMila\Core\Value::int( ( $meta['_seopress_redirections_type'] ?? 0 ) );

		if ( '' === $origin || ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$logged = strtolower( \SeoMila\Core\Value::string( ( $meta['_seopress_redirections_logged_status'] ?? '' ) ) );

		if ( in_array( $logged, array( 'only_logged_in', 'only_not_logged_in' ), true ) ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );
		$target    = trim( \SeoMila\Core\Value::string( ( $meta['_seopress_redirections_value'] ?? '' ) ) );
		$is_regex  = 'yes' === \SeoMila\Core\Value::string( ( $meta['_seopress_redirections_enabled_regex'] ?? '' ) );
		$is_active = 'yes' === \SeoMila\Core\Value::string( ( $meta['_seopress_redirections_enabled'] ?? '' ) ) ? 1 : 0;
		$param     = strtolower( \SeoMila\Core\Value::string( ( $meta['_seopress_redirections_param'] ?? 'exact_match' ) ) );

		if ( ! $no_target && '' === $target ) {
			return array();
		}

		$query_mode = 'without_param' === $param ? 'ignore' : 'preserve';
		$q_match    = 'any';
		$q_source   = '';

		if ( $is_regex ) {
			$match_type = 'regex';
			$source     = $origin;
		} else {
			$match_type           = 'exact';
			list( $path, $query ) = self::splitSource( $origin );

			if ( '' !== $query && 'without_param' !== $param ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$source = self::normalizePlainPath( $path );
		}

		$id = \SeoMila\Core\Value::int( ( $post['ID'] ?? 0 ) );

		return self::rowData(
			$source,
			$match_type,
			$no_target ? '' : self::normalizePlainTarget( $target ),
			$status,
			$query_mode,
			0,
			$no_target ? '' : $target,
			$is_active,
			'Imported from SEOPress PRO #' . $id,
			$q_match,
			$q_source
		);
	}

	/**
	 * Convert one All in One SEO redirect row into SeoMila import rows.
	 *
	 * Column names are read defensively from the table schema so minor addon
	 * version differences do not break the import.
	 *
	 * @param array<mixed>       $row     AIOSEO row.
	 * @param array<string, int> $columns Column map (name => index).
	 * @return array<int, array<string, string>>
	 */
	private static function convertAioseo( array $row, array $columns ): array {
		$source_col = self::firstColumn( $columns, array( 'source_url', 'source', 'url' ) );
		$target_col = self::firstColumn( $columns, array( 'target_url', 'target', 'url_to' ) );
		$status_col = self::firstColumn( $columns, array( 'redirect_type', 'type', 'status_code', 'header_code' ) );

		if ( '' === $source_col || '' === $status_col ) {
			return array();
		}

		$deleted_col = self::firstColumn( $columns, array( 'deleted_at', 'deleted' ) );

		if ( '' !== $deleted_col ) {
			$deleted = trim( \SeoMila\Core\Value::string( ( $row[ $deleted_col ] ?? '' ) ) );

			if ( '' !== $deleted && '0' !== $deleted && '0000-00-00 00:00:00' !== $deleted ) {
				return array();
			}
		}

		$custom_col = self::firstColumn( $columns, array( 'custom_rules', 'rules' ) );

		if ( '' !== $custom_col && self::hasCustomRules( $row[ $custom_col ] ?? '' ) ) {
			return array();
		}

		$ignore_case_col = self::firstColumn( $columns, array( 'ignore_case' ) );

		if ( '' !== $ignore_case_col && self::truthy( $row[ $ignore_case_col ] ?? '' ) ) {
			return array();
		}

		$source = trim( \SeoMila\Core\Value::string( ( $row[ $source_col ] ?? '' ) ) );

		if ( '' === $source ) {
			return array();
		}

		$status = \SeoMila\Core\Value::int( ( $row[ $status_col ] ?? 0 ) );

		if ( 0 === $status ) {
			$status = 301;
		}

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );
		$target    = '' === $target_col ? '' : trim( \SeoMila\Core\Value::string( ( $row[ $target_col ] ?? '' ) ) );

		if ( ! $no_target && '' === $target ) {
			return array();
		}

		$regex_col  = self::firstColumn( $columns, array( 'regex', 'is_regex', 'match_regex' ) );
		$is_regex   = '' !== $regex_col && self::truthy( $row[ $regex_col ] ?? '' );
		$query_col  = self::firstColumn( $columns, array( 'query_param', 'query_params', 'query_mode' ) );
		$query_val  = '' === $query_col ? '' : strtolower( trim( \SeoMila\Core\Value::string( ( $row[ $query_col ] ?? '' ) ) ) );
		$ignore_q   = in_array( $query_val, array( 'ignore', 'ignore_all', 'without_param', 'none', '0', 'false', 'no' ), true );
		$query_mode = $ignore_q ? 'ignore' : 'preserve';
		$q_match    = 'any';
		$q_source   = '';

		if ( $is_regex ) {
			$match_type = 'regex';
			$pattern    = $source;
		} else {
			$match_type           = 'exact';
			list( $path, $query ) = self::splitSource( $source );

			if ( '' !== $query && ! $ignore_q ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$pattern = self::normalizePlainPath( $path );
		}

		$is_active  = 1;
		$active_col = self::firstColumn( $columns, array( 'status', 'enabled', 'is_active', 'active' ) );

		if ( '' !== $active_col ) {
			$active_val = strtolower( trim( \SeoMila\Core\Value::string( ( $row[ $active_col ] ?? '' ) ) ) );

			if ( in_array( $active_val, array( 'inactive', 'disabled', 'draft', 'trash', '0', 'false', 'no' ), true ) ) {
				$is_active = 0;
			}
		}

		$id = \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) );

		return array(
			self::rowData(
				$pattern,
				$match_type,
				$no_target ? '' : self::normalizePlainTarget( $target ),
				$status,
				$query_mode,
				0,
				$no_target ? '' : $target,
				$is_active,
				'Imported from All in One SEO #' . $id,
				$q_match,
				$q_source
			),
		);
	}

	/**
	 * Find the first present column from a list of aliases.
	 *
	 * @param array<string, int> $columns Column map.
	 * @param string[]           $aliases Candidate names.
	 * @return string
	 */
	private static function firstColumn( array $columns, array $aliases ): string {
		foreach ( $aliases as $alias ) {
			if ( isset( $columns[ $alias ] ) ) {
				return $alias;
			}
		}

		return '';
	}

	/**
	 * Whether an AIOSEO custom rules value contains active rules.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function hasCustomRules( $value ): bool {
		if ( is_array( $value ) ) {
			return array() !== array_filter( $value );
		}

		$string = trim( \SeoMila\Core\Value::string( $value ) );

		if ( '' === $string || '[]' === $string || '{}' === $string || 'null' === $string ) {
			return false;
		}

		$decoded = json_decode( $string, true );

		if ( is_array( $decoded ) ) {
			return array() !== array_filter( $decoded );
		}

		return true;
	}

	/**
	 * Interpret a truthy database value.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function truthy( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_numeric( $value ) ) {
			return 0 !== \SeoMila\Core\Value::int( $value );
		}

		return in_array( strtolower( trim( \SeoMila\Core\Value::string( $value ) ) ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * Split a plain source into path and query parts.
	 *
	 * @param string $source Source URL/path.
	 * @return array{0: string, 1: string}
	 */
	private static function splitSource( string $source ): array {
		$source = trim( $source );
		$hash   = strpos( $source, '#' );

		if ( false !== $hash ) {
			$source = substr( $source, 0, $hash );
		}

		$pos = strpos( $source, '?' );

		if ( false === $pos ) {
			return array( $source, '' );
		}

		return array( substr( $source, 0, $pos ), substr( $source, $pos + 1 ) );
	}

	/**
	 * Ensure a plain path has a leading slash or scheme.
	 *
	 * @param string $path Path or URL.
	 * @return string
	 */
	private static function normalizePlainPath( string $path ): string {
		$path = trim( $path );

		if ( '' === $path || str_starts_with( $path, '/' ) || 1 === preg_match( '#^https?://#i', $path ) ) {
			return $path;
		}

		return '/' . $path;
	}

	/**
	 * Ensure a target path has a leading slash or scheme.
	 *
	 * @param string $target Target path or URL.
	 * @return string
	 */
	private static function normalizePlainTarget( string $target ): string {
		$target = trim( $target );

		if ( '' === $target || str_starts_with( $target, '/' ) || 1 === preg_match( '#^https?://#i', $target ) ) {
			return $target;
		}

		return '/' . $target;
	}

	/**
	 * Build a CSV-shaped import row.
	 *
	 * @param string $source       Source path or pattern.
	 * @param string $match_type   Match type.
	 * @param string $target       Target URL.
	 * @param int    $status       HTTP status.
	 * @param string $query_mode   Outgoing query mode.
	 * @param int    $append_path  Carry suffix flag.
	 * @param string $raw_target   Raw target used to detect absolute URLs.
	 * @param int    $is_active    Active flag.
	 * @param string $note         Import note.
	 * @param string $query_match  Incoming query matching mode.
	 * @param string $source_query Query condition.
	 * @return array<string, string>
	 */
	private static function rowData( string $source, string $match_type, string $target, int $status, string $query_mode, int $append_path, string $raw_target, int $is_active, string $note, string $query_match = 'any', string $source_query = '' ): array {
		$is_external = ! RuleValidator::isNoTargetStatus( $status ) && 1 === preg_match( '#^https?://#i', $raw_target ) ? '1' : '0';

		return array(
			'source_path'  => $source,
			'match_type'   => $match_type,
			'target_url'   => $target,
			'status_code'  => \SeoMila\Core\Value::string( $status ),
			'query_mode'   => $query_mode,
			'append_path'  => \SeoMila\Core\Value::string( $append_path ),
			'is_external'  => $is_external,
			'is_active'    => \SeoMila\Core\Value::string( $is_active ),
			'note'         => mb_substr( $note, 0, 255 ),
			'starts_at'    => '',
			'ends_at'      => '',
			'query_match'  => $query_match,
			'source_query' => $source_query,
		);
	}

	/**
	 * Read an option that stores an array value.
	 *
	 * @param string $name Option name.
	 * @return array<int|string, mixed>
	 */
	private static function optionArray( string $name ): array {
		$value = get_option( $name, array() );

		return is_array( $value ) ? $value : array();
	}

	/**
	 * Count published/non-trash posts of a post type.
	 *
	 * @param string $post_type Post type.
	 * @return int
	 */
	private static function postTypeCount( string $post_type ): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- WordPress core posts table; value is prepared.
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft','inherit')",
				$wpdb->posts,
				$post_type
			)
		);

		return \SeoMila\Core\Value::int( $count );
	}

	/**
	 * Count Quick Page/Post Redirect rules from options and per-post meta.
	 *
	 * @return int
	 */
	private static function quickpprCount(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$option_count = count( self::optionArray( 'quickppr_redirects' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WordPress core posts/postmeta tables, fixed meta keys.
		$post_count = \SeoMila\Core\Value::int( $wpdb->get_var( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} active ON active.post_id = p.ID AND active.meta_key = '_pprredirect_active' AND active.meta_value = '1' INNER JOIN {$wpdb->postmeta} url ON url.post_id = p.ID AND url.meta_key = '_pprredirect_url' AND url.meta_value <> '' WHERE p.post_status = 'publish' AND p.post_type <> 'revision'" ) );

		return $option_count + $post_count;
	}

	/**
	 * Read Simple 301 Redirects option rows.
	 *
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readSimple301(): array {
		$items   = array();
		$skipped = 0;

		foreach ( self::optionArray( '301_redirects' ) as $source => $target ) {
			if ( count( $items ) >= Importer::MAX_ROWS ) {
				++$skipped;
				continue;
			}

			$converted = self::convertSimple301( \SeoMila\Core\Value::string( $source ), $target );

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Convert one Simple 301 Redirects entry.
	 *
	 * @param string $source Source path.
	 * @param mixed  $target Destination URL/path.
	 * @return array<string, string>
	 */
	private static function convertSimple301( string $source, $target ): array {
		$source = trim( $source );
		$target = is_scalar( $target ) ? trim( \SeoMila\Core\Value::string( $target ) ) : '';

		if ( '' === $source || '' === $target || str_contains( $source, '*' ) || str_contains( $target, '*' ) ) {
			return array();
		}

		list( $path, $query ) = self::splitSource( $source );
		$q_match              = '' !== $query ? 'exact' : 'any';

		return self::rowData(
			self::normalizePlainPath( $path ),
			'exact',
			self::normalizePlainTarget( $target ),
			301,
			'preserve',
			0,
			$target,
			1,
			'Imported from Simple 301 Redirects',
			$q_match,
			$query
		);
	}

	/**
	 * Read Slim SEO option rows.
	 *
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readSlimSeo(): array {
		$items   = array();
		$skipped = 0;

		foreach ( self::optionArray( 'ss_redirects' ) as $id => $redirect ) {
			if ( count( $items ) >= Importer::MAX_ROWS ) {
				++$skipped;
				continue;
			}

			$converted = is_array( $redirect ) ? self::convertSlimSeo( $redirect, \SeoMila\Core\Value::string( $id ) ) : array();

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Convert one Slim SEO redirect.
	 *
	 * @param array<mixed> $redirect Redirect data.
	 * @param string       $id       Redirect key.
	 * @return array<string, string>
	 */
	private static function convertSlimSeo( array $redirect, string $id ): array {
		$from      = trim( \SeoMila\Core\Value::string( ( $redirect['from'] ?? '' ) ) );
		$to        = trim( \SeoMila\Core\Value::string( ( $redirect['to'] ?? '' ) ) );
		$status    = \SeoMila\Core\Value::int( ( $redirect['type'] ?? 301 ) );
		$condition = strtolower( trim( \SeoMila\Core\Value::string( ( $redirect['condition'] ?? 'exact-match' ) ) ) );

		if ( '' === $from || ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );

		if ( ! $no_target && '' === $to ) {
			return array();
		}

		$ignore     = ! empty( $redirect['ignoreParameters'] );
		$is_active  = empty( $redirect['enable'] ) ? 0 : 1;
		$query_mode = $ignore ? 'ignore' : 'preserve';
		$q_match    = 'any';
		$q_source   = '';
		$append     = 0;

		if ( 'regex' === $condition ) {
			$match_type = 'regex';
			$pattern    = str_replace( '\/', '/', $from );
			$pattern    = str_starts_with( $pattern, '^' ) ? '^/?' . substr( $pattern, 1 ) : '/?' . $pattern;
			$source     = $pattern;
		} elseif ( 'start-with' === $condition ) {
			$match_type = 'prefix';
			$source     = self::normalizePlainPath( ltrim( $from, '/' ) );
		} elseif ( 'contain' === $condition ) {
			$match_type = 'regex';
			$source     = '.*' . preg_quote( ltrim( $from, '/' ), '#' ) . '.*';
		} elseif ( 'end-with' === $condition ) {
			$match_type = 'regex';
			$source     = '.*' . preg_quote( ltrim( $from, '/' ), '#' );
		} else {
			$match_type           = 'exact';
			list( $path, $query ) = self::splitSource( $from );

			if ( '' !== $query && ! $ignore ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$source = self::normalizePlainPath( ltrim( $path, '/' ) );
		}

		if ( '' === $source ) {
			return array();
		}

		$note = trim( \SeoMila\Core\Value::string( ( $redirect['note'] ?? '' ) ) );
		$note = '' !== $note ? $note . ' (Imported from Slim SEO #' . $id . ')' : 'Imported from Slim SEO #' . $id;

		return self::rowData(
			$source,
			$match_type,
			$no_target ? '' : self::normalizePlainTarget( $to ),
			$status,
			$query_mode,
			$append,
			$no_target ? '' : $to,
			$is_active,
			$note,
			$q_match,
			$q_source
		);
	}

	/**
	 * Read Quick Page/Post Redirect option rows and individual post redirects.
	 *
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readQuickPpr(): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$items   = array();
		$skipped = 0;
		$index   = 0;

		foreach ( self::optionArray( 'quickppr_redirects' ) as $request => $destination ) {
			++$index;

			if ( count( $items ) >= Importer::MAX_ROWS ) {
				++$skipped;
				continue;
			}

			$converted = self::convertQuickPprEntry( \SeoMila\Core\Value::string( $request ), $destination, $index );

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		$limit = Importer::MAX_ROWS;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- WordPress core posts/postmeta tables, fixed meta keys; Query is prepared with $wpdb->prepare().
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID, p.post_status FROM %i p INNER JOIN %i active ON active.post_id = p.ID AND active.meta_key = '_pprredirect_active' AND active.meta_value = '1' INNER JOIN %i url ON url.post_id = p.ID AND url.meta_key = '_pprredirect_url' AND url.meta_value <> '' WHERE p.post_status = 'publish' AND p.post_type <> 'revision' ORDER BY p.ID ASC LIMIT %d",
				$wpdb->posts,
				$wpdb->postmeta,
				$wpdb->postmeta,
				$limit
			),
			'ARRAY_A'
		);

		$post_ids = array();
		foreach ( is_array( $posts ) ? $posts : array() as $post ) {
			$post_ids[] = \SeoMila\Core\Value::int( $post['ID'] );
		}
		$meta = array();

		if ( array() !== $post_ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );
			$params       = array_merge( array( $wpdb->postmeta ), $post_ids, array( '_pprredirect_url', '_pprredirect_type' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from ID count; values prepared; Query is prepared with $wpdb->prepare().
			$meta_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, meta_key, meta_value FROM %i WHERE post_id IN (' . $placeholders . ') AND meta_key IN (%s,%s)', ...$params ), 'ARRAY_A' );

			foreach ( is_array( $meta_rows ) ? $meta_rows : array() as $meta_row ) {
				$meta[ \SeoMila\Core\Value::int( $meta_row['post_id'] ) ][ \SeoMila\Core\Value::string( $meta_row['meta_key'] ) ] = \SeoMila\Core\Value::string( $meta_row['meta_value'] );
			}
		}

		$post_count = self::quickpprPostCount();
		$skipped   += max( 0, $post_count - count( $post_ids ) );

		foreach ( $post_ids as $post_id ) {
			if ( count( $items ) >= Importer::MAX_ROWS ) {
				++$skipped;
				continue;
			}

			$converted = self::convertQuickPprPost( $post_id, $meta[ $post_id ] ?? array() );

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Count individual Quick Page/Post Redirect posts.
	 *
	 * @return int
	 */
	private static function quickpprPostCount(): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WordPress core posts/postmeta tables, fixed meta keys.
		return \SeoMila\Core\Value::int( $wpdb->get_var( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} active ON active.post_id = p.ID AND active.meta_key = '_pprredirect_active' AND active.meta_value = '1' INNER JOIN {$wpdb->postmeta} url ON url.post_id = p.ID AND url.meta_key = '_pprredirect_url' AND url.meta_value <> '' WHERE p.post_status = 'publish' AND p.post_type <> 'revision'" ) );
	}

	/**
	 * Convert one Quick Page/Post quick redirect option entry.
	 *
	 * @param string $request     Request source.
	 * @param mixed  $destination Destination.
	 * @param int    $index       Row index.
	 * @return array<string, string>
	 */
	private static function convertQuickPprEntry( string $request, $destination, int $index ): array {
		$request = trim( $request );
		$target  = self::quickPprTarget( $destination );

		if ( '' === $request || '' === $target ) {
			return array();
		}

		list( $path, $query ) = self::splitSource( $request );
		$source               = self::normalizePlainPath( $path );

		if ( '' === $source ) {
			return array();
		}

		return self::rowData(
			$source,
			'exact',
			$target,
			301,
			'preserve',
			0,
			$target,
			1,
			'Imported from Quick Page/Post Redirect (Quick #' . $index . ')',
			'' !== $query ? 'exact' : 'any',
			$query
		);
	}

	/**
	 * Convert one Quick Page/Post individual post redirect.
	 *
	 * @param int                   $post_id Post ID.
	 * @param array<string, string> $meta    Redirect meta.
	 * @return array<string, string>
	 */
	private static function convertQuickPprPost( int $post_id, array $meta ): array {
		$url    = trim( \SeoMila\Core\Value::string( ( $meta['_pprredirect_url'] ?? '' ) ) );
		$type   = strtolower( trim( \SeoMila\Core\Value::string( ( $meta['_pprredirect_type'] ?? '' ) ) ) );
		$source = get_permalink( $post_id );

		if ( '' === $url || ! is_string( $source ) || '' === $source ) {
			return array();
		}

		if ( '' === $type ) {
			$type = '302';
		}

		if ( 'meta' === $type || '0' === $type || '200' === $type ) {
			return array();
		}

		$status = \SeoMila\Core\Value::int( $type );

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$target = self::quickPprTarget( $url );

		if ( '' === $target ) {
			return array();
		}

		list( $path, $query ) = self::splitSource( $source );

		if ( '' === $path || '/' === $path ) {
			return array();
		}

		return self::rowData(
			self::normalizePlainPath( $path ),
			'exact',
			$target,
			$status,
			'preserve',
			0,
			$target,
			1,
			'Imported from Quick Page/Post Redirect #' . $post_id,
			'' !== $query ? 'exact' : 'any',
			$query
		);
	}

	/**
	 * Normalize a Quick Page/Post destination.
	 *
	 * @param mixed $destination Raw destination.
	 * @return string
	 */
	private static function quickPprTarget( $destination ): string {
		$target = is_scalar( $destination ) ? trim( \SeoMila\Core\Value::string( $destination ) ) : '';

		if ( '' === $target ) {
			return '';
		}

		if ( ctype_digit( $target ) ) {
			return '/?p=' . $target;
		}

		if ( str_starts_with( strtolower( $target ), 'www.' ) ) {
			return 'http://' . $target;
		}

		return self::normalizePlainTarget( $target );
	}

	/**
	 * Read Safe Redirect Manager CPT rows.
	 *
	 * @return array{items: array<int, array<string, string>>, skipped: int}
	 */
	private static function readSafeRedirect(): array {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$limit = Importer::MAX_ROWS;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- WordPress core posts table, fixed post type; Query is prepared with $wpdb->prepare().
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_status FROM %i WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft','inherit') ORDER BY ID ASC LIMIT %d",
				$wpdb->posts,
				'redirect_rule',
				$limit
			),
			'ARRAY_A'
		);

		if ( ! is_array( $posts ) || array() === $posts ) {
			return array(
				'items'   => array(),
				'skipped' => 0,
			);
		}

		$ids  = array_map( array( \SeoMila\Core\Value::class, 'int' ), wp_list_pluck( $posts, 'ID' ) );
		$meta = array();

		if ( array() !== $ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$meta_keys    = array(
				'_redirect_rule_from',
				'_redirect_rule_to',
				'_redirect_rule_status_code',
				'_redirect_rule_from_regex',
				'_force_https',
				'_redirect_rule_notes',
			);
			$params       = array_merge( array( $wpdb->postmeta ), $ids, $meta_keys );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders generated from ID count; values prepared; Query is prepared with $wpdb->prepare().
			$meta_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, meta_key, meta_value FROM %i WHERE post_id IN (' . $placeholders . ') AND meta_key IN (%s,%s,%s,%s,%s,%s)', ...$params ), 'ARRAY_A' );

			foreach ( is_array( $meta_rows ) ? $meta_rows : array() as $meta_row ) {
				$meta[ \SeoMila\Core\Value::int( $meta_row['post_id'] ) ][ \SeoMila\Core\Value::string( $meta_row['meta_key'] ) ] = \SeoMila\Core\Value::string( $meta_row['meta_value'] );
			}
		}

		$items   = array();
		$skipped = max( 0, self::postTypeCount( 'redirect_rule' ) - count( $posts ) );

		foreach ( $posts as $post ) {
			$id        = \SeoMila\Core\Value::int( $post['ID'] );
			$converted = self::convertSafeRedirect( $id, \SeoMila\Core\Value::string( $post['post_status'] ), $meta[ $id ] ?? array() );

			if ( array() === $converted ) {
				++$skipped;
				continue;
			}

			$items[] = $converted;
		}

		return array(
			'items'   => $items,
			'skipped' => $skipped,
		);
	}

	/**
	 * Convert one Safe Redirect Manager rule.
	 *
	 * @param int                   $id          Post ID.
	 * @param string                $post_status Post status.
	 * @param array<string, string> $meta        Rule meta.
	 * @return array<string, string>
	 */
	private static function convertSafeRedirect( int $id, string $post_status, array $meta ): array {
		$from   = trim( \SeoMila\Core\Value::string( ( $meta['_redirect_rule_from'] ?? '' ) ) );
		$to     = trim( \SeoMila\Core\Value::string( ( $meta['_redirect_rule_to'] ?? '' ) ) );
		$status = \SeoMila\Core\Value::int( ( $meta['_redirect_rule_status_code'] ?? 0 ) );

		if ( '' === $from ) {
			return array();
		}

		if ( 0 === $status ) {
			$status = 302;
		}

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		if ( self::truthy( $meta['_force_https'] ?? '' ) ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );
		$is_regex  = self::truthy( $meta['_redirect_rule_from_regex'] ?? '' );
		$is_active = 'publish' === $post_status ? 1 : 0;
		$q_match   = 'any';
		$q_source  = '';
		$append    = 0;

		if ( $is_regex ) {
			$match_type = 'regex';
			$source     = $from;
		} elseif ( str_ends_with( $from, '*' ) ) {
			$match_type   = 'prefix';
			$base         = rtrim( $from, '*' );
			list( $path ) = self::splitSource( $base );
			$source       = self::normalizePlainPath( $path );

			if ( str_ends_with( $to, '*' ) ) {
				$to     = rtrim( $to, '*' );
				$append = 1;
			}
		} else {
			$match_type           = 'exact';
			list( $path, $query ) = self::splitSource( $from );

			if ( '' !== $query ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$source = self::normalizePlainPath( $path );
		}

		if ( '' === $source ) {
			return array();
		}

		$target = $no_target ? '' : self::normalizePlainTarget( $to );

		if ( ! $no_target && '' === $target ) {
			return array();
		}

		$notes = trim( \SeoMila\Core\Value::string( ( $meta['_redirect_rule_notes'] ?? '' ) ) );
		$note  = '' !== $notes ? $notes . ' (Imported from Safe Redirect Manager #' . $id . ')' : 'Imported from Safe Redirect Manager #' . $id;

		return self::rowData(
			$source,
			$match_type,
			$target,
			$status,
			'preserve',
			$append,
			$target,
			$is_active,
			$note,
			$q_match,
			$q_source
		);
	}

	/**
	 * Convert one EPS 301 Redirects table row.
	 *
	 * @param array<mixed> $row Table row.
	 * @return array<int, array<string, string>>
	 */
	private static function convertEps301( array $row ): array {
		$from   = trim( \SeoMila\Core\Value::string( ( $row['url_from'] ?? '' ) ) );
		$to     = trim( \SeoMila\Core\Value::string( ( $row['url_to'] ?? '' ) ) );
		$status = strtolower( trim( \SeoMila\Core\Value::string( ( $row['status'] ?? '301' ) ) ) );
		$type   = strtolower( trim( \SeoMila\Core\Value::string( ( $row['type'] ?? 'url' ) ) ) );

		if ( '' === $from || '' === $status || '404' === $status || str_contains( $from, '*' ) ) {
			return array();
		}

		$is_active = 1;

		if ( 'inactive' === $status ) {
			$status    = '301';
			$is_active = 0;
		}

		if ( ! ctype_digit( $status ) || ! in_array( \SeoMila\Core\Value::int( $status ), RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$status_int = \SeoMila\Core\Value::int( $status );
		$no_target  = RuleValidator::isNoTargetStatus( $status_int );

		if ( ! $no_target ) {
			if ( 'post' === $type && ctype_digit( $to ) ) {
				$permalink = get_permalink( \SeoMila\Core\Value::int( $to ) );

				if ( ! is_string( $permalink ) || '' === $permalink ) {
					return array();
				}

				$to = $permalink;
			}

			if ( '' === $to ) {
				return array();
			}

			$to = self::normalizePlainTarget( $to );
		} else {
			$to = '';
		}

		list( $path, $query ) = self::splitSource( $from );

		return array(
			self::rowData(
				self::normalizePlainPath( $path ),
				'exact',
				$to,
				$status_int,
				'preserve',
				0,
				$to,
				$is_active,
				'Imported from EPS 301 Redirects #' . \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) ),
				'' !== $query ? 'exact' : 'any',
				$query
			),
		);
	}

	/**
	 * Convert one Pretty Links table row.
	 *
	 * @param array<mixed> $row Table row.
	 * @return array<int, array<string, string>>
	 */
	private static function convertPrettyLinks( array $row ): array {
		$deleted = trim( \SeoMila\Core\Value::string( ( $row['deleted_at'] ?? '' ) ) );

		if ( '' !== $deleted && '0' !== $deleted && '0000-00-00 00:00:00' !== $deleted ) {
			return array();
		}

		$slug   = trim( \SeoMila\Core\Value::string( ( $row['slug'] ?? '' ) ) );
		$target = trim( \SeoMila\Core\Value::string( ( $row['url'] ?? '' ) ) );
		$status = \SeoMila\Core\Value::int( ( $row['redirect_type'] ?? 307 ) );

		if ( '' === $slug || '' === $target ) {
			return array();
		}

		if ( 0 === $status ) {
			$status = 307;
		}

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );
		$forward   = strtolower( trim( \SeoMila\Core\Value::string( ( $row['param_forwarding'] ?? '' ) ) ) );
		$q_mode    = in_array( $forward, array( 'on', '1', 'yes', 'true', 'all' ), true ) ? 'preserve' : 'ignore';
		$target    = $no_target ? '' : self::normalizePlainTarget( $target );

		if ( ! $no_target && '' === $target ) {
			return array();
		}

		return array(
			self::rowData(
				self::normalizePlainPath( '/' . ltrim( $slug, '/' ) ),
				'exact',
				$target,
				$status,
				$q_mode,
				0,
				$target,
				1,
				'Imported from Pretty Links #' . \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) )
			),
		);
	}

	/**
	 * Convert one 404 to 301 table row.
	 *
	 * @param array<mixed> $row Table row.
	 * @return array<int, array<string, string>>
	 */
	private static function convert404To301( array $row ): array {
		$source = trim( \SeoMila\Core\Value::string( ( $row['source'] ?? '' ) ) );

		if ( '' === $source ) {
			return array();
		}

		$match_type = strtolower( trim( \SeoMila\Core\Value::string( ( $row['match_type'] ?? 'exact' ) ) ) );
		$match_type = in_array( $match_type, RuleValidator::MATCH_TYPES, true ) ? $match_type : 'exact';
		$status     = \SeoMila\Core\Value::int( ( $row['redirect_type'] ?? 301 ) );

		if ( 0 === $status ) {
			$status = 301;
		}

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return array();
		}

		$handling = strtolower( trim( \SeoMila\Core\Value::string( ( $row['query_handling'] ?? 'ignore' ) ) ) );

		if ( 'require' === $handling ) {
			return array();
		}

		$no_target = RuleValidator::isNoTargetStatus( $status );
		$target    = '';

		if ( ! $no_target ) {
			$target_type = strtolower( trim( \SeoMila\Core\Value::string( ( $row['target_type'] ?? 'link' ) ) ) );

			if ( 'page' === $target_type ) {
				$page_id   = \SeoMila\Core\Value::int( ( $row['target_page_id'] ?? 0 ) );
				$permalink = $page_id > 0 ? get_permalink( $page_id ) : false;

				if ( ! is_string( $permalink ) || '' === $permalink ) {
					return array();
				}

				$target = $permalink;
			} elseif ( 'none' === $target_type ) {
				return array();
			} else {
				$target = trim( \SeoMila\Core\Value::string( ( $row['target_url'] ?? '' ) ) );

				if ( '' === $target ) {
					return array();
				}
			}

			$target = self::normalizePlainTarget( $target );
		}

		$q_match  = 'any';
		$q_source = '';

		if ( 'regex' === $match_type ) {
			$pattern = $source;
		} else {
			list( $path, $query ) = self::splitSource( $source );

			if ( '' !== $query ) {
				$q_match  = 'exact';
				$q_source = $query;
			}

			$pattern = self::normalizePlainPath( $path );
		}

		$is_active = array_key_exists( 'is_active', $row ) ? ( \SeoMila\Core\Value::int( $row['is_active'] ) ? 1 : 0 ) : 1;
		$notes     = trim( \SeoMila\Core\Value::string( ( $row['notes'] ?? '' ) ) );
		$note      = '' !== $notes ? $notes . ' (Imported from 404 to 301 #' . \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) ) . ')' : 'Imported from 404 to 301 #' . \SeoMila\Core\Value::int( ( $row['id'] ?? 0 ) );

		return array(
			self::rowData(
				$pattern,
				$match_type,
				$target,
				$status,
				'preserve' === $handling ? 'preserve' : 'ignore',
				0,
				$target,
				$is_active,
				$note,
				$q_match,
				$q_source
			),
		);
	}

	/**
	 * Prefixed table name for a provider.
	 *
	 * @param string $provider Provider key.
	 * @return string|null
	 */
	private static function tableName( string $provider ): ?string {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		if ( 'redirection' === $provider ) {
			return $wpdb->prefix . 'redirection_items';
		}

		if ( 'rankmath' === $provider ) {
			return $wpdb->prefix . 'rank_math_redirections';
		}

		if ( 'aioseo' === $provider ) {
			return $wpdb->prefix . 'aioseo_redirects';
		}

		if ( 'eps301' === $provider ) {
			return $wpdb->prefix . 'redirects';
		}

		if ( 'prettylinks' === $provider ) {
			return $wpdb->prefix . 'prli_links';
		}

		if ( 'redirect404' === $provider ) {
			return $wpdb->prefix . '404_to_301_redirects';
		}

		return null;
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $table Table name.
	 * @return bool
	 */
	private static function tableExists( string $table ): bool {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Schema check for a third-party plugin table; Query is prepared with $wpdb->prepare().
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return $found === $table;
	}

	/**
	 * Count rows in a provider table.
	 *
	 * @param string $table Table name.
	 * @return int
	 */
	private static function rowCount( string $table ): int {
		global $wpdb;
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- PHPStan type for the WordPress database object.
		/** @var \wpdb $wpdb */

		$query = $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Fixed provider table name; query is prepared.
		return is_string( $query ) ? \SeoMila\Core\Value::int( $wpdb->get_var( $query ) ) : 0;
	}
}
