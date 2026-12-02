<?php
/**
 * Contenu de démonstration bilingue (FR/AR) — Outils > Dz Build : démo.
 * Crée les langues Polylang, slides, services, chantiers, témoignages.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
	add_management_page( 'Dz Build — contenu démo', 'Dz Build : démo', 'manage_options', 'dzb-demo', 'dzb_demo_page' );
} );

function dzb_demo_page() {
	if ( isset( $_POST['dzb_pages'] ) && check_admin_referer( 'dzb_seed' ) && current_user_can( 'manage_options' ) ) {
		$n = dzb_demo_create_pages();
		echo '<div class="notice notice-success"><p>' . esc_html( sprintf( 'Pages : %d page(s) créée(s).', $n ) ) . '</p></div>';
	}
	if ( isset( $_POST['dzb_images'] ) && check_admin_referer( 'dzb_seed' ) && current_user_can( 'manage_options' ) ) {
		$n = dzb_demo_attach_images();
		echo '<div class="notice notice-success"><p>' . esc_html( sprintf( 'Images de démonstration : %d contenus mis à jour.', $n ) ) . '</p></div>';
	}
	if ( isset( $_POST['dzb_seed'] ) && check_admin_referer( 'dzb_seed' ) && current_user_can( 'manage_options' ) ) {
		$r = dzb_seed_demo();
		echo '<div class="notice notice-success"><p>' . esc_html( $r ) . '</p></div>';
	}
	echo '<div class="wrap"><h1>Dz Build — contenu de démonstration</h1>';
	echo '<p>Crée les langues (Français / العربية) si Polylang est actif, puis des slides, services, chantiers et témoignages d\'exemple en deux langues. Ne s\'exécute qu\'une fois.</p>';
	if ( ! function_exists( 'pll_save_post_translations' ) ) echo '<p><strong>Polylang n\'est pas actif :</strong> installez et activez-le pour le bilinguisme. Le contenu sera créé en français uniquement.</p>';
	echo '<form method="post">'; wp_nonce_field( 'dzb_seed' );
	submit_button( 'Importer le contenu de démonstration', 'primary', 'dzb_seed', false );
	echo ' ';
	submit_button( 'Ajouter les images de démonstration', 'secondary', 'dzb_images', false );
	echo ' ';
	submit_button( 'Créer les pages (À propos, Services, Contact)', 'secondary', 'dzb_pages', false );
	echo '<p class="description">Les images ajoutent une photo aux slides et aux chantiers d\'exemple qui n\'en ont pas encore. Remplacez-les par les photos de vos vrais chantiers avant la mise en ligne.</p>';
	echo '</form></div>';
}

function dzb_demo_data() {
	return [
		'slides' => [
			[ 'fr' => [ 'Gros œuvre et maçonnerie', 'Villas, immeubles et ouvrages d\'art, de la fondation au toit.' ], 'ar' => [ 'الأشغال الكبرى والبناء', 'فيلات وعمارات ومنشآت، من الأساسات إلى السقف.' ] ],
			[ 'fr' => [ 'Rénovation et extension', 'Donnez une seconde vie à votre bien avec des finitions soignées.' ], 'ar' => [ 'الترميم والتوسعة', 'امنح عقارك حياة جديدة بتشطيبات متقنة.' ] ],
			[ 'fr' => [ 'Promotion immobilière', 'Des résidences modernes livrées dans les délais.' ], 'ar' => [ 'الترقية العقارية', 'إقامات عصرية تُسلَّم في الآجال المحددة.' ] ],
		],
		'services' => [
			[ 'icon' => 'building', 'fr' => [ 'Gros œuvre', 'Fondations, structure béton armé, dalles et maçonnerie.' ], 'ar' => [ 'الأشغال الكبرى', 'أساسات وهياكل خرسانية وأسقف وبناء الجدران.' ] ],
			[ 'icon' => 'home', 'fr' => [ 'Construction de villas', 'Maisons individuelles clés en main, selon vos plans.' ], 'ar' => [ 'بناء الفيلات', 'منازل فردية جاهزة للسكن حسب مخططاتك.' ] ],
			[ 'icon' => 'paint', 'fr' => [ 'Finitions', 'Plâtrerie, peinture, carrelage, étanchéité et menuiserie.' ], 'ar' => [ 'التشطيبات', 'جبس ودهان وبلاط وعزل ونجارة.' ] ],
			[ 'icon' => 'tools', 'fr' => [ 'Rénovation', 'Réhabilitation, surélévation et mise aux normes.' ], 'ar' => [ 'الترميم', 'إعادة تأهيل وتعلية ومطابقة للمعايير.' ] ],
			[ 'icon' => 'road', 'fr' => [ 'VRD & terrassement', 'Voirie, réseaux divers, terrassement et aménagements extérieurs.' ], 'ar' => [ 'الطرق والشبكات والحفر', 'طرق وشبكات وحفر وتهيئة خارجية.' ] ],
			[ 'icon' => 'plan', 'fr' => [ 'Études & suivi', 'Plans, métrés, permis de construire et suivi de chantier.' ], 'ar' => [ 'الدراسات والمتابعة', 'مخططات وقياسات ورخص بناء ومتابعة الورشة.' ] ],
		],
		'cats' => [
			'villa' => [ 'fr' => 'Villas', 'ar' => 'فيلات' ], 'immeuble' => [ 'fr' => 'Immeubles', 'ar' => 'عمارات' ],
			'reno' => [ 'fr' => 'Rénovation', 'ar' => 'ترميم' ], 'pro' => [ 'fr' => 'Locaux pro', 'ar' => 'محلات مهنية' ],
		],
		'projects' => [
			[ 'cat' => 'villa', 'year' => '2025', 'surface' => '320 m²', 'loc' => [ 'fr' => 'Oran', 'ar' => 'وهران' ], 'fr' => [ 'Villa Les Dunes', 'Villa R+1 avec piscine et finitions haut de gamme.' ], 'ar' => [ 'فيلا الكثبان', 'فيلا من طابقين مع مسبح وتشطيبات راقية.' ] ],
			[ 'cat' => 'immeuble', 'year' => '2025', 'surface' => '2 400 m²', 'loc' => [ 'fr' => 'Alger', 'ar' => 'الجزائر العاصمة' ], 'fr' => [ 'Résidence El Amel', 'Immeuble R+6 de 24 logements avec parking souterrain.' ], 'ar' => [ 'إقامة الأمل', 'عمارة من 7 طوابق و24 سكناً مع موقف تحت أرضي.' ] ],
			[ 'cat' => 'reno', 'year' => '2024', 'surface' => '180 m²', 'loc' => [ 'fr' => 'Constantine', 'ar' => 'قسنطينة' ], 'fr' => [ 'Réhabilitation Casbah', 'Rénovation complète d\'une maison traditionnelle.' ], 'ar' => [ 'إعادة تأهيل القصبة', 'ترميم كامل لمنزل تقليدي.' ] ],
			[ 'cat' => 'pro', 'year' => '2024', 'surface' => '900 m²', 'loc' => [ 'fr' => 'Sétif', 'ar' => 'سطيف' ], 'fr' => [ 'Centre d\'affaires Hodna', 'Plateaux de bureaux modulables sur 4 niveaux.' ], 'ar' => [ 'مركز أعمال الحضنة', 'مكاتب قابلة للتعديل على 4 مستويات.' ] ],
			[ 'cat' => 'villa', 'year' => '2023', 'surface' => '450 m²', 'loc' => [ 'fr' => 'Tlemcen', 'ar' => 'تلمسان' ], 'fr' => [ 'Villa Zianides', 'Villa contemporaine sur trois niveaux.' ], 'ar' => [ 'فيلا الزيانيين', 'فيلا عصرية على ثلاثة مستويات.' ] ],
			[ 'cat' => 'immeuble', 'year' => '2023', 'surface' => '1 800 m²', 'loc' => [ 'fr' => 'Annaba', 'ar' => 'عنابة' ], 'fr' => [ 'Résidence Corniche', 'Programme résidentiel de 18 appartements.' ], 'ar' => [ 'إقامة الكورنيش', 'برنامج سكني من 18 شقة.' ] ],
		],
		'testimonials' => [
			[ 'role' => [ 'fr' => 'Propriétaire, Oran', 'ar' => 'مالك، وهران' ], 'fr' => [ 'Karim B.', 'Chantier propre, délais tenus et une équipe à l\'écoute. Ma villa est exactement comme sur les plans.' ], 'ar' => [ 'كريم ب.', 'ورشة نظيفة وآجال محترمة وفريق متفهّم. فيلتي مطابقة تماماً للمخططات.' ] ],
			[ 'role' => [ 'fr' => 'Promoteur, Alger', 'ar' => 'مرقٍّ عقاري، الجزائر' ], 'fr' => [ 'Samia M.', 'Dz Build a livré notre résidence avant l\'échéance, avec un vrai souci de la qualité.' ], 'ar' => [ 'سامية م.', 'سلّمت Dz Build إقامتنا قبل الموعد مع اهتمام حقيقي بالجودة.' ] ],
			[ 'role' => [ 'fr' => 'Gérant, Sétif', 'ar' => 'مسيّر، سطيف' ], 'fr' => [ 'Yacine H.', 'Devis clair, prix respecté, et un suivi de chantier très professionnel.' ], 'ar' => [ 'ياسين ه.', 'عرض سعر واضح وسعر محترم ومتابعة احترافية للورشة.' ] ],
		],
	];
}

function dzb_seed_demo() {
	if ( get_option( 'dzb_demo_done' ) ) return 'Le contenu de démonstration a déjà été importé.';
	$pll = function_exists( 'pll_save_post_translations' ) && function_exists( 'PLL' );

	if ( $pll ) {
		// Polylang >= 3.7 : PLL()->model->languages->add() ; versions antérieures : model->add_language().
		$model = PLL()->model;
		$adder = ( isset( $model->languages ) && method_exists( $model->languages, 'add' ) ) ? [ $model->languages, 'add' ] : ( method_exists( $model, 'add_language' ) ? [ $model, 'add_language' ] : null );
		if ( $adder && ! $model->get_language( 'fr' ) ) {
			$r1 = call_user_func( $adder, [ 'name' => 'Français', 'slug' => 'fr', 'locale' => 'fr_FR', 'rtl' => 0, 'flag' => 'fr', 'term_group' => 0 ] );
			$r2 = call_user_func( $adder, [ 'name' => 'العربية', 'slug' => 'ar', 'locale' => 'ar', 'rtl' => 1, 'flag' => 'dz', 'term_group' => 1 ] );
			foreach ( [ $r1, $r2 ] as $r ) if ( is_wp_error( $r ) ) return 'Erreur Polylang : ' . $r->get_error_message();
			if ( method_exists( $model, 'clean_languages_cache' ) ) $model->clean_languages_cache();
		}
		if ( ! $model->get_language( 'fr' ) ) $pll = false;
	}
	$set_lang = function ( $id, $lang ) use ( $pll ) { if ( $pll && function_exists( 'pll_set_post_language' ) ) pll_set_post_language( $id, $lang ); };
	$langs = $pll ? [ 'fr', 'ar' ] : [ 'fr' ];
	$d = dzb_demo_data();

	$make = function ( $type, $entry, $extra_meta = [], $order = 0, $content_as = 'excerpt' ) use ( $langs, $set_lang, $pll ) {
		$ids = [];
		foreach ( $langs as $l ) {
			[ $title, $text ] = $entry[ $l ];
			$args = [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => $order ];
			if ( $content_as === 'content' ) $args['post_content'] = $text; else $args['post_excerpt'] = $text;
			if ( $type === 'project' ) { $args['post_excerpt'] = $text; $args['post_content'] = $text; }
			$id = wp_insert_post( $args );
			$set_lang( $id, $l );
			foreach ( $extra_meta as $k => $v ) update_post_meta( $id, $k, is_array( $v ) ? ( $v[ $l ] ?? $v['fr'] ) : $v );
			$ids[ $l ] = $id;
		}
		if ( $pll && count( $ids ) > 1 ) pll_save_post_translations( $ids );
		return $ids;
	};

	foreach ( $d['slides'] as $i => $s ) $make( 'hero_slide', $s, [], $i );
	foreach ( $d['services'] as $i => $s ) $make( 'service', $s, [ 'dzb_icon' => $s['icon'] ], $i );
	foreach ( $d['testimonials'] as $i => $s ) $make( 'testimonial', $s, [ 'dzb_role' => $s['role'] ], $i, 'content' );

	// Catégories de chantiers.
	$cat_ids = [];
	foreach ( $d['cats'] as $key => $names ) {
		$tr = [];
		foreach ( $langs as $l ) {
			$t = wp_insert_term( $names[ $l ], 'project_cat', [ 'slug' => $key . '-' . $l ] );
			if ( is_wp_error( $t ) ) continue;
			$tr[ $l ] = $t['term_id'];
			if ( $pll && function_exists( 'pll_set_term_language' ) ) pll_set_term_language( $t['term_id'], $l );
		}
		if ( $pll && count( $tr ) > 1 ) pll_save_term_translations( $tr );
		$cat_ids[ $key ] = $tr;
	}
	foreach ( $d['projects'] as $i => $p ) {
		$ids = $make( 'project', $p, [ 'dzb_location' => $p['loc'], 'dzb_year' => $p['year'], 'dzb_surface' => $p['surface'] ], $i );
		foreach ( $ids as $l => $id ) if ( isset( $cat_ids[ $p['cat'] ][ $l ] ) ) wp_set_object_terms( $id, [ (int) $cat_ids[ $p['cat'] ][ $l ] ], 'project_cat' );
	}

	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'blogname', 'Dz Build' );
	update_option( 'blogdescription', 'Entreprise de construction' );
	flush_rewrite_rules();
	dzb_demo_create_pages();
	dzb_demo_attach_images();
	update_option( 'dzb_demo_done', 1 );
	return 'Contenu de démonstration importé' . ( $pll ? ' (FR + AR).' : ' (FR uniquement, Polylang inactif).' );
}

/**
 * Images de démonstration (assets/demo/) : 1re image = image mise en avant, les suivantes = galerie.
 * Clés = titres français du contenu de démo ; la traduction arabe reçoit les mêmes images.
 */
