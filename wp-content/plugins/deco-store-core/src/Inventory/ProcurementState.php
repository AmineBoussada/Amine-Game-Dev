<?php
/**
 * Procurement status of a supplier-sourced order line (pure, unit-tested).
 * Kept apart from the WooCommerce order status (owner decision Q16 still
 * open: the order status is never changed by procurement).
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

defined( 'ABSPATH' ) || exit;

/**
 * Statuses: pending → ordered → received, or cancelled.
 */
class ProcurementState {

	const PENDING   = 'pending';
	const ORDERED   = 'ordered';
	const RECEIVED  = 'received';
	const CANCELLED = 'cancelled';

	/**
	 * Allowed moves.
	 *
	 * @return array<string,string[]>
	 */
	public static function transitions() {
		return array(
			self::PENDING   => array( self::ORDERED, self::RECEIVED, self::CANCELLED ),
			self::ORDERED   => array( self::RECEIVED, self::CANCELLED, self::PENDING ),
			self::RECEIVED  => array(),
			self::CANCELLED => array( self::PENDING ),
		);
	}

	/**
	 * Arabic labels.
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			self::PENDING   => __( 'بانتظار الشراء', 'deco-store-core' ),
			self::ORDERED   => __( 'تم الطلب من المورد', 'deco-store-core' ),
			self::RECEIVED  => __( 'تم الاستلام', 'deco-store-core' ),
			self::CANCELLED => __( 'ملغى', 'deco-store-core' ),
		);
	}

	/**
	 * Is the move allowed?
	 *
	 * @param string $from Current status.
	 * @param string $to   New status.
	 * @return bool
	 */
	public static function can( $from, $to ) {
		$map = self::transitions();
		return isset( $map[ $from ] ) && in_array( $to, $map[ $from ], true );
	}

	/**
	 * Still waiting for goods?
	 *
	 * @param string $status Status.
	 * @return bool
	 */
	public static function is_open( $status ) {
		return self::PENDING === $status || self::ORDERED === $status;
	}

	/**
	 * Lines covered by a received quantity, oldest order first.
	 *
	 * @param array $lines    Lines: item_id (int), qty (int), in the order to serve them.
	 * @param int   $received Quantity received so far for the purchase lot.
	 * @return int[] Item ids fully covered.
	 */
	public static function covered( array $lines, $received ) {
		$left = (int) $received;
		$out  = array();
		foreach ( $lines as $line ) {
			$qty = (int) $line['qty'];
			if ( $qty > $left ) {
				break;
			}
			$left -= $qty;
			$out[] = (int) $line['item_id'];
		}
		return $out;
	}
}
