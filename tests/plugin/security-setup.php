<?php
/**
 * Fixtures for security-ui.js: text with markup typed by staff (FICTIONAL). php security-setup.php setup|cleanup
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';
add_filter( 'pre_wp_mail', '__return_true' );
wp_set_current_user( 1 );
$payload = '<img src=x onerror=alert(1)><script>alert(2)</script>';
$cmd     = isset( $argv[1] ) ? $argv[1] : 'setup';
if ( 'setup' === $cmd ) {
	$p = new WC_Product_Simple();
	$p->set_name( 'منتج أمان تجريبي ' . $payload );
	$p->set_regular_price( '1500' );
	$p->set_short_description( $payload );
	$pid   = $p->save();
	$offer = DecoStore\Offers\OfferRepository::create( DecoStore\Offers\OfferSchema::normalize( array( 'label' => 'عرض ' . $payload, 'type' => 'qty_discount', 'status' => 'active', 'selectable' => true, 'scope' => array( 'mode' => 'products', 'product_ids' => array( $pid ) ), 'tiers' => array( array( 'min_qty' => 2, 'kind' => 'percent', 'value' => 1000 ) ) ) )['definition'] );
	$sup   = DecoStore\Inventory\SupplierRepository::save( 0, DecoStore\Inventory\SupplierRepository::normalize( array( 'name' => 'مورد ' . $payload, 'notes' => $payload ) )['data'] );
	update_option( 'ds_test_security_ui', compact( 'pid', 'offer', 'sup' ) );
	echo wp_json_encode( array( 'product' => $pid, 'url' => get_permalink( $pid ), 'supplier' => $sup ) );
	exit;
}
$s = get_option( 'ds_test_security_ui', array() );
if ( $s ) {
	wp_delete_post( $s['pid'], true );
	DecoStore\Offers\OfferRepository::delete( $s['offer'] );
	wp_delete_post( $s['sup'], true );
}
delete_option( 'ds_test_security_ui' );
echo 'cleaned';
