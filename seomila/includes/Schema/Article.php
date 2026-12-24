<?php
/**
 * Article node.
 *
 * @package SeoMila
 */

namespace SeoMila\Schema;

use SeoMila\Metadata\Description;
use SeoMila\Metadata\Fields;
use SeoMila\Metadata\Title;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Article or BlogPosting node for a singular document.
 */
final class Article {

	/**
	 * Build the node.
	 *
	 * @param \WP_Post             $post         Post object.
	 * @param array<string, mixed> $settings     Plugin settings.
	 * @param string|null          $publisher_id @id of the identity node.
	 * @return array<string, mixed>|null Null when there is no headline.
	 */
	public static function build( \WP_Post $post, array $settings, ?string $publisher_id ): ?array {
		$headline = Title::resolve( $post, $settings );

		if ( '' === $headline ) {
			$headline = trim( get_the_title( $post ) );
		}

		if ( '' === $headline ) {
			return null;
		}

		$permalink = get_permalink( $post );

		if ( ! is_string( $permalink ) || '' === $permalink ) {
			return null;
		}

		$node = array(
			'@type'            => 'post' === $post->post_type ? 'BlogPosting' : 'Article',
			'@id'              => $permalink . '#article',
			'headline'         => $headline,
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $permalink,
			),
		);

		$description = Description::resolve( $post, $settings );

		if ( '' !== $description ) {
			$node['description'] = $description;
		}

		$author = self::author( $post );

		if ( array() !== $author ) {
			$node['author'] = $author;
		}

		if ( null !== $publisher_id ) {
			$node['publisher'] = array( '@id' => $publisher_id );
		}

		$published = get_the_date( 'c', $post );

		if ( is_string( $published ) && '' !== $published ) {
			$node['datePublished'] = $published;
		}

		$modified = get_the_modified_date( 'c', $post );

		if ( is_string( $modified ) && '' !== $modified ) {
			$node['dateModified'] = $modified;
		}

		$image = self::image( $post );

		if ( '' !== $image ) {
			$node['image'] = $image;
		}

		return $node;
	}

	/**
	 * Author node from the real post author.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array<string, mixed>
	 */
	private static function author( \WP_Post $post ): array {
		$author_id = (int) $post->post_author;

		if ( $author_id <= 0 ) {
			return array();
		}

		$name = get_the_author_meta( 'display_name', $author_id );

		if ( ! is_string( $name ) || '' === trim( $name ) ) {
			return array();
		}

		$author = array(
			'@type' => 'Person',
			'name'  => trim( $name ),
		);

		$url = get_author_posts_url( $author_id );

		if ( is_string( $url ) && '' !== $url ) {
			$author['url'] = $url;
		}

		return $author;
	}

	/**
	 * Main image: featured image first, then the custom social image.
	 *
	 * The site default image is not used here: it does not belong to the article.
	 *
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	private static function image( \WP_Post $post ): string {
		$featured = get_the_post_thumbnail_url( $post->ID, 'large' );

		if ( is_string( $featured ) && '' !== $featured ) {
			return $featured;
		}

		$values = Fields::all( $post->ID );
		$custom = \SeoMila\Core\Value::int( $values[ Fields::SOCIAL_IMAGE ] ?? 0 );

		if ( $custom <= 0 || ! wp_attachment_is_image( $custom ) ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $custom, 'large' );

		return is_string( $url ) ? $url : '';
	}
}
