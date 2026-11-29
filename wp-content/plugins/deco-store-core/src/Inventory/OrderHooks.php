<?php
/**
 * Inventory data on orders:
 * - At creation, each product line keeps its unit cost
 *   (`_ds_unit_cost_snapshot`, so margins never change afterwards) and,
 *   when the goods come from the supplier, a procurement status
 *   (`_ds_proc_status`, `_ds_proc_qty`); the order is flagged
 *   `_ds_needs_purchase` while a line waits.
 * - Purchases link lines (`_ds_proc_lot`) and close them on receipt.
 * The WooCommerce order status is never changed here (decision Q16 open).
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;

defined( 'ABSPATH' ) || exit;

/**
 * Order line inventory data.
 */
class OrderHooks {

	const FLAG = '_ds_needs_purchase';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'annotate_and_save' ) );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'order_cancelled' ) );
	}

	/**
	 * Item meta keys written here (hidden on the order screen).
	 *
	 * @return string[]
	 */
	public static function item_keys() {
		return array( '_ds_unit_cost_snapshot', '_ds_proc_status', '_ds_proc_qty', '_ds_proc_lot' );
	}

	/**
	 * Add cost snapshots and procurement data to a new order (not saved).
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public static function annotate( $order ) {
		$d    = DeliveryService::decimals();
		$wait = false;
		CostGuard::trusted(
			static function () use ( $order, $d, &$wait ) {
				foreach ( $order->get_items( 'line_item' ) as $item ) {
					$product = $item->get_product();
					if ( ! $product ) {
						continue;
					}
					$cost = Costs::effective( $product );
					if ( null !== $cost ) {
						$item->update_meta_data( '_ds_unit_cost_snapshot', Money::to_decimal( $cost, $d ) );
					}
					$stock_item = $product->managing_stock() ? wc_get_product( $product->get_stock_managed_by_id() ) : null;
					$need       = Availability::to_purchase(
						AvailabilityService::state( $product ),
						(bool) $stock_item,
						$stock_item ? $stock_item->get_stock_quantity() : null,
						$item->get_quantity()
					);
					if ( $need > 0 ) {
						$item->update_meta_data( '_ds_proc_status', ProcurementState::PENDING );
						$item->update_meta_data( '_ds_proc_qty', $need );
						$wait = true;
					}
				}
			}
		);
		if ( $wait ) {
			$order->update_meta_data( self::FLAG, '1' );
		}
	}

	/**
	 * Classic checkout orders (products without a landing page).
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public static function annotate_and_save( $order ) {
		if ( $order instanceof \WC_Order ) {
			self::annotate( $order );
			foreach ( $order->get_items( 'line_item' ) as $item ) {
				CostGuard::trusted( array( $item, 'save' ) );
			}
			$order->save();
		}
	}

	/**
	 * Order item and its order.
	 *
	 * @param int $item_id Item id.
	 * @return array{0:?\WC_Order_Item_Product,1:?\WC_Order}
	 */
	private static function item( $item_id ) {
		$item = \WC_Order_Factory::get_order_item( (int) $item_id );
		if ( ! $item instanceof \WC_Order_Item_Product ) {
			return array( null, null );
		}
		$order = wc_get_order( $item->get_order_id() );
		return array( $item, $order ? $order : null );
	}

	/**
	 * Change a line's procurement status.
	 *
	 * @param int    $item_id Item id.
	 * @param string $status  New status.
	 * @return bool
	 */
	public static function set_status( $item_id, $status ) {
		list( $item, $order ) = self::item( $item_id );
		if ( ! $item || ! $order ) {
			return false;
		}
		$from = (string) $item->get_meta( '_ds_proc_status' );
		if ( ! ProcurementState::can( $from, $status ) ) {
			return false;
		}
		$item->update_meta_data( '_ds_proc_status', $status );
		if ( ProcurementState::PENDING === $status ) {
			$item->delete_meta_data( '_ds_proc_lot' );
		}
		$item->save();
		$order->add_order_note(
			sprintf(
				/* translators: 1: product name, 2: status. */
				__( 'التموين: %1$s ← %2$s', 'deco-store-core' ),
				$item->get_name(),
				ProcurementState::labels()[ $status ]
			),
			0,
			true
		);
		self::refresh( $order->get_id() );
		return true;
	}

	/**
	 * Link a waiting line to a purchase lot.
	 *
	 * @param int $item_id      Item id.
	 * @param int $lot_id       Lot id.
	 * @param int $product_id   Product of the lot.
	 * @param int $variation_id Variation of the lot.
	 * @return bool
	 */
	public static function link_item( $item_id, $lot_id, $product_id, $variation_id ) {
		list( $item ) = self::item( $item_id );
		if ( ! $item || $item->get_product_id() !== (int) $product_id || $item->get_variation_id() !== (int) $variation_id || ProcurementState::PENDING !== (string) $item->get_meta( '_ds_proc_status' ) ) {
			return false;
		}
		$item->update_meta_data( '_ds_proc_lot', (int) $lot_id );
		$item->save();
		return self::set_status( $item_id, ProcurementState::ORDERED );
	}

	/**
	 * Lines linked to a lot, oldest first.
	 *
	 * @param int $lot_id Lot id.
	 * @return int[] Item ids.
	 */
	private static function lot_items( $lot_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'woocommerce_order_itemmeta';
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT order_item_id FROM {$table} WHERE meta_key = '_ds_proc_lot' AND meta_value = %s ORDER BY order_item_id ASC", (string) (int) $lot_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- WooCommerce item meta table (shared by both order storages), admin action only.
	}

	/**
	 * Close the lines covered by what a lot received so far.
	 *
	 * @param int $lot_id   Lot.
	 * @param int $received Received quantity (total).
	 * @return void
	 */
	public static function receive_lot( $lot_id, $received ) {
		$lines = array();
		foreach ( self::lot_items( $lot_id ) as $item_id ) {
			list( $item ) = self::item( $item_id );
			if ( $item && ProcurementState::ORDERED === (string) $item->get_meta( '_ds_proc_status' ) ) {
				$lines[] = array(
					'item_id' => $item_id,
					'qty'     => (int) $item->get_meta( '_ds_proc_qty' ),
				);
			}
		}
		// Quantity already used by lines received earlier from the same lot.
		$used = 0;
		foreach ( self::lot_items( $lot_id ) as $item_id ) {
			list( $item ) = self::item( $item_id );
			if ( $item && ProcurementState::RECEIVED === (string) $item->get_meta( '_ds_proc_status' ) ) {
				$used += (int) $item->get_meta( '_ds_proc_qty' );
			}
		}
		foreach ( ProcurementState::covered( $lines, (int) $received - $used ) as $item_id ) {
			self::set_status( $item_id, ProcurementState::RECEIVED );
		}
	}

	/**
	 * A lot was cancelled: its lines wait again.
	 *
	 * @param int $lot_id Lot.
	 * @return void
	 */
	public static function release_lot( $lot_id ) {
		foreach ( self::lot_items( $lot_id ) as $item_id ) {
			list( $item ) = self::item( $item_id );
			if ( $item && ProcurementState::ORDERED === (string) $item->get_meta( '_ds_proc_status' ) ) {
				self::set_status( $item_id, ProcurementState::PENDING );
			}
		}
	}

	/**
	 * Cancelled order: lines not yet ordered from the supplier are cancelled.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public static function order_cancelled( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ProcurementState::PENDING === (string) $item->get_meta( '_ds_proc_status' ) ) {
				self::set_status( $item->get_id(), ProcurementState::CANCELLED );
			}
		}
	}

	/**
	 * Keep the order flag in line with its lines.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public static function refresh( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$open = false;
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ProcurementState::is_open( (string) $item->get_meta( '_ds_proc_status' ) ) ) {
				$open = true;
			}
		}
		if ( $open ) {
			$order->update_meta_data( self::FLAG, '1' );
		} else {
			$order->delete_meta_data( self::FLAG );
		}
		$order->save();
	}

	/**
	 * Lines waiting for the supplier (pending or ordered), oldest order first.
	 *
	 * @param int $limit Max orders.
	 * @return array[] order_id, order_number, date, item_id, product_id, variation_id, name, qty, status, lot_id, supplier_id.
	 */
	public static function waiting_lines( $limit = 300 ) {
		$orders = wc_get_orders(
			array(
				'limit'      => (int) $limit,
				'orderby'    => 'date',
				'order'      => 'ASC',
				'status'     => array_keys( wc_get_order_statuses() ),
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin screen only.
					array(
						'key'   => self::FLAG,
						'value' => '1',
					),
				),
			)
		);
		$out    = array();
		foreach ( $orders as $order ) {
			foreach ( $order->get_items( 'line_item' ) as $item ) {
				$status = (string) $item->get_meta( '_ds_proc_status' );
				if ( ! ProcurementState::is_open( $status ) ) {
					continue;
				}
				$product = $item->get_product();
				$sup     = $product ? (int) $product->get_meta( '_ds_supplier_id', true, 'edit' ) : 0;
				if ( ! $sup && $product && $product->get_parent_id() ) {
					$parent = wc_get_product( $product->get_parent_id() );
					$sup    = $parent ? (int) $parent->get_meta( '_ds_supplier_id', true, 'edit' ) : 0;
				}
				$out[] = array(
					'order_id'     => $order->get_id(),
					'order_number' => $order->get_order_number(),
					'date'         => $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d' ) : '',
					'order_status' => $order->get_status(),
					'item_id'      => $item->get_id(),
					'product_id'   => $item->get_product_id(),
					'variation_id' => $item->get_variation_id(),
					'name'         => $item->get_name(),
					'qty'          => (int) $item->get_meta( '_ds_proc_qty' ),
					'status'       => $status,
					'lot_id'       => (int) $item->get_meta( '_ds_proc_lot' ),
					'supplier_id'  => $sup,
				);
			}
		}
		return $out;
	}
}
