<?php
/**
 * Tests for PriceDisplay.
 *
 * @package DecoStore
 */

use DecoStore\Core\PriceDisplay;
use DecoStore\Delivery\Money;
use PHPUnit\Framework\TestCase;

/**
 * Price display in right-to-left text.
 */
class PriceDisplayTest extends TestCase {

	public function test_wraps_number_and_uses_no_break_spaces() {
		$this->assertSame( "\u{2066}6\u{00A0}500\u{2069}", PriceDisplay::isolate( '6 500' ) );
		$this->assertSame( "\u{2066}11\u{00A0}700,50\u{2069}", PriceDisplay::isolate( '11&nbsp;700,50' ) );
	}

	public function test_is_idempotent() {
		$once = PriceDisplay::isolate( '1 200' );
		$this->assertSame( $once, PriceDisplay::isolate( $once ) );
	}

	public function test_empty_and_strip() {
		$this->assertSame( '', PriceDisplay::isolate( '' ) );
		$this->assertSame( "6\u{00A0}500", PriceDisplay::strip( PriceDisplay::isolate( '6 500' ) ) );
	}

	public function test_money_parses_isolated_amount() {
		$this->assertSame( 650000, Money::to_minor( PriceDisplay::isolate( '6 500' ), 2 ) );
	}
}
