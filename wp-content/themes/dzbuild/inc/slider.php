<?php
/**
 * Réglages des sliders (Dz Build → Sliders) : défilement automatique, durée, vitesse, effet.
 * + durée propre à chaque slide d'accueil, colonnes « Image » dans l'administration.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Valeurs par défaut. Durées en secondes, vitesse en millisecondes. */
function dzb_slider_defaults() {
	return [
		'hero_auto' => 1, 'hero_delay' => 6, 'hero_speed' => 1100, 'hero_effect' => 'fade', 'hero_pause_hover' => 1,
		'projects_auto' => 1, 'projects_delay' => 4,
		'testi_auto' => 1, 'testi_delay' => 6,
		'gallery_auto' => 1, 'gallery_delay' => 4,
	];
}
function dzb_slider_opts() {
	$o = get_option( 'dzb_slider', [] );
	return wp_parse_args( is_array( $o ) ? $o : [], dzb_slider_defaults() );
}

/** Réglages transmis au JavaScript du site (en millisecondes). */
add_action( 'wp_enqueue_scripts', function () {
	$o = dzb_slider_opts();
	$cfg = [
		'hero'     => [ 'auto' => (bool) $o['hero_auto'], 'delay' => (int) round( $o['hero_delay'] * 1000 ), 'speed' => (int) $o['hero_speed'], 'effect' => $o['hero_effect'] === 'slide' ? 'slide' : 'fade', 'pauseHover' => (bool) $o['hero_pause_hover'] ],
		'projects' => [ 'auto' => (bool) $o['projects_auto'], 'delay' => (int) round( $o['projects_delay'] * 1000 ) ],
		'testi'    => [ 'auto' => (bool) $o['testi_auto'], 'delay' => (int) round( $o['testi_delay'] * 1000 ) ],
		'gallery'  => [ 'auto' => (bool) $o['gallery_auto'], 'delay' => (int) round( $o['gallery_delay'] * 1000 ) ],
		'labels'   => dz_is_ar() ? [ 'pause' => 'إيقاف السلايدر', 'play' => 'تشغيل السلايدر' ] : [ 'pause' => 'Mettre le diaporama en pause', 'play' => 'Lancer le diaporama' ],
	];
	wp_add_inline_script( 'dzb-main', 'window.DZB_SLIDER = ' . wp_json_encode( $cfg ) . ';', 'before' );
}, 20 );

