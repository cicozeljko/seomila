<?php
/**
 * Redirect rule input validation.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Validates form and import input and produces a normalized rule array.
 */
final class RuleValidator {

	/**
	 * Supported match types.
	 */
	public const MATCH_TYPES = array( 'exact', 'prefix', 'regex' );

	/**
	 * Supported HTTP status codes.
	 */
	public const STATUS_CODES = array( 301, 302, 307, 308, 410, 451 );

	/**
	 * Status codes that do not use a destination URL.
	 */
	public const NO_TARGET_STATUSES = array( 410, 451 );

	/**
	 * Supported outgoing query string modes.
	 */
	public const QUERY_MODES = array( 'preserve', 'ignore' );

	/**
	 * Supported incoming query matching modes.
	 */
	public const QUERY_MATCH_MODES = array( 'any', 'exact', 'contains' );

	/**
	 * Maximum regular expression pattern length.
	 */
	public const REGEX_MAX_LENGTH = 512;

	/**
	 * Validate raw rule input.
	 *
	 * @param array<string, mixed> $input             Raw input.
	 * @param string               $home_url          Home URL. Defaults to the current site.
	 * @param string               $schedule_timezone Schedule input timezone: site or utc. Defaults to site (admin/CLI); imports pass utc.
	 * @return array{valid: bool, errors: array<string, string>, rule: array<string, mixed>}
	 */
	public static function validate( array $input, string $home_url = '', string $schedule_timezone = 'site' ): array {
		$errors = array();

		$match_type = self::stringValue( $input['match_type'] ?? 'exact' );

		if ( ! in_array( $match_type, self::MATCH_TYPES, true ) ) {
			$errors['match_type'] = __( 'Choose a supported match type.', 'seomila' );
			$match_type           = 'exact';
		}

		$status_raw = self::stringValue( $input['status_code'] ?? '301' );
		$status     = ctype_digit( $status_raw ) ? \SeoMila\Core\Value::int( $status_raw ) : 0;

		if ( ! in_array( $status, self::STATUS_CODES, true ) ) {
			$errors['status_code'] = __( 'Choose a supported HTTP status code.', 'seomila' );
			$status                = 301;
		}

		$query_mode = self::stringValue( $input['query_mode'] ?? 'preserve' );

		if ( ! in_array( $query_mode, self::QUERY_MODES, true ) ) {
			$errors['query_mode'] = __( 'Choose how query strings are handled.', 'seomila' );
			$query_mode           = 'preserve';
		}

		$query_match_raw = self::stringValue( $input['query_match'] ?? 'any' );
		$query_match_raw = '' === $query_match_raw ? 'any' : strtolower( $query_match_raw );
		$query_match     = 'any';

		if ( ! in_array( $query_match_raw, self::QUERY_MATCH_MODES, true ) ) {
			$errors['query_match'] = __( 'Choose how the incoming query string is matched.', 'seomila' );
		} else {
			$query_match = $query_match_raw;
		}

		$source_query_raw = self::stringValue( $input['source_query'] ?? '' );
		$source_query     = '';

		if ( 'any' === $query_match ) {
			if ( '' !== $source_query_raw && ! isset( $errors['query_match'] ) ) {
				$errors['source_query'] = __( 'Choose exact or contains to use a query string condition.', 'seomila' );
			}
		} else {
			$normalized_query = QueryCondition::normalize( $source_query_raw );

			if ( is_wp_error( $normalized_query ) ) {
				$errors['source_query'] = $normalized_query->get_error_message();
			} else {
				$source_query = $normalized_query;
			}
		}

		$source_raw  = self::stringValue( $input['source_path'] ?? '' );
		$source_path = '';
		$path_hash   = '';

		if ( 'regex' === $match_type ) {
			$pattern = self::normalizeRegexPattern( $source_raw );

			if ( is_wp_error( $pattern ) ) {
				$errors['source_path'] = $pattern->get_error_message();
			} else {
				$source_path = $pattern;
				$path_hash   = PathNormalizer::hash( 'regex:' . $source_path );
			}
		} else {
			$source = UrlValidator::normalizeSource( $source_raw, $home_url );

			if ( is_wp_error( $source ) ) {
				$errors['source_path'] = $source->get_error_message();
			} else {
				$source_path = $source;
				$path_hash   = PathNormalizer::hash( $source_path );
			}
		}

		$source_hash = $path_hash;

		if ( '' !== $path_hash && '' !== $source_query && in_array( $query_match, array( 'exact', 'contains' ), true ) ) {
			$source_hash = PathNormalizer::hash( $path_hash . '|' . $query_match . '|' . $source_query );
		}

		$target_url  = '';
		$is_external = false;
		$no_target   = self::isNoTargetStatus( $status );

		if ( ! $no_target ) {
			$target_raw = self::stringValue( $input['target_url'] ?? '' );
			$target     = UrlValidator::normalizeTarget( $target_raw, Sanitization::bool( $input['is_external'] ?? false ), $home_url );

			if ( is_wp_error( $target ) ) {
				$errors['target_url'] = $target->get_error_message();
			} else {
				$target_url  = $target['target_url'];
				$is_external = $target['is_external'];
			}
		}

		$use_utc   = 'utc' === $schedule_timezone;
		$starts_at = self::parseScheduleInput( $input['starts_at'] ?? '', 'starts_at', $errors, $use_utc );
		$ends_at   = self::parseScheduleInput( $input['ends_at'] ?? '', 'ends_at', $errors, $use_utc );

		if ( '' !== $starts_at && '' !== $ends_at && ! isset( $errors['starts_at'] ) && ! isset( $errors['ends_at'] ) && $starts_at >= $ends_at ) {
			$errors['ends_at'] = __( 'The end date must be after the start date.', 'seomila' );
		}

		$append_path = 'prefix' === $match_type && ! $no_target && Sanitization::bool( $input['append_path'] ?? false );
		$is_active   = Sanitization::bool( $input['is_active'] ?? true );
		$note        = Sanitization::text( $input['note'] ?? '', 255 );

		$rule = array(
			'source_path'  => $source_path,
			'source_hash'  => $source_hash,
			'path_hash'    => $path_hash,
			'match_type'   => $match_type,
			'source_query' => $source_query,
			'query_match'  => $query_match,
			'target_url'   => $target_url,
			'status_code'  => $status,
			'query_mode'   => $query_mode,
			'append_path'  => $append_path ? 1 : 0,
			'is_external'  => $is_external ? 1 : 0,
			'is_active'    => $is_active ? 1 : 0,
			'starts_at'    => $starts_at,
			'ends_at'      => $ends_at,
			'note'         => $note,
		);

		return array(
			'valid'  => array() === $errors,
			'errors' => $errors,
			'rule'   => $rule,
		);
	}

