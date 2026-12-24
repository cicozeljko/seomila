<?php
/**
 * Redirect module administration.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects\Admin;

use SeoMila\Admin\Assets;
use SeoMila\Core\Loader;
use SeoMila\Redirects\CompetitorImporter;
use SeoMila\Redirects\Exporter;
use SeoMila\Redirects\Importer;
use SeoMila\Redirects\Installer;
use SeoMila\Redirects\LogCleanup;
use SeoMila\Redirects\LogRepository;
use SeoMila\Redirects\ProviderDetector;
use SeoMila\Redirects\RedirectRepository;
use SeoMila\Redirects\RedirectSettings;
use SeoMila\Redirects\RuleDiagnostics;
use SeoMila\Redirects\RuleValidator;
use SeoMila\Redirects\ServerConfig;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Redirects screens and handles all admin-post actions.
 */
final class RedirectsAdmin {

	/**
	 * Rules list page slug.
	 */
	public const PAGE = 'seomila-redirects';

	/**
	 * Add/edit rule page slug.
	 */
	public const EDIT = 'seomila-redirects-edit';

	/**
	 * 404 log page slug.
	 */
	public const LOG = 'seomila-redirects-404-log';

	/**
	 * Import/export page slug.
	 */
	public const IMPORT_EXPORT = 'seomila-redirects-import-export';

	/**
	 * Settings page slug.
	 */
	public const SETTINGS = 'seomila-redirects-settings';

	/**
	 * Rules per list page.
	 */
	private const PER_PAGE = 50;

	/**
	 * Form error transient prefix.
	 */
	private const FORM_TRANSIENT = 'seomila_redirect_form_';

	/**
	 * Saved-rule warnings transient prefix.
	 */
	private const WARNINGS_TRANSIENT = 'seomila_redirect_warnings_';

	/**
	 * Import preview transient prefix.
	 */
	private const IMPORT_TRANSIENT = 'seomila_redirect_import_';

	/**
	 * Import error transient prefix.
	 */
	private const IMPORT_ERROR_TRANSIENT = 'seomila_redirect_import_error_';

	/**
	 * Hook registry.
	 *
	 * @var Loader
	 */
	private $loader;

	/**
	 * Rule repository.
	 *
	 * @var RedirectRepository
	 */
	private $repository;

	/**
	 * 404 log repository.
	 *
	 * @var LogRepository
	 */
	private $logs;

	/**
	 * Registered screen hook suffixes.
	 *
	 * @var string[]
	 */
	private $screens = array();

	/**
	 * Constructor.
	 *
	 * @param Loader                  $loader     Hook registry.
	 * @param RedirectRepository|null $repository Optional repository injection.
	 * @param LogRepository|null      $logs       Optional 404 log repository injection.
	 */
	public function __construct( Loader $loader, ?RedirectRepository $repository = null, ?LogRepository $logs = null ) {
		$this->loader     = $loader;
		$this->repository = null !== $repository ? $repository : new RedirectRepository();
		$this->logs       = null !== $logs ? $logs : new LogRepository();
	}

