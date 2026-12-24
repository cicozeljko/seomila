<?php
/**
 * Daily cleanup of the 404 log.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Schedules and runs WP-Cron retention cleanup for the 404 log.
 */
final class LogCleanup {

	/**
	 * WP-Cron hook name.
	 */
	public const HOOK = 'seomila_redirects_cleanup_404';

	/**
	 * Ensure the daily cleanup event exists only while logging is enabled.
	 *
	 * @return void
	 */
	public static function syncSchedule(): void {
		if ( RedirectSettings::isLoggingEnabled() && LogRepository::tableExists() ) {
			if ( ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
			}

			return;
		}

		self::unschedule();
	}

	/**
	 * Remove the scheduled cleanup event.
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Cron callback: apply retention days and maximum row count.
	 *
	 * @return void
	 */
	public static function run(): void {
		if ( ! RedirectSettings::isLoggingEnabled() || ! LogRepository::tableExists() ) {
			self::unschedule();
			return;
		}

		$days = max( 1, \SeoMila\Core\Value::int( RedirectSettings::get( 'log_retention_days', RedirectSettings::DEFAULT_RETENTION_DAYS ) ) );
		$rows = max( 1, \SeoMila\Core\Value::int( RedirectSettings::get( 'log_max_rows', RedirectSettings::DEFAULT_MAX_ROWS ) ) );

		( new LogRepository() )->cleanup( $days, $rows );

		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}
}
