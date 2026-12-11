<?php
/**
 * Cost protection (docs/INVENTORY_AND_SUPPLIERS.md §5).
 *
 * - Read side: costs and suppliers live only in underscore meta, a private
 *   post type and custom tables. `_ds_` entries are removed from WooCommerce
 *   REST responses (Orders/RestPrivacy) and from product CSV exports; order
 *   item cost keys are hidden on the order screen and, being underscore
 *   keys, never printed in emails or on the customer's order pages.
 * - Write side: a signed-in user without `ds_view_costs` cannot add, change
 *   or delete a cost or supplier key through any path (product screen,
 *   quick edit, REST API, CSV import): blocked at the metadata layer.
 *   Déco Store's own writes (order snapshot at checkout, purchase receipt)
 *   run inside trusted().
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Guards cost data.
 */
class CostGuard {

	/**
	 * Depth of trusted internal writes.
	 *
	 * @var int
	 */
	private static $trusted = 0;

	/**
	 * Product / variation keys only cost-capable users may write.
	 *
	 * @return string[]
	 */
	public static function product_keys() {
		return array( Costs::META, Costs::META_LOG, '_ds_supplier_id' );
	}

	/**
	 * Order item keys only Déco Store (or a cost-capable user) may write.
	 *
	 * @return string[]
	 */
	public static function item_keys() {
		return array( '_ds_unit_cost_snapshot' );
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		foreach ( array( 'post', 'order_item' ) as $type ) {
			add_filter( "add_{$type}_metadata", array( __CLASS__, 'guard_add' ), 1, 3 );
			add_filter( "update_{$type}_metadata", array( __CLASS__, 'guard_add' ), 1, 3 );
			add_filter( "delete_{$type}_metadata", array( __CLASS__, 'guard_add' ), 1, 3 );
			add_filter( "update_{$type}_metadata_by_mid", array( __CLASS__, 'guard_mid_update' ), 1, 4 );
			add_filter( "delete_{$type}_metadata_by_mid", array( __CLASS__, 'guard_mid_delete' ), 1, 2 );
		}
		add_filter( 'woocommerce_product_export_skip_meta_keys', array( __CLASS__, 'skip_export' ), 10, 2 );
	}

	/**
	 * Run a callback as a trusted internal write.
	 *
	 * @param callable $callback Callback.
	 * @return mixed Its result.
	 */
	public static function trusted( callable $callback ) {
		++self::$trusted;
		try {
			return $callback();
		} finally {
			--self::$trusted;
		}
	}

	/**
	 * May the current request write cost keys?
	 *
	 * @return bool
	 */
	public static function may_write() {
		if ( self::$trusted > 0 ) {
			return true;
		}
		// Guests never reach a cost write path; cron/CLI run without a user.
		return ! is_user_logged_in() || current_user_can( Capabilities::VIEW_COSTS );
	}

	/**
	 * Is this a protected key?
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_protected( $key ) {
		return in_array( (string) $key, array_merge( self::product_keys(), self::item_keys() ), true );
	}

	/**
	 * Block add/update/delete by key.
	 *
	 * @param mixed  $check     Null to continue.
	 * @param int    $object_id Object id.
	 * @param string $key       Meta key.
	 * @return mixed
	 */
	public static function guard_add( $check, $object_id, $key ) {
		if ( null === $check && self::is_protected( $key ) && ! self::may_write() ) {
			return false;
		}
		return $check;
	}

	/**
	 * Block update by meta id.
	 *
	 * @param mixed  $check   Null to continue.
	 * @param int    $meta_id Meta id.
	 * @param mixed  $value   Value.
	 * @param string $key     Meta key (false when unchanged).
	 * @return mixed
	 */
	public static function guard_mid_update( $check, $meta_id, $value, $key ) {
		$type = 0 === strpos( current_filter(), 'update_order_item' ) ? 'order_item' : 'post';
		if ( null === $check && ! self::may_write() ) {
			$meta = get_metadata_by_mid( $type, $meta_id );
			if ( ( $meta && self::is_protected( $meta->meta_key ) ) || ( is_string( $key ) && self::is_protected( $key ) ) ) {
				return false;
			}
		}
		return $check;
	}

	/**
	 * Block delete by meta id.
	 *
	 * @param mixed $check   Null to continue.
	 * @param int   $meta_id Meta id.
	 * @return mixed
	 */
	public static function guard_mid_delete( $check, $meta_id ) {
		$type = 0 === strpos( current_filter(), 'delete_order_item' ) ? 'order_item' : 'post';
		if ( null === $check && ! self::may_write() ) {
			$meta = get_metadata_by_mid( $type, $meta_id );
			if ( $meta && self::is_protected( $meta->meta_key ) ) {
				return false;
			}
		}
		return $check;
	}

	/**
	 * Product CSV export never carries Déco Store internal meta.
	 *
	 * @param array       $skip    Keys to skip.
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	public static function skip_export( $skip, $product ) {
		$skip = (array) $skip;
		if ( $product instanceof \WC_Product ) {
			foreach ( $product->get_meta_data() as $meta ) {
				if ( 0 === strpos( (string) $meta->key, '_ds_' ) ) {
					$skip[] = $meta->key;
				}
			}
		}
		return $skip;
	}
}
