<?php
/**
 * WordPress privacy tools (Tools > Export / Erase Personal Data).
 *
 * WooCommerce already exports and erases the customer fields of an order.
 * Déco Store adds what it keeps on the order: the extra form answers and
 * the delivery snapshot (wilaya, commune, pickup office). The network
 * address is only ever kept as a keyed hash and is removed on erasure.
 * Erasure follows WooCommerce's own setting "remove personal data from
 * orders on request"; otherwise orders are kept (accounting) and the
 * request is reported as retained.
 * Requests are matched by billing e-mail, so orders placed without an
 * e-mail (common for cash on delivery) must be handled from the order screen.
 *
 * @package DecoStore
 */

namespace DecoStore\Orders;

defined( 'ABSPATH' ) || exit;

/**
 * Exporter, eraser and privacy policy text.
 */
class Privacy {

	const PER_PAGE = 20;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['deco-store-core'] = array(
			'exporter_friendly_name' => __( 'Déco Store — بيانات الطلب الإضافية', 'deco-store-core' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['deco-store-core'] = array(
			'eraser_friendly_name' => __( 'Déco Store — بيانات الطلب الإضافية', 'deco-store-core' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Orders of an e-mail address (one page).
	 *
	 * @param string $email E-mail.
	 * @param int    $page  Page (1+).
	 * @return \WC_Order[]
	 */
	private static function orders( $email, $page ) {
		if ( ! is_email( $email ) ) {
			return array();
		}
		return wc_get_orders(
			array(
				'billing_email' => $email,
				'limit'         => self::PER_PAGE,
				'page'          => max( 1, (int) $page ),
				'type'          => 'shop_order',
				'status'        => array_keys( wc_get_order_statuses() ),
			)
		);
	}

	/**
	 * Export.
	 *
	 * @param string $email E-mail.
	 * @param int    $page  Page.
	 * @return array{data:array,done:bool}
	 */
	public static function export( $email, $page = 1 ) {
		$orders = self::orders( $email, $page );
		$data   = array();
		foreach ( $orders as $order ) {
			$items    = array();
			$answers  = json_decode( (string) $order->get_meta( '_ds_form_answers' ), true );
			$delivery = json_decode( (string) $order->get_meta( '_ds_delivery_snapshot' ), true );
			foreach ( is_array( $answers ) ? $answers : array() as $a ) {
				if ( isset( $a['label'], $a['value'] ) ) {
					$items[] = array(
						'name'  => (string) $a['label'],
						'value' => (string) $a['value'],
					);
				}
			}
			if ( is_array( $delivery ) ) {
				foreach ( array(
					'wilaya'  => __( 'الولاية', 'deco-store-core' ),
					'commune' => __( 'البلدية', 'deco-store-core' ),
					'pickup'  => __( 'مكتب الاستلام', 'deco-store-core' ),
				) as $key => $label ) {
					if ( ! empty( $delivery[ $key ] ) ) {
						$items[] = array(
							'name'  => $label,
							'value' => (string) $delivery[ $key ],
						);
					}
				}
			}
			if ( $items ) {
				$data[] = array(
					'group_id'    => 'ds-order-data',
					'group_label' => __( 'Déco Store — بيانات الطلب الإضافية', 'deco-store-core' ),
					'item_id'     => 'ds-order-' . $order->get_id(),
					'data'        => array_merge(
						array(
							array(
								'name'  => __( 'الطلب', 'deco-store-core' ),
								'value' => '#' . $order->get_order_number(),
							),
						),
						$items
					),
				);
			}
		}
		return array(
			'data' => $data,
			'done' => count( $orders ) < self::PER_PAGE,
		);
	}

	/**
	 * Erase.
	 *
	 * @param string $email E-mail.
	 * @param int    $page  Page.
	 * @return array{items_removed:bool,items_retained:bool,messages:string[],done:bool}
	 */
	public static function erase( $email, $page = 1 ) {
		$orders   = self::orders( $email, $page );
		$allowed  = 'yes' === get_option( 'woocommerce_erasure_request_removes_order_data', 'no' );
		$removed  = false;
		$retained = false;
		$messages = array();
		foreach ( $orders as $order ) {
			$has = '' !== (string) $order->get_meta( '_ds_form_answers' ) || '' !== (string) $order->get_meta( '_ds_client_meta' );
			if ( ! $has ) {
				continue;
			}
			if ( ! $allowed ) {
				$retained = true;
				continue;
			}
			$order->delete_meta_data( '_ds_form_answers' );
			$order->delete_meta_data( '_ds_client_meta' );
			$order->save();
			$removed = true;
		}
		if ( $retained ) {
			$messages[] = __( 'بقيت بيانات Déco Store الإضافية في الطلبات لأن خيار ووكومرس «إزالة البيانات الشخصية من الطلبات عند الطلب» غير مفعّل.', 'deco-store-core' );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => count( $orders ) < self::PER_PAGE,
		);
	}

	/**
	 * Suggested text for the privacy policy page (Settings > Privacy). Factual only; the owner completes it.
	 *
	 * @return void
	 */
	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . esc_html__( 'عند الطلب من صفحة المنتج نحفظ مع الطلب: الاسم والهاتف والولاية والبلدية وطريقة التوصيل والعنوان وأي إجابة إضافية في نموذج الطلب. يُحفظ عنوان الشبكة فقط بصيغة مشفّرة لا يمكن عكسها، للحماية من الطلبات الآلية.', 'deco-store-core' ) . '</p>';
		wp_add_privacy_policy_content( 'Déco Store', wp_kses_post( $text ) );
	}
}
