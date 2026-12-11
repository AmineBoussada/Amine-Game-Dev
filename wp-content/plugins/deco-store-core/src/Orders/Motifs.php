<?php
/**
 * Several motifs in one order (e.g. aluminium foil: 1 × 0176, 2 × 432, 4 × 056).
 *
 * A simple product lists its motifs in the landing page's order form section:
 * each motif is an image with a reference. The customer orders lines
 * (reference + quantity); the price and offers count the total quantity, and
 * the order keeps one line for the product with the breakdown as item meta.
 *
 * @package DecoStore\Core
 */

namespace DecoStore\Orders;

use DecoStore\Landing\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Motif references of a product, and validation of the ordered lines.
 */
final class Motifs {

	/**
	 * Fewer than this many motifs: the normal single quantity is used.
	 */
	const MIN = 2;

	/**
	 * Does the order form ask for the quantity itself? Then its field is used and motif lines are not.
	 *
	 * @param array|null $form Form definition (FormRepository::get()).
	 * @return bool
	 */
	public static function form_has_qty( $form ) {
		return is_array( $form ) && in_array( 'quantity', array_column( (array) $form['fields'], 'maps_to' ), true );
	}

	/**
	 * Why the customer does or does not see motif lines, for the product box.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{code:string,count:int} code: on | not_simple | none | unpublished | disabled | form_qty.
	 */
	public static function status( $product ) {
		if ( ! $product->is_type( 'simple' ) ) {
			return array(
				'code'  => 'not_simple',
				'count' => 0,
			);
		}
		$stored = Repository::published( $product );
		$live   = $stored['valid'] ? self::from_config( $stored['config'] ) : array( 'items' => array() );
		$draft  = self::from_config( Repository::draft( $product )['config'] );
		$count  = count( $live['items'] );
		if ( ! $count ) {
			$count = count( $draft['items'] );
			return array(
				'code'  => $count ? 'unpublished' : 'none',
				'count' => $count,
			);
		}
		if ( ! Repository::enabled( $product ) ) {
			$code = 'disabled';
		} else {
			$id   = (int) $stored['config']['form']['form_id'];
			$form = $id ? \DecoStore\Forms\FormRepository::get( $id ) : null;
			$form = $form ? $form : \DecoStore\Forms\FormRepository::get( \DecoStore\Forms\FormRepository::default_id() );
			$code = self::form_has_qty( $form ) ? 'form_qty' : 'on';
		}
		return array(
			'code'  => $code,
			'count' => $count,
		);
	}

	/**
	 * Motifs of a product as the customer sees them (published landing page).
	 *
	 * @param \WC_Product|null $product Product.
	 * @return array{items: array<int,array{ref:string,image:int}>, grid: bool}
	 */
	public static function for_product( $product ) {
		$none = array(
			'items' => array(),
			'grid'  => false,
		);
		if ( ! $product || ! $product->is_type( 'simple' ) || ! Repository::enabled( $product ) ) {
			return $none;
		}
		$stored = Repository::published( $product );
		return empty( $stored['valid'] ) ? $none : self::from_config( $stored['config'] );
	}

	/**
	 * Motifs of a landing config: those of its order form section (pure).
	 *
	 * @param array $config Normalised landing config.
	 * @return array{items: array<int,array{ref:string,image:int}>, grid: bool}
	 */
	public static function from_config( array $config ) {
		foreach ( $config['sections'] as $section ) {
			if ( 'order_form' === $section['type'] ) {
				return self::from_data( $section['data'] );
			}
		}
		return array(
			'items' => array(),
			'grid'  => false,
		);
	}

	/**
	 * Motifs from the order form section data (pure).
	 *
	 * @param array $data Section data.
	 * @return array{items: array<int,array{ref:string,image:int}>, grid: bool}
	 */
	public static function from_data( array $data ) {
		$items = array();
		$seen  = array();
		foreach ( isset( $data['motifs'] ) && is_array( $data['motifs'] ) ? $data['motifs'] : array() as $row ) {
			$ref = isset( $row['ref'] ) ? trim( (string) $row['ref'] ) : '';
			$key = self::key( $ref );
			if ( '' === $ref || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$items[]      = array(
				'ref'   => $ref,
				'image' => isset( $row['image']['id'] ) ? (int) $row['image']['id'] : 0,
			);
		}
		return array(
			'items' => count( $items ) >= self::MIN ? $items : array(),
			'grid'  => ! empty( $data['motif_grid'] ),
		);
	}

	/**
	 * Validate the ordered lines (pure). Unknown references or quantities make the whole list invalid.
	 *
	 * @param mixed $raw     Lines from the request: [{ref, qty}, …].
	 * @param array $items   Motifs of the product (for_product()['items']).
	 * @param int   $max_qty Highest total quantity.
	 * @return array{lines: array<int,array{ref:string,qty:int}>, total: int}|null Null when invalid or empty.
	 */
	public static function parse( $raw, array $items, $max_qty ) {
		if ( ! is_array( $raw ) || ! $raw || count( $raw ) > count( $items ) * 4 ) {
			return null;
		}
		$known = array();
		foreach ( $items as $item ) {
			$known[ self::key( $item['ref'] ) ] = $item['ref'];
		}
		$qty = array();
		foreach ( $raw as $line ) {
			$ref = is_array( $line ) && isset( $line['ref'] ) && is_scalar( $line['ref'] ) ? self::key( (string) $line['ref'] ) : '';
			$n   = is_array( $line ) && isset( $line['qty'] ) && is_scalar( $line['qty'] ) && preg_match( '/^\d{1,4}$/', (string) $line['qty'] ) ? (int) $line['qty'] : 0;
			if ( ! isset( $known[ $ref ] ) || $n < 1 ) {
				return null;
			}
			$qty[ $ref ] = ( isset( $qty[ $ref ] ) ? $qty[ $ref ] : 0 ) + $n; // The same reference twice is one line.
		}
		$total = array_sum( $qty );
		if ( $total > $max_qty ) {
			return null;
		}
		$lines = array();
		foreach ( $qty as $ref => $n ) {
			$lines[] = array(
				'ref' => $known[ $ref ],
				'qty' => $n,
			);
		}
		return array(
			'lines' => $lines,
			'total' => $total,
		);
	}

	/**
	 * Breakdown shown on the order and the confirmation (pure): «0176 × 1، 432 × 2».
	 *
	 * @param array $lines Lines from parse().
	 * @return string
	 */
	public static function text( array $lines ) {
		$parts = array();
		foreach ( $lines as $line ) {
			$parts[] = $line['ref'] . ' × ' . (int) $line['qty'];
		}
		return implode( '، ', $parts );
	}

	/**
	 * Comparison key of a reference: case and spaces do not matter.
	 *
	 * @param string $ref Reference.
	 * @return string
	 */
	private static function key( $ref ) {
		return strtolower( preg_replace( '/\s+/u', '', $ref ) );
	}
}
