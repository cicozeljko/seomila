<?php
/**
 * Term metadata fields.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Core\Settings;
use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for the SeoMila term metadata keys.
 *
 * Terms reuse the same `_seomila_*` meta key names as posts because term meta
 * lives in its own database table. The focus keyword, social title and social
 * description are post-only and omitted.
 */
final class TermFields {

	/**
	 * Per-request taxonomy list cache keyed by enabled post types signature.
	 *
	 * @var array{key: string, items: string[]}|null
	 */
	private static $taxonomy_cache = null;

	/**
	 * Field definitions: key => type and default.
	 *
	 * @return array<string, array{type: string, default: mixed}>
	 */
	public static function types(): array {
		$types = Fields::types();

		unset( $types[ Fields::FOCUS_KEYWORD ], $types[ Fields::SOCIAL_TITLE ], $types[ Fields::SOCIAL_DESCRIPTION ] );

		return $types;
	}

	/**
	 * Default values for every term field.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$defaults = array();

		foreach ( self::types() as $key => $definition ) {
			$defaults[ $key ] = $definition['default'];
		}

		return $defaults;
	}

	/**
	 * Sanitize one term value according to its key.
	 *
	 * @param string $key   Metadata key.
	 * @param mixed  $value Raw value.
	 * @return mixed
	 */
	public static function sanitize( string $key, $value ) {
		return Fields::sanitize( $key, $value );
	}

	/**
	 * All sanitized term values.
	 *
	 * @param int $term_id Term ID.
	 * @return array<string, mixed>
	 */
	public static function all( int $term_id ): array {
		$values = self::defaults();

		if ( $term_id <= 0 ) {
			return $values;
		}

		$raw = get_term_meta( $term_id );

		if ( ! is_array( $raw ) ) {
			return $values;
		}

		foreach ( $values as $key => $default ) {
			if ( isset( $raw[ $key ][0] ) ) {
				$values[ $key ] = self::sanitize( $key, $raw[ $key ][0] );
			}
		}

		return $values;
	}

	/**
	 * One sanitized term value.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Metadata key.
	 * @return mixed
	 */
	public static function value( int $term_id, string $key ) {
		$values = self::all( $term_id );

		return array_key_exists( $key, $values ) ? $values[ $key ] : null;
	}

	/**
	 * Public taxonomies attached to the enabled post types.
	 *
	 * @return string[]
	 */
	public static function taxonomies(): array {
		$post_types = Sanitization::postTypeList( Settings::get( 'enabled_post_types', array() ) );
		$cache_key  = implode( '|', $post_types );

		if ( is_array( self::$taxonomy_cache ) && self::$taxonomy_cache['key'] === $cache_key ) {
			return self::$taxonomy_cache['items'];
		}

		$taxonomies = array();

		foreach ( $post_types as $post_type ) {
			if ( ! post_type_exists( $post_type ) ) {
				continue;
			}

			$objects = get_object_taxonomies( $post_type, 'objects' );

			foreach ( $objects as $name => $taxonomy ) {
				if ( 'post_format' === $name ) {
					continue;
				}

				if ( ! is_object( $taxonomy ) || empty( $taxonomy->public ) ) {
					continue;
				}

				$taxonomies[ (string) $name ] = (string) $name;
			}
		}

		ksort( $taxonomies );
		$items = array_values( $taxonomies );

		self::$taxonomy_cache = array(
			'key'   => $cache_key,
			'items' => $items,
		);

		return $items;
	}

	/**
	 * Whether the taxonomy has SeoMila term fields.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return bool
	 */
	public static function isSupportedTaxonomy( string $taxonomy ): bool {
		return '' !== $taxonomy && in_array( $taxonomy, self::taxonomies(), true );
	}
}
