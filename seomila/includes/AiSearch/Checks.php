<?php
/**
 * AI Search checks registry.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for every AI Search check: category, type, importance,
 * label and recommendation text.
 */
final class Checks {

	/**
	 * Supported crawlers. The three OpenAI agents are deliberately separate.
	 *
	 * @return array<string, array{label: string, ua: string, note: string}>
	 */
	public static function crawlers(): array {
		return array(
			'oai_searchbot'    => array(
				'label' => 'OAI-SearchBot',
				'ua'    => 'OAI-SearchBot',
				'note'  => __( 'OpenAI search discovery crawler. Separate from model training.', 'seomila' ),
			),
			'gptbot'           => array(
				'label' => 'GPTBot',
				'ua'    => 'GPTBot',
				'note'  => __( 'OpenAI model-training crawler control; not a search visibility signal by itself.', 'seomila' ),
			),
			'chatgpt_user'     => array(
				'label' => 'ChatGPT-User',
				'ua'    => 'ChatGPT-User',
				'note'  => __( 'User-initiated OpenAI fetch, not an automated crawler.', 'seomila' ),
			),
			'googlebot'        => array(
				'label' => 'Googlebot',
				'ua'    => 'Googlebot',
				'note'  => __( 'Google search crawler.', 'seomila' ),
			),
			'bingbot'          => array(
				'label' => 'Bingbot',
				'ua'    => 'Bingbot',
				'note'  => __( 'Bing search crawler.', 'seomila' ),
			),
			'perplexitybot'    => array(
				'label' => 'PerplexityBot',
				'ua'    => 'PerplexityBot',
				'note'  => __( 'Perplexity crawler.', 'seomila' ),
			),
			'claudebot'        => array(
				'label' => 'ClaudeBot',
				'ua'    => 'ClaudeBot',
				'note'  => __( 'Anthropic crawler.', 'seomila' ),
			),
			'claude_searchbot' => array(
				'label' => 'Claude-SearchBot',
				'ua'    => 'Claude-SearchBot',
				'note'  => __( 'Anthropic search crawler.', 'seomila' ),
			),
		);
	}

	/**
	 * Categories in display order with weight in percent.
	 *
	 * @return array<string, array{label: string, weight: int}>
	 */
	public static function categories(): array {
		return array(
			'crawler'           => array(
				'label'  => __( 'AI crawler accessibility', 'seomila' ),
				'weight' => 20,
			),
			'content_structure' => array(
				'label'  => __( 'Content structure', 'seomila' ),
				'weight' => 20,
			),
			'structured_data'   => array(
				'label'  => __( 'Structured data', 'seomila' ),
				'weight' => 15,
			),
			'content_quality'   => array(
				'label'  => __( 'Content quality', 'seomila' ),
				'weight' => 15,
			),
			'entity'            => array(
				'label'  => __( 'Entity clarity', 'seomila' ),
				'weight' => 10,
			),
			'sources'           => array(
				'label'  => __( 'Sources and citations', 'seomila' ),
				'weight' => 10,
			),
			'freshness'         => array(
				'label'  => __( 'Content freshness', 'seomila' ),
				'weight' => 10,
			),
		);
	}

