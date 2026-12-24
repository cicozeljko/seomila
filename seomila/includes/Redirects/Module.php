<?php
/**
 * Redirect module wiring.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

use SeoMila\Core\Loader;
use SeoMila\Redirects\Admin\RedirectsAdmin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the redirect module on frontend and admin requests.
 */
final class Module {

	/**
	 * Register module hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'init', array( Installer::class, 'maybeInstall' ), 1 );
		$loader->addAction( LogCleanup::HOOK, array( LogCleanup::class, 'run' ) );

		( new Handler() )->register( $loader );
		( new NotFoundLogger() )->register( $loader );
		( new SlugWatcher() )->register( $loader );

		if ( defined( 'WP_CLI' ) && WP_CLI && is_callable( array( 'WP_CLI', 'add_command' ) ) ) {
			call_user_func( array( 'WP_CLI', 'add_command' ), 'seomila redirect', Cli::class );
		}

		if ( is_admin() ) {
			( new RedirectsAdmin( $loader ) )->register();
		}
	}
}
