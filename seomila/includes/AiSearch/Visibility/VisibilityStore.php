<?php
/**
 * AI visibility records.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Visibility;

defined( 'ABSPATH' ) || exit;

/**
 * Manual AI citation tracking stored in one bounded option.
 *
 * There is no access to private AI indexes and no scraping: every record is
 * entered by an administrator.
 */
final class VisibilityStore {

	/**
	 * Option name.
	 */
	public const OPTION = 'seomila_ai_visibility';

	/**
	 * Maximum number of records.
	 */
	public const MAX = 500;

	/**
	 * Platforms.
	 *
	 * @return array<string, string>
	 */
	public static function platforms(): array {
		return array(
			'chatgpt'             => __( 'ChatGPT', 'seomila' ),
			'gemini'              => __( 'Gemini', 'seomila' ),
			'perplexity'          => __( 'Perplexity', 'seomila' ),
			'copilot'             => __( 'Microsoft Copilot', 'seomila' ),
			'google_ai_overviews' => __( 'Google AI Overviews', 'seomila' ),
		);
	}

	/**
	 * Citation states.
	 *
	 * @return array<string, string>
	 */
	public static function citationStates(): array {
		return array(
			'cited'     => __( 'Cited', 'seomila' ),
			'not_cited' => __( 'Not cited', 'seomila' ),
			'unknown'   => __( 'Unknown', 'seomila' ),
		);
	}

	/**
	 * All records, sanitized.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			return array();
		}

		$records = array();
		$next    = 1;

		foreach ( $stored as $record ) {
			if ( ! is_array( $record ) ) {
				continue;
			}

			$id = isset( $record['id'] ) ? \SeoMila\Core\Value::absint( $record['id'] ) : 0;
			$id = $id > 0 ? $id : $next;

			$clean = self::sanitizeEntry( $record, $id );

			if ( null !== $clean ) {
				$records[] = $clean;
				$next      = max( $next, $id + 1 );
			}
		}

		return $records;
	}

	/**
	 * Add a record.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array{ok: bool, id: int, error: string}
	 */
	public static function add( array $input ): array {
		$records = self::all();
		$next    = 1;

		foreach ( $records as $record ) {
			$next = max( $next, \SeoMila\Core\Value::int( $record['id'] ?? 0 ) + 1 );
		}

		$clean = self::sanitizeEntry( $input, $next );

		if ( null === $clean ) {
			return array(
				'ok'    => false,
				'id'    => 0,
				'error' => __( 'The record is incomplete or invalid.', 'seomila' ),
			);
		}

		array_unshift( $records, $clean );
		$records = array_slice( $records, 0, self::MAX );

		update_option( self::OPTION, $records, false );

		return array(
			'ok'    => true,
			'id'    => $next,
			'error' => '',
		);
	}

	/**
	 * Delete one record.
	 *
	 * @param int $id Record id.
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		$records = self::all();
		$keep    = array_values(
			array_filter(
				$records,
				static function ( $record ) use ( $id ) {
					return is_array( $record ) && \SeoMila\Core\Value::int( $record['id'] ?? 0 ) !== $id;
				}
			)
		);

		if ( count( $keep ) === count( $records ) ) {
			return false;
		}

		update_option( self::OPTION, $keep, false );

		return true;
	}

	/**
	 * Validate and normalize one record.
	 *
	 * @param array<mixed> $input Raw input.
	 * @param int          $id    Record id.
	 * @return array<string, mixed>|null
	 */
	public static function sanitizeEntry( array $input, int $id ): ?array {
		$date = isset( $input['date'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( $input['date'] ) ) : '';

		$parsed = \DateTimeImmutable::createFromFormat( 'Y-m-d', $date );

		if ( false === $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
			return null;
		}

		$platform = isset( $input['platform'] ) ? sanitize_key( \SeoMila\Core\Value::string( $input['platform'] ) ) : '';

		if ( ! isset( self::platforms()[ $platform ] ) ) {
			return null;
		}

		$query = isset( $input['query'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( $input['query'] ) ) : '';

		if ( '' === $query ) {
			return null;
		}

		$citation = isset( $input['citation'] ) ? sanitize_key( \SeoMila\Core\Value::string( $input['citation'] ) ) : 'unknown';
		$citation = isset( self::citationStates()[ $citation ] ) ? $citation : 'unknown';

		$url        = isset( $input['url'] ) ? esc_url_raw( \SeoMila\Core\Value::string( $input['url'] ), array( 'http', 'https' ) ) : '';
		$source_url = isset( $input['source_url'] ) ? esc_url_raw( \SeoMila\Core\Value::string( $input['source_url'] ), array( 'http', 'https' ) ) : '';
		$notes      = isset( $input['notes'] ) ? sanitize_textarea_field( \SeoMila\Core\Value::string( $input['notes'] ) ) : '';

		return array(
			'id'         => $id,
			'date'       => $date,
			'platform'   => $platform,
			'query'      => self::limit( $query, 200 ),
			'url'        => $url,
			'source_url' => $source_url,
			'citation'   => $citation,
			'notes'      => self::limit( $notes, 1000 ),
			'created'    => isset( $input['created'] ) ? \SeoMila\Core\Value::absint( $input['created'] ) : time(),
		);
	}

	/**
	 * Paginate records.
	 *
	 * @param array<int, array<string, mixed>> $records Records.
	 * @param int                              $page    Page number, starting at 1.
	 * @param int                              $per     Per page.
	 * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
	 */
	public static function paginate( array $records, int $page, int $per = 20 ): array {
		$per   = max( 1, min( 100, $per ) );
		$total = count( $records );
		$pages = max( 1, (int) ceil( $total / $per ) );
		$page  = max( 1, min( $pages, $page ) );

		return array(
			'items' => array_slice( $records, ( $page - 1 ) * $per, $per ),
			'total' => $total,
			'pages' => $pages,
			'page'  => $page,
		);
	}

	/**
	 * Cut a string.
	 *
	 * @param string $value Value.
	 * @param int    $limit Limit.
	 * @return string
	 */
	private static function limit( string $value, int $limit ): string {
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $limit ) : substr( $value, 0, $limit );
	}
}
