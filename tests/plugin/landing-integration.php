<?php
/**
 * Landing pages (Phase 6) integration checks. FICTIONAL product and content only.
 * Run from the folder that contains wordpress/:  php landing-integration.php
 * Pages are fetched over HTTP from the running test server (127.0.0.1:8080).
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';

use DecoStore\Core\Settings;
use DecoStore\Landing\LandingConfig;
use DecoStore\Landing\PreviewToken;
use DecoStore\Landing\Repository;
use DecoStore\Landing\Router;

$failed = 0;
function check( $ok, $label ) {
	global $failed;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		++$failed;
	}
}
function fetch( $url ) {
	$r = wp_remote_get( $url, array( 'timeout' => 30, 'redirection' => 0 ) );
	return array( is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r ), is_wp_error( $r ) ? '' : wp_remote_retrieve_body( $r ) );
}
function count_h1( $html ) {
	return preg_match_all( '/<h1[\s>]/', $html );
}

$settings_backup = get_option( Settings::OPTION );
$p               = new WC_Product_Simple();
$p->set_name( 'منتج صفحة هبوط تجريبي' );
$p->set_regular_price( '3000' );
$p->set_description( 'وصف تجريبي طويل للمنتج.' );
$pid  = $p->save();
$url  = get_permalink( $pid );

// 1. Default: every product uses the landing page, built from WooCommerce data only.
list( $code, $html ) = fetch( $url );
check( 200 === $code && false !== strpos( $html, 'ds-lp--deco' ), 'default: landing page (deco) without any setup' );
check( 1 === count_h1( $html ) && false !== strpos( $html, 'منتج صفحة هبوط تجريبي' ), 'one h1 = product name' );
check( false !== strpos( $html, 'application/ld+json' ) && false !== strpos( $html, '"@type":"Product"' ), 'WooCommerce product JSON-LD kept' );
check( (bool) preg_match( '/rel=.canonical. href=.' . preg_quote( esc_url( $url ), '/' ) . '/', $html ), 'canonical = product permalink' );
check( false !== strpos( $html, 'id="ds-lp-order"' ) && false !== strpos( $html, 'data-ds-order' ), 'order form present' );
check( false === strpos( $html, 'ds-lp-sec--faq' ) && false === strpos( $html, 'ds-lp-sec--pain-points' ), 'empty content sections are not shown (nothing invented)' );
check( false !== strpos( $html, 'وصف تجريبي طويل' ), 'WooCommerce description shown' );
check( false === strpos( $html, 'elementor-pro' ), 'no Elementor Pro reference' );

// 2. Per-product switch and store setting.
$product = wc_get_product( $pid );
Repository::save_draft( $product, 'no', Repository::draft( $product )['config'] );
list( , $html ) = fetch( $url );
check( false === strpos( $html, 'ds-lp' ) && false !== strpos( $html, 'single-product' ), 'switched off for this product: normal WooCommerce page' );
$product = wc_get_product( $pid );
Repository::save_draft( $product, '', Repository::draft( $product )['config'] );
$s                         = Settings::all();
$s['landing_all_products'] = false;
update_option( Settings::OPTION, $s );
list( , $html ) = fetch( $url );
check( false === strpos( $html, 'ds-lp__page' ), 'store setting off: normal page' );
$product = wc_get_product( $pid );
Repository::save_draft( $product, 'yes', Repository::draft( $product )['config'] );
list( , $html ) = fetch( $url );
check( false !== strpos( $html, 'ds-lp__page' ), 'store setting off but product forced on: landing page' );
update_option( Settings::OPTION, $settings_backup );

// 3. Draft vs published, every template, content escaping.
$product = wc_get_product( $pid );
$config  = LandingConfig::defaults( 'longform' );
foreach ( $config['sections'] as $i => $sec ) {
	if ( 'faq' === $sec['type'] ) {
		$config['sections'][ $i ]['data']['items'] = array( array( 'q' => 'سؤال <script>alert(1)</script>؟', 'a' => 'جواب تجريبي' ) );
	}
	if ( 'benefits' === $sec['type'] ) {
		$config['sections'][ $i ]['data']['items'] = array( array( 'title' => 'ميزة تجريبية', 'text' => '' ) );
	}
}
Repository::save_draft( $product, 'yes', LandingConfig::normalize( $config )['config'] );
list( , $html ) = fetch( $url );
check( false === strpos( $html, 'ميزة تجريبية' ), 'draft is not visible before publishing' );
$product = wc_get_product( $pid );
Repository::publish( $product );
list( , $html ) = fetch( $url );
check( false !== strpos( $html, 'ميزة تجريبية' ) && false !== strpos( $html, 'ds-lp-sec--faq' ), 'published: new sections visible' );
check( false === strpos( $html, '<script>alert(1)' ), 'owner text is escaped (no script injection)' );
foreach ( array( 'standard', 'promo', 'premium', 'longform' ) as $tpl ) {
	$product = wc_get_product( $pid );
	Repository::save_draft( $product, 'yes', LandingConfig::switch_template( Repository::draft( $product )['config'], $tpl ) );
	Repository::publish( wc_get_product( $pid ) );
	list( $code, $html ) = fetch( $url );
	check( 200 === $code && false !== strpos( $html, 'ds-lp--' . $tpl ) && 1 === count_h1( $html ) && false !== strpos( $html, 'ميزة تجريبية' ), "template $tpl renders, one h1, content kept" );
}

// 4. Rollback.
$product = wc_get_product( $pid );
$c       = Repository::draft( $product )['config'];
foreach ( $c['sections'] as $i => $sec ) {
	if ( 'benefits' === $sec['type'] ) {
		$c['sections'][ $i ]['data']['items'][0]['title'] = 'ميزة معدلة';
	}
}
Repository::save_draft( $product, 'yes', $c );
Repository::publish( wc_get_product( $pid ) );
list( , $html ) = fetch( $url );
check( false !== strpos( $html, 'ميزة معدلة' ), 'second publish visible' );
check( Repository::rollback( wc_get_product( $pid ) ), 'rollback done' );
list( , $html ) = fetch( $url );
check( false === strpos( $html, 'ميزة معدلة' ) && false !== strpos( $html, 'ميزة تجريبية' ), 'rollback restores the previous page' );

// 5. Invalid stored config: normal page, never blank.
$product = wc_get_product( $pid );
$product->update_meta_data( Repository::PUBLISHED, '{"template":"nope","sections":"x"}' );
$product->save_meta_data();
list( $code, $html ) = fetch( $url );
check( 200 === $code && false === strpos( $html, 'ds-lp__page' ) && false !== strpos( $html, 'single-product' ), 'invalid config: WooCommerce page instead (no blank page)' );
Repository::rollback( wc_get_product( $pid ) );

// 6. Preview tokens: only the author, only with the right token.
$admin = get_user_by( 'login', 'admin' );
$token = PreviewToken::issue( $pid, $admin->ID, time(), Router::secret() );
list( , $html ) = fetch( add_query_arg( 'ds_lp_preview', $token, $url ) );
check( false === strpos( $html, 'ds-lp-preview-banner' ), 'preview link opened by a visitor: no draft' );
wp_set_current_user( $admin->ID );
$_GET['ds_lp_preview'] = $token;
check( Router::is_preview( $pid ), 'preview token valid for its author' );
$_GET['ds_lp_preview'] = PreviewToken::issue( $pid, $admin->ID, time() - 3 * HOUR_IN_SECONDS, Router::secret() );
check( ! Router::is_preview( $pid ), 'expired preview token refused' );
$_GET['ds_lp_preview'] = $token;
check( ! Router::is_preview( $pid + 1 ), 'preview token for another product refused' );
$sub = get_user_by( 'login', 'sub' );
wp_set_current_user( $sub ? $sub->ID : 0 );
check( ! Router::is_preview( $pid ), 'preview token refused for another user' );
unset( $_GET['ds_lp_preview'] );

// 7. Internal meta not in the WooCommerce REST API.
wp_set_current_user( $admin->ID );
$res  = rest_do_request( new WP_REST_Request( 'GET', '/wc/v3/products/' . $pid ) );
$keys = wp_list_pluck( $res->get_data()['meta_data'], 'key' );
check( 200 === $res->get_status() && ! preg_grep( '/^_ds_/', $keys ), 'WooCommerce REST shows no _ds_lp_ meta' );

// 8. A page saved with an older template, then switched to «ديكو»: the description shows once.
$dp = new WC_Product_Simple();
$dp->set_name( 'منتج وصف مكرر' );
$dp->set_regular_price( '1000' );
$dp->set_description( '<p>نص الوصف الفريد للاختبار ZQX</p>' );
$did = $dp->save();
Repository::save_draft( wc_get_product( $did ), 'yes', LandingConfig::defaults( 'longform' ) );
Repository::publish( wc_get_product( $did ) );
Repository::save_draft( wc_get_product( $did ), 'yes', LandingConfig::switch_template( Repository::draft( wc_get_product( $did ) )['config'], 'deco' ) );
Repository::publish( wc_get_product( $did ) );
list( , $dhtml ) = fetch( get_permalink( $did ) );
$dhtml = preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $dhtml ); // Structured data for search engines is not visible text.
check( false !== strpos( $dhtml, 'ds-lp--deco' ) && 1 === substr_count( $dhtml, 'ZQX' ), 'older page switched to deco: description shown once (' . substr_count( $dhtml, 'ZQX' ) . ')' );

// 9. Deco details are plain stacked blocks (no tabs); no payment note under the order button;
// text fields carry their name as placeholder with a visually hidden label.
check( false === strpos( $dhtml, 'role="tablist"' ) && false === strpos( $dhtml, 'role="tab"' ) && false !== strpos( $dhtml, 'ds-lp-details__heading' ), 'deco details: stacked headings, no tabs' );
check( false === strpos( $dhtml, 'ds-form-actions__note' ), 'no payment note under the order button' );
check( 1 === preg_match( '#<label class="ds-label ds-label--inside"[^>]*>[^<]+#u', $dhtml ) && 1 === preg_match( '#<input type="(text|tel)"[^>]*placeholder="[^"]+"#u', $dhtml ), 'form: names inside the fields, labels kept for screen readers' );
wp_delete_post( $did, true );
wp_delete_post( $did, true );

wp_delete_post( $pid, true );
update_option( Settings::OPTION, $settings_backup );
echo $failed ? "FAILED $failed\n" : "ALL OK\n";
exit( $failed ? 1 : 0 );
