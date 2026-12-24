<?php
/**
 * Source and target URL validation for redirect rules.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and normalizes redirect sources and destinations.
 *
 * Sources are always site-relative paths. Targets are either site-relative
 * paths or explicitly confirmed absolute http(s) URLs on another host.
 */
final class UrlValidator {

	/**
	 * Maximum stored source path length.
	 */
	public const SOURCE_MAX_LENGTH = 1024;

	/**
	 * Maximum stored target URL length.
	 */
	public const TARGET_MAX_LENGTH = 2048;

	/**
	 * Home path helper used for site-relative path normalization.
	 *
	 * @param string $home_url Home URL. Defaults to the current site.
	 * @return string
	 */
	public static function homePath( string $home_url = '' ): string {
		return PathNormalizer::homePathFromUrl( $home_url );
	}

	/**
	 * Validate and normalize a redirect source.
	 *
	 * @param string $input    Raw source input (path or same-site URL).
	 * @param string $home_url Home URL. Defaults to the current site.
	 * @return string|\WP_Error Normalized path or error.
	 */
	public static function normalizeSource( string $input, string $home_url = '' ) {
		$input = trim( $input );

		if ( '' === $input ) {
			return self::error( 'seomila_redirect_source_empty', __( 'Enter a source path.', 'seomila' ) );
		}

		if ( ! self::hasValidRawCharacters( $input ) ) {
			return self::error( 'seomila_redirect_source_invalid', __( 'The source contains characters that are not allowed in a URL path. Encode spaces as %20.', 'seomila' ) );
		}

		if ( str_contains( $input, '?' ) || str_contains( $input, '#' ) ) {
			return self::error( 'seomila_redirect_source_query', __( 'The source must be a path without a query string or fragment. Redirect rules match paths only in this version.', 'seomila' ) );
		}

		$path      = null;
		$is_remote = str_starts_with( $input, '//' ) || 1 === preg_match( '/^[a-z][a-z0-9+.-]*:/i', $input );

		if ( $is_remote ) {
			$parts = wp_parse_url( $input );

			if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
				return self::error( 'seomila_redirect_source_invalid', __( 'Enter a valid site-relative path such as /old-page/.', 'seomila' ) );
			}

			$scheme = strtolower( \SeoMila\Core\Value::string( ( $parts['scheme'] ?? '' ) ) );

			if ( '' !== $scheme && ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
				return self::error( 'seomila_redirect_source_scheme', __( 'The source URL must use http or https.', 'seomila' ) );
			}

			if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
				return self::error( 'seomila_redirect_source_invalid', __( 'Enter a valid site-relative path such as /old-page/.', 'seomila' ) );
			}

			$host = self::normalizeHost( \SeoMila\Core\Value::string( $parts['host'] ) );

			if ( null === $host ) {
				return self::error( 'seomila_redirect_source_invalid', __( 'Enter a valid site-relative path such as /old-page/.', 'seomila' ) );
			}

			if ( ! self::isHomeHost( $host, $home_url ) ) {
				return self::error( 'seomila_redirect_source_external', __( 'The source must be on this site. Enter only the path, or a full URL on this site.', 'seomila' ) );
			}

