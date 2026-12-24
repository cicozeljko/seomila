<?php
/**
 * Admin assets.
 *
 * @package SeoMila
 */

namespace SeoMila\Admin;

use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Conditional admin asset loading.
 */
final class Assets {

	/**
	 * Cached asset version.
	 *
	 * @var string
	 */
	private static $version = '';

	/**
	 * Cache-busting version for the admin assets.
	 *
	 * @return string
	 */
	public static function version(): string {
		if ( '' === self::$version ) {
			$mtime = 0;

			foreach ( array( 'admin/js/admin.js', 'admin/css/admin.css' ) as $relative ) {
				$file = SEOMILA_DIR . $relative;

				if ( is_readable( $file ) ) {
					$mtime = max( $mtime, (int) filemtime( $file ) );
				}
			}

			self::$version = SEOMILA_VERSION . ( $mtime > 0 ? '.' . $mtime : '' );
		}

		return self::$version;
	}

	/**
	 * Enqueue the admin bundle, but only on SeoMila screens.
	 *
	 * @param string   $hook_suffix Current admin page.
	 * @param string[] $screens     Hook suffixes that belong to SeoMila.
	 * @return void
	 */
	public static function enqueue( string $hook_suffix, array $screens ): void {
		if ( ! in_array( $hook_suffix, $screens, true ) ) {
			return;
		}

		if ( ! Permissions::canManageSettings() ) {
			return;
		}

		// The media library is needed only on the screens with an image picker.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( SettingsPages::PAGE_SOCIAL_SCHEMA === $page ) {
			wp_enqueue_media();
		}

		wp_enqueue_style(
			'seomila-admin',
			SEOMILA_URL . 'admin/css/admin.css',
			array(),
			self::version()
		);

		// The admin script is only needed on screens with copy controls, media
		// pickers or settings forms that guard against double submission.
		$script_screens = array(
			Admin::MENU,
			SettingsPages::PAGE_CONTENT_SEO,
			SettingsPages::PAGE_SOCIAL_SCHEMA,
			SettingsPages::PAGE_SETTINGS,
		);

		if ( in_array( $page, $script_screens, true ) ) {
			self::enqueueAdminScript();
		}
	}

	/**
	 * Enqueue the shared admin stylesheet, script and localized strings.
	 *
	 * Callers are responsible for the screen and capability checks.
	 *
	 * @return void
	 */
	public static function enqueueAdminBundle(): void {
		wp_enqueue_style(
			'seomila-admin',
			SEOMILA_URL . 'admin/css/admin.css',
			array(),
			self::version()
		);

		self::enqueueAdminScript();
	}

	/**
	 * Enqueue the shared admin script and its localized strings.
	 *
	 * @return void
	 */
	public static function enqueueAdminScript(): void {
		if ( wp_script_is( 'seomila-admin', 'enqueued' ) ) {
			return;
		}

		wp_enqueue_script(
			'seomila-admin',
			SEOMILA_URL . 'admin/js/admin.js',
			array(),
			self::version(),
			true
		);

		wp_localize_script(
			'seomila-admin',
			'seomilaAdmin',
			array(
				'copied'        => __( 'Copied to clipboard.', 'seomila' ),
				'copyFailed'    => __( 'Copy failed. Select the URL and copy it manually.', 'seomila' ),
				'mediaTitle'    => __( 'Select image', 'seomila' ),
				'mediaButton'   => __( 'Use this image', 'seomila' ),
				'mediaNoImage'  => __( 'No image selected', 'seomila' ),
				'restUrl'       => esc_url_raw( rest_url( \SeoMila\Rest\SettingsController::REST_NAMESPACE ) ),
				'nonce'         => wp_create_nonce( 'wp_rest' ),
				'saving'        => __( 'Saving…', 'seomila' ),
				'saved'         => __( 'Settings saved.', 'seomila' ),
				'unknownError'  => __( 'Something went wrong. Please try again.', 'seomila' ),
				'networkError'  => __( 'Network request failed. Check your connection and try again.', 'seomila' ),
				/* translators: %s: HTTP status code. */
				'requestFailed' => __( 'Request failed (%s).', 'seomila' ),
				'close'         => __( 'Close', 'seomila' ),
			)
		);
	}
}
