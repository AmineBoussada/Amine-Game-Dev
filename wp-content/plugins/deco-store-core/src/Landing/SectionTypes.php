<?php
/**
 * Section types of a landing page and the fields each one accepts.
 * Pure data, unit-tested through LandingConfig.
 *
 * Field kinds: text (one line, max), textarea (max), bool, image (attachment
 * id + alt text), video (YouTube / Vimeo URL), repeater (list of items with
 * their own fields, max items).
 *
 * No marketing text is invented: content sections start empty and are not
 * shown until the owner fills them. Sections fed by WooCommerce (hero,
 * description, gallery, specifications, reviews) or by the store settings
 * (trust badges from the enabled delivery methods) show real data only.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

defined( 'ABSPATH' ) || exit;

/**
 * Section type definitions.
 */
class SectionTypes {

	const MAX_ITEMS = 12;

	/**
	 * Most motifs (references) one product can list in its order form.
	 */
	const MAX_MOTIFS = 40;

	/**
	 * All types: id => [multiple (bool), fields].
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$title = array(
			'kind' => 'text',
			'max'  => 120,
		);
		return array(
			'hero'          => array(
				'multiple' => false,
				'fields'   => array(
					'headline'    => $title,
					'subheadline' => array(
						'kind' => 'textarea',
						'max'  => 300,
					),
					'image'       => array( 'kind' => 'image' ),
					'show_price'  => array(
						'kind'    => 'bool',
						'default' => true,
					),
				),
			),
			'reviews'       => array(
				'multiple' => false,
				'fields'   => array(),
			),
			'order_form'    => array(
				'multiple' => false,
				'fields'   => array(
					'title'      => $title,
					// Several motifs in one order: each motif is an image with its reference.
					'motifs'     => array(
						'kind'      => 'repeater',
						'fields'    => array(
							'image' => array(
								'kind' => 'image',
								'alt'  => 'optional', // The reference is the image's text.
							),
							'ref'   => array(
								'kind' => 'text',
								'max'  => 20,
							),
						),
						'needs'     => 'ref',
						'max_items' => self::MAX_MOTIFS,
					),
					'motif_grid' => array(
						'kind'    => 'bool',
						'default' => false,
					),
				),
			),
			'offers'        => array(
				'multiple' => false,
				'fields'   => array( 'title' => $title ),
			),
			'pain_points'   => array(
				'multiple' => false,
				'fields'   => array(
					'title' => $title,
					'items' => array(
						'kind'   => 'repeater',
						'fields' => array(
							'image'   => array( 'kind' => 'image' ),
							'caption' => array(
								'kind' => 'text',
								'max'  => 80,
							),
						),
						'needs'  => 'caption',
					),
				),
			),
			'benefits'      => array(
				'multiple' => false,
				'fields'   => array(
					'title' => $title,
					'items' => array(
						'kind'   => 'repeater',
						'fields' => array(
							'title' => array(
								'kind' => 'text',
								'max'  => 80,
							),
							'text'  => array(
								'kind' => 'textarea',
								'max'  => 300,
							),
						),
						'needs'  => 'title',
					),
				),
			),
			'specs'         => array(
				'multiple' => false,
				'fields'   => array(
					'title'          => $title,
					'use_attributes' => array(
						'kind'    => 'bool',
						'default' => true,
					),
					'rows'           => array(
						'kind'   => 'repeater',
						'fields' => array(
							'label' => array(
								'kind' => 'text',
								'max'  => 60,
							),
							'value' => array(
								'kind' => 'text',
								'max'  => 160,
							),
						),
						'needs'  => 'label',
					),
				),
			),
			'before_after'  => array(
				'multiple' => false,
				'fields'   => array(
					'title' => $title,
					'items' => array(
						'kind'   => 'repeater',
						'fields' => array(
							'before'  => array( 'kind' => 'image' ),
							'after'   => array( 'kind' => 'image' ),
							'caption' => array(
								'kind' => 'text',
								'max'  => 80,
							),
						),
						'needs'  => 'before',
					),
				),
			),
			'cta_band'      => array(
				'multiple' => true,
				'fields'   => array( 'label' => $title ),
			),
			'steps'         => array(
				'multiple' => false,
				'fields'   => array(
					'title' => $title,
					'items' => array(
						'kind'   => 'repeater',
						'fields' => array(
							'title' => array(
								'kind' => 'text',
								'max'  => 40,
							),
							'text'  => array(
								'kind' => 'text',
								'max'  => 120,
							),
						),
						'needs'  => 'title',
					),
				),
			),
			'trust'         => array(
				'multiple' => false,
				'fields'   => array( 'title' => $title ),
			),
			'faq'           => array(
				'multiple' => false,
				'fields'   => array(
					'title' => $title,
					'items' => array(
						'kind'   => 'repeater',
						'fields' => array(
							'q' => array(
								'kind' => 'text',
								'max'  => 160,
							),
							'a' => array(
								'kind' => 'textarea',
								'max'  => 800,
							),
						),
						'needs'  => 'q',
					),
				),
			),
			'description'   => array(
				'multiple' => false,
				'fields'   => array( 'title' => $title ),
			),
			'details_tabs'  => array(
				'multiple' => false,
				'fields'   => array(),
			),
			'gallery'       => array(
				'multiple' => false,
				'fields'   => array( 'title' => $title ),
			),
			'image'         => array(
				'multiple' => true,
				'fields'   => array(
					'image'        => array( 'kind' => 'image' ),
					'link_to_form' => array(
						'kind'    => 'bool',
						'default' => false,
					),
				),
			),
			'video'         => array(
				'multiple' => true,
				'fields'   => array(
					'title' => $title,
					'url'   => array( 'kind' => 'video' ),
				),
			),
			'delivery_info' => array(
				'multiple' => false,
				'fields'   => array(
					'title' => $title,
					'text'  => array(
						'kind' => 'textarea',
						'max'  => 800,
					),
				),
			),
		);
	}

	/**
	 * Does the type exist?
	 *
	 * @param mixed $type Type id.
	 * @return bool
	 */
	public static function exists( $type ) {
		return is_string( $type ) && isset( self::all()[ $type ] );
	}

