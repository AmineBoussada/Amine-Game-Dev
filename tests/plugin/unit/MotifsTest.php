<?php
/**
 * Tests for Motifs (several motifs of one product in one order).
 *
 * @package DecoStore
 */

use DecoStore\Orders\Motifs;
use PHPUnit\Framework\TestCase;

/**
 * Motif list, ordered lines, breakdown text.
 */
class MotifsTest extends TestCase {

	private function items() {
		return Motifs::from_data(
			array(
				'motifs'     => array(
					array(
						'image' => array( 'id' => 11 ),
						'ref'   => '0176',
					),
					array(
						'image' => array( 'id' => 12 ),
						'ref'   => '432',
					),
					array(
						'image' => array( 'id' => 13 ),
						'ref'   => '056',
					),
				),
				'motif_grid' => true,
			)
		);
	}

	public function test_from_data_keeps_refs_images_and_style() {
		$m = $this->items();
		$this->assertTrue( $m['grid'] );
		$this->assertSame(
			array(
				array(
					'ref'   => '0176',
					'image' => 11,
				),
				array(
					'ref'   => '432',
					'image' => 12,
				),
				array(
					'ref'   => '056',
					'image' => 13,
				),
			),
			$m['items']
		);
	}

	public function test_fewer_than_two_motifs_or_duplicates_means_off() {
		$one = Motifs::from_data( array( 'motifs' => array( array( 'ref' => 'A' ), array( 'ref' => ' a ' ), array( 'ref' => '' ) ) ) );
		$this->assertSame( array(), $one['items'], 'one distinct reference only' );
		$this->assertFalse( Motifs::from_data( array() )['grid'] );
	}

	public function test_parse_sums_and_merges_repeated_refs() {
		$p = Motifs::parse(
			array(
				array(
					'ref' => '0176',
					'qty' => 1,
				),
				array(
					'ref' => '432',
					'qty' => '2',
				),
				array(
					'ref' => '056',
					'qty' => 4,
				),
				array(
					'ref' => '0176',
					'qty' => 1,
				),
			),
			$this->items()['items'],
			100
		);
		$this->assertSame( 8, $p['total'] );
		$this->assertSame( '0176 × 2، 432 × 2، 056 × 4', Motifs::text( $p['lines'] ) );
	}

	public function test_parse_refuses_unknown_bad_or_too_many() {
		$items = $this->items()['items'];
		$this->assertNull( Motifs::parse( array( array( 'ref' => '999', 'qty' => 1 ) ), $items, 100 ), 'unknown reference' );
		$this->assertNull( Motifs::parse( array( array( 'ref' => '432', 'qty' => 0 ) ), $items, 100 ), 'zero' );
		$this->assertNull( Motifs::parse( array( array( 'ref' => '432', 'qty' => '1.5' ) ), $items, 100 ), 'not an integer' );
		$this->assertNull( Motifs::parse( array( array( 'ref' => array( 'x' ), 'qty' => 1 ) ), $items, 100 ), 'not a string' );
		$this->assertNull( Motifs::parse( array(), $items, 100 ), 'empty' );
		$this->assertNull( Motifs::parse( 'x', $items, 100 ), 'not a list' );
		$this->assertNull( Motifs::parse( array( array( 'ref' => '432', 'qty' => 60 ), array( 'ref' => '056', 'qty' => 41 ) ), $items, 100 ), 'over the total limit' );
	}

	public function test_parse_matches_refs_ignoring_case_and_spaces() {
		$items = Motifs::from_data( array( 'motifs' => array( array( 'ref' => 'AB 12' ), array( 'ref' => 'C3' ) ) ) )['items'];
		$p     = Motifs::parse( array( array( 'ref' => 'ab12', 'qty' => 3 ) ), $items, 100 );
		$this->assertSame( 'AB 12 × 3', Motifs::text( $p['lines'] ) );
	}

	public function test_form_with_its_own_quantity_field() {
		$this->assertTrue( Motifs::form_has_qty( array( 'fields' => array( array( 'maps_to' => 'phone' ), array( 'maps_to' => 'quantity' ) ) ) ) );
		$this->assertFalse( Motifs::form_has_qty( array( 'fields' => array( array( 'maps_to' => 'phone' ) ) ) ) );
		$this->assertFalse( Motifs::form_has_qty( null ) );
	}
}
