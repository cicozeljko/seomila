<?php
/**
 * Third-party SEO plugin detection and output mode.
 *
 * @package SeoMila
 */

namespace SeoMila\Integrations;

use SeoMila\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Detects competing SEO output and exposes the configured output mode.
 *
 * Detection is read-only: SeoMila never disables, deletes or migrates another
 * plugin's data.
 */
final class PluginCompatibility {

	/**
	 * Known SEO plugins and whether each one is active.
	 *
	 * @return array<string, bool>
	 */
	public static function providers(): array {
		return array(
			'Yoast SEO'      => defined( 'WPSEO_VERSION' ),
			'Rank Math'      => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
			'All in One SEO' => function_exists( 'aioseo' ),
			'SEOPress'       => defined( 'SEOPRESS_VERSION' ),
		);
	}

	/**
	 * Names of the detected SEO plugins.
	 *
	 * @return string[]
	 */
	public static function activeProviders(): array {
		return array_keys( array_filter( self::providers() ) );
	}

	/**
	 * Whether another SEO plugin already handles metadata.
	 *
	 * @return bool
	 */
	public static function hasForeignProvider(): bool {
		return array() !== self::activeProviders();
	}

	/**
	 * Whether the active theme prints its own SEO metadata for this request.
	 *
	 * A cooperative theme (such as the one this plugin was built for) exposes
	 * mila_has_seo_plugin() and stops printing once SeoMila owns the output, so
	 * this returns false in that case and no duplicate warning is raised.
	 *
	 * @return bool
	 */
	public static function themeOwnsMetaOutput(): bool {
		if ( ! function_exists( 'mila_print_social_meta' ) ) {
			return false;
		}

		if ( function_exists( 'mila_has_seo_plugin' ) && mila_has_seo_plugin() ) {
			return false;
		}

		return true;
	}

	/**
	 * Configured output mode.
	 *
	 * @return string One of active, compatibility, disabled.
	 */
	public static function outputMode(): string {
		return \SeoMila\Core\Value::string( Settings::get( 'output_mode', 'compatibility' ) );
	}

	/**
	 * Whether SeoMila may print metadata for the current request.
	 *
	 * @return bool
	 */
	public static function isOutputEnabled(): bool {
		return 'active' === self::outputMode() && ! self::hasForeignProvider();
	}
}
