<?php
/**
 * Tests for the legal page templates.
 *
 * @package DecoStore
 */

use DecoStore\Legal\Templates;
use PHPUnit\Framework\TestCase;

/**
 * Required fields and page bodies.
 */
class LegalTemplatesTest extends TestCase {

	private function biz( array $over = array() ) {
		return array_merge(
			array_fill_keys( array_keys( Templates::fields() ), '' ),
			array( 'return_days' => 0 ),
			$over
		);
	}

	public function test_five_pages() {
		$this->assertSame( array( 'privacy', 'terms', 'returns', 'delivery', 'contact' ), array_keys( Templates::pages() ) );
	}

	public function test_empty_business_misses_required_fields_everywhere() {
		foreach ( array_keys( Templates::pages() ) as $slug ) {
			$this->assertNotEmpty( Templates::missing( $slug, $this->biz() ), $slug );
		}
	}

	public function test_privacy_complete() {
		$b = $this->biz( array( 'business_name' => 'Boutique X', 'business_address' => 'Alger', 'business_email' => 'a@example.test' ) );
		$this->assertSame( array(), Templates::missing( 'privacy', $b ) );
	}

	public function test_returns_needs_details_only_when_accepted() {
		$none = $this->biz( array( 'business_name' => 'X', 'return_policy' => 'none' ) );
		$this->assertSame( array(), Templates::missing( 'returns', $none ) );
		$acc = $this->biz( array( 'business_name' => 'X', 'return_policy' => 'accepted' ) );
		$this->assertSame( array( 'return_days', 'return_shipping', 'return_conditions' ), Templates::missing( 'returns', $acc ) );
		$acc = array_merge( $acc, array( 'return_days' => 7, 'return_shipping' => 'customer', 'return_conditions' => 'ok' ) );
		$this->assertSame( array(), Templates::missing( 'returns', $acc ) );
	}

	public function test_nothing_is_invented() {
		$html = Templates::render( 'returns', $this->biz( array( 'business_name' => 'X', 'return_policy' => 'accepted', 'return_days' => 12, 'return_shipping' => 'store', 'return_conditions' => 'الشرط' ) ) );
		$this->assertStringContainsString( '12', $html );
		$this->assertStringContainsString( 'الشرط', $html );
		$this->assertDoesNotMatchRegularExpression( '/\b(7|14|30)\b/', $html );
		$none = Templates::render( 'returns', $this->biz( array( 'business_name' => 'X', 'return_policy' => 'none' ) ) );
		$this->assertStringNotContainsString( 'يوماً', $none );
	}

	public function test_values_are_escaped() {
		$html = Templates::render( 'contact', $this->biz( array( 'business_name' => '<script>alert(1)</script>', 'business_phone' => '"><img src=x>' ) ) );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( '<img', $html );
	}

	public function test_empty_lines_are_left_out() {
		$html = Templates::render( 'contact', $this->biz( array( 'business_name' => 'X', 'business_phone' => '0555' ) ) );
		$this->assertStringContainsString( '0555', $html );
		$this->assertSame( 1, substr_count( $html, '<li>' ) );
	}
}
