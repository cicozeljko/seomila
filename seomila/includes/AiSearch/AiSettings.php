<?php
/**
 * AI Search module settings.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

defined( 'ABSPATH' ) || exit;

/**
 * One option for the AI Search module, kept separate from seomila_settings so the
 * existing plugin option and its validation stay untouched.
 */
final class AiSettings {

	/**
	 * Option name.
	 */
	public const OPTION = 'seomila_ai_settings';

	/**
	 * Current data version.
	 */
	public const VERSION = '1.0.0';

	/**
	 * Memoised settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'version'          => self::VERSION,
			'analysis_post_id' => 0,
			'last_analysis'    => 0,
			'llms_enabled'     => false,
			'llms_pages'       => array(),
			'probe_timeout'    => 10,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, array() );

			self::$cache = array_merge( self::defaults(), \SeoMila\Core\Value::map( $stored ) );
		}

		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key      Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function get( string $key, $fallback = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Merge and store sanitized settings.
	 *
	 * @param array<string, mixed> $input Raw values.
	 * @return array<string, mixed>
	 */
	public static function update( array $input ): array {
		$merged = array_merge( self::all(), self::sanitize( $input ) );

		self::$cache = $merged;

		update_option( self::OPTION, $merged, false );

		return $merged;
	}

	/**
	 * Validate a partial settings array.
	 *
	 * @param array<string, mixed> $input Raw values.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ): array {
		$clean = array();

		if ( array_key_exists( 'analysis_post_id', $input ) ) {
			$clean['analysis_post_id'] = \SeoMila\Core\Value::absint( $input['analysis_post_id'] );
		}

		if ( array_key_exists( 'last_analysis', $input ) ) {
			$clean['last_analysis'] = \SeoMila\Core\Value::absint( $input['last_analysis'] );
		}

		if ( array_key_exists( 'llms_enabled', $input ) ) {
			$clean['llms_enabled'] = ! empty( $input['llms_enabled'] );
		}

		if ( array_key_exists( 'llms_pages', $input ) ) {
			$pages = is_array( $input['llms_pages'] ) ? $input['llms_pages'] : array();

			$clean['llms_pages'] = array_values( array_unique( array_filter( array_map( array( \SeoMila\Core\Value::class, 'absint' ), $pages ) ) ) );
		}

		if ( array_key_exists( 'probe_timeout', $input ) ) {
			$timeout = \SeoMila\Core\Value::absint( $input['probe_timeout'] );

			$clean['probe_timeout'] = ( $timeout >= 3 && $timeout <= 30 ) ? $timeout : 10;
		}

		return $clean;
	}
}
