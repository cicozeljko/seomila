<?php
/**
 * First-run setup wizard.
 *
 * @package SeoMila
 */

namespace SeoMila\Admin;

use SeoMila\AiSearch\AiSettings;
use SeoMila\AiSearch\Cache;
use SeoMila\Core\Loader;
use SeoMila\Core\Settings;
use SeoMila\Core\Value;
use SeoMila\Integrations\PluginCompatibility;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a three-step first-run setup wizard for fresh installations.
 */
final class Setup {

	/**
	 * Hidden admin page slug.
	 */
	public const PAGE = 'seomila-setup';

	/**
	 * Admin post action name.
	 */
	public const ACTION = 'seomila_setup_step';

	/**
	 * Number of wizard steps.
	 */
	public const STEP_COUNT = 3;

	/**
	 * Register hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'admin_menu', array( $this, 'registerPage' ), 13 );
		$loader->addAction( 'admin_init', array( $this, 'maybeRedirect' ), 1 );
		$loader->addAction( 'admin_enqueue_scripts', array( $this, 'enqueueAssets' ) );
		$loader->addAction( 'admin_post_' . self::ACTION, array( $this, 'handleStep' ) );
		$loader->addAction( 'admin_notices', array( $this, 'renderNotice' ) );
	}

	/**
	 * Register the hidden setup page.
	 *
	 * @return void
	 */
	public function registerPage(): void {
		add_submenu_page(
			'',
			__( 'Setup wizard', 'seomila' ),
			__( 'Setup wizard', 'seomila' ),
			Permissions::MANAGE_SETTINGS,
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Redirect a fresh installation to the setup wizard once.
	 *
	 * @return void
	 */
	public function maybeRedirect(): void {
		if ( ! Permissions::canManageSettings() ) {
			return;
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}

		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
			return;
		}

		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return;
		}

		if ( is_network_admin() ) {
			return;
		}

		if ( function_exists( 'is_plugin_active_for_network' ) && is_plugin_active_for_network( SEOMILA_BASENAME ) ) {
			return;
		}

		if ( (bool) Settings::get( 'setup_completed', true ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( self::PAGE === $page ) {
			if ( (bool) Settings::get( 'setup_redirect', false ) ) {
				Settings::setState( array( 'setup_redirect' => false ) );
			}

			return;
		}

		if ( ! (bool) Settings::get( 'setup_redirect', false ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only bulk activation guard; value is sanitized after conversion.
		if ( isset( $_REQUEST['activate-multi'] ) && 'true' === sanitize_text_field( Value::string( wp_unslash( $_REQUEST['activate-multi'] ) ) ) ) {
			return;
		}

		$should_redirect = (bool) apply_filters( 'seomila_should_redirect_after_activation', true );

		if ( ! $should_redirect ) {
			return;
		}

		Settings::setState( array( 'setup_redirect' => false ) );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Load the admin bundle and media library on the setup page.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return void
	 */
	public function enqueueAssets( string $hook_suffix ): void {
		unset( $hook_suffix );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( self::PAGE !== $page || ! Permissions::canManageSettings() ) {
			return;
		}

		wp_enqueue_media();
		Assets::enqueueAdminBundle();
	}

	/**
	 * Remind administrators to finish setup when they leave the wizard.
	 *
	 * @return void
	 */
	public function renderNotice(): void {
		if ( ! Permissions::canManageSettings() || (bool) Settings::get( 'setup_completed', true ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( self::PAGE === $page || 0 !== strpos( $page, 'seomila' ) ) {
			return;
		}

		$message = sprintf(
			/* translators: %s: Setup wizard link. */
			esc_html__( 'SeoMila setup is not finished yet. %s', 'seomila' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Setup wizard', 'seomila' ) . '</a>'
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Message is escaped above; wp_kses() allows only the setup link.
		echo '<div class="notice notice-info"><p>' . wp_kses( $message, array( 'a' => array( 'href' => array() ) ) ) . '</p></div>';
	}

	/**
	 * Render the setup wizard.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! Permissions::canManageSettings() ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'seomila' ) );
		}

		$settings = Settings::all();
		$step     = $this->currentStep( $settings );
		$data     = array(
			'step'        => $step,
			'settings'    => $settings,
			'providers'   => PluginCompatibility::providers(),
			'theme_meta'  => PluginCompatibility::themeOwnsMetaOutput(),
			'ai_settings' => AiSettings::all(),
			'ai_pages'    => get_posts(
				array(
					'numberposts' => 50,
					'post_type'   => 'page',
					'post_status' => 'publish',
					'orderby'     => 'title',
					'order'       => 'ASC',
				)
			),
		);

		include SEOMILA_DIR . 'admin/views/setup.php';
	}

	/**
	 * Handle one wizard step.
	 *
	 * @return void
	 */
	public function handleStep(): void {
		if ( ! Permissions::canManageSettings() ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'seomila' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce is verified below for the requested step; value is normalized and cast to a positive integer.
		$step = isset( $_POST['seomila_setup_step'] ) ? Value::absint( wp_unslash( $_POST['seomila_setup_step'] ) ) : 0;

		if ( $step < 1 || $step > self::STEP_COUNT ) {
			wp_die( esc_html__( 'The request could not be completed.', 'seomila' ) );
		}

		check_admin_referer( 'seomila_setup_step_' . $step );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() above.
		$action = isset( $_POST['seomila_setup_action'] ) ? sanitize_key( wp_unslash( $_POST['seomila_setup_action'] ) ) : 'next';

		if ( 'skip' === $action ) {
			Settings::setState(
				array(
					'setup_completed' => true,
					'setup_step'      => 0,
					'setup_redirect'  => false,
				)
			);

			wp_safe_redirect( admin_url( 'admin.php?page=' . Admin::MENU ) );
			exit;
		}

		if ( self::STEP_COUNT === $step ) {
			$this->saveAiStep();
		} else {
			$this->saveSettingsStep( $step );
		}

		if ( $step < self::STEP_COUNT ) {
			Settings::setState(
				array(
					'setup_step'     => $step + 1,
					'setup_redirect' => false,
				)
			);

			wp_safe_redirect(
				add_query_arg(
					array(
						'page' => self::PAGE,
						'step' => $step + 1,
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		Settings::setState(
			array(
				'setup_completed' => true,
				'setup_step'      => 0,
				'setup_redirect'  => false,
			)
		);

		wp_safe_redirect( admin_url( 'admin.php?page=' . Admin::MENU ) );
		exit;
	}

	/**
	 * Current wizard step from the request or stored state.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return int
	 */
	private function currentStep( array $settings ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only wizard navigation; value is normalized and cast to a positive integer.
		$requested = isset( $_GET['step'] ) ? Value::absint( wp_unslash( $_GET['step'] ) ) : 0;

		if ( $requested >= 1 && $requested <= self::STEP_COUNT ) {
			return $requested;
		}

		$saved = Value::int( $settings['setup_step'] ?? 1 );

		return ( $saved >= 1 && $saved <= self::STEP_COUNT ) ? $saved : 1;
	}

	/**
	 * Settings keys saved by a wizard step.
	 *
	 * @param int $step Step number.
	 * @return string[]
	 */
	private function stepSettingsKeys( int $step ): array {
		if ( 1 === $step ) {
			return array(
				'output_mode',
				'site_name',
				'enabled_post_types',
				'sitemap_post_types',
				'sitemap_respect_noindex',
			);
		}

		if ( 2 === $step ) {
			return array(
				'identity_type',
				'organization_name',
				'organization_type',
				'organization_logo',
				'organization_url',
				'person_name',
				'person_job_title',
				'person_url',
				'default_social_image',
			);
		}

		return array();
	}

	/**
	 * Save the SeoMila settings fields for step one or two.
	 *
	 * @param int $step Step number.
	 * @return void
	 */
	private function saveSettingsStep( int $step ): void {
		$raw = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by handleStep().
		if ( isset( $_POST[ Settings::OPTION ] ) && is_array( $_POST[ Settings::OPTION ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked above; Settings::save() validates every field through Validation::filter().
			$raw = wp_unslash( $_POST[ Settings::OPTION ] );
		}

		$input = array();

		foreach ( $this->stepSettingsKeys( $step ) as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$input[ $key ] = $raw[ $key ];
			}
		}

		Settings::save( $input );
	}

	/**
	 * Save the optional AI Search settings for step three.
	 *
	 * @return void
	 */
	private function saveAiStep(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked by handleStep(); value is normalized and cast to a boolean.
		$enabled = isset( $_POST['llms_enabled'] ) ? (bool) Value::absint( wp_unslash( $_POST['llms_enabled'] ) ) : false;
		$pages   = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by handleStep().
		if ( isset( $_POST['llms_pages'] ) && is_array( $_POST['llms_pages'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked by handleStep(); values are sanitized with Value::absint() below.
			$raw_pages = wp_unslash( $_POST['llms_pages'] );

			foreach ( $raw_pages as $page_id ) {
				if ( is_scalar( $page_id ) ) {
					$pages[] = Value::absint( $page_id );
				}
			}
		}

		$previous_enabled = (bool) AiSettings::get( 'llms_enabled', false );
		$previous_raw     = AiSettings::get( 'llms_pages', array() );
		$previous_pages   = array_values(
			array_filter(
				array_map(
					array( Value::class, 'absint' ),
					is_array( $previous_raw ) ? $previous_raw : array()
				)
			)
		);

		AiSettings::update(
			array(
				'llms_enabled' => $enabled,
				'llms_pages'   => $pages,
			)
		);

		if ( $enabled !== $previous_enabled || $pages !== $previous_pages ) {
			flush_rewrite_rules( false );
			Cache::delete( 'llms_probe' );
		}
	}
}
