<?php
/**
 * Everything a landing page shows, prepared once: WooCommerce product data,
 * real reviews, offer cards, enabled delivery methods. Section renderers
 * only read this array; they never query the database or compute prices.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

use DecoStore\Delivery\DeliverySettings;
use DecoStore\Forms\FormRepository;
use DecoStore\Offers\DisplayProvider;

defined( 'ABSPATH' ) || exit;

/**
 * View model builder.
 */
class ViewModel {

	/**
	 * Load every image of the page (posts + meta) in two queries instead of two per image.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Config.
	 * @return void
	 */
	private static function prime_images( $product, array $config ) {
		$ids  = array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) );
		$walk = static function ( $data ) use ( &$walk, &$ids ) {
			foreach ( (array) $data as $key => $value ) {
				if ( is_array( $value ) ) {
					$walk( $value );
				} elseif ( is_int( $value ) && $value > 0 && false !== strpos( (string) $key, 'image' ) ) {
					$ids[] = $value;
				}
			}
		};
		foreach ( $config['sections'] as $section ) {
			$walk( isset( $section['data'] ) ? $section['data'] : array() );
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );
		}
	}

	/**
	 * Build.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalised config.
	 * @param bool        $preview Draft preview (nothing can be ordered).
	 * @return array
	 */
	public static function build( $product, array $config, $preview = false ) {
		self::prime_images( $product, $config );
		$form_id = $config['form']['form_id'] && FormRepository::get( $config['form']['form_id'] ) ? $config['form']['form_id'] : FormRepository::default_id();
		return array(
			'preview'  => (bool) $preview,
			'config'   => $config,
			'template' => $config['template'],
			'class'    => TemplateRegistry::all()[ $config['template'] ]['class'],
			'form_id'  => $form_id,
			'cta'      => '' !== $config['cta']['label'] ? $config['cta']['label'] : __( 'اطلب الآن', 'deco-store-core' ),
			'product'  => array(
				'id'          => $product->get_id(),
				'name'        => wp_strip_all_tags( $product->get_name() ),
				'price_html'  => $product->get_price_html(),
				'type'        => $product->get_type(),
				'regular'     => (float) $product->get_regular_price(),
				'price'       => (float) $product->get_price(),
				'image_id'    => (int) $product->get_image_id(),
				'gallery_ids' => array_map( 'intval', $product->get_gallery_image_ids() ),
				'short'       => (string) $product->get_short_description(),
				'description' => (string) $product->get_description(),
				'attributes'  => self::attributes( $product ),
				'sellable'    => \DecoStore\Orders\Checkout::sellable( $product ),
			),
			'reviews'  => self::reviews( $product ),
			'cards'    => DisplayProvider::cards( $product ),
			'delivery' => array_map(
				static function ( $id ) {
					return array(
						'id'    => $id,
						'label' => DeliverySettings::label( $id ),
					);
				},
				DeliverySettings::enabled_methods()
			),
		);
	}

	/**
	 * Visible attributes and dimensions as label/value rows.
	 *
	 * @param \WC_Product $product Product.
	 * @return array[]
	 */
	private static function attributes( $product ) {
		$rows = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute->get_visible() ) {
				continue;
			}
			$values = $attribute->is_taxonomy()
				? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
				: $attribute->get_options();
			$rows[] = array(
				'label' => wc_attribute_label( $attribute->get_name(), $product ),
				'value' => implode( '، ', array_map( 'wp_strip_all_tags', (array) $values ) ),
			);
		}
		if ( $product->has_weight() ) {
			$rows[] = array(
				'label' => __( 'الوزن', 'deco-store-core' ),
				'value' => wc_format_weight( $product->get_weight() ),
			);
		}
		if ( $product->has_dimensions() ) {
			$rows[] = array(
				'label' => __( 'الأبعاد', 'deco-store-core' ),
				'value' => wp_strip_all_tags( wc_format_dimensions( $product->get_dimensions( false ) ) ),
			);
		}
		return $rows;
	}

	/**
	 * Real approved reviews only (nothing when reviews are off or none exist).
	 *
	 * @param \WC_Product $product Product.
	 * @return array{count:int,average:float,items:array}
	 */
	private static function reviews( $product ) {
		$none = array(
			'count'   => 0,
			'average' => 0.0,
			'items'   => array(),
		);
		if ( 'yes' !== get_option( 'woocommerce_enable_reviews', 'yes' ) || ! $product->get_reviews_allowed() || ! $product->get_review_count() ) {
			return $none;
		}
		$items = array();
		foreach ( get_comments(
			array(
				'post_id' => $product->get_id(),
				'status'  => 'approve',
				'type'    => 'review',
				'number'  => 3,
			)
		) as $comment ) {
			$items[] = array(
				'author' => wp_strip_all_tags( $comment->comment_author ),
				'rating' => (int) get_comment_meta( $comment->comment_ID, 'rating', true ),
				'text'   => wp_strip_all_tags( $comment->comment_content ),
			);
		}
		return array(
			'count'   => (int) $product->get_review_count(),
			'average' => (float) $product->get_average_rating(),
			'items'   => $items,
		);
	}
}
