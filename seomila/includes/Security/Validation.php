<?php
/**
 * Settings validation rules.
 *
 * @package SeoMila
 */

namespace SeoMila\Security;

use SeoMila\Metadata\SiteVerification;

defined( 'ABSPATH' ) || exit;

/**
 * Validates the shape and values of the settings array.
 *
 * Unknown keys are dropped, known keys are coerced into their allowed domain.
 * Nothing is stored here: the caller decides what to do with the result.
 */
final class Validation {

	/**
	 * Allowed output modes.
	 */
	public const OUTPUT_MODES = array( 'active', 'compatibility', 'disabled' );

	/**
	 * Allowed title separators.
	 */
	public const SEPARATORS = array( '-', '|', '•', '~', '»' );

	/**
	 * Allowed identity types for schema output.
	 */
	public const IDENTITY_TYPES = array( 'organization', 'person' );

	/**
	 * Allowed schema.org organisation types.
	 */
	public const ORGANIZATION_TYPES = array( 'Organization', 'Corporation', 'LocalBusiness', 'OnlineStore', 'NGO' );

	/**
	 * Text length limits per key.
	 *
	 * @return array<string, int>
	 */
	private static function textLimits(): array {
		return array(
			'site_name'            => 200,
			'title_template'       => 200,
			'description_template' => 300,
			'organization_name'    => 200,
			'person_name'          => 200,
			'person_job_title'     => 120,
		);
	}

	/**
	 * Filter a submitted settings array down to known, valid values.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function filter( array $input ): array {
		$output = array();

		foreach ( self::textLimits() as $key => $limit ) {
			// Multi-line fields are sanitized once below with sanitize_textarea_field().
			if ( 'description_template' === $key ) {
				continue;
			}

			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = Sanitization::text( $input[ $key ], $limit );
			}
		}

		if ( array_key_exists( 'output_mode', $input ) ) {
			$output['output_mode'] = Sanitization::enum( $input['output_mode'], self::OUTPUT_MODES, 'compatibility' );
		}

		if ( array_key_exists( 'separator', $input ) ) {
			$output['separator'] = Sanitization::enum( $input['separator'], self::SEPARATORS, '-' );
		}

		if ( array_key_exists( 'identity_type', $input ) ) {
			$output['identity_type'] = Sanitization::enum( $input['identity_type'], self::IDENTITY_TYPES, 'organization' );
		}

		if ( array_key_exists( 'organization_type', $input ) ) {
			$output['organization_type'] = Sanitization::enum( $input['organization_type'], self::ORGANIZATION_TYPES, 'Organization' );
		}

		if ( array_key_exists( 'enabled_post_types', $input ) ) {
			$output['enabled_post_types'] = Sanitization::postTypeList( $input['enabled_post_types'] );
		}

		if ( array_key_exists( 'sitemap_post_types', $input ) ) {
			$output['sitemap_post_types'] = Sanitization::postTypeList( $input['sitemap_post_types'] );
		}

		foreach ( array( 'default_social_image', 'organization_logo' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = Sanitization::attachmentId( $input[ $key ] );
			}
		}

		foreach ( array( 'organization_url', 'person_url' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = Sanitization::url( $input[ $key ] );
			}
		}

		foreach ( array( 'schema_organization', 'schema_website', 'schema_article', 'schema_breadcrumb', 'sitemap_respect_noindex', 'preserve_data_on_uninstall' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = Sanitization::bool( $input[ $key ] );
			}
		}

		if ( array_key_exists( 'description_template', $input ) ) {
			$output['description_template'] = Sanitization::multiline( $input['description_template'], self::textLimits()['description_template'] );
		}

		foreach ( SiteVerification::fields() as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = SiteVerification::sanitize( $key, $input[ $key ] );
			}
		}

		return $output;
	}
}