	/**
	 * Arabic labels (admin).
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			'hero'          => __( 'الواجهة (العنوان والصورة)', 'deco-store-core' ),
			'reviews'       => __( 'تقييمات العملاء (من ووكومرس)', 'deco-store-core' ),
			'order_form'    => __( 'نموذج الطلب', 'deco-store-core' ),
			'offers'        => __( 'العروض', 'deco-store-core' ),
			'pain_points'   => __( 'المشاكل التي يحلها المنتج', 'deco-store-core' ),
			'benefits'      => __( 'المزايا', 'deco-store-core' ),
			'specs'         => __( 'المواصفات', 'deco-store-core' ),
			'before_after'  => __( 'قبل / بعد', 'deco-store-core' ),
			'cta_band'      => __( 'شريط «اطلب الآن»', 'deco-store-core' ),
			'steps'         => __( 'خطوات الطلب', 'deco-store-core' ),
			'trust'         => __( 'شارات الثقة (الدفع عند الاستلام، التوصيل)', 'deco-store-core' ),
			'faq'           => __( 'الأسئلة الشائعة', 'deco-store-core' ),
			'description'   => __( 'الوصف (من ووكومرس)', 'deco-store-core' ),
			'details_tabs'  => __( 'تفاصيل المنتج (الوصف، المواصفات، الآراء)', 'deco-store-core' ),
			'gallery'       => __( 'معرض الصور (من ووكومرس)', 'deco-store-core' ),
			'image'         => __( 'صورة كاملة العرض', 'deco-store-core' ),
			'video'         => __( 'فيديو', 'deco-store-core' ),
			'delivery_info' => __( 'معلومات التوصيل', 'deco-store-core' ),
		);
	}
}
