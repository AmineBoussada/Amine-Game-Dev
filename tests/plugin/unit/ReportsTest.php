<?php
/**
 * Phase 8 pure classes: date ranges and report figures.
 *
 * @package DecoStore
 */

use DecoStore\Reports\Aggregator;
use DecoStore\Reports\Range;
use PHPUnit\Framework\TestCase;

/**
 * Reports.
 */
class ReportsTest extends TestCase {

	private function row( array $over = array() ) {
		return array_merge(
			array(
				'id'             => 1,
				'date'           => '2026-11-10',
				'status'         => 'processing',
				'total'          => 2500,
				'refunded'       => 0,
				'shipping'       => 500,
				'order_discount' => 0,
				'offer_discount' => 0,
				'source'         => 'landing_page',
				'template'       => 'longform',
				'wilaya_id'      => 16,
				'wilaya'         => '16 الجزائر',
				'method'         => 'home',
				'offers'         => array(),
				'lines'          => array(
					array( 'product_id' => 7, 'variation_id' => 0, 'name' => 'A', 'qty' => 1, 'total' => 2000, 'cost' => 1200 ),
				),
			),
			$over
		);
	}

	public function test_presets() {
		$r = Range::resolve( '7d', '', '', '2026-11-29' );
		$this->assertSame( array( '2026-11-23', '2026-11-29', 7 ), array( $r['from'], $r['to'], $r['days'] ) );
		$r = Range::resolve( 'last_month', '', '', '2026-03-15' );
		$this->assertSame( array( '2026-02-01', '2026-02-28', 28 ), array( $r['from'], $r['to'], $r['days'] ) );
		$r = Range::resolve( 'this_month', '', '', '2026-11-29' );
		$this->assertSame( '2026-11-01', $r['from'] );
		$r = Range::resolve( 'today', '', '', '2026-11-29' );
		$this->assertSame( 1, $r['days'] );
		$r = Range::resolve( 'nope', '', '', '2026-11-29' );
		$this->assertSame( array( '30d', '2026-10-31', 30 ), array( $r['preset'], $r['from'], $r['days'] ) );
	}

	public function test_custom_and_errors() {
		$r = Range::resolve( 'custom', '2026-01-01', '2026-01-31', '2026-11-29' );
		$this->assertSame( array( 'custom', 31, '' ), array( $r['preset'], $r['days'], $r['error'] ) );
		$r = Range::resolve( 'custom', '2026-02-30', '2026-03-01', '2026-11-29' );
		$this->assertSame( array( '30d', 'bad_dates' ), array( $r['preset'], $r['error'] ) );
		$r = Range::resolve( 'custom', '2026-03-02', '2026-03-01', '2026-11-29' );
		$this->assertSame( 'bad_dates', $r['error'] );
		$r = Range::resolve( 'custom', '2020-01-01', '2026-01-01', '2026-11-29' );
		$this->assertSame( array( 'too_long', 366, '2026-01-01' ), array( $r['error'], $r['days'], $r['to'] ) );
	}

	public function test_previous_and_days() {
		$p = Range::previous( Range::resolve( '7d', '', '', '2026-11-29' ) );
		$this->assertSame( array( '2026-11-16', '2026-11-22' ), array( $p['from'], $p['to'] ) );
		$this->assertSame( array( '2026-02-27', '2026-02-28', '2026-03-01' ), Range::days( '2026-02-27', '2026-03-01' ) );
	}

	public function test_totals_and_statuses() {
		$rows = array(
			$this->row(),
			$this->row( array( 'id' => 2, 'total' => 5000, 'refunded' => 1000, 'date' => '2026-11-11' ) ),
			$this->row( array( 'id' => 3, 'status' => 'cancelled' ) ),
			$this->row( array( 'id' => 4, 'status' => 'pending' ) ),
			$this->row( array( 'id' => 5, 'status' => 'on-hold', 'shipping' => 0, 'total' => 2000, 'method' => 'office' ) ),
		);
		$r = Aggregator::run( $rows, Aggregator::default_statuses(), false, array( '2026-11-10', '2026-11-11' ) );
		$t = $r['totals'];
		$this->assertSame( 3, $t['orders'] );
		$this->assertSame( 2500 + 4000 + 2000, $t['revenue'] );
		$this->assertSame( 1000, $t['shipping'] );
		$this->assertSame( 8500 - 1000, $t['products'] );
		$this->assertSame( 1000, $t['refunded'] );
		$this->assertSame( 2833, $t['aov'] );
		$this->assertSame( 1, $t['cancelled'] );
		$this->assertSame( 2500, $t['cancel_bp'] ); // 1 / (3 + 1).
		$this->assertSame( 3, $t['items'] );
		$this->assertSame( 1, $r['statuses']['pending'] );
		$this->assertSame( array( 'orders' => 2, 'revenue' => 4500 ), $r['daily']['2026-11-10'] );
		$this->assertSame( array( 'orders' => 1, 'revenue' => 4000 ), $r['daily']['2026-11-11'] );
		$this->assertSame( 1, $r['wilayas'][16]['cancelled'] );
		$this->assertSame( 3, $r['wilayas'][16]['orders'] );
		$this->assertSame( array( 'orders' => 1, 'shipping' => 0 ), $r['methods']['office'] );
		$this->assertNull( $r['margin'] );
	}

