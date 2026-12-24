<?php
/**
 * JSON-LD graph.
 *
 * @package SeoMila
 */

namespace SeoMila\Schema;

use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Assembles one JSON-LD graph per page and encodes it safely.
 *
 * Only data that exists on the site is emitted: no ratings, reviews, prices or
 * other business facts are invented, and empty properties are removed.
 */
final class Schema {

	/**
	 * Build the graph.
	 *
	 * @param \WP_Post|null        $post     Queried object, or null.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	public static function graph( ?\WP_Post $post, array $settings ): array {
		$nodes       = array();
		$identity_id = null;

		if ( (bool) ( $settings['schema_organization'] ?? true ) ) {
			$identity = 'person' === \SeoMila\Core\Value::string( $settings['identity_type'] ?? 'organization' )
				? Person::build( $settings )
				: Organization::build( $settings );

			if ( null !== $identity ) {
				$identity_id = \SeoMila\Core\Value::string( $identity['@id'] ?? '' );
				$nodes[]     = $identity;
			}
		}

		if ( (bool) ( $settings['schema_website'] ?? true ) ) {
			$nodes[] = Website::build( $settings, $identity_id );
		}

		if ( null !== $post ) {
			$types = Sanitization::postTypeList( $settings['enabled_post_types'] ?? array() );

			if ( (bool) ( $settings['schema_article'] ?? true ) && in_array( $post->post_type, $types, true ) ) {
				$article = Article::build( $post, $settings, $identity_id );

				if ( null !== $article ) {
					$nodes[] = $article;
				}
			}

			if ( (bool) ( $settings['schema_breadcrumb'] ?? true ) ) {
				$breadcrumb = Breadcrumb::build( $post );

				if ( null !== $breadcrumb ) {
					$nodes[] = $breadcrumb;
				}
			}
		}

		$nodes = array_values( array_filter( array_map( array( self::class, 'compact' ), $nodes ) ) );

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $nodes,
		);
	}

	/**
	 * Encode the graph as JSON, or return an empty string.
	 *
	 * The result is validated by decoding it again and `<`, `>` and `&` are
	 * hex-escaped so the payload cannot close the script element.
	 *
	 * @param array<string, mixed> $graph Graph.
	 * @return string
	 */
	public static function encode( array $graph ): string {
		if ( empty( $graph['@graph'] ) || ! is_array( $graph['@graph'] ) ) {
			return '';
		}

		$json = wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $json ) || '' === $json ) {
			return '';
		}

		$decoded = json_decode( $json, true );

		if ( ! is_array( $decoded ) || empty( $decoded['@graph'] ) ) {
			return '';
		}

		return str_replace(
			array( '<', '>', '&' ),
			array( '\u003C', '\u003E', '\u0026' ),
			$json
		);
	}

	/**
	 * Remove empty properties, recursively.
	 *
	 * @param array<mixed> $data Node data.
	 * @return array<string, mixed>
	 */
	private static function compact( array $data ): array {
		$clean = array();

		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = self::compact( $value );

				if ( array() === $value ) {
					continue;
				}
			} elseif ( null === $value || '' === $value ) {
				continue;
			}

			$clean[ \SeoMila\Core\Value::string( $key ) ] = $value;
		}

		return $clean;
	}
}
