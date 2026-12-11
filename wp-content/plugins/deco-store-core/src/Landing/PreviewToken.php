<?php
/**
 * Preview link token: product + user + expiry, HMAC-signed. Pure (secret and
 * clock passed in), unit-tested. A token only works for the user it was
 * made for, on the product it was made for, until it expires.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

defined( 'ABSPATH' ) || exit;

/**
 * Preview tokens.
 */
class PreviewToken {

	const TTL = 7200;

	/**
	 * Issue.
	 *
	 * @param int    $product_id Product id.
	 * @param int    $user_id    User id.
	 * @param int    $now        Unix time.
	 * @param string $secret     Secret.
	 * @return string
	 */
	public static function issue( $product_id, $user_id, $now, $secret ) {
		$payload = (int) $product_id . '-' . (int) $user_id . '-' . ( (int) $now + self::TTL );
		return $payload . '-' . substr( hash_hmac( 'sha256', $payload, $secret ), 0, 32 );
	}

	/**
	 * Verify.
	 *
	 * @param mixed  $token      Token.
	 * @param int    $product_id Product being viewed.
	 * @param int    $user_id    Current user.
	 * @param int    $now        Unix time.
	 * @param string $secret     Secret.
	 * @return bool
	 */
	public static function verify( $token, $product_id, $user_id, $now, $secret ) {
		if ( ! is_string( $token ) || ! preg_match( '/^(\d{1,15})-(\d{1,15})-(\d{1,12})-([a-f0-9]{32})$/', $token, $m ) ) {
			return false;
		}
		$payload = $m[1] . '-' . $m[2] . '-' . $m[3];
		return hash_equals( substr( hash_hmac( 'sha256', $payload, $secret ), 0, 32 ), $m[4] )
			&& (int) $m[1] === (int) $product_id
			&& (int) $m[2] === (int) $user_id
			&& (int) $user_id > 0
			&& (int) $m[3] >= (int) $now;
	}
}
