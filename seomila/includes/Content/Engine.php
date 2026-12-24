<?php
/**
 * Shared content parsing engine.
 *
 * @package SeoMila
 */

namespace SeoMila\Content;

use SeoMila\Metadata\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic parsing of post content shared by editor and AI analyses.
 *
 * Regex-based on purpose: no DOM extension requirement, no shortcode execution,
 * constant behaviour across PHP versions.
 *
 * @phpstan-type ParsedContent array{
 *     text: string,
 *     words: int,
 *     headings: array<int, array{level: int, text: string}>,
 *     levels: array<int, int>,
 *     sections: array<int, array{level: int, heading: string, body: string, body_words: int}>,
 *     intro: string,
 *     intro_words: int,
 *     first_paragraph: string,
 *     paragraphs: array<int, string>,
 *     questions: array<int, array{heading: string, answer: string, answer_words: int}>,
 *     lists: int,
 *     ordered_lists: int,
 *     tables: int,
 *     ordered_items: int,
 *     images: array<int, array{alt: bool, alt_text: string, has_alt: bool}>,
 *     links: array<int, array{url: string, text: string, internal: bool, domain: string, generic: bool, has_image: bool}>,
 *     sentence_count: int,
 *     sentence_words: int,
 *     has_h1: bool
 * }
 */
final class Engine {

