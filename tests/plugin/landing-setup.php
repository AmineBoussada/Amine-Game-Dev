<?php
/**
 * Fixtures for the landing browser tests (FICTIONAL data, generated images).
 * php landing-setup.php setup | cleanup
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

use DecoStore\Core\Settings;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\DeliverySettings;
use DecoStore\Delivery\GeoRepository;
use DecoStore\Delivery\RateRepository;
use DecoStore\Landing\LandingConfig;
use DecoStore\Landing\Repository;
use DecoStore\Offers\OfferRepository;
use DecoStore\Offers\OfferSchema;

$cmd = isset( $argv[1] ) ? $argv[1] : 'setup';
if ( 'cleanup' === $cmd ) {
	$st = get_option( 'ds_test_landing', array() );
	foreach ( isset( $st['offers'] ) ? $st['offers'] : array() as $id ) {
		OfferRepository::delete( $id );
	}
	foreach ( isset( $st['images'] ) ? $st['images'] : array() as $id ) {
		wp_delete_attachment( $id, true );
	}
	if ( ! empty( $st['product'] ) ) {
		wp_delete_post( $st['product'], true );
	}
	foreach ( wc_get_orders( array( 'limit' => -1, 'status' => array_keys( wc_get_order_statuses() ) ) ) as $o ) {
		if ( 0 === strpos( (string) $o->get_billing_phone(), '0788' ) ) {
			$o->delete( true );
		}
	}
	delete_option( 'ds_test_landing' );
	echo "cleaned\n";
	exit;
}

/** A plain coloured PNG (brand palette) as a media library item. */
function ds_test_image( $name, $rgb, $alt ) {
	$im = imagecreatetruecolor( 800, 800 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] ) );
	$up   = wp_upload_dir();
	$file = $up['path'] . '/' . $name . '-' . wp_rand( 1000, 9999 ) . '.png';
	imagepng( $im, $file );
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $name, 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
}

wp_set_current_user( 1 );
$d = DeliveryService::decimals();
$u = (int) pow( 10, $d );
$s = Settings::all();
$s['max_attempts_per_ip']  = 200;
$s['landing_all_products'] = true;
update_option( Settings::OPTION, $s );
$ds = DeliverySettings::all();
$ds['methods']['home']['enabled']   = '1';
$ds['methods']['office']['enabled'] = '1';
update_option( DeliverySettings::OPTION, $ds );
$w = GeoRepository::upsert_wilaya( '94', 'ولاية تجريبية للصفحات' );
$w = is_array( $w ) ? $w['id'] : $w;
GeoRepository::set_active( $w, true );
$c = GeoRepository::upsert_commune( $w, '9401', 'بلدية تجريبية للصفحات' );
$c = is_array( $c ) ? $c['id'] : $c;
GeoRepository::set_active( $c, true );
RateRepository::upsert( 'home', $w, 400 * $u, true, $d );
RateRepository::upsert( 'office', $w, 200 * $u, true, $d );

$main = ds_test_image( 'ds-test-main', array( 1, 71, 73 ), 'صورة تجريبية للمنتج' );
$g1   = ds_test_image( 'ds-test-g1', array( 192, 151, 107 ), 'صورة معرض تجريبية 1' );
$g2   = ds_test_image( 'ds-test-g2', array( 57, 92, 122 ), 'صورة معرض تجريبية 2' );
$pain = ds_test_image( 'ds-test-pain', array( 83, 151, 138 ), 'صورة مشكلة تجريبية' );

$p = new WC_Product_Simple();
$p->set_name( 'سجادة تجريبية' );
$p->set_regular_price( '4000' );
$p->set_description( 'وصف تجريبي للسجادة لأغراض الاختبار فقط.' );
$p->set_image_id( $main );
$p->set_gallery_image_ids( array( $g1, $g2 ) );
$p->set_length( '200' );
$p->set_width( '150' );
$p->set_height( '1' );
$attr = new WC_Product_Attribute();
$attr->set_name( 'المادة' );
$attr->set_options( array( 'مادة تجريبية' ) );
$attr->set_visible( true );
$p->set_attributes( array( $attr ) );
$pid = $p->save();

$offers = array();
foreach ( array( array( 'قطعتان بخصم 10٪', 2, 1000 ), array( '3 قطع بخصم 20٪', 3, 2000 ) ) as $o ) {
	$offers[] = OfferRepository::create(
		OfferSchema::normalize(
			array(
				'label'      => $o[0],
				'type'       => 'qty_discount',
				'status'     => 'active',
				'selectable' => true,
				'scope'      => array( 'mode' => 'products', 'product_ids' => array( $pid ) ),
				'tiers'      => array( array( 'min_qty' => $o[1], 'kind' => 'percent', 'value' => $o[2] ) ),
			)
		)['definition']
	);
}

$config = LandingConfig::defaults( 'longform' );
foreach ( $config['sections'] as $i => $sec ) {
	$data = &$config['sections'][ $i ]['data'];
	switch ( $sec['type'] ) {
		case 'hero':
			$data['subheadline'] = 'نص تجريبي تحت العنوان.';
			break;
		case 'pain_points':
			$data['title'] = 'مشاكل تجريبية';
			$data['items'] = array( array( 'image' => array( 'id' => $pain, 'alt' => 'صورة مشكلة تجريبية' ), 'caption' => 'مشكلة تجريبية أولى' ), array( 'image' => array( 'id' => 0, 'alt' => '' ), 'caption' => 'مشكلة تجريبية ثانية' ) );
			break;
		case 'benefits':
			$data['title'] = 'مزايا تجريبية';
			$data['items'] = array( array( 'title' => 'ميزة تجريبية 1', 'text' => 'شرح تجريبي.' ), array( 'title' => 'ميزة تجريبية 2', 'text' => '' ) );
			break;
		case 'steps':
			$data['title'] = 'خطوات تجريبية';
			$data['items'] = array( array( 'title' => 'خطوة 1', 'text' => '' ), array( 'title' => 'خطوة 2', 'text' => '' ), array( 'title' => 'خطوة 3', 'text' => '' ) );
			break;
		case 'faq':
			$data['items'] = array( array( 'q' => 'سؤال تجريبي؟', 'a' => 'جواب تجريبي.' ) );
			break;
	}
	unset( $data );
}
$product = wc_get_product( $pid );
Repository::save_draft( $product, '', LandingConfig::normalize( $config )['config'] );
Repository::publish( wc_get_product( $pid ) );
update_option( 'ds_test_landing', array( 'product' => $pid, 'offers' => $offers, 'images' => array( $main, $g1, $g2, $pain ) ) );
echo wp_json_encode( array( 'product' => $pid, 'url' => get_permalink( $pid ), 'image' => $g1 ) );
