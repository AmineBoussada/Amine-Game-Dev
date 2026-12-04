<?php
/**
 * Offer cards for a product page: for each offer the customer may pick,
 * the server computes what it saves at the quantity it needs (with the real
 * pricing engine), and marks the best saving. Display only: the order total
 * is recomputed when the order is sent.
 *
 * @package DecoStore
 */

namespace DecoStore\Offers;

use DecoStore\Delivery\DeliveryService;
use DecoStore\Delivery\Money;
use DecoStore\Orders\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Offer card data.
 */
class DisplayProvider {

	/**
	 * Quantity an offer needs to apply (its minimum quantity or first tier, else 1).
	 *
	 * @param array $offer Normalised offer.
	 * @return int
	 */
	public static function needed_qty( array $offer ) {
		$qty = 1;
		if ( null !== $offer['conditions']['min_qty'] ) {
			$qty = max( $qty, (int) $offer['conditions']['min_qty'] );
		}
		if ( 'qty_discount' === $offer['type'] && $offer['tiers'] ) {
			$qty = max( $qty, (int) $offer['tiers'][0]['min_qty'] );
		}
		return min( $qty, Checkout::MAX_QTY );
	}

	/**
	 * Id of the card with the biggest positive saving (0 if none).
	 *
	 * @param array<int,int> $savings Offer id => saving in minor units.
	 * @return int
	 */
	public static function best( array $savings ) {
		$best = 0;
		$max  = 0;
		ksort( $savings );
		foreach ( $savings as $id => $saving ) {
			if ( $saving > $max ) {
				$max  = $saving;
				$best = (int) $id;
			}
		}
		return $best;
	}

	/**
	 * Cards for a product.
	 *
	 * @param \WC_Product $product Product (parent).
	 * @return array[] {id,label,qty,saving (text),saving_minor,total (text),best}
	 */
	public static function cards( $product ) {
		$d       = DeliveryService::decimals();
		$fmt     = static function ( $minor ) use ( $d ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( (float) Money::to_decimal( (int) $minor, $d ) ) ), ENT_QUOTES, 'UTF-8' );
		};
		$cards   = array();
		$savings = array();
		foreach ( Checkout::selectable_offers( $product ) as $offer ) {
			$qty    = self::needed_qty( $offer );
			$card   = array(
				'id'           => (int) $offer['id'],
				'label'        => $offer['label'],
				'qty'          => $qty,
				'saving'       => '',
				'saving_minor' => 0,
				'total'        => '',
				'best'         => false,
			);
			$result = 'bundle' === $offer['type'] || $product->is_type( 'variable' ) ? null : EngineInputs::price_single(
				array(
					'product_id'      => $product->get_id(),
					'qty'             => $qty,
					'chosen_offer_id' => (int) $offer['id'],
				)
			);
			if ( $result && $result['ok'] ) {
				$saving                 = (int) $result['discount_total_minor'];
				$card['saving_minor']   = $saving;
				$card['saving']         = $saving > 0 ? $fmt( $saving ) : '';
				$card['total']          = $fmt( $result['lines_total_minor'] - $result['order_discount_minor'] );
				$savings[ $card['id'] ] = $saving;
			}
			$cards[] = $card;
		}
		$best = self::best( $savings );
		foreach ( $cards as $i => $card ) {
			$cards[ $i ]['best'] = $card['id'] === $best && count( $cards ) > 1;
		}
		return $cards;
	}
}