/* ---------------- Page d'administration ---------------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'dzb-texts', 'Sliders', 'Sliders', 'edit_theme_options', 'dzb-sliders', 'dzb_slider_page' );
}, 15 );

function dzb_slider_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) return;
	$o = dzb_slider_opts();
	if ( isset( $_POST['dzb_slider_nonce'] ) && wp_verify_nonce( $_POST['dzb_slider_nonce'], 'dzb_slider' ) ) {
		$in = wp_unslash( $_POST );
		$sec = function ( $k, $min, $max ) use ( $in ) { return max( $min, min( $max, round( (float) str_replace( ',', '.', $in[ $k ] ?? 0 ), 1 ) ) ); };
		$o = [
			'hero_auto' => empty( $in['hero_auto'] ) ? 0 : 1, 'hero_delay' => $sec( 'hero_delay', 2, 30 ),
			'hero_speed' => (int) max( 300, min( 3000, (int) ( $in['hero_speed'] ?? 1100 ) ) ),
			'hero_effect' => ( $in['hero_effect'] ?? '' ) === 'slide' ? 'slide' : 'fade',
			'hero_pause_hover' => empty( $in['hero_pause_hover'] ) ? 0 : 1,
			'projects_auto' => empty( $in['projects_auto'] ) ? 0 : 1, 'projects_delay' => $sec( 'projects_delay', 2, 30 ),
			'testi_auto' => empty( $in['testi_auto'] ) ? 0 : 1, 'testi_delay' => $sec( 'testi_delay', 2, 30 ),
			'gallery_auto' => empty( $in['gallery_auto'] ) ? 0 : 1, 'gallery_delay' => $sec( 'gallery_delay', 2, 30 ),
		];
		update_option( 'dzb_slider', $o );
		echo '<div class="notice notice-success is-dismissible"><p>Réglages des sliders enregistrés.</p></div>';
	}
	$num = function ( $name, $val, $min, $max, $step = '0.5' ) { printf( '<input type="number" name="%s" value="%s" min="%s" max="%s" step="%s" class="small-text"> secondes', esc_attr( $name ), esc_attr( $val ), $min, $max, $step ); };
	$chk = function ( $name, $val, $label ) { printf( '<label><input type="checkbox" name="%s" value="1" %s> %s</label>', esc_attr( $name ), checked( $val, 1, false ), esc_html( $label ) ); };
	$slides = wp_count_posts( 'hero_slide' );
	?>
	<div class="wrap">
		<h1>Sliders</h1>
		<p style="max-width:760px">Réglez ici le défilement automatique des sliders du site. Les visiteurs peuvent toujours mettre le slider d'accueil en pause avec le bouton « Pause » affiché à côté des puces du slider.
		Pour <strong>ajouter ou changer les images</strong> du slider d'accueil : <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=hero_slide' ) ); ?>">Slides d'accueil</a> (<?php echo (int) ( $slides->publish ?? 0 ); ?> publiés) → « Ajouter un slide » → « Choisir l'image du slide ».</p>
		<form method="post">
			<?php wp_nonce_field( 'dzb_slider', 'dzb_slider_nonce' ); ?>
			<h2>Slider d'accueil (grande image)</h2>
			<table class="form-table" role="presentation"><tbody>
				<tr><th scope="row">Défilement automatique</th><td><?php $chk( 'hero_auto', $o['hero_auto'], 'Passer au slide suivant tout seul' ); ?></td></tr>
				<tr><th scope="row">Durée de chaque slide</th><td><?php $num( 'hero_delay', $o['hero_delay'], 2, 30 ); ?><p class="description">Un slide peut avoir sa propre durée (champ « Durée d'affichage » dans le slide).</p></td></tr>
				<tr><th scope="row">Vitesse de transition</th><td><input type="number" name="hero_speed" value="<?php echo (int) $o['hero_speed']; ?>" min="300" max="3000" step="100" class="small-text"> millisecondes <span class="description">(1000 = 1 seconde)</span></td></tr>
				<tr><th scope="row">Effet</th><td><select name="hero_effect"><option value="fade" <?php selected( $o['hero_effect'], 'fade' ); ?>>Fondu</option><option value="slide" <?php selected( $o['hero_effect'], 'slide' ); ?>>Glissement</option></select></td></tr>
				<tr><th scope="row">Pause au survol</th><td><?php $chk( 'hero_pause_hover', $o['hero_pause_hover'], 'Mettre en pause quand la souris est sur le slider (ordinateur)' ); ?></td></tr>
			</tbody></table>
			<h2>Autres sliders</h2>
			<table class="form-table" role="presentation"><tbody>
				<tr><th scope="row">Chantiers (accueil)</th><td><?php $chk( 'projects_auto', $o['projects_auto'], 'Automatique' ); ?> — <?php $num( 'projects_delay', $o['projects_delay'], 2, 30 ); ?></td></tr>
				<tr><th scope="row">Témoignages</th><td><?php $chk( 'testi_auto', $o['testi_auto'], 'Automatique' ); ?> — <?php $num( 'testi_delay', $o['testi_delay'], 2, 30 ); ?></td></tr>
				<tr><th scope="row">Galerie (À propos)</th><td><?php $chk( 'gallery_auto', $o['gallery_auto'], 'Automatique' ); ?> — <?php $num( 'gallery_delay', $o['gallery_delay'], 2, 30 ); ?></td></tr>
			</tbody></table>
			<?php submit_button( 'Enregistrer' ); ?>
		</form>
	</div>
	<?php
}

/* ---------------- Durée propre à un slide ---------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'dzb_slide_time', 'Durée d\'affichage', function ( $post ) {
		wp_nonce_field( 'dzb_slide_time', 'dzb_slide_time_nonce' );
		$v = get_post_meta( $post->ID, 'dzb_duration', true );
		$def = dzb_slider_opts()['hero_delay'];
		printf( '<p><input type="number" name="dzb_duration" value="%s" min="2" max="30" step="0.5" class="small-text" placeholder="%s"> secondes</p><p class="description">Laissez vide pour la durée générale (%s s, <a href="%s">Sliders</a>).</p>',
			esc_attr( $v ), esc_attr( $def ), esc_html( $def ), esc_url( admin_url( 'admin.php?page=dzb-sliders' ) ) );
		echo '<p class="description">Ordre des slides : champ « Ordre » ci-dessous (Attributs), du plus petit au plus grand.</p>';
	}, 'hero_slide', 'side', 'high' );
} );
add_action( 'save_post_hero_slide', function ( $id ) {
	if ( ! isset( $_POST['dzb_slide_time_nonce'] ) || ! wp_verify_nonce( $_POST['dzb_slide_time_nonce'], 'dzb_slide_time' ) || ! current_user_can( 'edit_post', $id ) ) return;
	$v = trim( (string) wp_unslash( $_POST['dzb_duration'] ?? '' ) );
	if ( $v === '' ) delete_post_meta( $id, 'dzb_duration' );
	else update_post_meta( $id, 'dzb_duration', max( 2, min( 30, round( (float) str_replace( ',', '.', $v ), 1 ) ) ) );
} );

/** Durée du slide en millisecondes, ou 0 pour la durée générale. */
function dzb_slide_duration_ms( $post_id ) {
	$v = (float) get_post_meta( $post_id, 'dzb_duration', true );
	return $v > 0 ? (int) round( $v * 1000 ) : 0;
}

