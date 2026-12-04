<?php
/**
 * The order form for one product: variation choice, quantity, offer cards
 * the customer may pick, the form itself, a live price summary and the
 * submit button. Used by the [ds_order_form] shortcode now and by the
 * landing-page templates in Phase 6.
 *
 * Prices shown here are previews from the server (quote endpoint). The
 * order total is always recomputed when the order is submitted.
 *
 * @package DecoStore
 */

namespace DecoStore\Orders;

use DecoStore\Forms\FormRenderer;
use DecoStore\Forms\FormRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Order widget.
 */
class OrderWidget {

	/**
	 * Texts used by the script.
	 *
	 * @return array<string,string>
	 */
	public static function messages() {
		return array(
			'unit'             => __( 'السعر', 'deco-store-core' ),
			'subtotal'         => __( 'المجموع', 'deco-store-core' ),
			'discount'         => __( 'التوفير', 'deco-store-core' ),
			'delivery'         => __( 'التوصيل', 'deco-store-core' ),
			'delivery_unknown' => __( 'اختر الولاية وطريقة التوصيل', 'deco-store-core' ),
			'delivery_none'    => __( 'غير متاح لهذه المنطقة بهذه الطريقة', 'deco-store-core' ),
			'free'             => __( 'مجاني', 'deco-store-core' ),
			'gift'             => __( 'هدية', 'deco-store-core' ),
			'total'            => __( 'الإجمالي عند الاستلام', 'deco-store-core' ),
			'choose_variation' => __( 'اختر النوع أولاً.', 'deco-store-core' ),
			'sending'          => __( 'جارٍ إرسال الطلب…', 'deco-store-core' ),
			'price_changed'    => __( 'تغيّر المبلغ الإجمالي. راجع المبلغ الجديد ثم اضغط مرة أخرى للتأكيد.', 'deco-store-core' ),
			'offer_changed'    => __( 'العرض الذي اخترته لم يعد متاحاً. راجع المبلغ ثم اضغط مرة أخرى.', 'deco-store-core' ),
			'out_of_stock'     => __( 'الكمية المطلوبة غير متوفرة حالياً.', 'deco-store-core' ),
			'expired'          => __( 'انتهت صلاحية الصفحة. حدّثنا البيانات، اضغط مرة أخرى للتأكيد.', 'deco-store-core' ),
			'too_many'         => __( 'محاولات كثيرة. انتظر بضع دقائق ثم أعد المحاولة.', 'deco-store-core' ),
			'unavailable'      => __( 'هذا المنتج غير متاح للطلب حالياً.', 'deco-store-core' ),
			'sold_out'         => __( 'نفدت الكمية من هذا المنتج.', 'deco-store-core' ),
			'qty_less'         => __( 'إنقاص الكمية', 'deco-store-core' ),
			'qty_more'         => __( 'زيادة الكمية', 'deco-store-core' ),
			'network'          => __( 'تعذّر الاتصال. تحقق من الإنترنت ثم اضغط مرة أخرى (لن يُسجَّل الطلب مرتين).', 'deco-store-core' ),
			'server'           => __( 'حدث خطأ أثناء تسجيل الطلب. أعد المحاولة. رقم المرجع:', 'deco-store-core' ),
			'rejected'         => __( 'تعذّر قبول الطلب. أعد تحميل الصفحة ثم حاول مرة أخرى.', 'deco-store-core' ),
		);
	}

	/**
	 * Round WhatsApp button beside the order button, to the number the owner set
	 * (filter `ds_core_whatsapp_number`, filled by the theme). '' when there is none.
	 *
	 * @param \WC_Product $product Product.
	 * @return string HTML (escaped).
	 */
	private static function whatsapp_link( $product ) {
		/**
		 * WhatsApp number with the country code (any format; digits are kept).
		 *
		 * @param string $number Number.
		 */
		$digits = preg_replace( '/\D+/', '', (string) apply_filters( 'ds_core_whatsapp_number', '' ) );
		$digits = 0 === strpos( $digits, '00' ) ? substr( $digits, 2 ) : $digits;
		if ( strlen( $digits ) < 8 ) {
			return '';
		}
		/* translators: 1: product name, 2: product link. */
		$text = sprintf( __( 'مرحباً، أريد الاستفسار عن هذا المنتج: %1$s %2$s', 'deco-store-core' ), wp_strip_all_tags( $product->get_name() ), get_permalink( $product->get_id() ) );
		$svg  = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><path d="M12 2.2a9.7 9.7 0 0 0-8.4 14.6L2.2 21.8l5.1-1.3A9.7 9.7 0 1 0 12 2.2zm0 17.7a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 19.9zm4.4-6c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.8 1c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.7.3 2.8 2.8 0 0 0-.9 2.1 5 5 0 0 0 1 2.6 11.2 11.2 0 0 0 4.3 3.8c1.6.7 2.2.7 3 .6a2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .2-1.2c-.1-.1-.2-.2-.4-.3z"/></svg>';
		return '<a class="ds-wa" href="' . esc_url( 'https://wa.me/' . $digits . '?text=' . rawurlencode( $text ) ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'اسألنا على واتساب', 'deco-store-core' ) . '">' . $svg . '</a>';
	}

