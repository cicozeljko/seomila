<?php
/**
 * Site verification fields.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

defined( 'ABSPATH' ) || exit;

/**
 * Defines the supported webmaster verification providers and their validation.
 *
 * Verification codes are emitted on the homepage only while SeoMila owns the
 * frontend metadata output (Active mode and no foreign SEO provider).
 */
final class SiteVerification {

	/**
	 * Allowed code length.
	 */
	private const MAX_LENGTH = 200;

	/**
	 * Provider definitions keyed by provider id.
	 *
	 * @return array<string, array{key: string, label: string, tool: string, meta_name: string, pattern: string, url: string}>
	 */
	public static function providers(): array {
		return array(
			'google'    => array(
				'key'       => 'site_verification_google',
				'label'     => 'Google',
				'tool'      => 'Google Search Console',
				'meta_name' => 'google-site-verification',
				'pattern'   => '/^[A-Za-z0-9_-]+$/',
				'url'       => 'https://search.google.com/search-console/welcome',
			),
			'bing'      => array(
				'key'       => 'site_verification_bing',
				'label'     => 'Bing',
				'tool'      => 'Bing Webmaster Tools',
				'meta_name' => 'msvalidate.01',
				'pattern'   => '/^[A-Fa-f0-9_-]+$/',
				'url'       => 'https://www.bing.com/webmasters',
			),
			'baidu'     => array(
				'key'       => 'site_verification_baidu',
				'label'     => 'Baidu',
				'tool'      => 'Baidu Webmaster Tools',
				'meta_name' => 'baidu-site-verification',
				'pattern'   => '/^[A-Za-z0-9_-]+$/',
				'url'       => 'https://ziyuan.baidu.com/site',
			),
			'yandex'    => array(
				'key'       => 'site_verification_yandex',
				'label'     => 'Yandex',
				'tool'      => 'Yandex Webmaster',
				'meta_name' => 'yandex-verification',
				'pattern'   => '/^[A-Fa-f0-9_-]+$/',
				'url'       => 'https://webmaster.yandex.com/sites/',
			),
			'ahrefs'    => array(
				'key'       => 'site_verification_ahrefs',
				'label'     => 'Ahrefs',
				'tool'      => 'Ahrefs Webmaster Tools',
				'meta_name' => 'ahrefs-site-verification',
				'pattern'   => '/^[A-Za-z0-9_-]+$/',
				'url'       => 'https://ahrefs.com/webmaster-tools',
			),
			'pinterest' => array(
				'key'       => 'site_verification_pinterest',
				'label'     => 'Pinterest',
				'tool'      => 'Pinterest',
				'meta_name' => 'p:domain_verify',
				'pattern'   => '/^[A-Fa-f0-9_-]+$/',
				'url'       => 'https://www.pinterest.com/settings/claim',
			),
		);
	}

	/**
	 * Settings defaults for all verification keys.
	 *
	 * @return array<string, string>
	 */
	public static function defaults(): array {
		$defaults = array();

		foreach ( self::providers() as $provider ) {
			$defaults[ $provider['key'] ] = '';
		}

		return $defaults;
	}

	/**
	 * Settings keys belonging to site verification.
	 *
	 * @return string[]
	 */
	public static function fields(): array {
		return array_keys( self::defaults() );
	}

	/**
	 * Sanitize one verification value.
	 *
	 * Accepts a plain verification code or a complete verification meta tag and
	 * keeps only a valid provider-specific content value.
	 *
	 * @param string $key   Settings key.
	 * @param mixed  $value Raw value.
	 * @return string
	 */
	public static function sanitize( string $key, $value ): string {
		$providers = self::providers();
		$provider  = null;

		foreach ( $providers as $candidate ) {
			if ( $candidate['key'] === $key ) {
				$provider = $candidate;
				break;
			}
		}

		if ( null === $provider || ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );

		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '/\bcontent\s*=/i', $value ) ) {
			if ( ! preg_match( '/\bcontent\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', $value, $match ) ) {
				return '';
			}

			$extracted = '';

			foreach ( array( 1, 2, 3 ) as $group ) {
				if ( isset( $match[ $group ] ) && '' !== $match[ $group ] ) {
					$extracted = $match[ $group ];
					break;
				}
			}

			$value = $extracted;
		}

		$value = sanitize_text_field( $value );

		if ( '' === $value || strlen( $value ) > self::MAX_LENGTH ) {
			return '';
		}

		return 1 === preg_match( $provider['pattern'], $value ) ? $value : '';
	}

	/**
	 * Verification tags for the current settings.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, string> Meta name => verification content.
	 */
	public static function tags( array $settings ): array {
		$tags = array();

		foreach ( self::providers() as $provider ) {
			$value = isset( $settings[ $provider['key'] ] )
				? self::sanitize( $provider['key'], $settings[ $provider['key'] ] )
				: '';

			if ( '' !== $value ) {
				$tags[ $provider['meta_name'] ] = $value;
			}
		}

		return $tags;
	}
}
