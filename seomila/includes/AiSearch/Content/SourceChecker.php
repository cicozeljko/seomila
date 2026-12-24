<?php
/**
 * Source and citation checks.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic source transparency checks and an opt-in link probe.
 *
 * @phpstan-import-type ParsedContent from \SeoMila\Content\Engine
 */
final class SourceChecker {

	/**
	 * Domain suffixes treated as an authority signal (never as proof).
	 *
	 * @return string[]
	 */
	private static function authoritySuffixes(): array {
		return array( '.gov', '.edu', '.int', 'who.int', 'wikipedia.org', 'doi.org', 'w3.org', 'schema.org', 'arxiv.org', 'ncbi.nlm.nih.gov', 'developer.mozilla.org' );
	}

	/**
	 * Analyze one document.
	 *
	 * @param \WP_Post                  $post     Post.
	 * @param array<string, mixed>      $settings Plugin settings.
	 * @param array<string, mixed>      $doc      Parsed document.
	 * @phpstan-param ParsedContent $doc
	 * @param array<string, mixed>|null $links Result of a link check, when run.
	 * @return array{results: array<string, string>, details: array<string, string>}
	 */
	public static function analyze( \WP_Post $post, array $settings, array $doc, ?array $links = null ): array {
		unset( $settings );

		$results = array();
		$details = array();

		$external  = 0;
		$internal  = 0;
		$generic   = 0;
		$authority = 0;
		$original  = 0;

		foreach ( $doc['links'] as $link ) {
			if ( ! empty( $link['internal'] ) ) {
				++$internal;

				continue;
			}

			++$external;

			if ( ! empty( $link['generic'] ) ) {
				++$generic;
			}

			$domain = strtolower( (string) $link['domain'] );

			foreach ( self::authoritySuffixes() as $suffix ) {
				if ( '' !== $domain && ( ltrim( $suffix, '.' ) === $domain || substr( $domain, -strlen( $suffix ) ) === $suffix ) ) {
					++$authority;

					if ( false !== strpos( $suffix, 'doi.org' ) || '.gov' === $suffix || '.edu' === $suffix ) {
						++$original;
					}

					break;
				}
			}
		}

		$results['sources_external'] = $external > 0 ? 'pass' : 'warn';
		/* translators: %d: number of external links. */
		$details['sources_external'] = sprintf( __( 'External links: %d.', 'seomila' ), $external );

		$results['sources_internal'] = $internal > 0 ? 'pass' : 'warn';
		/* translators: %d: number of internal links. */
		$details['sources_internal'] = sprintf( __( 'Internal links: %d.', 'seomila' ), $internal );

		if ( 0 === $external ) {
			$results['sources_authority_signal'] = 'unavailable';
			$details['sources_authority_signal'] = __( 'No external links to judge.', 'seomila' );
		} else {
			$results['sources_authority_signal'] = $authority > 0 ? 'pass' : 'warn';
			$details['sources_authority_signal'] = $authority > 0
				/* translators: %d: number of authority-signal links. */
				? sprintf( __( 'Links to well-known documentation or research: %d.', 'seomila' ), $authority )
				: __( 'No link to a well-known documentation, research or government source.', 'seomila' );
		}

		if ( 0 === $external + $internal ) {
			$results['sources_anchor_quality'] = 'unavailable';
			$details['sources_anchor_quality'] = __( 'No links to judge.', 'seomila' );
		} else {
			$results['sources_anchor_quality'] = 0 === $generic ? 'pass' : 'warn';
			/* translators: %d: generic link texts. */
			$details['sources_anchor_quality'] = sprintf( __( 'Generic link texts such as "click here": %d.', 'seomila' ), $generic );
		}

		$author_name = get_the_author_meta( 'display_name', (int) $post->post_author );
		$author_url  = get_author_posts_url( (int) $post->post_author );

		if ( '' !== trim( (string) $author_name ) && '' !== (string) $author_url ) {
			$results['sources_author_transparency'] = 'pass';
			/* translators: %s: author name. */
			$details['sources_author_transparency'] = sprintf( __( 'Author page available for %s.', 'seomila' ), trim( (string) $author_name ) );
		} elseif ( '' !== trim( (string) $author_name ) ) {
			$results['sources_author_transparency'] = 'warn';
			$details['sources_author_transparency'] = __( 'Author name present but no author archive URL.', 'seomila' );
		} else {
			$results['sources_author_transparency'] = 'fail';
			$details['sources_author_transparency'] = __( 'No author information.', 'seomila' );
		}

		$references_heading = false;

		foreach ( $doc['headings'] as $heading ) {
			if ( preg_match( '/(sources?|references?|izvori|literatura|bibliografija)/iu', (string) $heading['text'] ) ) {
				$references_heading = true;
				break;
			}
		}

		if ( 0 === $external ) {
			$results['sources_original_refs'] = 'unavailable';
			$details['sources_original_refs'] = __( 'No external links to judge.', 'seomila' );
		} else {
			$has_original = $original > 0 || $references_heading;

			$results['sources_original_refs'] = $has_original ? 'pass' : 'warn';
			$details['sources_original_refs'] = $has_original
				? __( 'The content points to primary documentation, research or a sources section.', 'seomila' )
				: __( 'No link to primary documentation or research and no sources section.', 'seomila' );
		}

		if ( null === $links ) {
			$results['sources_broken'] = 'unavailable';
			$details['sources_broken'] = __( 'The link check has not run.', 'seomila' );
		} elseif ( ! empty( $links['broken'] ) ) {
			$results['sources_broken'] = 'fail';
			$broken_count              = is_array( $links['broken'] ) ? count( $links['broken'] ) : 0;
			/* translators: %d: number of broken links. */
			$details['sources_broken'] = sprintf( __( 'Links returning 404 or 410: %d.', 'seomila' ), $broken_count );
		} elseif ( \SeoMila\Core\Value::int( $links['checked'] ?? 0 ) > 0 ) {
			$results['sources_broken'] = 'pass';
			/* translators: %d: number of checked links. */
			$details['sources_broken'] = sprintf( __( 'Links checked: %d, no 404 or 410 responses.', 'seomila' ), \SeoMila\Core\Value::int( $links['checked'] ?? 0 ) );
		} else {
			$results['sources_broken'] = 'unavailable';
			$details['sources_broken'] = __( 'No links were checked.', 'seomila' );
		}

		return array(
			'results' => $results,
			'details' => $details,
		);
	}

