<?php
/**
 * Legal pages module wiring.
 *
 * @package DecoStore
 */

namespace DecoStore\Legal;

use DecoStore\Admin\LegalPage;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the admin screen.
 */
class Module {

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'ds_core_admin_menu', array( LegalPage::class, 'register_menu' ) );
			LegalPage::init();
		}
	}
}
