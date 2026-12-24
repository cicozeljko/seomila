<?php
/**
 * Sitemap exclusions.
 *
 * @package SeoMila
 */

namespace SeoMila\Sitemap;

use SeoMila\Core\Settings;
use SeoMila\Metadata\Fields;
use SeoMila\Metadata\TermFields;
use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Filters the native WordPress sitemap providers.
 *
 * SeoMila never registers a second sitemap: it only removes post types and
 * posts that the settings exclude.
 */
final class Exclusions {

	/**
	 * Remove post types that are not selected for the sitemap.
	 *
	 * @param array<string, \WP_Post_Type> $post_types Post types keyed by name.
	 * @param array<string, mixed>|null    $settings   Optional settings override.
	 * @return array<string, \WP_Post_Type>
	 */
	public static function filterPostTypes( $post_types, ?array $settings = null ): array {
		if ( ! is_array( $post_types ) ) {
			return array();
		}

		$settings = null === $settings ? Settings::all() : $settings;
		$allowed  = Sanitization::postTypeList( $settings['sitemap_post_types'] ?? array() );

		if ( array() === $allowed ) {
			return array();
		}

		return array_filter(
			$post_types,
			static function ( $name ) use ( $allowed ) {
				return in_array( (string) $name, $allowed, true );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Leave noindex posts out of the sitemap query.
	 *
	 * @param array<string, mixed>      $args      Query arguments.
	 * @param string                    $post_type Post type being requested.
	 * @param array<string, mixed>|null $settings Optional settings override.
	 * @return array<string, mixed>
	 */
	public static function filterPostsQueryArgs( $args, $post_type = '', ?array $settings = null ): array {
		unset( $post_type );

		if ( ! is_array( $args ) ) {
			return array();
		}

		$settings = null === $settings ? Settings::all() : $settings;

		if ( empty( $settings['sitemap_respect_noindex'] ) ) {
			return $args;
		}

		$meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();

		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => Fields::ROBOTS_INDEX,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => Fields::ROBOTS_INDEX,
				'value'   => 'noindex',
				'compare' => '!=',
			),
		);

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to exclude noindex posts from the native sitemap.
		$args['meta_query'] = $meta_query;

		return $args;
	}

	/**
	 * Leave noindex terms out of the sitemap query.
	 *
	 * @param array<string, mixed>      $args     Query arguments.
	 * @param string                    $taxonomy Taxonomy being requested.
	 * @param array<string, mixed>|null $settings Optional settings override.
	 * @return array<string, mixed>
	 */
	public static function filterTermsQueryArgs( $args, $taxonomy = '', ?array $settings = null ): array {
		if ( ! is_array( $args ) ) {
			return array();
		}

		$settings = null === $settings ? Settings::all() : $settings;

		if ( empty( $settings['sitemap_respect_noindex'] ) ) {
			return $args;
		}

		if ( ! TermFields::isSupportedTaxonomy( (string) $taxonomy ) ) {
			return $args;
		}

		$meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();

		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => Fields::ROBOTS_INDEX,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => Fields::ROBOTS_INDEX,
				'value'   => 'noindex',
				'compare' => '!=',
			),
		);

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to exclude noindex terms from the native sitemap.
		$args['meta_query'] = $meta_query;

		return $args;
	}
}
