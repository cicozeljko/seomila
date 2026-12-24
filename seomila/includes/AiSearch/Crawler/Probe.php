<?php
/**
 * HTTP probe.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Crawler;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal, bounded HTTP fetcher used by the crawler checker.
 *
 * Only same-site URLs are requested; the response body is capped and redirects
 * are limited. The fetcher is injectable so tests never touch the network.
 */
final class Probe {

	/**
	 * Fetch a URL.
	 *
	 * @param string               $url  URL.
	 * @param array<string, mixed> $args timeout, user_agent.
	 * @return array{status: int, headers: array<string, string>, body: string, error: string}
	 */
	public static function get( string $url, array $args = array() ): array {
		if ( 1 !== preg_match( '#^https?://#i', $url ) ) {
			return array(
				'status'  => 0,
				'headers' => array(),
				'body'    => '',
				'error'   => 'unsupported URL scheme',
			);
		}

		$timeout = isset( $args['timeout'] ) ? \SeoMila\Core\Value::int( $args['timeout'] ) : 10;
		$timeout = max( 3, min( 30, $timeout ) );

		// Callers that fetch URLs taken from content (for example external links)
		// enable this so WordPress blocks private, reserved and loopback hosts,
		// including on redirects.
		$reject_unsafe = ! empty( $args['reject_unsafe_urls'] );

		$user_agent = isset( $args['user_agent'] ) && is_string( $args['user_agent'] ) && '' !== $args['user_agent']
			? $args['user_agent']
			: 'SeoMila-CrawlerCheck/' . SEOMILA_VERSION . ' (+' . home_url( '/' ) . ')';

		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => $timeout,
				'redirection'         => 3,
				'reject_unsafe_urls'  => $reject_unsafe,
				'sslverify'           => true,
				'user-agent'          => $user_agent,
				'limit_response_size' => 512000,
				'headers'             => array(
					'Accept' => 'text/plain,text/html,application/xml;q=0.9,*/*;q=0.8',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'status'  => 0,
				'headers' => array(),
				'body'    => '',
				'error'   => (string) $response->get_error_message(),
			);
		}

		$headers = array();

		foreach ( wp_remote_retrieve_headers( $response ) as $name => $value ) {
			$headers[ strtolower( \SeoMila\Core\Value::string( $name ) ) ] = is_array( $value )
				? implode( ', ', \SeoMila\Core\Value::strings( $value ) )
				: \SeoMila\Core\Value::string( $value );
		}

		return array(
			'status'  => (int) wp_remote_retrieve_response_code( $response ),
			'headers' => $headers,
			'body'    => (string) wp_remote_retrieve_body( $response ),
			'error'   => '',
		);
	}
}