function dzb_demo_images_map() {
	return [
		'hero_slide' => [
			'Gros œuvre et maçonnerie' => [ 'chantier-ingenieurs.webp' ],
			'Rénovation et extension'  => [ 'gros-oeuvre-maison.webp' ],
			'Promotion immobilière'    => [ 'residence-livree.webp' ],
		],
		'service' => [
			'Gros œuvre'              => [ 'chantier-grue.webp' ],
			'Construction de villas'  => [ 'gros-oeuvre-maison.webp' ],
			'Finitions'               => [ 'residence-livree.webp' ],
			'Rénovation'              => [ 'gros-oeuvre-detail.webp' ],
			'VRD & terrassement'      => [ 'grand-chantier.webp' ],
			'Études & suivi'          => [ 'chantier-ingenieurs.webp' ],
		],
		'project' => [
			'Villa Les Dunes'          => [ 'gros-oeuvre-maison.webp', 'gros-oeuvre-detail.webp' ],
			'Résidence El Amel'        => [ 'residence-livree.webp', 'chantier-grue.webp', 'grand-chantier.webp' ],
			'Réhabilitation Casbah'    => [ 'chantier-ingenieurs.webp', 'gros-oeuvre-detail.webp' ],
			'Centre d\'affaires Hodna' => [ 'chantier-grue.webp', 'chantier-ingenieurs.webp' ],
			'Villa Zianides'           => [ 'gros-oeuvre-detail.webp', 'gros-oeuvre-maison.webp' ],
			'Résidence Corniche'       => [ 'grand-chantier.webp', 'residence-livree.webp' ],
		],
	];
}

