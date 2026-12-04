<?php
/**
 * Order rows for the reports, read through WooCommerce's order API (both
 * order storages). One row per order created in the period (store time
 * zone). Results are cached for 10 minutes and dropped as soon as any order
 * changes. Unit costs are only read for users allowed to see them.
 *
 * @package DecoStore
 */

namespace DecoStore\Reports;

use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;

defined( 'ABSPATH' ) || exit;

/**
 * Builds Aggregator rows.
 */
class OrderRows {

	const VERSION_OPTION = 'ds_reports_version';
	const MAX_ORDERS     = 5000;
	const BATCH          = 200;

	/**
	 * Hooks that invalidate the cache.
	 *
	 * @return void
	 */
	public static function init() {
		foreach ( array( 'woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_order_refunded', 'woocommerce_delete_order', 'woocommerce_trash_order', 'woocommerce_untrash_order' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'bump' ) );
		}
	}

	/**
	 * Invalidate cached figures.
	 *
	 * @return void
	 */
	public static function bump() {
		update_option( self::VERSION_OPTION, (int) get_option( self::VERSION_OPTION, 0 ) + 1, false );
	}

	/**
	 * Amount as minor units.
	 *
	 * @param mixed $amount Decimal amount.
	 * @param int   $d      Decimals.
	 * @return int
	 */
	private static function minor( $amount, $d ) {
		$text  = wc_format_decimal( (string) $amount, $d );
		$neg   = 0 === strpos( $text, '-' );
		$value = Money::to_minor( ltrim( $text, '-' ), $d );
		return ( $neg ? -1 : 1 ) * (int) $value;
	}

	/**
	 * Rows for a period.
	 *
	 * @param string $from  Y-m-d.
	 * @param string $to    Y-m-d.
	 * @param bool   $costs Read unit cost snapshots.
	 * @return array{rows:array,truncated:bool}
	 */
	public static function get( $from, $to, $costs ) {
		$key    = 'ds_rep_' . md5( $from . '|' . $to . '|' . (int) $costs . '|' . (int) get_option( self::VERSION_OPTION, 0 ) . '|' . DeliveryService::decimals() );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$tz    = wp_timezone();
		$start = ( new \DateTimeImmutable( $from . ' 00:00:00', $tz ) )->getTimestamp();
		$end   = ( new \DateTimeImmutable( $to . ' 23:59:59', $tz ) )->getTimestamp();
		$rows  = array();
		$page  = 1;
		$trunc = false;
		do {
			$orders = wc_get_orders(
				array(
					'type'         => 'shop_order',
					'status'       => array_keys( wc_get_order_statuses() ),
					'date_created' => $start . '...' . $end,
					'limit'        => self::BATCH,
					'page'         => $page,
					'orderby'      => 'ID',
					'order'        => 'ASC',
				)
			);
			foreach ( $orders as $order ) {
				if ( count( $rows ) >= self::MAX_ORDERS ) {
					$trunc = true;
					break 2;
				}
				$rows[] = self::row( $order, $costs );
			}
			++$page;
			$fetched = count( $orders );
		} while ( self::BATCH === $fetched );
		$result = array(
			'rows'      => $rows,
			'truncated' => $trunc,
		);
		set_transient( $key, $result, 10 * MINUTE_IN_SECONDS );
		return $result;
	}

	/**
	 * One order as a row.
	 *
	 * @param \WC_Order $order Order.
	 * @param bool      $costs Read unit costs.
	 * @return array
	 */
	public static function row( $order, $costs ) {
		$d        = DeliveryService::decimals();
		$pricing  = json_decode( (string) $order->get_meta( '_ds_pricing_snapshot' ), true );
		$delivery = json_decode( (string) $order->get_meta( '_ds_delivery_snapshot' ), true );
		$created  = $order->get_date_created();
		$fees     = 0;
		foreach ( $order->get_fees() as $fee ) {
			$amount = self::minor( $fee->get_total(), $d );
			$fees  += $amount < 0 ? -$amount : 0;
		}
		$offers = array();
		if ( is_array( $pricing ) && ! empty( $pricing['applied'] ) ) {
			foreach ( $pricing['applied'] as $a ) {
				$offers[] = array(
					'id'    => (int) $a['offer_id'],
					'label' => (string) $a['label'],
				);
			}
		}
		if ( is_array( $pricing ) ) {
			$fee_off  = isset( $pricing['delivery']['base_fee_minor'], $pricing['delivery']['final_fee_minor'] ) ? max( 0, (int) $pricing['delivery']['base_fee_minor'] - (int) $pricing['delivery']['final_fee_minor'] ) : 0;
			$discount = (int) $pricing['discount_total_minor'] + $fee_off;
		} else {
			$discount = self::minor( $order->get_discount_total(), $d );
		}
		$method = is_array( $delivery ) && ! empty( $delivery['method'] ) ? (string) $delivery['method'] : '';
		if ( '' === $method ) {
			$ship   = current( $order->get_items( 'shipping' ) );
			$method = $ship ? (string) $ship->get_method_id() : '';
		}
		$wilaya_id = is_array( $delivery ) && ! empty( $delivery['wilaya_id'] ) ? (int) $delivery['wilaya_id'] : 0;
		$wilaya    = is_array( $delivery ) && ! empty( $delivery['wilaya'] ) ? (string) $delivery['wilaya'] : '';
		$lines     = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$cost = null;
			if ( $costs ) {
				$raw  = (string) $item->get_meta( '_ds_unit_cost_snapshot' );
				$cost = '' === $raw ? null : Money::to_minor( $raw, $d );
			}
			$lines[] = array(
				'product_id'   => (int) $item->get_product_id(),
				'variation_id' => (int) $item->get_variation_id(),
				'name'         => wp_strip_all_tags( $item->get_name() ),
				'qty'          => (int) $item->get_quantity(),
				'total'        => self::minor( $item->get_total(), $d ),
				'cost'         => $cost,
			);
		}
		return array(
			'id'             => $order->get_id(),
			'date'           => $created ? wp_date( 'Y-m-d', $created->getTimestamp() ) : '',
			'status'         => $order->get_status(),
			'total'          => self::minor( $order->get_total(), $d ),
			'refunded'       => self::minor( $order->get_total_refunded(), $d ),
			'shipping'       => self::minor( $order->get_shipping_total(), $d ),
			'order_discount' => $fees,
			'offer_discount' => $discount,
			'source'         => (string) $order->get_meta( '_ds_source' ),
			'template'       => (string) $order->get_meta( '_ds_template' ),
			'wilaya_id'      => $wilaya_id,
			'wilaya'         => $wilaya,
			'method'         => $method,
			'offers'         => $offers,
			'lines'          => $lines,
		);
	}
}
