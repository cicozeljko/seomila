<?php
/**
 * Redirect module settings.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Single option for the redirect module, kept separate from seomila_settings
 * so metadata settings and validation remain untouched.
 */
final class RedirectSettings {

	/**
	 * Option name.
	 */
	public const OPTION = 'seomila_redirect_settings';

	/**
	 * Current settings version.
	 */
	public const VERSION = '1.3.0';

	/**
	 * Default 404 log retention in days.
	 */
	public const DEFAULT_RETENTION_DAYS = 90;

	/**
	 * Default maximum number of 404 log rows.
	 */
	public const DEFAULT_MAX_ROWS = 5000;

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
			'version'             => self::VERSION,
			'enabled'             => false,
			'auto_redirect_slugs' => true,
			'log_404_enabled'     => true,
			'log_retention_days'  => self::DEFAULT_RETENTION_DAYS,
			'log_max_rows'        => self::DEFAULT_MAX_ROWS,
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
			$stored = is_array( $stored ) ? $stored : array();
			$merged = array();

			foreach ( self::defaults() as $key => $value ) {
				$merged[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : $value;
			}

			self::$cache = $merged;
			// Report the current settings schema version even when upgrading from Phase 1.
			self::$cache['version'] = self::VERSION;
		}

		return self::$cache;
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback value.
	 * @return mixed
	 */
	public static function get( string $key, $fallback = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Whether the redirect module is enabled on the frontend.
	 *
	 * @return bool
	 */
	public static function isEnabled(): bool {
		return (bool) self::get( 'enabled', false );
	}

	/**
	 * Whether 404 logging is active (module enabled and log enabled).
	 *
	 * @return bool
	 */
	public static function isLoggingEnabled(): bool {
		return self::isEnabled() && (bool) self::get( 'log_404_enabled', true );
	}

	/**
	 * Whether automatic slug-change redirects are active.
	 *
	 * @return bool
	 */
	public static function isAutoSlugEnabled(): bool {
		return self::isEnabled() && (bool) self::get( 'auto_redirect_slugs', true );
	}

	/**
	 * Merge and store sanitized settings.
	 *
	 * @param array<string, mixed> $input Raw values.
	 * @return array<string, mixed>
	 */
	public static function update( array $input ): array {
		$merged            = array_merge( self::all(), self::sanitize( $input ) );
		$merged['version'] = self::VERSION;

		self::$cache = $merged;

		update_option( self::OPTION, $merged, true );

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

		if ( array_key_exists( 'enabled', $input ) ) {
			$clean['enabled'] = Sanitization::bool( $input['enabled'] );
		}

		if ( array_key_exists( 'auto_redirect_slugs', $input ) ) {
			$clean['auto_redirect_slugs'] = Sanitization::bool( $input['auto_redirect_slugs'] );
		}

		if ( array_key_exists( 'log_404_enabled', $input ) ) {
			$clean['log_404_enabled'] = Sanitization::bool( $input['log_404_enabled'] );
		}

		if ( array_key_exists( 'log_retention_days', $input ) ) {
			$days                        = \SeoMila\Core\Value::absint( $input['log_retention_days'] );
			$clean['log_retention_days'] = ( $days >= 1 && $days <= 365 ) ? $days : self::DEFAULT_RETENTION_DAYS;
		}

		if ( array_key_exists( 'log_max_rows', $input ) ) {
			$rows                  = \SeoMila\Core\Value::absint( $input['log_max_rows'] );
			$clean['log_max_rows'] = ( $rows >= 100 && $rows <= 50000 ) ? $rows : self::DEFAULT_MAX_ROWS;
		}

		return $clean;
	}

	/**
	 * Clear the in-memory cache. Used after lifecycle operations and in tests.
	 *
	 * @return void
	 */
	public static function flushCache(): void {
		self::$cache = null;
	}
}
