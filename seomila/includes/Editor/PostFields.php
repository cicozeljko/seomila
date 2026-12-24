<?php
/**
 * Post meta registration.
 *
 * @package SeoMila
 */

namespace SeoMila\Editor;

use SeoMila\Core\Settings;
use SeoMila\Metadata\Fields;
use SeoMila\Security\Permissions;
use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the SeoMila post metadata for every enabled post type.
 *
 * Registration happens on `init` so the metadata API knows every key on every
 * request. Core REST exposure is disabled so protected SEO meta is not
 * readable or writable through /wp/v2/*; the plugin REST analysis endpoint
 * reads values directly through Fields.
 */
final class PostFields {

	/**
	 * Register the metadata keys.
	 *
	 * @return void
	 */
	public static function register(): void {
		$types = Sanitization::postTypeList( Settings::get( 'enabled_post_types', array() ) );

		if ( array() === $types ) {
			return;
		}

		foreach ( $types as $post_type ) {
			self::registerForType( $post_type );
		}
	}

	/**
	 * Register every key for one post type.
	 *
	 * @param string $post_type Post type name.
	 * @return void
	 */
	private static function registerForType( string $post_type ): void {
		foreach ( Fields::types() as $key => $definition ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => $definition['type'],
					'single'            => true,
					'default'           => $definition['default'],
					'show_in_rest'      => false,
					'sanitize_callback' => array( self::class, 'sanitizeValue' ),
					'auth_callback'     => array( self::class, 'authorize' ),
				)
			);
		}
	}

	/**
	 * Sanitize callback used by register_post_meta().
	 *
	 * @param mixed  $value    Submitted value.
	 * @param string $meta_key Metadata key.
	 * @return mixed
	 */
	public static function sanitizeValue( $value, $meta_key = '' ) {
		return Fields::sanitize( (string) $meta_key, $value );
	}

	/**
	 * Authorization callback used by register_post_meta().
	 *
	 * @param bool   $allowed  Whether the user may edit the meta.
	 * @param string $meta_key Metadata key.
	 * @param int    $post_id  Post ID.
	 * @return bool
	 */
	public static function authorize( $allowed, $meta_key = '', $post_id = 0 ): bool {
		unset( $allowed, $meta_key );

		return Permissions::canEditPost( (int) $post_id );
	}
}