	/**
	 * Queue admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->loader->addAction( 'admin_menu', array( $this, 'menu' ), 11 );
		$this->loader->addAction( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		$this->loader->addFilter( 'parent_file', array( $this, 'filterParentFile' ) );
		$this->loader->addFilter( 'submenu_file', array( $this, 'filterSubmenuFile' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_save', array( $this, 'saveRule' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_delete', array( $this, 'deleteRule' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_toggle', array( $this, 'toggleRule' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_bulk', array( $this, 'bulkAction' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_settings', array( $this, 'saveSettings' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_export', array( $this, 'exportRules' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_import_preview', array( $this, 'importPreview' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_import_apply', array( $this, 'importApply' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_log_delete', array( $this, 'deleteLogEntries' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_log_clear', array( $this, 'clearLogEntries' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_import_competitor', array( $this, 'importCompetitorPreview' ) );
		$this->loader->addAction( 'admin_post_seomila_redirect_server_config', array( $this, 'exportServerConfig' ) );
	}

	/**
	 * Add the visible Redirects submenu and hidden subpages.
	 *
	 * @return void
	 */
	public function menu(): void {
		$this->addScreen(
			add_submenu_page(
				'seomila',
				__( 'Redirects', 'seomila' ),
				__( 'Redirects', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				self::PAGE,
				array( $this, 'renderList' )
			)
		);

		$hidden = array(
			self::EDIT          => array( __( 'Add redirect rule', 'seomila' ), 'renderForm' ),
			self::LOG           => array( __( '404 Log', 'seomila' ), 'renderLog' ),
			self::IMPORT_EXPORT => array( __( 'Import and export redirects', 'seomila' ), 'renderImportExport' ),
			self::SETTINGS      => array( __( 'Redirect settings', 'seomila' ), 'renderSettings' ),
		);

		foreach ( $hidden as $slug => $page ) {
			$this->addScreen(
				add_submenu_page(
					'',
					$page[0],
					$page[0],
					Permissions::MANAGE_SETTINGS,
					$slug,
					array( $this, $page[1] )
				)
			);
		}
	}

	/**
	 * Record a registered admin screen hook suffix.
	 *
	 * @param string|false $hook Hook suffix returned by WordPress.
	 * @return void
	 */
	private function addScreen( $hook ): void {
		if ( is_string( $hook ) ) {
			$this->screens[] = $hook;
		}
	}

	/**
	 * Enqueue shared SeoMila admin CSS and JS on redirect screens.
	 *
	 * @param string $hook_suffix Current admin screen hook.
	 * @return void
	 */
	public function assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, $this->screens, true ) || ! Permissions::canManageSettings() ) {
			return;
		}

		Assets::enqueueAdminBundle();
	}

	/**
	 * Keep the SeoMila menu open on all redirect screens.
	 *
	 * @param string $parent_file Current parent file.
	 * @return string
	 */
	public function filterParentFile( $parent_file ) {
		return $this->isRedirectScreen() ? 'seomila' : $parent_file;
	}

	/**
	 * Highlight the Redirects submenu on all redirect screens.
	 *
	 * @param string $submenu_file Current submenu file.
	 * @return string
	 */
	public function filterSubmenuFile( $submenu_file ) {
		return $this->isRedirectScreen() ? self::PAGE : $submenu_file;
	}

	/**
	 * Visible secondary tabs.
	 *
	 * @return array<string, string>
	 */
	public static function tabs(): array {
		return array(
			self::PAGE          => __( 'Redirects', 'seomila' ),
			self::LOG           => __( '404 Log', 'seomila' ),
			self::IMPORT_EXPORT => __( 'Import / Export', 'seomila' ),
			self::SETTINGS      => __( 'Settings', 'seomila' ),
		);
	}

	/**
	 * Render the rules list screen.
	 *
	 * @return void
	 */
	public function renderList(): void {
		$this->guard();

		if ( ! Installer::isInstalled() || ! RedirectRepository::tableExists() ) {
			Installer::install();
		}

		$this->render( 'list', $this->listData() );
	}

	/**
	 * Render the add/edit rule screen.
	 *
	 * @return void
	 */
	public function renderForm(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$id = isset( $_GET['id'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only rule ID.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$source = 0 === $id && isset( $_GET['source'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_GET['source'] ) ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only source prefill from the 404 log.
		$rule   = $id > 0 ? $this->repository->find( $id ) : null;

		if ( $id > 0 && null === $rule ) {
			$this->redirect( self::PAGE, 'not_found' );
		}

		$data = $this->formData( $rule, $id, $source );
		$this->render( 'form', $data );
	}

	/**
	 * Render the 404 log screen.
	 *
	 * @return void
	 */
	public function renderLog(): void {
		$this->guard();

		if ( ! Installer::isInstalled() || ! LogRepository::tableExists() ) {
			Installer::install();
		}

		$this->render( 'log', $this->logData() );
	}

	/**
	 * Render import/export screen.
	 *
	 * @return void
	 */
	public function renderImportExport(): void {
		$this->guard();
		$this->render( 'import-export', $this->importExportData() );
	}

	/**
	 * Render redirect settings and status screen.
	 *
	 * @return void
	 */
	public function renderSettings(): void {
		$this->guard();
		$this->render( 'settings', $this->settingsData() );
	}

	/**
	 * Save a redirect rule.
	 *
	 * @return void
	 */
	public function saveRule(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_save' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$id = isset( $_POST['id'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_POST['id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; values are validated by RuleValidator.
		$raw        = $this->postedRuleInput();
		$form_input = $this->formInput( $raw );
		$existing   = $id > 0 ? $this->repository->find( $id ) : null;

		if ( $id > 0 && null === $existing ) {
			$this->redirect( self::PAGE, 'not_found' );
		}

		$result   = RuleValidator::validate( $raw );
		$errors   = $result['errors'];
		$rule     = $result['rule'];
		$warnings = array();

		if ( array() === $errors ) {
			$duplicate = $this->repository->findBySource( \SeoMila\Core\Value::string( $rule['match_type'] ), \SeoMila\Core\Value::string( $rule['source_hash'] ) );

			if ( null !== $duplicate && \SeoMila\Core\Value::int( $duplicate['id'] ) !== $id ) {
				$errors['source_path'] = __( 'A redirect rule for this source and match type already exists.', 'seomila' );
			}
		}

		if ( array() === $errors ) {
			if ( null !== $existing && 'slug' === \SeoMila\Core\Value::string( $existing['origin'] ) ) {
				// Editing an automatic rule manually detaches it from future slug-change maintenance.
				$rule['origin']      = 'manual';
				$rule['object_type'] = '';
				$rule['object_id']   = 0;
			} elseif ( null !== $existing ) {
				$rule['origin']      = \SeoMila\Core\Value::string( $existing['origin'] );
				$rule['object_type'] = \SeoMila\Core\Value::string( ( $existing['object_type'] ?? '' ) );
				$rule['object_id']   = \SeoMila\Core\Value::int( ( $existing['object_id'] ?? 0 ) );
			} else {
				$rule['origin']      = 'manual';
				$rule['object_type'] = '';
				$rule['object_id']   = 0;
			}

			$diagnostics = RuleDiagnostics::analyze( $rule, $this->repository->allActive(), $id, ! empty( $rule['is_active'] ) );

			if ( $diagnostics['loop'] ) {
				$errors['target_url'] = __( 'The rule would create a redirect loop. Choose a destination outside the source path.', 'seomila' );
			} else {
				$warnings = $diagnostics['warnings'];
			}
		}

		if ( array() !== $errors ) {
			$this->storeFormState( $id, $form_input, $errors );
			$this->redirect( self::EDIT, 'invalid', $id > 0 ? array( 'id' => $id ) : array() );
		}

		if ( $id > 0 ) {
			$saved  = $this->repository->update( $id, $rule );
			$notice = 'updated';
		} else {
			$saved  = $this->repository->insert( $rule, get_current_user_id() );
			$notice = 'created';
		}

		if ( is_wp_error( $saved ) ) {
			$this->storeFormState( $id, $form_input, array( 'source_path' => $saved->get_error_message() ) );
			$this->redirect( self::EDIT, 'invalid', $id > 0 ? array( 'id' => $id ) : array() );
		}

		if ( ! empty( $rule['is_active'] ) ) {
			$this->logs->deleteByPath( \SeoMila\Core\Value::string( $rule['source_path'] ) );
		}

		if ( array() !== $warnings ) {
			set_transient( self::WARNINGS_TRANSIENT . get_current_user_id(), array_slice( $warnings, 0, 5 ), 5 * MINUTE_IN_SECONDS );
		}

		$this->redirect( self::PAGE, $notice );
	}

	/**
	 * Delete one rule.
	 *
	 * @return void
	 */
	public function deleteRule(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified below with the rule ID.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$id = isset( $_POST['id'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_POST['id'] ) ) : 0;
		check_admin_referer( 'seomila_redirect_delete_' . $id );

		if ( $id <= 0 || ! $this->repository->delete( $id ) ) {
			$this->redirect( self::PAGE, 'not_found' );
		}

		$this->redirect( self::PAGE, 'deleted' );
	}

	/**
	 * Activate or deactivate one rule.
	 *
	 * @return void
	 */
	public function toggleRule(): void {
		$this->guard();

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified below with the rule ID.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$id = isset( $_POST['id'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_POST['id'] ) ) : 0;
		check_admin_referer( 'seomila_redirect_toggle_' . $id );

		$rule = $this->repository->find( $id );

		if ( null === $rule ) {
			$this->redirect( self::PAGE, 'not_found' );
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$activate = ! empty( $_POST['active'] );

		if ( $activate ) {
			$diagnostics = RuleDiagnostics::analyze( $rule, $this->repository->allActive(), $id, true, false );

			if ( $diagnostics['loop'] ) {
				$this->redirect( self::PAGE, 'activation_blocked' );
			}
		}

		if ( ! $this->repository->setActive( $id, $activate ) ) {
			$this->redirect( self::PAGE, 'db_error' );
		}

		$this->redirect( self::PAGE, 'toggled' );
	}

	/**
	 * Apply a bulk action to selected rules.
	 *
	 * @return void
	 */
	public function bulkAction(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_bulk' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$bulk = isset( $_POST['bulk_action'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['bulk_action'] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; IDs are cast with absint.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$ids = isset( $_POST['ids'] ) ? array_values( array_filter( array_map( array( \SeoMila\Core\Value::class, 'absint' ), (array) wp_unslash( $_POST['ids'] ) ) ) ) : array();

		if ( array() === $ids || ! in_array( $bulk, array( 'activate', 'deactivate', 'delete', 'reset_hits' ), true ) ) {
			$this->redirect( self::PAGE, 'bulk_none' );
		}

		if ( 'activate' !== $bulk ) {
			$count = $this->repository->bulk( $bulk, $ids );
			$this->redirect( self::PAGE, 'bulk_done', array( 'count' => $count ) );
		}

		$rules        = $this->repository->findMany( $ids );
		$active_rules = $this->repository->allActive();
		$changed      = 0;
		$blocked      = 0;

		foreach ( $rules as $rule ) {
			if ( ! empty( $rule['is_active'] ) ) {
				continue;
			}

			$diagnostics = RuleDiagnostics::analyze( $rule, $active_rules, \SeoMila\Core\Value::int( $rule['id'] ), true, false );

			if ( $diagnostics['loop'] ) {
				++$blocked;
				continue;
			}

			if ( $this->repository->setActive( \SeoMila\Core\Value::int( $rule['id'] ), true ) ) {
				++$changed;
				$rule['is_active'] = 1;
				$active_rules[]    = $rule;
			}
		}

		$this->redirect(
			self::PAGE,
			'bulk_done',
			array(
				'count'   => $changed,
				'blocked' => $blocked,
			)
		);
	}

	/**
	 * Save redirect module settings.
	 *
	 * @return void
	 */
	public function saveSettings(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_settings' );

		$input = array();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified above; values are sanitized by RedirectSettings::sanitize().
		if ( array_key_exists( 'enabled', $_POST ) ) {
			$input['enabled'] = ! empty( $_POST['enabled'] );
		}

		if ( array_key_exists( 'auto_redirect_slugs', $_POST ) ) {
			$input['auto_redirect_slugs'] = ! empty( $_POST['auto_redirect_slugs'] );
		}

		if ( array_key_exists( 'log_404_enabled', $_POST ) ) {
			$input['log_404_enabled'] = ! empty( $_POST['log_404_enabled'] );
		}

		if ( array_key_exists( 'log_retention_days', $_POST ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			$input['log_retention_days'] = \SeoMila\Core\Value::absint( wp_unslash( $_POST['log_retention_days'] ) );
		}

		if ( array_key_exists( 'log_max_rows', $_POST ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			$input['log_max_rows'] = \SeoMila\Core\Value::absint( wp_unslash( $_POST['log_max_rows'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! empty( $input['enabled'] ) && ! Installer::install() ) {
			$this->redirect( self::SETTINGS, 'db_error' );
		}

		RedirectSettings::update( $input );
		LogCleanup::syncSchedule();

		$this->redirect( self::SETTINGS, 'settings_saved' );
	}

	/**
	 * Stream a CSV or JSON export.
	 *
	 * @return void
	 */
	public function exportRules(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_export' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$format  = isset( $_POST['format'] ) && 'json' === sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['format'] ) ) ) ? 'json' : 'csv';
		$content = 'json' === $format ? Exporter::toJson( $this->repository->all() ) : Exporter::toCsv( $this->repository->all() );

		if ( '' === $content ) {
			$this->redirect( self::IMPORT_EXPORT, 'export_error' );
		}

		nocache_headers();
		header( 'Content-Type: ' . ( 'json' === $format ? 'application/json; charset=utf-8' : 'text/csv; charset=utf-8' ) );
		header( 'Content-Disposition: attachment; filename="' . Exporter::filename( $format ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- File download response, not HTML.
		echo $content;
		exit;
	}

	/**
	 * Validate an uploaded import file and store a preview.
	 *
	 * @return void
	 */
	public function importPreview(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_import' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; the upload array is validated below.
		$file = isset( $_FILES['redirects_file'] ) && is_array( $_FILES['redirects_file'] ) ? $_FILES['redirects_file'] : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$format = isset( $_POST['format'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['format'] ) ) ) : 'auto'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$update = ! empty( $_POST['update_existing'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.

		if ( array() === $file || ! isset( $file['tmp_name'] ) || UPLOAD_ERR_OK !== \SeoMila\Core\Value::int( ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) ) {
			$this->storeImportError( __( 'Choose a CSV or JSON file to import.', 'seomila' ) );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
			return;
		}

		$tmp_name = \SeoMila\Core\Value::string( $file['tmp_name'] );

		if ( ! is_uploaded_file( $tmp_name ) ) {
			$this->storeImportError( __( 'The uploaded file could not be read.', 'seomila' ) );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
			return;
		}

		$size = \SeoMila\Core\Value::int( ( $file['size'] ?? 0 ) );

		if ( $size > Importer::MAX_BYTES ) {
			$this->storeImportError( __( 'The import file is too large. The maximum size is 1 MB.', 'seomila' ) );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a validated uploaded temp file.
		$content = file_get_contents( $tmp_name );

		if ( false === $content ) {
			$this->storeImportError( __( 'The uploaded file could not be read.', 'seomila' ) );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
			return;
		}

		if ( 'auto' === $format ) {
			$name    = isset( $file['name'] ) ? strtolower( \SeoMila\Core\Value::string( $file['name'] ) ) : '';
			$trimmed = ltrim( $content );
			$format  = str_ends_with( $name, '.json' ) || str_starts_with( $trimmed, '{' ) || str_starts_with( $trimmed, '[' ) ? 'json' : 'csv';
		}

		$parsed = Importer::parse( $content, $format );

		if ( is_wp_error( $parsed ) ) {
			$this->storeImportError( $parsed->get_error_message() );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
			return;
		}

		$this->storeImportPreview( $parsed, $update );
	}

	/**
	 * Validate a preview of rules read from a supported third-party redirect plugin.
	 *
	 * @return void
	 */
	public function importCompetitorPreview(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_import_competitor' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$provider = isset( $_POST['provider'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['provider'] ) ) ) : '';
		$update   = ! empty( $_POST['update_existing'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$result   = CompetitorImporter::rows( $provider );

		if ( is_wp_error( $result ) ) {
			$this->storeImportError( $result->get_error_message() );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
			return;
		}

		$preview = Importer::preview( $result['rows'], $this->repository, $update );

		if ( $result['skipped'] > 0 ) {
			array_unshift(
				$preview['issues'],
				array(
					'row'     => 0,
					'source'  => '',
					'message' => sprintf(
						/* translators: 1: number of skipped rows, 2: source plugin label. */
						__( 'Skipped %1$d unsupported or unreadable rows from %2$s.', 'seomila' ),
						\SeoMila\Core\Value::int( $result['skipped'] ),
						\SeoMila\Core\Value::string( $result['label'] )
					),
				)
			);
		}

		$this->storePreparedPreview( $preview, $update );
	}

	/**
	 * Store a prepared preview and redirect to the preview screen.
	 *
	 * @param array<int, array{row: int, data: array<string, string>}> $parsed Parsed rows.
	 * @param bool                                                     $update Update existing rules.
	 * @return void
	 */
	private function storeImportPreview( array $parsed, bool $update ): void {
		$this->storePreparedPreview( Importer::preview( $parsed, $this->repository, $update ), $update );
	}

	/**
	 * Persist a preview payload in a user-scoped transient and redirect to it.
	 *
	 * @param array<string, mixed> $preview Preview result.
	 * @param bool                 $update  Update existing flag.
	 * @return void
	 */
	private function storePreparedPreview( array $preview, bool $update ): void {
		$token   = wp_generate_password( 20, false, false );
		$user_id = get_current_user_id();

		set_transient(
			self::IMPORT_TRANSIENT . $user_id . '_' . $token,
			array(
				'preview'         => $preview,
				'update_existing' => $update,
			),
			15 * MINUTE_IN_SECONDS
		);

		$this->redirect( self::IMPORT_EXPORT, 'preview_ready', array( 'token' => $token ) );
	}

	/**
	 * Download a generated .htaccess or Nginx snippet for static rules.
	 *
	 * @return void
	 */
	public function exportServerConfig(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_server_config' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$format = isset( $_POST['format'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['format'] ) ) ) : 'htaccess';
		$format = in_array( $format, ServerConfig::FORMATS, true ) ? $format : 'htaccess';
		$config = ServerConfig::generate( $this->repository->all(), $format );

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . ServerConfig::filename( $format ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text configuration download, not HTML.
		echo $config;
		exit;
	}

	/**
	 * Apply a stored import preview.
	 *
	 * @return void
	 */
	public function importApply(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_import_apply' );

		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; token is reduced to alphanumeric characters.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$token   = isset( $_POST['token'] ) ? \SeoMila\Core\Value::string( preg_replace( '/[^A-Za-z0-9]/', '', \SeoMila\Core\Value::string( wp_unslash( $_POST['token'] ) ) ) ) : '';
		$key     = self::IMPORT_TRANSIENT . $user_id . '_' . $token;
		$payload = '' !== $token ? get_transient( $key ) : false;
		$preview = is_array( $payload ) && isset( $payload['preview'] ) && is_array( $payload['preview'] ) ? $payload['preview'] : array();

		$preview_items = is_array( $preview['items'] ?? null ) ? $preview['items'] : array();

		if ( array() === $preview_items ) {
			$this->storeImportError( __( 'The import preview has expired. Upload the file again.', 'seomila' ) );
			$this->redirect( self::IMPORT_EXPORT, 'import_error' );
		}

		delete_transient( $key );

		$items = array();
		foreach ( $preview_items as $preview_item ) {
			if ( is_array( $preview_item ) ) {
				$items[] = $preview_item;
			}
		}

		$counts = Importer::apply( $items, $this->repository, $user_id );

		$this->redirect(
			self::IMPORT_EXPORT,
			'imported',
			array(
				'created' => \SeoMila\Core\Value::int( $counts['created'] ),
				'updated' => \SeoMila\Core\Value::int( $counts['updated'] ),
				'skipped' => \SeoMila\Core\Value::int( $counts['skipped'] ),
				'blocked' => \SeoMila\Core\Value::int( $counts['blocked'] ),
			)
		);
	}

	/**
	 * Delete selected 404 log entries.
	 *
	 * @return void
	 */
	public function deleteLogEntries(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_log_delete' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; IDs are cast with absint.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$ids = isset( $_POST['ids'] ) ? array_values( array_filter( array_map( array( \SeoMila\Core\Value::class, 'absint' ), (array) wp_unslash( $_POST['ids'] ) ) ) ) : array();

		if ( array() === $ids ) {
			$this->redirect( self::LOG, 'log_none' );
		}

		$count = $this->logs->deleteMany( $ids );

		$this->redirect( self::LOG, 'log_deleted', array( 'count' => $count ) );
	}

	/**
	 * Clear the entire 404 log.
	 *
	 * @return void
	 */
	public function clearLogEntries(): void {
		$this->guard();
		check_admin_referer( 'seomila_redirect_log_clear' );

		$count = $this->logs->clear();

		$this->redirect( self::LOG, 'log_cleared', array( 'count' => $count ) );
	}

	/**
	 * Build 404 log screen data.
	 *
	 * @return array<string, mixed>
	 */
	private function logData(): array {
		$filters  = array(
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'search' => isset( $_GET['s'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_GET['s'] ) ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only log filter.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'sort'   => isset( $_GET['sort'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['sort'] ) ) ) : 'hits_desc', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only log order.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'paged'  => max( 1, isset( $_GET['paged'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['paged'] ) ) : 1 ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		);
		$sort_map = array(
			'hits_desc'      => array( 'hits', 'desc' ),
			'last_seen_desc' => array( 'last_seen_at', 'desc' ),
			'path_asc'       => array( 'path', 'asc' ),
		);

		if ( ! isset( $sort_map[ $filters['sort'] ] ) ) {
			$filters['sort'] = 'hits_desc';
		}

		$orderby      = $sort_map[ $filters['sort'] ][0];
		$order        = $sort_map[ $filters['sort'] ][1];
		$table_exists = LogRepository::tableExists();
		$result       = $table_exists ? $this->logs->query(
			array(
				'search'   => $filters['search'],
				'page'     => $filters['paged'],
				'per_page' => self::PER_PAGE,
				'orderby'  => $orderby,
				'order'    => $order,
			)
		) : array(
			'items' => array(),
			'total' => 0,
		);

		return array(
			'entries'     => $result['items'],
			'total'       => \SeoMila\Core\Value::int( $result['total'] ),
			'total_hits'  => $table_exists ? $this->logs->sumHits() : 0,
			'paged'       => $filters['paged'],
			'total_pages' => max( 1, \SeoMila\Core\Value::int( ceil( (int) $result['total'] / self::PER_PAGE ) ) ),
			'filters'     => $filters,
			'notices'     => $this->noticesFromRequest(),
			'enabled'     => RedirectSettings::isEnabled(),
			'log_enabled' => (bool) RedirectSettings::get( 'log_404_enabled', true ),
			'table_ok'    => $table_exists,
			'links'       => array(
				'log'       => admin_url( 'admin.php?page=' . self::LOG ),
				'list'      => admin_url( 'admin.php?page=' . self::PAGE ),
				'add'       => admin_url( 'admin.php?page=' . self::EDIT ),
				'settings'  => admin_url( 'admin.php?page=' . self::SETTINGS ),
				'form_post' => admin_url( 'admin-post.php' ),
			),
		);
	}

	/**
	 * Build list screen data.
	 *
	 * @return array<string, mixed>
	 */
	private function listData(): array {
		$user_id = get_current_user_id();
		$filters = array(
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'search'      => isset( $_GET['s'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_GET['s'] ) ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'active'      => isset( $_GET['status'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['status'] ) ) ) : 'all', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'match_type'  => isset( $_GET['match_type'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['match_type'] ) ) ) : 'all', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'status_code' => isset( $_GET['code'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['code'] ) ) : 0, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'paged'       => max( 1, isset( $_GET['paged'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['paged'] ) ) : 1 ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'orderby'     => isset( $_GET['orderby'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['orderby'] ) ) ) : 'id', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only list order.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			'order'       => isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['order'] ) ) ) ) ? 'asc' : 'desc', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only list order.
		);

		if ( ! in_array( $filters['active'], array( 'all', 'active', 'inactive', 'scheduled', 'expired' ), true ) ) {
			$filters['active'] = 'all';
		}

		if ( ! in_array( $filters['match_type'], array_merge( array( 'all' ), RuleValidator::MATCH_TYPES ), true ) ) {
			$filters['match_type'] = 'all';
		}

		if ( ! in_array( $filters['status_code'], RuleValidator::STATUS_CODES, true ) ) {
			$filters['status_code'] = 0;
		}

		$table_exists = RedirectRepository::tableExists();
		$result       = $table_exists ? $this->repository->query(
			array(
				'search'      => $filters['search'],
				'active'      => $filters['active'],
				'match_type'  => $filters['match_type'],
				'status_code' => $filters['status_code'],
				'page'        => $filters['paged'],
				'per_page'    => self::PER_PAGE,
				'orderby'     => $filters['orderby'],
				'order'       => $filters['order'],
			)
		) : array(
			'items' => array(),
			'total' => 0,
		);

		$notices = $this->noticesFromRequest();
		$stored  = get_transient( self::WARNINGS_TRANSIENT . $user_id );

		if ( is_array( $stored ) ) {
			delete_transient( self::WARNINGS_TRANSIENT . $user_id );

			foreach ( $stored as $warning ) {
				$notices[] = array(
					'type'    => 'warn',
					'message' => \SeoMila\Core\Value::string( $warning ),
				);
			}
		}

		return array(
			'rules'       => $result['items'],
			'total'       => \SeoMila\Core\Value::int( $result['total'] ),
			'paged'       => $filters['paged'],
			'total_pages' => max( 1, \SeoMila\Core\Value::int( ceil( (int) $result['total'] / self::PER_PAGE ) ) ),
			'filters'     => $filters,
			'notices'     => $notices,
			'providers'   => ProviderDetector::active(),
			'enabled'     => RedirectSettings::isEnabled(),
			'table_ok'    => $table_exists,
			'links'       => array(
				'add'       => admin_url( 'admin.php?page=' . self::EDIT ),
				'list'      => admin_url( 'admin.php?page=' . self::PAGE ),
				'import'    => admin_url( 'admin.php?page=' . self::IMPORT_EXPORT ),
				'settings'  => admin_url( 'admin.php?page=' . self::SETTINGS ),
				'form_post' => admin_url( 'admin-post.php' ),
			),
		);
	}

	/**
	 * Build add/edit form screen data.
	 *
	 * @param array<string, mixed>|null $rule   Existing rule or null for a new rule.
	 * @param int                       $id     Rule ID, or 0 for a new rule.
	 * @param string                    $source Optional source prefill for a new rule (from the 404 log).
	 * @return array<string, mixed>
	 */
	private function formData( ?array $rule, int $id, string $source = '' ): array {
		$defaults   = array(
			'id'           => $id,
			'source_path'  => '',
			'match_type'   => 'exact',
			'target_url'   => '',
			'status_code'  => 301,
			'query_mode'   => 'preserve',
			'append_path'  => 0,
			'is_external'  => 0,
			'is_active'    => 1,
			'origin'       => 'manual',
			'source_query' => '',
			'query_match'  => 'any',
			'starts_at'    => '',
			'ends_at'      => '',
			'note'         => '',
		);
		$data       = null !== $rule ? array_merge( $defaults, $rule ) : $defaults;
		$errors     = array();
		$stored     = get_transient( self::FORM_TRANSIENT . get_current_user_id() );
		$has_stored = false;

		if ( is_array( $stored ) && \SeoMila\Core\Value::int( ( $stored['id'] ?? -1 ) ) === $id ) {
			delete_transient( self::FORM_TRANSIENT . get_current_user_id() );
			$data       = array_merge( $data, is_array( $stored['input'] ?? null ) ? $stored['input'] : array() );
			$errors     = is_array( $stored['errors'] ?? null ) ? $stored['errors'] : array();
			$has_stored = true;
		} elseif ( 'invalid' === $this->requestNotice() ) {
			$errors['source_path'] = __( 'The form could not be saved. Check the values and try again.', 'seomila' );
		}

		if ( 0 === $id && ! $has_stored && '' !== $source ) {
			$data['source_path'] = $source;
		}

		return array(
			'rule'    => $data,
			'errors'  => $errors,
			'is_edit' => $id > 0,
			'notice'  => array(),
			'links'   => array(
				'list'      => admin_url( 'admin.php?page=' . self::PAGE ),
				'form_post' => admin_url( 'admin-post.php' ),
			),
		);
	}

	/**
	 * Build import/export screen data.
	 *
	 * @return array<string, mixed>
	 */
	private function importExportData(): array {
		$user_id = get_current_user_id();
		$notices = $this->noticesFromRequest();
		$error   = get_transient( self::IMPORT_ERROR_TRANSIENT . $user_id );

		if ( is_string( $error ) && '' !== $error ) {
			delete_transient( self::IMPORT_ERROR_TRANSIENT . $user_id );
			$notices[] = array(
				'type'    => 'error',
				'message' => $error,
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only preview token lookup scoped to the current user; token is reduced to alphanumeric characters.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$token   = isset( $_GET['token'] ) ? \SeoMila\Core\Value::string( preg_replace( '/[^A-Za-z0-9]/', '', \SeoMila\Core\Value::string( wp_unslash( $_GET['token'] ) ) ) ) : '';
		$preview = null;

		if ( '' !== $token ) {
			$payload = get_transient( self::IMPORT_TRANSIENT . $user_id . '_' . $token );

			if ( is_array( $payload ) && isset( $payload['preview'] ) && is_array( $payload['preview'] ) ) {
				$preview = $payload['preview'];
			}
		}

		return array(
			'notices'            => $notices,
			'preview'            => $preview,
			'preview_token'      => $token,
			'rule_count'         => $this->repository->count(),
			'competitor_sources' => CompetitorImporter::detect(),
			'links'              => array(
				'list'      => admin_url( 'admin.php?page=' . self::PAGE ),
				'form_post' => admin_url( 'admin-post.php' ),
			),
		);
	}

	/**
	 * Build settings screen data.
	 *
	 * @return array<string, mixed>
	 */
	private function settingsData(): array {
		$notices   = $this->noticesFromRequest();
		$table     = RedirectRepository::tableExists();
		$log_table = LogRepository::tableExists();

		return array(
			'enabled'             => RedirectSettings::isEnabled(),
			'rule_count'          => $table ? $this->repository->count() : 0,
			'active_count'        => $table ? $this->repository->countActive() : 0,
			'table_ok'            => $table,
			'auto_redirect_slugs' => (bool) RedirectSettings::get( 'auto_redirect_slugs', true ),
			'log_404_enabled'     => (bool) RedirectSettings::get( 'log_404_enabled', true ),
			'log_retention_days'  => \SeoMila\Core\Value::int( RedirectSettings::get( 'log_retention_days', RedirectSettings::DEFAULT_RETENTION_DAYS ) ),
			'log_max_rows'        => \SeoMila\Core\Value::int( RedirectSettings::get( 'log_max_rows', RedirectSettings::DEFAULT_MAX_ROWS ) ),
			'log_table_ok'        => $log_table,
			'log_count'           => $log_table ? $this->logs->count() : 0,
			'log_total_hits'      => $log_table ? $this->logs->sumHits() : 0,
			'providers'           => ProviderDetector::active(),
			'notices'             => $notices,
			'links'               => array(
				'list'      => admin_url( 'admin.php?page=' . self::PAGE ),
				'log'       => admin_url( 'admin.php?page=' . self::LOG ),
				'form_post' => admin_url( 'admin-post.php' ),
			),
		);
	}

	/**
	 * Read and translate a notice code from the query string.
	 *
	 * @return array<int, array{type: string, message: string}>
	 */
	private function noticesFromRequest(): array {
		$code    = $this->requestNotice();
		$notices = array();

		if ( '' === $code ) {
			return $notices;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only notice counters.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$count = isset( $_GET['count'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['count'] ) ) : 0;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only notice counters.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$blocked = isset( $_GET['blocked'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['blocked'] ) ) : 0;
		$simple  = array(
			'created'            => array( 'success', __( 'Redirect rule created.', 'seomila' ) ),
			'updated'            => array( 'success', __( 'Redirect rule updated.', 'seomila' ) ),
			'deleted'            => array( 'success', __( 'Redirect rule deleted.', 'seomila' ) ),
			'toggled'            => array( 'success', __( 'Redirect rule status updated.', 'seomila' ) ),
			'bulk_none'          => array( 'warn', __( 'Select at least one rule and a bulk action.', 'seomila' ) ),
			'log_none'           => array( 'warn', __( 'Select at least one 404 log entry to delete.', 'seomila' ) ),
			'not_found'          => array( 'error', __( 'The redirect rule could not be found.', 'seomila' ) ),
			'invalid'            => array( 'error', __( 'The redirect rule could not be saved. Check the fields below.', 'seomila' ) ),
			'activation_blocked' => array( 'warn', __( 'The rule was not activated because it would create a redirect loop.', 'seomila' ) ),
			'settings_saved'     => array( 'success', __( 'Redirect settings saved.', 'seomila' ) ),
			'db_error'           => array( 'error', __( 'The redirect table could not be created or updated. Check database permissions and try again.', 'seomila' ) ),
			'export_error'       => array( 'error', __( 'The export could not be generated.', 'seomila' ) ),
			'import_error'       => array( 'error', __( 'The import could not be completed. See the message above the form for details.', 'seomila' ) ),
			'preview_ready'      => array( 'info', __( 'Import preview is ready. Review the results below before applying.', 'seomila' ) ),
		);

		if ( isset( $simple[ $code ] ) ) {
			$notices[] = array(
				'type'    => $simple[ $code ][0],
				'message' => $simple[ $code ][1],
			);
		} elseif ( 'bulk_done' === $code ) {
			$notices[] = array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: %d: number of changed rules. */
					__( 'Bulk action completed. Changed rules: %d.', 'seomila' ),
					$count
				),
			);

			if ( $blocked > 0 ) {
				$notices[] = array(
					'type'    => 'warn',
					'message' => sprintf(
						/* translators: %d: number of rules blocked by loop detection. */
						__( 'Bulk action completed, but %d rule(s) were not activated because they would create a redirect loop.', 'seomila' ),
						$blocked
					),
				);
			}
		} elseif ( 'log_deleted' === $code ) {
			$notices[] = array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: %d: number of deleted 404 log entries. */
					__( '404 log entries deleted: %d.', 'seomila' ),
					$count
				),
			);
		} elseif ( 'log_cleared' === $code ) {
			$notices[] = array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: %d: number of removed 404 log entries. */
					__( '404 log cleared. Removed entries: %d.', 'seomila' ),
					$count
				),
			);
		} elseif ( 'imported' === $code ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only import counters.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			$created = isset( $_GET['created'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['created'] ) ) : 0;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only import counters.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			$updated = isset( $_GET['updated'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['updated'] ) ) : 0;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only import counters.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
			$skipped   = isset( $_GET['skipped'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_GET['skipped'] ) ) : 0;
			$notices[] = array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: 1: created count, 2: updated count, 3: skipped count, 4: blocked count. */
					__( 'Import finished: %1$d created, %2$d updated, %3$d skipped, %4$d blocked.', 'seomila' ),
					$created,
					$updated,
					$skipped,
					$blocked
				),
			);
		}

		return $notices;
	}

	/**
	 * Raw notice code from the query string.
	 *
	 * @return string
	 */
	private function requestNotice(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only notice code.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		return isset( $_GET['seomila-redirects-notice'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['seomila-redirects-notice'] ) ) ) : '';
	}

	/**
	 * Render a module view.
	 *
	 * @param string               $view      View file name.
	 * @param array<string, mixed> $view_data View data consumed by the included view.
	 * @return void
	 */
	private function render( string $view, array $view_data ): void {
		$path = SEOMILA_DIR . 'admin/views/redirects/' . $view . '.php';

		if ( ! is_readable( $path ) ) {
			return;
		}

		$data = $view_data;

		include $path;
	}

	/**
	 * Ensure the current user may manage redirects.
	 *
	 * @return void
	 */
	private function guard(): void {
		if ( ! Permissions::canManageSettings() ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'seomila' ) );
		}
	}

	/**
	 * Redirect back to a module screen with a notice code.
	 *
	 * @param string               $page   Page slug.
	 * @param string               $notice Notice code.
	 * @param array<string, mixed> $extra  Extra query arguments.
	 * @return void
	 */
	private function redirect( string $page, string $notice, array $extra = array() ): void {
		$args = array_merge(
			array(
				'page'                     => $page,
				'seomila-redirects-notice' => $notice,
			),
			$extra
		);

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Store form input and errors for redisplay after a failed save.
	 *
	 * @param int                   $id     Rule ID.
	 * @param array<string, mixed>  $input  Safe form input.
	 * @param array<string, string> $errors Field errors.
	 * @return void
	 */
	private function storeFormState( int $id, array $input, array $errors ): void {
		set_transient(
			self::FORM_TRANSIENT . get_current_user_id(),
			array(
				'id'     => $id,
				'input'  => $input,
				'errors' => $errors,
			),
			5 * MINUTE_IN_SECONDS
		);
	}

	/**
	 * Store an import error message for the next import screen render.
	 *
	 * @param string $message Error message.
	 * @return void
	 */
	private function storeImportError( string $message ): void {
		set_transient( self::IMPORT_ERROR_TRANSIENT . get_current_user_id(), $message, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Extract and unslash posted rule fields without sanitizing them yet.
	 *
	 * @return array<string, mixed>
	 */
	private function postedRuleInput(): array {
		$keys = array( 'source_path', 'match_type', 'target_url', 'status_code', 'query_mode', 'query_match', 'source_query', 'append_path', 'is_external', 'is_active', 'starts_at', 'ends_at', 'note' );
		$raw  = array();

		foreach ( $keys as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by the caller; RuleValidator validates each field.
			$raw[ $key ] = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ( in_array( $key, array( 'append_path', 'is_external', 'is_active' ), true ) ? '0' : '' );
		}

		return $raw;
	}

	/**
	 * Sanitize raw rule input for form redisplay.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, string>
	 */
	private function formInput( array $raw ): array {
		$safe = array();

		foreach ( array( 'source_path', 'match_type', 'target_url', 'status_code', 'query_mode', 'query_match', 'source_query', 'starts_at', 'ends_at', 'note' ) as $key ) {
			$safe[ $key ] = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( \SeoMila\Core\Value::string( $raw[ $key ] ) ) : '';
		}

		foreach ( array( 'append_path', 'is_external', 'is_active' ) as $key ) {
			$safe[ $key ] = ! empty( $raw[ $key ] ) ? '1' : '0';
		}

		return $safe;
	}

	/**
	 * Whether the current admin screen belongs to the redirect module.
	 *
	 * @return bool
	 */
	private function isRedirectScreen(): bool {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Request value sanitized by the Value helper or sanitizer.
		$page = isset( $_GET['page'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_GET['page'] ) ) ) : '';

		return in_array( $page, array( self::PAGE, self::EDIT, self::LOG, self::IMPORT_EXPORT, self::SETTINGS ), true );
	}
}