/** Importe un fichier de assets/demo/ dans la médiathèque (une seule fois) et renvoie son ID. */
function dzb_demo_attachment( $file ) {
	$cache = get_option( 'dzb_demo_media', [] );
	if ( ! empty( $cache[ $file ] ) && get_post( $cache[ $file ] ) ) return (int) $cache[ $file ];
	$src = get_template_directory() . '/assets/demo/' . $file;
	if ( ! is_readable( $src ) ) return 0;
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	if ( ! $tmp || ! copy( $src, $tmp ) ) return 0;
	$id = media_handle_sideload( [ 'name' => 'dzbuild-' . $file, 'tmp_name' => $tmp ], 0, 'Dz Build — image de démonstration' );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); return 0; }
	update_post_meta( $id, '_wp_attachment_image_alt', 'Chantier de construction — image de démonstration' );
	$cache[ $file ] = $id;
	update_option( 'dzb_demo_media', $cache, false );
	return (int) $id;
}

/** Ajoute les images aux contenus de démo qui n'ont pas encore d'image. Renvoie le nombre de contenus mis à jour. */
function dzb_demo_attach_images() {
	$pll = function_exists( 'pll_get_post_translations' );
	$count = 0;
	foreach ( dzb_demo_images_map() as $type => $items ) {
		foreach ( $items as $title => $files ) {
			$args = [ 'post_type' => $type, 'title' => $title, 'numberposts' => 1, 'post_status' => 'any', 'suppress_filters' => false ];
			if ( $pll ) $args['lang'] = 'fr';
			$found = get_posts( $args );
			if ( ! $found ) continue;
			$ids = $pll ? array_values( pll_get_post_translations( $found[0]->ID ) ) : [ $found[0]->ID ];
			if ( ! $ids ) $ids = [ $found[0]->ID ];
			$media = array_values( array_filter( array_map( 'dzb_demo_attachment', $files ) ) );
			if ( ! $media ) continue;
			foreach ( $ids as $pid ) {
				if ( has_post_thumbnail( $pid ) ) continue;
				set_post_thumbnail( $pid, $media[0] );
				if ( $type === 'project' && count( $media ) > 1 ) update_post_meta( $pid, 'dzb_gallery', implode( ',', array_slice( $media, 1 ) ) );
				$count++;
			}
		}
	}
	return $count;
}

