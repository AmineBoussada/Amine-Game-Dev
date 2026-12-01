<?php
/**
 * Formulaire « Demander un devis » : enregistré dans l'admin (Demandes de devis) + e-mail.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_post_nopriv_dzb_quote', 'dzb_handle_quote' );
add_action( 'admin_post_dzb_quote', 'dzb_handle_quote' );

function dzb_handle_quote() {
	$back = isset( $_POST['_back'] ) ? esc_url_raw( wp_unslash( $_POST['_back'] ) ) : home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	$back = remove_query_arg( 'devis', $back );

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'dzb_quote' ) ) {
		wp_safe_redirect( add_query_arg( 'devis', 'err', $back ) . '#devis' ); exit;
	}
	// Honeypot anti-spam.
	if ( ! empty( $_POST['website'] ) ) { wp_safe_redirect( add_query_arg( 'devis', 'ok', $back ) . '#devis' ); exit; }

	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$type  = sanitize_text_field( wp_unslash( $_POST['type'] ?? '' ) );
	$msg   = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	$lang  = ( $_POST['lang'] ?? 'fr' ) === 'ar' ? 'ar' : 'fr';

	if ( $name === '' || strlen( preg_replace( '/\D/', '', $phone ) ) < 8 ) {
		wp_safe_redirect( add_query_arg( 'devis', 'err', $back ) . '#devis' ); exit;
	}

	$id = wp_insert_post( [ 'post_type' => 'quote_request', 'post_status' => 'publish', 'post_title' => $name ] );
	if ( $id && ! is_wp_error( $id ) ) {
		foreach ( [ 'phone' => $phone, 'email' => $email, 'type' => $type, 'message' => $msg, 'lang' => $lang ] as $k => $v ) update_post_meta( $id, 'dzb_' . $k, $v );
	}

	$to = dz_opt( 'email', get_option( 'admin_email' ) );
	$body = "Nouvelle demande de devis\n\nNom : $name\nTéléphone : $phone\nE-mail : $email\nProjet : $type\nLangue : $lang\n\n$msg\n";
	$headers = $email ? [ 'Reply-To: ' . $name . ' <' . $email . '>' ] : [];
	wp_mail( $to, '[Dz Build] Demande de devis — ' . $name, $body, $headers );

	wp_safe_redirect( add_query_arg( 'devis', 'ok', $back ) . '#devis' );
	exit;
}
