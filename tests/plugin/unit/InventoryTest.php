<?php
/**
 * Phase 7 pure classes: availability, cost methods, reconciliation, procurement.
 *
 * @package DecoStore
 */

use DecoStore\Inventory\Availability;
use DecoStore\Inventory\CostCalculator;
use DecoStore\Inventory\ProcurementState;
use DecoStore\Inventory\Reconciler;
use PHPUnit\Framework\TestCase;

/**
 * Inventory rules.
 */
class InventoryTest extends TestCase {

	public function test_normalize_and_effective() {
		$this->assertSame( '', Availability::normalize( 'nope' ) );
		$this->assertSame( '', Availability::normalize( array( 'in_stock' ) ) );
		$this->assertSame( 'from_supplier', Availability::normalize( 'from_supplier' ) );
		$this->assertSame( 'in_stock', Availability::effective( '', '' ) );
		$this->assertSame( 'unavailable', Availability::effective( '', 'unavailable' ) );
		$this->assertSame( 'in_stock', Availability::effective( 'in_stock', 'unavailable' ) );
		$this->assertSame( 'from_supplier', Availability::effective( 'bogus', 'from_supplier' ) );
	}

	public function test_orderable_rules() {
		$this->assertFalse( Availability::in_stock( 'unavailable', true ) );
		$this->assertTrue( Availability::in_stock( 'from_supplier', false ) );
		$this->assertTrue( Availability::in_stock( 'in_stock', true ) );
		$this->assertFalse( Availability::in_stock( 'in_stock', false ) );
		$this->assertTrue( Availability::backorders_allowed( 'from_supplier', false ) );
		$this->assertFalse( Availability::backorders_allowed( 'unavailable', true ) );
		$this->assertTrue( Availability::backorders_allowed( 'in_stock', true ) );
		$this->assertFalse( Availability::backorders_allowed( 'in_stock', false ) );
	}

	public function test_to_purchase() {
		$this->assertSame( 0, Availability::to_purchase( 'in_stock', true, 0, 3 ) );
		$this->assertSame( 3, Availability::to_purchase( 'from_supplier', false, null, 3 ) );
		$this->assertSame( 3, Availability::to_purchase( 'from_supplier', true, null, 3 ) );
		$this->assertSame( 1, Availability::to_purchase( 'from_supplier', true, 2, 3 ) );
		$this->assertSame( 0, Availability::to_purchase( 'from_supplier', true, 5, 3 ) );
		$this->assertSame( 3, Availability::to_purchase( 'from_supplier', true, -4, 3 ) );
	}

	public function test_weighted_average_half_up_and_partial() {
		$lots = array(
			array( 'id' => 1, 'received_qty' => 2, 'unit_cost_minor' => 1000, 'received_at' => '2026-01-01' ),
			array( 'id' => 2, 'received_qty' => 1, 'unit_cost_minor' => 1001, 'received_at' => '2026-01-02' ),
		);
		$this->assertSame( 1000, CostCalculator::weighted_average( $lots ) ); // 3001/3 = 1000.33.
		$lots[1]['received_qty'] = 2; // 4002/4 = 1000.5 → 1001.
		$this->assertSame( 1001, CostCalculator::weighted_average( $lots ) );
		$lots[] = array( 'id' => 3, 'received_qty' => 0, 'unit_cost_minor' => 9999, 'received_at' => '2026-01-03' ); // Not received yet.
		$lots[] = array( 'id' => 4, 'received_qty' => 5, 'unit_cost_minor' => null, 'received_at' => '2026-01-03' ); // No cost known.
		$this->assertSame( 1001, CostCalculator::weighted_average( $lots ) );
		$this->assertNull( CostCalculator::weighted_average( array() ) );
	}

	public function test_last_purchase_uses_latest_receipt() {
		$lots = array(
			array( 'id' => 5, 'received_qty' => 1, 'unit_cost_minor' => 700, 'received_at' => '2026-03-01 10:00:00' ),
			array( 'id' => 2, 'received_qty' => 1, 'unit_cost_minor' => 900, 'received_at' => '2026-03-02 09:00:00' ),
			array( 'id' => 9, 'received_qty' => 0, 'unit_cost_minor' => 100, 'received_at' => '' ),
		);
		$this->assertSame( 900, CostCalculator::last_purchase( $lots ) );
		$this->assertNull( CostCalculator::last_purchase( array( $lots[2] ) ) );
	}

	public function test_current_falls_back_to_manual() {
		$lots = array( array( 'id' => 1, 'received_qty' => 4, 'unit_cost_minor' => 250, 'received_at' => 'x' ) );
		$this->assertSame( 300, CostCalculator::current( 'manual', 300, $lots ) );
		$this->assertSame( 250, CostCalculator::current( 'last_purchase', 300, $lots ) );
		$this->assertSame( 250, CostCalculator::current( 'weighted_average', 300, $lots ) );
		$this->assertSame( 300, CostCalculator::current( 'weighted_average', 300, array() ) );
		$this->assertNull( CostCalculator::current( 'last_purchase', null, array() ) );
	}

	public function test_margin() {
		$this->assertSame( 4000, CostCalculator::margin( 10000, 2000, 3 ) );
		$this->assertSame( -500, CostCalculator::margin( 1500, 1000, 2 ) );
		$this->assertNull( CostCalculator::margin( 1500, null, 2 ) );
	}

	public function test_reconcile() {
		$r = Reconciler::compare(
			array( '1:0' => 5, '2:0' => 3, '3:7' => 10, '9:0' => 1 ),
			array( '1:0' => 5, '2:0' => 1, '3:7' => 14, '4:0' => 8, '5:0' => null )
		);
		$this->assertSame( array( '3:7', '2:0' ), array_column( $r['drift'], 'key' ) );
		$this->assertSame( 4, $r['drift'][0]['diff'] );
		$this->assertSame( -2, $r['drift'][1]['diff'] );
		$this->assertSame( array( '4:0', '5:0' ), $r['untracked'] );
	}

	public function test_procurement_transitions() {
		$this->assertTrue( ProcurementState::can( 'pending', 'ordered' ) );
		$this->assertTrue( ProcurementState::can( 'ordered', 'received' ) );
		$this->assertFalse( ProcurementState::can( 'received', 'pending' ) );
		$this->assertFalse( ProcurementState::can( 'pending', 'pending' ) );
		$this->assertFalse( ProcurementState::can( 'nope', 'ordered' ) );
		$this->assertTrue( ProcurementState::is_open( 'ordered' ) );
		$this->assertFalse( ProcurementState::is_open( 'cancelled' ) );
	}

	public function test_covered_lines_fifo() {
		$lines = array(
			array( 'item_id' => 11, 'qty' => 2 ),
			array( 'item_id' => 12, 'qty' => 1 ),
			array( 'item_id' => 13, 'qty' => 3 ),
		);
		$this->assertSame( array(), ProcurementState::covered( $lines, 1 ) );
		$this->assertSame( array( 11, 12 ), ProcurementState::covered( $lines, 4 ) );
		$this->assertSame( array( 11, 12, 13 ), ProcurementState::covered( $lines, 6 ) );
	}
}
