<?php
/**
 * Report figures from order rows (pure, unit-tested). Amounts are integer
 * minor units.
 *
 * Definitions (docs/PLUGIN_PHASE8.md):
 * - Counted orders: statuses in `counted` (default processing, on-hold,
 *   completed). Every figure except the cancellation counts uses them only.
 * - Revenue = order total (products + delivery − discounts) − refunds.
 * - Product sales = revenue − delivery fees.
 * - Cancellation rate = cancelled / (counted + cancelled), in basis points.
 * - Margin (cost capability): per line, line total − unit cost snapshot ×
 *   qty; lines without a cost are counted apart and left out. Store margin =
 *   sum of line margins − order-level discounts − refunds. Delivery is not
 *   included (Q15).
 *
 * @package DecoStore
 */

namespace DecoStore\Reports;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregations.
 */
class Aggregator {

	/**
	 * Default status sets.
	 *
	 * @return array{counted:string[],cancelled:string[]}
	 */
	public static function default_statuses() {
		return array(
			'counted'   => array( 'processing', 'on-hold', 'completed' ),
			'cancelled' => array( 'cancelled', 'failed', 'refunded' ),
		);
	}

	/**
	 * Integer division rounded half up (non-negative numerator expected; negatives round half away from zero).
	 *
	 * @param int $a Numerator.
	 * @param int $b Denominator (> 0).
	 * @return int
	 */
	public static function div( $a, $b ) {
		if ( $b <= 0 ) {
			return 0;
		}
		$sign = $a < 0 ? -1 : 1;
		return $sign * intdiv( 2 * abs( $a ) + $b, 2 * $b );
	}

	/**
	 * Change between two values in basis points (null when the base is 0).
	 *
	 * @param int $now    Current.
	 * @param int $before Previous.
	 * @return int|null
	 */
	public static function change_bp( $now, $before ) {
		return 0 === (int) $before ? null : self::div( ( (int) $now - (int) $before ) * 10000, abs( (int) $before ) );
	}

