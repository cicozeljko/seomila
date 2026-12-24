<?php
/**
 * Robots directive resolution.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the per-post robots overrides to the core robots directives.
 *
 * The filter is additive on purpose: `index`/`follow` never remove a `noindex`
 * that WordPress or another component already set.
 */
final class Robots {

	/**
	 * Apply the overrides.
	 *
	 * @param array<string, bool>  $robots Core directives.
	 * @param array<string, mixed> $values Sanitized post metadata.
	 * @return array<string, bool>
	 */
	public static function apply( array $robots, array $values ): array {
		if ( 'noindex' === ( $values[ Fields::ROBOTS_INDEX ] ?? 'default' ) ) {
			$robots['noindex'] = true;
		}

		if ( 'nofollow' === ( $values[ Fields::ROBOTS_FOLLOW ] ?? 'default' ) ) {
			$robots['nofollow'] = true;
		}

		return $robots;
	}
}
