<?php
/**
 * Plain text helpers.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

defined( 'ABSPATH' ) || exit;

/**
 * Turns stored content into clean plain text.
 *
 * Used by the description resolver and the content analysis so both see the same
 * text: no markup, no shortcodes, no HTML entities and no leftover shortcode
 * tokens.
 */
final class Text {

	/**
	 * Convert content to normalised plain text.
	 *
	 * @param string $content Raw content.
	 * @return string
	 */
	public static function plain( string $content ): string {
		$text = strip_shortcodes( $content );
		$text = wp_strip_all_tags( $text, true );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$text = str_replace( "\xC2\xA0", ' ', $text );

		// Remove shortcode tokens that were never registered on this request,
		// for example "[plugin_shortcode]" or "[plugin attr=1]". Plain words in
		// brackets ("[1]", "[Note]") are kept because they carry no separator.
		$text = (string) preg_replace( '/\[[a-z0-9]+[_-][a-z0-9_-]*(?:\s[^\]]*)?\]/i', ' ', $text );
		$text = (string) preg_replace( '/\[[a-z0-9_-]+\s+[^\]]*\]/i', ' ', $text );

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Word count of plain text.
	 *
	 * @param string $text Plain text.
	 * @return int
	 */
	public static function words( string $text ): int {
		if ( '' === $text ) {
			return 0;
		}

		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );

		return is_array( $words ) ? count( $words ) : 0;
	}

	/**
	 * Case-insensitive search.
	 *
	 * @param string $haystack Text.
	 * @param string $needle   Keyword.
	 * @return int|false
	 */
	public static function find( string $haystack, string $needle ) {
		return function_exists( 'mb_stripos' ) ? mb_stripos( $haystack, $needle ) : stripos( $haystack, $needle );
	}

	/**
	 * Character length.
	 *
	 * @param string $value Text.
	 * @return int
	 */
	public static function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	}
}
