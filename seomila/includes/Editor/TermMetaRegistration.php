<?php
/**
 * Term meta registration.
 *
 * @package SeoMila
 */

namespace SeoMila\Editor;

use SeoMila\Metadata\TermFields;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the SeoMila term metadata for every supported taxonomy.
 *
 * Registration runs on `init` so the metadata API knows every key on every
 * request. Core REST exposure is disabled so protected SEO meta is not
 * readable or writable through /wp/v2/*; term screens use TermMetaBox.
 */
final class TermMetaRegistration {

	/**
	 * Register the metadata keys.
	 *
	 * @return void
	 */
	public static function register(): void {
		foreach ( TermFields::taxonomies() as $taxonomy ) {
			self::registerForTaxonomy( $taxonomy );
		}
	}

	/**
	 * Register every key for one taxonomy.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return void
	 */
	private static function registerForTaxonomy( string $taxonomy ): void {
		foreach ( TermFields::types() as $key => $definition ) {
			register_term_meta(
				$taxonomy,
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
	 * Sanitize callback used by register_term_meta().
	 *
	 * @param mixed  $value    Submitted value.
	 * @param string $meta_key Metadata key.
	 * @return mixed
	 */
	public static function sanitizeValue( $value, $meta_key = '' ) {
		return TermFields::sanitize( (string) $meta_key, $value );
	}

	/**
	 * Authorization callback used by register_term_meta().
	 *
	 * @param bool   $allowed  Whether the user may edit the meta.
	 * @param string $meta_key Metadata key.
	 * @param int    $term_id  Term ID.
	 * @return bool
	 */
	public static function authorize( $allowed, $meta_key = '', $term_id = 0 ): bool {
		unset( $allowed, $meta_key );

		return Permissions::canEditTerm( (int) $term_id );
	}
}
