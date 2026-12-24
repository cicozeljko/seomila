<?php
/**
 * URL path normalization for redirect matching and storage.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Normalizes request and stored paths so equality and prefix matching are
 * predictable across trailing slashes, percent-encoding, UTF-8 slugs and
 * subdirectory installations.
 */
final class PathNormalizer {

	/**
	 * Placeholder origin used only to parse relative URLs with wp_parse_url().
	 */
	public const PLACEHOLDER_ORIGIN = 'http://seomila.invalid';

	/**
	 * Hash a normalized path for indexed lookups.
	 *
	 * @param string $path Normalized path.
	 * @return string
	 */
	public static function hash( string $path ): string {
		return hash( 'sha256', $path );
	}

	/**
	 * Decode unreserved ASCII bytes and non-ASCII UTF-8 bytes while keeping
	 * reserved percent-encoded bytes (such as %2F and %3F) encoded.
	 *
	 * @param string $path Raw path.
	 * @return string
	 */
	public static function decodePath( string $path ): string {
		$decoded = preg_replace_callback(
			'/%([0-9A-Fa-f]{2})/',
			static function ( array $matches ): string {
				$hex = strtoupper( $matches[1] );
				$dec = intval( hexdec( $hex ) );

				if ( $dec < 0x80 ) {
					$char = chr( $dec );

					if ( preg_match( '/^[A-Za-z0-9\-._~]$/', $char ) ) {
						return $char;
					}

					return '%' . $hex;
				}

				return chr( $dec );
			},
			$path
		);

		return is_string( $decoded ) ? $decoded : $path;
	}

	/**
	 * Normalize a path to a leading slash, collapsed slashes, resolved dot
	 * segments and an optional trailing slash.
	 *
	 * @param string $path                    Raw path.
	 * @param bool   $preserve_trailing_slash Keep a trailing slash when present.
	 * @return string
	 */
	public static function normalizePath( string $path, bool $preserve_trailing_slash = false ): string {
		$path = self::decodePath( $path );
		$path = str_replace( '\\', '/', $path );
		$path = \SeoMila\Core\Value::string( preg_replace( '/[\x00-\x1F\x7F]+/', '', $path ) );

		if ( '' === $path || '/' !== $path[0] ) {
			$path = '/' . ltrim( $path, '/' );
		}

		$had_trailing = str_ends_with( $path, '/' );
		$segments     = explode( '/', $path );
		$clean        = array();

		foreach ( $segments as $segment ) {
			if ( '' === $segment || '.' === $segment ) {
				continue;
			}

			if ( '..' === $segment ) {
				array_pop( $clean );
				continue;
			}

			$clean[] = $segment;
		}

		$normalized = '/' . implode( '/', $clean );

		if ( $preserve_trailing_slash && $had_trailing && '/' !== $normalized ) {
			$normalized .= '/';
		}

		return $normalized;
	}

	/**
	 * Whether a decoded path contains a literal "." or ".." segment.
	 *
	 * @param string $path Decoded path.
	 * @return bool
	 */
	public static function hasDotSegments( string $path ): bool {
		foreach ( explode( '/', $path ) as $segment ) {
			if ( '.' === $segment || '..' === $segment ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Normalized home path from a home URL, or "/" for a root installation.
	 *
	 * @param string $home_url Home URL. Defaults to the current site.
	 * @return string
	 */
	public static function homePathFromUrl( string $home_url = '' ): string {
		$home_url = '' !== $home_url ? $home_url : home_url( '/' );
		$path     = wp_parse_url( $home_url, PHP_URL_PATH );
		$path     = is_string( $path ) && '' !== $path ? $path : '/';

		return self::normalizePath( $path, false );
	}

	/**
	 * Convert a raw request URI path into a normalized site-relative path.
	 *
	 * @param string $raw_path  Request path.
	 * @param string $home_path Normalized home path.
	 * @return string|null Null when the path is outside the WordPress home path.
	 */
	public static function relativeRequestPath( string $raw_path, string $home_path ): ?string {
		$normalized = self::normalizePath( $raw_path, false );
		$home_path  = self::normalizePath( $home_path, false );

		if ( '/' !== $home_path ) {
			if ( $normalized === $home_path ) {
				return '/';
			}

			if ( ! str_starts_with( $normalized, $home_path . '/' ) ) {
				return null;
			}

			$normalized = substr( $normalized, strlen( $home_path ) );
		}

		return self::normalizePath( $normalized, false );
	}

	/**
	 * Convert an admin-entered source path into the stored site-relative form.
	 * A home subdirectory prefix is removed when present.
	 *
	 * @param string $path      Decoded path.
	 * @param string $home_path Normalized home path.
	 * @return string
	 */
	public static function sourcePath( string $path, string $home_path ): string {
		$normalized = self::normalizePath( $path, false );
		$home_path  = self::normalizePath( $home_path, false );

		if ( '/' !== $home_path && ( $normalized === $home_path || str_starts_with( $normalized, $home_path . '/' ) ) ) {
			$normalized = substr( $normalized, strlen( $home_path ) );
			$normalized = '' === $normalized ? '/' : '/' . ltrim( $normalized, '/' );
		}

		return self::normalizePath( $normalized, false );
	}

	/**
	 * Convert an admin-entered local target path into the stored form while
	 * preserving a trailing slash. A home subdirectory prefix is removed.
	 *
	 * @param string $path      Decoded path.
	 * @param string $home_path Normalized home path.
	 * @return string
	 */
	public static function targetPath( string $path, string $home_path ): string {
		$normalized = self::normalizePath( $path, true );
		$home_path  = self::normalizePath( $home_path, false );

		if ( '/' !== $home_path && ( $normalized === $home_path || str_starts_with( $normalized, $home_path . '/' ) ) ) {
			$normalized = substr( $normalized, strlen( $home_path ) );
			$normalized = '' === $normalized ? '/' : '/' . ltrim( $normalized, '/' );
		}

		return self::normalizePath( $normalized, true );
	}

	/**
	 * Prefix ancestor paths for a normalized request path, longest first.
	 *
	 * @param string $normalized_path Normalized path.
	 * @return array<int, string> Candidate prefix paths.
	 */
	public static function prefixAncestorPaths( string $normalized_path ): array {
		if ( '/' === $normalized_path ) {
			return array();
		}

		$segments = explode( '/', trim( $normalized_path, '/' ) );
		$total    = count( $segments );
		$paths    = array();

		for ( $index = $total; $index >= 1; $index-- ) {
			$paths[] = '/' . implode( '/', array_slice( $segments, 0, $index ) );
		}

		return $paths;
	}

	/**
	 * Prefix candidate hashes for a normalized request path.
	 *
	 * @param string $normalized_path Normalized path.
	 * @return array<int, string> Hashes of prefix ancestors.
	 */
	public static function prefixAncestorHashes( string $normalized_path ): array {
		return array_map( array( self::class, 'hash' ), self::prefixAncestorPaths( $normalized_path ) );
	}
}
