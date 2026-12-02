<?php
/**
 * Types de contenu gérés depuis l'admin WordPress :
 * Slides d'accueil, Services, Chantiers (projets), Témoignages, Demandes de devis.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', function () {
	$common = [ 'public' => true, 'show_in_rest' => true, 'menu_position' => 20, 'has_archive' => false ];
	$reg = function ( $slug, $args ) use ( $common ) { register_post_type( $slug, array_merge( $common, $args ) ); };

	$reg( 'hero_slide', [
		'labels' => [ 'name' => 'Slides d\'accueil', 'singular_name' => 'Slide', 'add_new_item' => 'Ajouter un slide', 'edit_item' => 'Modifier le slide' ],
		'menu_icon' => 'dashicons-images-alt2', 'public' => false, 'show_ui' => true, 'publicly_queryable' => false,
		'supports' => [ 'title', 'excerpt', 'thumbnail', 'page-attributes' ],
	] );

	$reg( 'service', [
		'labels' => [ 'name' => 'Services', 'singular_name' => 'Service', 'add_new_item' => 'Ajouter un service', 'edit_item' => 'Modifier le service' ],
		'menu_icon' => 'dashicons-hammer', 'public' => false, 'show_ui' => true, 'publicly_queryable' => false,
		'supports' => [ 'title', 'excerpt', 'editor', 'thumbnail', 'page-attributes' ],
	] );

	$reg( 'project', [
		'labels' => [ 'name' => 'Chantiers', 'singular_name' => 'Chantier', 'add_new_item' => 'Ajouter un chantier', 'edit_item' => 'Modifier le chantier', 'all_items' => 'Tous les chantiers' ],
		'menu_icon' => 'dashicons-building', 'has_archive' => 'chantiers', 'rewrite' => [ 'slug' => 'chantiers' ],
		'supports' => [ 'title', 'editor', 'excerpt', 'thumbnail' ],
	] );

	register_taxonomy( 'project_cat', 'project', [
		'labels' => [ 'name' => 'Types de chantier', 'singular_name' => 'Type de chantier' ],
		'hierarchical' => true, 'show_in_rest' => true, 'show_admin_column' => true, 'rewrite' => [ 'slug' => 'type-chantier' ],
	] );

	$reg( 'testimonial', [
		'labels' => [ 'name' => 'Témoignages', 'singular_name' => 'Témoignage', 'add_new_item' => 'Ajouter un témoignage', 'edit_item' => 'Modifier le témoignage' ],
		'menu_icon' => 'dashicons-format-quote', 'public' => false, 'show_ui' => true, 'publicly_queryable' => false,
		'supports' => [ 'title', 'editor' ],
	] );

	register_post_type( 'quote_request', [
		'labels' => [ 'name' => 'Demandes de devis', 'singular_name' => 'Demande de devis', 'edit_item' => 'Voir la demande' ],
		'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-email-alt', 'menu_position' => 21,
		'capability_type' => 'post', 'capabilities' => [ 'create_posts' => 'do_not_allow' ], 'map_meta_cap' => true,
		'supports' => [ 'title' ],
	] );
} );

/* ---- Polylang : rendre ces types traduisibles ---- */
add_filter( 'pll_get_post_types', function ( $types ) {
	foreach ( [ 'hero_slide', 'service', 'project', 'testimonial' ] as $t ) $types[ $t ] = $t;
	return $types;
} );
add_filter( 'pll_get_taxonomies', function ( $tax ) { $tax['project_cat'] = 'project_cat'; return $tax; } );

