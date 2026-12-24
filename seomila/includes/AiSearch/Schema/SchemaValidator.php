<?php
/**
 * Structured data validation.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Schema;

use SeoMila\Metadata\Title;

defined( 'ABSPATH' ) || exit;

/**
 * Validates a JSON-LD graph against Schema.org rules used by the plugin.
 *
 * No rich-result promise: the result only reports syntax, required and
 * recommended properties, URLs and consistency with the page.
 */
final class SchemaValidator {

	/**
	 * Rules per supported type.
	 *
	 * @return array<string, array{required: string[], recommended: string[]}>
	 */
	public static function rules(): array {
		$article = array(
			'required'    => array( 'headline', 'datePublished' ),
			'recommended' => array( 'description', 'image', 'author', 'publisher', 'mainEntityOfPage', 'dateModified' ),
		);

		$organization = array(
			'required'    => array( 'name', 'url' ),
			'recommended' => array( 'logo', 'description', 'sameAs' ),
		);

		return array(
			'Article'        => $article,
			'BlogPosting'    => $article,
			'WebPage'        => array(
				'required'    => array( 'url' ),
				'recommended' => array( 'name', 'description', 'isPartOf' ),
			),
			'WebSite'        => array(
				'required'    => array( 'name', 'url' ),
				'recommended' => array( 'description', 'inLanguage', 'publisher' ),
			),
			'Organization'   => $organization,
			'Corporation'    => $organization,
			'OnlineStore'    => $organization,
			'NGO'            => $organization,
			'LocalBusiness'  => array(
				'required'    => array( 'name', 'address' ),
				'recommended' => array( 'telephone', 'openingHours', 'url' ),
			),
			'Person'         => array(
				'required'    => array( 'name' ),
				'recommended' => array( 'url', 'jobTitle', 'sameAs' ),
			),
			'Product'        => array(
				'required'    => array( 'name' ),
				'recommended' => array( 'image', 'description', 'offers', 'brand', 'review' ),
			),
			'BreadcrumbList' => array(
				'required'    => array( 'itemListElement' ),
				'recommended' => array(),
			),
			'FAQPage'        => array(
				'required'    => array( 'mainEntity' ),
				'recommended' => array(),
			),
			'HowTo'          => array(
				'required'    => array( 'name', 'step' ),
				'recommended' => array( 'totalTime', 'tool', 'supply' ),
			),
		);
	}

	/**
	 * Validate a graph.
	 *
	 * @param array<string, mixed> $graph    JSON-LD graph.
	 * @param \WP_Post|null        $post     Document, when available.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array{results: array<string, string>, details: array<string, string>, nodes: array<int, array{type: string, id: string, name: string}>}
	 */
	public static function validate( array $graph, ?\WP_Post $post, array $settings ): array {
		$rules  = self::rules();
		$nodes  = is_array( $graph['@graph'] ?? null ) ? $graph['@graph'] : array();
		$result = array(
			'results' => array(),
			'details' => array(),
		);

		$types     = array();
		$missing_r = array();
		$missing_d = array();
		$type_list = array();

		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			$type = isset( $node['@type'] ) && is_string( $node['@type'] ) ? $node['@type'] : '';

			if ( '' === $type ) {
				continue;
			}

			$types[] = $type;

			$type_list[] = array(
				'type' => $type,
				'id'   => isset( $node['@id'] ) && is_string( $node['@id'] ) ? $node['@id'] : '',
				'name' => isset( $node['name'] ) && is_string( $node['name'] ) ? $node['name'] : \SeoMila\Core\Value::string( $node['headline'] ?? '' ),
			);

			if ( ! isset( $rules[ $type ] ) ) {
				continue;
			}

			foreach ( $rules[ $type ]['required'] as $property ) {
				if ( ! self::hasProperty( $node, $property ) ) {
					$missing_r[] = $type . '.' . $property;
				}
			}

			foreach ( $rules[ $type ]['recommended'] as $property ) {
				if ( ! self::hasProperty( $node, $property ) ) {
					$missing_d[] = $type . '.' . $property;
				}
			}
		}

		if ( array() === $type_list ) {
			$result['results']['schema_required']    = 'unavailable';
			$result['details']['schema_required']    = __( 'No structured data nodes to validate.', 'seomila' );
			$result['results']['schema_recommended'] = 'unavailable';
			$result['details']['schema_recommended'] = __( 'No structured data nodes to validate.', 'seomila' );
			$result['results']['schema_urls']        = 'unavailable';
			$result['details']['schema_urls']        = __( 'No structured data nodes to validate.', 'seomila' );
			$result['results']['schema_consistency'] = 'unavailable';
			$result['details']['schema_consistency'] = __( 'No structured data nodes to validate.', 'seomila' );

			return array_merge( $result, array( 'nodes' => array() ) );
		}

		$result['results']['schema_required'] = array() === $missing_r ? 'pass' : 'fail';
		$result['details']['schema_required'] = array() === $missing_r
			? __( 'All required properties are present for the detected types.', 'seomila' )
			/* translators: %s: missing properties. */
			: sprintf( __( 'Missing required properties: %s.', 'seomila' ), implode( ', ', array_unique( $missing_r ) ) );

