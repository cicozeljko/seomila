<?php
/**
 * Settings repository.
 *
 * @package SeoMila
 */

namespace SeoMila\Core;

use SeoMila\Security\Validation;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and stores the single SeoMila option.
 */
final class Settings {

	/**
	 * Option name.
	 */
	public const OPTION = 'seomila_settings';

	/**
	 * Settings API option group.
	 */
	public const GROUP = 'seomila';

	/**
	 * Memoised merged settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Default values.
	 *
	 * `output_mode` defaults to `compatibility` because the active theme of the
	 * installation prints its own description, Open Graph, Twitter and JSON-LD
	 * output. Shipping `active` as the default would duplicate every tag.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'version'                     => SEOMILA_VERSION,
			'output_mode'                 => 'compatibility',
			'site_name'                   => '',
			'title_template'              => '{title} {separator} {site_name}',
			'description_template'        => '',
			'separator'                   => '-',
			'enabled_post_types'          => array( 'post', 'page' ),
			'default_social_image'        => 0,
			'identity_type'               => 'organization',
			'organization_name'           => '',
			'organization_type'           => 'Organization',
			'organization_logo'           => 0,
			'organization_url'            => '',
			'person_name'                 => '',
			'person_url'                  => '',
			'person_job_title'            => '',
			'schema_organization'         => true,
			'schema_website'              => true,
			'schema_article'              => true,
			'schema_breadcrumb'           => true,
			'sitemap_post_types'          => array( 'post', 'page' ),
			'sitemap_respect_noindex'     => true,
			'preserve_data_on_uninstall'  => true,
			'setup_completed'             => true,
			'setup_step'                  => 0,
			'setup_redirect'              => false,
			'site_verification_google'    => '',
			'site_verification_bing'      => '',
			'site_verification_baidu'     => '',
			'site_verification_yandex'    => '',
			'site_verification_ahrefs'    => '',
			'site_verification_pinterest' => '',
		);
	}

	/**
	 * All settings, defaults merged with stored values.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, array() );

			self::$cache = array_merge( self::defaults(), Value::map( $stored ) );
		}

		return self::$cache;
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Returned when the key does not exist.
	 * @return mixed
	 */
	public static function get( string $key, $fallback = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Settings API sanitize callback.
	 *
	 * Each settings page submits only its own fields, so the validated subset is
	 * merged over the stored values instead of replacing the whole option.
	 *
	 * @param mixed $input Raw submitted values.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$current = self::all();

		if ( ! is_array( $input ) ) {
			return $current;
		}

		$merged      = array_merge( $current, Validation::filter( Value::map( $input ) ) );
		self::$cache = $merged;

		return $merged;
	}

	/**
	 * Persist a validated partial settings update.
	 *
	 * Only keys accepted by Validation::filter() are stored; other current
	 * values (including setup state) are preserved by Settings::sanitize().
	 *
	 * @param array<string, mixed> $input Raw submitted values.
	 * @return array<string, mixed>
	 */
	public static function save( array $input ): array {
		$merged = self::sanitize( $input );

		update_option( self::OPTION, $merged, true );

		return $merged;
	}

	/**
	 * Persist setup wizard state without exposing arbitrary option keys.
	 *
	 * @param array{setup_completed?: bool, setup_step?: int, setup_redirect?: bool} $state State values.
	 * @return void
	 */
	public static function setState( array $state ): void {
		$current = self::all();

		if ( array_key_exists( 'setup_completed', $state ) ) {
			$current['setup_completed'] = (bool) $state['setup_completed'];
		}

		if ( array_key_exists( 'setup_step', $state ) ) {
			$current['setup_step'] = max( 0, (int) $state['setup_step'] );
		}

		if ( array_key_exists( 'setup_redirect', $state ) ) {
			$current['setup_redirect'] = (bool) $state['setup_redirect'];
		}

		self::$cache = $current;

		update_option( self::OPTION, $current, true );
	}

	/**
	 * Upgrade the stored option version without changing existing values.
	 *
	 * Runs on every request but writes only when the stored version differs
	 * from the current plugin version. Safe to run repeatedly.
	 *
	 * @return void
	 */
	public static function upgrade(): void {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		if ( isset( $stored['version'] ) && SEOMILA_VERSION === $stored['version'] ) {
			return;
		}

		$merged            = array_merge( self::defaults(), Value::map( $stored ) );
		$merged['version'] = SEOMILA_VERSION;
		self::$cache       = $merged;

		update_option( self::OPTION, $merged, true );
	}

	/**
	 * Install defaults on activation without overwriting existing values.
	 *
	 * @return void
	 */
	public static function install(): void {
		$stored   = get_option( self::OPTION, false );
		$is_fresh = false === $stored || ! is_array( $stored ) || array() === $stored;
		$stored   = is_array( $stored ) ? $stored : array();

		$merged            = array_merge( self::defaults(), Value::map( $stored ) );
		$merged['version'] = SEOMILA_VERSION;

		if ( $is_fresh ) {
			$merged['setup_completed'] = false;
			$merged['setup_step']      = 1;
			$merged['setup_redirect']  = ! ( defined( 'WP_CLI' ) && WP_CLI );
		}

		self::$cache = $merged;

		update_option( self::OPTION, $merged, true );
	}
}
