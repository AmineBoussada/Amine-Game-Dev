<?php
/**
 * Réglages de l'entreprise : Apparence > Personnaliser > Dz Build.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function dz_defaults() {
	return [
		'phone' => '+213 555 00 00 00', 'whatsapp' => '213555000000', 'email' => 'contact@dzbuild.dz',
		'address_fr' => 'Alger, Algérie', 'map_query' => 'Alger, Algérie', 'address_ar' => 'الجزائر العاصمة، الجزائر',
		'hours_fr' => 'Dim – Jeu : 8h – 17h', 'hours_ar' => 'الأحد – الخميس : 8:00 – 17:00',
		'stat_years' => '15', 'stat_projects' => '240', 'stat_team' => '120', 'stat_wilayas' => '18',
	];
}
function dz_opt( $key, $default = '' ) {
	$d = dz_defaults();
	return get_theme_mod( 'dzb_' . $key, $d[ $key ] ?? $default );
}

/** Valeur localisée : dzb_{key}_fr / dzb_{key}_ar, avec repli sur FR. */
function dz_opt_l( $key, $default = '' ) {
	$d = dz_defaults();
	$l = dz_lang();
	$v = get_theme_mod( 'dzb_' . $key . '_' . $l, $d[ $key . '_' . $l ] ?? '' );
	if ( $v === '' || $v === false || $v === null ) $v = get_theme_mod( 'dzb_' . $key . '_fr', $d[ $key . '_fr' ] ?? $default );
	return $v ?: $default;
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'dzb_company', [ 'title' => 'Dz Build — Entreprise', 'priority' => 30 ] );
	$fields = [
		[ 'phone', 'Téléphone' ],
		[ 'whatsapp', 'WhatsApp (chiffres, ex. 213555000000)' ],
		[ 'email', 'E-mail de réception des devis' ],
		[ 'address_fr', 'Adresse (français)' ],
		[ 'address_ar', 'العنوان (عربي)' ],
		[ 'hours_fr', 'Horaires (français)' ],
		[ 'hours_ar', 'أوقات العمل (عربي)' ],
		[ 'map_query', 'Adresse pour la carte (ex. Rue Didouche Mourad, Alger)' ],
		[ 'og_image', 'Image de partage par défaut (URL, 1200×630)' ],
		[ 'facebook', 'Facebook (URL)' ],
		[ 'instagram', 'Instagram (URL)' ],
		[ 'linkedin', 'LinkedIn (URL)' ],
		[ 'stat_years', 'Chiffre : années d\'expérience' ],
		[ 'stat_projects', 'Chiffre : chantiers livrés' ],
		[ 'stat_team', 'Chiffre : collaborateurs' ],
		[ 'stat_wilayas', 'Chiffre : wilayas couvertes' ],
	];
	foreach ( $fields as [ $id, $label ] ) {
		$default = dz_defaults()[ $id ] ?? '';
		$wp->add_setting( 'dzb_' . $id, [ 'default' => $default, 'sanitize_callback' => 'sanitize_text_field' ] );
		$wp->add_control( 'dzb_' . $id, [ 'label' => $label, 'section' => 'dzb_company', 'type' => 'text' ] );
	}
} );
