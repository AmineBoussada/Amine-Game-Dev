<?php
/**
 * Dz Build — functions
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'DZB_VER', '1.1.0' );

require_once get_template_directory() . '/inc/i18n.php';
require_once get_template_directory() . '/inc/icons.php';
require_once get_template_directory() . '/inc/post-types.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/quote.php';
require_once get_template_directory() . '/inc/contact.php';
require_once get_template_directory() . '/inc/smtp.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/perf.php';
require_once get_template_directory() . '/inc/slider.php';
if ( is_admin() ) require_once get_template_directory() . '/inc/admin.php';
require_once get_template_directory() . '/inc/demo.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'custom-logo', [ 'height' => 80, 'width' => 240, 'flex-width' => true, 'flex-height' => true ] );
	register_nav_menus( [ 'primary' => 'Menu principal' ] );
	add_image_size( 'dzb-card', 900, 640, true );
	add_image_size( 'dzb-card-sm', 480, 341, true ); // même ratio : ajoutée au srcset des cartes
	add_image_size( 'dzb-hero', 2000, 1200, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	$u = get_template_directory_uri();
	$fonts = 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap';
	wp_enqueue_style( 'dzb-fonts', $fonts, [], null );
	wp_enqueue_style( 'swiper', $u . '/assets/vendor/swiper-bundle.min.css', [], '11.1.14' );
	wp_enqueue_style( 'dzb-main', $u . '/assets/css/main.css', [ 'swiper' ], DZB_VER );
	$defer = [ 'in_footer' => true, 'strategy' => 'defer' ];
	wp_enqueue_script( 'swiper', $u . '/assets/vendor/swiper-bundle.min.js', [], '11.1.14', $defer );
	wp_enqueue_script( 'gsap', $u . '/assets/vendor/gsap.min.js', [], '3.12.5', $defer );
	wp_enqueue_script( 'gsap-st', $u . '/assets/vendor/ScrollTrigger.min.js', [ 'gsap' ], '3.12.5', $defer );
	wp_enqueue_script( 'dzb-main', $u . '/assets/js/main.js', [ 'swiper', 'gsap', 'gsap-st' ], DZB_VER, $defer );
} );

// Remove the WP emoji scripts (lighter pages).
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
