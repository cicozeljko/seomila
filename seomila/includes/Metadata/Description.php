<?php
/**
 * Meta description resolution.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Core\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the meta description for a singular document.
 *
 * Order: custom description → excerpt → trimmed content → template → nothing.
 */
final class Description {

	/**
	 * Number of words used for the generated summary.
	 */
	private const SUMMARY_WORDS = 30;

	/**
	 * Resolve the description for a post.
	 *
	 * @param \WP_Post             $post     Post object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Empty when nothing should be printed.
	 */
	public static function resolve( \WP_Post $post, array $settings ): string {
		$custom = trim( Value::string( Fields::value( $post->ID, Fields::DESCRIPTION ) ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$source = has_excerpt( $post ) ? (string) $post->post_excerpt : (string) $post->post_content;
		$source = Text::plain( $source );

		if ( '' !== $source ) {
			$summary = wp_trim_words( $source, self::SUMMARY_WORDS, '…' );

			if ( '' !== $summary ) {
				return $summary;
			}
		}

		$template = trim( Value::string( $settings['description_template'] ?? '' ) );

		if ( '' !== $template ) {
			return self::fromTemplate( $post, $settings );
		}

		return '';
	}

	/**
	 * Resolve the description for a taxonomy term archive.
	 *
	 * @param \WP_Term             $term     Term object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Empty when nothing should be printed.
	 */
	public static function resolveTerm( \WP_Term $term, array $settings ): string {
		$custom = trim( Value::string( TermFields::value( $term->term_id, Fields::DESCRIPTION ) ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$source = Text::plain( (string) $term->description );

		if ( '' !== $source ) {
			$summary = wp_trim_words( $source, self::SUMMARY_WORDS, '…' );

			if ( '' !== $summary ) {
				return $summary;
			}
		}

		$template = trim( Value::string( $settings['description_template'] ?? '' ) );

		if ( '' !== $template ) {
			return Title::fillTerm( $template, trim( (string) $term->name ), $settings );
		}

		return '';
	}

	/**
	 * Build the description from the configured template.
	 *
	 * @param \WP_Post             $post     Post object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public static function fromTemplate( \WP_Post $post, array $settings ): string {
		$template = trim( Value::string( $settings['description_template'] ?? '' ) );

		if ( '' === $template ) {
			return '';
		}

		return Title::fill( $template, get_the_title( $post ), $settings, $post );
	}
}
