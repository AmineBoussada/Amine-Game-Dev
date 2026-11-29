<?php
/**
 * Inventory and suppliers module wiring (Phase 7).
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Admin\InventoryPage;
use DecoStore\Admin\ProductInventoryBox;
use DecoStore\Admin\SuppliersPage;

defined( 'ABSPATH' ) || exit;

/**
 * Registers hooks, the supplier post type and the admin screens.
 */
class Module {

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( SupplierRepository::class, 'register_post_type' ), 5 );
		CostGuard::init();
		AvailabilityService::init();
		Ledger::init();
		OrderHooks::init();
		if ( is_admin() ) {
			add_action( 'ds_core_admin_menu', array( InventoryPage::class, 'register_menu' ) );
			add_action( 'ds_core_admin_menu', array( SuppliersPage::class, 'register_menu' ) );
			InventoryPage::init();
			SuppliersPage::init();
			ProductInventoryBox::init();
		}
	}
}
