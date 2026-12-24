<?php
/**
 * Title resolution.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Core\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the SEO title for a singular document.
 *
 * Order: custom title → template → nothing (the core title is kept).
 */
final class Title {

	/**
	 * Resolve the title for a post.
	 *
	 * @param \WP_Post             $post     Post object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Empty when the core title should be kept.
	 */
	public static function resolve( \WP_Post $post, array $settings ): string {
		$custom = trim( Value::string( Fields::value( $post->ID, Fields::TITLE ) ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$template = Value::string( $settings['title_template'] ?? '' );

		if ( '' === $template ) {
			return '';
		}

		$title = trim( get_the_title( $post ) );

		if ( '' === $title ) {
			return '';
		}

		return self::fill( $template, $title, $settings, $post );
	}

	/**
	 * Resolve the title for a taxonomy term archive.
	 *
	 * @param \WP_Term             $term     Term object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Empty when the core title should be kept.
	 */
	public static function resolveTerm( \WP_Term $term, array $settings ): string {
		$custom = trim( Value::string( TermFields::value( $term->term_id, Fields::TITLE ) ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$template = Value::string( $settings['title_template'] ?? '' );

		if ( '' === $template ) {
			return '';
		}

		$title = trim( (string) $term->name );

		if ( '' === $title ) {
			return '';
		}

		return self::fillTerm( $template, $title, $settings );
	}

	/**
	 * Replace the supported placeholders in a template.
	 *
	 * Unknown `{placeholder}` tokens are removed, never evaluated.
	 *
	 * @param string               $template Template text.
	 * @param string               $title    Document title for {title}.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param \WP_Post             $post     Post object.
	 * @return string
	 */
	public static function fill( string $template, string $title, array $settings, \WP_Post $post ): string {
		$category = '';

		if ( 'post' === $post->post_type ) {
			$categories = get_the_category( $post->ID );

			if ( is_array( $categories ) && isset( $categories[0] ) ) {
				$category = (string) $categories[0]->name;
			}
		}

		return self::compose( $template, $title, $settings, $category );
	}

	/**
	 * Replace the supported placeholders for a term archive.
	 *
	 * A term archive has no separate category context: {title} already is the
	 * term name, so {category} is left empty to avoid repeating it.
	 *
	 * @param string               $template Template text.
	 * @param string               $title    Term name for {title}.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public static function fillTerm( string $template, string $title, array $settings ): string {
		return self::compose( $template, $title, $settings, '' );
	}

	/**
	 * Replace the supported placeholders in a template.
	 *
	 * @param string               $template Template text.
	 * @param string               $title    Document title for {title}.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $category Category name for {category}.
	 * @return string
	 */
	private static function compose( string $template, string $title, array $settings, string $category ): string {
		$site_name = trim( Value::string( $settings['site_name'] ?? '' ) );

		if ( '' === $site_name ) {
			$site_name = (string) get_bloginfo( 'name' );
		}

		$separator = Value::string( $settings['separator'] ?? '-' );

		$text = strtr(
			$template,
			array(
				'{title}'     => $title,
				'{site_name}' => $site_name,
				'{separator}' => $separator,
				'{category}'  => $category,
			)
		);

		$text = (string) preg_replace( '/\{[a-z0-9_]+\}/i', '', $text );
		$text = (string) preg_replace( '/\s+/u', ' ', $text );
		$text = trim( $text );

		if ( '' !== $separator ) {
			$quoted = preg_quote( $separator, '/' );

			$text = (string) preg_replace( '/^(?:\s*' . $quoted . ')+\s*/u', '', $text );
			$text = (string) preg_replace( '/\s*(?:' . $quoted . '\s*)+$/u', '', $text );
		}

		return trim( $text );
	}
}
