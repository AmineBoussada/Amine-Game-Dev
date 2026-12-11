<?php
/**
 * Browser pixels: Facebook Pixel and TikTok Pixel.
 *
 * Loaded only on product pages and on the order confirmation page, and only
 * after the visitor accepts when the owner asked for a consent banner. The
 * pixel scripts are fetched by assets/tracking.js; nothing from Facebook or
 * TikTok is loaded before that.
 *
 * @package DecoStore
 */

namespace DecoStore\Tracking;

use DecoStore\Orders\Confirmation;

defined( 'ABSPATH' ) || exit;

/**
 * Page data for tracking.js.
 */
class Frontend {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'ds_core_legal_privacy_extra', array( __CLASS__, 'privacy_text' ) );
	}

	/**
	 * Data for the page, or null when nothing should load.
	 *
	 * @param array $c Config.
	 * @return array|null
	 */
	public static function page_data( array $c ) {
		$fb = Config::facebook( $c );
		$tt = Config::tiktok( $c );
		if ( ! $fb && ! $tt ) {
			return null;
		}
		$data = array(
			'consent' => $c['consent'],
			'fb'      => $fb ? $c['fb_pixel_id'] : '',
			'tt'      => $tt ? $c['tt_pixel_id'] : '',
			'page'    => '',
			'i18n'    => array(
				'message' => __( 'نستعمل ملفات تعريف الارتباط وأدوات قياس الإعلانات لتحسين إعلاناتنا. هل توافق؟', 'deco-store-core' ),
				'accept'  => __( 'أوافق', 'deco-store-core' ),
				'decline' => __( 'لا أوافق', 'deco-store-core' ),
			),
		);
		if ( isset( $_GET['ds_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing; access is checked by the secret order key.
			$order = Confirmation::current_order();
			if ( ! $order ) {
				return null;
			}
			$ids = array();
			$qty = 0;
			foreach ( $order->get_items() as $item ) {
				if ( ! $item->get_meta( '_ds_is_gift' ) ) {
					$ids[] = (string) $item->get_product_id();
					$qty  += (int) $item->get_quantity();
				}
			}
			$created      = $order->get_date_created();
			$data['page'] = 'confirmation';
			// A confirmation link reopened days later is not a new sale.
			$data['order'] = $created && ( time() - $created->getTimestamp() ) < DAY_IN_SECONDS ? array(
				'id'        => $order->get_id(),
				'event_id'  => Events::purchase_id( $order->get_id() ),
				'value'     => (float) $order->get_total(),
				'currency'  => $order->get_currency(),
				'ids'       => array_values( array_unique( $ids ) ),
				'num_items' => $qty,
			) : null;
			return $data;
		}
		if ( is_singular( 'product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( ! $product ) {
				return null;
			}
			$data['page']    = 'product';
			$data['product'] = array(
				'id'       => (string) $product->get_id(),
				'name'     => $product->get_name(),
				'value'    => (float) $product->get_price(),
				'currency' => get_woocommerce_currency(),
			);
			return $data;
		}
		return null;
	}

	/**
	 * Enqueue the script with the page data.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$data = self::page_data( Config::all() );
		if ( ! $data ) {
			return;
		}
		wp_enqueue_style( 'ds-core-tracking', DS_CORE_URL . 'assets/tracking.css', array(), DS_CORE_VERSION );
		wp_enqueue_script(
			'ds-core-tracking',
			DS_CORE_URL . 'assets/tracking.js',
			array(),
			DS_CORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( 'ds-core-tracking', 'window.dsTracking=' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Privacy policy paragraph, only while a pixel is configured.
	 *
	 * @param string $html Existing extra HTML.
	 * @return string
	 */
	public static function privacy_text( $html ) {
		$c = Config::all();
		if ( ! Config::facebook( $c ) && ! Config::tiktok( $c ) ) {
			return $html;
		}
		$names = array();
		if ( Config::facebook( $c ) ) {
			$names[] = 'Facebook (Meta)';
		}
		if ( Config::tiktok( $c ) ) {
			$names[] = 'TikTok';
		}
		/* translators: %s: platform names. */
		$text = sprintf( __( 'نستعمل أدوات قياس الإعلانات من %s لمعرفة فعالية إعلاناتنا. عند موافقتك تضع هذه الأدوات ملفات تعريف ارتباط في متصفحك، ونرسل إلى المنصة عند إتمام طلبك معلومات الطلب (المنتج والمبلغ) وبيانات مشفّرة غير قابلة للقراءة من الاسم ورقم الهاتف. لا نرسل عنوان التوصيل. يمكنك رفض ذلك من شريط الموافقة.', 'deco-store-core' ), implode( ' / ', $names ) );
		return $html . '<h2>' . esc_html__( 'ملفات تعريف الارتباط وقياس الإعلانات', 'deco-store-core' ) . '</h2><p>' . esc_html( $text ) . '</p>';
	}
}
