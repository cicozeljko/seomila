<?php
/**
 * AI Search recommendations.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

defined( 'ABSPATH' ) || exit;

/**
 * Builds recommendations from failed and warning checks and remembers their
 * status in one bounded option.
 */
final class Recommendations {

	/**
	 * Option that stores recommendation statuses.
	 */
	public const STATUS_OPTION = 'seomila_ai_recommendation_status';

	/**
	 * Allowed statuses.
	 */
	public const STATUSES = array( 'open', 'completed', 'ignored' );

	/**
	 * Build recommendations from check results.
	 *
	 * @param array<string, string> $results Check results.
	 * @param int                   $post_id Document id, 0 for site scope.
	 * @return array<int, array<string, string>>
	 */
	public static function build( array $results, int $post_id = 0 ): array {
		$scope           = $post_id > 0 ? 'post:' . $post_id : 'site';
		$recommendations = array();

		foreach ( Checks::all() as $id => $check ) {
			$status = $results[ $id ] ?? 'unavailable';

			if ( 'warn' !== $status && 'fail' !== $status ) {
				continue;
			}

			$recommendations[] = array(
				'id'         => 'ai.' . $id . '.' . $scope,
				'check'      => $id,
				'category'   => $check['category'],
				'kind'       => $check['kind'],
				'importance' => $check['importance'],
				'status'     => $status,
				'label'      => $check['label'],
				'issue'      => $check['issue'],
				'solution'   => $check['solution'],
			);
		}

		return $recommendations;
	}

	/**
	 * Group recommendations by category, keeping the registry order.
	 *
	 * @param array<int, array<string, string>> $recommendations Recommendations.
	 * @return array<string, array<int, array<string, string>>>
	 */
	public static function group( array $recommendations ): array {
		$groups = array();

		foreach ( Checks::categories() as $key => $definition ) {
			$groups[ $key ] = array();
		}

		foreach ( $recommendations as $recommendation ) {
			$groups[ $recommendation['category'] ][] = $recommendation;
		}

		return array_filter(
			$groups,
			static function ( $items ) {
				return array() !== $items;
			}
		);
	}

	/**
	 * Stored statuses.
	 *
	 * @return array<string, string>
	 */
	public static function statuses(): array {
		$stored = get_option( self::STATUS_OPTION, array() );

		if ( ! is_array( $stored ) ) {
			return array();
		}

		$statuses = array();

		foreach ( $stored as $id => $status ) {
			if ( is_string( $id ) && in_array( $status, self::STATUSES, true ) ) {
				$statuses[ $id ] = $status;
			}
		}

		return $statuses;
	}

	/**
	 * Attach statuses to recommendations.
	 *
	 * @param array<int, array<string, string>> $recommendations Recommendations.
	 * @param array<string, string>|null        $statuses      Optional override.
	 * @return array<int, array<string, string>>
	 */
	public static function apply( array $recommendations, ?array $statuses = null ): array {
		$statuses = null === $statuses ? self::statuses() : $statuses;

		foreach ( $recommendations as $index => $recommendation ) {
			$recommendations[ $index ]['workflow'] = $statuses[ $recommendation['id'] ] ?? 'open';
		}

		return $recommendations;
	}

	/**
	 * Validate a recommendation id.
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	public static function isValidId( string $id ): bool {
		return 1 === preg_match( '/^ai\.[a-z0-9_]+\.(?:site|post:\d+)$/', $id );
	}

	/**
	 * Store one status.
	 *
	 * @param string $id     Recommendation id.
	 * @param string $status New status.
	 * @return bool True when the status was valid and stored.
	 */
	public static function setStatus( string $id, string $status ): bool {
		if ( ! self::isValidId( $id ) || ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}

		$statuses = self::statuses();

		if ( 'open' === $status ) {
			unset( $statuses[ $id ] );
		} else {
			$statuses[ $id ] = $status;
		}

		update_option( self::STATUS_OPTION, $statuses, false );

		return true;
	}

	/**
	 * Translated importance label.
	 *
	 * @param string $importance Importance id.
	 * @return string
	 */
	public static function importanceLabel( string $importance ): string {
		switch ( $importance ) {
			case 'high':
				return __( 'High', 'seomila' );
			case 'medium':
				return __( 'Medium', 'seomila' );
			default:
				return __( 'Low', 'seomila' );
		}
	}

	/**
	 * Translated workflow label.
	 *
	 * @param string $status Status id.
	 * @return string
	 */
	public static function workflowLabel( string $status ): string {
		switch ( $status ) {
			case 'completed':
				return __( 'Completed', 'seomila' );
			case 'ignored':
				return __( 'Ignored', 'seomila' );
			default:
				return __( 'Open', 'seomila' );
		}
	}
}
