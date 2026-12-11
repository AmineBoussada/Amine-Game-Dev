<?php
/**
 * Reports (Phase 8) integration checks: figures verified against raw WooCommerce orders.
 * FICTIONAL products, offers, costs and customers only.
 * Run from the folder that contains wordpress/:  php reports-integration.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Admin\ReportsPage;
use DecoStore\Core\Settings;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\DeliverySettings;
use DecoStore\Delivery\GeoRepository;
use DecoStore\Delivery\Money;
use DecoStore\Delivery\RateRepository;
use DecoStore\Forms\FormRepository;
use DecoStore\Inventory\Costs;
use DecoStore\Offers\OfferRepository;
use DecoStore\Offers\OfferSchema;
use DecoStore\Orders\Checkout;
use DecoStore\Orders\Token;
use DecoStore\Reports\Aggregator;
use DecoStore\Reports\OrderRows;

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
add_filter( 'pre_wp_mail', '__return_true' );

$admin   = get_user_by( 'login', 'admin' );
$manager = get_user_by( 'login', 'manager' );
if ( ! $admin || ! $manager ) {
	echo "Run users-setup.php first.\n";
	exit( 1 );
}
wp_set_current_user( $admin->ID );
$d = DeliveryService::decimals();
$u = (int) pow( 10, $d );

// ---- Fixtures (fictional).
$settings_backup = get_option( Settings::OPTION );
$delivery_backup = get_option( DeliverySettings::OPTION );
$s                           = Settings::all();
$s['max_attempts_per_ip']    = 200;
$s['duplicate_window_hours'] = 0;
$s['initial_order_status']   = 'processing';
update_option( Settings::OPTION, $s );
$ds                               = DeliverySettings::all();
$ds['methods']['home']['enabled'] = '1';
$ds['free_threshold']             = '';
update_option( DeliverySettings::OPTION, $ds );
$w = GeoRepository::upsert_wilaya( '96', 'ولاية تقارير تجريبية' );
$w = is_array( $w ) ? $w['id'] : $w;
GeoRepository::set_active( $w, true );
$c = GeoRepository::upsert_commune( $w, '9601', 'بلدية تقارير تجريبية' );
$c = is_array( $c ) ? $c['id'] : $c;
GeoRepository::set_active( $c, true );
RateRepository::upsert( 'home', $w, 400 * $u, true, $d );
$mk = static function ( $name, $price ) {
	$p = new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_regular_price( $price );
	return $p->save();
};
$a = $mk( 'منتج تقارير أ تجريبي', '3000' );
$b = $mk( 'منتج تقارير ب تجريبي', '1000' );
Costs::set( wc_get_product( $a ), 1800 * $u );
$offers   = array();
$offers[] = OfferRepository::create( OfferSchema::normalize( array( 'label' => 'خصم كمية تقارير', 'type' => 'qty_discount', 'status' => 'active', 'scope' => array( 'mode' => 'products', 'product_ids' => array( $a ) ), 'tiers' => array( array( 'min_qty' => 2, 'kind' => 'percent', 'value' => 1000 ) ) ) )['definition'] );
$offers[] = OfferRepository::create( OfferSchema::normalize( array( 'label' => 'خصم 100 تقارير', 'type' => 'custom_rule', 'status' => 'active', 'scope' => array( 'mode' => 'products', 'product_ids' => array( $b ) ), 'action' => array( 'type' => 'fixed_off_order', 'value' => 100 * $u ) ) )['definition'] );
$created = array();
$ip      = '192.0.2.' . wp_rand( 1, 254 );
function order_for( $product, $qty ) {
	global $w, $c, $created, $ip;
	$r = Checkout::submit(
		array(
			'token'           => Token::issue( $product, FormRepository::default_id(), time() - 30, Checkout::secret(), bin2hex( random_bytes( 4 ) ) ),
			'idempotency_key' => rtrim( strtr( base64_encode( random_bytes( 18 ) ), '+/', '-_' ), '=' ),
			'product_id'      => $product,
			'qty'             => $qty,
			'fields'          => array(
				'full_name'       => 'زبون تقارير تجريبي',
				'phone'           => '0666 00 11 22',
				'wilaya'          => (string) $w,
				'commune'         => (string) $c,
				'delivery_method' => 'home',
				'address'         => 'حي تجريبي',
				'note'            => '',
			),
		),
		$ip,
		time()
	);
	if ( empty( $r['body']['order_id'] ) ) {
		echo 'order failed: ' . wp_json_encode( $r, JSON_UNESCAPED_UNICODE ) . "\n";
		return null;
	}
	$created[] = (int) $r['body']['order_id'];
	return wc_get_order( $r['body']['order_id'] );
}

$today = wp_date( 'Y-m-d' );
$range = array(
	'from' => $today,
	'to'   => $today,
	'days' => 1,
);
$before  = ReportsPage::figures( $range );
$version = (int) get_option( OrderRows::VERSION_OPTION, 0 );

// ---- Orders: 2×A (10 % off), 1×B (100 off the order), 1×A cancelled, 1×A refunded 500.
$o1 = order_for( $a, 2 );
$o2 = order_for( $b, 1 );
$o3 = order_for( $a, 1 );
$o4 = order_for( $a, 1 );
check( $o1 && $o2 && $o3 && $o4, 'four fictional orders created' );
$o3->update_status( 'cancelled' );
wc_create_refund(
	array(
		'order_id' => $o4->get_id(),
		'amount'   => Money::to_decimal( 500 * $u, $d ),
		'reason'   => 'اختبار تقارير',
	)
);
check( (int) get_option( OrderRows::VERSION_OPTION, 0 ) > $version, 'order changes invalidate the cached figures' );
check( Money::to_minor( (string) wc_get_order( $o1->get_id() )->get_total(), $d ) === 5800 * $u && Money::to_minor( (string) wc_get_order( $o2->get_id() )->get_total(), $d ) === 1300 * $u, 'fixture totals: 5400 + 400 and 1000 − 100 + 400' );
check( 'longform' === wc_get_order( $o1->get_id() )->get_meta( '_ds_template' ), 'new orders store the landing template (longform)' );

$after = ReportsPage::figures( $range );
$tb    = $before['totals'];
$ta    = $after['totals'];
$delta = static function ( $key ) use ( $ta, $tb ) {
	return $ta[ $key ] - $tb[ $key ];
};
check( 3 === $delta( 'orders' ), 'orders +3 (cancelled one not counted)' );
check( 10000 * $u === $delta( 'revenue' ), 'revenue +10000 (5800 + 1300 + 3400 − 500 refund)' );
check( 1200 * $u === $delta( 'shipping' ), 'delivery fees +1200' );
check( 8800 * $u === $delta( 'products' ), 'product sales +8800 (revenue − delivery)' );
check( 500 * $u === $delta( 'refunded' ), 'refunds +500' );
check( 4 === $delta( 'items' ), 'items +4' );
check( 1 === $delta( 'cancelled' ), 'cancelled +1' );
check( 700 * $u === $delta( 'discounts' ), 'discounts +700 (600 quantity offer + 100 order offer)' );
$dw = static function ( $f, $k ) use ( $w ) {
	return isset( $f['wilayas'][ $w ] ) ? $f['wilayas'][ $w ][ $k ] : 0;
};
check( 3 === $dw( $after, 'orders' ) - $dw( $before, 'orders' ) && 1 === $dw( $after, 'cancelled' ) - $dw( $before, 'cancelled' ) && 10000 * $u === $dw( $after, 'revenue' ) - $dw( $before, 'revenue' ), 'wilaya row: +3 orders, +1 cancelled, +10000' );
check( false !== strpos( $after['wilayas'][ $w ]['label'], 'ولاية تقارير تجريبية' ), 'wilaya label from the order snapshot' );
$pa = $after['products'][ $a . ':0' ];
check( 3 === $pa['qty'] && 8400 * $u === $pa['revenue'] && 2 === $pa['orders'], 'product A: qty 3, sales 8400 after discount, 2 orders' );
check( 1000 * $u === $after['products'][ $b . ':0' ]['revenue'], 'product B: sales 1000 (order discount kept apart)' );
$oq = $after['offers'][ $offers[0] ];
$of = $after['offers'][ $offers[1] ];
check( 1 === $oq['orders'] && 600 * $u === $oq['discount'] && 5800 * $u === $oq['revenue'], 'quantity offer: 1 order, 600 discount, 5800 revenue' );
check( 1 === $of['orders'] && 100 * $u === $of['discount'], 'order offer: 1 order, 100 discount' );
$tpl_b = isset( $before['templates']['longform'] ) ? $before['templates']['longform']['orders'] : 0;
check( 3 === $after['templates']['longform']['orders'] - $tpl_b, 'template share: +3 longform' );
check( 3 === $after['daily'][ $today ]['orders'] - $before['daily'][ $today ]['orders'], 'daily series: +3 today' );
$m  = $after['margin'];
$mb = $before['margin'];
check( 8400 * $u === $m['revenue_known'] - $mb['revenue_known'] && 5400 * $u === $m['cost'] - $mb['cost'], 'margin: sales with cost +8400, cost +5400 (3 × 1800 snapshot)' );
check( 3000 * $u === $m['lines_margin'] - $mb['lines_margin'], 'line margin +3000' );
check( 1 === $m['unknown_lines'] - $mb['unknown_lines'] && 1000 * $u === $m['unknown_revenue'] - $mb['unknown_revenue'], 'line without cost counted apart (+1, 1000)' );
check( 2400 * $u === $m['margin'] - $mb['margin'], 'net margin +2400 (3000 − 100 order discount − 500 refund)' );
check( 3000 * $u === $m['products'][ $a . ':0' ]['margin'] && 5400 * $u === $m['products'][ $a . ':0' ]['cost'], 'product A: cost 5400, margin 3000' );

// Later cost change does not change the report (snapshots).
Costs::set( wc_get_product( $a ), 2500 * $u );
OrderRows::bump();
$again = ReportsPage::figures( $range );
check( $again['margin']['cost'] === $m['cost'], 'cost change afterwards does not change past margins' );

// ---- Verification against raw orders (independent computation over every order of the day).
$tz    = wp_timezone();
$start = ( new DateTimeImmutable( $today . ' 00:00:00', $tz ) )->getTimestamp();
$end   = ( new DateTimeImmutable( $today . ' 23:59:59', $tz ) )->getTimestamp();
$raw   = wc_get_orders(
	array(
		'type'         => 'shop_order',
		'status'       => array_keys( wc_get_order_statuses() ),
		'date_created' => $start . '...' . $end,
		'limit'        => -1,
	)
);
$cnt   = 0;
$rev   = 0.0;
$ship  = 0.0;
$canc  = 0;
foreach ( $raw as $o ) {
	if ( in_array( $o->get_status(), array( 'processing', 'on-hold', 'completed' ), true ) ) {
		++$cnt;
		$rev  += (float) $o->get_total() - (float) $o->get_total_refunded();
		$ship += (float) $o->get_shipping_total();
	} elseif ( in_array( $o->get_status(), array( 'cancelled', 'failed', 'refunded' ), true ) ) {
		++$canc;
	}
}
check( $cnt === $again['totals']['orders'] && $canc === $again['totals']['cancelled'], "raw orders: same order and cancellation counts ($cnt, $canc)" );
check( abs( $rev * $u - $again['totals']['revenue'] ) < 0.5 && abs( $ship * $u - $again['totals']['shipping'] ) < 0.5, 'raw orders: same revenue and delivery totals' );

// ---- Previous period and empty period.
$prev = ReportsPage::figures(
	array(
		'from' => '2000-01-01',
		'to'   => '2000-01-31',
		'days' => 31,
	)
);
check( 0 === $prev['totals']['orders'] && 31 === count( $prev['daily'] ) && null === Aggregator::change_bp( 5, $prev['totals']['orders'] ), 'empty period: zeros, 31 days, no % change against 0' );

// ---- Shop manager: no costs read.
wp_set_current_user( $manager->ID );
$mf = ReportsPage::figures( $range );
check( null === $mf['margin'] && ! isset( ReportsPage::tabs()['margin'] ), 'shop manager: no margin figures, no margin tab' );
$rows = OrderRows::get( $today, $today, false );
$has  = false;
foreach ( $rows['rows'] as $r ) {
	foreach ( $r['lines'] as $l ) {
		$has = $has || null !== $l['cost'];
	}
}
check( ! $has, 'rows built without costs carry no cost' );
check( $mf['totals']['revenue'] === $again['totals']['revenue'], 'same sales figures for the shop manager' );
wp_set_current_user( 0 );

// ---- Cleanup.
foreach ( $created as $oid ) {
	$o = wc_get_order( $oid );
	if ( $o ) {
		foreach ( $o->get_refunds() as $ref ) {
			$ref->delete( true );
		}
		$o->delete( true );
	}
}
foreach ( $offers as $id ) {
	OfferRepository::delete( $id );
}
wp_delete_post( $a, true );
wp_delete_post( $b, true );
update_option( Settings::OPTION, $settings_backup );
update_option( DeliverySettings::OPTION, $delivery_backup );
OrderRows::bump();
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
