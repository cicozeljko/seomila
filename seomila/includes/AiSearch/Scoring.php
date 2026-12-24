<?php
/**
 * AI Search scoring.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

defined( 'ABSPATH' ) || exit;

/**
 * Turns check results into category scores and one overall score.
 *
 * Pure and deterministic: it only reads the registry and the supplied results,
 * never the database or a remote service.
 */
final class Scoring {

	/**
	 * Evaluate results.
	 *
	 * @param array<string, string> $results Check id => pass|warn|fail|unavailable.
	 * @return array<string, mixed>
	 */
	public static function evaluate( array $results ): array {
		$checks     = Checks::all();
		$categories = array();

		$totals = array(
			'checked'     => 0,
			'passed'      => 0,
			'warnings'    => 0,
			'failed'      => 0,
			'unavailable' => 0,
		);

		$weighted_points = 0;
		$weight_checked  = 0;
		$weight_total    = 0;

		foreach ( Checks::categories() as $key => $definition ) {
			$weight_total += $definition['weight'];

			$category_checks = array_filter(
				$checks,
				static function ( $check ) use ( $key ) {
					return $check['category'] === $key;
				}
			);

			$scored = 0;
			$points = 0;

			$counts = array(
				'passed'      => 0,
				'warnings'    => 0,
				'failed'      => 0,
				'unavailable' => 0,
			);

			foreach ( $category_checks as $id => $check ) {
				$status = $results[ $id ] ?? 'unavailable';

				// Manual checks cannot be automated and are never scored.
				if ( 'manual' === $check['kind'] ) {
					$status = 'unavailable';
				}

				if ( 'pass' === $status ) {
					++$scored;
					++$points;
					++$counts['passed'];
					++$totals['passed'];
				} elseif ( 'warn' === $status ) {
					++$scored;
					$points += 0.5;
					++$counts['warnings'];
					++$totals['warnings'];
				} elseif ( 'fail' === $status ) {
					++$scored;
					++$counts['failed'];
					++$totals['failed'];
				} else {
					++$counts['unavailable'];
					++$totals['unavailable'];
				}
			}

			$score = $scored > 0 ? (int) round( 100 * ( $points / $scored ) ) : null;

			$totals['checked'] += $scored;

			if ( null !== $score ) {
				$weight_checked  += $definition['weight'];
				$weighted_points += $score * $definition['weight'];
			}

			$categories[ $key ] = array(
				'label'   => $definition['label'],
				'weight'  => $definition['weight'],
				'score'   => $score,
				'state'   => self::state( $score ),
				'checked' => $scored,
				'total'   => count( $category_checks ),
				'counts'  => $counts,
			);
		}

		$overall = $weight_checked > 0 ? (int) round( $weighted_points / $weight_checked ) : null;

		return array(
			'categories'     => $categories,
			'overall'        => $overall,
			'state'          => self::state( $overall ),
			'coverage'       => $weight_total > 0 ? (int) round( 100 * $weight_checked / $weight_total ) : 0,
			'checked_weight' => $weight_checked,
			'total_weight'   => $weight_total,
			'partial'        => $weight_checked < $weight_total,
			'totals'         => $totals,
		);
	}

	/**
	 * Score to state label.
	 *
	 * @param int|null $score Score or null when not checked.
	 * @return string good|needs_improvement|critical|not_checked
	 */
	public static function state( ?int $score ): string {
		if ( null === $score ) {
			return 'not_checked';
		}

		if ( $score >= 80 ) {
			return 'good';
		}

		if ( $score >= 50 ) {
			return 'needs_improvement';
		}

		return 'critical';
	}

	/**
	 * Translated state label.
	 *
	 * @param string $state State id.
	 * @return string
	 */
	public static function stateLabel( string $state ): string {
		switch ( $state ) {
			case 'good':
				return __( 'Good', 'seomila' );
			case 'needs_improvement':
				return __( 'Needs improvement', 'seomila' );
			case 'critical':
				return __( 'Critical', 'seomila' );
			default:
				return __( 'Not checked', 'seomila' );
		}
	}
}
