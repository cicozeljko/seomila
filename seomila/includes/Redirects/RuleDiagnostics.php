<?php
/**
 * Redirect rule diagnostics: loops, chains, overlaps and warnings.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Analyzes a normalized rule against the currently active rules.
 *
 * Loop detection is blocking; chain, overlap, live-source and homepage-target
 * findings are non-blocking warnings that help administrators keep redirects
 * direct and intentional.
 */
final class RuleDiagnostics {

	/**
	 * Maximum follow-up hops inspected during loop detection.
	 */
	private const MAX_HOPS = 10;

	/**
	 * Analyze one candidate rule.
	 *
	 * @param array<mixed>             $candidate    Normalized candidate rule.
	 * @param array<int, array<mixed>> $active_rules Active rules from the repository.
	 * @param int                      $exclude_id   Existing rule ID being edited, or 0.
	 * @param bool                     $as_active    Whether the candidate will be active.
	 * @param bool                     $check_live   Whether to warn when the source matches published content.
	 * @return array{loop: bool, follow_steps: int, warnings: array<int, string>}
	 */
	public static function analyze( array $candidate, array $active_rules, int $exclude_id = 0, bool $as_active = true, bool $check_live = true ): array {
		$warnings     = array();
		$loop         = false;
		$follow_steps = 0;

		if ( self::hasDirectLoop( $candidate ) ) {
			$loop = true;
		}

		if ( $as_active && ! $loop ) {
			$trace        = self::trace( $candidate, $active_rules, $exclude_id );
			$loop         = $trace['loop'];
			$follow_steps = $trace['follow_steps'];
		}

		if ( ! $loop ) {
			$base_path = TargetBuilder::localBasePath( $candidate );

			if ( '/' === $base_path ) {
				$warnings[] = 'prefix' === ( $candidate['match_type'] ?? 'exact' )
					? __( 'The destination is the home page. Sending many URLs to the home page can be treated as a soft 404 error by search engines.', 'seomila' )
					: __( 'The destination is the home page. Use it only when the old URL was consolidated into the home page.', 'seomila' );
			}

			if ( $check_live && 'regex' !== ( $candidate['match_type'] ?? 'exact' ) ) {
				$post_id = url_to_postid( home_url( \SeoMila\Core\Value::string( ( $candidate['source_path'] ?? '' ) ) ) );

				if ( $post_id > 0 ) {
					$warnings[] = sprintf(
						/* translators: %d: post ID. */
						__( 'The source path matches published content (post ID %d). This redirect will take precedence over that URL; update internal links and the sitemap if needed.', 'seomila' ),
						$post_id
					);
				}
			}

			foreach ( self::overlaps( $candidate, $active_rules, $exclude_id ) as $other ) {
				$warnings[] = sprintf(
					/* translators: 1: rule ID, 2: source path, 3: match type label. */
					__( 'Overlaps with rule #%1$d (%2$s, %3$s). Priority order is: exact match, then the longest prefix, then the first matching regular expression.', 'seomila' ),
					\SeoMila\Core\Value::int( $other['id'] ),
					\SeoMila\Core\Value::string( $other['source_path'] ),
					self::matchTypeLabel( \SeoMila\Core\Value::string( $other['match_type'] ) )
				);
			}

			if ( $as_active && $follow_steps > 0 ) {
				$warnings[] = sprintf(
					/* translators: %d: number of additional redirect rules followed. */
					__( 'The destination is redirected again by additional rules (%d hops after this rule). Point this rule directly to the final URL to avoid a redirect chain.', 'seomila' ),
					$follow_steps
				);
			}
		}

		return array(
			'loop'         => $loop,
			'follow_steps' => $follow_steps,
			'warnings'     => $warnings,
		);
	}

