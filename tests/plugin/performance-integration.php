<?php
/**
 * Phase 9 performance guards: what a landing page loads. FICTIONAL product.
 * Run from the folder that contains wordpress/ (test server on 127.0.0.1:8080):  php performance-integration.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Landing\Repository;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );
$p    = new WC_Product_Simple();
$p->set_name( 'منتج أداء تجريبي' );
$p->set_regular_price( '2500' );
if ( $imgs ) {
	$p->set_image_id( $imgs[0] );
	$p->set_gallery_image_ids( array_slice( $imgs, 1 ) );
}
$pid  = $p->save();
$html = wp_remote_retrieve_body( wp_remote_get( get_permalink( $pid ), array( 'timeout' => 30 ) ) );

check( false !== strpos( $html, 'ds-lp--' ), 'landing page rendered' );
foreach ( array( 'jquery.min.js', 'single-product.min.js', 'flexslider', 'photoswipe', 'add-to-cart.min.js', 'order-attribution', 'sourcebuster', 'block-library', 'elementor/assets/css/frontend', 'woocommerce/assets/css/woocommerce' ) as $asset ) {
	check( false === strpos( $html, $asset ), 'landing page does not load ' . $asset );
}
foreach ( array( 'assets/landing.css', 'assets/forms.css', 'assets/landing.js', 'assets/order.js', 'assets/forms.js' ) as $asset ) {
	check( false !== strpos( $html, 'deco-store-core/' . $asset ), 'landing page loads ' . $asset );
}
preg_match_all( '/<script[^>]+src=/', $html, $scripts );
check( count( $scripts[0] ) <= 8, 'at most 8 script files (' . count( $scripts[0] ) . ')' );
if ( $imgs ) {
	check( (bool) preg_match( '/<img[^>]+fetchpriority="high"/', $html ) && 1 === preg_match_all( '/<img[^>]+fetchpriority="high"/', $html ), 'one image (the first) has high priority' );
	check( (bool) preg_match( '/<img[^>]+loading="lazy"/', $html ), 'later images are lazy-loaded' );
}
// Assets are only trimmed on landing pages: the normal product page keeps WooCommerce's scripts.
$product = wc_get_product( $pid );
Repository::save_draft( $product, 'no', Repository::draft( $product )['config'] );
$normal = wp_remote_retrieve_body( wp_remote_get( get_permalink( $pid ), array( 'timeout' => 30 ) ) );
check( false === strpos( $normal, 'ds-lp--' ) && false !== strpos( $normal, 'single-product' ), 'normal WooCommerce product page untouched' );
// Small options read on every product page stay in memory (autoload).
global $wpdb;
$auto = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name IN ('ds_core_db_version','ds_default_form_id','ds_delivery_settings','ds_core_settings') AND autoload IN ('yes','on','auto-on','auto')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
check( count( $auto ) >= 3, 'small options autoloaded (' . implode( ',', $auto ) . ')' );
wp_delete_post( $pid, true );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
