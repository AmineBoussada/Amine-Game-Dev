<?php
/**
 * Inventory & suppliers (Phase 7) integration checks against real WordPress + WooCommerce,
 * including the cost-leak checks. FICTIONAL products, suppliers, costs and customers only.
 * Run from the folder that contains wordpress/ (test server on 127.0.0.1:8080):  php inventory-integration.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Core\Migrator;
use DecoStore\Core\Schema;
use DecoStore\Core\Settings;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\DeliverySettings;
use DecoStore\Delivery\GeoRepository;
use DecoStore\Delivery\Money;
use DecoStore\Delivery\RateRepository;
use DecoStore\Forms\FormRepository;
use DecoStore\Inventory\Availability;
use DecoStore\Inventory\AvailabilityService;
use DecoStore\Inventory\Costs;
use DecoStore\Inventory\Ledger;
use DecoStore\Inventory\OrderHooks;
use DecoStore\Inventory\PurchaseService;
use DecoStore\Inventory\Reconciler;
use DecoStore\Inventory\SupplierRepository;
use DecoStore\Orders\Checkout;
use DecoStore\Orders\Confirmation;
use DecoStore\Orders\Token;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$hpos = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
echo 'Order storage: ' . ( $hpos ? 'HPOS tables' : 'legacy posts' ) . "\n";

$d     = DeliveryService::decimals();
$u     = (int) pow( 10, $d );
$mails = array();
add_filter(
	'pre_wp_mail',
	static function ( $null, $atts ) use ( &$mails ) {
		$mails[] = $atts;
		return true;
	},
	10,
	2
);
$admin   = get_user_by( 'login', 'admin' );
$manager = get_user_by( 'login', 'manager' );
if ( ! $admin || ! $manager ) {
	echo "Run users-setup.php first (admin + manager users).\n";
	exit( 1 );
}

// ---- Fixtures (fictional).
$settings_backup = get_option( Settings::OPTION );
$delivery_backup = get_option( DeliverySettings::OPTION );
$s                           = Settings::all();
$s['max_attempts_per_ip']    = 200;
$s['duplicate_window_hours'] = 0;
$s['cost_method']            = 'manual';
update_option( Settings::OPTION, $s );
$ds                               = DeliverySettings::all();
$ds['methods']['home']['enabled'] = '1';
$ds['free_threshold']             = '';
update_option( DeliverySettings::OPTION, $ds );
$w = GeoRepository::upsert_wilaya( '94', 'ولاية تجريبية للمخزون' );
$w = is_array( $w ) ? $w['id'] : $w;
GeoRepository::set_active( $w, true );
$c = GeoRepository::upsert_commune( $w, '9401', 'بلدية تجريبية للمخزون' );
$c = is_array( $c ) ? $c['id'] : $c;
GeoRepository::set_active( $c, true );
RateRepository::upsert( 'home', $w, 500 * $u, true, $d );

$mk = static function ( $name, $qty ) {
	$p = new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_regular_price( '2000' );
	if ( null !== $qty ) {
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $qty );
	}
	return $p->save();
};
$pid      = $mk( 'منتج مخزون تجريبي', 10 );
$sup_pid  = $mk( 'منتج من المورد تجريبي', 1 );
$free_pid = $mk( 'منتج مورد بلا تتبع تجريبي', null );
$created  = array();
$run_ip   = '198.51.100.' . wp_rand( 1, 254 );

function order_for( $product_id, $qty ) {
	global $w, $c, $created, $run_ip;
	$r = Checkout::submit(
		array(
			'token'           => Token::issue( $product_id, FormRepository::default_id(), time() - 30, Checkout::secret(), bin2hex( random_bytes( 4 ) ) ),
			'idempotency_key' => rtrim( strtr( base64_encode( random_bytes( 18 ) ), '+/', '-_' ), '=' ),
			'product_id'      => $product_id,
			'qty'             => $qty,
			'fields'          => array(
				'full_name'       => 'زبون مخزون تجريبي',
				'phone'           => '0555 98 76 54',
				'wilaya'          => (string) $w,
				'commune'         => (string) $c,
				'delivery_method' => 'home',
				'address'         => 'حي تجريبي',
				'note'            => '',
			),
		),
		$run_ip,
		time()
	);
	if ( ! empty( $r['body']['order_id'] ) ) {
		$created[ $r['body']['order_id'] ] = true;
	}
	return $r;
}
function moves( $product_id ) {
	return Ledger::query( array( 'product_id' => $product_id ), 1, 100 )['rows'];
}

// ---- 1. Migration.
check( 4 <= (int) get_option( Migrator::OPTION ) && Schema::tables_exist(), 'migration 4 (or later): purchase and ledger tables exist' );
Migrator::run( 3 );
check( Schema::tables_exist() && 4 <= (int) get_option( Migrator::OPTION ), 'migration 4 re-run is harmless (idempotent)' );
check( post_type_exists( SupplierRepository::POST_TYPE ) && ! get_post_type_object( SupplierRepository::POST_TYPE )->public && ! get_post_type_object( SupplierRepository::POST_TYPE )->show_in_rest, 'supplier post type is private and not in REST' );
$sup_count = count( SupplierRepository::all() );
Migrator::migrate_4();
check( count( SupplierRepository::all() ) === $sup_count, 'no supplier is created by the plugin' );

// ---- 2. Ledger on product-screen style changes.
$p = wc_get_product( $pid );
$p->set_stock_quantity( 7 );
$p->save();
$m = moves( $pid );
check( 2 === count( $m ) && 10 === (int) $m[1]['delta'] && -3 === (int) $m[0]['delta'] && 'correction' === $m[0]['reason'] && 7 === (int) $m[0]['balance_after'], 'initial stock +10 and edit 10 → 7 (-3, correction, balance 7) recorded' );
wc_update_product_stock( $pid, 2, 'increase' );
$m = moves( $pid );
check( 3 === count( $m ) && 2 === (int) $m[0]['delta'] && 9 === (int) $m[0]['balance_after'], 'API increase +2 recorded, balance 9' );
$p = wc_get_product( $pid );
$p->set_name( 'منتج مخزون تجريبي' );
$p->save();
check( 3 === count( moves( $pid ) ), 'saving without a stock change records nothing' );

// ---- 3. Cost and order snapshot.
$p = wc_get_product( $pid );
Costs::set( $p, 98761 * $u );
check( 98761 * $u === Costs::own( wc_get_product( $pid ) ) && 1 === count( Costs::log( wc_get_product( $pid ) ) ), 'cost saved and logged' );
$mails = array();
$r     = order_for( $pid, 2 );
check( 201 === $r['status'], 'order created' );
$order = wc_get_order( $r['body']['order_id'] );
$line  = current( $order->get_items( 'line_item' ) );
check( Money::to_minor( (string) $line->get_meta( '_ds_unit_cost_snapshot' ), $d ) === 98761 * $u, 'line keeps the unit cost at order time' );
$m = moves( $pid );
check( 'order' === $m[0]['reason'] && -2 === (int) $m[0]['delta'] && (int) $m[0]['ref_id'] === $order->get_id() && 7 === (int) $m[0]['balance_after'], 'order stock reduction recorded with the order reference' );
check( '' === (string) $order->get_meta( OrderHooks::FLAG ) && '' === (string) $line->get_meta( '_ds_proc_status' ), 'in-stock product: nothing to buy' );
Costs::set( wc_get_product( $pid ), 98762 * $u );
$line = current( wc_get_order( $order->get_id() )->get_items( 'line_item' ) );
check( Money::to_minor( (string) $line->get_meta( '_ds_unit_cost_snapshot' ), $d ) === 98761 * $u, 'later cost change does not change the order (snapshot)' );

// Leak checks on this order: e-mails, confirmation page, REST.
$leak = static function ( $text ) use ( $d, $u ) {
	$text = (string) $text;
	return false !== strpos( $text, '_ds_purchase_cost' ) || false !== strpos( $text, '_ds_unit_cost_snapshot' ) || false !== strpos( $text, '98761' ) || false !== strpos( $text, '98762' ) || false !== strpos( $text, '98763' ) || false !== strpos( $text, 'مورد سري تجريبي' );
};
$mail_text = wp_json_encode( $mails, JSON_UNESCAPED_UNICODE );
check( count( $mails ) >= 1 && ! $leak( $mail_text ), 'e-mails sent for the order carry no cost' );
check( ! $leak( Confirmation::html( $order ) ), 'confirmation page carries no cost' );

// ---- 4. Cancel → stock restored ("return").
$order = wc_get_order( $order->get_id() );
$order->update_status( 'cancelled' );
$m = moves( $pid );
check( 'return' === $m[0]['reason'] && 2 === (int) $m[0]['delta'] && 9 === (int) $m[0]['balance_after'], 'cancelled order: stock restored and recorded as return' );

// ---- 5. Unavailable.
$p = wc_get_product( $pid );
AvailabilityService::apply( $p, Availability::UNAVAILABLE, '' );
$p->save();
check( ! wc_get_product( $pid )->is_in_stock(), 'unavailable: WooCommerce says out of stock (stock 9 untouched)' );
check( 9 === wc_get_product( $pid )->get_stock_quantity(), 'unavailable does not change the stock quantity' );
$r = order_for( $pid, 1 );
check( 201 !== $r['status'] && empty( $r['body']['order_id'] ), 'unavailable product cannot be ordered' );
$p = wc_get_product( $pid );
AvailabilityService::apply( $p, Availability::IN_STOCK, '' );
$p->save();
check( wc_get_product( $pid )->is_in_stock(), 'back to in stock' );

// ---- 6. From supplier.
$sp = wc_get_product( $sup_pid );
AvailabilityService::apply( $sp, Availability::FROM_SUPPLIER, 'يصل خلال 5 إلى 7 أيام (نص تجريبي)' );
$sp->save();
$fp = wc_get_product( $free_pid );
AvailabilityService::apply( $fp, Availability::FROM_SUPPLIER, '' );
$fp->save();
$r1 = order_for( $sup_pid, 3 );
check( 201 === $r1['status'], 'supplier product: order accepted with only 1 in stock' );
$o1 = wc_get_order( $r1['body']['order_id'] );
$l1 = current( $o1->get_items( 'line_item' ) );
check( 'pending' === $l1->get_meta( '_ds_proc_status' ) && 2 === (int) $l1->get_meta( '_ds_proc_qty' ), 'line waits for 2 from the supplier (3 ordered, 1 on hand)' );
check( '1' === $o1->get_meta( OrderHooks::FLAG ), 'order flagged as needing a purchase' );
$flags = json_decode( (string) $o1->get_meta( '_ds_flags' ), true );
check( empty( $flags['stock_oversold'] ), 'not flagged as oversold' );
check( 'processing' === $o1->get_status(), 'order status unchanged by procurement (Q16)' );
check( -2 === wc_get_product( $sup_pid )->get_stock_quantity(), 'stock goes to -2 (WooCommerce backorder accounting)' );
$r2 = order_for( $free_pid, 2 );
$o2 = wc_get_order( $r2['body']['order_id'] );
$l2 = current( $o2->get_items( 'line_item' ) );
check( 201 === $r2['status'] && 2 === (int) $l2->get_meta( '_ds_proc_qty' ), 'untracked supplier product: the whole quantity is to buy' );
$r3 = order_for( $free_pid, 1 );
$o3 = wc_get_order( $r3['body']['order_id'] );
$waiting = OrderHooks::waiting_lines();
$ids     = wp_list_pluck( $waiting, 'item_id' );
check( in_array( $l1->get_id(), $ids, true ) && in_array( $l2->get_id(), $ids, true ), 'waiting list shows both lines' );
$html = wp_remote_retrieve_body( wp_remote_get( get_permalink( $sup_pid ), array( 'timeout' => 30 ) ) );
check( false !== strpos( $html, 'يصل خلال 5 إلى 7 أيام' ) && false !== strpos( $html, 'ds-order__lead' ), 'owner lead-time text shown above the order form' );
$html2 = wp_remote_retrieve_body( wp_remote_get( get_permalink( $free_pid ), array( 'timeout' => 30 ) ) );
check( false === strpos( $html2, 'ds-order__lead' ), 'no lead text typed: nothing shown (nothing invented)' );

// ---- 7. Suppliers.
$bad = SupplierRepository::normalize( array( 'name' => '  ', 'email' => 'x' ) );
check( in_array( 'name_required', $bad['errors'], true ) && in_array( 'bad_email', $bad['errors'], true ), 'supplier validation: name required, email checked' );
$ok  = SupplierRepository::normalize( array( 'name' => 'مورد سري تجريبي', 'phone' => '٠٥٥٥ ١١ ٢٢ ٣٣', 'notes' => '<script>x</script>ملاحظة' ) );
$sid = SupplierRepository::save( 0, $ok['data'] );
$sup = SupplierRepository::get( $sid );
check( $sid && '0555 11 22 33' === $sup['phone'] && false === strpos( $sup['notes'], '<script>' ), 'supplier saved (digits normalised, notes cleaned)' );
$sid2 = SupplierRepository::save( 0, SupplierRepository::normalize( array( 'name' => 'مورد بلا تاريخ تجريبي' ) )['data'] );
$sp   = wc_get_product( $sup_pid );
$sp->update_meta_data( '_ds_supplier_id', $sid );
$sp->save();
$waiting = OrderHooks::waiting_lines();
$row     = current( wp_list_filter( $waiting, array( 'item_id' => $l1->get_id() ) ) );
check( $row && $sid === $row['supplier_id'], 'waiting line grouped under the product\'s supplier' );

// ---- 8. Purchases: validation, partial and full receipt, cost methods.
$v = PurchaseService::validate( array( 'supplier_id' => 0, 'purchased_at' => '2026-02-30' ), array( array( 'product_id' => $sup_pid, 'qty' => 0 ) ) );
check( ! array_diff( array( 'supplier_required', 'bad_date', 'bad_qty' ), $v['errors'] ), 'purchase validation (supplier, date, quantity)' );
$v = PurchaseService::validate( array( 'supplier_id' => $sid, 'purchased_at' => '2026-11-29' ), array( array( 'product_id' => $sup_pid, 'variation_id' => 0, 'qty' => 2, 'unit_cost' => 'abc' ) ) );
check( in_array( 'bad_cost', $v['errors'], true ), 'purchase validation: bad cost' );
$s                = Settings::all();
$s['cost_method'] = 'weighted_average';
update_option( Settings::OPTION, $s );
$v = PurchaseService::validate(
	array( 'supplier_id' => $sid, 'reference' => 'FAC-تجريبي-1', 'purchased_at' => '2026-11-29' ),
	array( array( 'product_id' => $sup_pid, 'variation_id' => 0, 'qty' => 2, 'unit_cost' => '61013', 'items' => array( $l1->get_id() ) ) )
);
check( ! $v['errors'], 'valid purchase' );
$batch = PurchaseService::create( $v );
$lot   = current( wp_list_filter( PurchaseService::lots(), array( 'batch' => $batch ) ) );
$l1    = WC_Order_Factory::get_order_item( $l1->get_id() );
check( 'ordered' === $l1->get_meta( '_ds_proc_status' ) && (int) $l1->get_meta( '_ds_proc_lot' ) === $lot['id'], 'order line linked to the purchase (ordered)' );
check( '' === PurchaseService::receive( $lot['id'], 1, true ), 'partial receipt (1 of 2)' );
check( -1 === wc_get_product( $sup_pid )->get_stock_quantity(), 'received goods added to stock (-2 → -1)' );
$pm = moves( $sup_pid );
check( 'purchase' === $pm[0]['reason'] && 1 === (int) $pm[0]['delta'] && 'lot' === $pm[0]['ref_type'], 'receipt recorded in the ledger as purchase' );
$l1 = WC_Order_Factory::get_order_item( $l1->get_id() );
check( 'ordered' === $l1->get_meta( '_ds_proc_status' ), 'line still waiting (needs 2)' );
check( 61013 * $u === Costs::own( wc_get_product( $sup_pid ) ), 'weighted average after first receipt = 61013' );
check( 'bad_qty' === PurchaseService::receive( $lot['id'], 5, true ), 'cannot receive more than ordered' );
check( '' === PurchaseService::receive( $lot['id'], 1, true ) && 'received' === PurchaseService::lot( $lot['id'] )['status'], 'second receipt completes the lot' );
$l1 = WC_Order_Factory::get_order_item( $l1->get_id() );
check( 'received' === $l1->get_meta( '_ds_proc_status' ) && '' === (string) wc_get_order( $o1->get_id() )->get_meta( OrderHooks::FLAG ), 'line received, order no longer waiting' );
check( 'processing' === wc_get_order( $o1->get_id() )->get_status(), 'order status still untouched' );
check( 'lot_closed' === PurchaseService::receive( $lot['id'], 1, true ), 'closed lot refuses more receipts' );
$v2 = PurchaseService::validate( array( 'supplier_id' => $sid, 'purchased_at' => '2026-11-29' ), array( array( 'product_id' => $sup_pid, 'variation_id' => 0, 'qty' => 2, 'unit_cost' => '71019' ) ) );
$b2 = PurchaseService::create( $v2 );
$lt2 = current( wp_list_filter( PurchaseService::lots(), array( 'batch' => $b2 ) ) );
PurchaseService::receive( $lt2['id'], 2, false );
check( 66016 * $u === Costs::own( wc_get_product( $sup_pid ) ), 'weighted average (2×61013 + 2×71019) / 4 = 66016' );
check( 0 === wc_get_product( $sup_pid )->get_stock_quantity(), 'receipt without "to stock" leaves the stock alone (-2 + 1 + 1 + 0 = 0)' );
$log = Costs::log( wc_get_product( $sup_pid ) );
check( 'purchase' === $log[0]['source'] && 66016 * $u === Money::to_minor( (string) $log[0]['new'], $d ) && 61013 * $u === Money::to_minor( (string) $log[0]['old'], $d ), 'derived cost change logged as "purchase" (old → new)' );
$s['cost_method'] = 'last_purchase';
update_option( Settings::OPTION, $s );
Costs::recompute( $sup_pid, 0 );
check( 71019 * $u === Costs::own( wc_get_product( $sup_pid ) ), 'last purchase method = 71019' );
$s['cost_method'] = 'manual';
update_option( Settings::OPTION, $s );

// Cancel a lot: its line waits again; a lot with receipts cannot be cancelled.
$v3  = PurchaseService::validate( array( 'supplier_id' => $sid, 'purchased_at' => '2026-11-29' ), array( array( 'product_id' => $free_pid, 'variation_id' => 0, 'qty' => 2, 'unit_cost' => '', 'items' => array( $l2->get_id() ) ) ) );
$b3  = PurchaseService::create( $v3 );
$lt3 = current( wp_list_filter( PurchaseService::lots(), array( 'batch' => $b3 ) ) );
check( 'ordered' === WC_Order_Factory::get_order_item( $l2->get_id() )->get_meta( '_ds_proc_status' ), 'second line ordered' );
check( PurchaseService::cancel( $lt3['id'] ) && 'pending' === WC_Order_Factory::get_order_item( $l2->get_id() )->get_meta( '_ds_proc_status' ), 'cancelled lot: line back to pending' );
check( ! PurchaseService::cancel( $lot['id'] ), 'received lot cannot be cancelled' );
check( null === PurchaseService::lot( $lt3['id'] )['unit_cost_minor'], 'purchase without cost stored as unknown (not 0)' );

// Cancelled order: pending lines are cancelled.
wc_get_order( $o3->get_id() )->update_status( 'cancelled' );
$l3 = current( wc_get_order( $o3->get_id() )->get_items( 'line_item' ) );
check( 'cancelled' === $l3->get_meta( '_ds_proc_status' ) && '' === (string) wc_get_order( $o3->get_id() )->get_meta( OrderHooks::FLAG ), 'cancelled order: its waiting line is cancelled' );

// Supplier history.
check( ! SupplierRepository::delete( $sid ) && SupplierRepository::get( $sid ), 'supplier with history cannot be deleted' );
check( SupplierRepository::set_archived( $sid, true ) && 'archived' === SupplierRepository::get( $sid )['status'] && ! isset( SupplierRepository::choices()[ $sid ] ), 'archived supplier hidden from new choices' );
check( in_array( 'supplier_required', PurchaseService::validate( array( 'supplier_id' => $sid, 'purchased_at' => '2026-11-29' ), array( array( 'product_id' => $sup_pid, 'qty' => 1 ) ) )['errors'], true ), 'no new purchase from an archived supplier' );
SupplierRepository::set_archived( $sid, false );
check( SupplierRepository::delete( $sid2 ) && null === SupplierRepository::get( $sid2 ), 'supplier without history can be deleted' );

// ---- 9. Variations inherit availability.
$var = new WC_Product_Variable();
$var->set_name( 'منتج متغير مخزون تجريبي' );
$attr = new WC_Product_Attribute();
$attr->set_name( 'المقاس' );
$attr->set_options( array( 'صغير', 'كبير' ) );
$attr->set_visible( true );
$attr->set_variation( true );
$var->set_attributes( array( $attr ) );
$vpid = $var->save();
$vs   = array();
foreach ( array( 'صغير', 'كبير' ) as $opt ) {
	$vv = new WC_Product_Variation();
	$vv->set_parent_id( $vpid );
	$vv->set_attributes( array( sanitize_title( 'المقاس' ) => $opt ) );
	$vv->set_regular_price( '1000' );
	$vv->set_manage_stock( true );
	$vv->set_stock_quantity( 0 );
	$vs[] = $vv->save();
}
WC_Product_Variable::sync( $vpid );
$vp = wc_get_product( $vpid );
AvailabilityService::apply( $vp, Availability::FROM_SUPPLIER, '' );
$vp->save();
$v0 = wc_get_product( $vs[0] );
check( Availability::FROM_SUPPLIER === AvailabilityService::state( $v0 ) && $v0->is_in_stock(), 'variation without its own state follows its product (from supplier, orderable at 0 stock)' );
AvailabilityService::apply( $v0, Availability::UNAVAILABLE, '' );
$v0->save();
check( ! wc_get_product( $vs[0] )->is_in_stock() && wc_get_product( $vs[1] )->is_in_stock(), 'variation with its own state (unavailable) overrides it' );
Costs::set( wc_get_product( $vpid ), 300 * $u );
check( 300 * $u === Costs::effective( wc_get_product( $vs[1] ) ), 'variation without its own cost uses the product cost' );

// ---- 10. Reconciliation.
global $wpdb;
$wpdb->update( $wpdb->postmeta, array( 'meta_value' => '42' ), array( 'post_id' => $pid, 'meta_key' => '_stock' ) ); // phpcs:ignore -- Simulates a change outside WooCommerce.
wp_cache_flush();
$stock = array( $pid . ':0' => (int) wc_get_product( $pid )->get_stock_quantity() );
$rec   = Reconciler::compare( Ledger::last_balances(), $stock );
check( 1 === count( $rec['drift'] ) && 33 === $rec['drift'][0]['diff'], 'reconciliation finds the stock changed outside WooCommerce (9 → 42)' );
check( 42 === (int) wc_get_product( $pid )->get_stock_quantity(), 'report only: nothing corrected' );

// ---- 11. Cost protection.
Costs::set( wc_get_product( $pid ), 98762 * $u ); // Same value: no change, no log entry.
$sp = wc_get_product( $sup_pid );
$sp->update_meta_data( '_ds_supplier_id', $sid );
$sp->save();
// Storefront.
$page = wp_remote_retrieve_body( wp_remote_get( get_permalink( $pid ), array( 'timeout' => 30 ) ) );
$page2 = wp_remote_retrieve_body( wp_remote_get( get_permalink( $sup_pid ), array( 'timeout' => 30 ) ) );
check( '' !== $page && ! $leak( $page ) && false === strpos( $page2, 'مورد سري تجريبي' ) && false === strpos( $page2, '_ds_' ), 'public product pages: no cost, no supplier' );
$store = wp_remote_retrieve_body( wp_remote_get( rest_url( 'wc/store/v1/products/' . $pid ), array( 'timeout' => 30 ) ) );
check( '' !== $store && ! $leak( $store ), 'Store API (public): no cost' );
// REST as shop manager.
wp_set_current_user( $manager->ID );
$res  = rest_do_request( new WP_REST_Request( 'GET', '/wc/v3/products/' . $pid ) );
$res2 = rest_do_request( new WP_REST_Request( 'GET', '/wc/v3/products/' . $sup_pid ) );
$res3 = rest_do_request( new WP_REST_Request( 'GET', '/wc/v3/orders/' . $o1->get_id() ) );
$json = wp_json_encode( array( $res->get_data(), $res2->get_data(), $res3->get_data() ), JSON_UNESCAPED_UNICODE );
check( 200 === $res->get_status() && 200 === $res3->get_status() && false === strpos( $json, '_ds_' ) && ! $leak( $json ) && false === strpos( $json, '66016' ) && false === strpos( $json, '71019' ), 'WooCommerce REST for a shop manager: no cost or supplier key (product, order, lines)' );
// Writes as shop manager are refused at every path.
$mp = wc_get_product( $pid );
$mp->update_meta_data( '_ds_purchase_cost', '1' );
$mp->save();
check( 98762 * $u === Costs::own( wc_get_product( $pid ) ), 'shop manager cannot change the cost through the product API' );
update_post_meta( $pid, '_ds_purchase_cost', '2' );
delete_post_meta( $pid, '_ds_purchase_cost' );
wp_cache_flush();
check( 98762 * $u === Costs::own( wc_get_product( $pid ) ), 'shop manager cannot change or delete the cost through post meta' );
$req = new WP_REST_Request( 'PUT', '/wc/v3/products/' . $pid );
$req->set_body_params( array( 'meta_data' => array( array( 'key' => '_ds_purchase_cost', 'value' => '3' ), array( 'key' => '_ds_supplier_id', 'value' => '999' ) ) ) );
rest_do_request( $req );
wp_cache_flush();
check( 98762 * $u === Costs::own( wc_get_product( $pid ) ) && '' === (string) wc_get_product( $pid )->get_meta( '_ds_supplier_id' ), 'shop manager cannot set cost or supplier through the REST API' );
$item = WC_Order_Factory::get_order_item( $l1->get_id() );
$item->update_meta_data( '_ds_unit_cost_snapshot', '1' );
$item->save();
check( '1' !== (string) WC_Order_Factory::get_order_item( $l1->get_id() )->get_meta( '_ds_unit_cost_snapshot' ), 'shop manager cannot rewrite an order line cost snapshot' );
// A signed-in shop manager can still place an order (snapshot written by Déco Store itself).
$rm = order_for( $pid, 1 );
$lm = $rm['status'] === 201 ? current( wc_get_order( $rm['body']['order_id'] )->get_items( 'line_item' ) ) : null;
check( $lm && Money::to_minor( (string) $lm->get_meta( '_ds_unit_cost_snapshot' ), $d ) === 98762 * $u, 'order placed while signed in as shop manager still gets its cost snapshot' );
check( ! current_user_can( 'ds_view_costs' ) && ! current_user_can( 'ds_manage_suppliers' ) && current_user_can( 'ds_manage_inventory' ), 'shop manager: inventory yes, costs and suppliers no (default)' );
wp_set_current_user( $admin->ID );
$ap = wc_get_product( $pid );
Costs::set( $ap, 98763 * $u );
check( 98763 * $u === Costs::own( wc_get_product( $pid ) ), 'administrator can change the cost' );
// Product CSV export with custom meta.
require_once WC_ABSPATH . 'includes/export/class-wc-product-csv-exporter.php';
$exporter = new WC_Product_CSV_Exporter();
$exporter->enable_meta_export( true );
$exporter->set_product_ids_to_export( array( $pid, $sup_pid ) );
$exporter->prepare_data_to_export();
$rp   = new ReflectionProperty( $exporter, 'row_data' );
$rp->setAccessible( true );
$csv  = wp_json_encode( array( $rp->getValue( $exporter ), $exporter->get_column_names() ), JSON_UNESCAPED_UNICODE );
check( false === strpos( $csv, '_ds_' ) && ! $leak( $csv ) && false === strpos( $csv, '71019' ) && false === strpos( $csv, 'مورد سري' ), 'product CSV export (with custom meta): no Déco Store meta' );
$hidden = \DecoStore\Admin\OrderAdmin::hidden_item_meta( array() );
check( ! array_diff( array( '_ds_unit_cost_snapshot', '_ds_proc_status', '_ds_proc_qty', '_ds_proc_lot' ), $hidden ), 'order screen hides the inventory line meta' );
$notes = wp_json_encode( wc_get_order_notes( array( 'order_id' => $o1->get_id() ) ), JSON_UNESCAPED_UNICODE );
check( ! $leak( $notes ) && false === strpos( $notes, '66016' ) && false === strpos( $notes, '61013' ), 'order notes carry no cost' );
wp_set_current_user( 0 );

// ---- Cleanup.
foreach ( array_keys( $created ) as $oid ) {
	$o = wc_get_order( $oid );
	if ( $o ) {
		$o->delete( true );
	}
}
foreach ( array_merge( array( $pid, $sup_pid, $free_pid, $vpid ), $vs ) as $id ) {
	$wpdb->delete( Ledger::table(), array( 'product_id' => $id ) );
	$wpdb->delete( PurchaseService::table(), array( 'product_id' => $id ) );
	wp_delete_post( $id, true );
}
wp_delete_post( $sid, true );
update_option( Settings::OPTION, $settings_backup );
update_option( DeliverySettings::OPTION, $delivery_backup );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
