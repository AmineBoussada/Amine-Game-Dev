<?php
/**
 * SEO : meta description, Open Graph / Twitter, données structurées (Schema.org), sitemap.
 * Désactivé automatiquement si une extension SEO (Yoast, Rank Math, SEOPress, AIOSEO) est active.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function dzb_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

/** Description de la page courante (texte brut, 160 caractères max). */
function dzb_meta_description() {
	$d = '';
	if ( is_front_page() ) $d = dz_t( 'seo_desc' );
	elseif ( is_page_template( 'template-about.php' ) ) $d = dz_t( 'about_hero_sub' );
	elseif ( is_page_template( 'template-services.php' ) ) $d = dz_t( 'services_hero_sub' );
	elseif ( is_page_template( 'template-contact.php' ) ) $d = dz_t( 'contact_sub' );
	elseif ( is_post_type_archive( 'project' ) || is_tax( 'project_cat' ) ) $d = dz_t( 'archive_sub' );
	elseif ( is_singular() ) {
		$p = get_queried_object();
		$d = has_excerpt( $p ) ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( $p->post_content ), 30, '…' );
		if ( is_singular( 'project' ) ) {
			$loc = get_post_meta( $p->ID, 'dzb_location', true );
			if ( $loc ) $d = $loc . ' — ' . $d;
		}
	}
	if ( $d === '' ) $d = dz_t( 'seo_desc' );
	$d = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $d ) ) );
	return mb_strlen( $d ) > 160 ? rtrim( mb_substr( $d, 0, 157 ) ) . '…' : $d;
}

/** Image de partage (1200 px de large si possible). */
function dzb_share_image() {
	$id = 0;
	if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) $id = get_post_thumbnail_id( get_queried_object_id() );
	if ( $id ) {
		// Original JPEG/PNG : certaines applis n'affichent pas le WebP en aperçu.
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) return [ $src[0], $src[1], $src[2] ];
	}
	$custom = dz_opt( 'og_image' );
	if ( $custom ) return [ $custom, 1200, 630 ];
	return [ get_template_directory_uri() . '/assets/img/og-default.jpg', 1200, 630 ];
}

function dzb_current_url() {
	if ( is_singular() ) return get_permalink();
	if ( is_post_type_archive() ) return get_post_type_archive_link( get_query_var( 'post_type' ) ?: 'project' );
	if ( is_tax() || is_category() || is_tag() ) return get_term_link( get_queried_object() );
	return dz_home();
}

add_action( 'wp_head', function () {
	if ( dzb_seo_plugin_active() ) return;
	$desc = dzb_meta_description();
	$title = wp_get_document_title();
	[ $img, $w, $h ] = dzb_share_image();
	$url = dzb_current_url();
	$locale = dz_is_ar() ? 'ar_DZ' : 'fr_FR';
	$alt_locale = dz_is_ar() ? 'fr_FR' : 'ar_DZ';
	echo "\n<!-- Dz Build SEO -->\n";
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	printf( '<meta property="og:type" content="%s">' . "\n", is_singular( 'project' ) ? 'article' : 'website' );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	printf( '<meta property="og:locale" content="%s">' . "\n", $locale );
	printf( '<meta property="og:locale:alternate" content="%s">' . "\n", $alt_locale );
	printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) );
	printf( '<meta property="og:image:width" content="%d">' . "\n" . '<meta property="og:image:height" content="%d">' . "\n", (int) $w, (int) $h );
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
	printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $img ) );
	dzb_print_schema( $desc, $img );
}, 2 );

function dzb_print_schema( $desc, $img ) {
	$home = dz_home();
	$org = [
		'@type' => 'GeneralContractor',
		'@id' => trailingslashit( home_url() ) . '#organization',
		'name' => get_bloginfo( 'name' ),
		'url' => $home,
		'description' => dz_t( 'seo_desc' ),
		'logo' => get_template_directory_uri() . '/assets/img/logo-mark.png',
		'image' => $img,
		'telephone' => dz_opt( 'phone' ),
		'email' => dz_opt( 'email' ),
		'address' => [ '@type' => 'PostalAddress', 'streetAddress' => dz_opt_l( 'address', '' ), 'addressCountry' => 'DZ' ],
		'areaServed' => [ '@type' => 'Country', 'name' => dz_is_ar() ? 'الجزائر' : 'Algérie' ],
		'knowsLanguage' => [ 'fr', 'ar' ],
	];
	$same = array_values( array_filter( [ dz_opt( 'facebook' ), dz_opt( 'instagram' ), dz_opt( 'linkedin' ) ] ) );
	if ( $same ) $org['sameAs'] = $same;
	$graph = [ $org, [ '@type' => 'WebSite', '@id' => trailingslashit( home_url() ) . '#website', 'url' => $home, 'name' => get_bloginfo( 'name' ), 'inLanguage' => dz_lang(), 'publisher' => [ '@id' => $org['@id'] ] ] ];

	// Fil d'Ariane pour les pages intérieures.
	if ( ! is_front_page() ) {
		$items = [ [ dz_t( 'nav_home' ), $home ] ];
		if ( is_singular( 'project' ) || is_tax( 'project_cat' ) ) $items[] = [ dz_t( 'archive_title' ), dz_projects_url() ];
		if ( is_singular() || is_tax() || is_post_type_archive() ) $items[] = [ is_post_type_archive() ? dz_t( 'archive_title' ) : wp_strip_all_tags( is_tax() ? single_term_title( '', false ) : get_the_title( get_queried_object_id() ) ), dzb_current_url() ];
		$list = [];
		foreach ( $items as $i => [ $name, $u ] ) $list[] = [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $u ];
		if ( count( $list ) > 1 ) $graph[] = [ '@type' => 'BreadcrumbList', 'itemListElement' => $list ];
	}
	echo '<script type="application/ld+json">' . wp_json_encode( [ '@context' => 'https://schema.org', '@graph' => $graph ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}

/* Sitemap WordPress (/wp-sitemap.xml) : pas de pages auteurs. */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) { return $name === 'users' ? false : $provider; }, 10, 2 );

/* En-tête plus léger. */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
