<?php
/**
 * Purchases from suppliers (`ds_purchase_lots`: one row per product line;
 * the lines of one purchase share a `batch`). Receiving goods can add them
 * to the WooCommerce stock (ledger reason `purchase`), recomputes the cost
 * when the store uses a derived cost method, and closes the order lines
 * that were waiting for these goods.
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Core\Schema;
use DecoStore\Core\Text;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;

defined( 'ABSPATH' ) || exit;

/**
 * Purchase lots.
 */
class PurchaseService {

	const MAX_QTY   = 100000;
	const MAX_LINES = 30;

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		return Schema::table( 'purchase_lots' );
	}

	/**
	 * Lot status labels.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		return array(
			'ordered'   => __( 'مطلوب', 'deco-store-core' ),
			'partial'   => __( 'مستلم جزئياً', 'deco-store-core' ),
			'received'  => __( 'مستلم', 'deco-store-core' ),
			'cancelled' => __( 'ملغى', 'deco-store-core' ),
		);
	}

	/**
	 * Validate a purchase.
	 *
	 * @param array $header supplier_id, reference, purchased_at (Y-m-d), note.
	 * @param array $lines  product_id, variation_id, qty, unit_cost (decimal string or ''), items (int[] order item ids).
	 * @return array{header:array,lines:array,errors:string[]}
	 */
	public static function validate( array $header, array $lines ) {
		$errors   = array();
		$supplier = SupplierRepository::get( isset( $header['supplier_id'] ) ? (int) $header['supplier_id'] : 0 );
		if ( ! $supplier || SupplierRepository::ACTIVE !== $supplier['status'] ) {
			$errors[] = 'supplier_required';
		}
		$date = isset( $header['purchased_at'] ) ? (string) $header['purchased_at'] : '';
		$dt   = \DateTime::createFromFormat( '!Y-m-d', $date );
		if ( ! $dt || $dt->format( 'Y-m-d' ) !== $date ) {
			$errors[] = 'bad_date';
		}
		$out = array();
		$d   = DeliveryService::decimals();
		foreach ( array_slice( $lines, 0, self::MAX_LINES ) as $line ) {
			$pid = isset( $line['product_id'] ) ? (int) $line['product_id'] : 0;
			$vid = isset( $line['variation_id'] ) ? (int) $line['variation_id'] : 0;
			$qty = isset( $line['qty'] ) ? (int) $line['qty'] : 0;
			if ( ! $pid && ! $qty ) {
				continue; // Empty row of the form.
			}
			$product = wc_get_product( $vid ? $vid : $pid );
			if ( ! $product || ( $vid && ( ! $product->is_type( 'variation' ) || $product->get_parent_id() !== $pid ) ) || ( ! $vid && $product->is_type( 'variation' ) ) ) {
				$errors[] = 'bad_product';
				continue;
			}
			if ( $qty < 1 || $qty > self::MAX_QTY ) {
				$errors[] = 'bad_qty';
				continue;
			}
			$raw  = isset( $line['unit_cost'] ) ? trim( (string) $line['unit_cost'] ) : '';
			$cost = '' === $raw ? null : Money::to_minor( $raw, $d );
			if ( '' !== $raw && null === $cost ) {
				$errors[] = 'bad_cost';
				continue;
			}
			$out[] = array(
				'product_id'      => $pid,
				'variation_id'    => $vid,
				'qty'             => $qty,
				'unit_cost_minor' => $cost,
				'items'           => isset( $line['items'] ) ? array_values( array_filter( array_map( 'intval', (array) $line['items'] ) ) ) : array(),
			);
		}
		if ( ! $out ) {
			$errors[] = 'no_lines';
		}
		return array(
			'header' => array(
				'supplier_id'  => $supplier ? $supplier['id'] : 0,
				'reference'    => Text::line( isset( $header['reference'] ) ? (string) $header['reference'] : '', 100 ),
				'purchased_at' => $date,
				'note'         => Text::block( isset( $header['note'] ) ? (string) $header['note'] : '', 1000 ),
			),
			'lines'  => $out,
			'errors' => array_values( array_unique( $errors ) ),
		);
	}

	/**
	 * Create a validated purchase.
	 *
	 * @param array $valid Result of validate() with no errors.
	 * @return string Batch id.
	 */
	public static function create( array $valid ) {
		global $wpdb;
		$batch = bin2hex( random_bytes( 8 ) );
		$d     = DeliveryService::decimals();
		foreach ( $valid['lines'] as $line ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
				self::table(),
				array(
					'batch'        => $batch,
					'supplier_id'  => $valid['header']['supplier_id'],
					'product_id'   => $line['product_id'],
					'variation_id' => $line['variation_id'],
					'qty'          => $line['qty'],
					'received_qty' => 0,
					'unit_cost'    => null === $line['unit_cost_minor'] ? null : Money::to_decimal( $line['unit_cost_minor'], $d ),
					'status'       => 'ordered',
					'purchased_at' => $valid['header']['purchased_at'],
					'reference'    => $valid['header']['reference'],
					'note'         => $valid['header']['note'],
					'created_by'   => get_current_user_id(),
					'created_at'   => current_time( 'mysql', true ),
				)
			);
			$lot_id = (int) $wpdb->insert_id;
			foreach ( $line['items'] as $item_id ) {
				OrderHooks::link_item( $item_id, $lot_id, $line['product_id'], $line['variation_id'] );
			}
		}
		return $batch;
	}

	/**
	 * One lot.
	 *
	 * @param int $id Lot id.
	 * @return array|null
	 */
	public static function lot( $id ) {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Own table.
		return $row ? self::shape( $row ) : null;
	}

	/**
	 * Typed row.
	 *
	 * @param array $row DB row.
	 * @return array
	 */
	private static function shape( array $row ) {
		foreach ( array( 'id', 'supplier_id', 'product_id', 'variation_id', 'qty', 'received_qty', 'created_by' ) as $k ) {
			$row[ $k ] = (int) $row[ $k ];
		}
		$row['unit_cost_minor'] = null === $row['unit_cost'] ? null : Money::to_minor( (string) $row['unit_cost'], DeliveryService::decimals() );
		$row['received_at']     = null === $row['received_at'] ? '' : (string) $row['received_at'];
		return $row;
	}

	/**
	 * Lots, newest first.
	 *
	 * @param array $f     Filters: supplier_id, status, product_id.
	 * @param int   $limit Max rows.
	 * @return array[]
	 */
	public static function lots( array $f = array(), $limit = 200 ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( ! empty( $f['supplier_id'] ) ) {
			$where[] = 'supplier_id = %d';
			$args[]  = (int) $f['supplier_id'];
		}
		if ( ! empty( $f['status'] ) && isset( self::statuses()[ $f['status'] ] ) ) {
			$where[] = 'status = %s';
			$args[]  = $f['status'];
		}
		if ( ! empty( $f['product_id'] ) ) {
			$where[] = 'product_id = %d';
			$args[]  = (int) $f['product_id'];
		}
		$args[] = (int) $limit;
		$table  = self::table();
		$sql    = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d';
		$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Placeholders built above; own table.
		return array_map( array( __CLASS__, 'shape' ), (array) $rows );
	}

	/**
	 * Lots of one item, for cost computation.
	 *
	 * @param int $product_id   Product.
	 * @param int $variation_id Variation.
	 * @return array[]
	 */
	public static function lots_for( $product_id, $variation_id ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE product_id = %d AND variation_id = %d AND received_qty > 0", $product_id, $variation_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Own table.
		return array_map( array( __CLASS__, 'shape' ), (array) $rows );
	}

	/**
	 * Receive goods of a lot.
	 *
	 * @param int  $lot_id   Lot.
	 * @param int  $qty      Quantity received now.
	 * @param bool $to_stock Add to the WooCommerce stock (managed items only).
	 * @return string '' on success, else an error code.
	 */
	public static function receive( $lot_id, $qty, $to_stock ) {
		global $wpdb;
		$lot = self::lot( $lot_id );
		$qty = (int) $qty;
		if ( ! $lot || in_array( $lot['status'], array( 'received', 'cancelled' ), true ) ) {
			return 'lot_closed';
		}
		if ( $qty < 1 || $qty > $lot['qty'] - $lot['received_qty'] ) {
			return 'bad_qty';
		}
		$received = $lot['received_qty'] + $qty;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			self::table(),
			array(
				'received_qty' => $received,
				'status'       => $received >= $lot['qty'] ? 'received' : 'partial',
				'received_at'  => current_time( 'mysql', true ),
			),
			array( 'id' => $lot['id'] )
		);
		$item = wc_get_product( $lot['variation_id'] ? $lot['variation_id'] : $lot['product_id'] );
		if ( $to_stock && $item && $item->managing_stock() ) {
			Ledger::with_context(
				'purchase',
				'lot',
				$lot['id'],
				$lot['reference'],
				static function () use ( $item, $qty ) {
					wc_update_product_stock( $item, $qty, 'increase' );
				}
			);
		}
		Costs::recompute( $lot['product_id'], $lot['variation_id'] );
		OrderHooks::receive_lot( $lot['id'], $received );
		return '';
	}

	/**
	 * Cancel a lot that received nothing; its order lines wait again.
	 *
	 * @param int $lot_id Lot.
	 * @return bool
	 */
	public static function cancel( $lot_id ) {
		global $wpdb;
		$lot = self::lot( $lot_id );
		if ( ! $lot || 'ordered' !== $lot['status'] || $lot['received_qty'] > 0 ) {
			return false;
		}
		$wpdb->update( self::table(), array( 'status' => 'cancelled' ), array( 'id' => $lot['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		OrderHooks::release_lot( $lot['id'] );
		return true;
	}

	/**
	 * Counts by status.
	 *
	 * @return array<string,int>
	 */
	public static function counts() {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Own table, no input.
		$out   = array_fill_keys( array_keys( self::statuses() ), 0 );
		foreach ( (array) $rows as $r ) {
			$out[ $r['status'] ] = (int) $r['n'];
		}
		return $out;
	}

	/**
	 * Purchases of a period by supplier (cancelled lines left out).
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array<int,array{lines:int,qty:int,received:int,amount:int,unknown:int}> amount = qty × unit cost of lines with a cost; unknown = lines without one.
	 */
	public static function summary_by_supplier( $from, $to ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE purchased_at BETWEEN %s AND %s AND status <> 'cancelled'", $from, $to ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Own table.
		$out   = array();
		foreach ( array_map( array( __CLASS__, 'shape' ), (array) $rows ) as $lot ) {
			$sid = $lot['supplier_id'];
			if ( ! isset( $out[ $sid ] ) ) {
				$out[ $sid ] = array(
					'lines'    => 0,
					'qty'      => 0,
					'received' => 0,
					'amount'   => 0,
					'unknown'  => 0,
				);
			}
			++$out[ $sid ]['lines'];
			$out[ $sid ]['qty']      += $lot['qty'];
			$out[ $sid ]['received'] += $lot['received_qty'];
			if ( null === $lot['unit_cost_minor'] ) {
				++$out[ $sid ]['unknown'];
			} else {
				$out[ $sid ]['amount'] += $lot['qty'] * $lot['unit_cost_minor'];
			}
		}
		return $out;
	}
}