			$path = isset( $parts['path'] ) && '' !== \SeoMila\Core\Value::string( $parts['path'] ) ? \SeoMila\Core\Value::string( $parts['path'] ) : '/';
		} else {
			$path = $input;
		}

		if ( ! str_starts_with( $path, '/' ) ) {
			$path = '/' . $path;
		}

		if ( str_contains( $path, '?' ) || str_contains( $path, '#' ) ) {
			return self::error( 'seomila_redirect_source_query', __( 'The source must be a path without a query string or fragment. Redirect rules match paths only in this version.', 'seomila' ) );
		}

		$decoded = PathNormalizer::decodePath( $path );

		if ( ! self::isValidUtf8( $decoded ) || str_contains( $decoded, '\\' ) ) {
			return self::error( 'seomila_redirect_source_invalid', __( 'The source contains characters that are not allowed in a URL path. Encode spaces as %20.', 'seomila' ) );
		}

		if ( PathNormalizer::hasDotSegments( $decoded ) ) {
			return self::error( 'seomila_redirect_source_dots', __( 'The source path cannot contain "." or ".." segments.', 'seomila' ) );
		}

		$relative = PathNormalizer::sourcePath( $decoded, self::homePath( $home_url ) );

		if ( '/' === $relative ) {
			return self::error( 'seomila_redirect_source_home', __( 'The home page cannot be used as a redirect source.', 'seomila' ) );
		}

		if ( self::isReservedPath( $relative ) ) {
			return self::error( 'seomila_redirect_source_reserved', __( 'This path belongs to WordPress system routes and cannot be redirected.', 'seomila' ) );
		}

		if ( mb_strlen( $relative ) > self::SOURCE_MAX_LENGTH ) {
			return self::error( 'seomila_redirect_source_length', sprintf( /* translators: %d: maximum number of characters. */ __( 'The source path is too long. The maximum is %d characters.', 'seomila' ), self::SOURCE_MAX_LENGTH ) );
		}

		return $relative;
	}

	/**
	 * Validate and normalize a redirect target.
	 *
	 * @param string $input              Raw target input.
	 * @param bool   $external_confirmed Whether the administrator confirmed an external destination.
	 * @param string $home_url           Home URL. Defaults to the current site.
	 * @return array{target_url: string, is_external: bool}|\WP_Error Normalized target or error.
	 */
	public static function normalizeTarget( string $input, bool $external_confirmed, string $home_url = '' ) {
		$input = trim( $input );

		if ( '' === $input ) {
			return self::error( 'seomila_redirect_target_empty', __( 'Enter a destination URL or choose 410 Gone as the status.', 'seomila' ) );
		}

		if ( ! self::hasValidRawCharacters( $input ) ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'The destination contains characters that are not allowed in a URL. Encode spaces as %20.', 'seomila' ) );
		}

		if ( str_starts_with( $input, '//' ) ) {
			return self::error( 'seomila_redirect_target_ambiguous', __( 'Protocol-relative destinations are not supported. Use a full http(s) URL or a site-relative path.', 'seomila' ) );
		}

		$home_path = self::homePath( $home_url );
		$is_remote = 1 === preg_match( '/^[a-z][a-z0-9+.-]*:/i', $input );

		if ( $is_remote ) {
			return self::normalizeAbsoluteTarget( $input, $external_confirmed, $home_url, $home_path );
		}

		if ( ! str_starts_with( $input, '/' ) ) {
			return self::error( 'seomila_redirect_target_relative', __( 'A local destination must start with /. For another domain, enter a full https:// URL and confirm that it is external.', 'seomila' ) );
		}

		$parts = wp_parse_url( $input );

		if ( ! is_array( $parts ) || isset( $parts['host'] ) || isset( $parts['scheme'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'Enter a valid local path starting with / or a full http(s) URL.', 'seomila' ) );
		}

		$path  = isset( $parts['path'] ) ? \SeoMila\Core\Value::string( $parts['path'] ) : '';
		$local = self::normalizeLocalParts( $path, $parts, $home_path );

		if ( is_wp_error( $local ) ) {
			return $local;
		}

		if ( mb_strlen( $local ) > self::TARGET_MAX_LENGTH ) {
			return self::error( 'seomila_redirect_target_length', sprintf( /* translators: %d: maximum number of characters. */ __( 'The destination URL is too long. The maximum is %d characters.', 'seomila' ), self::TARGET_MAX_LENGTH ) );
		}

		return array(
			'target_url'  => $local,
			'is_external' => false,
		);
	}

	/**
	 * Whether a normalized path is reserved for WordPress or plugin routes.
	 *
	 * @param string $normalized_path Normalized site-relative path.
	 * @return bool
	 */
	public static function isReservedPath( string $normalized_path ): bool {
		if ( '/' === $normalized_path || '' === $normalized_path ) {
			return true;
		}

		$first = strtolower( explode( '/', ltrim( $normalized_path, '/' ) )[0] );

		if ( in_array( $first, array( 'wp-admin', 'wp-json', 'wp-content', 'wp-includes', 'robots.txt', 'llms.txt', 'favicon.ico', 'xmlrpc.php' ), true ) ) {
			return true;
		}

		if ( str_starts_with( $first, 'wp-admin' ) || str_starts_with( $first, 'wp-sitemap' ) ) {
			return true;
		}

		return 1 === preg_match( '/^wp-[a-z0-9_-]+\.php$/', $first );
	}

	/**
	 * Extract normalized host from a home URL.
	 *
	 * @param string $home_url Home URL.
	 * @return string
	 */
	private static function homeHost( string $home_url ): string {
		$home_url = '' !== $home_url ? $home_url : home_url( '/' );
		$host     = wp_parse_url( $home_url, PHP_URL_HOST );
		$host     = is_string( $host ) ? self::normalizeHost( $host ) : null;

		return null !== $host ? $host : '';
	}

	/**
	 * Whether a normalized host equals the home host.
	 *
	 * @param string $host     Normalized host.
	 * @param string $home_url Home URL.
	 * @return bool
	 */
	private static function isHomeHost( string $host, string $home_url ): bool {
		$home_host = self::homeHost( $home_url );

		return '' !== $home_host && $host === $home_host;
	}

	/**
	 * Validate and normalize an absolute target URL.
	 *
	 * @param string $input              Absolute URL.
	 * @param bool   $external_confirmed Whether external destinations are confirmed.
	 * @param string $home_url           Home URL.
	 * @param string $home_path          Normalized home path.
	 * @return array{target_url: string, is_external: bool}|\WP_Error
	 */
	private static function normalizeAbsoluteTarget( string $input, bool $external_confirmed, string $home_url, string $home_path ) {
		$parts = wp_parse_url( $input );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'Enter a valid local path starting with / or a full http(s) URL.', 'seomila' ) );
		}

		$scheme = strtolower( \SeoMila\Core\Value::string( $parts['scheme'] ) );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return self::error( 'seomila_redirect_target_scheme', __( 'The destination URL must use http or https.', 'seomila' ) );
		}

		if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return self::error( 'seomila_redirect_target_userinfo', __( 'The destination URL cannot contain a username or password.', 'seomila' ) );
		}

		$host = self::normalizeHost( \SeoMila\Core\Value::string( $parts['host'] ) );

		if ( null === $host ) {
			return self::error( 'seomila_redirect_target_host', __( 'The destination URL has an invalid host name.', 'seomila' ) );
		}

		$port = self::validatePort( $parts );

		if ( is_wp_error( $port ) ) {
			return $port;
		}

		if ( self::isHomeHost( $host, $home_url ) ) {
			$path  = isset( $parts['path'] ) && '' !== \SeoMila\Core\Value::string( $parts['path'] ) ? \SeoMila\Core\Value::string( $parts['path'] ) : '/';
			$local = self::normalizeLocalParts( $path, $parts, $home_path );

			if ( is_wp_error( $local ) ) {
				return $local;
			}

			if ( mb_strlen( $local ) > self::TARGET_MAX_LENGTH ) {
				return self::error( 'seomila_redirect_target_length', sprintf( /* translators: %d: maximum number of characters. */ __( 'The destination URL is too long. The maximum is %d characters.', 'seomila' ), self::TARGET_MAX_LENGTH ) );
			}

			return array(
				'target_url'  => $local,
				'is_external' => false,
			);
		}

		if ( ! $external_confirmed ) {
			return self::error( 'seomila_redirect_target_external', __( 'This destination is on another domain. Tick "External destination" to confirm it.', 'seomila' ) );
		}

		$clean = esc_url_raw( $input, array( 'http', 'https' ) );

		if ( '' === $clean ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'Enter a valid local path starting with / or a full http(s) URL.', 'seomila' ) );
		}

		$clean_parts = wp_parse_url( $clean );

		if ( ! is_array( $clean_parts ) || empty( $clean_parts['host'] ) || empty( $clean_parts['scheme'] ) || isset( $clean_parts['user'] ) || isset( $clean_parts['pass'] ) ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'Enter a valid local path starting with / or a full http(s) URL.', 'seomila' ) );
		}

		$clean_host = self::normalizeHost( \SeoMila\Core\Value::string( $clean_parts['host'] ) );

		if ( null === $clean_host || $clean_host !== $host ) {
			return self::error( 'seomila_redirect_target_host', __( 'The destination URL has an invalid host name.', 'seomila' ) );
		}

		$clean_port = self::validatePort( $clean_parts );

		if ( is_wp_error( $clean_port ) ) {
			return $clean_port;
		}

		$raw_path    = isset( $clean_parts['path'] ) && '' !== \SeoMila\Core\Value::string( $clean_parts['path'] ) ? \SeoMila\Core\Value::string( $clean_parts['path'] ) : '/';
		$normalized  = PathNormalizer::normalizePath( $raw_path, true );
		$query       = isset( $clean_parts['query'] ) && '' !== \SeoMila\Core\Value::string( $clean_parts['query'] ) ? '?' . \SeoMila\Core\Value::string( $clean_parts['query'] ) : '';
		$fragment    = isset( $clean_parts['fragment'] ) && '' !== \SeoMila\Core\Value::string( $clean_parts['fragment'] ) ? '#' . \SeoMila\Core\Value::string( $clean_parts['fragment'] ) : '';
		$port_suffix = '' !== $clean_port ? ':' . $clean_port : '';
		$normalized  = $scheme . '://' . $host . $port_suffix . $normalized . $query . $fragment;

		if ( mb_strlen( $normalized ) > self::TARGET_MAX_LENGTH ) {
			return self::error( 'seomila_redirect_target_length', sprintf( /* translators: %d: maximum number of characters. */ __( 'The destination URL is too long. The maximum is %d characters.', 'seomila' ), self::TARGET_MAX_LENGTH ) );
		}

		return array(
			'target_url'  => $normalized,
			'is_external' => true,
		);
	}

	/**
	 * Normalize a local path with its optional query and fragment.
	 *
	 * @param string               $path      Raw path.
	 * @param array<string, mixed> $parts     Parsed URL parts.
	 * @param string               $home_path Normalized home path.
	 * @return string|\WP_Error
	 */
	private static function normalizeLocalParts( string $path, array $parts, string $home_path ) {
		if ( '' === $path || '/' !== $path[0] ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'Enter a valid local path starting with / or a full http(s) URL.', 'seomila' ) );
		}

		$decoded = PathNormalizer::decodePath( $path );

		if ( ! self::isValidUtf8( $decoded ) || str_contains( $decoded, '\\' ) ) {
			return self::error( 'seomila_redirect_target_invalid', __( 'The destination contains characters that are not allowed in a URL. Encode spaces as %20.', 'seomila' ) );
		}

		if ( PathNormalizer::hasDotSegments( $decoded ) ) {
			return self::error( 'seomila_redirect_target_dots', __( 'The destination path cannot contain "." or ".." segments.', 'seomila' ) );
		}

		$normalized = PathNormalizer::targetPath( $decoded, $home_path );
		$query      = isset( $parts['query'] ) && '' !== \SeoMila\Core\Value::string( $parts['query'] ) ? '?' . \SeoMila\Core\Value::string( $parts['query'] ) : '';
		$fragment   = isset( $parts['fragment'] ) && '' !== \SeoMila\Core\Value::string( $parts['fragment'] ) ? '#' . \SeoMila\Core\Value::string( $parts['fragment'] ) : '';

		return $normalized . $query . $fragment;
	}

	/**
	 * Check raw URL characters before parsing.
	 *
	 * @param string $value Input value.
	 * @return bool
	 */
	private static function hasValidRawCharacters( string $value ): bool {
		if ( ! self::isValidUtf8( $value ) ) {
			return false;
		}

		if ( 1 === preg_match( '/[\p{Z}\p{C}]/u', $value ) ) {
			return false;
		}

		return 1 !== preg_match( '/[<>"\'`\\\\]/', $value );
	}

	/**
	 * Validate UTF-8 bytes.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private static function isValidUtf8( string $value ): bool {
		return 1 === preg_match( '//u', $value );
	}

	/**
	 * Normalize and validate a host name or bracketed IPv6 literal.
	 *
	 * @param string $host Raw host.
	 * @return string|null
	 */
	private static function normalizeHost( string $host ): ?string {
		$host = strtolower( rtrim( trim( $host ), '.' ) );

		if ( '' === $host ) {
			return null;
		}

		if ( str_starts_with( $host, '[' ) || str_ends_with( $host, ']' ) ) {
			if ( ! str_starts_with( $host, '[' ) || ! str_ends_with( $host, ']' ) ) {
				return null;
			}

			$ipv6 = substr( $host, 1, -1 );

			return false !== filter_var( $ipv6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? '[' . $ipv6 . ']' : null;
		}

		if ( 1 !== preg_match( '/^[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?(?:\.[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?)*$/u', $host ) ) {
			return null;
		}

		return $host;
	}

	/**
	 * Validate a parsed URL port and return it as a string.
	 *
	 * @param array<string, mixed> $parts Parsed URL parts.
	 * @return string|\WP_Error Empty string when no port is present.
	 */
	private static function validatePort( array $parts ) {
		if ( ! isset( $parts['port'] ) ) {
			return '';
		}

		$port = \SeoMila\Core\Value::int( $parts['port'] );

		if ( $port < 1 || $port > 65535 ) {
			return self::error( 'seomila_redirect_target_port', __( 'The destination URL has an invalid port number.', 'seomila' ) );
		}

		return \SeoMila\Core\Value::string( $port );
	}

	/**
	 * Build a translated validation error.
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @return \WP_Error
	 */
	private static function error( string $code, string $message ): \WP_Error {
		return new \WP_Error( $code, $message );
	}
}
