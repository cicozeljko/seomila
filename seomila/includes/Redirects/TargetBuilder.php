<?php
/**
 * Builds redirect destination URLs from stored rules.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves a matched rule and the current request path into the final URL.
 */
final class TargetBuilder {

	/**
	 * Build the redirect destination for a matched rule.
	 *
	 * @param array<mixed>       $rule           Normalized rule.
	 * @param string             $request_path   Normalized request path.
	 * @param string             $request_query  Raw request query string.
	 * @param bool               $trailing_slash Whether the request path ended with a slash.
	 * @param string             $home_url       Home URL. Defaults to the current site.
	 * @param array<int, string> $regex_matches  Optional regex capture groups.
	 * @return string Absolute destination URL or empty string for 410/451 rules.
	 */
	public static function build( array $rule, string $request_path, string $request_query, bool $trailing_slash, string $home_url = '', array $regex_matches = array() ): string {
		$parsed = self::parseTarget( $rule );

		if ( null === $parsed ) {
			return '';
		}

		$matches  = self::capturesFor( $rule, $request_path, $regex_matches );
		$path     = self::resolvePath( $parsed, $rule, $request_path, $trailing_slash, $matches );
		$target_q = '' !== $parsed['query'] ? self::substituteCaptures( $parsed['query'], $matches ) : '';
		$query    = self::resolveQuery( $target_q, \SeoMila\Core\Value::string( ( $rule['query_mode'] ?? 'preserve' ) ), $request_query );
		$fragment = $parsed['fragment'];

		if ( $parsed['is_external'] ) {
			$url = $parsed['scheme'] . '://' . $parsed['host'];

			if ( $parsed['port'] > 0 ) {
				$url .= ':' . $parsed['port'];
			}

			$url .= $path;

			if ( '' !== $query ) {
				$url .= '?' . $query;
			}

			if ( '' !== $fragment ) {
				$url .= '#' . $fragment;
			}

			return $url;
		}

		$relative = $path;

		if ( '' !== $query ) {
			$relative .= '?' . $query;
		}

		if ( '' !== $fragment ) {
			$relative .= '#' . $fragment;
		}

		$home_url = '' !== $home_url ? $home_url : home_url( '/' );

		return rtrim( $home_url, '/' ) . $relative;
	}

	/**
	 * Local target path for chain analysis. Returns null for no-target and external rules.
	 *
	 * @param array<mixed> $rule           Normalized rule.
	 * @param string       $request_path   Normalized request path.
	 * @param bool         $trailing_slash Whether the request path ended with a slash.
	 * @return string|null Normalized local target path.
	 */
	public static function localRulePath( array $rule, string $request_path, bool $trailing_slash = false ): ?string {
		$parsed = self::parseTarget( $rule );

		if ( null === $parsed || $parsed['is_external'] ) {
			return null;
		}

		$matches = self::capturesFor( $rule, $request_path );

		if ( 'regex' === ( $rule['match_type'] ?? 'exact' ) && empty( $matches ) && preg_match( '/\$[0-9]/', $parsed['path'] ) ) {
			return null;
		}

		return PathNormalizer::normalizePath( self::resolvePath( $parsed, $rule, $request_path, $trailing_slash, $matches ), false );
	}

	/**
	 * Normalized base path of a local target, without suffix carry-over.
	 *
	 * @param array<mixed> $rule Normalized rule.
	 * @return string|null Null for no-target and external rules.
	 */
	public static function localBasePath( array $rule ): ?string {
		$parsed = self::parseTarget( $rule );

		if ( null === $parsed || $parsed['is_external'] ) {
			return null;
		}

		return PathNormalizer::normalizePath( $parsed['path'], false );
	}

	/**
	 * Parse a stored target into URL parts.
	 *
	 * @param array<mixed> $rule Normalized rule.
	 * @return array{is_external: bool, scheme: string, host: string, port: int, path: string, query: string, fragment: string}|null
	 */
	private static function parseTarget( array $rule ): ?array {
		if ( RuleValidator::isNoTargetStatus( \SeoMila\Core\Value::int( ( $rule['status_code'] ?? 0 ) ) ) ) {
			return null;
		}

		$target = \SeoMila\Core\Value::string( ( $rule['target_url'] ?? '' ) );

		if ( '' === $target ) {
			return null;
		}

		$is_external = ! empty( $rule['is_external'] );
		$parsed      = $is_external
			? wp_parse_url( $target )
			: wp_parse_url( PathNormalizer::PLACEHOLDER_ORIGIN . $target );

		if ( ! is_array( $parsed ) ) {
			return null;
		}

		$path = isset( $parsed['path'] ) && '' !== \SeoMila\Core\Value::string( $parsed['path'] ) ? \SeoMila\Core\Value::string( $parsed['path'] ) : '/';

		if ( ! $is_external && ! str_starts_with( $path, '/' ) ) {
			$path = '/' . $path;
		}

		return array(
			'is_external' => $is_external,
			'scheme'      => strtolower( \SeoMila\Core\Value::string( ( $parsed['scheme'] ?? '' ) ) ),
			'host'        => strtolower( \SeoMila\Core\Value::string( ( $parsed['host'] ?? '' ) ) ),
			'port'        => isset( $parsed['port'] ) ? \SeoMila\Core\Value::int( $parsed['port'] ) : 0,
			'path'        => $path,
			'query'       => isset( $parsed['query'] ) ? \SeoMila\Core\Value::string( $parsed['query'] ) : '',
			'fragment'    => isset( $parsed['fragment'] ) ? \SeoMila\Core\Value::string( $parsed['fragment'] ) : '',
		);
	}

