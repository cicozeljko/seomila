<?php
/**
 * AI Search analysis runner.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

use SeoMila\AiSearch\Content\ContentAnalyzer;
use SeoMila\AiSearch\Content\EntityAnalyzer;
use SeoMila\AiSearch\Content\Html;
use SeoMila\AiSearch\Content\SourceChecker;
use SeoMila\AiSearch\Schema\SchemaValidator;
use SeoMila\Metadata\Fields;
use SeoMila\Schema\Schema;
use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Runs the checks that are available in the current phase.
 *
 * Phase 1 measures structured data and freshness from existing SeoMila data.
 * Later phases append checks to the same registry and results map.
 */
final class Analysis {

	/**
	 * Representative document: the most recently modified published post of an
	 * enabled type.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return \WP_Post|null
	 */
	public static function representativePost( array $settings ): ?\WP_Post {
		$types = Sanitization::postTypeList( $settings['enabled_post_types'] ?? array() );

		if ( array() === $types ) {
			return null;
		}

		$posts = get_posts(
			array(
				'numberposts' => 1,
				'post_type'   => $types,
				'post_status' => 'publish',
				'orderby'     => 'modified',
				'order'       => 'DESC',
			)
		);

		return array() === $posts ? null : $posts[0];
	}

	/**
	 * Run every available check for one document.
	 *
	 * @param \WP_Post|null             $post     Document, or null.
	 * @param array<string, mixed>      $settings Plugin settings.
	 * @param array<string, mixed>|null $crawler Cached crawler result, when available.
	 * @param array<string, mixed>|null $links   Result of a link check, when available.
	 * @return array<string, mixed>
	 */
	public static function run( ?\WP_Post $post, array $settings, ?array $crawler = null, ?array $links = null ): array {
		$results = array();
		$graph   = Schema::graph( $post, $settings );
		$json    = Schema::encode( $graph );

		$nodes = is_array( $graph['@graph'] ?? null ) ? $graph['@graph'] : array();
		$types = array();
		$ids   = array();

		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			if ( isset( $node['@type'] ) && is_string( $node['@type'] ) ) {
				$types[] = $node['@type'];
			}

			if ( isset( $node['@id'] ) && is_string( $node['@id'] ) ) {
				$ids[] = $node['@id'];
			}
		}

		$results['schema_json_valid'] = '' !== $json ? 'pass' : 'fail';

		if ( empty( $settings['schema_organization'] ) ) {
			$results['schema_identity'] = 'unavailable';
		} else {
			$identity_present = false;

			foreach ( $nodes as $identity_node ) {
				if ( ! is_array( $identity_node ) ) {
					continue;
				}

				$identity_id = isset( $identity_node['@id'] ) && is_string( $identity_node['@id'] ) ? $identity_node['@id'] : '';

				if ( '' !== $identity_id && ( '#organization' === substr( $identity_id, -13 ) || '#person' === substr( $identity_id, -7 ) ) ) {
					$identity_present = true;
				}
			}

			$results['schema_identity'] = $identity_present ? 'pass' : 'fail';
		}

		if ( empty( $settings['schema_website'] ) ) {
			$results['schema_website'] = 'unavailable';
		} else {
			$results['schema_website'] = in_array( 'WebSite', $types, true ) ? 'pass' : 'fail';
		}

		$enabled_types = Sanitization::postTypeList( $settings['enabled_post_types'] ?? array() );

		if (
			null === $post
			|| ! in_array( $post->post_type, $enabled_types, true )
			|| empty( $settings['schema_article'] )
		) {
			$results['schema_article'] = 'unavailable';
		} else {
			$results['schema_article'] = ( in_array( 'Article', $types, true ) || in_array( 'BlogPosting', $types, true ) )
				? 'pass'
				: 'fail';
		}

		if ( array() === $ids ) {
			$results['schema_unique_ids'] = 'unavailable';
		} else {
			$results['schema_unique_ids'] = count( $ids ) === count( array_unique( $ids ) ) ? 'pass' : 'fail';
		}

		$document = array(
			'id'       => 0,
			'title'    => '',
			'url'      => '',
			'modified' => '',
			'exists'   => false,
		);

