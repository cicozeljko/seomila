<?php
/**
 * BreadcrumbList node.
 *
 * @package SeoMila
 */

namespace SeoMila\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the breadcrumb node from the real page hierarchy.
 *
 * Only generated when there is a real intermediate step (a category or a page
 * ancestor); a bare "Home → current page" list is not emitted.
 */
final class Breadcrumb {

	/**
	 * Build the node.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array<string, mixed>|null Null when no hierarchy exists.
	 */
	public static function build( \WP_Post $post ): ?array {
		$permalink = get_permalink( $post );

		if ( ! is_string( $permalink ) || '' === $permalink ) {
			return null;
		}

		$items = array(
			array(
				'name' => __( 'Home', 'seomila' ),
				'url'  => home_url( '/' ),
			),
		);

		$items = array_merge( $items, self::ancestors( $post ) );

		$items[] = array(
			'name' => trim( get_the_title( $post ) ),
			'url'  => $permalink,
		);

		$items = array_values(
			array_filter(
				$items,
				static function ( $item ) {
					return '' !== $item['name'] && '' !== $item['url'];
				}
			)
		);

		if ( count( $items ) < 3 ) {
			return null;
		}

		$elements = array();

		foreach ( $items as $index => $item ) {
			$elements[] = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $item['name'],
				'item'     => $item['url'],
			);
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $permalink . '#breadcrumb',
			'itemListElement' => $elements,
		);
	}

	/**
	 * Intermediate steps: the first category, or the page ancestors.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array<int, array{name: string, url: string}>
	 */
	private static function ancestors( \WP_Post $post ): array {
		$steps = array();

		if ( 'post' === $post->post_type ) {
			$categories = get_the_category( $post->ID );

			if ( is_array( $categories ) && isset( $categories[0] ) ) {
				$link = get_category_link( $categories[0] );

				if ( is_string( $link ) && '' !== $link ) {
					$steps[] = array(
						'name' => (string) $categories[0]->name,
						'url'  => $link,
					);
				}
			}

			return $steps;
		}

		$parents = get_post_ancestors( $post );

		foreach ( array_reverse( $parents ) as $parent_id ) {
			$link = get_permalink( $parent_id );

			if ( ! is_string( $link ) || '' === $link ) {
				continue;
			}

			$steps[] = array(
				'name' => trim( get_the_title( $parent_id ) ),
				'url'  => $link,
			);
		}

		return $steps;
	}
}
