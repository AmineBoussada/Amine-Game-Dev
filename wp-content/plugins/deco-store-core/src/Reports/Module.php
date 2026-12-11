<?php
/**
 * Reports module wiring (Phase 8).
 *
 * @package DecoStore
 */

namespace DecoStore\Reports;

use DecoStore\Admin\ReportsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the cache invalidation and the admin screen.
 */
class Module {

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function init() {
		OrderRows::init();
		if ( is_admin() ) {
			add_action( 'ds_core_admin_menu', array( ReportsPage::class, 'register_menu' ) );
			ReportsPage::init();
		}
	}
}