/* ---- Meta boxes ---- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'dzb_project', 'Détails du chantier', 'dzb_box_project', 'project', 'normal', 'high' );
	add_meta_box( 'dzb_service', 'Icône du service', 'dzb_box_service', 'service', 'side' );
	add_meta_box( 'dzb_testi', 'Auteur', 'dzb_box_testi', 'testimonial', 'normal', 'high' );
	add_meta_box( 'dzb_quote', 'Détails de la demande', 'dzb_box_quote', 'quote_request', 'normal', 'high' );
} );

function dzb_field( $id, $label, $val, $type = 'text' ) {
	printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="%5$s" id="%1$s" name="%1$s" value="%3$s" class="widefat"></p>', esc_attr( $id ), esc_html( $label ), esc_attr( $val ), '', esc_attr( $type ) );
}

function dzb_box_project( $post ) {
	wp_nonce_field( 'dzb_save', 'dzb_nonce' );
	dzb_field( 'dzb_location', 'Lieu (ville, wilaya)', get_post_meta( $post->ID, 'dzb_location', true ) );
	dzb_field( 'dzb_year', 'Année de livraison', get_post_meta( $post->ID, 'dzb_year', true ) );
	dzb_field( 'dzb_surface', 'Surface (ex. 450 m²)', get_post_meta( $post->ID, 'dzb_surface', true ) );
	$ids = get_post_meta( $post->ID, 'dzb_gallery', true );
	echo '<p><strong>Galerie photos</strong><br><input type="hidden" id="dzb_gallery" name="dzb_gallery" value="' . esc_attr( $ids ) . '">';
	echo '<button type="button" class="button" id="dzb-gallery-btn">Choisir les images…</button></p><div id="dzb-gallery-preview" style="display:flex;gap:6px;flex-wrap:wrap">';
	foreach ( array_filter( array_map( 'intval', explode( ',', (string) $ids ) ) ) as $id ) echo wp_get_attachment_image( $id, [ 80, 80 ] );
	echo '</div>';
}
function dzb_box_service( $post ) {
	wp_nonce_field( 'dzb_save', 'dzb_nonce' );
	$cur = get_post_meta( $post->ID, 'dzb_icon', true ) ?: 'building';
	echo '<select name="dzb_icon" class="widefat">';
	foreach ( dz_icon_names() as $n ) printf( '<option value="%1$s"%2$s>%1$s</option>', esc_attr( $n ), selected( $cur, $n, false ) );
	echo '</select>';
}
function dzb_box_testi( $post ) {
	wp_nonce_field( 'dzb_save', 'dzb_nonce' );
	dzb_field( 'dzb_role', 'Fonction / ville (ex. Propriétaire, Oran)', get_post_meta( $post->ID, 'dzb_role', true ) );
}
function dzb_box_quote( $post ) {
	$rows = [ 'Téléphone' => 'dzb_phone', 'E-mail' => 'dzb_email', 'Type de projet' => 'dzb_type', 'Langue' => 'dzb_lang', 'Message' => 'dzb_message' ];
	echo '<table class="form-table"><tbody>';
	foreach ( $rows as $label => $key ) printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( get_post_meta( $post->ID, $key, true ) ) ) );
	echo '</tbody></table>';
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['dzb_nonce'] ) || ! wp_verify_nonce( $_POST['dzb_nonce'], 'dzb_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	foreach ( [ 'dzb_location', 'dzb_year', 'dzb_surface', 'dzb_role' ] as $k ) {
		if ( isset( $_POST[ $k ] ) ) update_post_meta( $post_id, $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) );
	}
	if ( isset( $_POST['dzb_icon'] ) && in_array( $_POST['dzb_icon'], dz_icon_names(), true ) ) update_post_meta( $post_id, 'dzb_icon', $_POST['dzb_icon'] );
	if ( isset( $_POST['dzb_gallery'] ) ) update_post_meta( $post_id, 'dzb_gallery', implode( ',', array_filter( array_map( 'intval', explode( ',', $_POST['dzb_gallery'] ) ) ) ) );
} );

/* Sélecteur de galerie (média WP) dans l'admin des chantiers */
add_action( 'admin_footer-post.php', 'dzb_gallery_js' );
add_action( 'admin_footer-post-new.php', 'dzb_gallery_js' );
function dzb_gallery_js() {
	if ( get_post_type() !== 'project' ) return;
	wp_enqueue_media(); ?>
	<script>
	jQuery(function($){
		var frame;
		$('#dzb-gallery-btn').on('click', function(e){
			e.preventDefault();
			frame = frame || wp.media({ title:'Galerie du chantier', multiple:'add', library:{type:'image'} });
			frame.off('select').on('select', function(){
				var ids=[], html='';
				frame.state().get('selection').each(function(a){ ids.push(a.id); var s=a.attributes.sizes; html+='<img src="'+((s&&s.thumbnail)?s.thumbnail.url:a.attributes.url)+'" width="80" height="80" style="object-fit:cover">'; });
				$('#dzb_gallery').val(ids.join(',')); $('#dzb-gallery-preview').html(html);
			});
			frame.open();
		});
	});
	</script>
<?php }

/** Ordre des slides / services : menu_order. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && in_array( $q->get( 'post_type' ), [ 'hero_slide', 'service' ], true ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order title' ); $q->set( 'order', 'ASC' );
	}
} );

/** Colonne « Téléphone » dans la liste des devis. */
add_filter( 'manage_quote_request_posts_columns', function ( $c ) { return [ 'cb' => $c['cb'], 'title' => 'Client', 'phone' => 'Téléphone', 'type' => 'Projet', 'date' => $c['date'] ]; } );
add_action( 'manage_quote_request_posts_custom_column', function ( $col, $id ) {
	if ( $col === 'phone' ) echo esc_html( get_post_meta( $id, 'dzb_phone', true ) );
	if ( $col === 'type' ) echo esc_html( get_post_meta( $id, 'dzb_type', true ) );
}, 10, 2 );

add_action( 'after_switch_theme', function () {
	dzb_register_types_for_flush();
} );
function dzb_register_types_for_flush() { flush_rewrite_rules(); }
