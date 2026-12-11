<?php
/**
 * Fixture for motifs-ui.js (FICTIONAL data): a simple product with 4 motifs
 * (generated images with their reference), deco landing page.
 * php motifs-setup.php setup list|grid  |  cleanup
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

use DecoStore\Landing\LandingConfig;
use DecoStore\Landing\Repository;

$cmd   = isset( $argv[1] ) ? $argv[1] : 'setup';
$state = get_option( 'ds_test_motifs', array() );
if ( 'cleanup' === $cmd ) {
	foreach ( array_merge( isset( $state['product'] ) ? array( $state['product'] ) : array(), isset( $state['images'] ) ? array_values( $state['images'] ) : array() ) as $id ) {
		wp_delete_post( (int) $id, true );
	}
	delete_option( 'ds_test_motifs' );
	echo "cleaned\n";
	exit;
}

$refs   = array( '0176', '432', '056', '0210' );
$images = isset( $state['images'] ) ? $state['images'] : array();
foreach ( $refs as $i => $ref ) {
	if ( ! empty( $images[ $ref ] ) && get_post( $images[ $ref ] ) ) {
		continue;
	}
	$im = imagecreatetruecolor( 600, 600 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, 40 + 50 * $i, 120, 200 - 40 * $i ) );
	imagefilledrectangle( $im, 180, 420, 420, 520, imagecolorallocate( $im, 255, 255, 255 ) );
	imagestring( $im, 5, 280, 462, $ref, imagecolorallocate( $im, 0, 0, 0 ) );
	ob_start();
	imagejpeg( $im, null, 80 );
	$up             = wp_upload_bits( 'ds-test-motif-' . $ref . '.jpg', null, ob_get_clean() );
	$aid            = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => 'motif ' . $ref,
			'post_status'    => 'inherit',
		),
		$up['file']
	);
	$images[ $ref ] = $aid;
	wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $up['file'] ) );
}

$product = ! empty( $state['product'] ) ? wc_get_product( $state['product'] ) : null;
$product = $product ? $product : new WC_Product_Simple();
$product->set_name( 'ورق ألمنيوم واجهة تجريبي' );
$product->set_regular_price( '900' );
$product->set_status( 'publish' );
$product->set_manage_stock( false );
$product->set_image_id( $images['0176'] );
$product->set_gallery_image_ids( array( $images['432'], $images['056'], $images['0210'] ) );
$pid = $product->save();

$config = LandingConfig::defaults( 'deco' );
foreach ( $config['sections'] as &$section ) {
	if ( 'order_form' === $section['type'] ) {
		$section['data']['motifs'] = array();
		foreach ( $images as $ref => $aid ) {
			$section['data']['motifs'][] = array(
				'image' => array(
					'id'  => $aid,
					'alt' => '',
				),
				'ref'   => (string) $ref,
			);
		}
		$section['data']['motif_grid'] = isset( $argv[2] ) && 'grid' === $argv[2];
	}
}
unset( $section );
Repository::save_draft( wc_get_product( $pid ), 'yes', $config );
Repository::publish( wc_get_product( $pid ) );
update_option(
	'ds_test_motifs',
	array(
		'product' => $pid,
		'images'  => $images,
	)
);
echo wp_json_encode(
	array(
		'product' => $pid,
		'url'     => get_permalink( $pid ),
		'images'  => $images,
	)
);
