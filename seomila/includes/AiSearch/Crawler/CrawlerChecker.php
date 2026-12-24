<?php
/**
 * Crawler checker.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Crawler;

use SeoMila\AiSearch\AiSettings;
use SeoMila\AiSearch\Cache;
use SeoMila\AiSearch\Checks;
use SeoMila\Sitemap\Sitemap;

defined( 'ABSPATH' ) || exit;

/**
 * Checks robots.txt rules, sitemap reachability and the response signals for AI
 * crawlers. Read-only: it never writes robots.txt or any other file.
 */
final class CrawlerChecker {

	/**
	 * Cache key.
	 */
	private const CACHE_KEY = 'crawl';

	/**
	 * Cache lifetime in seconds.
	 */
	private const TTL = 3600;

	/**
	 * Cached crawler result, if a check has already run.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function cached(): ?array {
		$cached = Cache::get( self::CACHE_KEY );

		return is_array( $cached ) && is_array( $cached['data'] ?? null ) ? \SeoMila\Core\Value::map( $cached['data'] ) : null;
	}

	/**
	 * Run the checks.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param callable|null        $fetcher  Optional fetcher, for tests.
	 * @param bool                 $force    Ignore the cache.
	 * @return array<string, mixed>
	 */
	public static function check( array $settings, ?callable $fetcher = null, bool $force = false ): array {
		unset( $settings );

		$hash = md5( home_url( '/' ) . '|' . \SeoMila\Core\Value::int( AiSettings::get( 'probe_timeout', 10 ) ) );

		if ( ! $force ) {
			$cached = Cache::get( self::CACHE_KEY );

			if ( is_array( $cached ) && ( $cached['hash'] ?? '' ) === $hash && is_array( $cached['data'] ?? null ) ) {
				return \SeoMila\Core\Value::map( $cached['data'] );
			}
		}

		$fetcher = is_callable( $fetcher ) ? $fetcher : array( Probe::class, 'get' );
		$timeout = \SeoMila\Core\Value::int( AiSettings::get( 'probe_timeout', 10 ) );

		$robots_url = home_url( '/robots.txt' );
		$robots     = self::fetch( $fetcher, $robots_url, $timeout, 'SeoMila-RobotsCheck/' . SEOMILA_VERSION );

		$details = array(
			'robots_url'     => $robots_url,
			'robots_status'  => (int) $robots['status'],
			'robots_error'   => (string) $robots['error'],
			'agents'         => array(),
			'sitemap_url'    => '',
			'sitemap_status' => 0,
			'meta_robots'    => '',
			'canonical'      => '',
			'x_robots'       => '',
		);

		$results = array();
		$status  = (int) $robots['status'];

		if ( 200 === $status ) {
			$results['crawler_robots'] = 'pass';
		} elseif ( 404 === $status || 410 === $status ) {
			$results['crawler_robots'] = 'warn';
		} else {
			$results['crawler_robots'] = 'fail';
		}

		$parsed = array(
			'groups'   => array(),
			'sitemaps' => array(),
		);

		if ( 200 === $status && '' !== trim( $robots['body'] ) ) {
			$parsed = Robots::parse( (string) $robots['body'] );
		}

		$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = is_string( $path ) && '' !== $path ? $path : '/';

		foreach ( Checks::crawlers() as $id => $crawler ) {
			if ( 200 !== $status ) {
				$results[ 'crawler_agent_' . $id ] = 'unavailable';

				continue;
			}

			$decision = Robots::allowed( $parsed, $crawler['ua'], $path );

			$results[ 'crawler_agent_' . $id ] = $decision['allowed'] ? 'pass' : 'fail';

			$details['agents'][ $id ] = array(
				'label'   => $crawler['label'],
				'note'    => $crawler['note'],
				'allowed' => (bool) $decision['allowed'],
				'rule'    => (string) $decision['rule'],
				'type'    => (string) $decision['type'],
			);
		}

		$home = self::fetch( $fetcher, home_url( '/' ), $timeout, 'SeoMila-CrawlerCheck/' . SEOMILA_VERSION );

		$home_status = (int) $home['status'];
		$body        = (string) $home['body'];
		$headers     = is_array( $home['headers'] ) ? $home['headers'] : array();

		$results['crawler_http'] = ( $home_status >= 200 && $home_status < 300 ) ? 'pass' : 'fail';

		$details['x_robots']    = strtolower( (string) ( $headers['x-robots-tag'] ?? '' ) );
		$details['meta_robots'] = self::metaRobots( $body );
		$details['canonical']   = self::canonical( $body );

		if ( 0 === $home_status ) {
			$results['crawler_x_robots']    = 'unavailable';
			$results['crawler_meta_robots'] = 'unavailable';
			$results['crawler_canonical']   = 'unavailable';
		} else {
			$results['crawler_x_robots'] = false !== strpos( $details['x_robots'], 'noindex' ) ? 'fail' : 'pass';

			$results['crawler_meta_robots'] = ( '' !== $details['meta_robots'] && false !== stripos( $details['meta_robots'], 'noindex' ) )
				? 'fail'
				: 'pass';

			if ( '' === $body ) {
				$results['crawler_canonical'] = 'unavailable';
			} elseif ( '' === $details['canonical'] ) {
				$results['crawler_canonical'] = 'warn';
			} else {
				$results['crawler_canonical'] = self::sameUrl( $details['canonical'], home_url( '/' ) ) ? 'pass' : 'fail';
			}
		}

		$candidates = $parsed['sitemaps'];
		$core       = Sitemap::url();

		// A robots.txt Sitemap directive may point to another host; only the
		// site's own sitemaps are probed.
		$home_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );

