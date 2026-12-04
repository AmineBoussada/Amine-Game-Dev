<?php
/**
 * Purchase cost arithmetic (pure, unit-tested). Amounts are integer minor
 * units (see Delivery/Money); quantities are whole units.
 *
 * Methods for the current cost of an item:
 * - `manual`: the cost typed by the owner (purchases never change it).
 * - `last_purchase`: unit cost of the most recently received lot.
 * - `weighted_average`: sum(received qty × unit cost) / sum(received qty)
 *   over every received lot, rounded half up. Partial receipts count with
 *   the quantity received so far. Lots without a cost are ignored.
 * When no received lot has a cost, the manual cost is kept.
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

defined( 'ABSPATH' ) || exit;

/**
 * Cost and margin computations.
 */
class CostCalculator {

	const MANUAL   = 'manual';
	const LAST     = 'last_purchase';
	const WEIGHTED = 'weighted_average';

	/**
	 * Every method.
	 *
	 * @return string[]
	 */
	public static function methods() {
		return array( self::MANUAL, self::LAST, self::WEIGHTED );
	}

	/**
	 * Received lots that carry a cost, oldest receipt first.
	 *
	 * @param array $lots Lots: received_qty (int), unit_cost_minor (int|null), received_at (string), id (int).
	 * @return array
	 */
	private static function usable( array $lots ) {
		$out = array();
		foreach ( $lots as $lot ) {
			$qty  = isset( $lot['received_qty'] ) ? (int) $lot['received_qty'] : 0;
			$cost = isset( $lot['unit_cost_minor'] ) ? $lot['unit_cost_minor'] : null;
			if ( $qty > 0 && is_int( $cost ) && $cost >= 0 ) {
				$out[] = $lot;
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				$ta = isset( $a['received_at'] ) ? (string) $a['received_at'] : '';
				$tb = isset( $b['received_at'] ) ? (string) $b['received_at'] : '';
				if ( $ta !== $tb ) {
					return strcmp( $ta, $tb );
				}
				return ( isset( $a['id'] ) ? (int) $a['id'] : 0 ) <=> ( isset( $b['id'] ) ? (int) $b['id'] : 0 );
			}
		);
		return $out;
	}

	/**
	 * Weighted average unit cost.
	 *
	 * @param array $lots Lots.
	 * @return int|null Null when no received lot has a cost.
	 */
	public static function weighted_average( array $lots ) {
		$qty   = 0;
		$total = 0;
		foreach ( self::usable( $lots ) as $lot ) {
			$qty   += (int) $lot['received_qty'];
			$total += (int) $lot['received_qty'] * $lot['unit_cost_minor'];
		}
		if ( 0 === $qty ) {
			return null;
		}
		return intdiv( 2 * $total + $qty, 2 * $qty ); // Half up.
	}

	/**
	 * Unit cost of the last received lot.
	 *
	 * @param array $lots Lots.
	 * @return int|null
	 */
	public static function last_purchase( array $lots ) {
		$usable = self::usable( $lots );
		if ( ! $usable ) {
			return null;
		}
		$last = end( $usable );
		return $last['unit_cost_minor'];
	}

	/**
	 * Current cost of an item.
	 *
	 * @param string   $method Method.
	 * @param int|null $manual Manual cost (null = none).
	 * @param array    $lots   Lots of this item.
	 * @return int|null
	 */
	public static function current( $method, $manual, array $lots ) {
		$derived = null;
		if ( self::LAST === $method ) {
			$derived = self::last_purchase( $lots );
		} elseif ( self::WEIGHTED === $method ) {
			$derived = self::weighted_average( $lots );
		}
		return null !== $derived ? $derived : $manual;
	}

	/**
	 * Margin of an order line (delivery is not included).
	 *
	 * @param int      $revenue   Line total after discounts.
	 * @param int|null $unit_cost Unit cost snapshot (null = unknown).
	 * @param int      $qty       Quantity.
	 * @return int|null Null when the cost is unknown.
	 */
	public static function margin( $revenue, $unit_cost, $qty ) {
		if ( null === $unit_cost ) {
			return null;
		}
		return (int) $revenue - (int) $unit_cost * (int) $qty;
	}
}
