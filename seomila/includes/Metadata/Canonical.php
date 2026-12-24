<?php
/**
 * Canonical URL resolution.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the canonical URL override.
 *
 * The core rel_canonical output is left in place unless a valid override exists,
 * so a page never has two canonical links.
 */
final class Canonical {

	/**
	 * Valid override for a post, or an empty string.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function override( int $post_id ): string {
		return Sanitization::url( Fields::value( $post_id, Fields::CANONICAL ) );
	}

	/**
	 * Valid canonical override for a term, or an empty string.
	 *
	 * @param \WP_Term $term Term object.
	 * @return string
	 */
	public static function overrideTerm( \WP_Term $term ): string {
		return Sanitization::url( TermFields::value( $term->term_id, Fields::CANONICAL ) );
	}
}
