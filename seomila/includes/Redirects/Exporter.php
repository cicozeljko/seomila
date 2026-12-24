<?php
/**
 * Redirect rule export.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Builds CSV and JSON export files from stored rules.
 */
final class Exporter {

	/**
	 * CSV column order.
	 */
	public const COLUMNS = array(
		'source_path',
		'match_type',
		'target_url',
		'status_code',
		'query_mode',
		'append_path',
		'is_external',
		'is_active',
		'note',
		'starts_at',
		'ends_at',
		'query_match',
		'source_query',
	);

	/**
	 * Build a CSV document.
	 *
	 * @param array<int, array<string, mixed>> $rules Stored rules.
	 * @return string
	 */
	public static function toCsv( array $rules ): string {
		$stream = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- In-memory stream for CSV export.

		if ( false === $stream ) {
			return '';
		}

		fputcsv( $stream, self::COLUMNS, ',', '"', '' );

		foreach ( $rules as $rule ) {
			$row = array(
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['source_path'] ?? '' ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['match_type'] ?? 'exact' ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['target_url'] ?? '' ) ) ),
				\SeoMila\Core\Value::string( \SeoMila\Core\Value::int( ( $rule['status_code'] ?? 301 ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['query_mode'] ?? 'preserve' ) ) ),
				empty( $rule['append_path'] ) ? '0' : '1',
				empty( $rule['is_external'] ) ? '0' : '1',
				empty( $rule['is_active'] ) ? '0' : '1',
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['note'] ?? '' ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['starts_at'] ?? '' ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['ends_at'] ?? '' ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['query_match'] ?? 'any' ) ) ),
				self::safeCell( \SeoMila\Core\Value::string( ( $rule['source_query'] ?? '' ) ) ),
			);

			fputcsv( $stream, $row, ',', '"', '' );
		}

		rewind( $stream );
		$csv = stream_get_contents( $stream );
		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.

		return is_string( $csv ) ? $csv : '';
	}

	/**
	 * Build a JSON document.
	 *
	 * @param array<int, array<string, mixed>> $rules Stored rules.
	 * @return string
	 */
	public static function toJson( array $rules ): string {
		$exported = array();

		foreach ( $rules as $rule ) {
			$row = array();

			foreach ( self::COLUMNS as $column ) {
				if ( in_array( $column, array( 'append_path', 'is_external', 'is_active' ), true ) ) {
					$row[ $column ] = empty( $rule[ $column ] ) ? 0 : 1;
				} elseif ( 'status_code' === $column ) {
					$row[ $column ] = \SeoMila\Core\Value::int( ( $rule[ $column ] ?? 301 ) );
				} else {
					$row[ $column ] = \SeoMila\Core\Value::string( ( $rule[ $column ] ?? '' ) );
				}
			}

			$exported[] = $row;
		}

		$json = wp_json_encode(
			array(
				'version'     => 1,
				'exported_at' => gmdate( 'c' ),
				'rules'       => $exported,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);

		return is_string( $json ) ? $json : '';
	}

	/**
	 * Download filename for an export format.
	 *
	 * @param string $format csv or json.
	 * @return string
	 */
	public static function filename( string $format ): string {
		return 'seomila-redirects-' . gmdate( 'Ymd-His' ) . ( 'json' === $format ? '.json' : '.csv' );
	}

	/**
	 * Prevent spreadsheet formula execution when a cell starts with a formula marker.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function safeCell( string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		return in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ? "'" . $value : $value;
	}
}
