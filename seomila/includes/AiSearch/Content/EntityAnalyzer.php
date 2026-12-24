<?php
/**
 * Entity signals.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Content;

use SeoMila\Metadata\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Rule-based entity signals from settings, headings, content and structured
 * data. This is not AI entity recognition and says so in the interface.
 *
 * @phpstan-import-type ParsedContent from \SeoMila\Content\Engine
 */
final class EntityAnalyzer {

	/**
	 * Analyze one document.
	 *
	 * @param \WP_Post             $post     Post.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param array<string, mixed> $doc      Parsed document.
	 * @phpstan-param ParsedContent $doc
	 * @param array<string, mixed> $graph    JSON-LD graph.
	 * @return array{results: array<string, string>, details: array<string, string>, entity: array{name: string, source: string}}
	 */
	public static function analyze( \WP_Post $post, array $settings, array $doc, array $graph ): array {
		$results = array();
		$details = array();

		$identity = 'person' === \SeoMila\Core\Value::string( ( $settings['identity_type'] ?? 'organization' ) )
			? trim( \SeoMila\Core\Value::string( ( $settings['person_name'] ?? '' ) ) )
			: trim( \SeoMila\Core\Value::string( ( $settings['organization_name'] ?? '' ) ) );

		$entity = $identity;
		$source = 'settings';

		if ( '' === $entity ) {
			$entity = trim( (string) get_bloginfo( 'name' ) );
			$source = 'site';
		}

		if ( '' === $identity && '' !== $entity ) {
			$results['entity_identified'] = 'warn';
			/* translators: %s: entity name. */
			$details['entity_identified'] = sprintf( __( 'The identity falls back to the site name "%s"; set an organization or person identity.', 'seomila' ), $entity );
		} elseif ( '' !== $identity ) {
			$results['entity_identified'] = 'pass';
			/* translators: %s: entity name. */
			$details['entity_identified'] = sprintf( __( 'Primary entity: %s.', 'seomila' ), $identity );
		} else {
			$results['entity_identified'] = 'unavailable';
			$details['entity_identified'] = __( 'No entity name available.', 'seomila' );
		}

		$title = (string) get_the_title( $post );

		if ( '' === $entity ) {
			$results['entity_in_title'] = 'unavailable';
			$details['entity_in_title'] = __( 'No entity name to look for.', 'seomila' );
		} else {
			$in_title = false !== Text::find( $title, $entity );

			$results['entity_in_title'] = $in_title ? 'pass' : 'warn';
			$details['entity_in_title'] = $in_title
				/* translators: %s: entity name. */
				? sprintf( __( 'The entity "%s" appears in the title.', 'seomila' ), $entity )
				/* translators: %s: entity name. */
				: sprintf( __( 'The entity "%s" does not appear in the title.', 'seomila' ), $entity );
		}

		$occurrences = 0;

		if ( '' !== $entity ) {
			$haystack    = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $doc['text'] ) : strtolower( (string) $doc['text'] );
			$needle      = function_exists( 'mb_strtolower' ) ? mb_strtolower( $entity ) : strtolower( $entity );
			$occurrences = (int) substr_count( $haystack, $needle );
		}

		if ( $occurrences >= 2 ) {
			$results['entity_consistency'] = 'pass';
		} elseif ( $occurrences >= 1 ) {
			$results['entity_consistency'] = 'warn';
		} else {
			$results['entity_consistency'] = 'fail';
		}

		/* translators: %d: occurrences. */
		$details['entity_consistency'] = sprintf( __( 'Entity name occurrences in the content: %d.', 'seomila' ), $occurrences );

		$tagline = trim( (string) get_bloginfo( 'description' ) );

		if ( '' !== $tagline ) {
			$results['entity_description'] = 'pass';
			/* translators: %s: tagline. */
			$details['entity_description'] = sprintf( __( 'Entity description: %s', 'seomila' ), $tagline );
		} else {
			$results['entity_description'] = 'warn';
			$details['entity_description'] = __( 'No site tagline or entity description.', 'seomila' );
		}

		$identity_nodes = array();
		$graph_nodes    = $graph['@graph'] ?? array();
		$graph_nodes    = is_array( $graph_nodes ) ? $graph_nodes : array();

		foreach ( $graph_nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			$node_id = isset( $node['@id'] ) && is_string( $node['@id'] ) ? $node['@id'] : '';

			if ( '' !== $node_id && ( '#organization' === substr( $node_id, -13 ) || '#person' === substr( $node_id, -7 ) ) ) {
				$identity_nodes[] = $node;
			}
		}

		if ( empty( $settings['schema_organization'] ) ) {
			$results['entity_markup'] = 'unavailable';
			$details['entity_markup'] = __( 'The identity node is disabled in the settings.', 'seomila' );
		} elseif ( array() === $identity_nodes ) {
			$results['entity_markup'] = 'fail';
			$details['entity_markup'] = __( 'No Organization or Person node in the graph.', 'seomila' );
		} else {
			$match = false;

			foreach ( $identity_nodes as $node ) {
				if ( isset( $node['name'] ) && 0 === strcasecmp( \SeoMila\Core\Value::string( $node['name'] ), $entity ) ) {
					$match = true;
				}
			}

			$results['entity_markup'] = $match ? 'pass' : 'fail';
			$details['entity_markup'] = $match
				? __( 'The identity node matches the configured entity name.', 'seomila' )
				: __( 'The identity node name differs from the configured entity name.', 'seomila' );
		}

		$has_relation = false;

		foreach ( $graph_nodes as $node ) {
			if ( is_array( $node ) && ( isset( $node['publisher'] ) || isset( $node['author'] ) ) ) {
				$has_relation = true;
			}
		}

		$internal = 0;

		foreach ( $doc['links'] as $link ) {
			if ( ! empty( $link['internal'] ) ) {
				++$internal;
			}
		}

		if ( $has_relation || $internal > 0 ) {
			$results['entity_relationships'] = 'pass';
			$details['entity_relationships'] = $has_relation
				? __( 'The structured data links the identity to the content.', 'seomila' )
				: __( 'Internal links connect the content to the site.', 'seomila' );
		} else {
			$results['entity_relationships'] = 'warn';
			$details['entity_relationships'] = __( 'No declared relationship between the entity and this content.', 'seomila' );
		}

		return array(
			'results' => $results,
			'details' => $details,
			'entity'  => array(
				'name'   => $entity,
				'source' => $source,
			),
		);
	}
}
