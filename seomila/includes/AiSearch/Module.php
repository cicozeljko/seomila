<?php
/**
 * Module wiring.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch;

use SeoMila\AiSearch\Admin\AiAdmin;
use SeoMila\AiSearch\Llms\LlmsTxt;
use SeoMila\Core\Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the AI Search module.
 *
 * The llms.txt route is registered on every request (one early return when the
 * query variable is absent); the admin screens load only in the dashboard.
 */
final class Module {

	/**
	 * Register the module.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		( new LlmsTxt() )->register( $loader );

		if ( ! is_admin() ) {
			return;
		}

		( new AiAdmin( $loader ) )->register();
	}
}
