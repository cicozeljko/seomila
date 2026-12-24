<?php
/**
 * Pure rule matching helpers.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Chooses the winning rule for a normalized path.
 *
 * Precedence is exact rules first, then the longest matching prefix, then the
 * first matching regular expression in repository order.
 */
final class Matcher {

	/**
	 * Whether a path falls under a prefix source, including the source itself.
	 *
	 * @param string $path   Normalized request path.
	 * @param string $source Normalized prefix source.
	 * @return bool
	 */
	public static function matchesPrefix( string $path, string $source ): bool {
		if ( '/' === $source ) {
			return true;
		}

		return $path === $source || str_starts_with( $path, $source . '/' );
	}

	/**
	 * Compile a stored regex pattern into a full-anchored PCRE pattern.
	 *
	 * @param string $pattern Stored pattern without delimiters.
	 * @return string
	 */
	public static function compileRegex( string $pattern ): string {
		return '#^' . $pattern . '$#u';
	}

	/**
	 * Match a normalized path against a stored regex pattern.
	 *
	 * @param string                         $path    Normalized request path.
	 * @param string                         $pattern Stored pattern without delimiters.
	 * @param array<int|string, string>|null $matches Optional capture groups (by reference).
	 * @return bool
	 */
	public static function matchesRegex( string $path, string $pattern, ?array &$matches = null ): bool {
		$found  = array();
		$result = @preg_match( self::compileRegex( $pattern ), $path, $found ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Patterns are validated on save; invalid rows must not emit frontend warnings.

		if ( 1 !== $result ) {
			return false;
		}

		$matches = $found;

		return true;
	}

	/**
	 * Whether a rule's query condition accepts the incoming query string.
	 *
	 * @param array<mixed> $rule          Rule array.
	 * @param string       $request_query Raw incoming query string.
	 * @return bool
	 */
	public static function matchesQuery( array $rule, string $request_query ): bool {
		$mode = \SeoMila\Core\Value::string( ( $rule['query_match'] ?? 'any' ) );

		if ( 'any' === $mode || '' === $mode ) {
			return true;
		}

		return QueryCondition::matches( \SeoMila\Core\Value::string( ( $rule['source_query'] ?? '' ) ), $mode, $request_query );
	}

	/**
	 * Pick the winning rule: exact first, then the longest prefix, then regex.
	 *
	 * Query-conditioned rules win over query-agnostic rules for the same path;
	 * exact query conditions beat contains conditions, then longer conditions,
	 * then lower rule IDs.
	 *
	 * @param string                   $path          Normalized request path.
	 * @param array<int, array<mixed>> $rules         Candidate rules.
	 * @param string                   $request_query Raw incoming query string.
	 * @return array<mixed>|null
	 */
	public static function chooseRule( string $path, array $rules, string $request_query = '' ): ?array {
		$exact      = null;
		$prefix     = null;
		$prefix_len = -1;
		$regex      = null;

		foreach ( $rules as $rule ) {
			if ( isset( $rule['is_active'] ) && empty( $rule['is_active'] ) ) {
				continue;
			}

			if ( ! self::matchesQuery( $rule, $request_query ) ) {
				continue;
			}

			$type   = \SeoMila\Core\Value::string( ( $rule['match_type'] ?? 'exact' ) );
			$source = \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) );

			if ( 'exact' === $type ) {
				if ( $source === $path && ( null === $exact || self::isBetter( $rule, $exact ) ) ) {
					$exact = $rule;
				}

				continue;
			}

			if ( 'prefix' === $type && self::matchesPrefix( $path, $source ) ) {
				$length = strlen( $source );

				if ( $length > $prefix_len || ( $length === $prefix_len && ( null === $prefix || self::isBetter( $rule, $prefix ) ) ) ) {
					$prefix_len = $length;
					$prefix     = $rule;
				}

				continue;
			}

			if ( 'regex' === $type && self::matchesRegex( $path, $source ) && ( null === $regex || self::isBetter( $rule, $regex ) ) ) {
				$regex = $rule;
			}
		}

		if ( null !== $exact ) {
			return $exact;
		}

		return null !== $prefix ? $prefix : $regex;
	}

	/**
	 * Whether candidate has a more specific query condition than current.
	 *
	 * @param array<mixed> $candidate Candidate rule.
	 * @param array<mixed> $current   Current best rule.
	 * @return bool
	 */
	private static function isBetter( array $candidate, array $current ): bool {
		$candidate_score = self::queryScore( $candidate );
		$current_score   = self::queryScore( $current );

		if ( $candidate_score[0] !== $current_score[0] ) {
			return $candidate_score[0] > $current_score[0];
		}

		if ( $candidate_score[1] !== $current_score[1] ) {
			return $candidate_score[1] > $current_score[1];
		}

		return \SeoMila\Core\Value::int( ( $candidate['id'] ?? 0 ) ) < \SeoMila\Core\Value::int( ( $current['id'] ?? 0 ) );
	}

	/**
	 * Specificity score for a rule's query condition.
	 *
	 * @param array<mixed> $rule Rule array.
	 * @return array{0: int, 1: int} Rank (0 any, 1 contains, 2 exact) and condition length.
	 */
	private static function queryScore( array $rule ): array {
		$mode = \SeoMila\Core\Value::string( ( $rule['query_match'] ?? 'any' ) );

		if ( 'exact' === $mode ) {
			return array( 2, strlen( \SeoMila\Core\Value::string( ( $rule['source_query'] ?? '' ) ) ) );
		}

		if ( 'contains' === $mode ) {
			return array( 1, strlen( \SeoMila\Core\Value::string( ( $rule['source_query'] ?? '' ) ) ) );
		}

		return array( 0, 0 );
	}
}
