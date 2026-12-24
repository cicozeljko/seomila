<?php
/**
 * Detection of other redirect managers.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only best-effort detection of plugins that may compete with SeoMila
 * redirect rules. SeoMila never disables or modifies another plugin's data.
 */
final class ProviderDetector {

	/**
	 * Human-readable names of detected redirect providers.
	 *
	 * @return string[]
	 */
	public static function active(): array {
		$providers = array();

		if ( self::isRedirectionActive() ) {
			$providers[] = 'Redirection';
		}

		if ( self::isYoastRedirectsActive() ) {
			$providers[] = 'Yoast SEO Premium (Redirect manager)';
		}

		if ( self::isRankMathRedirectionsActive() ) {
			$providers[] = 'Rank Math (Redirections)';
		}

		if ( self::isSeoPressRedirectsActive() ) {
			$providers[] = 'SEOPress PRO (Redirections)';
		}

		if ( self::isAioseoRedirectsActive() ) {
			$providers[] = 'All in One SEO (Redirections)';
		}

		return $providers;
	}

	/**
	 * Whether a plugin basename is listed in active_plugins.
	 *
	 * @param string $basename Plugin basename.
	 * @return bool
	 */
	private static function pluginActive( string $basename ): bool {
		$active = get_option( 'active_plugins', array() );

		return is_array( $active ) && in_array( $basename, $active, true );
	}

	/**
	 * Redirection plugin.
	 *
	 * @return bool
	 */
	private static function isRedirectionActive(): bool {
		return defined( 'REDIRECTION_VERSION' )
			|| class_exists( 'Red_Item' )
			|| self::pluginActive( 'redirection/redirection.php' );
	}

	/**
	 * Yoast SEO Premium redirect manager.
	 *
	 * Free Yoast SEO does not include the redirect manager, so the free plugin
	 * alone does not trigger a warning.
	 *
	 * @return bool
	 */
	private static function isYoastRedirectsActive(): bool {
		return self::pluginActive( 'wordpress-seo-premium/wp-seo-premium.php' )
			|| class_exists( 'WPSEO_Redirect_Manager' )
			|| class_exists( 'WPSEO_Redirect_Editor' );
	}

	/**
	 * Rank Math redirections module.
	 *
	 * @return bool
	 */
	private static function isRankMathRedirectionsActive(): bool {
		$active = defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );

		if ( ! $active ) {
			return false;
		}

		$modules = get_option( 'rank_math_modules', null );

		if ( is_array( $modules ) ) {
			return in_array( 'redirections', $modules, true );
		}

		return class_exists( 'RankMath\\Redirections\\Redirect' );
	}

	/**
	 * SEOPress PRO redirections module.
	 *
	 * @return bool
	 */
	private static function isSeoPressRedirectsActive(): bool {
		return defined( 'SEOPRESS_PRO_VERSION' )
			|| self::pluginActive( 'wp-seopress-pro/seopress-pro.php' );
	}

	/**
	 * All in One SEO PRO redirects.
	 *
	 * @return bool
	 */
	private static function isAioseoRedirectsActive(): bool {
		return self::pluginActive( 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php' )
			|| class_exists( 'AIOSEO\\Plugin\\Pro\\Plugin' );
	}
}
