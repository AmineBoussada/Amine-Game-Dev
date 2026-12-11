<?php
use PHPUnit\Framework\TestCase;
use DecoStore\Landing\LandingConfig;
use DecoStore\Landing\PreviewToken;
use DecoStore\Landing\SectionTypes;
use DecoStore\Landing\TemplateRegistry;

class LandingConfigTest extends TestCase {

	private function codes( $input ) {
		return array_column( LandingConfig::normalize( $input )['errors'], 'code' );
	}

	private function section( $type, array $data = array(), $id = null, $visible = true ) {
		return array( 'id' => $id ? $id : $type, 'type' => $type, 'visible' => $visible, 'data' => $data );
	}

	public function test_defaults_of_every_template_are_valid_and_orderable() {
		foreach ( array_keys( TemplateRegistry::all() ) as $t ) {
			$c = LandingConfig::defaults( $t );
			$this->assertSame( $t, $c['template'] );
			$this->assertSame( array(), LandingConfig::normalize( $c )['errors'], $t );
			$this->assertContains( 'order_form', array_column( $c['sections'], 'type' ), $t );
			$this->assertSame( TemplateRegistry::all()[ $t ]['order'], array_column( $c['sections'], 'type' ), $t );
		}
	}

	public function test_normalising_twice_gives_the_same_config() {
		$in = array(
			'template' => 'promo',
			'sections' => array(
				$this->section( 'hero', array( 'headline' => '  عنوان <b>تجريبي</b> ', 'image' => array( 'id' => '12', 'alt' => 'صورة' ) ) ),
				$this->section( 'benefits', array( 'items' => array( array( 'title' => 'ميزة', 'text' => "سطر\nسطر" ), array( 'title' => '' ) ) ) ),
				$this->section( 'faq', array( 'items' => array( array( 'q' => 'سؤال؟', 'a' => 'جواب' ) ) ) ),
			),
			'cta'      => array( 'label' => 'اطلب', 'sticky' => '0' ),
			'seo'      => array( 'title' => str_repeat( 'ع', 100 ) ),
			'junk'     => 'x',
		);
		$once  = LandingConfig::normalize( $in )['config'];
		$twice = LandingConfig::normalize( $once )['config'];
		$this->assertSame( $once, $twice );
		$this->assertArrayNotHasKey( 'junk', $once );
		$this->assertSame( 'عنوان تجريبي', $once['sections'][0]['data']['headline'] );
		$this->assertSame( 12, $once['sections'][0]['data']['image']['id'] );
		$this->assertCount( 1, $once['sections'][1]['data']['items'] ); // Empty row dropped.
		$this->assertSame( array( 'label' => 'اطلب' ), $once['cta'] ); // The retired "sticky" key of old configs is dropped.
		$this->assertSame( 70, mb_strlen( $once['seo']['title'] ) );
	}

	public function test_order_form_is_always_present_and_visible() {
		$c = LandingConfig::normalize( array( 'sections' => array( $this->section( 'hero' ) ) ) )['config'];
		$this->assertSame( array( 'hero', 'order_form' ), array_column( $c['sections'], 'type' ) );
		$c = LandingConfig::normalize( array( 'sections' => array( $this->section( 'order_form', array(), 'f', false ) ) ) )['config'];
		$this->assertTrue( $c['sections'][0]['visible'] );
	}

	public function test_unknown_and_duplicate_sections() {
		$codes = $this->codes( array( 'sections' => array( $this->section( 'evil' ), $this->section( 'hero', array(), 'a' ), $this->section( 'hero', array(), 'b' ) ) ) );
		$this->assertContains( 'unknown_section', $codes );
		$this->assertContains( 'duplicate_section', $codes );
		// Types marked multiple may repeat.
		$c = LandingConfig::normalize( array( 'sections' => array( $this->section( 'cta_band', array(), 'a' ), $this->section( 'cta_band', array(), 'b' ) ) ) );
		$this->assertSame( array(), $c['errors'] );
	}

	public function test_bad_template_falls_back_and_is_reported() {
		$r = LandingConfig::normalize( array( 'template' => 'elementor_pro' ) );
		$this->assertSame( TemplateRegistry::DEFAULT_ID, $r['config']['template'] );
		$this->assertContains( 'bad_template', array_column( $r['errors'], 'code' ) );
	}

