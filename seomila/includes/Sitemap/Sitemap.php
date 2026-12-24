<?php
/**
 * Native sitemap integration.
 *
 * @package SeoMila
 */

namespace SeoMila\Sitemap;

use SeoMila\Core\Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates with the native WordPress sitemap.
 *
 * No route, rewrite rule or second sitemap is added; the plugin only filters the
 * core providers and reports the canonical URL.
 */
final class Sitemap {

	/**
	 * Queue the sitemap filters.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addFilter( 'wp_sitemaps_post_types', array( Exclusions::class, 'filterPostTypes' ) );
		$loader->addFilter( 'wp_sitemaps_posts_query_args', array( Exclusions::class, 'filterPostsQueryArgs' ), 10, 2 );
		$loader->addFilter( 'wp_sitemaps_taxonomies_query_args', array( Exclusions::class, 'filterTermsQueryArgs' ), 10, 2 );
	}

	/**
	 * Whether the core sitemap API is available.
	 *
	 * @return bool
	 */
	public static function isAvailable(): bool {
		return function_exists( 'wp_sitemaps_get_server' );
	}

	/**
	 * Whether the core sitemap currently serves requests.
	 *
	 * @return bool
	 */
	public static function isEnabled(): bool {
		$server = self::isAvailable() ? wp_sitemaps_get_server() : null;

		if ( is_object( $server ) && method_exists( $server, 'sitemaps_enabled' ) ) {
			return (bool) $server->sitemaps_enabled();
		}

		return (bool) get_option( 'blog_public' );
	}

	/**
	 * Canonical sitemap index URL.
	 *
	 * @return string
	 */
	public static function url(): string {
		if ( function_exists( 'get_sitemap_url' ) ) {
			$url = get_sitemap_url( 'index' );

			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return home_url( '/wp-sitemap.xml' );
	}
}
