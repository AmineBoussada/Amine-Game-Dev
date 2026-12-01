<?php
/**
 * Creates, refreshes and publishes the legal pages in WordPress.
 *
 * @package DecoStore
 */

namespace DecoStore\Legal;

use DecoStore\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Legal pages as ordinary WordPress pages marked with `_ds_legal`.
 */
class Pages {

	const META      = '_ds_legal';
	const META_HASH = '_ds_legal_hash';
	const LOCATION  = 'menu-2';

	const LINKS_TRANSIENT = 'ds_legal_links';

	/**
	 * Business values from the settings.
	 *
	 * @return array
	 */
	public static function business() {
		$all = Settings::all();
		$out = array();
		foreach ( array_keys( Templates::fields() ) as $key ) {
			$out[ $key ] = isset( $all[ $key ] ) ? $all[ $key ] : '';
		}
		return $out;
	}

	/**
	 * The page for a slug.
	 *
	 * @param string $slug Page slug.
	 * @return \WP_Post|null
	 */
	public static function find( $slug ) {
		$posts = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A handful of pages.
				'meta_value'     => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'posts_per_page' => 1,
			)
		);
		return $posts ? $posts[0] : null;
	}

	/**
	 * Published legal pages as slug => [title, url], in the fixed page order. Cached.
	 *
	 * @return array<string,array{title:string,url:string}>
	 */
	public static function links() {
		$cached = get_transient( self::LINKS_TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$links = array();
		foreach ( array_keys( Templates::pages() ) as $slug ) {
			$page = self::find( $slug );
			if ( $page && 'publish' === $page->post_status ) {
				$links[ $slug ] = array(
					'title' => get_the_title( $page ),
					'url'   => get_permalink( $page ),
				);
			}
		}
		set_transient( self::LINKS_TRANSIENT, $links, DAY_IN_SECONDS );
		return $links;
	}

	/**
	 * Forget the cached links (a legal page changed).
	 *
	 * @return void
	 */
	public static function forget_links() {
		delete_transient( self::LINKS_TRANSIENT );
	}

	/**
	 * Create missing pages as drafts and refresh the ones the owner has not edited.
	 *
	 * @return array<string,string> slug => created | updated | edited | failed.
	 */
	public static function sync() {
		// The storefront is Arabic whatever language the admin works in: write the pages in the site language.
		$site     = (string) get_option( 'WPLANG' );
		$switched = function_exists( 'switch_to_locale' ) ? switch_to_locale( '' !== $site ? $site : 'en_US' ) : false;
		$report   = self::sync_pages();
		if ( $switched ) {
			restore_previous_locale();
		}
		return $report;
	}

	/**
	 * Create or refresh the pages (current locale).
	 *
	 * @return array<string,string>
	 */
	private static function sync_pages() {
		$biz    = self::business();
		$report = array();
		foreach ( Templates::pages() as $slug => $title ) {
			$content = Templates::render( $slug, $biz );
			$page    = self::find( $slug );
			if ( ! $page ) {
				$id = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'draft',
						'post_title'   => $title,
						'post_content' => $content,
					),
					true
				);
				if ( is_wp_error( $id ) || ! $id ) {
					$report[ $slug ] = 'failed';
					continue;
				}
				update_post_meta( $id, self::META, $slug );
				update_post_meta( $id, self::META_HASH, md5( $content ) );
				$report[ $slug ] = 'created';
				continue;
			}
			if ( md5( (string) $page->post_content ) !== (string) get_post_meta( $page->ID, self::META_HASH, true ) ) {
				$report[ $slug ] = 'edited'; // The owner changed the text: never overwrite it.
				continue;
			}
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => $content,
				)
			);
			update_post_meta( $page->ID, self::META_HASH, md5( $content ) );
			$report[ $slug ] = 'updated';
		}
		return $report;
	}

	/**
	 * Publish every page whose required fields are filled.
	 *
	 * @return array<string,string> slug => published | incomplete | missing.
	 */
	public static function publish() {
		$biz    = self::business();
		$report = array();
		foreach ( Templates::pages() as $slug => $title ) {
			$page = self::find( $slug );
			if ( ! $page ) {
				$report[ $slug ] = 'missing';
				continue;
			}
			if ( Templates::missing( $slug, $biz ) ) {
				$report[ $slug ] = 'incomplete';
				continue;
			}
			if ( 'publish' !== $page->post_status ) {
				wp_update_post(
					array(
						'ID'          => $page->ID,
						'post_status' => 'publish',
					)
				);
			}
			if ( 'privacy' === $slug && ! self::has_published_privacy_page() ) {
				// WordPress registers an empty draft "Privacy Policy" page on install; replace that, never a published one.
				update_option( 'wp_page_for_privacy_policy', $page->ID );
			}
			$report[ $slug ] = 'published';
		}
		self::footer_menu();
		return $report;
	}

	/**
	 * Whether WordPress already points to a published privacy page.
	 *
	 * @return bool
	 */
	private static function has_published_privacy_page() {
		$id = (int) get_option( 'wp_page_for_privacy_policy' );
		return $id > 0 && 'publish' === get_post_status( $id );
	}

	/**
	 * Footer links: only when the theme's footer menu has no menu yet.
	 * An existing menu is never changed.
	 *
	 * @return void
	 */
	private static function footer_menu() {
		$locations = get_nav_menu_locations();
		if ( ! array_key_exists( self::LOCATION, get_registered_nav_menus() ) || ! empty( $locations[ self::LOCATION ] ) ) {
			return;
		}
		$menu_id = wp_create_nav_menu( __( 'الصفحات القانونية', 'deco-store-core' ) . ' ' . wp_date( 'Y-m-d H:i' ) );
		if ( is_wp_error( $menu_id ) ) {
			return;
		}
		foreach ( array_keys( Templates::pages() ) as $slug ) {
			$page = self::find( $slug );
			if ( $page && 'publish' === $page->post_status ) {
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'     => get_the_title( $page ),
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $page->ID,
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}
		}
		$locations[ self::LOCATION ] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}
