<?php
/**
 * Scalar normalization helpers for untrusted and database values.
 *
 * @package SeoMila
 */

namespace SeoMila\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Safely converts untrusted or mixed values into typed scalars and lists.
 */
final class Value {

	/**
	 * Convert a value to a string.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback for non-scalar values.
	 * @return string
	 */
	public static function string( $value, string $fallback = '' ): string {
		return is_scalar( $value ) ? (string) $value : $fallback;
	}

	/**
	 * Convert a value to an integer.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $fallback Fallback for non-numeric values.
	 * @return int
	 */
	public static function int( $value, int $fallback = 0 ): int {
		if ( is_int( $value ) ) {
			return $value;
		}

		if ( is_float( $value ) ) {
			return (int) $value;
		}

		if ( is_string( $value ) && is_numeric( $value ) ) {
			return (int) $value;
		}

		if ( is_bool( $value ) ) {
			return $value ? 1 : 0;
		}

		return $fallback;
	}

	/**
	 * Convert a value to a non-negative integer.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function absint( $value ): int {
		return abs( self::int( $value ) );
	}

	/**
	 * Convert a value to a boolean using common form encodings.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function bool( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			return 0.0 !== (float) $value;
		}

		if ( is_string( $value ) ) {
			return in_array( strtolower( trim( $value ) ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return false;
	}

	/**
	 * Convert a value to a list of strings.
	 *
	 * @param mixed $value Raw value.
	 * @return array<int, string>
	 */
	public static function strings( $value ): array {
		if ( ! is_array( $value ) ) {
			return is_scalar( $value ) ? array( (string) $value ) : array();
		}

		$out = array();

		foreach ( $value as $item ) {
			if ( is_scalar( $item ) ) {
				$out[] = (string) $item;
			}
		}

		return $out;
	}

	/**
	 * Convert a value to a list of associative rows.
	 *
	 * @param mixed $value Raw value.
	 * @return array<int, array<mixed>>
	 */
	public static function rows( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $row ) {
			if ( is_array( $row ) ) {
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * Convert a value to an associative array with string keys.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, mixed>
	 */
	public static function map( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $key => $item ) {
			$out[ (string) $key ] = $item;
		}

		return $out;
	}

	/**
	 * Convert a value to an associative array of strings.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, string>
	 */
	public static function stringMap( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $key => $item ) {
			$out[ (string) $key ] = self::string( $item );
		}

		return $out;
	}

	/**
	 * Convert a value to a list of associative rows of strings.
	 *
	 * @param mixed $value Raw value.
	 * @return array<int, array<string, string>>
	 */
	public static function stringRows( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();

		foreach ( $value as $row ) {
			if ( is_array( $row ) ) {
				$out[] = self::stringMap( $row );
			}
		}

		return $out;
	}
}
