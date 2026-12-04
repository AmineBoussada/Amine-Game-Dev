<?php
/**
 * Tracking integration checks (HTTP is mocked: nothing leaves the machine).
 * FICTIONAL customer data only.
 * Run from the folder that contains wordpress/:  php tracking-integration.php
 */
$_SERVER['HTTP_HOST']      = '127.0.0.1:8080';
$_SERVER['REQUEST_URI']    = '/';
$_SERVER['REMOTE_ADDR']    = '203.0.113.9';
$_SERVER['HTTP_USER_AGENT'] = 'TestAgent/1.0';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Tracking\Config;
use DecoStore\Tracking\Frontend;
use DecoStore\Tracking\Sender;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$orig = get_option( Config::OPTION, false );
$calls = array();
$mode  = array( 'fb' => 200, 'tt' => 200 );
add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) use ( &$calls, &$mode ) {
		if ( false !== strpos( $url, 'graph.facebook.com' ) ) {
			$calls[] = array( 'p' => 'fb', 'url' => $url, 'args' => $args );
			return array( 'response' => array( 'code' => $mode['fb'], 'message' => '' ), 'body' => '{"events_received":1}', 'headers' => array(), 'cookies' => array() );
		}
		if ( false !== strpos( $url, 'business-api.tiktok.com' ) ) {
			$calls[] = array( 'p' => 'tt', 'url' => $url, 'args' => $args );
			return array( 'response' => array( 'code' => $mode['tt'], 'message' => '' ), 'body' => '{"code":0,"message":"OK"}', 'headers' => array(), 'cookies' => array() );
		}
		return $pre;
	},
	10,
	3
);
$cfg = array_merge( Config::defaults(), array( 'enabled' => true, 'consent' => 'always', 'fb_pixel_id' => '123456789012', 'fb_token' => 'EAABTESTTOKEN' . str_repeat( 'a', 20 ), 'fb_test_code' => 'TEST4242', 'tt_pixel_id' => 'CTESTPIXEL12345', 'tt_token' => 'TTTESTTOKEN' . str_repeat( 'b', 20 ) ) );
Config::save( $cfg );
check( ! in_array( $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT autoload FROM {$GLOBALS['wpdb']->options} WHERE option_name = %s", Config::OPTION ) ), array( 'yes', 'on', 'auto', 'auto-on' ), true ), 'tracking option is not autoloaded (tokens stay out of memory)' );

$product = new WC_Product_Simple();
$product->set_name( 'منتج تتبع تجريبي' );
$product->set_regular_price( '4500' );
$pid = $product->save();
$mk  = static function () use ( $pid ) {
	$o = wc_create_order( array( 'status' => 'processing', 'created_via' => 'ds_landing' ) );
	$o->set_currency( 'DZD' );
	$o->update_meta_data( '_ds_source', \DecoStore\Orders\OrderFactory::SOURCE );
	$o->set_customer_ip_address( '' );
	$o->set_billing_first_name( 'محمد بن علي' );
	$o->set_billing_phone( '0555 12 34 56' );
	$o->set_billing_city( 'باب الزوار' );
	$o->set_billing_address_1( 'حي سري للاختبار 99' );
	$item = new WC_Order_Item_Product();
	$item->set_product( wc_get_product( $pid ) );
	$item->set_quantity( 1 );
	$item->set_total( '4500' );
	$o->add_item( $item );
	$o->set_total( '4900' );
	$o->save();
	return $o;
};
$order = $mk();
$id    = $order->get_id();

Sender::run( $id, 1 );
check( 2 === count( $calls ), 'one request per platform' );
$fb = $calls[0]; $tt = $calls[1];
check( false !== strpos( $fb['url'], '/v22.0/123456789012/events?access_token=' ), 'facebook endpoint: version, pixel id, token' );
$fbb = json_decode( $fb['args']['body'], true );
check( 'ds_purchase_' . $id === $fbb['data'][0]['event_id'] && 'Purchase' === $fbb['data'][0]['event_name'], 'facebook event id is the shared purchase id' );
check( 4900.0 === (float) $fbb['data'][0]['custom_data']['value'] && 'DZD' === $fbb['data'][0]['custom_data']['currency'], 'facebook value = order total, DZD' );
check( 'TEST4242' === $fbb['test_event_code'], 'test event code sent when set' );
check( 'Access-Token' === array_keys( array_diff_key( $tt['args']['headers'], array( 'Content-Type' => 1 ) ) )[0], 'tiktok token travels in a header' );
$ttb = json_decode( $tt['args']['body'], true );
check( 'CompletePayment' === $ttb['data'][0]['event'] && 'ds_purchase_' . $id === $ttb['data'][0]['event_id'], 'tiktok event + shared event id' );
$all = $fb['args']['body'] . $tt['args']['body'];
check( false === strpos( $all, '0555' ) && false === strpos( $all, 'محمد' ) && false === strpos( $all, 'سري' ) && false === strpos( $all, 'باب' ), 'no raw phone, name, city or address leaves the site' );
check( hash( 'sha256', '213555123456' ) === $fbb['data'][0]['user_data']['ph'][0], 'phone hashed with the country code' );
check( false === strpos( $all, 'key=' ) && false === strpos( $all, 'wc_order_' ), 'order key never sent' );

$n = count( $calls );
Sender::run( $id, 1 );
check( count( $calls ) === $n, 'a second run sends nothing (already sent)' );

// Failure: facebook down, tiktok fine -> retry scheduled, tiktok not repeated.
$calls = array(); $mode['fb'] = 500;
$o2 = $mk(); $id2 = $o2->get_id();
Sender::run( $id2, 1 );
check( 2 === count( $calls ), 'both tried' );
$has = function_exists( 'as_has_scheduled_action' ) ? as_has_scheduled_action( Sender::HOOK, array( $id2, 2 ), 'deco-store' ) : (bool) wp_next_scheduled( Sender::HOOK, array( $id2, 2 ) );
check( $has, 'failed attempt schedules a retry' );
$calls = array(); $mode['fb'] = 200;
Sender::run( $id2, 2 );
check( 1 === count( $calls ) && 'fb' === $calls[0]['p'], 'retry sends only what failed' );
$sent = json_decode( $GLOBALS['wpdb'] ? wc_get_order( $id2 )->get_meta( '_ds_trk_sent' ) : '{}', true );
check( ! empty( $sent['fb'] ) && ! empty( $sent['tt'] ), 'both platforms recorded as sent' );

// Consent gating at order time.
$calls = array();
Config::save( array_merge( $cfg, array( 'consent' => 'banner' ) ) );
$o3 = $mk();
unset( $_COOKIE['ds_consent'] );
Sender::on_order_created( $o3 );
check( false === get_transient( 'ds_trk_ctx_' . $o3->get_id() ), 'no consent: nothing queued, nothing stored' );
$_COOKIE['ds_consent'] = 'accepted'; $_COOKIE['_fbp'] = 'fb.1.123.456';
Sender::on_order_created( $o3 );
$ctx = get_transient( 'ds_trk_ctx_' . $o3->get_id() );
check( is_array( $ctx ) && 'fb.1.123.456' === $ctx['fbp'] && '203.0.113.9' === $ctx['ip'], 'consent: matching data kept in a short-lived transient' );
$stored = wc_get_order( $o3->get_id() );
$dump   = wp_json_encode( array( $stored->get_customer_ip_address(), array_map( static function ( $m ) { return $m->get_data(); }, $stored->get_meta_data() ) ) );
check( false === strpos( $dump, '203.0.113.9' ), 'raw network address is not stored on the order' );
Sender::run( $o3->get_id(), 1 );
check( false !== strpos( $calls[0]['args']['body'], 'fb.1.123.456' ) && false === get_transient( 'ds_trk_ctx_' . $o3->get_id() ), 'cookie ids sent, transient removed after success' );

// Disabled = silent.
$calls = array();
Config::save( array_merge( $cfg, array( 'enabled' => false ) ) );
Sender::run( $mk()->get_id(), 1 );
check( 0 === count( $calls ), 'disabled: nothing sent' );

// Page data for the browser.
Config::save( $cfg );
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $pid, 'post_type' => 'product' ) );
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$d = Frontend::page_data( Config::all() );
check( $d && 'product' === $d['page'] && (string) $pid === $d['product']['id'] && 4500.0 === $d['product']['value'], 'product page data' );
check( false === strpos( wp_json_encode( $d ), 'TOKEN' ), 'tokens never printed in page data' );
$_GET['ds_order'] = $id; $_GET['key'] = $order->get_order_key();
$d = Frontend::page_data( Config::all() );
check( $d && 'confirmation' === $d['page'] && 'ds_purchase_' . $id === $d['order']['event_id'] && 4900.0 === $d['order']['value'], 'confirmation data carries the shared event id' );
$_GET['key'] = 'wrong';
check( null === Frontend::page_data( Config::all() ), 'wrong order key: nothing' );
unset( $_GET['ds_order'], $_GET['key'] );
Config::save( array_merge( $cfg, array( 'enabled' => false ) ) );
check( null === Frontend::page_data( Config::all() ), 'disabled: no browser data' );
Config::save( $cfg );
check( false !== strpos( Frontend::privacy_text( '' ), 'Facebook' ), 'privacy text mentions the pixel while it is on' );
Config::save( array_merge( $cfg, array( 'enabled' => false ) ) );
check( '' === Frontend::privacy_text( '' ), 'privacy text absent while it is off' );

// Cleanup.
foreach ( wc_get_orders( array( 'limit' => -1, 'created_via' => 'ds_landing', 'meta_key' => '_ds_trk_sent', 'meta_compare' => 'EXISTS' ) ) as $o ) { $o->delete( true ); }
foreach ( array( $order, $o2, $o3 ) as $o ) { $x = wc_get_order( $o->get_id() ); if ( $x ) { $x->delete( true ); } }
wp_delete_post( $pid, true );
if ( function_exists( 'as_unschedule_all_actions' ) ) { as_unschedule_all_actions( Sender::HOOK ); }
false === $orig ? delete_option( Config::OPTION ) : update_option( Config::OPTION, $orig, false );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
