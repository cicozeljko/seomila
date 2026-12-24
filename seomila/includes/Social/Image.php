<?php
/**
 * Social image resolution.
 *
 * @package SeoMila
 */

namespace SeoMila\Social;

use SeoMila\Core\Value;
use SeoMila\Metadata\Fields;
use SeoMila\Metadata\TermFields;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the image used for Open Graph and Twitter Cards.
 *
 * Order: custom social image → featured/term image → default social image.
 */
final class Image {

	/**
	 * Resolve the social image URL for a post.
	 *
	 * @param int                  $post_id  Post ID.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Empty when no valid image exists.
	 */
	public static function resolve( int $post_id, array $settings ): string {
		$values = Fields::all( $post_id );
		$custom = self::attachmentUrl( Value::int( $values[ Fields::SOCIAL_IMAGE ] ?? 0 ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$featured = get_the_post_thumbnail_url( $post_id, 'large' );

		if ( is_string( $featured ) && '' !== $featured ) {
			return $featured;
		}

		return self::attachmentUrl( Value::int( $settings['default_social_image'] ?? 0 ) );
	}

	/**
	 * Resolve the social image URL for a taxonomy term archive.
	 *
	 * Order: custom term social image → WooCommerce term thumbnail → default
	 * social image from the settings.
	 *
	 * @param \WP_Term             $term     Term object.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string Empty when no valid image exists.
	 */
	public static function resolveTerm( \WP_Term $term, array $settings ): string {
		$values = TermFields::all( $term->term_id );
		$custom = self::attachmentUrl( Value::int( $values[ Fields::SOCIAL_IMAGE ] ?? 0 ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$thumbnail_id = Value::int( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
		$thumbnail    = self::attachmentUrl( $thumbnail_id );

		if ( '' !== $thumbnail ) {
			return $thumbnail;
		}

		return self::attachmentUrl( Value::int( $settings['default_social_image'] ?? 0 ) );
	}

	/**
	 * URL of an image attachment, or an empty string.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	private static function attachmentUrl( int $attachment_id ): string {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'large' );

		if ( ! is_string( $url ) || '' === $url ) {
			$url = wp_get_attachment_image_url( $attachment_id, 'full' );
		}

		return is_string( $url ) ? $url : '';
	}
}
