<?php
/**
 * Frontend redirect execution.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

use SeoMila\Core\Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Runs managed redirect rules on template_redirect before WordPress core
 * canonical and old-slug redirects.
 */
final class Handler {

	/**
	 * Rule repository.
	 *
	 * @var RedirectRepository
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param RedirectRepository|null $repository Optional repository injection.
	 */
	public function __construct( ?RedirectRepository $repository = null ) {
		$this->repository = null !== $repository ? $repository : new RedirectRepository();
	}

	/**
	 * Queue the frontend hook.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'template_redirect', array( $this, 'maybeRedirect' ), 5 );
	}

	/**
	 * Redirect the current frontend request when a rule matches.
	 *
	 * @return void
	 */
	public function maybeRedirect(): void {
		if ( ! RedirectSettings::isEnabled() || ! Installer::isInstalled() ) {
			return;
		}

		if ( $this->shouldSkipRequest() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Method is compared against two fixed values only.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( \SeoMila\Core\Value::string( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request URI is normalized and only used for matching stored rules.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? \SeoMila\Core\Value::string( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$result      = $this->buildRedirect( $request_uri, $method );

		if ( null === $result ) {
			return;
		}

		if ( RuleValidator::isNoTargetStatus( \SeoMila\Core\Value::int( $result['status'] ) ) ) {
			$this->sendStatusPage( \SeoMila\Core\Value::int( $result['status'] ), $method );

			return;
		}

		$filter = null;

		if ( '' !== \SeoMila\Core\Value::string( $result['host'] ) ) {
			$allowed_host = \SeoMila\Core\Value::string( $result['host'] );
			$filter       = static function ( $hosts ) use ( $allowed_host ): array {
				$hosts   = is_array( $hosts ) ? $hosts : array();
				$hosts[] = $allowed_host;

				return array_values( array_unique( \SeoMila\Core\Value::strings( $hosts ) ) );
			};

			add_filter( 'allowed_redirect_hosts', $filter );
		}

		$redirected = wp_safe_redirect( \SeoMila\Core\Value::string( $result['location'] ), \SeoMila\Core\Value::int( $result['status'] ), 'SeoMila' );

		if ( null !== $filter ) {
			remove_filter( 'allowed_redirect_hosts', $filter );
		}

		if ( $redirected ) {
			exit;
		}
	}

	/**
	 * Resolve a request URI into a redirect response description.
	 *
	 * Kept separate from output so matching, query merging and status selection
	 * can be tested without sending headers or exiting.
	 *
	 * Successful matches increment the rule hit counter (count and last hit UTC
	 * timestamp only; no visitor data is stored).
	 *
	 * @param string $request_uri Raw request URI (path and optional query string).
	 * @param string $method      HTTP method.
	 * @param string $home_url    Home URL. Defaults to the current site.
	 * @param bool   $record_hit  Whether to increment the rule hit counter.
	 * @return array{status: int, location: string, host: string}|null
	 */
	public function buildRedirect( string $request_uri, string $method = 'GET', string $home_url = '', bool $record_hit = true ): ?array {
		$method = strtoupper( $method );

		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return null;
		}

		$request   = self::parseRequestUri( $request_uri );
		$home_path = PathNormalizer::homePathFromUrl( $home_url );
		$path      = PathNormalizer::relativeRequestPath( $request['path'], $home_path );

		if ( null === $path || '/' === $path ) {
			return null;
		}

		$rule = $this->findRule( $path, $request['query'] );

		if ( null === $rule ) {
			return null;
		}

		$status = \SeoMila\Core\Value::int( $rule['status_code'] );

		if ( RuleValidator::isNoTargetStatus( $status ) ) {
			if ( $record_hit ) {
				$this->repository->recordHit( \SeoMila\Core\Value::int( $rule['id'] ) );
			}

			return array(
				'status'   => $status,
				'location' => '',
				'host'     => '',
			);
		}

		if ( ! in_array( $status, RuleValidator::STATUS_CODES, true ) ) {
			return null;
		}

		$location = TargetBuilder::build( $rule, $path, $request['query'], $request['trailing'], $home_url );

		if ( '' === $location ) {
			return null;
		}

		$host = '';

		if ( ! empty( $rule['is_external'] ) ) {
			$parsed_host = wp_parse_url( $location, PHP_URL_HOST );
			$host        = is_string( $parsed_host ) ? $parsed_host : '';

			if ( '' === $host ) {
				return null;
			}
		}

		if ( $record_hit ) {
			$this->repository->recordHit( \SeoMila\Core\Value::int( $rule['id'] ) );
		}

		return array(
			'status'   => $status,
			'location' => $location,
			'host'     => $host,
		);
	}

	/**
	 * Skip requests that must never be redirected by managed rules.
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

		return function_exists( 'is_favicon' ) && is_favicon();
	}

	/**
	 * Find the winning rule for a normalized path and incoming query string.
	 *
	 * @param string $path  Normalized site-relative path.
	 * @param string $query Raw incoming query string.
	 * @return array<mixed>|null
	 */
	private function findRule( string $path, string $query = '' ): ?array {
		$exact_candidates = $this->repository->findActiveExactCandidates( PathNormalizer::hash( $path ) );

		if ( array() !== $exact_candidates ) {
			$exact = Matcher::chooseRule( $path, $exact_candidates, $query );

			if ( null !== $exact && 'exact' === ( $exact['match_type'] ?? '' ) && \SeoMila\Core\Value::string( $exact['source_path'] ) === $path && 'active' === RuleValidator::scheduleState( $exact ) ) {
				return $exact;
			}
		}

		$prefixes = $this->repository->findActivePrefixes( PathNormalizer::prefixAncestorHashes( $path ) );
		$chosen   = Matcher::chooseRule( $path, $prefixes, $query );

		if ( null !== $chosen ) {
			return $chosen;
		}

		$regex = Matcher::chooseRule( $path, $this->repository->findActiveRegex(), $query );

		return null !== $regex && 'regex' === ( $regex['match_type'] ?? '' ) ? $regex : null;
	}

	/**
	 * Parse a raw request URI into path, query and trailing slash flag.
	 *
	 * @param string $request_uri Raw request URI.
	 * @return array{path: string, query: string, trailing: bool}
	 */
	private static function parseRequestUri( string $request_uri ): array {
		$request_uri = trim( $request_uri );

		if ( '' === $request_uri ) {
			return array(
				'path'     => '/',
				'query'    => '',
				'trailing' => false,
			);
		}

		$uri   = str_starts_with( $request_uri, '/' ) ? PathNormalizer::PLACEHOLDER_ORIGIN . $request_uri : $request_uri;
		$parts = wp_parse_url( $uri );

		if ( ! is_array( $parts ) ) {
			return array(
				'path'     => '/',
				'query'    => '',
				'trailing' => false,
			);
		}

		$path = isset( $parts['path'] ) && '' !== \SeoMila\Core\Value::string( $parts['path'] ) ? \SeoMila\Core\Value::string( $parts['path'] ) : '/';

		if ( ! str_starts_with( $path, '/' ) ) {
			$path = '/' . $path;
		}

		return array(
			'path'     => $path,
			'query'    => isset( $parts['query'] ) ? \SeoMila\Core\Value::string( $parts['query'] ) : '',
			'trailing' => '/' !== $path && str_ends_with( $path, '/' ),
		);
	}

	/**
	 * Send a minimal 410 Gone or 451 Unavailable For Legal Reasons response and stop.
	 *
	 * @param int    $status HTTP status code (410 or 451).
	 * @param string $method HTTP method.
	 * @return void
	 */
	private function sendStatusPage( int $status, string $method ): void {
		status_header( $status );

		$charset = preg_replace( '/[^A-Za-z0-9._-]/', '', \SeoMila\Core\Value::string( get_option( 'blog_charset', 'UTF-8' ) ) );
		$charset = is_string( $charset ) && '' !== $charset ? $charset : 'UTF-8';
		header( 'Content-Type: text/html; charset=' . $charset );

		if ( 'HEAD' !== $method ) {
			if ( 451 === $status ) {
				$message = esc_html__( 'This page is unavailable for legal reasons.', 'seomila' );
				$title   = '451 Unavailable For Legal Reasons';
			} else {
				$message = esc_html__( 'This page is no longer available.', 'seomila' );
				$title   = '410 Gone';
			}

			$lang = esc_attr( get_bloginfo( 'language' ) );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup with escaped message and language attributes.
			echo '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>' . esc_html( $title ) . '</title></head><body><p>' . $message . '</p></body></html>';
		}

		exit;
	}
}
