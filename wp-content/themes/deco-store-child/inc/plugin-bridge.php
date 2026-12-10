<?php
/**
 * What the theme passes to the Déco Store plugin (both are optional: without
 * the plugin these filters are simply never called).
 *
 * @package DecoStoreChild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Déco Store plugin: the WhatsApp number from the Customizer for the round
 * button beside the order button.
 *
 * @param string $number Number from the plugin (default '').
 * @return string
 */
function ds_child_whatsapp_for_plugin( $number ) {
	$own = (string) ds_child_get( 'whatsapp' );
	return '' !== $own ? $own : $number;
}
add_filter( 'ds_core_whatsapp_number', 'ds_child_whatsapp_for_plugin' );

/**
 * Déco Store plugin: add the owner's support item (from the trust bar texts)
 * to the trust badges of product pages.
 *
 * @param array $badges Badges as [icon, text].
 * @return array
 */
function ds_child_trust_badges_for_plugin( $badges ) {
	foreach ( array( 'trust_1', 'trust_2', 'trust_3' ) as $key ) {
		$text = (string) ds_child_get( $key );
		if ( '' !== $text && ( false !== mb_strpos( $text, 'دعم' ) || false !== mb_strpos( $text, 'مساعدة' ) ) ) {
			$badges[] = array( 'help', $text );
		}
	}
	return $badges;
}
add_filter( 'ds_core_landing_trust_badges', 'ds_child_trust_badges_for_plugin' );
