<?php
/**
 * Landing templates as data: the section order a new page starts with and
 * a CSS class. Every template can show every section type, so switching
 * template never loses content. Adding a template = one entry here + CSS.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

defined( 'ABSPATH' ) || exit;

/**
 * Template registry.
 */
class TemplateRegistry {

	const DEFAULT_ID = 'deco';

	/**
	 * Templates: id => [order (section types), class].
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		return array(
			'deco'     => array(
				'order' => array( 'hero', 'trust', 'offers', 'order_form', 'details_tabs', 'faq', 'delivery_info' ),
				'class' => 'ds-lp--deco',
			),
			'longform' => array(
				'order' => array( 'hero', 'reviews', 'order_form', 'pain_points', 'benefits', 'specs', 'before_after', 'description', 'gallery', 'steps', 'trust', 'faq', 'delivery_info' ),
				'class' => 'ds-lp--longform',
			),
			'standard' => array(
				'order' => array( 'hero', 'benefits', 'offers', 'description', 'specs', 'gallery', 'order_form', 'faq', 'delivery_info', 'trust' ),
				'class' => 'ds-lp--standard',
			),
			'promo'    => array(
				'order' => array( 'hero', 'offers', 'order_form', 'benefits', 'description', 'specs', 'reviews', 'faq', 'trust' ),
				'class' => 'ds-lp--promo',
			),
			'premium'  => array(
				'order' => array( 'hero', 'description', 'gallery', 'before_after', 'specs', 'offers', 'order_form', 'delivery_info', 'faq' ),
				'class' => 'ds-lp--premium',
			),
		);
	}

	/**
	 * Does the template exist?
	 *
	 * @param mixed $id Template id.
	 * @return bool
	 */
	public static function exists( $id ) {
		return is_string( $id ) && isset( self::all()[ $id ] );
	}

	/**
	 * Arabic labels and descriptions (admin).
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function labels() {
		return array(
			'deco'     => array( __( 'ديكو (الافتراضي)', 'deco-store-core' ), __( 'صفحة منتج على تصميم المتجر: معرض صور مع صور مصغّرة، شارة الخصم الحقيقي، المزايا من الوصف المختصر، السعر والتوفير، ثم الطلب والتفاصيل في تبويبات.', 'deco-store-core' ) ),
			'longform' => array( __( 'صفحة طويلة (الدفع عند الاستلام)', 'deco-store-core' ), __( 'عمود واحد بعرض الهاتف، نموذج الطلب في الأعلى ثم أقسام الإقناع. الأنسب للإعلانات.', 'deco-store-core' ) ),
			'standard' => array( __( 'منتج عادي', 'deco-store-core' ), __( 'صفحة منتج واضحة، عمودان على الحاسوب.', 'deco-store-core' ) ),
			'promo'    => array( __( 'عرض ترويجي', 'deco-store-core' ), __( 'العروض والتوفير في المقدمة مباشرة تحت الواجهة.', 'deco-store-core' ) ),
			'premium'  => array( __( 'منتج فاخر', 'deco-store-core' ), __( 'صورة كبيرة ومساحات واسعة، العروض أقل بروزاً.', 'deco-store-core' ) ),
		);
	}
}
