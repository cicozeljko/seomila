<?php
/**
 * Content structure and quality checks.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Content;

use SeoMila\Metadata\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic content checks. Every rule is labelled as a heuristic in the
 * interface.
 *
 * @phpstan-import-type ParsedContent from \SeoMila\Content\Engine
 */
final class ContentAnalyzer {

	/**
	 * Analyze one document.
	 *
	 * @param \WP_Post             $post     Post.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param array<string, mixed> $doc      Parsed document.
	 * @phpstan-param ParsedContent $doc
	 * @param string               $keyword  Focus keyword, may be empty.
	 * @param string               $topic    Main topic for clarity checks.
	 * @return array{results: array<string, string>, details: array<string, string>}
	 */
	public static function analyze( \WP_Post $post, array $settings, array $doc, string $keyword, string $topic ): array {
		unset( $settings );

		$results = array();
		$details = array();

		$h1 = 0;

		foreach ( $doc['headings'] as $heading ) {
			if ( 1 === $heading['level'] ) {
				++$h1;
			}
		}

		$results['structure_h1'] = 1 === $h1 ? 'pass' : ( 0 === $h1 ? 'warn' : 'fail' );
		/* translators: %d: number of H1 headings. */
		$details['structure_h1'] = sprintf( __( 'H1 headings found: %d.', 'seomila' ), $h1 );

		$order_problem = false;
		$previous      = 0;

		foreach ( $doc['levels'] as $level ) {
			if ( 0 === $previous && $level > 2 ) {
				$order_problem = true;
			}

			if ( $previous > 0 && $level > $previous + 1 ) {
				$order_problem = true;
			}

			$previous = $level;
		}

		if ( array() === $doc['levels'] ) {
			$results['structure_heading_order'] = 'warn';
			$details['structure_heading_order'] = __( 'No headings found.', 'seomila' );
		} else {
			$results['structure_heading_order'] = $order_problem ? 'warn' : 'pass';
			$details['structure_heading_order'] = $order_problem
				? __( 'Heading levels skip a step or start deeper than H2.', 'seomila' )
				/* translators: %d: number of headings. */
				: sprintf( __( 'Heading levels are consistent across %d headings.', 'seomila' ), count( $doc['levels'] ) );
		}

		if ( 0 === (int) $doc['words'] ) {
			$results['structure_intro'] = 'fail';
			$details['structure_intro'] = __( 'There is no content to analyse.', 'seomila' );
		} elseif ( $doc['intro_words'] >= 25 ) {
			$results['structure_intro'] = 'pass';
			/* translators: %d: words in the introduction. */
			$details['structure_intro'] = sprintf( __( 'Introduction: %d words before the first subheading.', 'seomila' ), $doc['intro_words'] );
		} else {
			$results['structure_intro'] = 'warn';
			/* translators: %d: words in the introduction. */
			$details['structure_intro'] = sprintf( __( 'Introduction: %d words; aim for at least 25.', 'seomila' ), $doc['intro_words'] );
		}

		$paragraph_words = array();

		foreach ( $doc['paragraphs'] as $paragraph ) {
			$paragraph_words[] = Text::words( $paragraph );
		}

		if ( array() === $paragraph_words ) {
			$results['structure_paragraphs'] = 'unavailable';
			$details['structure_paragraphs'] = __( 'No paragraphs found.', 'seomila' );
		} else {
			$average = (int) round( array_sum( $paragraph_words ) / count( $paragraph_words ) );
			$longest = max( $paragraph_words );

			if ( $average <= 120 && $longest <= 200 ) {
				$results['structure_paragraphs'] = 'pass';
			} elseif ( $average <= 160 ) {
				$results['structure_paragraphs'] = 'warn';
			} else {
				$results['structure_paragraphs'] = 'fail';
			}

			/* translators: 1: average words, 2: longest paragraph in words. */
			$details['structure_paragraphs'] = sprintf( __( 'Average paragraph: %1$d words, longest: %2$d.', 'seomila' ), $average, $longest );
		}

		$structure_count = (int) $doc['lists'] + (int) $doc['tables'];

		if ( 0 === (int) $doc['words'] ) {
			$results['structure_lists_tables'] = 'unavailable';
			$details['structure_lists_tables'] = __( 'There is no content to analyse.', 'seomila' );
		} elseif ( $doc['words'] > 600 && 0 === $structure_count ) {
			$results['structure_lists_tables'] = 'warn';
			$details['structure_lists_tables'] = __( 'Long content without lists or tables.', 'seomila' );
		} else {
			$results['structure_lists_tables'] = 'pass';
			/* translators: 1: lists, 2: tables. */
			$details['structure_lists_tables'] = sprintf( __( 'Lists: %1$d, tables: %2$d.', 'seomila' ), (int) $doc['lists'], (int) $doc['tables'] );
		}

		$question_count = count( $doc['questions'] );

		if ( $doc['words'] < 300 ) {
			$results['structure_questions'] = 'unavailable';
			$details['structure_questions'] = __( 'Content is short, question headings are optional.', 'seomila' );
		} elseif ( 0 === $question_count ) {
			$results['structure_questions'] = 'warn';
			$details['structure_questions'] = __( 'No question-shaped headings found.', 'seomila' );
		} else {
			$results['structure_questions'] = 'pass';
			/* translators: %d: number of question headings. */
			$details['structure_questions'] = sprintf( __( 'Question headings: %d.', 'seomila' ), $question_count );
		}

		if ( 0 === $question_count ) {
			$results['structure_direct_answers'] = 'unavailable';
			$details['structure_direct_answers'] = __( 'No question headings, so there is nothing to answer directly.', 'seomila' );
		} else {
			$direct = 0;

			foreach ( $doc['questions'] as $question ) {
				if ( $question['answer_words'] >= 1 && $question['answer_words'] <= 80 ) {
					++$direct;
				}
			}

			$results['structure_direct_answers'] = $direct > 0 ? 'pass' : 'warn';
			/* translators: 1: direct answers, 2: question headings. */
			$details['structure_direct_answers'] = sprintf( __( 'Question headings with a short answer: %1$d of %2$d.', 'seomila' ), $direct, $question_count );
		}

		$first_300_words = preg_split( '/\s+/u', (string) $doc['text'] );
		$first_300_words = is_array( $first_300_words ) ? $first_300_words : array();
		$first_300       = implode( ' ', array_slice( $first_300_words, 0, 300 ) );
		$definitions     = preg_match( '/\b[\p{L}\p{N}-]+\s+(is|are|means|refers to|stands for)\b/iu', $first_300 );

		if ( $doc['words'] < 150 ) {
			$results['structure_definitions'] = 'unavailable';
			$details['structure_definitions'] = __( 'Content is too short for a definition check.', 'seomila' );
		} else {
			$results['structure_definitions'] = $definitions ? 'pass' : 'warn';
			$details['structure_definitions'] = $definitions
				? __( 'A definition pattern was found.', 'seomila' )
				: __( 'No definition pattern such as "X is ..." was found.', 'seomila' );
		}

		$first_heading = (string) ( $doc['headings'][0]['text'] ?? '' );
		$title_text    = strtolower( $first_heading );
		$title_text   .= ' ' . strtolower( trim( get_the_title( $post ) ) );
		$how_to        = (bool) preg_match( '/(how to|guide|tutorial|kako|vodič|uputstvo)/iu', $title_text );

		if ( ! $how_to ) {
			$results['structure_steps'] = 'unavailable';
			$details['structure_steps'] = __( 'Not a how-to page, steps are optional.', 'seomila' );
		} elseif ( (int) $doc['ordered_lists'] > 0 && (int) $doc['ordered_items'] >= 3 ) {
			$results['structure_steps'] = 'pass';
			$details['structure_steps'] = __( 'An ordered step list is present.', 'seomila' );
		} else {
			$results['structure_steps'] = 'warn';
			$details['structure_steps'] = __( 'A how-to page without an ordered step list.', 'seomila' );
		}

		// Quality.
		if ( $doc['words'] >= 300 ) {
			$results['quality_words'] = 'pass';
		} elseif ( $doc['words'] >= 100 ) {
			$results['quality_words'] = 'warn';
		} else {
			$results['quality_words'] = 'fail';
		}

		/* translators: %d: word count. */
		$details['quality_words'] = sprintf( __( 'Words: %d.', 'seomila' ), $doc['words'] );

		if ( '' === trim( $topic ) ) {
			$results['quality_intro_clarity'] = 'unavailable';
			$details['quality_intro_clarity'] = __( 'No topic to compare against.', 'seomila' );
		} else {
			$intro_text = $doc['intro'] . ' ' . $doc['first_paragraph'];
			$found      = false !== Text::find( $intro_text, $topic );

			$results['quality_intro_clarity'] = $found ? 'pass' : 'warn';

			if ( $found ) {
				/* translators: %s: topic. */
				$details['quality_intro_clarity'] = sprintf( __( 'The topic "%s" appears early.', 'seomila' ), $topic );
			} else {
				/* translators: %s: topic. */
				$details['quality_intro_clarity'] = sprintf( __( 'The topic "%s" does not appear in the opening.', 'seomila' ), $topic );
			}
		}

		if ( $doc['sentence_count'] < 1 ) {
			$results['quality_sentence_length'] = 'unavailable';
			$details['quality_sentence_length'] = __( 'No sentences found.', 'seomila' );
		} else {
			$average_sentence = (int) round( $doc['sentence_words'] / $doc['sentence_count'] );

			if ( $average_sentence <= 25 ) {
				$results['quality_sentence_length'] = 'pass';
			} elseif ( $average_sentence <= 32 ) {
				$results['quality_sentence_length'] = 'warn';
			} else {
				$results['quality_sentence_length'] = 'fail';
			}

			/* translators: %d: average words per sentence. */
			$details['quality_sentence_length'] = sprintf( __( 'Average sentence: %d words.', 'seomila' ), $average_sentence );
		}

		$factual = (int) preg_match_all( '/\b\d{4}\b|(?<![\p{L}\p{N}])\d+(?:[.,]\d+)?\s?(?:%|kg|g|km|mm|cm|m|gb|mb|ms|h|min)\b/iu', (string) $doc['text'] );

		$results['quality_factual'] = $factual >= 3 ? 'pass' : 'warn';
		/* translators: %d: number of concrete data points. */
		$details['quality_factual'] = sprintf( __( 'Concrete data points such as years, numbers or units: %d.', 'seomila' ), $factual );

		$author_name = get_the_author_meta( 'display_name', (int) $post->post_author );

		if ( is_string( $author_name ) && '' !== trim( $author_name ) ) {
			$results['quality_author'] = 'pass';
			/* translators: %s: author name. */
			$details['quality_author'] = sprintf( __( 'Author: %s.', 'seomila' ), trim( $author_name ) );
		} else {
			$results['quality_author'] = 'fail';
			$details['quality_author'] = __( 'No author information.', 'seomila' );
		}

		$published = get_the_date( 'c', $post );
		$modified  = get_the_modified_date( 'c', $post );

		if ( '' !== (string) $published && '' !== (string) $modified ) {
			$results['quality_dates'] = 'pass';
			$details['quality_dates'] = __( 'Published and modified dates are present.', 'seomila' );
		} elseif ( '' !== (string) $published ) {
			$results['quality_dates'] = 'warn';
			$details['quality_dates'] = __( 'The modified date is missing.', 'seomila' );
		} else {
			$results['quality_dates'] = 'fail';
			$details['quality_dates'] = __( 'No publication date.', 'seomila' );
		}

		$image_count = count( $doc['images'] );

		if ( 0 === $image_count ) {
			$results['quality_images_alt'] = 'unavailable';
			$details['quality_images_alt'] = __( 'No images in the content.', 'seomila' );
		} else {
			$missing = 0;

			foreach ( $doc['images'] as $image ) {
				if ( empty( $image['alt'] ) ) {
					++$missing;
				}
			}

			$results['quality_images_alt'] = 0 === $missing ? 'pass' : 'fail';
			/* translators: 1: images without ALT, 2: images. */
			$details['quality_images_alt'] = sprintf( __( 'Images without ALT text: %1$d of %2$d.', 'seomila' ), $missing, $image_count );
		}

		if ( '' === trim( $topic ) ) {
			$results['quality_topic_title'] = 'unavailable';
			$details['quality_topic_title'] = __( 'No topic to compare against.', 'seomila' );
		} else {
			$in_title = false !== Text::find( (string) get_the_title( $post ), $topic );

			$results['quality_topic_title'] = $in_title ? 'pass' : 'warn';

			if ( $in_title ) {
				/* translators: %s: topic. */
				$details['quality_topic_title'] = sprintf( __( 'The topic "%s" appears in the title.', 'seomila' ), $topic );
			} else {
				/* translators: %s: topic. */
				$details['quality_topic_title'] = sprintf( __( 'The topic "%s" is missing from the title.', 'seomila' ), $topic );
			}
		}

		return array(
			'results' => $results,
			'details' => $details,
		);
	}
}
