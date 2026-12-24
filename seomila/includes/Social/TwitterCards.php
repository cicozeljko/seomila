<?php
/**
 * Twitter Card tags.
 *
 * @package SeoMila
 */

namespace SeoMila\Social;

use SeoMila\Metadata\Context;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Twitter Card tag set for a singular document.
 */
final class TwitterCards {

	/**
	 * Build the tags.
	 *
	 * @param \WP_Post             $post     Post object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $image    Resolved image URL, may be empty.
	 * @return array<string, string> Name => content.
	 */
	public static function tags( \WP_Post $post, array $settings, string $image = '' ): array {
		return self::tagsForContext( Context::forPost( $post ), $settings, $image );
	}

	/**
	 * Build the Twitter Card tags for a taxonomy term archive.
	 *
	 * @param \WP_Term             $term     Term object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $image    Resolved image URL, may be empty.
	 * @return array<string, string> Name => content.
	 */
	public static function tagsForTerm( \WP_Term $term, array $settings, string $image = '' ): array {
		return self::tagsForContext( Context::forTerm( $term ), $settings, $image );
	}

	/**
	 * Build the Twitter Card tags for a resolved SEO context.
	 *
	 * @param Context              $context  SEO context.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $image    Resolved image URL, may be empty.
	 * @return array<string, string> Name => content.
	 */
	public static function tagsForContext( Context $context, array $settings, string $image = '' ): array {
		$tags = array(
			'twitter:card'        => '' === $image ? 'summary' : 'summary_large_image',
			'twitter:title'       => $context->socialTitle( $settings ),
			'twitter:description' => $context->socialDescription( $settings ),
			'twitter:image'       => $image,
		);

		return array_filter(
			$tags,
			static function ( $value ) {
				return '' !== $value;
			}
		);
	}
}