	/**
	 * Parse content into reusable signals used by the analyzers.
	 *
	 * @param string $content Raw post content.
	 * @return ParsedContent
	 */
	public static function parse( string $content ): array {
		// Keep block boundaries as whitespace so stripped tags do not join words.
		$text_content = (string) preg_replace( '/<\/(?:p|div|section|article|aside|header|footer|main|nav|h[1-6]|li|ul|ol|blockquote|table|thead|tbody|tr|td|th|figure|figcaption)\s*>/i', '$0 ', $content );
		$text_content = (string) preg_replace( '/<(?:br|hr)\b[^>]*>/i', ' ', $text_content );
		$text         = Text::plain( $text_content );
		$words        = Text::words( $text );
		$headings     = array();
		$sections     = array();
		$paragraphs   = array();

		$parts = preg_split( '/(?=<h[1-6]\b)/i', $content );
		$parts = is_array( $parts ) ? $parts : array( $content );
		$intro = '';

		foreach ( $parts as $index => $part ) {
			if ( 0 === $index && ! preg_match( '/^<h[1-6]\b/i', $part ) ) {
				$intro = trim( Text::plain( $part ) );

				continue;
			}

			if ( preg_match( '/^<h([1-6])\b[^>]*>(.*?)<\/h\1>(.*)$/is', $part, $match ) ) {
				$heading_text = trim( Text::plain( $match[2] ) );
				$body_text    = trim( Text::plain( $match[3] ) );

				if ( '' === $intro && '' !== $body_text ) {
					$intro = $body_text;
				}

				$headings[] = array(
					'level' => (int) $match[1],
					'text'  => $heading_text,
				);

				$sections[] = array(
					'level'      => (int) $match[1],
					'heading'    => $heading_text,
					'body'       => $body_text,
					'body_words' => Text::words( $body_text ),
				);

				if ( '' !== $body_text ) {
					$paragraphs[] = $body_text;
				}
			}
		}

		if ( preg_match_all( '/<p\b[^>]*>(.*?)<\/p>/is', $content, $matches ) ) {
			$paragraphs = array();

			foreach ( $matches[1] as $paragraph ) {
				$plain = trim( Text::plain( $paragraph ) );

				if ( '' !== $plain ) {
					$paragraphs[] = $plain;
				}
			}
		}

		if ( array() === $paragraphs && '' !== $intro ) {
			$paragraphs = array( $intro );
		}

		$levels = array();

		foreach ( $headings as $heading ) {
			$levels[] = $heading['level'];
		}

		$question_markers = array( '?', 'who', 'what', 'when', 'where', 'why', 'how', 'which', 'is ', 'are ', 'can ', 'do ', 'does ' );
		$questions        = array();

		foreach ( $sections as $section ) {
			$text_lower  = strtolower( $section['heading'] );
			$is_question = false;

			if ( '' !== $section['heading'] && '?' === substr( $section['heading'], -1 ) ) {
				$is_question = true;
			} else {
				foreach ( $question_markers as $marker ) {
					if ( '?' !== $marker && 0 === strpos( $text_lower, $marker ) ) {
						$is_question = true;
						break;
					}
				}
			}

			if ( $is_question ) {
				$questions[] = array(
					'heading'      => $section['heading'],
					'answer'       => $section['body'],
					'answer_words' => $section['body_words'],
				);
			}
		}

		$images = array();

		if ( preg_match_all( '/<img\b[^>]*>/i', $content, $image_tags ) ) {
			foreach ( $image_tags[0] as $tag ) {
				$alt_text = '';
				$has_alt  = false;

				if ( preg_match( '/\balt\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', $tag, $alt_match, PREG_UNMATCHED_AS_NULL ) ) {
					$has_alt = true;

					if ( is_string( $alt_match[1] ) && '' !== $alt_match[1] ) {
						$alt_text = $alt_match[1];
					} elseif ( is_string( $alt_match[2] ) && '' !== $alt_match[2] ) {
						$alt_text = $alt_match[2];
					} elseif ( is_string( $alt_match[3] ) ) {
						$alt_text = $alt_match[3];
					}

					$alt_text = trim( (string) html_entity_decode( $alt_text, ENT_QUOTES, 'UTF-8' ) );
				}

				$images[] = array(
					'alt'      => '' !== $alt_text,
					'alt_text' => $alt_text,
					'has_alt'  => $has_alt,
				);
			}
		}

		$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$links     = array();

		if ( preg_match_all( '/<a\b[^>]*href\s*=\s*("([^"]*)"|\'([^\']*)\')[^>]*>(.*?)<\/a>/is', $content, $link_matches, PREG_SET_ORDER ) ) {
			foreach ( $link_matches as $match ) {
				$url = html_entity_decode( trim( '' !== $match[2] ? $match[2] : $match[3] ) );

				if ( '' === $url || 0 === strpos( $url, '#' ) || 0 === strpos( $url, 'mailto:' ) || 0 === strpos( $url, 'tel:' ) ) {
					continue;
				}

				$host     = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				$internal = ( '' === $host || $host === $home_host );
				$anchor   = trim( Text::plain( $match[4] ) );

				$links[] = array(
					'url'       => $url,
					'text'      => $anchor,
					'internal'  => $internal,
					'domain'    => $host,
					'generic'   => (bool) preg_match( '/^(?:click here|here|read more|more|link|ovde|ovdje|više|vise|pročitaj više|procitaj vise|овде|овдје|више|прочитај више|линк)$/iu', $anchor ),
					'has_image' => (bool) preg_match( '/<img\b/i', $match[4] ),
				);
			}
		}

		$intro_words    = Text::words( $intro );
		$sentences      = preg_split( '/(?<=[.!?…])\s+/u', $text );
		$sentences      = is_array( $sentences )
			? array_values(
				array_filter(
					$sentences,
					static function ( $sentence ) {
						return '' !== $sentence;
					}
				)
			)
			: array();
		$sentence_words = 0;

		foreach ( $sentences as $sentence ) {
			$sentence_words += Text::words( $sentence );
		}

		$first_paragraph = $paragraphs[0] ?? $intro;

		return array(
			'text'            => $text,
			'words'           => $words,
			'headings'        => $headings,
			'levels'          => $levels,
			'sections'        => $sections,
			'intro'           => $intro,
			'intro_words'     => $intro_words,
			'first_paragraph' => $first_paragraph,
			'paragraphs'      => $paragraphs,
			'questions'       => $questions,
			'lists'           => (int) preg_match_all( '/<ul\b/i', $content ),
			'ordered_lists'   => (int) preg_match_all( '/<ol\b/i', $content ),
			'tables'          => (int) preg_match_all( '/<table\b/i', $content ),
			'ordered_items'   => (int) preg_match_all( '/<li\b/i', $content ),
			'images'          => $images,
			'links'           => $links,
			'sentence_count'  => count( $sentences ),
			'sentence_words'  => $sentence_words,
			'has_h1'          => in_array( 1, $levels, true ),
		);
	}
}
