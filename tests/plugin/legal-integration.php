<?php
/**
 * Legal pages integration checks. FICTIONAL business details only.
 * Run from the folder that contains wordpress/:  php legal-integration.php
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Core\Settings;
use DecoStore\Legal\Pages;
use DecoStore\Legal\Templates;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
$orig = get_option( Settings::OPTION );
$priv = get_option( 'wp_page_for_privacy_policy' );
$menus_before = wp_get_nav_menus();
$loc_before   = get_theme_mod( 'nav_menu_locations' );
foreach ( array_keys( Templates::pages() ) as $slug ) {
	$p = Pages::find( $slug );
	if ( $p ) {
		wp_delete_post( $p->ID, true );
	}
}
update_option( Settings::OPTION, array_merge( Settings::defaults(), array( 'business_name' => 'متجر تجريبي', 'business_address' => 'الجزائر العاصمة', 'business_phone' => '0555 00 00 00', 'business_email' => 'test@example.test', 'return_policy' => 'none' ) ) );

$r = Pages::sync();
check( 5 === count( array_filter( $r, static function ( $s ) { return 'created' === $s; } ) ), 'five pages created' );
foreach ( array_keys( Templates::pages() ) as $slug ) {
	$p = Pages::find( $slug );
	check( $p && 'draft' === $p->post_status, $slug . ' starts as a draft' );
}
$r = Pages::publish();
check( 'published' === $r['privacy'] && 'published' === $r['terms'] && 'published' === $r['returns'] && 'published' === $r['contact'], 'complete pages published' );
check( 'incomplete' === $r['delivery'] && 'draft' === Pages::find( 'delivery' )->post_status, 'delivery stays a draft (delivery time missing)' );
check( (int) get_option( 'wp_page_for_privacy_policy' ) === Pages::find( 'privacy' )->ID, 'privacy page registered with WordPress' );
$loc = get_nav_menu_locations();
check( ! empty( $loc['menu-2'] ) || ! array_key_exists( 'menu-2', get_registered_nav_menus() ), 'footer menu set (or the theme has no footer menu location)' );
$html = wp_remote_retrieve_body( wp_remote_get( get_permalink( Pages::find( 'privacy' )->ID ), array( 'timeout' => 30 ) ) );
check( false !== strpos( $html, 'متجر تجريبي' ) && false !== strpos( $html, 'test@example.test' ), 'privacy page shows the business details' );
check( 404 === (int) wp_remote_retrieve_response_code( wp_remote_get( get_permalink( Pages::find( 'delivery' )->ID ), array( 'timeout' => 30 ) ) ) || 'draft' === Pages::find( 'delivery' )->post_status, 'draft page not public' );

// Links for the footer and the order form.
$links = Pages::links();
check( array( 'privacy', 'terms', 'returns', 'contact' ) === array_keys( $links ), 'links(): only published pages, in the fixed order (delivery draft left out)' );
check( ! empty( $links['privacy']['url'] ) && 0 === strpos( $links['privacy']['url'], 'http' ), 'links(): absolute urls' );
wp_update_post( array( 'ID' => Pages::find( 'delivery' )->ID, 'post_status' => 'publish' ) );
check( isset( Pages::links()['delivery'] ), 'links(): cache cleared when a page is published' );
wp_update_post( array( 'ID' => Pages::find( 'delivery' )->ID, 'post_status' => 'draft' ) );
check( ! isset( Pages::links()['delivery'] ), 'links(): and when it goes back to draft' );

// An owner-edited page is never overwritten.
wp_update_post( array( 'ID' => Pages::find( 'terms' )->ID, 'post_content' => '<p>نص عدّلته بنفسي</p>' ) );
update_option( Settings::OPTION, array_merge( Settings::all(), array( 'business_name' => 'اسم جديد' ) ) );
$r = Pages::sync();
check( 'edited' === $r['terms'], 'edited page left alone' );
check( 'updated' === $r['privacy'] && false !== strpos( Pages::find( 'privacy' )->post_content, 'اسم جديد' ), 'untouched page refreshed with the new name' );
check( false !== strpos( Pages::find( 'terms' )->post_content, 'عدّلته بنفسي' ), 'owner text still there' );
check( 5 === count( $r ), 'still five pages, no duplicates' );

// Cleanup.
foreach ( array_keys( Templates::pages() ) as $slug ) {
	$p = Pages::find( $slug );
	if ( $p ) {
		wp_delete_post( $p->ID, true );
	}
}
update_option( Settings::OPTION, $orig );
$priv ? update_option( 'wp_page_for_privacy_policy', $priv ) : delete_option( 'wp_page_for_privacy_policy' );
$ids_before = array_map( static function ( $m ) { return $m->term_id; }, $menus_before );
foreach ( wp_get_nav_menus() as $m ) {
	if ( ! in_array( $m->term_id, $ids_before, true ) ) {
		wp_delete_nav_menu( $m->term_id );
	}
}
set_theme_mod( 'nav_menu_locations', $loc_before );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
