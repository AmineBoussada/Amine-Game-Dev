<?php
/**
 * Performance : préconnexion aux polices, préchargement de l'image principale, tailles d'images en WebP.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* Préconnexion à Google Fonts (les fichiers de police viennent de fonts.gstatic.com). */
add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( $type === 'preconnect' ) {
		$urls[] = [ 'href' => 'https://fonts.googleapis.com' ];
		$urls[] = [ 'href' => 'https://fonts.gstatic.com', 'crossorigin' ];
	}
	return $urls;
}, 10, 2 );

/* Précharge l'image du premier slide (élément le plus visible de l'accueil). */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) return;
	$first = get_posts( [ 'post_type' => 'hero_slide', 'numberposts' => 1, 'orderby' => 'menu_order title', 'order' => 'ASC' ] );
	if ( ! $first || ! has_post_thumbnail( $first[0] ) ) return;
	$big = get_the_post_thumbnail_url( $first[0], 'dzb-hero' );
	$small = get_the_post_thumbnail_url( $first[0], 'dzb-card' ) ?: $big;
	printf( '<link rel="preload" as="image" href="%s" media="(min-width: 641px)" fetchpriority="high">' . "\n", esc_url( $big ) );
	printf( '<link rel="preload" as="image" href="%s" media="(max-width: 640px)" fetchpriority="high">' . "\n", esc_url( $small ) );
}, 1 );

/* Les tailles générées pour les photos JPEG/PNG sont enregistrées en WebP (plus légères), si le serveur le permet. */
add_filter( 'image_editor_output_format', function ( $formats ) {
	if ( wp_image_editor_supports( [ 'mime_type' => 'image/webp' ] ) ) {
		$formats['image/jpeg'] = 'image/webp';
		$formats['image/png'] = 'image/webp';
	}
	return $formats;
} );

/* La feuille de style des blocs Gutenberg (≈115 Ko) n'est chargée que si le contenu affiché utilise des blocs. */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular() && has_blocks( get_queried_object_id() ) ) return;
	foreach ( [ 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ] as $h ) {
		wp_dequeue_style( $h );
	}
}, 100 );

/* Qualité WebP : 72 suffit pour des photos de chantier et allège nettement les fichiers. */
add_filter( 'wp_editor_set_quality', function ( $quality, $mime ) {
	return $mime === 'image/webp' ? 72 : $quality;
}, 10, 2 );
