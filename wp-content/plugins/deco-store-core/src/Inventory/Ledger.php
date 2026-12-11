<?php
/**
 * Stock movement ledger (`ds_stock_movements`): an append-only audit of
 * every change of a WooCommerce stock quantity, with its reason. It is
 * informational: availability always comes from WooCommerce.
 *
 * Captured: any change through the WooCommerce product API (product screen,
 * quick edit, REST, import, order stock reduction and restoration) and
 * Déco Store's own adjustments and purchase receipts. Reasons: `order`,
 * `return` (stock restored, e.g. cancelled or refused COD order), `purchase`,
 * `manual` (Déco Store inventory screen) and `correction` (any other edit).
 *
 * @package DecoStore
 */

namespace DecoStore\Inventory;

use DecoStore\Core\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Ledger writer and queries.
 */
class Ledger {

	/**
	 * Stock before the change, by product id.
	 *
	 * @var array<int,int>
	 */
	private static $before = array();

	/**
	 * Context stack: reason, ref_type, ref_id, note.
	 *
	 * @var array[]
	 */
	private static $context = array();

	/**
	 * Reasons and labels.
	 *
	 * @return array<string,string>
	 */
	public static function reasons() {
		return array(
			'order'      => __( 'طلب', 'deco-store-core' ),
			'return'     => __( 'إرجاع / إلغاء طلب', 'deco-store-core' ),
			'purchase'   => __( 'استلام مشتريات', 'deco-store-core' ),
			'manual'     => __( 'تعديل يدوي', 'deco-store-core' ),
			'correction' => __( 'تعديل من شاشة المنتج', 'deco-store-core' ),
		);
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		return Schema::table( 'stock_movements' );
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_product_before_set_stock', array( __CLASS__, 'before' ) );
		add_action( 'woocommerce_variation_before_set_stock', array( __CLASS__, 'before' ) );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'after' ) );
		add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'after' ) );
		add_filter( 'woocommerce_can_reduce_order_stock', array( __CLASS__, 'order_reduce_start' ), PHP_INT_MAX, 2 );
		add_action( 'woocommerce_reduce_order_stock', array( __CLASS__, 'pop' ) );
		add_filter( 'woocommerce_can_restore_order_stock', array( __CLASS__, 'order_restore_start' ), PHP_INT_MAX, 2 );
		add_action( 'woocommerce_restore_order_stock', array( __CLASS__, 'pop' ) );
	}

	/**
	 * Run a callback with a reason for the stock changes it makes.
	 *
	 * @param string   $reason   Reason.
	 * @param string   $ref_type Reference type.
	 * @param int      $ref_id   Reference id.
	 * @param string   $note     Short note.
	 * @param callable $callback Callback.
	 * @return mixed
	 */
	public static function with_context( $reason, $ref_type, $ref_id, $note, callable $callback ) {
		self::push( $reason, $ref_type, $ref_id, $note );
		try {
			return $callback();
		} finally {
			self::pop();
		}
	}

	/**
	 * Push a context.
	 *
	 * @param string $reason   Reason.
	 * @param string $ref_type Reference type.
	 * @param int    $ref_id   Reference id.
	 * @param string $note     Note.
	 * @return void
	 */
	private static function push( $reason, $ref_type, $ref_id, $note = '' ) {
		self::$context[] = array(
			'reason'   => (string) $reason,
			'ref_type' => (string) $ref_type,
			'ref_id'   => (int) $ref_id,
			'note'     => (string) $note,
		);
	}

	/**
	 * Pop a context.
	 *
	 * @return void
	 */
	public static function pop() {
		array_pop( self::$context );
	}

	/**
	 * Order stock reduction starts.
	 *
	 * @param bool      $can   May reduce.
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function order_reduce_start( $can, $order ) {
		if ( $can && $order instanceof \WC_Order ) {
			self::push( 'order', 'order', $order->get_id() );
		}
		return $can;
	}

	/**
	 * Order stock restoration starts.
	 *
	 * @param bool      $can   May restore.
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function order_restore_start( $can, $order ) {
		if ( $can && $order instanceof \WC_Order ) {
			self::push( 'return', 'order', $order->get_id() );
		}
		return $can;
	}

	/**
	 * Remember the stock before it changes.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	public static function before( $product ) {
		if ( ! $product instanceof \WC_Product || isset( self::$before[ $product->get_id() ] ) ) {
			return;
		}
		$data                               = $product->get_data();
		self::$before[ $product->get_id() ] = isset( $data['stock_quantity'] ) ? (int) $data['stock_quantity'] : 0;
	}

	/**
	 * Record the change.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	public static function after( $product ) {
		if ( ! $product instanceof \WC_Product || ! isset( self::$before[ $product->get_id() ] ) ) {
			return;
		}
		$old = self::$before[ $product->get_id() ];
		unset( self::$before[ $product->get_id() ] );
		$new   = (int) $product->get_stock_quantity();
		$delta = $new - $old;
		if ( 0 === $delta ) {
			return;
		}
		$ctx          = end( self::$context );
		$ctx          = $ctx ? $ctx : array(
			'reason'   => 'correction',
			'ref_type' => 'product',
			'ref_id'   => $product->get_id(),
			'note'     => '',
		);
		$is_variation = $product->is_type( 'variation' );
		self::record( $is_variation ? $product->get_parent_id() : $product->get_id(), $is_variation ? $product->get_id() : 0, $delta, $ctx['reason'], $ctx['ref_type'], $ctx['ref_id'], $new, $ctx['note'] );
	}

	/**
	 * Insert a movement.
	 *
	 * @param int      $product_id   Product.
	 * @param int      $variation_id Variation (0 = none).
	 * @param int      $delta        Change.
	 * @param string   $reason       Reason.
	 * @param string   $ref_type     Reference type.
	 * @param int      $ref_id       Reference id.
	 * @param int|null $balance      Stock after.
	 * @param string   $note         Note.
	 * @return void
	 */
	public static function record( $product_id, $variation_id, $delta, $reason, $ref_type, $ref_id, $balance, $note = '' ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own append-only table.
			self::table(),
			array(
				'product_id'    => (int) $product_id,
				'variation_id'  => (int) $variation_id,
				'delta'         => (int) $delta,
				'reason'        => isset( self::reasons()[ $reason ] ) ? $reason : 'correction',
				'ref_type'      => substr( (string) $ref_type, 0, 30 ),
				'ref_id'        => (int) $ref_id,
				'balance_after' => null === $balance ? null : (int) $balance,
				'user_id'       => get_current_user_id(),
				'note'          => mb_substr( (string) $note, 0, 191 ),
				'created_at'    => current_time( 'mysql', true ),
			)
		);
	}

	/**
	 * Movements, newest first.
	 *
	 * @param array $f        Filters: product_id, reason, from, to (Y-m-d, UTC), user_id.
	 * @param int   $page     Page (1+).
	 * @param int   $per_page Rows per page (0 = all, for CSV).
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $f, $page = 1, $per_page = 50 ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( ! empty( $f['product_id'] ) ) {
			$where[] = '(product_id = %d OR variation_id = %d)';
			$args[]  = (int) $f['product_id'];
			$args[]  = (int) $f['product_id'];
		}
		if ( ! empty( $f['reason'] ) && isset( self::reasons()[ $f['reason'] ] ) ) {
			$where[] = 'reason = %s';
			$args[]  = $f['reason'];
		}
		if ( ! empty( $f['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$args[]  = (int) $f['user_id'];
		}
		if ( ! empty( $f['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['from'] ) ) {
			$where[] = 'created_at >= %s';
			$args[]  = $f['from'] . ' 00:00:00';
		}
		if ( ! empty( $f['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['to'] ) ) {
			$where[] = 'created_at <= %s';
			$args[]  = $f['to'] . ' 23:59:59';
		}
		$table = self::table();
		$sql   = implode( ' AND ', $where );
		$count = "SELECT COUNT(*) FROM {$table} WHERE {$sql}";
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count, $args ) ) : $wpdb->get_var( $count ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Placeholders built above; own table.
		$list  = "SELECT * FROM {$table} WHERE {$sql} ORDER BY id DESC";
		if ( $per_page > 0 ) {
			$list  .= ' LIMIT %d OFFSET %d';
			$args[] = (int) $per_page;
			$args[] = ( max( 1, (int) $page ) - 1 ) * (int) $per_page;
		}
		$rows = $args ? $wpdb->get_results( $wpdb->prepare( $list, $args ), ARRAY_A ) : $wpdb->get_results( $list, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Placeholders built above; own table.
		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * Last recorded balance of every item ("product:variation" => balance).
	 *
	 * @return array<string,int|null>
	 */
	public static function last_balances() {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT m.product_id, m.variation_id, m.balance_after FROM {$table} m INNER JOIN ( SELECT MAX(id) AS id FROM {$table} GROUP BY product_id, variation_id ) last ON last.id = m.id", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Own table, no input.
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['product_id'] . ':' . (int) $r['variation_id'] ] = null === $r['balance_after'] ? null : (int) $r['balance_after'];
		}
		return $out;
	}
}