	/**
	 * Every check.
	 *
	 * @return array<string, array{category: string, label: string, kind: string, importance: string, issue: string, solution: string}>
	 */
	public static function all(): array {
		$checks = array();

		$checks['crawler_robots'] = self::check(
			'crawler',
			__( 'robots.txt reachable', 'seomila' ),
			'technical',
			'high',
			__( 'The robots.txt file could not be read, so access rules could not be evaluated.', 'seomila' ),
			__( 'Make sure /robots.txt returns 200 with plain text. SeoMila never modifies the file.', 'seomila' )
		);

		foreach ( self::crawlers() as $id => $crawler ) {
			$checks[ 'crawler_agent_' . $id ] = self::check(
				'crawler',
				/* translators: %s: crawler name. */
				sprintf( __( '%s access', 'seomila' ), $crawler['label'] ),
				'technical',
				'high',
				/* translators: %s: crawler name. */
				sprintf( __( 'The robots.txt rules block %s from the site.', 'seomila' ), $crawler['label'] ),
				__( 'Review the robots.txt rules for this agent and decide whether the block is intended. SeoMila never changes robots.txt automatically.', 'seomila' )
			);
		}

		$checks['crawler_sitemap']     = self::check(
			'crawler',
			__( 'Sitemap reachable', 'seomila' ),
			'technical',
			'medium',
			__( 'The XML sitemap could not be fetched.', 'seomila' ),
			__( 'Make sure the WordPress sitemap is enabled and reachable, and that robots.txt points to it.', 'seomila' )
		);
		$checks['crawler_http']        = self::check(
			'crawler',
			__( 'Homepage response', 'seomila' ),
			'technical',
			'high',
			__( 'The homepage did not return a successful HTTP status.', 'seomila' ),
			__( 'Fix the server or redirect issue so crawlers receive a 2xx response.', 'seomila' )
		);
		$checks['crawler_meta_robots'] = self::check(
			'crawler',
			__( 'Meta robots directives', 'seomila' ),
			'technical',
			'high',
			__( 'The homepage meta robots tag contains noindex.', 'seomila' ),
			__( 'Remove noindex from the meta robots output if the page should be discoverable, and check the WordPress visibility setting.', 'seomila' )
		);
		$checks['crawler_canonical']   = self::check(
			'crawler',
			__( 'Canonical URL', 'seomila' ),
			'technical',
			'medium',
			__( 'The homepage has no self-referencing canonical URL.', 'seomila' ),
			__( 'Ensure the canonical link points to the page itself and uses the same scheme and host.', 'seomila' )
		);
		$checks['crawler_x_robots']    = self::check(
			'crawler',
			__( 'X-Robots-Tag header', 'seomila' ),
			'technical',
			'medium',
			__( 'The response header contains a restrictive X-Robots-Tag.', 'seomila' ),
			__( 'Check the server or proxy configuration for noindex headers on public content.', 'seomila' )
		);

		// Content structure and answer checks.
		$checks['structure_h1']             = self::check(
			'content_structure',
			__( 'H1 heading', 'seomila' ),
			'heuristic',
			'high',
			__( 'The content does not have exactly one H1 heading.', 'seomila' ),
			__( 'Use one H1 that states the page topic; the theme may already render the post title as H1.', 'seomila' )
		);
		$checks['structure_heading_order']  = self::check(
			'content_structure',
			__( 'Heading hierarchy', 'seomila' ),
			'heuristic',
			'high',
			__( 'Heading levels skip a step or start too deep.', 'seomila' ),
			__( 'Order headings from H2 down without skipping levels.', 'seomila' )
		);
		$checks['structure_intro']          = self::check(
			'content_structure',
			__( 'Introduction', 'seomila' ),
			'heuristic',
			'medium',
			__( 'The content has no clear introductory paragraph before the first subheading.', 'seomila' ),
			__( 'Add a short introduction that states the topic and what the page answers.', 'seomila' )
		);
		$checks['structure_paragraphs']     = self::check(
			'content_structure',
			__( 'Paragraph length', 'seomila' ),
			'heuristic',
			'medium',
			__( 'Paragraphs are long enough to be hard to scan.', 'seomila' ),
			__( 'Split long paragraphs so each one covers a single idea.', 'seomila' )
		);
		$checks['structure_lists_tables']   = self::check(
			'content_structure',
			__( 'Lists and tables', 'seomila' ),
			'heuristic',
			'medium',
			__( 'A long page has no lists or tables to structure the information.', 'seomila' ),
			__( 'Use a list for steps and a table for comparisons where it helps the reader.', 'seomila' )
		);
		$checks['structure_questions']      = self::check(
			'content_structure',
			__( 'Question headings', 'seomila' ),
			'heuristic',
			'medium',
			__( 'The content has no question-shaped headings.', 'seomila' ),
			__( 'Phrase some H2/H3 headings as real questions that the section answers.', 'seomila' )
		);
		$checks['structure_direct_answers'] = self::check(
			'content_structure',
			__( 'Direct answers', 'seomila' ),
			'heuristic',
			'medium',
			__( 'Question headings are not followed by a short, direct answer.', 'seomila' ),
			__( 'Answer the question in the first one or two sentences before adding detail.', 'seomila' )
		);
		$checks['structure_definitions']    = self::check(
			'content_structure',
			__( 'Definitions', 'seomila' ),
			'heuristic',
			'low',
			__( 'Important terms are not defined in the content.', 'seomila' ),
			__( 'Define key terms in plain language the first time they appear.', 'seomila' )
		);
		$checks['structure_steps']          = self::check(
			'content_structure',
			__( 'Step-by-step explanation', 'seomila' ),
			'heuristic',
			'low',
			__( 'A how-to page has no ordered steps.', 'seomila' ),
			__( 'Use an ordered list for procedures so the sequence is explicit.', 'seomila' )
		);

		// Structured data.
		$checks['schema_json_valid']  = self::check( 'structured_data', __( 'JSON-LD syntax', 'seomila' ), 'technical', 'high', __( 'The structured data graph is missing or is not valid JSON.', 'seomila' ), __( 'Check the Schema settings and enable the nodes that apply to your content.', 'seomila' ) );
		$checks['schema_identity']    = self::check( 'structured_data', __( 'Identity node', 'seomila' ), 'technical', 'high', __( 'The graph has no Organization or Person node.', 'seomila' ), __( 'Set the organization or person name in the Schema settings.', 'seomila' ) );
		$checks['schema_website']     = self::check( 'structured_data', __( 'WebSite node', 'seomila' ), 'technical', 'medium', __( 'The graph has no WebSite node.', 'seomila' ), __( 'Enable the WebSite node in the Schema settings.', 'seomila' ) );
		$checks['schema_article']     = self::check( 'structured_data', __( 'Article node', 'seomila' ), 'technical', 'medium', __( 'The analysed document has no Article or BlogPosting node.', 'seomila' ), __( 'Enable the article node and give the post type SEO fields.', 'seomila' ) );
		$checks['schema_unique_ids']  = self::check( 'structured_data', __( 'Unique identifiers', 'seomila' ), 'technical', 'medium', __( 'Two structured data nodes share the same @id.', 'seomila' ), __( 'Remove the duplicate node or give each node a distinct @id.', 'seomila' ) );
		$checks['schema_required']    = self::check( 'structured_data', __( 'Required properties', 'seomila' ), 'technical', 'high', __( 'A structured data node is missing required Schema.org properties.', 'seomila' ), __( 'Fill the missing properties, or remove the node if the data does not exist.', 'seomila' ) );
		$checks['schema_recommended'] = self::check( 'structured_data', __( 'Recommended properties', 'seomila' ), 'technical', 'low', __( 'Some recommended properties are missing from the structured data.', 'seomila' ), __( 'Add the recommended properties that describe real page data.', 'seomila' ) );
		$checks['schema_urls']        = self::check( 'structured_data', __( 'Structured data URLs', 'seomila' ), 'technical', 'medium', __( 'A structured data URL is not an absolute http(s) URL.', 'seomila' ), __( 'Use absolute URLs with the site scheme and host.', 'seomila' ) );
		$checks['schema_consistency'] = self::check( 'structured_data', __( 'Content consistency', 'seomila' ), 'technical', 'medium', __( 'Structured data does not match the visible page data.', 'seomila' ), __( 'Make sure headline, dates and image describe the real page.', 'seomila' ) );

		// Content quality.
		$checks['quality_words']           = self::check( 'content_quality', __( 'Content length', 'seomila' ), 'heuristic', 'medium', __( 'The content is too short to cover the topic.', 'seomila' ), __( 'Add the information a reader needs; length is informational, not a ranking factor.', 'seomila' ) );
		$checks['quality_intro_clarity']   = self::check( 'content_quality', __( 'Intro clarity', 'seomila' ), 'heuristic', 'medium', __( 'The opening does not name the main topic.', 'seomila' ), __( 'Name the main topic early, in the title and the first paragraph.', 'seomila' ) );
		$checks['quality_sentence_length'] = self::check( 'content_quality', __( 'Readability', 'seomila' ), 'heuristic', 'medium', __( 'Sentences are long on average.', 'seomila' ), __( 'Split long sentences and keep one idea per sentence.', 'seomila' ) );
		$checks['quality_factual']         = self::check( 'content_quality', __( 'Factual signals', 'seomila' ), 'heuristic', 'medium', __( 'The content has few concrete facts such as numbers, dates or units.', 'seomila' ), __( 'Add concrete, verifiable details. SeoMila cannot verify whether a fact is true.', 'seomila' ) );
		$checks['quality_author']          = self::check( 'content_quality', __( 'Author attribution', 'seomila' ), 'heuristic', 'medium', __( 'The document has no author information.', 'seomila' ), __( 'Assign a real author and keep the author archive reachable.', 'seomila' ) );
		$checks['quality_dates']           = self::check( 'content_quality', __( 'Dates', 'seomila' ), 'heuristic', 'medium', __( 'Published or modified date is missing.', 'seomila' ), __( 'Publish with a real date and update the modification date when the content changes.', 'seomila' ) );
		$checks['quality_images_alt']      = self::check( 'content_quality', __( 'Image ALT attributes', 'seomila' ), 'heuristic', 'medium', __( 'Some images have no ALT text.', 'seomila' ), __( 'Describe each image briefly in its ALT attribute.', 'seomila' ) );
		$checks['quality_topic_title']     = self::check( 'content_quality', __( 'Topic in title', 'seomila' ), 'heuristic', 'medium', __( 'The main topic or focus keyword is missing from the title.', 'seomila' ), __( 'Put the main topic in the title and first paragraph.', 'seomila' ) );

		// Entities.
		$checks['entity_identified']    = self::check( 'entity', __( 'Primary entity', 'seomila' ), 'heuristic', 'high', __( 'The primary entity of the site is not clearly identified.', 'seomila' ), __( 'Set the organization or person identity in the Schema settings.', 'seomila' ) );
		$checks['entity_in_title']      = self::check( 'entity', __( 'Entity in title', 'seomila' ), 'heuristic', 'medium', __( 'The entity name does not appear in the title.', 'seomila' ), __( 'Mention the entity naturally in the title where it is relevant.', 'seomila' ) );
		$checks['entity_consistency']   = self::check( 'entity', __( 'Entity consistency', 'seomila' ), 'heuristic', 'medium', __( 'The entity name is not used consistently in the content.', 'seomila' ), __( 'Use one canonical spelling of the entity name.', 'seomila' ) );
		$checks['entity_description']   = self::check( 'entity', __( 'Entity description', 'seomila' ), 'heuristic', 'medium', __( 'There is no description for the site entity.', 'seomila' ), __( 'Set a site tagline or a short organization description.', 'seomila' ) );
		$checks['entity_markup']        = self::check( 'entity', __( 'Entity markup', 'seomila' ), 'technical', 'high', __( 'The structured data does not describe the configured entity.', 'seomila' ), __( 'Enable the identity node and keep the name identical to the visible name.', 'seomila' ) );
		$checks['entity_relationships'] = self::check( 'entity', __( 'Entity relationships', 'seomila' ), 'technical', 'low', __( 'The entity has no declared relationship to the content.', 'seomila' ), __( 'Connect author or publisher to the content and link related internal pages.', 'seomila' ) );

		// Sources.
		$checks['sources_external']            = self::check( 'sources', __( 'External links', 'seomila' ), 'heuristic', 'medium', __( 'The content has no external links.', 'seomila' ), __( 'Reference the sources a reader can verify.', 'seomila' ) );
		$checks['sources_internal']            = self::check( 'sources', __( 'Internal references', 'seomila' ), 'heuristic', 'medium', __( 'The content has no internal links.', 'seomila' ), __( 'Link related pages on the site.', 'seomila' ) );
		$checks['sources_authority_signal']    = self::check( 'sources', __( 'Source signal', 'seomila' ), 'heuristic', 'medium', __( 'No link to a well-known documentation, research or government source was found.', 'seomila' ), __( 'Cite primary or authoritative documentation where relevant. A domain is a signal, not proof of authority.', 'seomila' ) );
		$checks['sources_anchor_quality']      = self::check( 'sources', __( 'Link text quality', 'seomila' ), 'heuristic', 'low', __( 'Some links use generic text such as "click here".', 'seomila' ), __( 'Describe the destination in the link text.', 'seomila' ) );
		$checks['sources_author_transparency'] = self::check( 'sources', __( 'Author transparency', 'seomila' ), 'heuristic', 'medium', __( 'Author information is not verifiable from the page.', 'seomila' ), __( 'Show the author and link to an author page.', 'seomila' ) );
		$checks['sources_original_refs']       = self::check( 'sources', __( 'Original references', 'seomila' ), 'heuristic', 'low', __( 'The content does not point to primary documentation or research.', 'seomila' ), __( 'Link the original source instead of a summary of it.', 'seomila' ) );
		$checks['sources_broken']              = self::check( 'sources', __( 'Broken external links', 'seomila' ), 'manual', 'medium', __( 'Some external links could not be verified or returned an error.', 'seomila' ), __( 'Run the link check and fix or remove links that return 404 or 410.', 'seomila' ) );

		// Freshness.
		$checks['freshness_published'] = self::check( 'freshness', __( 'Publication date', 'seomila' ), 'technical', 'medium', __( 'The analysed document has no publication date.', 'seomila' ), __( 'Publish the document with a real date and do not hide it from the page.', 'seomila' ) );
		$checks['freshness_modified']  = self::check( 'freshness', __( 'Last modified date', 'seomila' ), 'heuristic', 'medium', __( 'The document does not report when it was last updated.', 'seomila' ), __( 'Show the last updated date and keep it current.', 'seomila' ) );
		$checks['freshness_recent']    = self::check( 'freshness', __( 'Content recency', 'seomila' ), 'heuristic', 'low', __( 'The document has not been updated for a long time.', 'seomila' ), __( 'Review the content, refresh outdated facts and update the modification date.', 'seomila' ) );

		return $checks;
	}

	/**
	 * Category definition.
	 *
	 * @param string $category Category id.
	 * @return array{label: string, weight: int}|null
	 */
	public static function category( string $category ): ?array {
		$categories = self::categories();

		return $categories[ $category ] ?? null;
	}

	/**
	 * Build a check definition.
	 *
	 * @param string $category   Category id.
	 * @param string $label      Label.
	 * @param string $kind       technical|heuristic|manual.
	 * @param string $importance high|medium|low.
	 * @param string $issue      Issue text.
	 * @param string $solution   Solution text.
	 * @return array{category: string, label: string, kind: string, importance: string, issue: string, solution: string}
	 */
	private static function check( string $category, string $label, string $kind, string $importance, string $issue, string $solution ): array {
		return array(
			'category'   => $category,
			'label'      => $label,
			'kind'       => $kind,
			'importance' => $importance,
			'issue'      => $issue,
			'solution'   => $solution,
		);
	}
}
