<?php
/**
 * Open Graph tags.
 *
 * @package SeoMila
 */

namespace SeoMila\Social;

use SeoMila\Metadata\Context;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Open Graph tag set for a singular document.
 */
final class OpenGraph {

	/**
	 * Build the tags.
	 *
	 * Empty values are omitted, so no invalid markup is produced.
	 *
	 * @param \WP_Post             $post     Post object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $image    Resolved image URL, may be empty.
	 * @return array<string, string> Property => content.
	 */
	public static function tags( \WP_Post $post, array $settings, string $image = '' ): array {
		return self::tagsForContext( Context::forPost( $post ), $settings, $image );
	}

	/**
	 * Build the Open Graph tags for a taxonomy term archive.
	 *
	 * @param \WP_Term             $term     Term object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $image    Resolved image URL, may be empty.
	 * @return array<string, string> Property => content.
	 */
	public static function tagsForTerm( \WP_Term $term, array $settings, string $image = '' ): array {
		return self::tagsForContext( Context::forTerm( $term ), $settings, $image );
	}

	/**
	 * Build the Open Graph tags for a resolved SEO context.
	 *
	 * @param Context              $context  SEO context.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $image    Resolved image URL, may be empty.
	 * @return array<string, string> Property => content.
	 */
	public static function tagsForContext( Context $context, array $settings, string $image = '' ): array {
		$site_name = trim( \SeoMila\Core\Value::string( $settings['site_name'] ?? '' ) );

		if ( '' === $site_name ) {
			$site_name = (string) get_bloginfo( 'name' );
		}

		$post = $context->post();

		$tags = array(
			'og:type'        => null !== $post && 'post' === $post->post_type ? 'article' : 'website',
			'og:title'       => $context->socialTitle( $settings ),
			'og:description' => $context->socialDescription( $settings ),
			'og:url'         => $context->url(),
			'og:site_name'   => $site_name,
			'og:image'       => $image,
		);

		return array_filter(
			$tags,
			static function ( $value ) {
				return '' !== $value;
			}
		);
	}
}
