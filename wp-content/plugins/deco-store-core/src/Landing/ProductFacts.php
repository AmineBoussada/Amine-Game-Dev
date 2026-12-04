<?php
/**
 * Small facts shown on the "deco" product page, computed only from the
 * product's own data (pure functions, unit-tested): the short-description
 * lines shown as features, and the real discount when the product is on sale.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

defined( 'ABSPATH' ) || exit;

/**
 * Pure helpers.
 */
class ProductFacts {

	const MAX_BULLETS = 4;

	/**
	 * Feature lines from the WooCommerce short description: one per line or list item.
	 *
	 * @param string $html Short description (HTML allowed).
	 * @return string[] Plain text lines (at most MAX_BULLETS).
	 */
	public static function bullets( $html ) {
		$text  = preg_replace( '#<\s*(br|/p|/li|/div|/h[1-6])[^>]*>#i', "\n", (string) $html );
		$text  = html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pure function, unit tests run without WordPress.
		$lines = array();
		foreach ( preg_split( '/[\r\n]+/u', $text ) as $line ) {
			$line = trim( preg_replace( '/^[\s\-–—•·*✓✔]+/u', '', $line ) );
			if ( '' !== $line ) {
				$lines[] = function_exists( 'mb_substr' ) ? mb_substr( $line, 0, 80 ) : substr( $line, 0, 80 );
			}
		}
		return array_slice( $lines, 0, self::MAX_BULLETS );
	}

	/**
	 * Real discount from the regular and current prices, or null when there is none.
	 *
	 * @param float $regular Regular price.
	 * @param float $price   Current price.
	 * @return array{percent:int,saving:float}|null
	 */
	public static function discount( $regular, $price ) {
		$regular = (float) $regular;
		$price   = (float) $price;
		if ( $regular <= 0 || $price <= 0 || $price >= $regular ) {
			return null;
		}
		$percent = (int) floor( ( $regular - $price ) * 100 / $regular ); // Rounded down: never promise more than the real saving.
		return $percent >= 1 ? array(
			'percent' => $percent,
			'saving'  => round( $regular - $price, 2 ),
		) : null;
	}
}