	public function test_offers_counted_once_per_order() {
		$offers = array( array( 'id' => 9, 'label' => 'عرض' ), array( 'id' => 9, 'label' => 'عرض' ) );
		$r      = Aggregator::run(
			array(
				$this->row( array( 'offers' => $offers, 'offer_discount' => 300 ) ),
				$this->row( array( 'offers' => array( $offers[0] ), 'offer_discount' => 200 ) ),
			),
			Aggregator::default_statuses(),
			false
		);
		$this->assertSame( array( 'label' => 'عرض', 'orders' => 2, 'revenue' => 5000, 'discount' => 500 ), $r['offers'][9] );
		$this->assertSame( 500, $r['totals']['discounts'] );
	}

	public function test_margin() {
		$rows = array(
			$this->row(
				array(
					'lines'          => array(
						array( 'product_id' => 7, 'variation_id' => 0, 'name' => 'A', 'qty' => 2, 'total' => 3000, 'cost' => 1000 ),
						array( 'product_id' => 8, 'variation_id' => 0, 'name' => 'هدية', 'qty' => 1, 'total' => 0, 'cost' => 300 ),
						array( 'product_id' => 9, 'variation_id' => 0, 'name' => 'C', 'qty' => 1, 'total' => 900, 'cost' => null ),
					),
					'order_discount' => 100,
					'refunded'       => 50,
				)
			),
			$this->row( array( 'status' => 'cancelled' ) ),
		);
		$m    = Aggregator::run( $rows, Aggregator::default_statuses(), true )['margin'];
		$this->assertSame( 3000, $m['revenue_known'] );
		$this->assertSame( 2300, $m['cost'] );
		$this->assertSame( 700, $m['lines_margin'] );
		$this->assertSame( 700 - 100 - 50, $m['margin'] );
		$this->assertSame( 1, $m['unknown_lines'] );
		$this->assertSame( 900, $m['unknown_revenue'] );
		$this->assertSame( -300, $m['products']['8:0']['margin'] );
		$this->assertSame( 1, $m['products']['9:0']['unknown_qty'] );
		$this->assertSame( 2333, $m['margin_bp'] ); // 700 / 3000.
	}

	public function test_rounding_helpers() {
		$this->assertSame( 2, Aggregator::div( 3, 2 ) );
		$this->assertSame( -2, Aggregator::div( -3, 2 ) );
		$this->assertSame( 0, Aggregator::div( 5, 0 ) );
		$this->assertSame( 5000, Aggregator::change_bp( 150, 100 ) );
		$this->assertSame( -2500, Aggregator::change_bp( 75, 100 ) );
		$this->assertNull( Aggregator::change_bp( 5, 0 ) );
		$sorted = Aggregator::sort_desc( array( 'a' => array( 'n' => 1 ), 'b' => array( 'n' => 3 ) ), 'n' );
		$this->assertSame( array( 'b', 'a' ), array_keys( $sorted ) );
	}

	public function test_chart_axis_steps_are_whole_and_distinct() {
		$this->assertSame( 1, \DecoStore\Admin\Chart::step( 0 ) );
		$this->assertSame( 1, \DecoStore\Admin\Chart::step( 2 ) );
		$this->assertSame( 6, \DecoStore\Admin\Chart::step( 23 ) );
		$this->assertSame( 8, \DecoStore\Admin\Chart::step( 25 ) );
		$this->assertSame( 4000, \DecoStore\Admin\Chart::step( 12800 ) );
		foreach ( array( 1, 3, 9, 17, 41, 777, 123456 ) as $max ) {
			$this->assertGreaterThanOrEqual( $max, 4 * \DecoStore\Admin\Chart::step( $max ) );
		}
	}
}
