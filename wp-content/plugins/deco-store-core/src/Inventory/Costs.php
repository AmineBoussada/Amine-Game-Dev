<?php
/**
 * Purchase cost of a product or variation (`_ds_purchase_cost`, a decimal
 * string in the store's currency). Confidential: read and written only for
 * users with `ds_view_costs`, or by Déco Store itself (see CostGuard).
 * Every change is logged on the item (`_ds_cost_log`: user, time, old, new).
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Core\Settings;
use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;

defined( 'ABSPATH' ) || exit;

/**
 * Cost access.
 */
class Costs {

	const META     = '_ds_purchase_cost';
	const META_LOG = '_ds_cost_log';
	const LOG_MAX  = 50;

	/**
	 * Own cost of an item (no fallback), minor units.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return int|null
	 */
	public static function own( $product ) {
		$raw = (string) $product->get_meta( self::META, true, 'edit' );
		return '' === $raw ? null : Money::to_minor( $raw, DeliveryService::decimals() );
	}

	/**
	 * Cost that applies: the variation's own, else its product's.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return int|null
	 */
	public static function effective( $product ) {
		$own = self::own( $product );
		if ( null !== $own || ! $product->get_parent_id() ) {
			return $own;
		}
		$parent = wc_get_product( $product->get_parent_id() );
		return $parent ? self::own( $parent ) : null;
	}

	/**
	 * Set the cost (null = clear) and log the change.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @param int|null    $minor   New cost.
	 * @param string      $source  manual | purchase.
	 * @param bool        $save    Save the product now (false when WooCommerce saves it afterwards).
	 * @return bool True when the value changed.
	 */
	public static function set( $product, $minor, $source = 'manual', $save = true ) {
		$old = self::own( $product );
		if ( $old === $minor ) {
			return false;
		}
		$d = DeliveryService::decimals();
		CostGuard::trusted(
			static function () use ( $product, $minor, $old, $source, $d, $save ) {
				if ( null === $minor ) {
					$product->delete_meta_data( self::META );
				} else {
					$product->update_meta_data( self::META, Money::to_decimal( $minor, $d ) );
				}
				$log   = json_decode( (string) $product->get_meta( self::META_LOG, true, 'edit' ), true );
				$log   = is_array( $log ) ? $log : array();
				$log[] = array(
					'at'     => gmdate( 'Y-m-d H:i:s' ),
					'user'   => get_current_user_id(),
					'old'    => null === $old ? null : Money::to_decimal( $old, $d ),
					'new'    => null === $minor ? null : Money::to_decimal( $minor, $d ),
					'source' => $source,
				);
				$product->update_meta_data( self::META_LOG, wp_json_encode( array_slice( $log, -self::LOG_MAX ) ) );
				if ( $save ) {
					$product->save();
				}
			}
		);
		return true;
	}

	/**
	 * Change log, newest first.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return array[]
	 */
	public static function log( $product ) {
		$log = json_decode( (string) $product->get_meta( self::META_LOG, true, 'edit' ), true );
		return is_array( $log ) ? array_reverse( $log ) : array();
	}

	/**
	 * Recompute the cost from purchases when the store uses a derived method.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id (0 = none).
	 * @return void
	 */
	public static function recompute( $product_id, $variation_id ) {
		$method = (string) Settings::get( 'cost_method' );
		if ( CostCalculator::MANUAL === $method ) {
			return;
		}
		$item = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $item ) {
			return;
		}
		$new = CostCalculator::current( $method, self::own( $item ), PurchaseService::lots_for( $product_id, $variation_id ) );
		if ( null !== $new ) {
			self::set( $item, $new, 'purchase' );
		}
	}
}
