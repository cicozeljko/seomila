<?php
/**
 * REST controller for SeoMila settings.
 *
 * @package SeoMila
 */

namespace SeoMila\Rest;

use SeoMila\Core\Loader;
use SeoMila\Core\Settings;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Handles permission-protected settings reads and saves for the admin app.
 */
final class SettingsController {

	/**
	 * REST namespace shared by SeoMila endpoints.
	 */
	public const REST_NAMESPACE = 'seomila/v1';

	/**
	 * Route for reading core settings.
	 */
	public const ROUTE_SETTINGS = '/settings';

	/**
	 * Route for saving core settings.
	 */
	public const ROUTE_CORE = '/settings/core';

	/**
	 * Queue REST route registration.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'rest_api_init', array( $this, 'registerRoutes' ) );
	}

	/**
	 * Register the settings routes.
	 *
	 * @return void
	 */
	public function registerRoutes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::ROUTE_SETTINGS,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getSettings' ),
					'permission_callback' => array( $this, 'canManage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			self::ROUTE_CORE,
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'saveCore' ),
					'permission_callback' => array( $this, 'canManage' ),
				),
			)
		);
	}

	/**
	 * Whether the current user may manage SeoMila settings.
	 *
	 * @return bool
	 */
	public function canManage(): bool {
		return Permissions::canManageSettings();
	}

	/**
	 * Return the merged settings for the current installation.
	 *
	 * @return \WP_REST_Response
	 */
	public function getSettings(): \WP_REST_Response {
		return rest_ensure_response( array( 'settings' => Settings::all() ) );
	}

	/**
	 * Validate and persist a partial settings update.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function saveCore( $request ) {
		try {
			$saved = Settings::save( $this->jsonInput( $request ) );

			return rest_ensure_response(
				array(
					'settings' => $saved,
					'message'  => __( 'Settings saved.', 'seomila' ),
				)
			);
		} catch ( \Throwable $e ) {
			unset( $e );

			return new \WP_Error(
				'seomila_settings_save_failed',
				__( 'Something went wrong. Please try again.', 'seomila' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Read the JSON body as an array.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	private function jsonInput( $request ): array {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		return \SeoMila\Core\Value::map( is_array( $params ) ? $params : array() );
	}
}
