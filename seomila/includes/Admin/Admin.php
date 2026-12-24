<?php
/**
 * Admin bootstrap.
 *
 * @package SeoMila
 */

namespace SeoMila\Admin;

use SeoMila\Core\Loader;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the primary SeoMila navigation, settings screens and admin assets.
 *
 * The main navigation has six primary sections: Overview, Content SEO,
 * Social & Schema, AI Search (registered by the AI module), Redirects
 * (registered by the redirect module) and Settings. Help and About stay
 * reachable as hidden screens linked from Overview and Settings.
 */
final class Admin {

	/**
	 * Top level menu slug.
	 */
	public const MENU = 'seomila';

	/**
	 * Hook registry.
	 *
	 * @var Loader
	 */
	private $loader;

	/**
	 * Hook suffixes of the plugin screens.
	 *
	 * @var string[]
	 */
	private $screens = array();

	/**
	 * Constructor.
	 *
	 * @param Loader $loader Hook registry.
	 */
	public function __construct( Loader $loader ) {
		$this->loader = $loader;
	}

	/**
	 * Queue the admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->loader->addAction( 'admin_menu', array( $this, 'registerMenu' ) );
		$this->loader->addAction( 'admin_menu', array( $this, 'registerSecondaryMenu' ), 12 );
		$this->loader->addAction( 'admin_init', array( $this, 'registerSettings' ) );
		$this->loader->addAction( 'admin_enqueue_scripts', array( $this, 'enqueueAssets' ) );
		$this->loader->addFilter( 'admin_body_class', array( $this, 'bodyClass' ) );
		$this->loader->addFilter( 'plugin_action_links_' . SEOMILA_BASENAME, array( $this, 'actionLinks' ) );
		$this->loader->addFilter( 'parent_file', array( $this, 'filterParentFile' ) );
		$this->loader->addFilter( 'submenu_file', array( $this, 'filterSubmenuFile' ) );

		( new Setup() )->register( $this->loader );
	}

	/**
	 * Current SeoMila page slug, when present.
	 *
	 * @return string
	 */
	private function currentPage(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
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
	 * Add the SeoMila top level menu with Overview, Content SEO and Social & Schema.
	 *
	 * @return void
	 */
	public function registerMenu(): void {
		$this->addScreen(
			add_menu_page(
				__( 'SeoMila', 'seomila' ),
				__( 'SeoMila', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				self::MENU,
				array( Dashboard::class, 'render' ),
				'dashicons-chart-line',
				58
			)
		);

		$this->addScreen(
			add_submenu_page(
				self::MENU,
				__( 'Overview', 'seomila' ),
				__( 'Overview', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				self::MENU,
				array( Dashboard::class, 'render' )
			)
		);

		$this->addScreen(
			add_submenu_page(
				self::MENU,
				__( 'Content SEO', 'seomila' ),
				__( 'Content SEO', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				SettingsPages::PAGE_CONTENT_SEO,
				static function () {
					SettingsPages::render( 'content-seo' );
				}
			)
		);

		$this->addScreen(
			add_submenu_page(
				self::MENU,
				__( 'Social & Schema', 'seomila' ),
				__( 'Social & Schema', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				SettingsPages::PAGE_SOCIAL_SCHEMA,
				static function () {
					SettingsPages::render( 'social-schema' );
				}
			)
		);
	}

	/**
	 * Add the Settings primary section and hidden Help/About screens.
	 *
	 * Registered at priority 12 so the AI Search section (priority 11) appears
	 * before Settings.
	 *
	 * @return void
	 */
	public function registerSecondaryMenu(): void {
		$this->addScreen(
			add_submenu_page(
				self::MENU,
				__( 'Settings', 'seomila' ),
				__( 'Settings', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				SettingsPages::PAGE_SETTINGS,
				static function () {
					SettingsPages::render( 'settings' );
				}
			)
		);

		$this->registerHiddenPage( 'seomila-help', __( 'Help', 'seomila' ), 'help' );
		$this->registerHiddenPage( 'seomila-about', __( 'About', 'seomila' ), 'about' );
	}

	/**
	 * Register a page reachable by URL and links but hidden from the sidebar.
	 *
	 * @param string $slug Slug.
	 * @param string $title Title.
	 * @param string $view View name.
	 * @return void
	 */
	private function registerHiddenPage( string $slug, string $title, string $view ): void {
		if ( ! $slug ) {
			return;
		}

		$this->addScreen(
			add_submenu_page(
				'',
				$title,
				$title,
				Permissions::MANAGE_SETTINGS,
				$slug,
				static function () use ( $view ) {
					SettingsPages::render( $view );
				}
			)
		);
	}

	/**
	 * Register settings, sections and fields.
	 *
	 * @return void
	 */
	public function registerSettings(): void {
		SettingsPages::register();
	}

	/**
	 * Add the SeoMila body class on plugin screens for scoped design tokens.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function bodyClass( $classes ): string {
		$classes = is_string( $classes ) ? $classes : '';
		$page    = $this->currentPage();

		if ( 0 === strpos( $page, 'seomila' ) && ! str_contains( ' ' . $classes . ' ', ' seomila-admin-screen ' ) ) {
			$classes .= ' seomila-admin-screen';
		}

		return trim( $classes );
	}

	/**
	 * Keep the SeoMila top level menu open on its hidden pages.
	 *
	 * @param string $parent_file Current parent file.
	 * @return string
	 */
	public function filterParentFile( $parent_file ) {
		$page = $this->currentPage();

		if ( in_array( $page, array( 'seomila-help', 'seomila-about', Setup::PAGE ), true ) ) {
			return self::MENU;
		}

		return $parent_file;
	}

	/**
	 * Highlight the top level menu item for hidden Help and About screens.
	 *
	 * @param string $submenu_file Current submenu file.
	 * @return string
	 */
	public function filterSubmenuFile( $submenu_file ) {
		$page = $this->currentPage();

		if ( in_array( $page, array( 'seomila-help', 'seomila-about', Setup::PAGE ), true ) ) {
			return self::MENU;
		}

		return $submenu_file;
	}

	/**
	 * Load CSS and JS only on SeoMila screens.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueueAssets( string $hook_suffix ): void {
		Assets::enqueue( $hook_suffix, $this->screens );
	}

	/**
	 * Add a settings shortcut to the plugin row.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function actionLinks( array $links ): array {
		$url = admin_url( 'admin.php?page=' . SettingsPages::PAGE_SETTINGS );

		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'Settings', 'seomila' ) )
		);

		return $links;
	}
}
