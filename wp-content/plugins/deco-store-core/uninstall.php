<?php
/**
 * Uninstall: removes plugin data only when "delete data on uninstall" was
 * switched on in Settings. Orders are WooCommerce data and are never touched.
 *
 * @package DecoStore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$ds_core_settings = get_option( 'ds_core_settings', array() );

if ( is_array( $ds_core_settings ) && ! empty( $ds_core_settings['delete_data_on_uninstall'] ) ) {
	require_once __DIR__ . '/src/Core/Capabilities.php';
	require_once __DIR__ . '/src/Core/Schema.php';
	foreach ( get_posts(
		array(
			'post_type'      => array( 'ds_form', 'ds_offer', 'ds_supplier' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	) as $ds_core_form_id ) {
		wp_delete_post( (int) $ds_core_form_id, true );
	}
	delete_option( 'ds_default_form_id' );
	delete_option( 'ds_reports_version' );
	foreach ( array( '_ds_lp_enabled', '_ds_lp_config', '_ds_lp_config_draft', '_ds_lp_config_prev', '_ds_lp_version', '_ds_availability', '_ds_lead_time_text', '_ds_supplier_id', '_ds_purchase_cost', '_ds_cost_log' ) as $ds_core_meta_key ) {
		delete_post_meta_by_key( $ds_core_meta_key );
	}
	wp_clear_scheduled_hook( 'ds_core_daily' );
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'ds_idem_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing our own rows on uninstall.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_ds_rep_' ) . '%', $wpdb->esc_like( '_transient_timeout_ds_rep_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing our own cached report rows on uninstall.
	\DecoStore\Core\Capabilities::revoke_all();
	\DecoStore\Core\Schema::uninstall();
	delete_option( 'ds_core_settings' );
	delete_option( 'ds_core_db_version' );
	delete_option( 'ds_delivery_settings' );
}
