<?php
/**
 * Frontend 404 logging.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

use SeoMila\Core\Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Records remaining frontend 404 requests after SeoMila and WordPress redirects.
 *
 * The logger runs on template_redirect priority 20 (after WordPress core old
 * slug/canonical redirects at priority 10). It stores only the normalized path
 * and aggregated counts; no IP, user agent, referrer or query string is saved.
 */
final class NotFoundLogger {

	/**
	 * 404 log repository.
	 *
	 * @var LogRepository
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param LogRepository|null $repository Optional repository injection.
	 */
	public function __construct( ?LogRepository $repository = null ) {
		$this->repository = null !== $repository ? $repository : new LogRepository();
	}

	/**
	 * Queue hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'template_redirect', array( $this, 'maybeLog' ), 20 );
		$loader->addFilter( 'do_redirect_guess_404_permalink', array( $this, 'filterCoreGuess' ), 10, 1 );
	}

	/**
	 * Disable WordPress core's loose 404 URL guessing while 404 logging is active.
	 *
	 * @param bool $do_guess Current filter value.
	 * @return bool
	 */
	public function filterCoreGuess( $do_guess ): bool {
		if ( RedirectSettings::isLoggingEnabled() ) {
			return false;
		}

		return (bool) $do_guess;
	}

	/**
	 * Record the current 404 request when logging is enabled.
	 *
	 * @return void
	 */
	public function maybeLog(): void {
		if ( ! RedirectSettings::isLoggingEnabled() || ! Installer::isInstalled() ) {
			return;
		}

		if ( $this->shouldSkipRequest() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Method is compared against two fixed values only.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( \SeoMila\Core\Value::string( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		if ( ! is_404() || ! LogRepository::tableExists() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request URI is normalized and only a safe path subset is stored.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? \SeoMila\Core\Value::string( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path        = $this->resolveLogPath( $request_uri );

		if ( null === $path ) {
			return;
		}

		if ( $this->repository->record( $path ) && ! wp_next_scheduled( LogCleanup::HOOK ) ) {
			// Ensure retention cleanup is scheduled even when logging was enabled before Phase 2.
			LogCleanup::syncSchedule();
		}
	}

	/**
	 * Resolve a request URI into a normalized loggable path.
	 *
	 * Kept separate from WordPress conditionals so path filtering is testable.
	 *
	 * @param string $request_uri Raw request URI.
	 * @param string $home_url    Home URL. Defaults to the current site.
	 * @return string|null Null when the request should not be logged.
	 */
	public function resolveLogPath( string $request_uri, string $home_url = '' ): ?string {
		$request_uri = trim( $request_uri );

		if ( '' === $request_uri ) {
			return null;
		}

		$uri   = str_starts_with( $request_uri, '/' ) ? PathNormalizer::PLACEHOLDER_ORIGIN . $request_uri : $request_uri;
		$parts = wp_parse_url( $uri );

		if ( ! is_array( $parts ) ) {
			return null;
		}

		$raw_path = isset( $parts['path'] ) && '' !== \SeoMila\Core\Value::string( $parts['path'] ) ? \SeoMila\Core\Value::string( $parts['path'] ) : '/';

		if ( ! str_starts_with( $raw_path, '/' ) ) {
			$raw_path = '/' . $raw_path;
		}

		$home_path = PathNormalizer::homePathFromUrl( $home_url );
		$path      = PathNormalizer::relativeRequestPath( $raw_path, $home_path );

		if ( null === $path || '/' === $path ) {
			return null;
		}

		if ( UrlValidator::isReservedPath( $path ) ) {
			return null;
		}

		if ( self::hasSkippedExtension( $path ) ) {
			return null;
		}

		if ( mb_strlen( $path ) > UrlValidator::SOURCE_MAX_LENGTH ) {
			return null;
		}

		return $path;
	}

	/**
	 * Skip non-page requests that should not be recorded.
	 *
	 * @return bool
	 */
	private function shouldSkipRequest(): bool {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return true;
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return true;
		}

		if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
			return true;
		}

		if ( is_preview() || is_customize_preview() ) {
			return true;
		}

		if ( function_exists( 'is_robots' ) && is_robots() ) {
			return true;
		}

		if ( function_exists( 'is_favicon' ) && is_favicon() ) {
			return true;
		}

		return is_feed();
	}

	/**
	 * Whether a path looks like a static asset or common scanner target.
	 *
	 * @param string $path Normalized path.
	 * @return bool
	 */
	private static function hasSkippedExtension( string $path ): bool {
		return 1 === preg_match( '/\.(?:css|js|mjs|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|otf|eot|mp3|mp4|webm|ogg|wav|zip|gz|tar|rar|7z|pdf|xml|txt|json|php\d?|env|sql|bak|ini|log|ya?ml)$/i', $path );
	}
}