/**
 * Crée les pages À propos, Services et Contact (FR + AR liées par Polylang) si elles n'existent pas.
 * Renvoie le nombre de pages créées.
 */
function dzb_demo_create_pages() {
	$pll = function_exists( 'pll_set_post_language' ) && function_exists( 'pll_languages_list' ) && pll_languages_list();
	$langs = $pll ? [ 'fr', 'ar' ] : [ 'fr' ];
	$pages = [
		'about'    => [ 'fr' => 'À propos', 'ar' => 'من نحن' ],
		'services' => [ 'fr' => 'Nos services', 'ar' => 'خدماتنا' ],
		'contact'  => [ 'fr' => 'Contact', 'ar' => 'اتصل بنا' ],
	];
	$created = 0;
	foreach ( $pages as $key => $titles ) {
		$tpl = 'template-' . $key . '.php';
		$ids = [];
		foreach ( $langs as $l ) {
			$args = [ 'post_type' => 'page', 'numberposts' => 1, 'post_status' => 'any', 'meta_key' => '_wp_page_template', 'meta_value' => $tpl ];
			if ( $pll ) $args['lang'] = $l;
			$found = get_posts( $args );
			if ( $found ) { $ids[ $l ] = $found[0]->ID; continue; }
			$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $titles[ $l ], 'post_content' => '' ] );
			if ( ! $id || is_wp_error( $id ) ) continue;
			update_post_meta( $id, '_wp_page_template', $tpl );
			if ( $pll ) pll_set_post_language( $id, $l );
			$ids[ $l ] = $id;
			$created++;
		}
		if ( $pll && count( $ids ) > 1 ) pll_save_post_translations( $ids );
	}
	return $created;
}