	public function test_images_need_alt_text() {
		$this->assertContains( 'alt_required', $this->codes( array( 'sections' => array( $this->section( 'image', array( 'image' => array( 'id' => 5 ) ) ) ) ) ) );
		$this->assertContains( 'alt_required', $this->codes( array( 'sections' => array( $this->section( 'before_after', array( 'items' => array( array( 'before' => array( 'id' => 5, 'alt' => 'قبل' ), 'after' => array( 'id' => 6 ) ) ) ) ) ) ) ) );
		$this->assertSame( array(), $this->codes( array( 'sections' => array( $this->section( 'image', array( 'image' => array( 'id' => 5, 'alt' => 'وصف' ) ) ) ) ) ) );
	}

	/** @dataProvider videos */
	public function test_video_hosts( $url, $ok ) {
		$codes = $this->codes( array( 'sections' => array( $this->section( 'video', array( 'url' => $url ) ) ) ) );
		$this->assertSame( $ok, ! in_array( 'bad_video', $codes, true ), $url );
		$this->assertSame( $ok, '' !== LandingConfig::video_embed( $url ) );
	}

	public function videos() {
		return array(
			array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', true ),
			array( 'https://youtu.be/dQw4w9WgXcQ', true ),
			array( 'https://youtube.com/shorts/abcdef123', true ),
			array( 'https://vimeo.com/123456', true ),
			array( 'http://www.youtube.com/watch?v=dQw4w9WgXcQ', false ),
			array( 'https://evil.com/watch?v=dQw4w9WgXcQ', false ),
			array( 'javascript:alert(1)', false ),
			array( 'https://www.youtube.com/watch?v=x"onload="alert(1)', false ),
		);
	}

	public function test_repeater_limit() {
		$items = array_fill( 0, 20, array( 'q' => 'س', 'a' => 'ج' ) );
		$r     = LandingConfig::normalize( array( 'sections' => array( $this->section( 'faq', array( 'items' => $items ) ) ) ) );
		$this->assertCount( SectionTypes::MAX_ITEMS, $r['config']['sections'][0]['data']['items'] );
		$this->assertContains( 'too_many_items', array_column( $r['errors'], 'code' ) );
	}

	public function test_too_many_sections() {
		$many = array();
		for ( $i = 0; $i < 40; $i++ ) {
			$many[] = $this->section( 'image', array(), 'i' . $i );
		}
		$r = LandingConfig::normalize( array( 'sections' => $many ) );
		$this->assertContains( 'too_many_sections', array_column( $r['errors'], 'code' ) );
		$this->assertLessThanOrEqual( LandingConfig::MAX_SECTIONS + 1, count( $r['config']['sections'] ) );
	}

	public function test_section_ids_are_safe_and_unique() {
		$c   = LandingConfig::normalize( array( 'sections' => array( $this->section( 'hero', array(), '"><x' ), $this->section( 'cta_band', array(), 'same' ), $this->section( 'cta_band', array(), 'same' ) ) ) )['config'];
		$ids = array_column( $c['sections'], 'id' );
		$this->assertSame( count( $ids ), count( array_unique( $ids ) ) );
		foreach ( $ids as $id ) {
			$this->assertMatchesRegularExpression( '/^[a-z0-9_-]{1,20}$/', $id );
		}
	}

	public function test_switching_template_keeps_content() {
		$c = LandingConfig::defaults( 'longform' );
		foreach ( $c['sections'] as $i => $s ) {
			if ( 'faq' === $s['type'] ) {
				$c['sections'][ $i ]['data']['items'] = array( array( 'q' => 'سؤال', 'a' => 'جواب' ) );
			}
			if ( 'pain_points' === $s['type'] ) {
				$c['sections'][ $i ]['data']['items'] = array( array( 'caption' => 'مشكلة' ) );
			}
		}
		$p     = LandingConfig::switch_template( $c, 'premium' );
		$types = array_column( $p['sections'], 'type' );
		$this->assertSame( 'premium', $p['template'] );
		$this->assertSame( 'hero', $types[0] );
		$faq = $p['sections'][ array_search( 'faq', $types, true ) ]['data'];
		$this->assertSame( 'سؤال', $faq['items'][0]['q'] );
		$this->assertContains( 'pain_points', $types ); // Not in premium's list but kept (content is never lost).
		$this->assertContains( 'offers', $types ); // Added from the new template.
		$this->assertSame( array(), LandingConfig::normalize( $p )['errors'] );
		$this->assertSame( $c, LandingConfig::switch_template( $c, 'nope' ) );
	}