	/**
	 * Sample request paths used to evaluate a candidate.
	 *
	 * @param array<mixed> $rule Normalized rule.
	 * @return string[]
	 */
	private static function samplePaths( array $rule ): array {
		if ( 'regex' === ( $rule['match_type'] ?? 'exact' ) ) {
			return array();
		}

		$source  = \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) );
		$samples = array( $source );

		if ( 'prefix' === ( $rule['match_type'] ?? 'exact' ) && ! empty( $rule['append_path'] ) && '/' !== $source && '' !== $source ) {
			$samples[] = $source . '/sample-path';
		}

		return $samples;
	}

	/**
	 * Whether a candidate redirects straight back into its own source scope.
	 *
	 * @param array<mixed> $candidate Normalized candidate rule.
	 * @return bool
	 */
	private static function hasDirectLoop( array $candidate ): bool {
		$source = \SeoMila\Core\Value::string( ( $candidate['source_path'] ?? '' ) );
		$type   = \SeoMila\Core\Value::string( ( $candidate['match_type'] ?? 'exact' ) );

		if ( 'regex' === $type ) {
			$base = TargetBuilder::localBasePath( $candidate );

			return null !== $base && Matcher::matchesRegex( $base, $source );
		}

		$prefix = 'prefix' === $type;

		foreach ( self::samplePaths( $candidate ) as $sample ) {
			$next = TargetBuilder::localRulePath( $candidate, $sample, false );

			if ( null === $next ) {
				continue;
			}

			if ( $prefix ) {
				if ( $next === $source || str_starts_with( $next, $source . '/' ) ) {
					return true;
				}
			} elseif ( $next === $source ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Follow a candidate's target through active rules to detect loops and chains.
	 *
	 * @param array<mixed>             $candidate    Normalized candidate rule.
	 * @param array<int, array<mixed>> $active_rules Active rules.
	 * @param int                      $exclude_id   Existing rule ID being replaced.
	 * @return array{loop: bool, follow_steps: int}
	 */
	private static function trace( array $candidate, array $active_rules, int $exclude_id ): array {
		$rules = array();

		foreach ( $active_rules as $rule ) {
			if ( empty( $rule['is_active'] ) || \SeoMila\Core\Value::int( ( $rule['id'] ?? 0 ) ) === $exclude_id ) {
				continue;
			}

			$rules[] = $rule;
		}

		$overlay              = $candidate;
		$overlay['id']        = $exclude_id;
		$overlay['is_active'] = 1;
		$rules[]              = $overlay;

		$max_follow = 0;

		foreach ( self::samplePaths( $candidate ) as $sample ) {
			if ( RuleValidator::isNoTargetStatus( \SeoMila\Core\Value::int( ( $candidate['status_code'] ?? 0 ) ) ) ) {
				continue;
			}

			$next = TargetBuilder::localRulePath( $candidate, $sample, false );

			if ( null === $next ) {
				continue;
			}

			if ( $next === $sample ) {
				return array(
					'loop'         => true,
					'follow_steps' => 0,
				);
			}

			$visited = array(
				$sample => true,
				$next   => true,
			);
			$current = $next;
			$follow  = 0;

			for ( $hop = 0; $hop < self::MAX_HOPS; $hop++ ) {
				$rule = Matcher::chooseRule( $current, $rules );

				if ( null === $rule ) {
					break;
				}

				++$follow;

				if ( RuleValidator::isNoTargetStatus( \SeoMila\Core\Value::int( ( $rule['status_code'] ?? 0 ) ) ) ) {
					break;
				}

				$target = TargetBuilder::localRulePath( $rule, $current, false );

				if ( null === $target ) {
					break;
				}

				if ( 'prefix' === ( $rule['match_type'] ?? 'exact' ) ) {
					$rule_source = \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) );

					if ( $target === $rule_source || str_starts_with( $target, $rule_source . '/' ) ) {
						return array(
							'loop'         => true,
							'follow_steps' => $follow,
						);
					}
				}

				if ( isset( $visited[ $target ] ) ) {
					return array(
						'loop'         => true,
						'follow_steps' => $follow,
					);
				}

				$visited[ $target ] = true;
				$current            = $target;

				if ( $follow >= self::MAX_HOPS ) {
					return array(
						'loop'         => true,
						'follow_steps' => $follow,
					);
				}
			}

			$max_follow = max( $max_follow, $follow );
		}

		return array(
			'loop'         => false,
			'follow_steps' => $max_follow,
		);
	}

	/**
	 * Active rules whose path scope overlaps the candidate.
	 *
	 * @param array<mixed>             $candidate    Normalized candidate rule.
	 * @param array<int, array<mixed>> $active_rules Active rules.
	 * @param int                      $exclude_id   Existing rule ID being edited.
	 * @return array<int, array<mixed>>
	 */
	private static function overlaps( array $candidate, array $active_rules, int $exclude_id ): array {
		$type  = \SeoMila\Core\Value::string( ( $candidate['match_type'] ?? 'exact' ) );
		$path  = \SeoMila\Core\Value::string( ( $candidate['source_path'] ?? '' ) );
		$found = array();

		if ( 'regex' === $type ) {
			return array();
		}

		foreach ( $active_rules as $other ) {
			if ( empty( $other['is_active'] ) || \SeoMila\Core\Value::int( ( $other['id'] ?? 0 ) ) === $exclude_id ) {
				continue;
			}

			$other_type = \SeoMila\Core\Value::string( ( $other['match_type'] ?? 'exact' ) );
			$other_path = \SeoMila\Core\Value::string( ( $other['source_path'] ?? '' ) );

			if ( 'regex' === $other_type ) {
				continue;
			}

			if ( $other_type === $type && $other_path === $path ) {
				continue;
			}

			$overlap = false;

			if ( 'exact' === $type ) {
				$overlap = 'prefix' === $other_type && Matcher::matchesPrefix( $path, $other_path );
			} elseif ( 'exact' === $other_type ) {
				$overlap = $other_path === $path;
			} else {
				$overlap = Matcher::matchesPrefix( $other_path, $path ) || Matcher::matchesPrefix( $path, $other_path );
			}

			if ( $overlap ) {
				$found[] = $other;

				if ( count( $found ) >= 3 ) {
					break;
				}
			}
		}

		return $found;
	}

	/**
	 * Translated match type label for warnings.
	 *
	 * @param string $type Match type.
	 * @return string
	 */
	private static function matchTypeLabel( string $type ): string {
		if ( 'prefix' === $type ) {
			return __( 'Prefix', 'seomila' );
		}

		return 'regex' === $type ? __( 'Regex', 'seomila' ) : __( 'Exact', 'seomila' );
	}
}
