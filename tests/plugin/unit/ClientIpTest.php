<?php
/**
 * Client address resolution (rate limiting behind proxies).
 *
 * @package DecoStore
 */

use DecoStore\Orders\ClientIp;
use PHPUnit\Framework\TestCase;

/**
 * ClientIp.
 */
class ClientIpTest extends TestCase {

	public function test_default_ignores_forwarded_headers() {
		$s = array( 'REMOTE_ADDR' => '203.0.113.5', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4', 'HTTP_CF_CONNECTING_IP' => '5.6.7.8' );
		$this->assertSame( '203.0.113.5', ClientIp::resolve( $s, 'remote_addr' ) );
		$this->assertSame( '203.0.113.5', ClientIp::resolve( $s, 'unknown' ) );
	}

	public function test_chosen_proxy_header() {
		$s = array( 'REMOTE_ADDR' => '10.0.0.1', 'HTTP_CF_CONNECTING_IP' => '198.51.100.7', 'HTTP_X_REAL_IP' => '2001:db8::1', 'HTTP_X_FORWARDED_FOR' => '9.9.9.9, 198.51.100.9' );
		$this->assertSame( '198.51.100.7', ClientIp::resolve( $s, 'cf_connecting_ip' ) );
		$this->assertSame( '2001:db8::1', ClientIp::resolve( $s, 'x_real_ip' ) );
		$this->assertSame( '198.51.100.9', ClientIp::resolve( $s, 'x_forwarded_for' ) ); // Last hop, added by the proxy.
	}

	public function test_invalid_header_falls_back() {
		$s = array( 'REMOTE_ADDR' => '10.0.0.1', 'HTTP_CF_CONNECTING_IP' => 'not-an-ip', 'HTTP_X_FORWARDED_FOR' => '' );
		$this->assertSame( '10.0.0.1', ClientIp::resolve( $s, 'cf_connecting_ip' ) );
		$this->assertSame( '10.0.0.1', ClientIp::resolve( $s, 'x_forwarded_for' ) );
		$this->assertSame( '', ClientIp::resolve( array( 'REMOTE_ADDR' => 'junk' ), 'remote_addr' ) );
	}
}