	public function test_has_content() {
		$this->assertFalse( LandingConfig::has_content( LandingConfig::normalize( array( 'sections' => array( $this->section( 'faq' ) ) ) )['config']['sections'][0] ) );
		$this->assertTrue( LandingConfig::has_content( LandingConfig::normalize( array( 'sections' => array( $this->section( 'hero' ) ) ) )['config']['sections'][0] ) );
	}

	public function test_preview_token() {
		$s = 'secret';
		$t = PreviewToken::issue( 10, 3, 1000, $s );
		$this->assertTrue( PreviewToken::verify( $t, 10, 3, 1000 + PreviewToken::TTL, $s ) );
		$this->assertFalse( PreviewToken::verify( $t, 10, 3, 1001 + PreviewToken::TTL, $s ), 'expired' );
		$this->assertFalse( PreviewToken::verify( $t, 11, 3, 1000, $s ), 'other product' );
		$this->assertFalse( PreviewToken::verify( $t, 10, 4, 1000, $s ), 'other user' );
		$this->assertFalse( PreviewToken::verify( $t, 10, 3, 1000, 'other' ), 'other secret' );
		$this->assertFalse( PreviewToken::verify( PreviewToken::issue( 10, 0, 1000, $s ), 10, 0, 1000, $s ), 'visitor' );
		$this->assertFalse( PreviewToken::verify( '10-3-99999999-' . str_repeat( 'a', 32 ), 10, 3, 1000, $s ), 'forged' );
		$this->assertFalse( PreviewToken::verify( array(), 10, 3, 1000, $s ) );
	}

	public function test_sections_covered_by_the_tabs() {
		$this->assertTrue( LandingConfig::covered_by_tabs( $this->section( 'description' ) ) );
		$this->assertTrue( LandingConfig::covered_by_tabs( $this->section( 'reviews' ) ) );
		$this->assertTrue( LandingConfig::covered_by_tabs( $this->section( 'specs', array( 'rows' => array() ) ) ) );
		$this->assertFalse( LandingConfig::covered_by_tabs( $this->section( 'specs', array( 'rows' => array( array( 'label' => 'a', 'value' => 'b' ) ) ) ) ) );
		$this->assertFalse( LandingConfig::covered_by_tabs( $this->section( 'faq' ) ) );
		$this->assertFalse( LandingConfig::has_visible_tabs( array( $this->section( 'description' ), $this->section( 'details_tabs', array(), null, false ) ) ) );
		$this->assertTrue( LandingConfig::has_visible_tabs( array( $this->section( 'details_tabs' ) ) ) );
	}

	public function test_switching_to_deco_keeps_old_sections_for_switching_back() {
		$deco = LandingConfig::switch_template( LandingConfig::defaults( 'longform' ), 'deco' );
		$types = array_column( $deco['sections'], 'type' );
		$this->assertContains( 'details_tabs', $types );
		$this->assertContains( 'description', $types ); // Kept (the page shows it only once, in the tabs).
		$back = LandingConfig::switch_template( $deco, 'longform' );
		$this->assertSame( 'longform', $back['template'] );
		$this->assertContains( 'description', array_column( $back['sections'], 'type' ) );
	}
	public function test_deco_trust_badges_move_under_the_details_once() {
		$t   = static function ( $types ) {
			return array_map(
				static function ( $type ) {
					return array( 'type' => $type );
				},
				$types
			);
		};
		$old = array(
			'template' => 'deco',
			'sections' => $t( array( 'hero', 'trust', 'offers', 'order_form', 'details_tabs', 'faq' ) ),
		);
		$new = LandingConfig::trust_after_details( $old );
		$this->assertSame( array( 'hero', 'offers', 'order_form', 'details_tabs', 'trust', 'faq' ), array_column( $new['sections'], 'type' ) );
		$this->assertSame( $new, LandingConfig::trust_after_details( $new ), 'already moved: unchanged' );
		$moved = array(
			'template' => 'deco',
			'sections' => $t( array( 'hero', 'offers', 'trust', 'order_form', 'details_tabs' ) ),
		);
		$this->assertSame( $moved, LandingConfig::trust_after_details( $moved ), 'placed by the owner: unchanged' );
		$other = array( 'template' => 'longform' ) + $old;
		$this->assertSame( $other, LandingConfig::trust_after_details( $other ) );
		$this->assertNull( LandingConfig::trust_after_details( null ) );
	}
}