		if ( array() === $missing_d ) {
			$result['results']['schema_recommended'] = 'pass';
			$result['details']['schema_recommended'] = __( 'All recommended properties are present.', 'seomila' );
		} elseif ( count( $missing_d ) <= 3 ) {
			$result['results']['schema_recommended'] = 'warn';
			/* translators: %s: missing properties. */
			$result['details']['schema_recommended'] = sprintf( __( 'Missing recommended properties: %s.', 'seomila' ), implode( ', ', array_unique( $missing_d ) ) );
		} else {
			$result['results']['schema_recommended'] = 'warn';
			/* translators: %d: number of missing properties. */
			$result['details']['schema_recommended'] = sprintf( __( '%d recommended properties are missing.', 'seomila' ), count( $missing_d ) );
		}

		$urls    = array();
		$invalid = array();

		foreach ( $nodes as $node ) {
			if ( is_array( $node ) ) {
				self::collectUrls( $node, $urls );
			}
		}

		foreach ( array_unique( $urls ) as $url ) {
			if ( ! self::validUrl( $url ) ) {
				$invalid[] = $url;
			}
		}

		$result['results']['schema_urls'] = array() === $invalid ? 'pass' : 'fail';
		$result['details']['schema_urls'] = array() === $invalid
			? __( 'All URLs in the graph are absolute http(s) URLs.', 'seomila' )
			/* translators: %s: invalid URLs. */
			: sprintf( __( 'Invalid URLs: %s.', 'seomila' ), implode( ', ', array_slice( array_unique( $invalid ), 0, 5 ) ) );

		$result['results']['schema_consistency'] = 'unavailable';
		$result['details']['schema_consistency'] = __( 'No document to compare the structured data with.', 'seomila' );

		if ( null !== $post ) {
			$article = null;

			foreach ( $nodes as $node ) {
				if ( is_array( $node ) && isset( $node['@type'] ) && in_array( $node['@type'], array( 'Article', 'BlogPosting' ), true ) ) {
					$article = $node;
					break;
				}
			}

			if ( null === $article ) {
				$result['results']['schema_consistency'] = 'unavailable';
				$result['details']['schema_consistency'] = __( 'No article node to compare with the document.', 'seomila' );
			} else {
				$expected_headline = Title::resolve( $post, $settings );

				if ( '' === $expected_headline ) {
					$expected_headline = trim( get_the_title( $post ) );
				}

				$issues = array();

				if ( isset( $article['headline'] ) && 0 !== strcasecmp( trim( \SeoMila\Core\Value::string( $article['headline'] ) ), $expected_headline ) ) {
					$issues[] = __( 'the headline differs from the page title', 'seomila' );
				}

				$published = (string) get_the_date( 'Y-m-d', $post );
				$modified  = (string) get_the_modified_date( 'Y-m-d', $post );

				if (
					isset( $article['datePublished'] )
					&& is_string( $article['datePublished'] )
					&& '' !== $published
					&& substr( $article['datePublished'], 0, 10 ) !== $published
				) {
					$issues[] = __( 'the publication date differs from the post date', 'seomila' );
				}

				if (
					isset( $article['dateModified'] )
					&& is_string( $article['dateModified'] )
					&& '' !== $modified
					&& substr( $article['dateModified'], 0, 10 ) !== $modified
				) {
					$issues[] = __( 'the modification date differs from the post date', 'seomila' );
				}

				$result['results']['schema_consistency'] = array() === $issues ? 'pass' : 'fail';
				$result['details']['schema_consistency'] = array() === $issues
					? __( 'The structured data matches the visible page data.', 'seomila' )
					/* translators: %s: issues. */
					: sprintf( __( 'Inconsistencies: %s.', 'seomila' ), implode( '; ', $issues ) );
			}
		}

		return array_merge(
			$result,
			array(
				'nodes' => $type_list,
			)
		);
	}

	/**
	 * Whether a property is present and non-empty.
	 *
	 * @param array<mixed> $node     Node.
	 * @param string       $property Property.
	 * @return bool
	 */
	private static function hasProperty( array $node, string $property ): bool {
		if ( ! array_key_exists( $property, $node ) ) {
			return false;
		}

		$value = $node[ $property ];

		if ( is_string( $value ) ) {
			return '' !== trim( $value );
		}

		if ( is_array( $value ) ) {
			return array() !== $value;
		}

		return null !== $value;
	}

	/**
	 * Collect URL-like values.
	 *
	 * @param array<mixed> $node Node.
	 * @param string[]     $urls Collected URLs.
	 * @return void
	 */
	private static function collectUrls( array $node, array &$urls ): void {
		foreach ( $node as $key => $value ) {
			if ( in_array( $key, array( 'url', '@id', 'item', 'sameAs', 'image', 'logo' ), true ) ) {
				if ( is_string( $value ) ) {
					$urls[] = $value;
				} elseif ( is_array( $value ) ) {
					foreach ( $value as $item ) {
						if ( is_string( $item ) ) {
							$urls[] = $item;
						}
					}
				}
			}

			if ( is_array( $value ) && ! in_array( $key, array( 'url', '@id', 'item', 'sameAs', 'image', 'logo' ), true ) ) {
				self::collectUrls( $value, $urls );
			}
		}
	}

	/**
	 * Validate an absolute http(s) URL.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private static function validUrl( string $url ): bool {
		$url = trim( $url );

		if ( '' === $url ) {
			return true;
		}

		$parts = wp_parse_url( $url );

		return is_array( $parts )
			&& ! empty( $parts['host'] )
			&& in_array( strtolower( (string) ( $parts['scheme'] ?? '' ) ), array( 'http', 'https' ), true );
	}
}
