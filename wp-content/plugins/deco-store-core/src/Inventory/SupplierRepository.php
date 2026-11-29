<?php
/**
 * Suppliers: private post type `ds_supplier` (never public, never in REST).
 * Contact details and notes are confidential (`ds_manage_suppliers`).
 * A supplier with purchases or linked products is archived, never deleted.
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Supplier storage.
 */
class SupplierRepository {

	const POST_TYPE = 'ds_supplier';
	const ACTIVE    = 'active';
	const ARCHIVED  = 'archived';

	/**
	 * Register the private post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array( 'name' => __( 'الموردون', 'deco-store-core' ) ),
				'public'              => false,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
				'can_export'          => false,
			)
		);
	}

	/**
	 * Clean submitted supplier data.
	 *
	 * @param array $input name, phone, email, address, notes.
	 * @return array{data:array,errors:string[]}
	 */
	public static function normalize( array $input ) {
		$get    = static function ( $key ) use ( $input ) {
			return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
		};
		$data   = array(
			'name'    => Text::line( $get( 'name' ), 120 ),
			'phone'   => Text::line( Text::western_digits( $get( 'phone' ) ), 40 ),
			'email'   => Text::line( $get( 'email' ), 120 ),
			'address' => Text::block( $get( 'address' ), 500 ),
			'notes'   => Text::block( $get( 'notes' ), 2000 ),
		);
		$errors = array();
		if ( '' === $data['name'] ) {
			$errors[] = 'name_required';
		}
		if ( '' !== $data['email'] && ! is_email( $data['email'] ) ) {
			$errors[] = 'bad_email';
		}
		return array(
			'data'   => $data,
			'errors' => $errors,
		);
	}

	/**
	 * Create or update.
	 *
	 * @param int   $id   0 = new.
	 * @param array $data Normalised data.
	 * @return int Supplier id (0 on failure).
	 */
	public static function save( $id, array $data ) {
		$args = array(
			'post_type'   => self::POST_TYPE,
			'post_status' => 'publish',
			'post_title'  => $data['name'],
		);
		if ( $id ) {
			if ( ! self::get( $id ) ) {
				return 0;
			}
			$args['ID'] = (int) $id;
			$id         = wp_update_post( $args, true );
		} else {
			$id = wp_insert_post( $args, true );
		}
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		update_post_meta(
			$id,
			'_ds_contact',
			wp_json_encode(
				array(
					'phone'   => $data['phone'],
					'email'   => $data['email'],
					'address' => $data['address'],
				)
			)
		);
		update_post_meta( $id, '_ds_notes', $data['notes'] );
		if ( '' === (string) get_post_meta( $id, '_ds_status', true ) ) {
			update_post_meta( $id, '_ds_status', self::ACTIVE );
		}
		return (int) $id;
	}

	/**
	 * One supplier.
	 *
	 * @param int $id Id.
	 * @return array|null id, name, phone, email, address, notes, status.
	 */
	public static function get( $id ) {
		$post = $id ? get_post( (int) $id ) : null;
		if ( ! $post || self::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return null;
		}
		$contact = json_decode( (string) get_post_meta( $post->ID, '_ds_contact', true ), true );
		$contact = is_array( $contact ) ? $contact : array();
		$status  = (string) get_post_meta( $post->ID, '_ds_status', true );
		return array(
			'id'      => (int) $post->ID,
			'name'    => $post->post_title,
			'phone'   => isset( $contact['phone'] ) ? (string) $contact['phone'] : '',
			'email'   => isset( $contact['email'] ) ? (string) $contact['email'] : '',
			'address' => isset( $contact['address'] ) ? (string) $contact['address'] : '',
			'notes'   => (string) get_post_meta( $post->ID, '_ds_notes', true ),
			'status'  => self::ARCHIVED === $status ? self::ARCHIVED : self::ACTIVE,
		);
	}

	/**
	 * All suppliers, by name.
	 *
	 * @param bool $with_archived Include archived ones.
	 * @return array[]
	 */
	public static function all( $with_archived = true ) {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Admin list of the store's own suppliers.
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$s = self::get( $id );
			if ( $s && ( $with_archived || self::ACTIVE === $s['status'] ) ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/**
	 * Id => name (active suppliers, plus $keep even if archived).
	 *
	 * @param int $keep Supplier id to keep in the list.
	 * @return array<int,string>
	 */
	public static function choices( $keep = 0 ) {
		$out = array();
		foreach ( self::all() as $s ) {
			if ( self::ACTIVE === $s['status'] || (int) $keep === $s['id'] ) {
				$out[ $s['id'] ] = $s['name'];
			}
		}
		return $out;
	}

	/**
	 * Does the supplier have history (purchases or linked products)?
	 *
	 * @param int $id Id.
	 * @return bool
	 */
	public static function has_history( $id ) {
		global $wpdb;
		$lots = \DecoStore\Core\Schema::table( 'purchase_lots' );
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$lots} WHERE supplier_id = %d", $id ) ) > 0 ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Own table.
			return true;
		}
		return (bool) self::linked_products( $id, 1 );
	}

	/**
	 * Products and variations whose default supplier is this one.
	 *
	 * @param int $id    Supplier id.
	 * @param int $limit Max.
	 * @return int[]
	 */
	public static function linked_products( $id, $limit = 200 ) {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => array( 'product', 'product_variation' ),
					'post_status'    => 'any',
					'posts_per_page' => (int) $limit,
					'fields'         => 'ids',
					'meta_key'       => '_ds_supplier_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin screen only.
					'meta_value'     => (string) (int) $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Admin screen only.
				)
			)
		);
	}

	/**
	 * Archive or restore.
	 *
	 * @param int  $id      Id.
	 * @param bool $archive True = archive.
	 * @return bool
	 */
	public static function set_archived( $id, $archive ) {
		if ( ! self::get( $id ) ) {
			return false;
		}
		update_post_meta( $id, '_ds_status', $archive ? self::ARCHIVED : self::ACTIVE );
		return true;
	}

	/**
	 * Delete a supplier that has no history (otherwise archive it).
	 *
	 * @param int $id Id.
	 * @return bool True when deleted.
	 */
	public static function delete( $id ) {
		if ( ! self::get( $id ) || self::has_history( $id ) ) {
			return false;
		}
		return (bool) wp_delete_post( (int) $id, true );
	}
}
