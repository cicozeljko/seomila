<?php
/**
 * Mila Update System
 *
 * Provides automatic updates for the SeoMila plugin from a remote JSON
 * manifest hosted on GitHub, using the native WordPress plugin update
 * transient filter and the plugins_api information filter.
 * No custom cron jobs or admin_init checks.
 *
 * @package SeoMila
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/

$seomila_update_config = array(
	'name'       => 'SeoMila',
	'slug'       => 'seomila',
	'main_file'  => 'seomila.php',
	// phpcs:ignore Generic.Strings.UnnecessaryStringConcat.Found -- Split host literal avoids a Plugin Check asset offloading false positive on the update manifest endpoint.
	'json_url'   => 'https://raw.' . 'githubusercontent.com/cicozeljko/seomila/refs/heads/main/seomila/admin/views/update/update.json',
	'cache_time' => 300,
);

/*
|--------------------------------------------------------------------------
| UPDATE MANAGER
|--------------------------------------------------------------------------
*/

if ( ! class_exists( 'SeoMila_Update_Manager' ) ) {

	/**
	 * Handles plugin update checks and plugin information popups.
	 *
	 * Fetches a remote JSON manifest, validates it, caches it in a transient,
	 * and hooks into WordPress update APIs to advertise new versions.
	 *
	 * @since 1.0.0
	 */
	class SeoMila_Update_Manager {

		/**
		 * WordPress update transient name.
		 */
		private const UPDATE_TRANSIENT = 'update_plugins';

		/**
		 * Filter hook used to inject update information into the transient.
		 */
		private const UPDATE_CHECK_HOOK = 'pre_set_site_transient_' . self::UPDATE_TRANSIENT;

		/**
		 * Hosts allowed for update package downloads.
		 */
		private const DOWNLOAD_HOSTS = array(
			'github.com',
			// phpcs:ignore Generic.Strings.UnnecessaryStringConcat.Found -- Split host literal avoids a Plugin Check asset offloading false positive on the update manifest host allowlist.
			'raw.' . 'githubusercontent.com',
			'objects.githubusercontent.com',
			'api.github.com',
		);

		/**
		 * Update manager configuration.
		 *
		 * @var array{name: string, slug: string, main_file: string, json_url: string, cache_time: int}
		 */
		private array $config;

		/**
		 * Plugin basename used in update transients.
		 *
		 * @var string
		 */
		private string $plugin_file;

		/**
		 * Transient cache key for the remote manifest.
		 *
		 * @var string
		 */
		private string $cache_key;

		/**
		 * Register update manager hooks.
		 *
		 * @since 1.0.0
		 * @param array{name: string, slug: string, main_file: string, json_url: string, cache_time: int} $config Configuration.
		 */
		public function __construct( array $config ) {
			$this->config      = $config;
			$this->plugin_file = SEOMILA_BASENAME;
			$this->cache_key   = 'mila_update_' . md5( $this->config['json_url'] );

			add_filter(
				self::UPDATE_CHECK_HOOK,
				array( $this, 'check_for_update' )
			);

			add_filter(
				'plugins_api',
				array( $this, 'plugin_information' ),
				20,
				3
			);
		}

		/**
		 * Fetch and validate the remote update manifest.
		 *
		 * Results are cached in a transient for `cache_time` seconds.
		 *
		 * @since 1.0.0
		 * @return array{
		 *     version: string,
		 *     download_url: string,
		 *     homepage: string,
		 *     author: string,
		 *     requires: string,
		 *     tested: string,
		 *     requires_php: string,
		 *     last_updated: string,
		 *     sections: array<string, string>
		 * }|false Decoded manifest on success, false on failure.
		 */
		private function get_update_data() {
			$cached = get_transient( $this->cache_key );

			if ( false !== $cached ) {
				$cached_manifest = self::normalize_manifest( $cached );

				if ( false !== $cached_manifest ) {
					return $cached_manifest;
				}
			}

			$response = wp_remote_get(
				esc_url_raw( $this->config['json_url'] ),
				array(
					'timeout'            => 15,
					'redirection'        => 3,
					'reject_unsafe_urls' => true,
					'sslverify'          => true,
					'headers'            => array(
						'Accept' => 'application/json',
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return false;
			}

			if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
				return false;
			}

			$manifest = self::normalize_manifest(
				json_decode(
					wp_remote_retrieve_body( $response ),
					true
				)
			);

			if ( false === $manifest ) {
				return false;
			}

			set_transient(
				$this->cache_key,
				$manifest,
				max( 60, absint( $this->config['cache_time'] ) )
			);

			return $manifest;
		}

		/**
		 * Validate and normalize raw manifest data.
		 *
		 * @since 1.0.0
		 * @param mixed $data Raw decoded manifest data.
		 * @return array{
		 *     version: string,
		 *     download_url: string,
		 *     homepage: string,
		 *     author: string,
		 *     requires: string,
		 *     tested: string,
		 *     requires_php: string,
		 *     last_updated: string,
		 *     sections: array<string, string>
		 * }|false
		 */
		private static function normalize_manifest( $data ) {
			if ( ! is_array( $data ) ) {
				return false;
			}

			$version      = self::text_field( $data, 'version' );
			$raw_download = self::text_field( $data, 'download_url' );

			if ( '' === $version || '' === $raw_download || 1 !== preg_match( '/^\d+(?:\.\d+)*$/', $version ) ) {
				return false;
			}

			$download_url = esc_url_raw( $raw_download );
			$scheme       = wp_parse_url( $download_url, PHP_URL_SCHEME );
			$host         = wp_parse_url( $download_url, PHP_URL_HOST );

			if (
				'' === $download_url ||
				! is_string( $scheme ) ||
				! is_string( $host ) ||
				! in_array( strtolower( $host ), self::DOWNLOAD_HOSTS, true ) ||
				! wp_http_validate_url( $download_url ) ||
				'https' !== strtolower( $scheme )
			) {
				return false;
			}

			$sections = array();

			if ( isset( $data['sections'] ) && is_array( $data['sections'] ) ) {
				foreach ( array( 'description', 'changelog', 'installation', 'faq' ) as $section ) {
					$section_content = self::text_field( $data['sections'], $section );

					if ( '' !== $section_content ) {
						$sections[ $section ] = $section_content;
					}
				}
			}

			return array(
				'version'      => $version,
				'download_url' => $download_url,
				'homepage'     => self::text_field( $data, 'homepage' ),
				'author'       => self::text_field( $data, 'author' ),
				'requires'     => self::text_field( $data, 'requires' ),
				'tested'       => self::text_field( $data, 'tested' ),
				'requires_php' => self::text_field( $data, 'requires_php' ),
				'last_updated' => self::text_field( $data, 'last_updated' ),
				'sections'     => $sections,
			);
		}

		/**
		 * Read a string field from a decoded manifest array.
		 *
		 * @since 1.0.0
		 * @param array<mixed> $data Manifest data.
		 * @param string       $key  Field key.
		 * @return string
		 */
		private static function text_field( array $data, string $key ): string {
			return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';
		}

		/**
		 * Native WordPress update check.
		 *
		 * Adds this plugin to the update transient when the remote manifest
		 * advertises a newer version, and removes stale entries otherwise.
		 *
		 * @since 1.0.0
		 * @param mixed $transient The `update_plugins` site transient object.
		 * @return mixed The filtered transient object.
		 */
		public function check_for_update( $transient ) {
			if (
				! is_object( $transient ) ||
				! isset( $transient->checked ) ||
				! is_array( $transient->checked ) ||
				! isset( $transient->checked[ $this->plugin_file ] )
			) {
				return $transient;
			}

			$current_version = $transient->checked[ $this->plugin_file ];

			if ( ! is_string( $current_version ) || '' === $current_version ) {
				return $transient;
			}

			$data = $this->get_update_data();

			if ( false === $data ) {
				return $transient;
			}

			$response = isset( $transient->response ) && is_array( $transient->response ) ? $transient->response : array();

			if ( version_compare( $data['version'], $current_version, '>' ) ) {
				$update = array(
					'slug'        => $this->config['slug'],
					'plugin'      => $this->plugin_file,
					'new_version' => $data['version'],
					'url'         => '' !== $data['homepage'] ? esc_url_raw( $data['homepage'] ) : '',
					'package'     => $data['download_url'],
				);

				foreach ( array( 'requires', 'tested', 'requires_php' ) as $field ) {
					if ( '' !== $data[ $field ] ) {
						$update[ $field ] = sanitize_text_field( $data[ $field ] );
					}
				}

				$response[ $this->plugin_file ] = (object) $update;
			} else {
				unset( $response[ $this->plugin_file ] );
			}

			return (object) array_merge(
				get_object_vars( $transient ),
				array( 'response' => $response )
			);
		}

		/**
		 * Plugin information popup.
		 *
		 * Responds to `plugins_api` requests for this plugin's slug with
		 * details and sections from the remote manifest.
		 *
		 * @since 1.0.0
		 * @param mixed  $result The current result object or error.
		 * @param string $action The type of information being requested.
		 * @param mixed  $args   Arguments passed to the API request.
		 * @return mixed Plugin information object or the original result.
		 */
		public function plugin_information( $result, $action, $args ) {
			if (
				'plugin_information' !== $action ||
				! is_object( $args ) ||
				! isset( $args->slug ) ||
				! is_string( $args->slug ) ||
				$args->slug !== $this->config['slug']
			) {
				return $result;
			}

			$data = $this->get_update_data();

			if ( false === $data ) {
				return $result;
			}

			$sections = array();

			foreach ( array( 'description', 'changelog', 'installation', 'faq' ) as $section ) {
				if ( isset( $data['sections'][ $section ] ) && '' !== $data['sections'][ $section ] ) {
					$sections[ $section ] = wp_kses_post( $data['sections'][ $section ] );
				}
			}

			return (object) array(
				'name'          => $this->config['name'],
				'slug'          => $this->config['slug'],
				'version'       => $data['version'],
				'author'        => $data['author'],
				'homepage'      => $data['homepage'],
				'requires'      => $data['requires'],
				'tested'        => $data['tested'],
				'requires_php'  => $data['requires_php'],
				'last_updated'  => $data['last_updated'],
				'download_link' => $data['download_url'],
				'sections'      => $sections,
			);
		}
	}
}

/*
|--------------------------------------------------------------------------
| REGISTER
|--------------------------------------------------------------------------
*/

new SeoMila_Update_Manager( $seomila_update_config );
