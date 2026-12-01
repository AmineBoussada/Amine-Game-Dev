<?php
/**
 * Advertising events: customer-data hashing and the request bodies of the
 * Facebook Conversions API and the TikTok Events API (pure, unit-tested).
 *
 * Customer data is sent hashed (SHA-256) as the platforms require. The
 * delivery address and notes are never sent.
 *
 * @package DecoStore
 */

namespace DecoStore\Tracking;

defined( 'ABSPATH' ) || exit;

/**
 * Builders.
 */
class Events {

	const COUNTRY_CODE = '213';

	/**
	 * Event id shared by the browser and the server so the platform counts one event.
	 *
	 * @param int $order_id Order id.
	 * @return string
	 */
	public static function purchase_id( $order_id ) {
		return 'ds_purchase_' . (int) $order_id;
	}

	/**
	 * SHA-256 of a trimmed, lower-cased value ('' stays '').
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function hash( $value ) {
		$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $value ), 'UTF-8' ) : strtolower( trim( (string) $value ) );
		return '' === $value ? '' : hash( 'sha256', $value );
	}

	/**
	 * Phone as digits with the Algerian country code (213…), or ''.
	 * A local number starting with 0 gets 213; 00213… and +213… are accepted.
	 *
	 * @param string $phone Phone.
	 * @return string
	 */
	public static function phone_digits( $phone ) {
		$digits = preg_replace(
			'/\D+/',
			'',
			strtr(
				(string) $phone,
				array(
					'٠' => '0',
					'١' => '1',
					'٢' => '2',
					'٣' => '3',
					'٤' => '4',
					'٥' => '5',
					'٦' => '6',
					'٧' => '7',
					'٨' => '8',
					'٩' => '9',
				)
			)
		);
		if ( 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
		}
		if ( 0 === strpos( $digits, '0' ) && strlen( $digits ) >= 9 ) {
			$digits = self::COUNTRY_CODE . substr( $digits, 1 );
		}
		return strlen( $digits ) >= 8 ? $digits : '';
	}

	/**
	 * Split a full name into first name and the rest.
	 *
	 * @param string $name Full name.
	 * @return array{0:string,1:string}
	 */
	public static function split_name( $name ) {
		$parts = preg_split( '/\s+/u', trim( (string) $name ), 2 );
		return array( isset( $parts[0] ) ? $parts[0] : '', isset( $parts[1] ) ? $parts[1] : '' );
	}

	/**
	 * Facebook Conversions API request body.
	 *
	 * @param array  $e {
	 *      Event.
	 *     @type string $name       Facebook event name.
	 *     @type string $event_id   Event id.
	 *     @type int    $time       Unix time.
	 *     @type string $url        Page URL.
	 *     @type string $currency   Currency.
	 *     @type float  $value      Value.
	 *     @type int[]  $content_ids Product ids.
	 *     @type int    $num_items  Items.
	 *     @type array  $customer   name, phone, city.
	 *     @type array  $context    ip, ua, fbp, fbc.
	 * }
	 * @param string $test_code Test event code ('' = live).
	 * @return array
	 */
	public static function facebook_body( array $e, $test_code = '' ) {
		list( $first, $last ) = self::split_name( isset( $e['customer']['name'] ) ? $e['customer']['name'] : '' );
		$user                 = array_filter(
			array(
				'ph'                => array_filter( array( self::hash( self::phone_digits( isset( $e['customer']['phone'] ) ? $e['customer']['phone'] : '' ) ) ) ),
				'fn'                => array_filter( array( self::hash( $first ) ) ),
				'ln'                => array_filter( array( self::hash( $last ) ) ),
				'ct'                => array_filter( array( self::hash( preg_replace( '/\s+/u', '', isset( $e['customer']['city'] ) ? (string) $e['customer']['city'] : '' ) ) ) ),
				'country'           => array( self::hash( 'dz' ) ),
				'client_ip_address' => isset( $e['context']['ip'] ) ? $e['context']['ip'] : '',
				'client_user_agent' => isset( $e['context']['ua'] ) ? $e['context']['ua'] : '',
				'fbp'               => isset( $e['context']['fbp'] ) ? $e['context']['fbp'] : '',
				'fbc'               => isset( $e['context']['fbc'] ) ? $e['context']['fbc'] : '',
			)
		);
		$body                 = array(
			'data' => array(
				array(
					'event_name'       => $e['name'],
					'event_time'       => (int) $e['time'],
					'event_id'         => $e['event_id'],
					'action_source'    => 'website',
					'event_source_url' => $e['url'],
					'user_data'        => $user,
					'custom_data'      => array(
						'currency'     => $e['currency'],
						'value'        => (float) $e['value'],
						'content_type' => 'product',
						'content_ids'  => array_map( 'strval', $e['content_ids'] ),
						'num_items'    => (int) $e['num_items'],
					),
				),
			),
		);
		if ( '' !== $test_code ) {
			$body['test_event_code'] = $test_code;
		}
		return $body;
	}

	/**
	 * TikTok Events API request body.
	 *
	 * @param array  $e          Event (see facebook_body); name is the TikTok event name.
	 * @param string $pixel_code TikTok pixel code.
	 * @param string $test_code  Test event code ('' = live).
	 * @return array
	 */
	public static function tiktok_body( array $e, $pixel_code, $test_code = '' ) {
		$phone = self::phone_digits( isset( $e['customer']['phone'] ) ? $e['customer']['phone'] : '' );
		$user  = array_filter(
			array(
				'phone_number' => '' !== $phone ? self::hash( '+' . $phone ) : '',
				'ip'           => isset( $e['context']['ip'] ) ? $e['context']['ip'] : '',
				'user_agent'   => isset( $e['context']['ua'] ) ? $e['context']['ua'] : '',
				'ttp'          => isset( $e['context']['ttp'] ) ? $e['context']['ttp'] : '',
				'ttclid'       => isset( $e['context']['ttclid'] ) ? $e['context']['ttclid'] : '',
			)
		);
		$body  = array(
			'event_source'    => 'web',
			'event_source_id' => $pixel_code,
			'data'            => array(
				array(
					'event'      => $e['name'],
					'event_time' => (int) $e['time'],
					'event_id'   => $e['event_id'],
					'user'       => $user,
					'page'       => array( 'url' => $e['url'] ),
					'properties' => array(
						'currency'     => $e['currency'],
						'value'        => (float) $e['value'],
						'content_type' => 'product',
						'contents'     => array_map(
							static function ( $id ) {
								return array( 'content_id' => (string) $id );
							},
							$e['content_ids']
						),
					),
				),
			),
		);
		if ( '' !== $test_code ) {
			$body['test_event_code'] = $test_code;
		}
		return $body;
	}
}