		if ( null === $post ) {
			$results['freshness_published'] = 'unavailable';
			$results['freshness_modified']  = 'unavailable';
			$results['freshness_recent']    = 'unavailable';
		} else {
			$published = get_the_date( 'c', $post );
			$modified  = get_the_modified_date( 'c', $post );

			$document = array(
				'id'       => (int) $post->ID,
				'title'    => trim( get_the_title( $post ) ),
				'url'      => (string) get_permalink( $post ),
				'modified' => is_string( $modified ) ? $modified : '',
				'exists'   => true,
			);

			$results['freshness_published'] = ( is_string( $published ) && '' !== $published ) ? 'pass' : 'fail';
			$results['freshness_modified']  = ( is_string( $modified ) && '' !== $modified ) ? 'pass' : 'fail';

			if ( 'pass' === $results['freshness_modified'] ) {
				$months = self::monthsSince( (string) $modified );

				if ( $months <= 12 ) {
					$results['freshness_recent'] = 'pass';
				} elseif ( $months <= 24 ) {
					$results['freshness_recent'] = 'warn';
				} else {
					$results['freshness_recent'] = 'fail';
				}
			} else {
				$results['freshness_recent'] = 'unavailable';
			}
		}

		if ( is_array( $crawler ) && isset( $crawler['results'] ) && is_array( $crawler['results'] ) ) {
			foreach ( $crawler['results'] as $id => $status ) {
				if ( 0 === strpos( (string) $id, 'crawler_' ) ) {
					$results[ $id ] = $status;
				}
			}
		}

		$validation = SchemaValidator::validate( $graph, $post, $settings );
		$results    = array_merge( $results, $validation['results'] );
		$details    = $validation['details'];

		$entity    = array(
			'name'   => '',
			'source' => '',
		);
		$keyword   = '';
		$questions = 0;

		if ( null !== $post ) {
			$document_html = Html::parse( (string) $post->post_content );
			$questions_raw = $document_html['questions'] ?? array();
			$questions     = is_array( $questions_raw ) ? count( $questions_raw ) : 0;
			$keyword       = trim( \SeoMila\Core\Value::string( Fields::value( $post->ID, Fields::FOCUS_KEYWORD ) ) );

			$identity = 'person' === \SeoMila\Core\Value::string( ( $settings['identity_type'] ?? 'organization' ) )
				? trim( \SeoMila\Core\Value::string( ( $settings['person_name'] ?? '' ) ) )
				: trim( \SeoMila\Core\Value::string( ( $settings['organization_name'] ?? '' ) ) );

			$topic = '' !== $keyword ? $keyword : ( '' !== $identity ? $identity : trim( get_the_title( $post ) ) );

			$content       = ContentAnalyzer::analyze( $post, $settings, $document_html, $keyword, $topic );
			$entity_result = EntityAnalyzer::analyze( $post, $settings, $document_html, $graph );
			$sources       = SourceChecker::analyze( $post, $settings, $document_html, $links );

			$results = array_merge( $results, $content['results'], $entity_result['results'], $sources['results'] );
			$details = array_merge( $details, $content['details'], $entity_result['details'], $sources['details'] );
			$entity  = $entity_result['entity'];
		}

		return array(
			'results'     => $results,
			'document'    => $document,
			'timestamp'   => time(),
			'crawler'     => $crawler,
			'details'     => $details,
			'entity'      => $entity,
			'keyword'     => $keyword,
			'questions'   => $questions,
			'graph_nodes' => $validation['nodes'],
		);
	}

	/**
	 * Whole months since a date.
	 *
	 * @param string $date ISO date.
	 * @return int
	 */
	private static function monthsSince( string $date ): int {
		$then = strtotime( $date );

		if ( false === $then ) {
			return 0;
		}

		$from = new \DateTimeImmutable( gmdate( 'Y-m-d', $then ) );
		$now  = new \DateTimeImmutable( gmdate( 'Y-m-d' ) );

		$diff = $from->diff( $now );

		return (int) ( $diff->y * 12 + $diff->m );
	}
}
