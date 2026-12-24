<?php
/**
 * Robots.txt parser.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Crawler;

defined( 'ABSPATH' ) || exit;

/**
 * Parses robots.txt and evaluates access rules.
 *
 * Pure and side-effect free: it never fetches and never writes anything.
 */
final class Robots {

	/**
	 * Parse robots.txt text.
	 *
	 * @param string $text Raw robots.txt.
	 * @return array{groups: array<int, array{agents: string[], rules: array<int, array{type: string, path: string}>}>, sitemaps: string[]}
	 */
	public static function parse( string $text ): array {
		$text  = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );

		if ( ! is_array( $lines ) ) {
			return array(
				'groups'   => array(),
				'sitemaps' => array(),
			);
		}

		$groups   = array();
		$sitemaps = array();

		$agents = array();
		$rules  = array();

		foreach ( $lines as $line ) {
			$line = trim( (string) preg_replace( '/#.*$/', '', (string) $line ) );

			if ( '' === $line || false === strpos( $line, ':' ) ) {
				continue;
			}

			list( $directive, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			$directive                 = strtolower( $directive );

			if ( 'user-agent' === $directive ) {
				if ( array() !== $rules ) {
					if ( array() !== $agents ) {
						$groups[] = array(
							'agents' => $agents,
							'rules'  => $rules,
						);
					}

					$agents = array();
					$rules  = array();
				}

				$agents[] = strtolower( $value );

				continue;
			}

			if ( 'sitemap' === $directive ) {
				if ( '' !== $value ) {
					$sitemaps[] = $value;
				}

				continue;
			}

			if ( 'allow' === $directive || 'disallow' === $directive ) {
				$rules[] = array(
					'type' => 'allow' === $directive ? 'Allow' : 'Disallow',
					'path' => $value,
				);
			}
		}

		if ( array() !== $agents ) {
			$groups[] = array(
				'agents' => $agents,
				'rules'  => $rules,
			);
		}

		return array(
			'groups'   => $groups,
			'sitemaps' => $sitemaps,
		);
	}

	/**
	 * Whether an agent may fetch a path.
	 *
	 * @param array{groups: array<int, array{agents: string[], rules: array<int, array{type: string, path: string}>}>, sitemaps: string[]} $parsed Parsed robots.txt.
	 * @param string                                                                                                                       $agent  User agent.
	 * @param string                                                                                                                       $path   Path with a leading slash.
	 * @return array{allowed: bool, matched: bool, type: string, rule: string}
	 */
	public static function allowed( array $parsed, string $agent, string $path ): array {
		$agent = strtolower( $agent );
		$best  = 0;

		foreach ( $parsed['groups'] as $group ) {
			foreach ( $group['agents'] as $token ) {
				if ( '*' === $token ) {
					continue;
				}

				if ( false !== strpos( $agent, $token ) ) {
					$best = max( $best, strlen( $token ) );
				}
			}
		}

		$rules = array();

		foreach ( $parsed['groups'] as $group ) {
			$uses_star   = in_array( '*', $group['agents'], true );
			$specificity = 0;

			foreach ( $group['agents'] as $token ) {
				if ( '*' !== $token && false !== strpos( $agent, $token ) ) {
					$specificity = max( $specificity, strlen( $token ) );
				}
			}

			if ( $best > 0 && $specificity > 0 && $specificity === $best ) {
				$rules = array_merge( $rules, $group['rules'] );
			} elseif ( 0 === $best && $uses_star ) {
				$rules = array_merge( $rules, $group['rules'] );
			}
		}

		$winner_type = 'Allow';
		$winner_path = '';
		$winner_len  = -1;
		$matched     = false;

		foreach ( $rules as $rule ) {
			if ( '' === $rule['path'] ) {
				continue;
			}

			if ( ! self::matches( $rule['path'], $path ) ) {
				continue;
			}

			$length = strlen( str_replace( array( '*', '$' ), '', $rule['path'] ) );

			if ( $length > $winner_len || ( $length === $winner_len && 'Allow' === $rule['type'] ) ) {
				$winner_len  = $length;
				$winner_type = $rule['type'];
				$winner_path = $rule['path'];
				$matched     = true;
			}
		}

		return array(
			'allowed' => ! $matched || 'Allow' === $winner_type,
			'matched' => $matched,
			'type'    => $winner_type,
			'rule'    => $winner_path,
		);
	}

	/**
	 * Whether a robots path pattern matches a URL path.
	 *
	 * @param string $pattern Pattern with `*` and optional `$`.
	 * @param string $path    Path.
	 * @return bool
	 */
	private static function matches( string $pattern, string $path ): bool {
		$anchored = false;

		if ( '' !== $pattern && '$' === substr( $pattern, -1 ) ) {
			$anchored = true;
			$pattern  = substr( $pattern, 0, -1 );
		}

		$regex = preg_quote( $pattern, '#' );
		$regex = str_replace( '\*', '.*', $regex );

		$regex = '#^' . $regex . ( $anchored ? '$' : '' ) . '#i';

		return 1 === preg_match( $regex, $path );
	}
}