		$candidates = array_values(
			array_filter(
				$candidates,
				static function ( $url ) use ( $home_host ) {
					$parts = wp_parse_url( (string) $url );

					if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
						return false;
					}

					if ( ! in_array( strtolower( (string) ( $parts['scheme'] ?? '' ) ), array( 'http', 'https' ), true ) ) {
						return false;
					}

					return strtolower( (string) $parts['host'] ) === $home_host;
				}
			)
		);

		if ( ! in_array( $core, $candidates, true ) ) {
			$candidates[] = $core;
		}

		$candidates = array_values( array_unique( array_filter( $candidates ) ) );

		$sitemap = self::fetch( $fetcher, $candidates[0], $timeout, 'SeoMila-CrawlerCheck/' . SEOMILA_VERSION );

		$details['sitemap_url']     = (string) $candidates[0];
		$details['sitemap_status']  = (int) $sitemap['status'];
		$results['crawler_sitemap'] = 200 === (int) $sitemap['status'] ? 'pass' : 'fail';

		$data = array(
			'results'   => $results,
			'details'   => $details,
			'timestamp' => time(),
		);

		Cache::set(
			self::CACHE_KEY,
			array(
				'hash' => $hash,
				'data' => $data,
			),
			self::TTL
		);

		return $data;
	}

	/**
	 * Fetch with a normalised response.
	 *
	 * @param callable $fetcher Fetcher.
	 * @param string   $url     URL.
	 * @param int      $timeout Timeout.
	 * @param string   $agent   User agent.
	 * @return array{status: int, headers: array<string, string>, body: string, error: string}
	 */
	private static function fetch( callable $fetcher, string $url, int $timeout, string $agent ): array {
		$response = $fetcher(
			$url,
			array(
				'timeout'    => $timeout,
				'user_agent' => $agent,
			)
		);

		if ( ! is_array( $response ) ) {
			return array(
				'status'  => 0,
				'headers' => array(),
				'body'    => '',
				'error'   => 'invalid response',
			);
		}

		$headers = array();

		if ( is_array( $response['headers'] ?? null ) ) {
			foreach ( $response['headers'] as $name => $value ) {
				$headers[ \SeoMila\Core\Value::string( $name ) ] = \SeoMila\Core\Value::string( $value );
			}
		}

		return array(
			'status'  => \SeoMila\Core\Value::int( $response['status'] ?? 0 ),
			'headers' => $headers,
			'body'    => \SeoMila\Core\Value::string( $response['body'] ?? '' ),
			'error'   => \SeoMila\Core\Value::string( $response['error'] ?? '' ),
		);
	}

	/**
	 * Meta robots content from HTML.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function metaRobots( string $html ): string {
		if ( '' === $html ) {
			return '';
		}

		if ( preg_match_all( '/<meta[^>]+name\s*=\s*["\']?(?:robots|googlebot)["\']?[^>]*>/i', $html, $tags ) ) {
			$values = array();

			foreach ( $tags[0] as $tag ) {
				if ( preg_match( '/content\s*=\s*["\']([^"\']*)["\']/i', $tag, $match ) ) {
					$values[] = strtolower( trim( $match[1] ) );
				}
			}

			return implode( ', ', array_filter( $values ) );
		}

		return '';
	}

	/**
	 * Canonical href from HTML.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function canonical( string $html ): string {
		if ( preg_match( '/<link[^>]+rel\s*=\s*["\']?canonical["\']?[^>]*>/i', $html, $tag ) ) {
			if ( preg_match( '/href\s*=\s*["\']([^"\']*)["\']/i', $tag[0], $match ) ) {
				return $match[1];
			}
		}

		return '';
	}

	/**
	 * Compare two URLs ignoring scheme case and a trailing slash.
	 *
	 * @param string $first  First URL.
	 * @param string $second Second URL.
	 * @return bool
	 */
	private static function sameUrl( string $first, string $second ): bool {
		$normalise = static function ( string $url ): string {
			$parts = wp_parse_url( $url );

			if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
				return '';
			}

			$scheme = strtolower( (string) ( $parts['scheme'] ?? 'https' ) );
			$host   = strtolower( (string) $parts['host'] );
			$path   = (string) ( $parts['path'] ?? '/' );

			return $scheme . '://' . $host . rtrim( $path, '/' ) . '/';
		};

		$a = $normalise( $first );
		$b = $normalise( $second );

		return '' !== $a && $a === $b;
	}
}
