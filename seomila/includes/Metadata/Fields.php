<?php
/**
 * Post metadata fields.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for the SeoMila post metadata keys.
 *
 * Registration (Editor\PostFields), reading and writing all use this class, so a
 * key name or a default value never has to be repeated.
 */
final class Fields {

	/**
	 * Custom SEO title.
	 */
	public const TITLE = '_seomila_title';

	/**
	 * Meta description.
	 */
	public const DESCRIPTION = '_seomila_description';

	/**
	 * Focus keyword used by the local content analysis.
	 */
	public const FOCUS_KEYWORD = '_seomila_focus_keyword';

	/**
	 * Canonical URL override.
	 */
	public const CANONICAL = '_seomila_canonical';

	/**
	 * Robots index override.
	 */
	public const ROBOTS_INDEX = '_seomila_robots_index';

	/**
	 * Robots follow override.
	 */
	public const ROBOTS_FOLLOW = '_seomila_robots_follow';

	/**
	 * Social image attachment ID.
	 */
	public const SOCIAL_IMAGE = '_seomila_social_image';

	/**
	 * Social title override for Open Graph and Twitter Cards.
	 */
	public const SOCIAL_TITLE = '_seomila_social_title';

	/**
	 * Social description override for Open Graph and Twitter Cards.
	 */
	public const SOCIAL_DESCRIPTION = '_seomila_social_description';

	/**
	 * Allowed robots index values.
	 */
	public const INDEX_VALUES = array( 'default', 'index', 'noindex' );

	/**
	 * Allowed robots follow values.
	 */
	public const FOLLOW_VALUES = array( 'default', 'follow', 'nofollow' );

	/**
	 * Field definitions: key => type and default.
	 *
	 * @return array<string, array{type: string, default: mixed}>
	 */
	public static function types(): array {
		return array(
			self::TITLE              => array(
				'type'    => 'string',
				'default' => '',
			),
			self::DESCRIPTION        => array(
				'type'    => 'string',
				'default' => '',
			),
			self::FOCUS_KEYWORD      => array(
				'type'    => 'string',
				'default' => '',
			),
			self::CANONICAL          => array(
				'type'    => 'string',
				'default' => '',
			),
			self::ROBOTS_INDEX       => array(
				'type'    => 'string',
				'default' => 'default',
			),
			self::ROBOTS_FOLLOW      => array(
				'type'    => 'string',
				'default' => 'default',
			),
			self::SOCIAL_IMAGE       => array(
				'type'    => 'integer',
				'default' => 0,
			),
			self::SOCIAL_TITLE       => array(
				'type'    => 'string',
				'default' => '',
			),
			self::SOCIAL_DESCRIPTION => array(
				'type'    => 'string',
				'default' => '',
			),
		);
	}

	/**
	 * Default values for every key.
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
	 * Sanitize one value according to its key.
	 *
	 * Reading and writing both go through this method: the database is never
	 * trusted blindly.
	 *
	 * @param string $key   Metadata key.
	 * @param mixed  $value Raw value.
	 * @return mixed
	 */
	public static function sanitize( string $key, $value ) {
		switch ( $key ) {
			case self::TITLE:
				return Sanitization::text( $value, 200 );

			case self::DESCRIPTION:
				return Sanitization::multiline( $value, 300 );

			case self::FOCUS_KEYWORD:
				return Sanitization::text( $value, 100 );

			case self::CANONICAL:
				return Sanitization::url( $value );

			case self::ROBOTS_INDEX:
				return Sanitization::enum( $value, self::INDEX_VALUES, 'default' );

			case self::ROBOTS_FOLLOW:
				return Sanitization::enum( $value, self::FOLLOW_VALUES, 'default' );

			case self::SOCIAL_IMAGE:
				return Sanitization::attachmentId( $value );

			case self::SOCIAL_TITLE:
				return Sanitization::text( $value, 200 );

			case self::SOCIAL_DESCRIPTION:
				return Sanitization::multiline( $value, 300 );
		}

		return null;
	}

	/**
	 * All sanitized values for a post, read with a single meta query.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function all( int $post_id ): array {
		$values = self::defaults();

		if ( $post_id <= 0 ) {
			return $values;
		}

		$raw = get_post_meta( $post_id );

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
	 * One sanitized value.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Metadata key.
	 * @return mixed
	 */
	public static function value( int $post_id, string $key ) {
		$values = self::all( $post_id );

		return array_key_exists( $key, $values ) ? $values[ $key ] : null;
	}
}
