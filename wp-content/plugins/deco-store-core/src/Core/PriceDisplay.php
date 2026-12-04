<?php
/**
 * Price display in right-to-left text.
 *
 * @package DecoStore
 */

namespace DecoStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps amounts readable in Arabic.
 *
 * WooCommerce separates thousands with a space. Inside right-to-left text
 * each group of digits is laid out on its own, so "6 500" reads "500 6", and
 * a line may break inside the number. The number is wrapped in a
 * left-to-right isolate (plain Unicode characters, so it survives tag
 * stripping) and its spaces become no-break spaces.
 */
class PriceDisplay {

	const LRI = "\u{2066}";
	const PDI = "\u{2069}";

	/**
	 * Hook into WooCommerce price formatting.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'formatted_woocommerce_price', array( __CLASS__, 'isolate' ), 20 );
		add_filter( 'woocommerce_currency_symbol', array( __CLASS__, 'symbol' ), 10, 2 );
	}

	/**
	 * Wrap a formatted number in a left-to-right isolate.
	 *
	 * @param mixed $number Formatted number, e.g. "6 500".
	 * @return string
	 */
	public static function isolate( $number ) {
		$number = self::strip( (string) $number );
		if ( '' === $number ) {
			return $number;
		}
		$number = str_replace( array( ' ', '&nbsp;' ), "\u{00A0}", $number );
		return self::LRI . $number . self::PDI;
	}

	/**
	 * Remove the isolate characters (for CSV files and parsing).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function strip( $text ) {
		return str_replace( array( self::LRI, self::PDI ), '', (string) $text );
	}

	/**
	 * Algerian dinar symbol written "دج".
	 *
	 * @param string $symbol   Symbol.
	 * @param string $currency Currency code.
	 * @return string
	 */
	public static function symbol( $symbol, $currency ) {
		if ( 'DZD' !== $currency ) {
			return $symbol;
		}
		/**
		 * Filters the symbol shown for the Algerian dinar.
		 *
		 * @param string $symbol Default "دج".
		 */
		return (string) apply_filters( 'ds_core_currency_symbol', 'دج' );
	}
}
