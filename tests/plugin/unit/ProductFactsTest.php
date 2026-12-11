<?php
/**
 * Tests for ProductFacts.
 *
 * @package DecoStore
 */

use DecoStore\Landing\ProductFacts;
use PHPUnit\Framework\TestCase;

/**
 * Features and real discount.
 */
class ProductFactsTest extends TestCase {

	public function test_bullets_from_lines_and_lists() {
		$this->assertSame( array( 'مقاوم للماء والحرارة', 'سهل التركيب', 'مناسب لكل الأماكن' ), ProductFacts::bullets( "<ul><li>مقاوم للماء والحرارة</li><li>سهل التركيب</li></ul>\n- مناسب لكل الأماكن" ) );
		$this->assertSame( array( 'سطر أول', 'سطر ثان' ), ProductFacts::bullets( '<p>سطر أول<br>• سطر ثان</p>' ) );
		$this->assertSame( array(), ProductFacts::bullets( '  ' ) );
	}

	public function test_bullets_are_plain_text_and_limited() {
		$b = ProductFacts::bullets( "<script>x</script>\na\nb\nc\nd\ne" );
		$this->assertCount( 4, $b );
		foreach ( $b as $line ) {
			$this->assertStringNotContainsString( '<', $line );
		}
	}

	public function test_discount_is_real_and_rounded_down() {
		$this->assertSame( array( 'percent' => 27, 'saving' => 550.0 ), ProductFacts::discount( 2000, 1450 ) );
		$this->assertSame( 33, ProductFacts::discount( 3000, 2000 )['percent'] );
		$this->assertNull( ProductFacts::discount( 2000, 2000 ) );
		$this->assertNull( ProductFacts::discount( 0, 100 ) );
		$this->assertNull( ProductFacts::discount( 1000, 1200 ) );
		$this->assertNull( ProductFacts::discount( 1000, 999.5 ) );
	}
}
