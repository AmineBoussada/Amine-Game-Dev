<?php
/**
 * Server-side advertising events (Facebook Conversions API, TikTok Events API).
 *
 * An order never waits for a platform: the event is queued when the order is
 * created and sent by a background job (Action Scheduler, else WP-Cron) with
 * retries. The customer's network address and browser data needed for
 * matching live only in a short-lived transient, never on the order.
 *
 * @package DecoStore
 */

namespace DecoStore\Tracking;

use DecoStore\Core\Logger;
use DecoStore\Orders\ClientIp;

defined( 'ABSPATH' ) || exit;

/**
 * Queues and sends the Purchase event.
 */
class Sender {

	const HOOK         = 'ds_core_track_send';
	const MAX_ATTEMPTS = 4;
	const SENT_META    = '_ds_trk_sent';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'ds_core_order_created', array( __CLASS__, 'on_order_created' ) );
		add_action( self::HOOK, array( __CLASS__, 'run' ), 10, 2 );
	}

	/**
	 * Did the visitor agree (or is consent not required by the owner's setting)?
	 *
	 * @param array $c Config.
	 * @return bool
	 */
	public static function consented( array $c ) {
		return 'always' === $c['consent'] || ( isset( $_COOKIE['ds_consent'] ) && 'accepted' === $_COOKIE['ds_consent'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Compared with a constant.
	}

	/**
	 * Cookie value (platform ids only).
	 *
	 * @param string $name Cookie name.
	 * @return string
	 */
	private static function cookie( $name ) {
		$value = isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) : '';
		return preg_match( '/^[A-Za-z0-9._\-~]{1,200}$/', $value ) ? $value : '';
	}

	/**
	 * Called inside the order request: remember what only this request knows, then queue.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public static function on_order_created( $order ) {
		$c = Config::all();
		if ( ! ( Config::facebook( $c ) && '' !== $c['fb_token'] ) && ! ( Config::tiktok( $c ) && '' !== $c['tt_token'] ) ) {
			return;
		}
		if ( ! self::consented( $c ) ) {
			return;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 400 ) : '';
		set_transient(
			self::transient_key( $order->get_id() ),
			array(
				'ip'     => ClientIp::current(),
				'ua'     => $ua,
				'fbp'    => self::cookie( '_fbp' ),
				'fbc'    => self::cookie( '_fbc' ),
				'ttp'    => self::cookie( '_ttp' ),
				'ttclid' => self::cookie( 'ds_ttclid' ),
			),
			6 * HOUR_IN_SECONDS
		);
		self::schedule( $order->get_id(), 1, 0 );
	}

	/**
	 * Transient key of an order's matching data.
	 *
	 * @param int $order_id Order id.
	 * @return string
	 */
	private static function transient_key( $order_id ) {
		return 'ds_trk_ctx_' . (int) $order_id;
	}

	/**
	 * Queue a send attempt.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number (1-based).
	 * @param int $delay    Seconds to wait.
	 * @return void
	 */
	private static function schedule( $order_id, $attempt, $delay ) {
		$args = array( (int) $order_id, (int) $attempt );
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + (int) $delay, self::HOOK, $args, 'deco-store' );
			return;
		}
		wp_schedule_single_event( time() + (int) $delay, self::HOOK, $args );
	}

	/**
	 * The event for an order.
	 *
	 * @param \WC_Order $order   Order.
	 * @param array     $context Matching data.
	 * @param string    $name    Platform event name.
	 * @return array
	 */
	public static function build_event( $order, array $context, $name ) {
		$ids = array();
		$qty = 0;
		$url = home_url( '/' );
		foreach ( $order->get_items() as $item ) {
			if ( $item->get_meta( '_ds_is_gift' ) ) {
				continue;
			}
			$ids[] = (int) $item->get_product_id();
			$qty  += (int) $item->get_quantity();
		}
		if ( $ids ) {
			$link = get_permalink( $ids[0] );
			$url  = $link ? $link : $url;
		}
		$created = $order->get_date_created();
		return array(
			'name'        => $name,
			'event_id'    => Events::purchase_id( $order->get_id() ),
			'time'        => $created ? $created->getTimestamp() : time(),
			'url'         => $url,
			'currency'    => $order->get_currency(),
			'value'       => (float) $order->get_total(),
			'content_ids' => array_values( array_unique( $ids ) ),
			'num_items'   => $qty,
			'customer'    => array(
				'name'  => $order->get_billing_first_name(),
				'phone' => $order->get_billing_phone(),
				'city'  => $order->get_billing_city(),
			),
			'context'     => $context,
		);
	}

	/**
	 * Job: send what has not been sent yet; retry later on failure.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	public static function run( $order_id, $attempt = 1 ) {
		$order = wc_get_order( (int) $order_id );
		$c     = Config::all();
		if ( ! $order || empty( $c['enabled'] ) ) {
			return;
		}
		$context = get_transient( self::transient_key( $order->get_id() ) );
		$context = is_array( $context ) ? $context : array();
		$sent    = json_decode( (string) $order->get_meta( self::SENT_META ), true );
		$sent    = is_array( $sent ) ? $sent : array();
		$failed  = false;

		if ( Config::facebook( $c ) && '' !== $c['fb_token'] && empty( $sent['fb'] ) ) {
			$url  = 'https://graph.facebook.com/' . $c['fb_api_version'] . '/' . rawurlencode( $c['fb_pixel_id'] ) . '/events?access_token=' . rawurlencode( $c['fb_token'] );
			$body = Events::facebook_body( self::build_event( $order, $context, 'Purchase' ), $c['fb_test_code'] );
			if ( self::post( 'facebook', $url, $body, array(), $order->get_id() ) ) {
				$sent['fb'] = true;
			} else {
				$failed = true;
			}
		}
		if ( Config::tiktok( $c ) && '' !== $c['tt_token'] && empty( $sent['tt'] ) ) {
			$body = Events::tiktok_body( self::build_event( $order, $context, 'CompletePayment' ), $c['tt_pixel_id'], $c['tt_test_code'] );
			if ( self::post( 'tiktok', 'https://business-api.tiktok.com/open_api/v1.3/event/track/', $body, array( 'Access-Token' => $c['tt_token'] ), $order->get_id() ) ) {
				$sent['tt'] = true;
			} else {
				$failed = true;
			}
		}
		$order->update_meta_data( self::SENT_META, wp_json_encode( (object) $sent ) );
		$order->save_meta_data();

		if ( ! $failed ) {
			delete_transient( self::transient_key( $order->get_id() ) );
			return;
		}
		$delays = array( 60, 300, 1800 );
		if ( (int) $attempt < self::MAX_ATTEMPTS ) {
			self::schedule( $order->get_id(), (int) $attempt + 1, $delays[ min( (int) $attempt, 3 ) - 1 ] );
		}
	}

	/**
	 * POST a JSON body. Success = HTTP 200 (TikTok: also code 0).
	 *
	 * @param string $platform facebook | tiktok.
	 * @param string $url      URL.
	 * @param array  $body     Body.
	 * @param array  $headers  Extra headers.
	 * @param int    $order_id Order id (for the log).
	 * @return bool
	 */
	private static function post( $platform, $url, array $body, array $headers, $order_id ) {
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 8,
				'headers' => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) ) {
			Logger::warning(
				'tracking_send_failed',
				array(
					'platform' => $platform,
					'order_id' => (int) $order_id,
					'error'    => $res->get_error_code(),
				)
			);
			return false;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$ok   = 200 === $code;
		if ( $ok && 'tiktok' === $platform ) {
			$json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			$ok   = is_array( $json ) && isset( $json['code'] ) && 0 === (int) $json['code'];
		}
		if ( ! $ok ) {
			Logger::warning(
				'tracking_send_failed',
				array(
					'platform' => $platform,
					'order_id' => (int) $order_id,
					'status'   => $code,
				)
			);
		}
		return $ok;
	}
}
