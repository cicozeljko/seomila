<?php
/**
 * Redirect rule import.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Parses CSV/JSON rule files, builds a validated preview and applies it.
 */
final class Importer {

	/**
	 * Maximum import file size in bytes.
	 */
	public const MAX_BYTES = 1048576;

	/**
	 * Maximum number of rows in one import.
	 */
	public const MAX_ROWS = 1000;

	/**
	 * Parse an uploaded CSV or JSON document into raw rows.
	 *
	 * @param string $content File contents.
	 * @param string $format  csv or json.
	 * @return array<int, array{row: int, data: array<string, string>}>|\WP_Error
	 */
	public static function parse( string $content, string $format ) {
		if ( strlen( $content ) > self::MAX_BYTES ) {
			return new \WP_Error( 'seomila_redirect_import_size', __( 'The import file is too large. The maximum size is 1 MB.', 'seomila' ) );
		}

		$content = \SeoMila\Core\Value::string( preg_replace( '/^\xEF\xBB\xBF/', '', $content ) );

		if ( '' === trim( $content ) ) {
			return new \WP_Error( 'seomila_redirect_import_empty', __( 'The import file is empty.', 'seomila' ) );
		}

		if ( 'csv' === $format ) {
			return self::parseCsv( $content );
		}

		if ( 'json' === $format ) {
			return self::parseJson( $content );
		}

		return new \WP_Error( 'seomila_redirect_import_format', __( 'Choose CSV or JSON as the import format.', 'seomila' ) );
	}

	/**
	 * Build a validated preview against the current database rules.
	 *
	 * @param array<int, array{row: int, data: array<string, string>}> $parsed         Parsed rows.
	 * @param RedirectRepository                                       $repository     Rule repository.
	 * @param bool                                                     $update_existing Update rules whose source and match type already exist.
	 * @return array{items: array<int, array<string, mixed>>, counts: array<string, int>, issues: array<int, array{row: int, source: string, message: string}>}
	 */
	public static function preview( array $parsed, RedirectRepository $repository, bool $update_existing ): array {
		$items        = array();
		$issues       = array();
		$counts       = array(
			'create'  => 0,
			'update'  => 0,
			'skip'    => 0,
			'error'   => 0,
			'warning' => 0,
			'total'   => 0,
		);
		$seen         = array();
		$active_rules = $repository->allActive();

		foreach ( $parsed as $parsed_row ) {
			++$counts['total'];
			$row_number = \SeoMila\Core\Value::int( $parsed_row['row'] );
			$raw        = $parsed_row['data'];
			$source     = self::stringValue( $raw['source_path'] ?? '' );
			$result     = RuleValidator::validate( $raw, '', 'utc' );

			if ( ! $result['valid'] ) {
				$message = implode( ' ', array_values( $result['errors'] ) );
				$items[] = array(
					'row'         => $row_number,
					'source'      => $source,
					'action'      => 'error',
					'rule'        => null,
					'existing_id' => 0,
					'errors'      => array_values( $result['errors'] ),
					'warnings'    => array(),
				);
				++$counts['error'];
				$issues[] = array(
					'row'     => $row_number,
					'source'  => $source,
					'message' => $message,
				);
				continue;
			}

			$rule = $result['rule'];
			$key  = \SeoMila\Core\Value::string( ( $rule['match_type'] ?? '' ) ) . '|' . \SeoMila\Core\Value::string( ( $rule['source_hash'] ?? '' ) );

			if ( isset( $seen[ $key ] ) ) {
				$message = sprintf(
					/* translators: %d: earlier row number in the same file. */
					__( 'Duplicate source and match type in the import file (first seen on row %d).', 'seomila' ),
					$seen[ $key ]
				);
				$items[] = array(
					'row'         => $row_number,
					'source'      => \SeoMila\Core\Value::string( $rule['source_path'] ),
					'action'      => 'error',
					'rule'        => null,
					'existing_id' => 0,
					'errors'      => array( $message ),
					'warnings'    => array(),
				);
				++$counts['error'];
				$issues[] = array(
					'row'     => $row_number,
					'source'  => \SeoMila\Core\Value::string( $rule['source_path'] ),
					'message' => $message,
				);
				continue;
			}

			$seen[ $key ] = $row_number;
			$existing     = $repository->findBySource( \SeoMila\Core\Value::string( $rule['match_type'] ), \SeoMila\Core\Value::string( $rule['source_hash'] ) );
			$existing_id  = null !== $existing ? \SeoMila\Core\Value::int( $existing['id'] ) : 0;
			$action       = 'create';

			if ( $existing_id > 0 ) {
				$action = $update_existing ? 'update' : 'skip';
			}

			$warnings = array();

			if ( 'skip' !== $action ) {
				$diagnostics = RuleDiagnostics::analyze( $rule, $active_rules, $existing_id, ! empty( $rule['is_active'] ), false );

				if ( $diagnostics['loop'] ) {
					$message = __( 'The rule would create a redirect loop and was not imported.', 'seomila' );
					$items[] = array(
						'row'         => $row_number,
						'source'      => \SeoMila\Core\Value::string( $rule['source_path'] ),
						'action'      => 'error',
						'rule'        => null,
						'existing_id' => 0,
						'errors'      => array( $message ),
						'warnings'    => array(),
					);
					++$counts['error'];
					$issues[] = array(
						'row'     => $row_number,
						'source'  => \SeoMila\Core\Value::string( $rule['source_path'] ),
						'message' => $message,
					);
					continue;
				}

				$warnings = $diagnostics['warnings'];

				foreach ( $warnings as $warning ) {
					$issues[] = array(
						'row'     => $row_number,
						'source'  => \SeoMila\Core\Value::string( $rule['source_path'] ),
						'message' => $warning,
					);
				}
			}

			++$counts[ $action ];
			$counts['warning'] += count( $warnings );
			$items[]            = array(
				'row'         => $row_number,
				'source'      => \SeoMila\Core\Value::string( $rule['source_path'] ),
				'action'      => $action,
				'rule'        => $rule,
				'existing_id' => $existing_id,
				'errors'      => array(),
				'warnings'    => $warnings,
			);
		}

		return array(
			'items'  => $items,
			'counts' => $counts,
			'issues' => $issues,
		);
	}

