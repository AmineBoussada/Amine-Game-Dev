<?php
/**
 * Fixtures for reports-ui.js (FICTIONAL data). php reports-setup.php setup | cleanup
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';
add_filter( 'pre_wp_mail', '__return_true' );

use DecoStore\Core\Settings;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\DeliverySettings;
use DecoStore\Delivery\GeoRepository;
use DecoStore\Delivery\RateRepository;
use DecoStore\Inventory\Costs;

$cmd = isset( $argv[1] ) ? $argv[1] : 'setup';
if ( 'setup' === $cmd ) {
	update_option( 'ds_test_reports_settings', get_option( Settings::OPTION ) );
	$s                           = Settings::all();
	$s['max_attempts_per_ip']    = 200;
	$s['duplicate_window_hours'] = 0;
	update_option( Settings::OPTION, $s );
	$ds                               = DeliverySettings::all();
	$ds['methods']['home']['enabled'] = '1';
	update_option( DeliverySettings::OPTION, $ds );
	$d = DeliveryService::decimals();
	$u = (int) pow( 10, $d );
	$w = GeoRepository::upsert_wilaya( '97', 'ولاية شاشة التقارير' );
	$w = is_array( $w ) ? $w['id'] : $w;
	GeoRepository::set_active( $w, true );
	$c = GeoRepository::upsert_commune( $w, '9701', 'بلدية شاشة التقارير' );
	$c = is_array( $c ) ? $c['id'] : $c;
	GeoRepository::set_active( $c, true );
	RateRepository::upsert( 'home', $w, 400 * $u, true, $d );
	$p = new WC_Product_Simple();
	$p->set_name( 'منتج شاشة التقارير' );
	$p->set_regular_price( '4000' );
	$pid = $p->save();
	wp_set_current_user( 1 );
	Costs::set( wc_get_product( $pid ), 2500 * $u );
	$orders = array();
	foreach ( array( 1, 2 ) as $qty ) {
		$r = DecoStore\Orders\Checkout::submit(
			array(
				'token'           => DecoStore\Orders\Token::issue( $pid, DecoStore\Forms\FormRepository::default_id(), time() - 30, DecoStore\Orders\Checkout::secret(), 'rep' . $qty ),
				'idempotency_key' => 'reports-ui-key-' . $qty . '-' . wp_rand( 100000, 999999 ) . 'abcdefgh',
				'product_id'      => $pid,
				'qty'             => $qty,
				'fields'          => array(
					'full_name'       => 'زبون تقارير',
					'phone'           => '0777000077',
					'wilaya'          => (string) $w,
					'commune'         => (string) $c,
					'delivery_method' => 'home',
					'address'         => 'حي تجريبي',
					'note'            => '',
				),
			),
			'198.51.100.' . wp_rand( 1, 254 ),
			time()
		);
		$orders[] = isset( $r['body']['order_id'] ) ? (int) $r['body']['order_id'] : 0;
	}
	update_option( 'ds_test_reports_ui', array( 'product' => $pid, 'orders' => $orders ) );
	echo wp_json_encode( array( 'product' => $pid, 'orders' => $orders ) );
	exit;
}
if ( 'cleanup' === $cmd ) {
	$state = get_option( 'ds_test_reports_ui', array() );
	foreach ( isset( $state['orders'] ) ? $state['orders'] : array() as $oid ) {
		$o = wc_get_order( $oid );
		if ( $o ) {
			$o->delete( true );
		}
	}
	if ( ! empty( $state['product'] ) ) {
		wp_delete_post( $state['product'], true );
	}
	update_option( Settings::OPTION, get_option( 'ds_test_reports_settings' ) );
	delete_option( 'ds_test_reports_ui' );
	delete_option( 'ds_test_reports_settings' );
	DecoStore\Reports\OrderRows::bump();
	echo 'cleaned';
}