	/**
	 * "By ordering you accept the terms and the privacy policy", only when both pages are published.
	 *
	 * @return string HTML (escaped).
	 */
	private static function agreement_line() {
		$links = \DecoStore\Legal\Pages::links();
		if ( empty( $links['terms'] ) || empty( $links['privacy'] ) ) {
			return '';
		}
		$a = static function ( $l ) {
			return '<a href="' . esc_url( $l['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $l['title'] ) . '</a>';
		};
		/* translators: 1: terms of sale link, 2: privacy policy link. */
		$text = esc_html__( 'بإرسال الطلب فأنت توافق على %1$s و%2$s.', 'deco-store-core' );
		return '<p class="ds-form-agree">' . sprintf( $text, $a( $links['terms'] ), $a( $links['privacy'] ) ) . '</p>';
	}

	/**
	 * Render.
	 *
	 * @param int   $product_id Product id.
	 * @param int   $form_id    Form id (0 = default form).
	 * @param array $args       preselect (offer id), preview (bool: nothing is sent), cards (from DisplayProvider), product_line (bool), submit_label (string).
	 * @return string
	 */
	public static function render( $product_id, $form_id = 0, array $args = array() ) {
		$args    = array_merge(
			array(
				'preselect'    => 0,
				'preview'      => false,
				'cards'        => null,
				'product_line' => false,
				'submit_label' => '',
			),
			$args
		);
		$product = wc_get_product( (int) $product_id );
		$form    = FormRepository::get( $form_id ? (int) $form_id : FormRepository::default_id() );
		if ( ! $product || ! $form || $product->is_type( 'variation' ) ) {
			return '';
		}
		if ( ! Checkout::sellable( $product ) || ! ( $product->is_type( 'simple' ) || $product->is_type( 'variable' ) ) ) {
			$reason = 'sold_out' === Checkout::unavailable_reason( $product ) ? 'sold_out' : 'unavailable';
			return '<div class="ds-order ds-order--unavailable"><p>' . esc_html( self::messages()[ $reason ] ) . '</p></div>';
		}
		wp_enqueue_script(
			'ds-core-order',
			DS_CORE_URL . 'assets/order.js',
			array( 'ds-core-forms' ),
			DS_CORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$has_qty_field = false;
		foreach ( $form['fields'] as $field ) {
			if ( 'quantity' === $field['maps_to'] ) {
				$has_qty_field = true;
			}
		}
		$uid = 'ds-order-' . $product->get_id() . '-' . $form['id'];
		$top = '';
		if ( $product->is_type( 'variable' ) ) {
			$top .= '<div class="ds-field ds-order__variation"><label for="' . esc_attr( $uid ) . '-variation">' . esc_html__( 'النوع', 'deco-store-core' ) . ' <span class="ds-req" aria-hidden="true">*</span></label>';
			$top .= '<select id="' . esc_attr( $uid ) . '-variation" name="ds_variation" required><option value="">' . esc_html__( 'اختر', 'deco-store-core' ) . '</option>';
			foreach ( $product->get_children() as $child_id ) {
				$v = wc_get_product( $child_id );
				if ( ! $v || ! $v->is_purchasable() || ! $v->is_in_stock() || '' === $v->get_price() ) {
					continue;
				}
				$top .= '<option value="' . esc_attr( (string) $v->get_id() ) . '">' . esc_html( wp_strip_all_tags( wc_get_formatted_variation( $v, true, false, false ) ) . ' — ' . html_entity_decode( wp_strip_all_tags( wc_price( (float) $v->get_price() ) ), ENT_QUOTES, 'UTF-8' ) ) . '</option>';
			}
			$top .= '</select></div>';
		}
		if ( ! $has_qty_field ) {
			$max  = $product->managing_stock() && ! $product->backorders_allowed() && null !== $product->get_stock_quantity() ? max( 1, min( Checkout::MAX_QTY, (int) $product->get_stock_quantity() ) ) : Checkout::MAX_QTY;
			$top .= '<div class="ds-field ds-order__qty"><label for="' . esc_attr( $uid ) . '-qty">' . esc_html__( 'الكمية', 'deco-store-core' ) . '</label>';
			$top .= '<input type="number" id="' . esc_attr( $uid ) . '-qty" name="ds_qty" value="1" min="1" max="' . esc_attr( (string) $max ) . '" step="1" inputmode="numeric"></div>';
		}
		$cards = null === $args['cards'] ? \DecoStore\Offers\DisplayProvider::cards( $product ) : $args['cards'];
		if ( $cards ) {
			$ids       = array_column( $cards, 'id' );
			$preselect = in_array( (int) $args['preselect'], $ids, true ) ? (int) $args['preselect'] : 0;
			$top      .= '<fieldset class="ds-order__offers"><legend>' . esc_html__( 'اختر العرض', 'deco-store-core' ) . '</legend><div class="ds-offer-cards">';
			$top      .= '<label class="ds-offer-card"><input type="radio" name="ds_offer" value="0"' . ( 0 === $preselect ? ' checked' : '' ) . '><span class="ds-offer-card__label">' . esc_html__( 'بدون عرض', 'deco-store-core' ) . '</span></label>';
			foreach ( $cards as $card ) {
				$top .= '<label class="ds-offer-card' . ( $card['best'] ? ' is-best' : '' ) . '">';
				$top .= '<input type="radio" name="ds_offer" value="' . esc_attr( (string) $card['id'] ) . '" data-qty="' . esc_attr( (string) $card['qty'] ) . '"' . ( $card['id'] === $preselect ? ' checked' : '' ) . '>';
				if ( $card['best'] ) {
					$top .= '<span class="ds-offer-card__flag">' . esc_html__( 'الأكثر توفيراً', 'deco-store-core' ) . '</span>';
				}
				$top .= '<span class="ds-offer-card__label">' . esc_html( $card['label'] ) . '</span>';
				if ( '' !== $card['saving'] ) {
					/* translators: %s: amount saved. */
					$top .= '<small class="ds-offer-card__saving">' . esc_html( sprintf( __( 'وفّر %s', 'deco-store-core' ), $card['saving'] ) ) . '</small>';
				}
				$top .= '</label>';
			}
			$top .= '</div></fieldset>';
		}
		if ( $args['product_line'] ) {
			$image = $product->get_image_id() ? wp_get_attachment_image(
				$product->get_image_id(),
				'thumbnail',
				false,
				array(
					'class'   => 'ds-order__thumb',
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '';
			$top   = '<div class="ds-order__product">' . $image . '<span class="ds-order__name">' . esc_html( wp_strip_all_tags( $product->get_name() ) ) . '</span></div>' . $top;
		}
		// Supplier-sourced product: delivery-time wording only when the owner typed it (nothing invented).
		$lead = \DecoStore\Inventory\Availability::FROM_SUPPLIER === \DecoStore\Inventory\AvailabilityService::state( $product ) ? \DecoStore\Inventory\AvailabilityService::lead_text( $product ) : '';
		if ( '' !== $lead ) {
			$top .= '<p class="ds-order__lead">' . esc_html( $lead ) . '</p>';
		}
		$summary  = '<div class="ds-order__summary" aria-live="polite" aria-atomic="true"><p class="ds-order__summary-empty">' . esc_html( self::price_line( $product ) ) . '</p></div>';
		$summary .= '<div class="ds-order__message" role="alert" hidden></div>';
		$summary .= '<input type="text" name="ds_hp" class="ds-hp" tabindex="-1" autocomplete="off" aria-hidden="true">';
		$summary .= '<noscript><p class="ds-order__message">' . esc_html__( 'يتطلب الطلب تفعيل JavaScript في المتصفح.', 'deco-store-core' ) . '</p></noscript>';

		$html  = '<div class="ds-order" id="' . esc_attr( $uid ) . '">';
		$html .= FormRenderer::render(
			$form,
			array(
				'preview'       => (bool) $args['preview'],
				'before_submit' => '<div class="ds-order__top">' . $top . '</div>' . $summary,
				'submit_label'  => (string) $args['submit_label'],
				'after_submit'  => self::agreement_line(),
				'actions_start' => self::whatsapp_link( $product ),
				'attrs'         => array(
					'data-ds-order'   => '1',
					'data-product'    => (string) $product->get_id(),
					'data-order-i18n' => wp_json_encode( self::messages() ),
				),
			)
		);
		$html .= '</div>';
		return $html;
	}

	/**
	 * Price text shown before any choice.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function price_line( $product ) {
		$price = $product->is_type( 'variable' ) ? $product->get_variation_price( 'min' ) : $product->get_price();
		$text  = html_entity_decode( wp_strip_all_tags( wc_price( (float) $price ) ), ENT_QUOTES, 'UTF-8' );
		return ( $product->is_type( 'variable' ) ? __( 'ابتداءً من', 'deco-store-core' ) . ' ' : __( 'السعر', 'deco-store-core' ) . ': ' ) . $text;
	}
}
