<?php
/**
 * AI Search cache helpers.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around transients so every cache key and TTL is defined once.
 */
final class Cache {

	/**
	 * Prefix for all module transients.
	 */
	public const PREFIX = 'seomila_ai_';

	/**
	 * Read a cached value.
	 *
	 * @param string $key Key without prefix.
	 * @return mixed Null when missing or expired.
	 */
	public static function get( string $key ) {
		$value = get_transient( self::PREFIX . $key );

		return false === $value ? null : $value;
	}

	/**
	 * Store a value.
	 *
	 * @param string $key  Key without prefix.
	 * @param mixed  $value Value.
	 * @param int    $ttl  Time to live in seconds.
	 * @return void
	 */
	public static function set( string $key, $value, int $ttl ): void {
		set_transient( self::PREFIX . $key, $value, max( 60, $ttl ) );
	}

	/**
	 * Delete one value.
	 *
	 * @param string $key Key without prefix.
	 * @return void
	 */
	public static function delete( string $key ): void {
		delete_transient( self::PREFIX . $key );
	}
}