	/**
	 * Probe external links, capped and only when the administrator asks.
	 *
	 * @param string[] $urls    URLs to check.
	 * @param callable $fetcher Fetcher.
	 * @param int      $timeout Timeout per request.
	 * @return array{checked: int, broken: string[], unknown: string[]}
	 */
	public static function checkBrokenLinks( array $urls, callable $fetcher, int $timeout = 5 ): array {
		$urls = array_values(
			array_unique(
				array_filter(
					$urls,
					static function ( $url ) {
						if ( ! is_string( $url ) || 1 !== preg_match( '#^https?://#i', $url ) ) {
							return false;
						}

						$parts = wp_parse_url( $url );

						if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
							return false;
						}

						$host = strtolower( (string) $parts['host'] );

						if ( 'localhost' === $host || '.local' === substr( $host, -6 ) || '.internal' === substr( $host, -9 ) ) {
							return false;
						}

						if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
							return (bool) filter_var(
								$host,
								FILTER_VALIDATE_IP,
								FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
							);
						}

						return true;
					}
				)
			)
		);

		$urls = array_slice( $urls, 0, 10 );

		$broken  = array();
		$unknown = array();
		$checked = 0;

		foreach ( $urls as $url ) {
			$response = $fetcher(
				$url,
				array(
					'timeout'            => max( 3, min( 15, $timeout ) ),
					'user_agent'         => 'SeoMila-LinkCheck/' . SEOMILA_VERSION,
					'reject_unsafe_urls' => true,
				)
			);

			$status = is_array( $response ) ? \SeoMila\Core\Value::int( $response['status'] ?? 0 ) : 0;

			if ( 0 === $status ) {
				$unknown[] = $url;

				continue;
			}

			++$checked;

			if ( 404 === $status || 410 === $status ) {
				$broken[] = $url;
			} elseif ( $status >= 500 || 429 === $status ) {
				$unknown[] = $url;
			}
		}

		return array(
			'checked' => $checked,
			'broken'  => $broken,
			'unknown' => $unknown,
		);
	}
}
