<?php
/**
 * Availability states (pure, unit-tested). WooCommerce stock stays the
 * authority for quantities; the state only changes how WooCommerce answers
 * "can this be ordered?":
 * - `in_stock`: WooCommerce decides (stock quantity / stock status).
 * - `from_supplier`: bought from the supplier after the order, so it can be
 *   ordered even with no stock on hand (like a backorder).
 * - `unavailable`: cannot be ordered, whatever the stock.
 * A variation with no state of its own follows its product.
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

defined( 'ABSPATH' ) || exit;

/**
 * Availability rules.
 */
class Availability {

	const IN_STOCK      = 'in_stock';
	const FROM_SUPPLIER = 'from_supplier';
	const UNAVAILABLE   = 'unavailable';

	const META      = '_ds_availability';
	const META_LEAD = '_ds_lead_time_text';

	/**
	 * Every state.
	 *
	 * @return string[]
	 */
	public static function states() {
		return array( self::IN_STOCK, self::FROM_SUPPLIER, self::UNAVAILABLE );
	}

	/**
	 * Arabic labels (admin).
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			self::IN_STOCK      => __( 'متوفر في المخزون', 'deco-store-core' ),
			self::FROM_SUPPLIER => __( 'يُطلب من المورد بعد الطلب', 'deco-store-core' ),
			self::UNAVAILABLE   => __( 'غير متوفر', 'deco-store-core' ),
		);
	}

	/**
	 * A stored or submitted value as a known state ('' = none / follow the product).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function normalize( $value ) {
		return is_string( $value ) && in_array( $value, self::states(), true ) ? $value : '';
	}

	/**
	 * State that applies: the item's own, else its product's, else in_stock.
	 *
	 * @param mixed $own     Item value.
	 * @param mixed $product Product value (for a variation; '' otherwise).
	 * @return string
	 */
	public static function effective( $own, $product = '' ) {
		$own = self::normalize( $own );
		if ( '' !== $own ) {
			return $own;
		}
		$product = self::normalize( $product );
		return '' !== $product ? $product : self::IN_STOCK;
	}

	/**
	 * Is the item orderable, given what WooCommerce says?
	 *
	 * @param string $state       Effective state.
	 * @param bool   $wc_in_stock WooCommerce's answer.
	 * @return bool
	 */
	public static function in_stock( $state, $wc_in_stock ) {
		if ( self::UNAVAILABLE === $state ) {
			return false;
		}
		if ( self::FROM_SUPPLIER === $state ) {
			return true;
		}
		return (bool) $wc_in_stock;
	}

	/**
	 * May the order take more than the stock on hand?
	 *
	 * @param string $state      Effective state.
	 * @param bool   $wc_allowed WooCommerce's answer.
	 * @return bool
	 */
	public static function backorders_allowed( $state, $wc_allowed ) {
		if ( self::UNAVAILABLE === $state ) {
			return false;
		}
		return self::FROM_SUPPLIER === $state ? true : (bool) $wc_allowed;
	}

	/**
	 * Quantity of an order line that must be bought from the supplier.
	 *
	 * @param string   $state    Effective state.
	 * @param bool     $managed  True when the stock quantity is tracked.
	 * @param int|null $on_hand  Stock before the order.
	 * @param int      $qty      Ordered quantity.
	 * @return int 0 = nothing to buy.
	 */
	public static function to_purchase( $state, $managed, $on_hand, $qty ) {
		$qty = max( 0, (int) $qty );
		if ( self::FROM_SUPPLIER !== $state ) {
			return 0;
		}
		if ( ! $managed || null === $on_hand ) {
			return $qty;
		}
		return max( 0, $qty - max( 0, (int) $on_hand ) );
	}
}
