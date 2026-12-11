<?php
/**
 * Applies the availability state of products and variations to
 * WooCommerce's own answers (is in stock, backorders allowed), so every
 * path (landing page order, cart, REST, admin) agrees. Stock quantities are
 * never changed here.
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Availability storage and WooCommerce filters.
 */
class AvailabilityService {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_is_in_stock', array( __CLASS__, 'filter_in_stock' ), 20, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( __CLASS__, 'filter_backorders' ), 20, 3 );
	}

	/**
	 * Own state of an item ('' = none).
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return string
	 */
	public static function own( $product ) {
		return Availability::normalize( (string) $product->get_meta( Availability::META, true, 'edit' ) );
	}

	/**
	 * State that applies to an item.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return string
	 */
	public static function state( $product ) {
		$parent = '';
		if ( $product->get_parent_id() && $product->is_type( 'variation' ) ) {
			$p      = wc_get_product( $product->get_parent_id() );
			$parent = $p ? self::own( $p ) : '';
		}
		return Availability::effective( self::own( $product ), $parent );
	}

	/**
	 * Lead-time text typed by the owner (item's own, else its product's).
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return string
	 */
	public static function lead_text( $product ) {
		$text = (string) $product->get_meta( Availability::META_LEAD, true, 'edit' );
		if ( '' === $text && $product->get_parent_id() && $product->is_type( 'variation' ) ) {
			$p    = wc_get_product( $product->get_parent_id() );
			$text = $p ? (string) $p->get_meta( Availability::META_LEAD, true, 'edit' ) : '';
		}
		return $text;
	}

	/**
	 * Store state and lead text (does not save the product).
	 *
	 * @param \WC_Product $product Product or variation.
	 * @param string      $state   State ('' = follow the product / default).
	 * @param string|null $lead    Lead text (null = unchanged).
	 * @return void
	 */
	public static function apply( $product, $state, $lead = null ) {
		$state = Availability::normalize( $state );
		if ( '' === $state ) {
			$product->delete_meta_data( Availability::META );
		} else {
			$product->update_meta_data( Availability::META, $state );
		}
		if ( null !== $lead ) {
			$lead = Text::line( $lead, 120 );
			if ( '' === $lead ) {
				$product->delete_meta_data( Availability::META_LEAD );
			} else {
				$product->update_meta_data( Availability::META_LEAD, $lead );
			}
		}
	}

	/**
	 * WooCommerce "is in stock".
	 *
	 * @param bool        $in_stock WooCommerce's answer.
	 * @param \WC_Product $product  Product.
	 * @return bool
	 */
	public static function filter_in_stock( $in_stock, $product ) {
		return $product instanceof \WC_Product ? Availability::in_stock( self::state( $product ), $in_stock ) : $in_stock;
	}

	/**
	 * WooCommerce "backorders allowed".
	 *
	 * @param bool        $allowed    WooCommerce's answer.
	 * @param int         $product_id Product id.
	 * @param \WC_Product $product    Product.
	 * @return bool
	 */
	public static function filter_backorders( $allowed, $product_id, $product = null ) {
		return $product instanceof \WC_Product ? Availability::backorders_allowed( self::state( $product ), $allowed ) : $allowed;
	}
}
