<?php
/**
 * Sold-out handling: the right reason reaches the customer. FICTIONAL product.
 * Run from the folder that contains wordpress/:  php soldout-integration.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Orders\Checkout;
use DecoStore\Orders\OrderWidget;
use DecoStore\Inventory\Availability;
use DecoStore\Admin\StatusChecks;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$p = new WC_Product_Simple();
$p->set_name( 'منتج نفاد تجريبي' );
$p->set_regular_price( '1900' );
$p->set_manage_stock( true );
$p->set_stock_quantity( 4 );
$id = $p->save();
$form = DecoStore\Forms\FormRepository::default_id();
$ns = array_filter( array_keys( rest_get_server()->get_routes() ), static function ( $r ) { return false !== strpos( $r, '/token' ); } );
$route = reset( $ns );
$token = static function () use ( $id, $form, $route ) {
	$req = new WP_REST_Request( 'GET', $route );
	$req->set_param( 'product', $id );
	$req->set_param( 'form', $form );
	return rest_do_request( $req );
};

check( 'product_unavailable' !== Checkout::unavailable_reason( wc_get_product( $id ) ) || Checkout::sellable( wc_get_product( $id ) ), 'in stock: sellable' );
check( 200 === $token()->get_status(), 'token issued while in stock' );

// WooCommerce stock status "out of stock".
$q = wc_get_product( $id ); $q->set_stock_quantity( 0 ); $q->save();
$q = wc_get_product( $id );
check( ! Checkout::sellable( $q ) && 'sold_out' === Checkout::unavailable_reason( $q ), 'stock 0: reason is sold_out' );
$r = $token();
check( 404 === $r->get_status() && 'sold_out' === $r->get_data()['error'], 'token endpoint answers sold_out' );
check( 'sold_out' === Checkout::resolve_product( $id, 0 )['error'], 'order resolution answers sold_out' );
check( false !== strpos( OrderWidget::render( $id ), OrderWidget::messages()['sold_out'] ), 'page shows «نفدت الكمية» instead of the form' );

// Back in stock, then the owner marks it unavailable.
$q = wc_get_product( $id ); $q->set_stock_quantity( 5 ); $q->save();
check( Checkout::sellable( wc_get_product( $id ) ), 'back in stock: sellable' );
$q = wc_get_product( $id ); $q->update_meta_data( Availability::META, Availability::UNAVAILABLE ); $q->save();
check( 'sold_out' === Checkout::unavailable_reason( wc_get_product( $id ) ), 'owner setting "unavailable": same sold_out reason' );
$st = array_values( array_filter( StatusChecks::run(), static function ( $c ) { return 'sellable' === $c['id']; } ) );
check( $st && 'warn' === $st[0]['status'] && false !== strpos( $st[0]['message'], 'منتج نفاد تجريبي' ), 'admin check names the product' );

// Not published: generic unavailable, never "sold out".
$q = wc_get_product( $id ); $q->delete_meta_data( Availability::META ); $q->set_status( 'draft' ); $q->save();
check( 'product_unavailable' === Checkout::unavailable_reason( wc_get_product( $id ) ), 'draft product: generic unavailable' );
check( 'product_unavailable' === $token()->get_data()['error'], 'token endpoint: generic for a draft' );

wp_delete_post( $id, true );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