	/**
	 * Every figure.
	 *
	 * @param array    $rows      Order rows (see OrderRows::row()).
	 * @param array    $statuses  counted / cancelled status lists.
	 * @param bool     $costs     Compute margins.
	 * @param string[] $days    Days to fill the daily series ([] = none).
	 * @return array
	 */
	public static function run( array $rows, array $statuses, $costs, array $days = array() ) {
		$t   = array(
			'orders'    => 0,
			'revenue'   => 0,
			'products'  => 0,
			'shipping'  => 0,
			'refunded'  => 0,
			'items'     => 0,
			'discounts' => 0,
			'cancelled' => 0,
			'aov'       => 0,
			'cancel_bp' => 0,
		);
		$out = array(
			'statuses'  => array(),
			'daily'     => array_fill_keys(
				$days,
				array(
					'orders'  => 0,
					'revenue' => 0,
				)
			),
			'products'  => array(),
			'offers'    => array(),
			'wilayas'   => array(),
			'methods'   => array(),
			'templates' => array(),
			'margin'    => null,
		);
		$m   = array(
			'products'        => array(),
			'revenue_known'   => 0,
			'cost'            => 0,
			'lines_margin'    => 0,
			'unknown_lines'   => 0,
			'unknown_revenue' => 0,
			'order_discounts' => 0,
			'refunds'         => 0,
			'margin'          => 0,
		);
		foreach ( $rows as $r ) {
			$status                     = (string) $r['status'];
			$out['statuses'][ $status ] = ( isset( $out['statuses'][ $status ] ) ? $out['statuses'][ $status ] : 0 ) + 1;
			$wkey                       = (int) $r['wilaya_id'];
			if ( ! isset( $out['wilayas'][ $wkey ] ) ) {
				$out['wilayas'][ $wkey ] = array(
					'label'     => (string) $r['wilaya'],
					'orders'    => 0,
					'revenue'   => 0,
					'shipping'  => 0,
					'cancelled' => 0,
				);
			}
			if ( in_array( $status, $statuses['cancelled'], true ) ) {
				++$t['cancelled'];
				++$out['wilayas'][ $wkey ]['cancelled'];
				continue;
			}
			if ( ! in_array( $status, $statuses['counted'], true ) ) {
				continue;
			}
			$net = (int) $r['total'] - (int) $r['refunded'];
			++$t['orders'];
			$t['revenue']   += $net;
			$t['shipping']  += (int) $r['shipping'];
			$t['refunded']  += (int) $r['refunded'];
			$t['discounts'] += (int) $r['offer_discount'];
			if ( isset( $out['daily'][ $r['date'] ] ) ) {
				++$out['daily'][ $r['date'] ]['orders'];
				$out['daily'][ $r['date'] ]['revenue'] += $net;
			}
			++$out['wilayas'][ $wkey ]['orders'];
			$out['wilayas'][ $wkey ]['revenue']  += $net;
			$out['wilayas'][ $wkey ]['shipping'] += (int) $r['shipping'];
			$method                               = (string) $r['method'];
			if ( ! isset( $out['methods'][ $method ] ) ) {
				$out['methods'][ $method ] = array(
					'orders'   => 0,
					'shipping' => 0,
				);
			}
			++$out['methods'][ $method ]['orders'];
			$out['methods'][ $method ]['shipping'] += (int) $r['shipping'];
			$tpl                                    = (string) $r['template'];
			if ( ! isset( $out['templates'][ $tpl ] ) ) {
				$out['templates'][ $tpl ] = array(
					'orders'  => 0,
					'revenue' => 0,
				);
			}
			++$out['templates'][ $tpl ]['orders'];
			$out['templates'][ $tpl ]['revenue'] += $net;
			$seen                                 = array();
			foreach ( $r['offers'] as $offer ) {
				$oid = (int) $offer['id'];
				if ( isset( $seen[ $oid ] ) ) {
					continue;
				}
				$seen[ $oid ] = true;
				if ( ! isset( $out['offers'][ $oid ] ) ) {
					$out['offers'][ $oid ] = array(
						'label'    => (string) $offer['label'],
						'orders'   => 0,
						'revenue'  => 0,
						'discount' => 0,
					);
				}
				++$out['offers'][ $oid ]['orders'];
				$out['offers'][ $oid ]['revenue']  += $net;
				$out['offers'][ $oid ]['discount'] += (int) $r['offer_discount'];
			}
			foreach ( $r['lines'] as $line ) {
				$key = (int) $line['product_id'] . ':' . (int) $line['variation_id'];
				if ( ! isset( $out['products'][ $key ] ) ) {
					$out['products'][ $key ] = array(
						'name'    => (string) $line['name'],
						'qty'     => 0,
						'revenue' => 0,
						'orders'  => 0,
					);
				}
				$out['products'][ $key ]['qty']     += (int) $line['qty'];
				$out['products'][ $key ]['revenue'] += (int) $line['total'];
				++$out['products'][ $key ]['orders'];
				$t['items'] += (int) $line['qty'];
				if ( $costs ) {
					if ( ! isset( $m['products'][ $key ] ) ) {
						$m['products'][ $key ] = array(
							'name'        => (string) $line['name'],
							'qty'         => 0,
							'revenue'     => 0,
							'cost'        => 0,
							'margin'      => 0,
							'unknown_qty' => 0,
						);
					}
					if ( null === $line['cost'] ) {
						++$m['unknown_lines'];
						$m['unknown_revenue']                 += (int) $line['total'];
						$m['products'][ $key ]['unknown_qty'] += (int) $line['qty'];
						continue;
					}
					$cost                              = (int) $line['cost'] * (int) $line['qty'];
					$m['products'][ $key ]['qty']     += (int) $line['qty'];
					$m['products'][ $key ]['revenue'] += (int) $line['total'];
					$m['products'][ $key ]['cost']    += $cost;
					$m['products'][ $key ]['margin']  += (int) $line['total'] - $cost;
					$m['revenue_known']               += (int) $line['total'];
					$m['cost']                        += $cost;
					$m['lines_margin']                += (int) $line['total'] - $cost;
				}
			}
			$m['order_discounts'] += (int) $r['order_discount'];
			$m['refunds']         += (int) $r['refunded'];
		}
		$t['products']  = $t['revenue'] - $t['shipping'];
		$t['aov']       = self::div( $t['revenue'], $t['orders'] );
		$t['cancel_bp'] = self::div( $t['cancelled'] * 10000, $t['orders'] + $t['cancelled'] );
		$out['totals']  = $t;
		if ( $costs ) {
			$m['margin']    = $m['lines_margin'] - $m['order_discounts'] - $m['refunds'];
			$m['margin_bp'] = $m['revenue_known'] > 0 ? self::div( $m['lines_margin'] * 10000, $m['revenue_known'] ) : null;
			$out['margin']  = $m;
		}
		return $out;
	}

	/**
	 * Sort a keyed table by a column, descending, keeping keys.
	 *
	 * @param array  $table  Rows.
	 * @param string $column Column.
	 * @return array
	 */
	public static function sort_desc( array $table, $column ) {
		uasort(
			$table,
			static function ( $a, $b ) use ( $column ) {
				return $b[ $column ] <=> $a[ $column ];
			}
		);
		return $table;
	}
}