	/**
	 * Whether a status code responds without a destination URL.
	 *
	 * @param int $status HTTP status code.
	 * @return bool
	 */
	public static function isNoTargetStatus( int $status ): bool {
		return in_array( $status, self::NO_TARGET_STATUSES, true );
	}

	/**
	 * Validate and normalize a regular expression source pattern.
	 *
	 * Patterns are stored without delimiters and matched against the normalized
	 * site-relative path (with leading slash, without trailing slash) using full
	 * anchors.
	 *
	 * @param string $pattern Raw pattern.
	 * @return string|\WP_Error
	 */
	public static function normalizeRegexPattern( string $pattern ) {
		$pattern = trim( $pattern );

		if ( '' === $pattern ) {
			return new \WP_Error( 'seomila_redirect_regex_empty', __( 'Enter a regular expression pattern.', 'seomila' ) );
		}

		if ( mb_strlen( $pattern ) > self::REGEX_MAX_LENGTH ) {
			return new \WP_Error(
				'seomila_redirect_regex_length',
				sprintf(
					/* translators: %d: maximum number of characters. */
					__( 'The regular expression is too long. The maximum is %d characters.', 'seomila' ),
					self::REGEX_MAX_LENGTH
				)
			);
		}

		if ( str_contains( $pattern, '#' ) ) {
			return new \WP_Error( 'seomila_redirect_regex_delimiter', __( 'The regular expression cannot contain #. Use \x23 for a literal hash.', 'seomila' ) );
		}

		if ( 1 === preg_match( '/[\x00-\x1F\x7F]/', $pattern ) || 1 !== preg_match( '//u', $pattern ) ) {
			return new \WP_Error( 'seomila_redirect_regex_invalid', __( 'Enter a valid regular expression pattern.', 'seomila' ) );
		}

		$result = @preg_match( Matcher::compileRegex( $pattern ), '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid user-supplied patterns must produce a validation error instead of a warning.

		if ( false === $result ) {
			return new \WP_Error( 'seomila_redirect_regex_invalid', __( 'Enter a valid regular expression pattern.', 'seomila' ) );
		}

		return $pattern;
	}

	/**
	 * Current scheduling state of a rule.
	 *
	 * @param array<mixed> $rule Rule array.
	 * @param int          $now  Unix timestamp. Defaults to the current time.
	 * @return string One of inactive, scheduled, expired, active.
	 */
	public static function scheduleState( array $rule, int $now = 0 ): string {
		if ( empty( $rule['is_active'] ) ) {
			return 'inactive';
		}

		$now     = $now > 0 ? $now : time();
		$now_utc = gmdate( 'Y-m-d H:i:s', $now );
		$starts  = \SeoMila\Core\Value::string( ( $rule['starts_at'] ?? '' ) );
		$ends    = \SeoMila\Core\Value::string( ( $rule['ends_at'] ?? '' ) );

		if ( '' !== $starts && $starts > $now_utc ) {
			return 'scheduled';
		}

		if ( '' !== $ends && $ends < $now_utc ) {
			return 'expired';
		}

		return 'active';
	}

	/**
	 * Whether a rule is active and inside its schedule window.
	 *
	 * @param array<string, mixed> $rule Rule array.
	 * @param int                  $now  Unix timestamp. Defaults to the current time.
	 * @return bool
	 */
	public static function isEffective( array $rule, int $now = 0 ): bool {
		return 'active' === self::scheduleState( $rule, $now );
	}

	/**
	 * Format a stored UTC schedule datetime for a datetime-local input.
	 *
	 * @param string $utc Stored UTC datetime, or empty string.
	 * @return string
	 */
	public static function scheduleForInput( string $utc ): string {
		if ( '' === $utc ) {
			return '';
		}

		$formatted = get_date_from_gmt( $utc, 'Y-m-d\TH:i' );

		return is_string( $formatted ) ? $formatted : '';
	}

	/**
	 * Format a stored UTC schedule datetime for display in the site timezone.
	 *
	 * @param string $utc Stored UTC datetime, or empty string.
	 * @return string
	 */
	public static function scheduleForDisplay( string $utc ): string {
		if ( '' === $utc ) {
			return '';
		}

		$timestamp = strtotime( $utc . ' UTC' );

		if ( false === $timestamp ) {
			return $utc;
		}

		return \SeoMila\Core\Value::string( wp_date( 'Y-m-d H:i', $timestamp ) );
	}

	/**
	 * Parse a site-timezone schedule input into a UTC MySQL datetime.
	 *
	 * @param mixed                 $raw     Raw input value.
	 * @param string                $field   Field name for error reporting.
	 * @param array<string, string> $errors  Error map (updated by reference).
	 * @param bool                  $use_utc Whether the input is already UTC (imports) instead of site timezone.
	 * @return string UTC datetime or empty string.
	 */
	private static function parseScheduleInput( $raw, string $field, array &$errors, bool $use_utc = false ): string {
		$value = self::stringValue( $raw );

		if ( '' === $value ) {
			return '';
		}

		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2})?$/', $value ) ) {
			$errors[ $field ] = __( 'Enter a valid date and time, or leave the field empty.', 'seomila' );

			return '';
		}

		$normalized = str_replace( 'T', ' ', $value );

		if ( 16 === strlen( $normalized ) ) {
			$normalized .= ':00';
		}

		$timezone = $use_utc ? new \DateTimeZone( 'UTC' ) : wp_timezone();
		$date     = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $normalized, $timezone );
		$last_err = \DateTimeImmutable::getLastErrors();

		if ( ! $date instanceof \DateTimeImmutable || ( is_array( $last_err ) && ( $last_err['warning_count'] > 0 || $last_err['error_count'] > 0 ) ) || $date->format( 'Y-m-d H:i:s' ) !== $normalized ) {
			$errors[ $field ] = __( 'Enter a valid date and time, or leave the field empty.', 'seomila' );

			return '';
		}

		return $date->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Convert an input value to a trimmed scalar string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function stringValue( $value ): string {
		return is_scalar( $value ) ? trim( \SeoMila\Core\Value::string( $value ) ) : '';
	}
}
