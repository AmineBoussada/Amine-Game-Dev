<?php
/**
 * Public order endpoints (ds-core/v1):
 *   GET  /token?product=&form=  form token (never cached)
 *   POST /quote                 price preview for the current choices
 *   POST /orders                submit an order
 *
 * They are public on purpose (guest checkout): protection comes from the
 * signed token, the honeypot, the rate limit, the idempotency gate and the
 * fact that the server recomputes everything. Bodies are JSON and size
 * limited; unknown keys are ignored.
 *
 * @package DecoStore
 */

namespace DecoStore\Rest;

use DecoStore\Forms\FormRepository;
use DecoStore\Orders\Checkout;
use DecoStore\Orders\ClientIp;
use DecoStore\Orders\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes for ordering.
 */
class OrderController {

	const MAX_BODY = 32768;

	/**
	 * Hook route registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function register() {
		register_rest_route(
			GeoController::NAMESPACE_ID,
			'/token',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'token' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'form'    => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
				),
			)
		);
		register_rest_route(
			GeoController::NAMESPACE_ID,
			'/quote',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'quote' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			GeoController::NAMESPACE_ID,
			'/orders',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'orders' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Generous per-address limit for the read-only endpoints (many customers can share one mobile-network address).
	 *
	 * @param string $what  token | quote.
	 * @param int    $limit Requests per 10 minutes (filter `ds_core_rest_limit`).
	 * @return bool
	 */
	private static function allow( $what, $limit ) {
		$limit = (int) apply_filters( 'ds_core_rest_limit', $limit, $what );
		return $limit <= 0 || RateLimiter::hit( $what . ':' . RateLimiter::ip_hash( ClientIp::current() ), $limit, 10 * MINUTE_IN_SECONDS, time() );
	}

	/**
	 * Response that is never cached.
	 *
	 * @param array $data   Body.
	 * @param int   $status Status.
	 * @return \WP_REST_Response
	 */
	private static function respond( array $data, $status = 200 ) {
		$response = new \WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'no-store, private' );
		$response->header( 'X-Robots-Tag', 'noindex' );
		return $response;
	}

	/**
	 * JSON body or an error response.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_REST_Response
	 */
	private static function body( \WP_REST_Request $request ) {
		$raw = (string) $request->get_body();
		if ( strlen( $raw ) > self::MAX_BODY ) {
			return self::respond( array( 'error' => 'too_large' ), 413 );
		}
		if ( false === stripos( (string) $request->get_content_type()['value'], 'json' ) ) {
			return self::respond( array( 'error' => 'bad_request' ), 415 );
		}
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : self::respond( array( 'error' => 'bad_request' ), 400 );
	}

	/**
	 * GET /token.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function token( \WP_REST_Request $request ) {
		if ( ! self::allow( 'token', 300 ) ) {
			return self::respond( array( 'error' => 'too_many' ), 429 );
		}
		$product = wc_get_product( (int) $request['product'] );
		$form    = FormRepository::get( (int) $request['form'] );
		if ( ! $product || ! Checkout::sellable( $product ) || ! $form ) {
			return self::respond( array( 'error' => Checkout::unavailable_reason( $product ) ), 404 );
		}
		return self::respond( array( 'token' => Checkout::issue_token( $product->get_id(), $form['id'] ) ) );
	}

	/**
	 * POST /quote.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function quote( \WP_REST_Request $request ) {
		$body = self::body( $request );
		if ( $body instanceof \WP_REST_Response ) {
			return $body;
		}
		if ( ! self::allow( 'quote', 600 ) ) {
			return self::respond( array( 'error' => 'too_many' ), 429 );
		}
		$result = Checkout::quote( $body );
		return self::respond( $result['body'], $result['status'] );
	}

	/**
	 * POST /orders.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function orders( \WP_REST_Request $request ) {
		$body = self::body( $request );
		if ( $body instanceof \WP_REST_Response ) {
			return $body;
		}
		$ip     = ClientIp::current(); // REMOTE_ADDR unless the owner says which proxy header to trust.
		$result = Checkout::submit( $body, $ip, time() );
		return self::respond( $result['body'], $result['status'] );
	}
}
