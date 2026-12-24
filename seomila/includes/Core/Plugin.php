<?php
/**
 * Plugin bootstrapper.
 *
 * @package SeoMila
 */

namespace SeoMila\Core;

use SeoMila\Admin\Admin;
use SeoMila\AiSearch\Module as AiSearchModule;
use SeoMila\Editor\ContentAnalysis;
use SeoMila\Editor\MetaBox;
use SeoMila\Editor\PostFields;
use SeoMila\Editor\TermMetaBox;
use SeoMila\Editor\TermMetaRegistration;
use SeoMila\Metadata\Metadata;
use SeoMila\Redirects\Installer as RedirectInstaller;
use SeoMila\Redirects\LogCleanup as RedirectLogCleanup;
use SeoMila\Redirects\Module as RedirectsModule;
use SeoMila\Rest\SettingsController;
use SeoMila\Sitemap\Sitemap;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the plugin services and hands their hooks to the loader.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Hook registry.
	 *
	 * @var Loader
	 */
	private $loader;

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Private constructor: use instance().
	 */
	private function __construct() {
		$this->loader = new Loader();
	}

	/**
	 * Singleton accessor.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register the plugin services. Safe to call twice.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		if ( is_admin() ) {
			( new Admin( $this->loader ) )->register();
		}

		$this->loader->addAction( 'init', array( Settings::class, 'upgrade' ), 1 );

		$this->loader->addAction(
			'init',
			static function () {
				PostFields::register();
			},
			5
		);

		$this->loader->addAction(
			'init',
			static function () {
				TermMetaRegistration::register();
			},
			20
		);

		( new Metadata() )->register( $this->loader );
		( new MetaBox() )->register( $this->loader );
		( new TermMetaBox() )->register( $this->loader );
		( new Sitemap() )->register( $this->loader );
		( new ContentAnalysis() )->register( $this->loader );
		( new SettingsController() )->register( $this->loader );
		( new AiSearchModule() )->register( $this->loader );
		( new RedirectsModule() )->register( $this->loader );

		$this->loader->run();
	}

	/**
	 * Activation callback: install defaults without overwriting existing data.
	 *
	 * @param bool $network_wide Unused; the plugin is single-site only.
	 * @return void
	 */
	public static function activate( $network_wide = false ): void {
		unset( $network_wide );

		Settings::install();
		RedirectInstaller::install();
	}

	/**
	 * Deactivation callback.
	 *
	 * Settings and metadata are kept by default. When the administrator has
	 * explicitly turned off "Keep settings and metadata when SeoMila is
	 * deactivated or uninstalled", deactivation removes SeoMila-owned data so a
	 * later activation starts from clean defaults. The stored rewrite rules are
	 * always dropped so the virtual llms.txt route disappears cleanly.
	 *
	 * @param bool $network_wide Unused.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ): void {
		unset( $network_wide );

		RedirectLogCleanup::unschedule();

		if ( ! (bool) Settings::get( 'preserve_data_on_uninstall', true ) ) {
			DataCleanup::run();
			return;
		}

		delete_option( 'rewrite_rules' );
	}
}
