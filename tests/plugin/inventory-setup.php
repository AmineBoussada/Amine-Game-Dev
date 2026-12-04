<?php
/**
 * Fixtures for inventory-admin-ui.js (FICTIONAL data).
 * php inventory-setup.php setup | order | state | cleanup
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Core\Settings;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\DeliverySettings;
use DecoStore\Delivery\GeoRepository;
use DecoStore\Delivery\RateRepository;
use DecoStore\Inventory\Availability;
use DecoStore\Inventory\AvailabilityService;
use DecoStore\Inventory\Costs;
use DecoStore\Inventory\Ledger;
use DecoStore\Inventory\PurchaseService;
use DecoStore\Inventory\SupplierRepository;

$cmd   = isset( $argv[1] ) ? $argv[1] : 'setup';
$state = get_option( 'ds_test_inventory_ui', array() );

if ( 'setup' === $cmd ) {
	$s                        = Settings::all();
	$s['max_attempts_per_ip'] = 200;
	update_option( 'ds_test_inventory_settings', get_option( Settings::OPTION ) );
	update_option( Settings::OPTION, $s );
	$ds                               = DeliverySettings::all();
	$ds['methods']['home']['enabled'] = '1';
	update_option( DeliverySettings::OPTION, $ds );
	$w = GeoRepository::upsert_wilaya( '95', 'ولاية تجريبية لشاشة المخزون' );
	$w = is_array( $w ) ? $w['id'] : $w;
	GeoRepository::set_active( $w, true );
	$c = GeoRepository::upsert_commune( $w, '9501', 'بلدية تجريبية لشاشة المخزون' );
	$c = is_array( $c ) ? $c['id'] : $c;
	GeoRepository::set_active( $c, true );
	RateRepository::upsert( 'home', $w, 400 * pow( 10, DeliveryService::decimals() ), true, DeliveryService::decimals() );
	$p = new WC_Product_Simple();
	$p->set_name( 'مزهرية مخزون تجريبية' );
	$p->set_regular_price( '2500' );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( 5 );
	$p->set_low_stock_amount( 10 );
	$pid = $p->save();
	$q = new WC_Product_Simple();
	$q->set_name( 'سجادة من المورد تجريبية' );
	$q->set_regular_price( '9000' );
	$q->set_manage_stock( true );
	$q->set_stock_quantity( 0 );
	$qid = $q->save();
	$q   = wc_get_product( $qid );
	AvailabilityService::apply( $q, Availability::FROM_SUPPLIER, '' );
	$q->save();
	update_option(
		'ds_test_inventory_ui',
		array(
			'product'  => $pid,
			'supplier' => $qid,
			'wilaya'   => $w,
			'commune'  => $c,
			'orders'   => array(),
		)
	);
	echo wp_json_encode( array( 'product' => $pid, 'supplier_product' => $qid ) );
	exit;
}
if ( 'order' === $cmd ) {
	$r = DecoStore\Orders\Checkout::submit(
		array(
			'token'           => DecoStore\Orders\Token::issue( $state['supplier'], DecoStore\Forms\FormRepository::default_id(), time() - 30, DecoStore\Orders\Checkout::secret(), 'inv' ),
			'idempotency_key' => 'inventory-ui-key-' . wp_rand( 100000, 999999 ) . 'abcdefgh',
			'product_id'      => $state['supplier'],
			'qty'             => 2,
			'fields'          => array(
				'full_name'       => 'زبون مخزون تجريبي',
				'phone'           => '0777000088',
				'wilaya'          => (string) $state['wilaya'],
				'commune'         => (string) $state['commune'],
				'delivery_method' => 'home',
				'address'         => 'حي تجريبي',
				'note'            => '',
			),
		),
		'198.51.100.' . wp_rand( 1, 254 ),
		time()
	);
	$state['orders'][] = isset( $r['body']['order_id'] ) ? (int) $r['body']['order_id'] : 0;
	update_option( 'ds_test_inventory_ui', $state );
	echo (int) end( $state['orders'] );
	exit;
}
if ( 'state' === $cmd ) {
	$p = wc_get_product( $state['product'] );
	$q = wc_get_product( $state['supplier'] );
	$o = wc_get_order( (int) end( $state['orders'] ) );
	$l = $o ? current( $o->get_items( 'line_item' ) ) : null;
	echo wp_json_encode(
		array(
			'stock'         => $p->get_stock_quantity(),
			'availability'  => AvailabilityService::own( $p ),
			'cost'          => (string) $p->get_meta( '_ds_purchase_cost' ),
			'supplier_id'   => (int) $p->get_meta( '_ds_supplier_id' ),
			'sup_stock'     => $q->get_stock_quantity(),
			'line_status'   => $l ? (string) $l->get_meta( '_ds_proc_status' ) : '',
			'sup_cost'      => Costs::own( $q ),
		)
	);
	exit;
}
if ( 'cleanup' === $cmd ) {
	global $wpdb;
	foreach ( $state['orders'] as $oid ) {
		$o = wc_get_order( $oid );
		if ( $o ) {
			$o->delete( true );
		}
	}
	foreach ( array( $state['product'], $state['supplier'] ) as $id ) {
		$wpdb->delete( Ledger::table(), array( 'product_id' => $id ) );
		$wpdb->delete( PurchaseService::table(), array( 'product_id' => $id ) );
		wp_delete_post( $id, true );
	}
	foreach ( SupplierRepository::all() as $s ) {
		if ( false !== strpos( $s['name'], 'مورد واجهة تجريبي' ) ) {
			wp_delete_post( $s['id'], true );
		}
	}
	update_option( Settings::OPTION, get_option( 'ds_test_inventory_settings' ) );
	delete_option( 'ds_test_inventory_ui' );
	delete_option( 'ds_test_inventory_settings' );
	echo 'cleaned';
}
