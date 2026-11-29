<?php
/**
 * Customer network address for rate limiting (pure, unit-tested).
 *
 * By default only REMOTE_ADDR is trusted: forwarded headers can be forged
 * by anyone. When the store sits behind a proxy or CDN (Cloudflare, a host's
 * load balancer), REMOTE_ADDR is the proxy and every customer would share
 * one limit; the owner then picks the header that this proxy sets
 * (setting `client_ip_source`). Pick it only when the proxy is really in
 * front of the site, or customers could pretend to be someone else.
 *
 * @package DecoStore
 */

namespace DecoStore\Orders;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the client address.
 */
class ClientIp {

	/**
	 * Sources and the server key they read.
	 *
	 * @return array<string,string>
	 */
	public static function sources() {
		return array(
			'remote_addr'      => 'REMOTE_ADDR',
			'cf_connecting_ip' => 'HTTP_CF_CONNECTING_IP',
			'x_real_ip'        => 'HTTP_X_REAL_IP',
			'x_forwarded_for'  => 'HTTP_X_FORWARDED_FOR',
		);
	}

	/**
	 * Address from server variables.
	 *
	 * @param array  $server $_SERVER-like array.
	 * @param string $source Source id.
	 * @return string Valid IP, or '' when none.
	 */
	public static function resolve( array $server, $source ) {
		$remote  = isset( $server['REMOTE_ADDR'] ) ? trim( (string) $server['REMOTE_ADDR'] ) : '';
		$remote  = filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
		$sources = self::sources();
		if ( ! isset( $sources[ $source ] ) || 'remote_addr' === $source ) {
			return $remote;
		}
		$raw = isset( $server[ $sources[ $source ] ] ) ? (string) $server[ $sources[ $source ] ] : '';
		if ( 'x_forwarded_for' === $source ) {
			// The last entry is the one added by the proxy in front of the site; earlier ones come from the client.
			$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
			$raw   = $parts ? (string) end( $parts ) : '';
		}
		$raw = trim( $raw );
		return filter_var( $raw, FILTER_VALIDATE_IP ) ? $raw : $remote;
	}

	/**
	 * Address of the current request.
	 *
	 * @return string
	 */
	public static function current() {
		$server = array();
		foreach ( self::sources() as $key ) {
			if ( isset( $_SERVER[ $key ] ) ) {
				$server[ $key ] = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
			}
		}
		$ip = self::resolve( $server, (string) \DecoStore\Core\Settings::get( 'client_ip_source' ) );
		/**
		 * Filters the customer address used for rate limiting.
		 *
		 * @param string $ip Address.
		 */
		return (string) apply_filters( 'ds_core_client_ip', $ip );
	}
}
