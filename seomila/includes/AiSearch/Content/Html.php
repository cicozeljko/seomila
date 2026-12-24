<?php
/**
 * Content HTML parsing.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Content;

use SeoMila\Content\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic parsing of stored post content.
 *
 * Kept as a thin adapter over the shared Content\Engine so existing AI Search
 * analyzers keep their public API while using the single parser.
 *
 * @phpstan-import-type ParsedContent from Engine
 */
final class Html {

	/**
	 * Parse content into signals used by the analyzers.
	 *
	 * @param string $content Raw post content.
	 * @return ParsedContent
	 */
	public static function parse( string $content ): array {
		return Engine::parse( $content );
	}
}
