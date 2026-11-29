<?php
/**
 * Browser-tab icon for dark mode.
 *
 * The owner picks a second icon (Appearance > Customize > Site Identity).
 * The theme builds one small SVG that contains both icons (normal and dark)
 * and shows the right one with `prefers-color-scheme`. Browsers that read SVG
 * icons (Chrome, Edge, Firefox) switch by themselves; the others (Safari)
 * keep WordPress's normal site icon.
 * The SVG embeds 64 px PNG copies, because an SVG used as an icon cannot load
 * other files. It is rebuilt when the Customizer is saved or the site icon changes.
 *
 * @package DecoStoreChild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customizer control.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 * @return void
 */
function ds_child_dark_icon_customize( $wp_customize ) {
	$wp_customize->add_setting(
		'ds_site_icon_dark',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'ds_site_icon_dark',
			array(
				'label'       => __( 'أيقونة الموقع في الوضع الداكن', 'deco-store-child' ),
				'description' => __( 'صورة مربعة (512×512 على الأقل) تظهر في تبويب المتصفح عندما يكون جهاز الزائر في الوضع الداكن. تعمل في Chrome وEdge وFirefox؛ Safari يُبقي الأيقونة العادية. تحتاج أيضاً «أيقونة الموقع» العادية.', 'deco-store-child' ),
				'section'     => 'title_tagline',
				'mime_type'   => 'image',
				'priority'    => 61,
			)
		)
	);
}
add_action( 'customize_register', 'ds_child_dark_icon_customize' );

/**
 * Where the generated SVG is stored.
 *
 * @return array{path:string,url:string}
 */
function ds_child_dark_icon_file() {
	$up = wp_upload_dir( null, false );
	return array(
		'path' => trailingslashit( $up['basedir'] ) . 'deco-store/site-icon.svg',
		'url'  => trailingslashit( $up['baseurl'] ) . 'deco-store/site-icon.svg',
	);
}

/**
 * A 64 px PNG copy of an image attachment, as a data URI ('' on failure).
 *
 * @param int $attachment_id Attachment id.
 * @return string
 */
function ds_child_icon_data_uri( $attachment_id ) {
	$file = $attachment_id ? get_attached_file( $attachment_id ) : '';
	if ( ! $file || ! file_exists( $file ) ) {
		return '';
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return '';
	}
	$editor->resize( 64, 64, false );
	$tmp   = wp_tempnam( 'ds-icon' ) . '.png';
	$saved = $editor->save( $tmp, 'image/png' );
	if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
		return '';
	}
	$data = (string) file_get_contents( $saved['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temporary file.
	wp_delete_file( $saved['path'] );
	wp_delete_file( $tmp );
	return '' === $data ? '' : 'data:image/png;base64,' . base64_encode( $data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Embedding an image in the SVG icon.
}

/**
 * The SVG markup (pure: both data URIs given).
 *
 * @param string $light Normal icon data URI.
 * @param string $dark  Dark-mode icon data URI.
 * @return string
 */
function ds_child_dark_icon_svg( $light, $dark ) {
	return '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
		. '<style>.d{display:none}@media (prefers-color-scheme:dark){.l{display:none}.d{display:inline}}</style>'
		. '<image class="l" width="64" height="64" href="' . esc_attr( $light ) . '"/>'
		. '<image class="d" width="64" height="64" href="' . esc_attr( $dark ) . '"/>'
		. '</svg>';
}

/**
 * Build (or remove) the SVG icon.
 *
 * @return bool True when an SVG icon is in place.
 */
function ds_child_build_dark_icon() {
	$file  = ds_child_dark_icon_file();
	$light = ds_child_icon_data_uri( (int) get_option( 'site_icon' ) );
	$dark  = ds_child_icon_data_uri( (int) get_theme_mod( 'ds_site_icon_dark', 0 ) );
	if ( '' === $light || '' === $dark ) {
		if ( file_exists( $file['path'] ) ) {
			wp_delete_file( $file['path'] );
		}
		return false;
	}
	wp_mkdir_p( dirname( $file['path'] ) );
	return false !== file_put_contents( $file['path'], ds_child_dark_icon_svg( $light, $dark ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing the generated icon to uploads.
}
add_action( 'customize_save_after', 'ds_child_build_dark_icon' );
add_action( 'update_option_site_icon', 'ds_child_build_dark_icon' );
add_action( 'after_switch_theme', 'ds_child_build_dark_icon' );

/**
 * Print the SVG icon after WordPress's own icon links (front, admin, login).
 *
 * @return void
 */
function ds_child_print_dark_icon() {
	if ( ! get_option( 'site_icon' ) || ! get_theme_mod( 'ds_site_icon_dark', 0 ) ) {
		return;
	}
	$file = ds_child_dark_icon_file();
	if ( ! file_exists( $file['path'] ) ) {
		return;
	}
	echo '<link rel="icon" type="image/svg+xml" sizes="any" href="' . esc_url( add_query_arg( 'v', (string) filemtime( $file['path'] ), $file['url'] ) ) . '">' . "\n";
}
add_action( 'wp_head', 'ds_child_print_dark_icon', 100 );
add_action( 'admin_head', 'ds_child_print_dark_icon', 100 );
add_action( 'login_head', 'ds_child_print_dark_icon', 100 );
