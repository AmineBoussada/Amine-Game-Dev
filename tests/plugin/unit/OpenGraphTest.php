<?php
/**
 * Tests for Open Graph tags.
 *
 * @package DecoStore
 */

use DecoStore\Landing\OpenGraph;
use PHPUnit\Framework\TestCase;

/**
 * Tag list.
 */
class OpenGraphTest extends TestCase {

	public function test_only_known_facts_and_no_empty_tags() {
		$t = OpenGraph::tags( array( 'title' => 'منتج', 'description' => '', 'url' => 'https://x.test/p/', 'price' => '4500', 'currency' => 'DZD' ) );
		$this->assertSame( 'product', $t['og:type'] );
		$this->assertSame( 'منتج', $t['og:title'] );
		$this->assertArrayNotHasKey( 'og:description', $t );
		$this->assertArrayNotHasKey( 'og:image', $t );
		$this->assertSame( '4500', $t['product:price:amount'] );
	}

	public function test_description_is_plain_text_and_trimmed() {
		$t = OpenGraph::tags( array( 'title' => 'x', 'description' => '<p>سطر   أول</p><script>alert(1)</script>' . str_repeat( 'ا', 400 ) ) );
		$this->assertStringNotContainsString( '<', $t['og:description'] );
		$this->assertLessThanOrEqual( 200, mb_strlen( $t['og:description'] ) );
		$this->assertStringStartsWith( 'سطر أول', $t['og:description'] );
	}
}
