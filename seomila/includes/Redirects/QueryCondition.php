<?php
/**
 * Query-string matching condition normalization and comparison.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Normalizes query-string conditions into a canonical, order-independent form
 * and evaluates exact or contains matches against incoming request queries.
 */
final class QueryCondition {

	/**
	 * Maximum stored query condition length.
	 */
	public const MAX_LENGTH = 1024;

	/**
	 * Supported matching modes.
	 */
	public const MODES = array( 'any', 'exact', 'contains' );

	/**
	 * Validate and canonicalize a stored query condition.
	 *
	 * @param string $query Raw query string (leading ? optional).
	 * @return string|\WP_Error Canonical query string or error.
	 */
	public static function normalize( string $query ) {
		$query = trim( $query );

		if ( str_starts_with( $query, '?' ) ) {
			$query = substr( $query, 1 );
		}

		if ( '' === $query ) {
			return new \WP_Error( 'seomila_redirect_query_empty', __( 'Enter a query string such as utm_source=newsletter.', 'seomila' ) );
		}

		if ( str_contains( $query, '#' ) ) {
			return new \WP_Error( 'seomila_redirect_query_fragment', __( 'The query condition cannot contain a fragment (#).', 'seomila' ) );
		}

		if ( 1 === preg_match( '/[\x00-\x1F\x7F]/', $query ) || 1 !== preg_match( '//u', $query ) ) {
			return new \WP_Error( 'seomila_redirect_query_invalid', __( 'Enter a valid query string.', 'seomila' ) );
		}

		if ( mb_strlen( $query ) > self::MAX_LENGTH ) {
			return new \WP_Error(
				'seomila_redirect_query_length',
				sprintf(
					/* translators: %d: maximum number of characters. */
					__( 'The query condition is too long. The maximum is %d characters.', 'seomila' ),
					self::MAX_LENGTH
				)
			);
		}

		$parsed = array();
		parse_str( $query, $parsed );

		if ( array() === $parsed ) {
			return new \WP_Error( 'seomila_redirect_query_empty', __( 'Enter a query string such as utm_source=newsletter.', 'seomila' ) );
		}

		$canonical = self::canonicalFromArray( $parsed );

		if ( mb_strlen( $canonical ) > self::MAX_LENGTH ) {
			return new \WP_Error(
				'seomila_redirect_query_length',
				sprintf(
					/* translators: %d: maximum number of characters. */
					__( 'The query condition is too long. The maximum is %d characters.', 'seomila' ),
					self::MAX_LENGTH
				)
			);
		}

		return $canonical;
	}

	/**
	 * Canonicalize a raw request query string for comparison.
	 *
	 * @param string $query Raw query string.
	 * @return string Canonical query string.
	 */
	public static function canonicalize( string $query ): string {
		$query = ltrim( trim( $query ), '?' );

		if ( '' === $query ) {
			return '';
		}

		$parsed = array();
		parse_str( $query, $parsed );

		return self::canonicalFromArray( $parsed );
	}

	/**
	 * Whether an incoming query string satisfies a condition and mode.
	 *
	 * @param string $condition     Stored canonical query condition.
	 * @param string $mode          any, exact or contains.
	 * @param string $request_query Raw incoming query string.
	 * @return bool
	 */
	public static function matches( string $condition, string $mode, string $request_query ): bool {
		if ( 'any' === $mode || '' === $condition ) {
			return true;
		}

		if ( 'exact' === $mode ) {
			return self::canonicalize( $request_query ) === self::canonicalize( $condition );
		}

		if ( 'contains' === $mode ) {
			$needle   = array();
			$haystack = array();
			parse_str( $condition, $needle );
			parse_str( ltrim( trim( $request_query ), '?' ), $haystack );

			return self::contains( $needle, $haystack );
		}

		return true;
	}

	/**
	 * Canonical query string from a parsed parameter array.
	 *
	 * @param array<int|string, mixed> $parsed Parsed query parameters.
	 * @return string
	 */
	private static function canonicalFromArray( array $parsed ): string {
		self::sortRecursive( $parsed );

		return http_build_query( $parsed, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Sort parameter keys recursively for order-independent comparison.
	 *
	 * @param array<int|string, mixed> $data Parsed parameters.
	 * @return void
	 */
	private static function sortRecursive( array &$data ): void {
		ksort( $data, SORT_STRING );

		foreach ( $data as &$value ) {
			if ( is_array( $value ) ) {
				self::sortRecursive( $value );
			}
		}
		unset( $value );
	}

	/**
	 * Whether every condition parameter exists in the request with the same value.
	 *
	 * @param array<int|string, mixed> $needle   Condition parameters.
	 * @param array<int|string, mixed> $haystack Request parameters.
	 * @return bool
	 */
	private static function contains( array $needle, array $haystack ): bool {
		foreach ( $needle as $key => $value ) {
			if ( ! array_key_exists( $key, $haystack ) ) {
				return false;
			}

			if ( is_array( $value ) ) {
				if ( ! is_array( $haystack[ $key ] ) || ! self::contains( $value, $haystack[ $key ] ) ) {
					return false;
				}

				continue;
			}

			if ( is_array( $haystack[ $key ] ) || \SeoMila\Core\Value::string( $value ) !== \SeoMila\Core\Value::string( $haystack[ $key ] ) ) {
				return false;
			}
		}

		return true;
	}
}