	/**
	 * Apply a previewed import, rechecking loops against the live rule set.
	 *
	 * @param array<int, array<mixed>> $items      Preview items.
	 * @param RedirectRepository       $repository Rule repository.
	 * @param int                      $user_id    Importing user ID.
	 * @return array{created: int, updated: int, skipped: int, blocked: int}
	 */
	public static function apply( array $items, RedirectRepository $repository, int $user_id = 0 ): array {
		$counts       = array(
			'created' => 0,
			'updated' => 0,
			'skipped' => 0,
			'blocked' => 0,
		);
		$active_rules = $repository->allActive();

		foreach ( $items as $item ) {
			$action = \SeoMila\Core\Value::string( ( $item['action'] ?? 'error' ) );
			$rule   = isset( $item['rule'] ) && is_array( $item['rule'] ) ? $item['rule'] : null;

			if ( 'skip' === $action ) {
				++$counts['skipped'];
				continue;
			}

			if ( ! in_array( $action, array( 'create', 'update' ), true ) || null === $rule ) {
				continue;
			}

			$exclude_id = 'update' === $action ? \SeoMila\Core\Value::int( ( $item['existing_id'] ?? 0 ) ) : 0;

			if ( $exclude_id > 0 && null === $repository->find( $exclude_id ) ) {
				$action     = 'create';
				$exclude_id = 0;
			}

			$rule['origin']      = 'import';
			$rule['object_type'] = '';
			$rule['object_id']   = 0;

			$diagnostics = RuleDiagnostics::analyze( $rule, $active_rules, $exclude_id, ! empty( $rule['is_active'] ), false );

			if ( $diagnostics['loop'] ) {
				++$counts['blocked'];
				continue;
			}

			if ( 'update' === $action && $exclude_id > 0 ) {
				$saved = $repository->update( $exclude_id, $rule );

				if ( is_wp_error( $saved ) ) {
					++$counts['blocked'];
					continue;
				}

				++$counts['updated'];
				$saved_id = $exclude_id;
			} else {
				$saved = $repository->insert( $rule, $user_id );

				if ( is_wp_error( $saved ) ) {
					++$counts['blocked'];
					continue;
				}

				++$counts['created'];
				$saved_id = \SeoMila\Core\Value::int( $saved );
			}

			$new_active = array();

			foreach ( $active_rules as $active_rule ) {
				if ( \SeoMila\Core\Value::int( ( $active_rule['id'] ?? 0 ) ) !== $saved_id ) {
					$new_active[] = $active_rule;
				}
			}

			if ( ! empty( $rule['is_active'] ) ) {
				$rule['id']        = $saved_id;
				$rule['is_active'] = 1;
				$new_active[]      = $rule;
			}

			$active_rules = $new_active;
		}

		return $counts;
	}