/* ---------------- Libellés et colonnes d'administration ---------------- */
add_filter( 'post_type_labels_hero_slide', function ( $l ) {
	$l->featured_image = 'Image du slide';
	$l->set_featured_image = 'Choisir l\'image du slide';
	$l->remove_featured_image = 'Retirer l\'image';
	$l->use_featured_image = 'Utiliser comme image du slide';
	return $l;
} );
add_filter( 'post_type_labels_project', function ( $l ) {
	$l->featured_image = 'Photo principale';
	$l->set_featured_image = 'Choisir la photo principale';
	$l->remove_featured_image = 'Retirer la photo';
	$l->use_featured_image = 'Utiliser comme photo principale';
	return $l;
} );
add_filter( 'admin_post_thumbnail_html', function ( $html, $post_id ) {
	if ( get_post_type( $post_id ) === 'hero_slide' ) $html .= '<p class="description">Format paysage, au moins 1920 × 1080 px. Le texte du slide s\'affiche par-dessus, à gauche.</p>';
	return $html;
}, 10, 2 );

foreach ( [ 'hero_slide', 'project', 'service' ] as $dzb_t ) {
	add_filter( "manage_{$dzb_t}_posts_columns", function ( $c ) {
		$new = [];
		foreach ( $c as $k => $v ) { if ( $k === 'title' ) $new['dzb_thumb'] = 'Image'; $new[ $k ] = $v; }
		if ( isset( $_GET['post_type'] ) && $_GET['post_type'] === 'hero_slide' ) { $new['dzb_order'] = 'Ordre'; $new['dzb_time'] = 'Durée'; }
		return $new;
	} );
	add_action( "manage_{$dzb_t}_posts_custom_column", function ( $col, $id ) {
		if ( $col === 'dzb_thumb' ) echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, [ 96, 64 ], [ 'style' => 'width:96px;height:64px;object-fit:cover;border-radius:6px' ] ) : '<span style="color:#b32d2e">Aucune image</span>';
		if ( $col === 'dzb_order' ) echo (int) get_post_field( 'menu_order', $id );
		if ( $col === 'dzb_time' ) { $ms = dzb_slide_duration_ms( $id ); echo $ms ? esc_html( ( $ms / 1000 ) . ' s' ) : esc_html( dzb_slider_opts()['hero_delay'] . ' s (général)' ); }
	}, 10, 2 );
}
add_action( 'admin_head', function () { echo '<style>.column-dzb_thumb{width:110px}.column-dzb_order,.column-dzb_time{width:110px}</style>'; } );
