<?php
/**
 * Formulaire de contact (page Contact) : envoyé par e-mail à l'entreprise et enregistré dans « Messages ».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', function () {
	register_post_type( 'contact_message', [
		'labels' => [ 'name' => 'Messages', 'singular_name' => 'Message', 'edit_item' => 'Voir le message' ],
		'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-email', 'menu_position' => 22,
		'capability_type' => 'post', 'capabilities' => [ 'create_posts' => 'do_not_allow' ], 'map_meta_cap' => true,
		'supports' => [ 'title' ],
	] );
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'dzb_msg', 'Message', function ( $post ) {
		$rows = [ 'Nom' => 'dzb_name', 'E-mail' => 'dzb_email', 'Téléphone' => 'dzb_phone', 'Langue' => 'dzb_lang', 'Message' => 'dzb_message' ];
		echo '<table class="form-table"><tbody>';
		foreach ( $rows as $label => $key ) printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( get_post_meta( $post->ID, $key, true ) ) ) );
		echo '</tbody></table>';
		$mail = get_post_meta( $post->ID, 'dzb_email', true );
		if ( $mail ) printf( '<p><a class="button button-primary" href="mailto:%1$s?subject=%2$s">Répondre par e-mail</a></p>', esc_attr( $mail ), rawurlencode( 'Re: ' . $post->post_title ) );
	}, 'contact_message', 'normal', 'high' );
} );

add_filter( 'manage_contact_message_posts_columns', function ( $c ) { return [ 'cb' => $c['cb'], 'title' => 'Sujet', 'from' => 'De', 'email' => 'E-mail', 'date' => $c['date'] ]; } );
add_action( 'manage_contact_message_posts_custom_column', function ( $col, $id ) {
	if ( $col === 'from' ) echo esc_html( get_post_meta( $id, 'dzb_name', true ) );
	if ( $col === 'email' ) echo esc_html( get_post_meta( $id, 'dzb_email', true ) );
}, 10, 2 );

add_action( 'admin_post_nopriv_dzb_contact', 'dzb_handle_contact' );
add_action( 'admin_post_dzb_contact', 'dzb_handle_contact' );

function dzb_handle_contact() {
	$back = isset( $_POST['_back'] ) ? esc_url_raw( wp_unslash( $_POST['_back'] ) ) : home_url( '/' );
	$back = remove_query_arg( 'contact', wp_validate_redirect( $back, home_url( '/' ) ) );
	$go = function ( $status ) use ( $back ) { wp_safe_redirect( add_query_arg( 'contact', $status, $back ) . '#formulaire' ); exit; };

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'dzb_contact' ) ) $go( 'err' );
	if ( ! empty( $_POST['website'] ) ) $go( 'ok' ); // honeypot

	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
	$msg     = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	$lang    = ( $_POST['lang'] ?? 'fr' ) === 'ar' ? 'ar' : 'fr';

	if ( $name === '' || ! is_email( $email ) || mb_strlen( $msg ) < 5 ) $go( 'err' );
	$subject = $subject !== '' ? $subject : 'Message du site';

	$id = wp_insert_post( [ 'post_type' => 'contact_message', 'post_status' => 'publish', 'post_title' => $subject ] );
	if ( $id && ! is_wp_error( $id ) ) {
		foreach ( [ 'name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $msg, 'lang' => $lang ] as $k => $v ) update_post_meta( $id, 'dzb_' . $k, $v );
	}

	$to = dz_opt( 'email', get_option( 'admin_email' ) );
	$body = "Nouveau message depuis le site Dz Build\n\nNom : $name\nE-mail : $email\nTéléphone : $phone\nLangue : $lang\nSujet : $subject\n\n$msg\n";
	wp_mail( $to, '[Dz Build] ' . $subject . ' — ' . $name, $body, [ 'Reply-To: ' . $name . ' <' . $email . '>' ] );
	$go( 'ok' );
}
