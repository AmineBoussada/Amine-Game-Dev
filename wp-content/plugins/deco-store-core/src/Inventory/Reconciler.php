<?php
/**
 * Ledger vs WooCommerce stock (pure, unit-tested). Report only: nothing is
 * corrected automatically. A drift means the stock changed without going
 * through WooCommerce (direct database edit, another tool, an import that
 * bypasses the product API).
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

defined( 'ABSPATH' ) || exit;

/**
 * Compares balances.
 */
class Reconciler {

	/**
	 * Items whose last recorded balance differs from the current stock.
	 *
	 * @param array<string,int|null> $ledger Key => last balance_after in the ledger.
	 * @param array<string,int|null> $stock  Key => current WooCommerce stock (managed items only).
	 * @return array{drift:array,untracked:string[]} drift rows: key, ledger, stock, diff (stock - ledger).
	 */
	public static function compare( array $ledger, array $stock ) {
		$drift     = array();
		$untracked = array();
		foreach ( $stock as $key => $qty ) {
			if ( ! array_key_exists( $key, $ledger ) || null === $ledger[ $key ] ) {
				$untracked[] = (string) $key;
				continue;
			}
			$qty = null === $qty ? 0 : (int) $qty;
			if ( $qty !== (int) $ledger[ $key ] ) {
				$drift[] = array(
					'key'    => (string) $key,
					'ledger' => (int) $ledger[ $key ],
					'stock'  => $qty,
					'diff'   => $qty - (int) $ledger[ $key ],
				);
			}
		}
		usort(
			$drift,
			static function ( $a, $b ) {
				$by_size = abs( $b['diff'] ) <=> abs( $a['diff'] );
				return 0 !== $by_size ? $by_size : strcmp( $a['key'], $b['key'] );
			}
		);
		sort( $untracked );
		return array(
			'drift'     => $drift,
			'untracked' => $untracked,
		);
	}
}
