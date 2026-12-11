<?php
/**
 * Tracking module wiring.
 *
 * @package DecoStore
 */

namespace DecoStore\Tracking;

use DecoStore\Admin\TrackingPage;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks everything.
 */
class Module {

	/**
	 * Init.
	 *
	 * @return void
	 */
	public static function init() {
		Frontend::init();
		Sender::init();
		if ( is_admin() ) {
			add_action( 'ds_core_admin_menu', array( TrackingPage::class, 'register_menu' ) );
			TrackingPage::init();
		}
	}
}
