<?php
/**
 * Store setting "landing page for every product": php landing-toggle.php on|off
 * The theme suite (tests/theme/validate.js) checks WooCommerce's own product page
 * (used for products where the landing page is switched off), so it runs with "off".
 */
$_SERVER['HTTP_HOST']   = '127.0.0.1:8080';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wordpress/wp-load.php';
wp_set_current_user( 1 );
$s                         = DecoStore\Core\Settings::all();
$s['landing_all_products'] = isset( $argv[1] ) && 'on' === $argv[1];
update_option( DecoStore\Core\Settings::OPTION, $s );
echo 'landing for every product: ' . ( DecoStore\Core\Settings::get( 'landing_all_products' ) ? 'on' : 'off' ) . "\n";