	/**
	 * Capture groups for regex rules, computed lazily when not supplied.
	 *
	 * @param array<mixed>       $rule          Normalized rule.
	 * @param string             $request_path  Normalized request path.
	 * @param array<int, string> $supplied      Precomputed captures.
	 * @return array<int, string>
	 */
	private static function capturesFor( array $rule, string $request_path, array $supplied = array() ): array {
		if ( 'regex' !== ( $rule['match_type'] ?? 'exact' ) ) {
			return array();
		}

		if ( array() !== $supplied ) {
			return $supplied;
		}

		$found = array();

		if ( Matcher::matchesRegex( $request_path, \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) ), $found ) && is_array( $found ) ) {
			$captures = array();

			foreach ( $found as $key => $value ) {
				if ( is_int( $key ) && is_string( $value ) ) {
					$captures[ $key ] = $value;
				}
			}

			return $captures;
		}

		return array();
	}

	/**
	 * Apply prefix suffix carry-over or regex capture substitution to a target path.
	 *
	 * @param array{is_external: bool, scheme: string, host: string, port: int, path: string, query: string, fragment: string} $parsed         Target parts.
	 * @param array<mixed>                                                                                                     $rule           Normalized rule.
	 * @param string                                                                                                           $request_path   Normalized request path.
	 * @param bool                                                                                                             $trailing_slash Request trailing slash.
	 * @param array<int, string>                                                                                               $matches        Regex captures.
	 * @return string
	 */
	private static function resolvePath( array $parsed, array $rule, string $request_path, bool $trailing_slash, array $matches = array() ): string {
		$path = $parsed['path'];
		$type = \SeoMila\Core\Value::string( ( $rule['match_type'] ?? 'exact' ) );

		if ( 'regex' === $type ) {
			return self::substituteCaptures( $path, $matches );
		}

		if ( 'prefix' !== $type || empty( $rule['append_path'] ) ) {
			return $path;
		}

		$source    = \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) );
		$remainder = '';

		if ( $source !== $request_path && str_starts_with( $request_path, $source . '/' ) ) {
			$remainder = substr( $request_path, strlen( $source ) + 1 );
		}

		if ( '' === $remainder ) {
			return $path;
		}

		$base = rtrim( $path, '/' );
		$path = $base . '/' . ltrim( $remainder, '/' );

		if ( $trailing_slash ) {
			$path .= '/';
		}

		return $path;
	}

	/**
	 * Substitute $0-$9 capture references in a target path or query.
	 *
	 * @param string             $value   Target value.
	 * @param array<int, string> $matches Regex capture groups.
	 * @return string
	 */
	private static function substituteCaptures( string $value, array $matches ): string {
		if ( '' === $value || array() === $matches || ! str_contains( $value, '$' ) ) {
			return $value;
		}

		$replaced = preg_replace_callback(
			'/\$([0-9])/',
			static function ( array $found ) use ( $matches ): string {
				$index = \SeoMila\Core\Value::int( $found[1] );

				return isset( $matches[ $index ] ) && is_string( $matches[ $index ] ) ? $matches[ $index ] : '';
			},
			$value
		);

		return is_string( $replaced ) ? $replaced : $value;
	}

	/**
	 * Merge query strings according to the rule mode. Target parameters win.
	 *
	 * @param string $target_query  Query already present on the target.
	 * @param string $query_mode    Rule query mode.
	 * @param string $request_query Incoming query string.
	 * @return string
	 */
	private static function resolveQuery( string $target_query, string $query_mode, string $request_query ): string {
		if ( 'preserve' !== $query_mode || '' === $request_query ) {
			return $target_query;
		}

		$incoming = array();
		$existing = array();

		parse_str( $request_query, $incoming );

		if ( '' !== $target_query ) {
			parse_str( $target_query, $existing );
		}

		$merged = array_merge( $existing, array_diff_key( $incoming, $existing ) );

		return http_build_query( $merged, '', '&', PHP_QUERY_RFC3986 );
	}
}
