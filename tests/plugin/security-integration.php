<?php
/**
 * Phase 9 security checks (WordPress level). FICTIONAL data only.
 * Run from the folder that contains wordpress/:  php security-integration.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Core\Settings;
use DecoStore\Orders\ClientIp;
use DecoStore\Orders\Privacy;
use DecoStore\Rest\OrderController;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$backup = get_option( Settings::OPTION );

// 1. Rate limit on the read-only endpoints (lowered by filter for the test).
$limit = static function () {
	return 3;
};
add_filter( 'ds_core_rest_limit', $limit );
$_SERVER['REMOTE_ADDR'] = '192.0.2.' . wp_rand( 1, 254 );
$codes                  = array();
for ( $i = 0; $i < 4; $i++ ) {
	$req = new WP_REST_Request( 'POST', '/ds-core/v1/quote' );
	$req->set_header( 'Content-Type', 'application/json' );
	$req->set_body( '{}' );
	$codes[] = rest_do_request( $req )->get_status();
}
check( 429 !== $codes[2] && 429 === $codes[3], 'quote endpoint limited per address (' . implode( ',', $codes ) . ')' );
$codes = array();
for ( $i = 0; $i < 4; $i++ ) {
	$req = new WP_REST_Request( 'GET', '/ds-core/v1/token' );
	$req->set_query_params( array( 'product' => 999999, 'form' => 1 ) );
	$codes[] = rest_do_request( $req )->get_status();
}
check( 429 === $codes[3], 'token endpoint limited per address (' . implode( ',', $codes ) . ')' );
remove_filter( 'ds_core_rest_limit', $limit );

// 2. Client address source.
$_SERVER['REMOTE_ADDR']           = '10.0.0.1';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.20';
check( '10.0.0.1' === ClientIp::current(), 'default: forwarded headers ignored' );
$s                     = Settings::all();
$s['client_ip_source'] = 'cf_connecting_ip';
update_option( Settings::OPTION, $s );
check( '198.51.100.20' === ClientIp::current(), 'Cloudflare chosen: CF-Connecting-IP used' );
$s['client_ip_source'] = 'evil';
update_option( Settings::OPTION, Settings::sanitize( $s, Settings::all() ) );
check( 'remote_addr' === Settings::get( 'client_ip_source' ), 'unknown source refused by the settings' );
update_option( Settings::OPTION, $backup );

// 3. Privacy exporter / eraser.
$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
$erasers   = apply_filters( 'wp_privacy_personal_data_erasers', array() );
check( isset( $exporters['deco-store-core'], $erasers['deco-store-core'] ), 'privacy exporter and eraser registered' );
$email = 'privacy-test-' . wp_rand( 1000, 9999 ) . '@example.com';
$order = wc_create_order();
$order->set_billing_email( $email );
$order->update_meta_data( '_ds_form_answers', wp_json_encode( array( array( 'key' => 'note2', 'label' => 'سؤال تجريبي', 'value' => 'جواب تجريبي' ) ) ) );
$order->update_meta_data( '_ds_delivery_snapshot', wp_json_encode( array( 'wilaya' => '99 ولاية تجريبية', 'commune' => 'بلدية تجريبية', 'pickup' => '' ) ) );
$order->update_meta_data( '_ds_client_meta', wp_json_encode( array( 'ip_hash' => 'abc' ) ) );
$order->save();
$export = Privacy::export( $email, 1 );
$flat   = wp_json_encode( $export, JSON_UNESCAPED_UNICODE );
check( $export['done'] && false !== strpos( $flat, 'جواب تجريبي' ) && false !== strpos( $flat, 'ولاية تجريبية' ) && false === strpos( $flat, 'abc' ), 'export: answers and delivery area, never the address hash' );
check( array() === Privacy::export( 'nobody-' . wp_rand() . '@example.com', 1 )['data'], 'export: nothing for an unknown e-mail' );
update_option( 'woocommerce_erasure_request_removes_order_data', 'no' );
$r = Privacy::erase( $email, 1 );
check( ! $r['items_removed'] && $r['items_retained'] && '' !== wc_get_order( $order->get_id() )->get_meta( '_ds_form_answers' ), 'erase: kept (with a message) when WooCommerce keeps order data' );
update_option( 'woocommerce_erasure_request_removes_order_data', 'yes' );
$r = Privacy::erase( $email, 1 );
$o = wc_get_order( $order->get_id() );
check( $r['items_removed'] && '' === $o->get_meta( '_ds_form_answers' ) && '' === $o->get_meta( '_ds_client_meta' ), 'erase: answers and address hash removed when WooCommerce allows it' );
update_option( 'woocommerce_erasure_request_removes_order_data', 'no' );
$o->delete( true );

// 4. Direct access and listings.
$base = content_url( 'plugins/deco-store-core/' );
foreach ( array( 'src/Admin/ReportsPage.php', 'src/Orders/Checkout.php', 'uninstall.php', 'templates/landing.php', 'src/', 'src/Inventory/', 'assets/', 'languages/' ) as $path ) {
	$res  = wp_remote_get( $base . $path, array( 'timeout' => 20 ) );
	$body = wp_remote_retrieve_body( $res );
	if ( '/' === substr( $path, -1 ) ) {
		// Folders: a blank index.php stops listings on servers that list folders (the local test server routes them to WordPress).
		check( false === stripos( $body, 'Index of' ) && file_exists( WP_PLUGIN_DIR . '/deco-store-core/' . $path . 'index.php' ), 'folder ' . $path . ': no listing (index.php present)' );
		continue;
	}
	check( '' === trim( $body ) || ( false === stripos( $body, 'Fatal' ) && strlen( $body ) < 200 ), 'direct access to ' . $path . ': nothing shown' );
}
$theme = get_stylesheet_directory_uri() . '/';
foreach ( array( 'inc/setup.php', 'inc/', 'assets/js/' ) as $path ) {
	$body = wp_remote_retrieve_body( wp_remote_get( $theme . $path, array( 'timeout' => 20 ) ) );
	$file = get_stylesheet_directory() . '/' . $path . ( '/' === substr( $path, -1 ) ? 'index.php' : '' );
	check( false === stripos( $body, 'Fatal' ) && false === stripos( $body, 'Index of' ) && file_exists( $file ) && ( '/' === substr( $path, -1 ) || strlen( trim( $body ) ) < 200 ), 'theme ' . $path . ': nothing shown' );
}

// 5. Every PHP file stops when loaded outside WordPress.
$missing = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( WP_PLUGIN_DIR . '/deco-store-core' ) ) as $f ) {
	if ( 'php' === $f->getExtension() && 'index.php' !== $f->getFilename() && 'deco-store-core.php' !== $f->getFilename() ) {
		$code = file_get_contents( $f->getPathname() );
		if ( false === strpos( $code, "defined( 'ABSPATH' ) || exit" ) && false === strpos( $code, "defined( 'WP_UNINSTALL_PLUGIN' ) || exit" ) ) {
			$missing[] = $f->getFilename();
		}
	}
}
check( ! $missing, 'every plugin PHP file exits outside WordPress (' . implode( ',', $missing ) . ')' );

update_option( Settings::OPTION, $backup );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
