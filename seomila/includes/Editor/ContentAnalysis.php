<?php
/**
 * Local content analysis.
 *
 * @package SeoMila
 */

namespace SeoMila\Editor;

use SeoMila\Content\Engine;
use SeoMila\Core\Loader;
use SeoMila\Core\Settings;
use SeoMila\Core\Value;
use SeoMila\Metadata\Description;
use SeoMila\Metadata\Fields;
use SeoMila\Metadata\Text;
use SeoMila\Metadata\Title;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic, local content checks with a REST endpoint for the editor.
 *
 * Nothing leaves the site, the content is never modified, and the result is not
 * presented as a search engine ranking score.
 */
final class ContentAnalysis {

	/**
	 * REST namespace.
	 */
	public const REST_NAMESPACE = 'seomila/v1';

	/**
	 * REST route.
	 */
	public const ROUTE = '/analysis';

	/**
	 * Maximum content length accepted from the editor, in bytes.
	 */
	public const MAX_CONTENT = 200000;

	/**
	 * Queue the REST route.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'rest_api_init', array( $this, 'registerRoute' ) );
	}

	/**
	 * Register the analysis route.
	 *
	 * @return void
	 */
	public function registerRoute(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handleRequest' ),
				'permission_callback' => array( $this, 'canAnalyze' ),
				'args'                => array(
					'post_id'       => array(
						'type'              => 'integer',
						'required'          => true,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
					'title'         => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'description'   => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'focus_keyword' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'content'       => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => array( self::class, 'sanitizeContent' ),
					),
				),
			)
		);
	}

	/**
	 * Whether the current user may analyse the post.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function canAnalyze( $request ): bool {
		return Permissions::canEditPost( Value::absint( $request->get_param( 'post_id' ) ) );
	}

	/**
	 * Handle the analysis request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function handleRequest( $request ): \WP_REST_Response {
		$overrides = array(
			'content'       => Value::string( $request->get_param( 'content' ) ),
			'title'         => Value::string( $request->get_param( 'title' ) ),
			'description'   => Value::string( $request->get_param( 'description' ) ),
			'focus_keyword' => Value::string( $request->get_param( 'focus_keyword' ) ),
		);

		return new \WP_REST_Response(
			self::analyzePost( Value::absint( $request->get_param( 'post_id' ) ), $overrides, Settings::all() ),
			200
		);
	}

	/**
	 * Cut an oversized editor payload.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitizeContent( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::MAX_CONTENT ) : substr( $value, 0, self::MAX_CONTENT );
	}

	/**
	 * Analyse a post, with optional editor overrides.
	 *
	 * @param int                  $post_id   Post ID.
	 * @param array<string, mixed> $overrides Editor values.
	 * @param array<string, mixed> $settings  Plugin settings.
	 * @return array<string, mixed>
	 */
	public static function analyzePost( int $post_id, array $overrides, array $settings ): array {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return array(
				'status'       => 'fail',
				'checks'       => array(),
				'summary'      => array(
					'passed'   => 0,
					'warnings' => 0,
					'failed'   => 1,
					'info'     => 0,
				),
				'summary_text' => __( 'The post could not be found.', 'seomila' ),
				'word_count'   => 0,
			);
		}

		$content = isset( $overrides['content'] ) && '' !== trim( Value::string( $overrides['content'] ) )
			? Value::string( $overrides['content'] )
			: (string) $post->post_content;

		$title = self::override( $overrides, 'title' );

		if ( '' === $title ) {
			$title = Title::resolve( $post, $settings );

			if ( '' === $title ) {
				$title = trim( get_the_title( $post ) );
			}
		}

		$description        = self::override( $overrides, 'description' );
		$description_source = 'custom';

		if ( '' === $description ) {
			$stored_description = trim( Value::string( Fields::value( $post_id, Fields::DESCRIPTION ) ) );

			if ( '' !== $stored_description ) {
				$description = $stored_description;
			} else {
				$description        = Description::resolve( $post, $settings );
				$description_source = '' !== $description ? 'generated' : 'empty';
			}
		}

		$keyword = self::override( $overrides, 'focus_keyword' );

		if ( '' === $keyword ) {
			$keyword = trim( Value::string( Fields::value( $post_id, Fields::FOCUS_KEYWORD ) ) );
		}

		return self::analyze( $content, $title, $description, $keyword, $description_source );
	}

	/**
	 * Run every check.
	 *
	 * @param string $content            Raw post content.
	 * @param string $title              Effective SEO title.
	 * @param string $description        Effective meta description.
	 * @param string $keyword            Focus keyword.
	 * @param string $description_source Description source: custom, generated or empty.
	 * @return array<string, mixed>
	 */
	public static function analyze( string $content, string $title, string $description, string $keyword, string $description_source = 'custom' ): array {
		$content     = self::sanitizeContent( $content );
		$title       = trim( $title );
		$description = trim( $description );
		$keyword     = trim( $keyword );

		$document = Engine::parse( $content );
		$text     = (string) $document['text'];
		$words    = (int) $document['words'];

		$has_keyword         = '' !== $keyword;
		$keyword_in_title    = $has_keyword && '' !== $title && self::containsPhrase( $title, $keyword );
		$keyword_in_desc     = $has_keyword && '' !== $description && self::containsPhrase( $description, $keyword );
		$keyword_in_content  = $has_keyword && '' !== $text && self::containsPhrase( $text, $keyword );
		$keyword_occurrences = $has_keyword && '' !== $text ? self::countPhrase( $text, $keyword ) : 0;
		$keyword_density     = $words > 0 ? round( ( $keyword_occurrences / $words ) * 100, 1 ) : 0.0;

		$image_count        = count( $document['images'] );
		$images_missing_alt = 0;
		$alt_texts          = array();

		foreach ( $document['images'] as $image ) {
			if ( empty( $image['has_alt'] ) ) {
				++$images_missing_alt;
				continue;
			}

			$alt_text = trim( (string) ( $image['alt_text'] ?? '' ) );

			if ( '' !== $alt_text ) {
				$alt_texts[] = $alt_text;
			}
		}

		$alt_non_descriptive = 0;
		$alt_bad_length      = 0;
		$alt_duplicates      = 0;
		$alt_keyword_hits    = 0;
		$alt_duplicate_map   = array();

		foreach ( $alt_texts as $alt_text ) {
			$normalized = function_exists( 'mb_strtolower' ) ? mb_strtolower( $alt_text ) : strtolower( $alt_text );
			$normalized = trim( (string) preg_replace( '/\s+/u', ' ', $normalized ) );
			$length     = Text::length( $alt_text );

			if ( $has_keyword ) {
				$alt_keyword_hits += self::countPhrase( $alt_text, $keyword );
			}

			if ( ! isset( $alt_duplicate_map[ $normalized ] ) ) {
				$alt_duplicate_map[ $normalized ] = 0;
			}

			++$alt_duplicate_map[ $normalized ];

			if ( $length < 4 || $length > 200 ) {
				++$alt_bad_length;
			}

			if ( self::isNonDescriptiveAlt( $normalized ) ) {
				++$alt_non_descriptive;
			}
		}

		foreach ( $alt_duplicate_map as $alt_count ) {
			if ( $alt_count > 1 ) {
				$alt_duplicates += $alt_count - 1;
			}
		}

		$internal_links = 0;
		$external_links = 0;
		$generic_links  = 0;

		foreach ( $document['links'] as $link ) {
			if ( ! empty( $link['internal'] ) ) {
				++$internal_links;
			} else {
				++$external_links;
			}

			$anchor_text = trim( (string) ( $link['text'] ?? '' ) );

			if ( ! empty( $link['generic'] ) || ( '' === $anchor_text && empty( $link['has_image'] ) ) ) {
				++$generic_links;
			}
		}

		$links  = array(
			'internal' => $internal_links,
			'external' => $external_links,
		);
		$levels = $document['levels'];
		$has_h1 = ! empty( $document['has_h1'] );

		$checks = array();

		if ( '' === $title ) {
			$title_check = self::check(
				'title',
				__( 'SEO title', 'seomila' ),
				'fail',
				__( 'No SEO title. The post title or the title template is used instead.', 'seomila' )
			);
		} elseif ( Text::length( $title ) > 60 ) {
			$title_check = self::check(
				'title',
				__( 'SEO title', 'seomila' ),
				'warn',
				sprintf(
					/* translators: %d: number of characters. */
					__( 'The SEO title has %d characters and may be truncated in search results. Keep the key message early; this is a display hint, not a ranking rule.', 'seomila' ),
					Text::length( $title )
				)
			);
		} else {
			$title_check = self::check(
				'title',
				__( 'SEO title', 'seomila' ),
				'pass',
				/* translators: %d: number of characters. */
				sprintf( __( 'An SEO title with %d characters is available.', 'seomila' ), Text::length( $title ) )
			);
		}

		$checks[] = $title_check;

		if ( '' === $description || 'empty' === $description_source ) {
			$description_check = self::check( 'description', __( 'Meta description', 'seomila' ), 'warn', __( 'No meta description or content summary is available. Add a meta description or content.', 'seomila' ) );
		} elseif ( Text::length( $description ) > 160 ) {
			if ( 'generated' === $description_source ) {
				$description_check = self::check(
					'description',
					__( 'Meta description', 'seomila' ),
					'warn',
					sprintf(
						/* translators: %d: number of characters. */
						__( 'The generated meta description has %d characters. Search engines may truncate it, especially on mobile; add a custom meta description with the key message first.', 'seomila' ),
						Text::length( $description )
					)
				);
			} else {
				$description_check = self::check(
					'description',
					__( 'Meta description', 'seomila' ),
					'warn',
					sprintf(
						/* translators: %d: number of characters. */
						__( 'The meta description has %d characters. Search engines may truncate it, especially on mobile; put the key message first.', 'seomila' ),
						Text::length( $description )
					)
				);
			}
		} elseif ( 'generated' === $description_source ) {
			$description_check = self::check(
				'description',
				__( 'Meta description', 'seomila' ),
				'pass',
				sprintf(
					/* translators: %d: number of characters. */
					__( 'The meta description is generated from the excerpt or content (%d characters). Add a custom meta description to control the wording.', 'seomila' ),
					Text::length( $description )
				)
			);
		} else {
			$description_check = self::check(
				'description',
				__( 'Meta description', 'seomila' ),
				'pass',
				/* translators: %d: number of characters. */
				sprintf( __( 'The meta description has %d characters.', 'seomila' ), Text::length( $description ) )
			);
		}

		$checks[] = $description_check;
		$checks[] = self::check(
			'focus_keyword',
			__( 'Focus keyword', 'seomila' ),
			$has_keyword ? 'pass' : 'info',
			$has_keyword
				/* translators: %s: focus keyword. */
				? sprintf( __( 'Focus keyword: %s', 'seomila' ), $keyword )
				: __( 'No focus keyword. The keyword checks stay inactive until one is set.', 'seomila' )
		);

		$checks[] = self::keywordCheck( 'keyword_title', __( 'Focus keyword in the SEO title', 'seomila' ), $has_keyword, $keyword_in_title );
		$checks[] = self::keywordCheck( 'keyword_description', __( 'Focus keyword in the meta description', 'seomila' ), $has_keyword, $keyword_in_desc );
		$checks[] = self::keywordCheck( 'keyword_content', __( 'Focus keyword in the content', 'seomila' ), $has_keyword, $keyword_in_content );

		if ( ! $has_keyword ) {
			$density_check = self::check( 'keyword_density', __( 'Focus keyword density', 'seomila' ), 'info', __( 'Set a focus keyword to check keyword usage.', 'seomila' ) );
		} elseif ( $words < 50 ) {
			$density_check = self::check( 'keyword_density', __( 'Focus keyword density', 'seomila' ), 'info', __( 'Add more content (at least 50 words) to measure focus keyword density.', 'seomila' ) );
		} elseif ( 0 === $keyword_occurrences ) {
			$density_check = self::check( 'keyword_density', __( 'Focus keyword density', 'seomila' ), 'info', __( 'The focus keyword does not appear in the content.', 'seomila' ) );
		} elseif ( $keyword_density > 3.0 ) {
			$density_check = self::check(
				'keyword_density',
				__( 'Focus keyword density', 'seomila' ),
				'warn',
				sprintf(
					/* translators: 1: number of keyword occurrences, 2: keyword density percentage. */
					__( 'The focus keyword appears %1$d times (%2$s%% of the content). Avoid repeating it unnaturally.', 'seomila' ),
					$keyword_occurrences,
					number_format_i18n( $keyword_density, 1 )
				)
			);
		} else {
			$density_check = self::check(
				'keyword_density',
				__( 'Focus keyword density', 'seomila' ),
				'pass',
				sprintf(
					/* translators: 1: number of keyword occurrences, 2: keyword density percentage. */
					__( 'The focus keyword appears %1$d times (%2$s%% of the content).', 'seomila' ),
					$keyword_occurrences,
					number_format_i18n( $keyword_density, 1 )
				)
			);
		}

		$checks[] = $density_check;

		if ( '' === $text ) {
			$checks[] = self::check( 'h1', __( 'H1 heading', 'seomila' ), 'warn', __( 'There is no content to analyse.', 'seomila' ) );
			$checks[] = self::check( 'headings', __( 'Heading hierarchy', 'seomila' ), 'warn', __( 'There is no content to analyse.', 'seomila' ) );
		} else {
			$checks[] = self::check(
				'h1',
				__( 'H1 heading', 'seomila' ),
				$has_h1 ? 'pass' : 'warn',
				$has_h1
					? __( 'The content contains an H1 heading.', 'seomila' )
					: __( 'The content has no H1 heading. The theme may render the post title as H1, so check the page.', 'seomila' )
			);

			$checks[] = self::hierarchyCheck( $levels );
		}

		if ( 0 === $image_count ) {
			$image_alt_check = self::check(
				'image_alt',
				__( 'Image ALT attributes', 'seomila' ),
				'info',
				__( 'The content has no images. Add relevant images when they help the reader.', 'seomila' )
			);
		} elseif ( $images_missing_alt > 0 ) {
			$image_alt_check = self::check(
				'image_alt',
				__( 'Image ALT attributes', 'seomila' ),
				'warn',
				sprintf(
					/* translators: 1: images without ALT attribute, 2: total images. */
					__( '%1$d of %2$d images have no ALT attribute. Use empty ALT text only for decorative images.', 'seomila' ),
					$images_missing_alt,
					$image_count
				)
			);
		} else {
			$image_alt_check = self::check(
				'image_alt',
				__( 'Image ALT attributes', 'seomila' ),
				'pass',
				/* translators: %d: number of images. */
				sprintf( __( 'All %d images have an ALT attribute.', 'seomila' ), $image_count )
			);
		}

		$checks[] = $image_alt_check;

		if ( array() === $alt_texts ) {
			$image_quality_check = self::check(
				'image_alt_quality',
				__( 'Image ALT quality', 'seomila' ),
				'info',
				__( 'No descriptive ALT text to review.', 'seomila' )
			);
		} elseif ( $alt_non_descriptive > 0 ) {
			$image_quality_check = self::check(
				'image_alt_quality',
				__( 'Image ALT quality', 'seomila' ),
				'warn',
				sprintf(
					/* translators: %d: number of images with non-descriptive ALT text. */
					__( 'Non-descriptive ALT text: %d. Describe what the image shows and avoid filenames or phrases like "image of".', 'seomila' ),
					$alt_non_descriptive
				)
			);
		} elseif ( $alt_bad_length > 0 ) {
			$image_quality_check = self::check(
				'image_alt_quality',
				__( 'Image ALT quality', 'seomila' ),
				'warn',
				sprintf(
					/* translators: %d: number of images with very short or very long ALT text. */
					__( 'Too short or too long ALT text: %d. Use a brief description under 200 characters.', 'seomila' ),
					$alt_bad_length
				)
			);
		} elseif ( $alt_duplicates > 0 ) {
			$image_quality_check = self::check(
				'image_alt_quality',
				__( 'Image ALT quality', 'seomila' ),
				'warn',
				sprintf(
					/* translators: %d: number of duplicate ALT texts. */
					__( 'Duplicate ALT text: %d. Use unique descriptions for different images.', 'seomila' ),
					$alt_duplicates
				)
			);
		} elseif ( $alt_keyword_hits > 2 ) {
			$image_quality_check = self::check(
				'image_alt_quality',
				__( 'Image ALT quality', 'seomila' ),
				'warn',
				sprintf(
					/* translators: %d: number of focus keyword occurrences in image ALT text. */
					__( 'The focus keyword appears in image ALT text %d times. Use natural descriptions instead of repeating it.', 'seomila' ),
					$alt_keyword_hits
				)
			);
		} else {
			$image_quality_check = self::check(
				'image_alt_quality',
				__( 'Image ALT quality', 'seomila' ),
				'pass',
				__( 'Image ALT text looks descriptive.', 'seomila' )
			);
		}

		$checks[] = $image_quality_check;

		$checks[] = self::check(
			'internal_links',
			__( 'Internal links', 'seomila' ),
			$links['internal'] > 0 ? 'pass' : 'warn',
			/* translators: %d: number of links. */
			sprintf( __( 'Internal links in the content: %d.', 'seomila' ), $links['internal'] )
		);

		if ( $links['external'] > 0 ) {
			$external_check = self::check(
				'external_links',
				__( 'External links', 'seomila' ),
				'pass',
				/* translators: %d: number of links. */
				sprintf( __( 'External links in the content: %d.', 'seomila' ), $links['external'] )
			);
		} else {
			$external_check = self::check(
				'external_links',
				__( 'External links', 'seomila' ),
				'info',
				__( 'No external links. Linking to sources is optional but can help trust when relevant.', 'seomila' )
			);
		}

		$checks[] = $external_check;

		if ( array() === $document['links'] ) {
			$anchor_check = self::check(
				'link_anchors',
				__( 'Link text', 'seomila' ),
				'info',
				__( 'No links to review.', 'seomila' )
			);
		} elseif ( $generic_links > 0 ) {
			$anchor_check = self::check(
				'link_anchors',
				__( 'Link text', 'seomila' ),
				'warn',
				sprintf(
					/* translators: %d: number of links with generic or empty text. */
					__( 'Generic or empty link text: %d. Use descriptive link text instead of phrases like "click here" or "read more".', 'seomila' ),
					$generic_links
				)
			);
		} else {
			$anchor_check = self::check(
				'link_anchors',
				__( 'Link text', 'seomila' ),
				'pass',
				__( 'Link text is descriptive.', 'seomila' )
			);
		}

		$checks[] = $anchor_check;

		$checks[] = self::check(
			'content_length',
			__( 'Content length', 'seomila' ),
			'info',
			/* translators: %d: number of words. */
			sprintf( __( 'The content has %d words. This is informational, not a ranking factor.', 'seomila' ), $words )
		);

		return self::result( $checks, $words );
	}

	/**
	 * Build a keyword-dependent check.
	 *
	 * @param string $id      Check id.
	 * @param string $label   Check label.
	 * @param bool   $enabled Whether a keyword is set.
	 * @param bool   $found   Whether the keyword was found.
	 * @return array<string, string>
	 */
	private static function keywordCheck( string $id, string $label, bool $enabled, bool $found ): array {
		if ( ! $enabled ) {
			return self::check( $id, $label, 'info', __( 'Set a focus keyword to enable this check.', 'seomila' ) );
		}

		return self::check(
			$id,
			$label,
			$found ? 'pass' : 'warn',
			$found
				? __( 'The focus keyword was found.', 'seomila' )
				: __( 'The focus keyword was not found here. Google understands synonyms and variations, so treat this as a suggestion rather than a strict rule.', 'seomila' )
		);
	}

	/**
	 * Whether a phrase appears in text as a whole word or phrase.
	 *
	 * @param string $haystack Text to search.
	 * @param string $phrase   Phrase to find.
	 * @return bool
	 */
	private static function containsPhrase( string $haystack, string $phrase ): bool {
		return self::countPhrase( $haystack, $phrase ) > 0;
	}

	/**
	 * Count phrase occurrences in text using word boundaries.
	 *
	 * @param string $haystack Text to search.
	 * @param string $phrase   Phrase to count.
	 * @return int
	 */
	private static function countPhrase( string $haystack, string $phrase ): int {
		$phrase = trim( (string) preg_replace( '/\s+/u', ' ', $phrase ) );

		if ( '' === $phrase || '' === $haystack ) {
			return 0;
		}

		$parts = preg_split( '/\s+/u', $phrase, -1, PREG_SPLIT_NO_EMPTY );
		$parts = is_array( $parts ) ? $parts : array();

		if ( array() === $parts ) {
			return 0;
		}

		$quoted  = array_map(
			static function ( $part ) {
				return preg_quote( (string) $part, '/' );
			},
			$parts
		);
		$pattern = '/(?<![\p{L}\p{N}])' . implode( '\s+', $quoted ) . '(?![\p{L}\p{N}])/iu';
		$count   = preg_match_all( $pattern, $haystack );

		return is_int( $count ) ? $count : 0;
	}

	/**
	 * Whether an ALT text is a generic label, filename or redundant phrase.
	 *
	 * @param string $normalized_alt Lowercased, whitespace-normalized ALT text.
	 * @return bool
	 */
	private static function isNonDescriptiveAlt( string $normalized_alt ): bool {
		if ( preg_match( '/^(?:image|img|photo|picture|pic|screenshot|screen shot|graphic|logo|icon|banner|thumbnail|slika|fotografija|fotka|слика|фотографија|икона|лого|банер)$/iu', $normalized_alt ) ) {
			return true;
		}

		if ( preg_match( '/^[^\s]+\.(?:jpe?g|png|gif|webp|bmp|svg|avif)$/i', $normalized_alt ) ) {
			return true;
		}

		if ( preg_match( '/^(?:dsc|img|image|photo|pxl|screenshot)[-_ ]?\d+$/i', $normalized_alt ) ) {
			return true;
		}

		if ( preg_match( '/^(?:image|photo|picture|pic|graphic|slika|fotografija)\s+(?:of|od|prikazuje)\b/iu', $normalized_alt ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Heading order check.
	 *
	 * @param int[] $levels Heading levels in document order.
	 * @return array<string, string>
	 */
	private static function hierarchyCheck( array $levels ): array {
		if ( array() === $levels ) {
			return self::check( 'headings', __( 'Heading hierarchy', 'seomila' ), 'warn', __( 'No headings found. Use H2 and H3 to structure the content.', 'seomila' ) );
		}

		$previous = 0;

		foreach ( $levels as $level ) {
			if ( $previous > 0 && $level > $previous + 1 ) {
				return self::check( 'headings', __( 'Heading hierarchy', 'seomila' ), 'warn', __( 'Heading levels skip a step, for example H2 followed by H4.', 'seomila' ) );
			}

			if ( 0 === $previous && $level > 2 ) {
				return self::check( 'headings', __( 'Heading hierarchy', 'seomila' ), 'warn', __( 'The first heading is deeper than H2, so the outline starts below the top level.', 'seomila' ) );
			}

			$previous = $level;
		}

		return self::check( 'headings', __( 'Heading hierarchy', 'seomila' ), 'pass', __( 'Heading levels follow a logical order.', 'seomila' ) );
	}

	/**
	 * Assemble the result with counts and an overall status.
	 *
	 * @param array<int, array<string, string>> $checks Checks.
	 * @param int                               $words  Word count.
	 * @return array<string, mixed>
	 */
	private static function result( array $checks, int $words ): array {
		$summary = array(
			'passed'   => 0,
			'warnings' => 0,
			'failed'   => 0,
			'info'     => 0,
		);

		foreach ( $checks as $check ) {
			if ( 'pass' === $check['status'] ) {
				++$summary['passed'];
			} elseif ( 'warn' === $check['status'] ) {
				++$summary['warnings'];
			} elseif ( 'fail' === $check['status'] ) {
				++$summary['failed'];
			} else {
				++$summary['info'];
			}
		}

		if ( $summary['failed'] > 0 ) {
			$status = 'fail';
		} elseif ( $summary['warnings'] > 0 ) {
			$status = 'warn';
		} else {
			$status = 'pass';
		}

		return array(
			'status'       => $status,
			'checks'       => $checks,
			'summary'      => $summary,
			/* translators: 1: passed checks, 2: warnings, 3: issues, 4: notes. */
			'summary_text' => sprintf( __( '%1$d passed, %2$d warnings, %3$d issues, %4$d notes', 'seomila' ), $summary['passed'], $summary['warnings'], $summary['failed'], $summary['info'] ),
			'word_count'   => $words,
		);
	}

	/**
	 * One check.
	 *
	 * @param string $id      Check id.
	 * @param string $label   Label.
	 * @param string $status  pass, warn, fail or info.
	 * @param string $message Explanation.
	 * @return array<string, string>
	 */
	private static function check( string $id, string $label, string $status, string $message ): array {
		return array(
			'id'      => $id,
			'label'   => $label,
			'status'  => $status,
			'message' => $message,
		);
	}

	/**
	 * One editor override.
	 *
	 * @param array<string, mixed> $overrides Overrides.
	 * @param string               $key       Key.
	 * @return string
	 */
	private static function override( array $overrides, string $key ): string {
		return isset( $overrides[ $key ] ) ? trim( Value::string( $overrides[ $key ] ) ) : '';
	}
}
