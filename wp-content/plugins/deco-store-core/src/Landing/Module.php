<?php
/**
 * Landing pages module wiring.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

use DecoStore\Admin\ProductLandingBox;

defined( 'ABSPATH' ) || exit;

/**
 * Front routing and the product screen box.
 */
class Module {

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function init() {
		Router::init();
		if ( is_admin() ) {
			ProductLandingBox::init();
		}
	}
}