	/**
	 * Parse CSV content.
	 *
	 * @param string $content CSV content.
	 * @return array<int, array{row: int, data: array<string, string>}>|\WP_Error
	 */
	private static function parseCsv( string $content ) {
		$delimiter = self::detectDelimiter( $content );
		$stream    = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- In-memory stream for CSV parsing.

		if ( false === $stream ) {
			return new \WP_Error( 'seomila_redirect_import_csv', __( 'The CSV file could not be read.', 'seomila' ) );
		}

		fwrite( $stream, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- In-memory stream.
		rewind( $stream );

		$header = null;
		$rows   = array();
		$line   = 0;

		// phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition, WordPress.WP.AlternativeFunctions.file_system_operations_fgetcsv -- Assignment in the condition is the documented fgetcsv() loop pattern; in-memory stream.
		while ( false !== ( $cells = fgetcsv( $stream, 0, $delimiter, '"', '' ) ) ) {
			++$line;

			if ( array( null ) === $cells || ( 1 === count( $cells ) && '' === trim( \SeoMila\Core\Value::string( ( $cells[0] ?? '' ) ) ) ) ) {
				continue;
			}

			if ( null === $header ) {
				$header = array_map( 'strtolower', array_map( 'trim', array_map( 'strval', $cells ) ) );

				if ( array() === array_filter( $header ) || count( array_unique( $header ) ) !== count( $header ) ) {
					fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.

					return new \WP_Error( 'seomila_redirect_import_header', __( 'The CSV header row is empty or contains duplicate column names.', 'seomila' ) );
				}

				if ( ! in_array( 'source_path', $header, true ) || ! in_array( 'target_url', $header, true ) || ! in_array( 'status_code', $header, true ) ) {
					fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.

					return new \WP_Error( 'seomila_redirect_import_header', __( 'The CSV header must contain at least source_path, target_url and status_code columns.', 'seomila' ) );
				}

				continue;
			}

			$data = array();

			foreach ( $header as $index => $column ) {
				$value           = isset( $cells[ $index ] ) ? \SeoMila\Core\Value::string( $cells[ $index ] ) : '';
				$data[ $column ] = trim( $value );
			}

			$rows[] = array(
				'row'  => $line,
				'data' => $data,
			);

			if ( count( $rows ) > self::MAX_ROWS ) {
				fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.

				return new \WP_Error( 'seomila_redirect_import_rows', __( 'The import file contains too many rows. The maximum is 1000.', 'seomila' ) );
			}
		}

		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.

		if ( null === $header || array() === $rows ) {
			return new \WP_Error( 'seomila_redirect_import_empty', __( 'The import file does not contain any redirect rows.', 'seomila' ) );
		}

		return $rows;
	}

	/**
	 * Parse JSON content.
	 *
	 * @param string $content JSON content.
	 * @return array<int, array{row: int, data: array<string, string>}>|\WP_Error
	 */
	private static function parseJson( string $content ) {
		$decoded = json_decode( $content, true );

		if ( ! is_array( $decoded ) ) {
			return new \WP_Error( 'seomila_redirect_import_json', __( 'The file is not valid JSON.', 'seomila' ) );
		}

		$list = $decoded;

		if ( array_key_exists( 'rules', $decoded ) ) {
			$list = $decoded['rules'];
		}

		if ( ! is_array( $list ) || array() === $list ) {
			return new \WP_Error( 'seomila_redirect_import_empty', __( 'The JSON file does not contain any redirect rules.', 'seomila' ) );
		}

		if ( count( $list ) > self::MAX_ROWS ) {
			return new \WP_Error( 'seomila_redirect_import_rows', __( 'The import file contains too many rows. The maximum is 1000.', 'seomila' ) );
		}

		$rows = array();
		$line = 0;

		foreach ( $list as $entry ) {
			++$line;
			$data = array();

			if ( is_array( $entry ) ) {
				foreach ( $entry as $key => $value ) {
					if ( is_string( $key ) && is_scalar( $value ) ) {
						$data[ strtolower( trim( $key ) ) ] = is_bool( $value ) ? ( $value ? '1' : '0' ) : trim( \SeoMila\Core\Value::string( $value ) );
					}
				}
			}

			$rows[] = array(
				'row'  => $line,
				'data' => $data,
			);
		}

		return $rows;
	}

	/**
	 * Detect comma or semicolon CSV delimiter from the first line.
	 *
	 * @param string $content CSV content.
	 * @return string
	 */
	private static function detectDelimiter( string $content ): string {
		$first = strtok( $content, "\r\n" );
		$first = is_string( $first ) ? $first : '';

		return substr_count( $first, ';' ) > substr_count( $first, ',' ) ? ';' : ',';
	}

	/**
	 * Convert a raw import value to a trimmed string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function stringValue( $value ): string {
		return is_scalar( $value ) ? trim( \SeoMila\Core\Value::string( $value ) ) : '';
	}
}
