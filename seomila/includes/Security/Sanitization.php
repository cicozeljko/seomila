<?php
/**
 * Value sanitizers.
 *
 * @package SeoMila
 */

namespace SeoMila\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Converts untrusted values into safe, typed values.
 *
 * Everything returned here is safe to store; escaping still happens at output.
 */
final class Sanitization {

	/**
	 * Single-line text with an optional length limit.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $limit Maximum length in characters.
	 * @return string
	 */
	public static function text( $value, int $limit = 200 ): string {
		$text = is_scalar( $value ) ? (string) $value : '';
		$text = sanitize_text_field( $text );

		return self::truncate( $text, $limit );
	}

	/**
	 * Multi-line text with an optional length limit.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $limit Maximum length in characters.
	 * @return string
	 */
	public static function multiline( $value, int $limit = 300 ): string {
		$text = is_scalar( $value ) ? (string) $value : '';
		$text = sanitize_textarea_field( $text );

		return self::truncate( $text, $limit );
	}

	/**
	 * Absolute http(s) URL or an empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function url( $value ): string {
		$url = is_string( $value ) ? trim( $value ) : '';

		if ( '' === $url ) {
			return '';
		}

		$url = esc_url_raw( $url, array( 'http', 'https' ) );

		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return '';
		}

		$host = (string) $parts['host'];

		// esc_url_raw() prefixes schemeless input, so a host must still be a
		// plausible domain or IP address: letters, digits, dots and hyphens.
		if ( ! preg_match( '/^(?:\[[0-9a-f:]+\]|[\p{L}\p{N}](?:[\p{L}\p{N}.-]*[\p{L}\p{N}])?)$/iu', $host ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * Attachment ID of an image, or 0.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function attachmentId( $value ): int {
		$id = \SeoMila\Core\Value::absint( $value );

		if ( $id <= 0 ) {
			return 0;
		}

		return wp_attachment_is_image( $id ) ? $id : 0;
	}

	/**
	 * Boolean from common form encodings.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function bool( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) ) {
			return 0 !== $value;
		}

		$value = strtolower( trim( \SeoMila\Core\Value::string( $value ) ) );

		return in_array( $value, array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * Value restricted to a whitelist.
	 *
	 * @param mixed    $value    Raw value.
	 * @param string[] $allowed  Allowed values.
	 * @param string   $fallback Returned when the value is not allowed.
	 * @return string
	 */
	public static function enum( $value, array $allowed, string $fallback ): string {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * List of post type names limited to known public types.
	 *
	 * @param mixed    $value   Raw value (array or single string).
	 * @param string[] $allowed Allowed post types; public types when null.
	 * @return string[]
	 */
	public static function postTypeList( $value, $allowed = null ): array {
		$allowed = is_array( $allowed ) ? $allowed : self::publicPostTypes();

		if ( is_array( $value ) ) {
			$candidates = $value;
		} elseif ( is_string( $value ) && '' !== $value ) {
			$candidates = array( $value );
		} else {
			$candidates = array();
		}

		$picked = array();

		foreach ( $candidates as $candidate ) {
			if ( ! is_string( $candidate ) ) {
				continue;
			}

			$name = sanitize_key( $candidate );

			if ( '' !== $name ) {
				$picked[ $name ] = true;
			}
		}

		$result = array();

		foreach ( $allowed as $name ) {
			if ( isset( $picked[ $name ] ) ) {
				$result[] = $name;
			}
		}

		return $result;
	}

	/**
	 * Public post types that can hold SEO fields.
	 *
	 * Attachments are excluded: they are not editable documents.
	 *
	 * @return string[]
	 */
	public static function publicPostTypes(): array {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		$names = array();

		foreach ( $types as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}

			$names[] = $type->name;
		}

		return $names;
	}

	/**
	 * Cut a string to a character limit.
	 *
	 * @param string $value Value.
	 * @param int    $limit Maximum length.
	 * @return string
	 */
	private static function truncate( string $value, int $limit ): string {
		if ( $limit <= 0 ) {
			return '';
		}

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $limit );
		}

		return substr( $value, 0, $limit );
	}
}
