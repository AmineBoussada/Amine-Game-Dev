<?php
/**
 * Tests for tracking config and event builders.
 *
 * @package DecoStore
 */

use DecoStore\Tracking\Config;
use DecoStore\Tracking\Events;
use PHPUnit\Framework\TestCase;

/**
 * Pure tracking logic.
 */
class TrackingTest extends TestCase {

	private function event( array $over = array() ) {
		return array_merge(
			array(
				'name'        => 'Purchase',
				'event_id'    => Events::purchase_id( 77 ),
				'time'        => 1700000000,
				'url'         => 'https://shop.example.test/?ds_order=77',
				'currency'    => 'DZD',
				'value'       => 4900.0,
				'content_ids' => array( 12 ),
				'num_items'   => 1,
				'customer'    => array( 'name' => 'Mohamed Ben Ali', 'phone' => '0555 12 34 56', 'city' => 'Bab Ezzouar' ),
				'context'     => array( 'ip' => '203.0.113.9', 'ua' => 'UA/1.0', 'fbp' => 'fb.1.1.2', 'fbc' => '', 'ttp' => 'tt-1', 'ttclid' => '' ),
			),
			$over
		);
	}

	public function test_hash_is_normalised_sha256() {
		$this->assertSame( hash( 'sha256', 'abc' ), Events::hash( '  ABC ' ) );
		$this->assertSame( '', Events::hash( '  ' ) );
	}

	public function test_phone_digits_gets_country_code() {
		$this->assertSame( '213555123456', Events::phone_digits( '0555 12 34 56' ) );
		$this->assertSame( '213555123456', Events::phone_digits( '+213 555 12 34 56' ) );
		$this->assertSame( '213555123456', Events::phone_digits( '00213555123456' ) );
		$this->assertSame( '213555123456', Events::phone_digits( '٠٥٥٥١٢٣٤٥٦' ) );
		$this->assertSame( '', Events::phone_digits( '12' ) );
	}

	public function test_purchase_id_is_shared() {
		$this->assertSame( 'ds_purchase_77', Events::purchase_id( 77 ) );
	}

	public function test_facebook_body_hashes_customer_data_and_omits_address() {
		$body = Events::facebook_body( $this->event(), 'TEST123' );
		$json = wp_json_encode( $body );
		$this->assertStringNotContainsString( '0555', $json );
		$this->assertStringNotContainsString( 'Mohamed', $json );
		$this->assertStringNotContainsString( 'Bab Ezzouar', $json );
		$d = $body['data'][0];
		$this->assertSame( 'Purchase', $d['event_name'] );
		$this->assertSame( 'ds_purchase_77', $d['event_id'] );
		$this->assertSame( array( hash( 'sha256', '213555123456' ) ), $d['user_data']['ph'] );
		$this->assertSame( array( hash( 'sha256', 'mohamed' ) ), $d['user_data']['fn'] );
		$this->assertSame( array( hash( 'sha256', 'ben ali' ) ), $d['user_data']['ln'] );
		$this->assertSame( array( hash( 'sha256', 'babezzouar' ) ), $d['user_data']['ct'] );
		$this->assertSame( '203.0.113.9', $d['user_data']['client_ip_address'] );
		$this->assertArrayNotHasKey( 'fbc', $d['user_data'] );
		$this->assertSame( 4900.0, $d['custom_data']['value'] );
		$this->assertSame( array( '12' ), $d['custom_data']['content_ids'] );
		$this->assertSame( 'TEST123', $body['test_event_code'] );
		$this->assertArrayNotHasKey( 'test_event_code', Events::facebook_body( $this->event() ) );
	}

	public function test_tiktok_body() {
		$body = Events::tiktok_body( $this->event( array( 'name' => 'CompletePayment' ) ), 'PIXEL12345' );
		$this->assertSame( 'PIXEL12345', $body['event_source_id'] );
		$d = $body['data'][0];
		$this->assertSame( 'CompletePayment', $d['event'] );
		$this->assertSame( hash( 'sha256', '+213555123456' ), $d['user']['phone_number'] );
		$this->assertStringNotContainsString( '0555', wp_json_encode( $body ) );
		$this->assertSame( 'tt-1', $d['user']['ttp'] );
		$this->assertArrayNotHasKey( 'ttclid', $d['user'] );
		$this->assertSame( array( array( 'content_id' => '12' ) ), $d['properties']['contents'] );
	}

	public function test_config_defaults_are_off() {
		$d = Config::defaults();
		$this->assertFalse( $d['enabled'] );
		$this->assertSame( 'banner', $d['consent'] );
		$this->assertFalse( Config::facebook( $d ) );
	}

	public function test_config_sanitize_validates_and_keeps_secrets() {
		$cur = Config::defaults();
		$r   = Config::sanitize( array( 'enabled' => '1', 'fb_pixel_id' => '123456789012345', 'fb_token' => 'EAAB' . str_repeat( 'x', 30 ), 'tt_pixel_id' => 'C1234567890ABCDEF', 'consent' => 'always' ), $cur );
		$this->assertSame( array(), $r['errors'] );
		$this->assertTrue( $r['config']['enabled'] );
		$this->assertSame( 'always', $r['config']['consent'] );
		$this->assertTrue( Config::facebook( $r['config'] ) && Config::tiktok( $r['config'] ) );
		// A blank token keeps the stored one; the clear box removes it.
		$r2 = Config::sanitize( array( 'enabled' => '1', 'fb_token' => '' ), $r['config'] );
		$this->assertSame( $r['config']['fb_token'], $r2['config']['fb_token'] );
		$r3 = Config::sanitize( array( 'enabled' => '1', 'fb_token_clear' => '1' ), $r['config'] );
		$this->assertSame( '', $r3['config']['fb_token'] );
		// Idempotent.
		$this->assertSame( $r['config'], Config::sanitize( $r['config'], $r['config'] )['config'] === $r['config'] ? $r['config'] : array() );
	}

	public function test_config_refuses_bad_values_and_keeps_previous() {
		$cur = array_merge( Config::defaults(), array( 'fb_pixel_id' => '123456789', 'fb_token' => 'EAAB' . str_repeat( 'y', 30 ) ) );
		$r   = Config::sanitize( array( 'fb_pixel_id' => 'abc', 'fb_token' => 'bad token', 'tt_pixel_id' => '<script>', 'fb_api_version' => '22' ), $cur );
		$this->assertEqualsCanonicalizing( array( 'fb_pixel_id', 'fb_token', 'tt_pixel_id', 'fb_api_version' ), $r['errors'] );
		$this->assertSame( '123456789', $r['config']['fb_pixel_id'] );
		$this->assertSame( $cur['fb_token'], $r['config']['fb_token'] );
	}
}
