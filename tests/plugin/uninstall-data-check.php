<?php
/**
 * Uninstall with "delete data" ticked removes Déco Store data (forms, offers,
 * suppliers, purchases, stock ledger, inventory and cost meta, idempotency rows, schedule, settings) and never touches WooCommerce orders.
 * Restores the plugin's data afterwards. php uninstall-data-check.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';
wp_set_current_user( 1 );

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$offer = DecoStore\Offers\OfferRepository::create( DecoStore\Offers\OfferSchema::normalize( array( 'label' => 'x', 'type' => 'custom_rule', 'action' => array( 'type' => 'free_delivery' ) ) )['definition'] );
add_option( 'ds_idem_uninstall_test', 'processing:1', '', 'no' );
update_option( 'ds_reports_version', 7, false );
set_transient( 'ds_rep_uninstall_test', array( 'rows' => array() ), 600 );
$lp_product = new WC_Product_Simple();
$lp_product->set_name( 'منتج إلغاء تثبيت تجريبي' );
$lp_pid = $lp_product->save();
DecoStore\Landing\Repository::save_draft( wc_get_product( $lp_pid ), 'yes', DecoStore\Landing\LandingConfig::defaults() );
DecoStore\Landing\Repository::publish( wc_get_product( $lp_pid ) );
DecoStore\Orders\Module::schedule();
$sup_id = DecoStore\Inventory\SupplierRepository::save( 0, DecoStore\Inventory\SupplierRepository::normalize( array( 'name' => 'مورد إلغاء تثبيت تجريبي' ) )['data'] );
$inv    = wc_get_product( $lp_pid );
DecoStore\Inventory\AvailabilityService::apply( $inv, 'from_supplier', 'نص تجريبي' );
$inv->update_meta_data( '_ds_supplier_id', $sup_id );
$inv->save();
DecoStore\Inventory\Costs::set( wc_get_product( $lp_pid ), 100 );
DecoStore\Inventory\Ledger::record( $lp_pid, 0, 1, 'manual', 'test', 0, 1 );
$order = wc_create_order();
$order->update_meta_data( '_ds_source', 'landing_page' );
$order->save();
check( $offer && wp_next_scheduled( 'ds_core_daily' ) && $sup_id && '' !== get_post_meta( $lp_pid, '_ds_purchase_cost', true ), 'fixtures ready' );

$o                             = get_option( 'ds_core_settings', array() );
$o['delete_data_on_uninstall'] = true;
update_option( 'ds_core_settings', $o );
define( 'WP_UNINSTALL_PLUGIN', 'deco-store-core/deco-store-core.php' );
require WP_PLUGIN_DIR . '/deco-store-core/uninstall.php';
wp_cache_flush();

check( ! get_post( $offer ), 'offers deleted' );
check( 0 === count( get_posts( array( 'post_type' => 'ds_form', 'post_status' => 'any', 'numberposts' => 1 ) ) ), 'forms deleted' );
check( false === get_option( 'ds_idem_uninstall_test', false ), 'idempotency rows deleted' );
check( ! wp_next_scheduled( 'ds_core_daily' ), 'daily schedule removed' );
check( false === get_option( 'ds_reports_version', false ) && false === get_transient( 'ds_rep_uninstall_test' ), 'report cache removed' );
check( false === get_option( 'ds_core_settings', false ), 'settings deleted' );
check( (bool) wc_get_order( $order->get_id() ), 'WooCommerce orders are never deleted' );
clean_post_cache( $lp_pid );
check( '' === get_post_meta( $lp_pid, '_ds_lp_config', true ) && '' === get_post_meta( $lp_pid, '_ds_lp_enabled', true ) && get_post( $lp_pid ), 'landing page meta deleted, products kept' );
check( ! get_post( $sup_id ), 'suppliers deleted' );
$inv_meta = array( '_ds_availability', '_ds_lead_time_text', '_ds_supplier_id', '_ds_purchase_cost', '_ds_cost_log' );
check( ! array_filter( array_map( static function ( $k ) use ( $lp_pid ) { return get_post_meta( $lp_pid, $k, true ); }, $inv_meta ) ), 'availability, supplier and cost meta deleted' );
check( ! DecoStore\Core\Schema::tables_exist(), 'Déco Store tables dropped (including purchases and ledger)' );
wp_delete_post( $lp_pid, true );

// Restore the test site.
$order->delete( true );
DecoStore\Core\Activator::activate();
DecoStore\Core\Migrator::maybe_run();
DecoStore\Forms\FormRepository::ensure_default();
check( DecoStore\Core\Schema::tables_exist(), 'test site restored (tables recreated)' );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
