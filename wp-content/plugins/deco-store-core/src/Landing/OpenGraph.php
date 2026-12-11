<?php
/**
 * Open Graph tags for sales pages (link previews, Facebook Ads review).
 * Only facts about the product; nothing is invented. Skipped when an SEO
 * plugin is active, which prints its own tags.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

defined( 'ABSPATH' ) || exit;

/**
 * Tag list and output.
 */
class OpenGraph {

	/**
	 * Tags as property => content (empty values left out). Pure.
	 *
	 * @param array $d title, description, url, image, site, locale, price, currency.
	 * @return array<string,string>
	 */
	public static function tags( array $d ) {
		$text = static function ( $value, $max ) {
			$plain = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( (string) $value ) : strip_tags( (string) $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Unit tests run without WordPress.
			$value = trim( preg_replace( '/\s+/u', ' ', $plain ) );
			return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
		};
		$tags = array(
			'og:type'                => 'product',
			'og:title'               => $text( isset( $d['title'] ) ? $d['title'] : '', 120 ),
			'og:description'         => $text( isset( $d['description'] ) ? $d['description'] : '', 200 ),
			'og:url'                 => isset( $d['url'] ) ? (string) $d['url'] : '',
			'og:image'               => isset( $d['image'] ) ? (string) $d['image'] : '',
			'og:site_name'           => $text( isset( $d['site'] ) ? $d['site'] : '', 80 ),
			'og:locale'              => isset( $d['locale'] ) ? (string) $d['locale'] : '',
			'product:price:amount'   => isset( $d['price'] ) && '' !== (string) $d['price'] ? (string) $d['price'] : '',
			'product:price:currency' => isset( $d['currency'] ) ? (string) $d['currency'] : '',
		);
		return array_filter(
			$tags,
			static function ( $v ) {
				return '' !== $v;
			}
		);
	}

	/**
	 * Print the tags for a product.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Landing config.
	 * @return void
	 */
	public static function output( $product, array $config ) {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
			return;
		}
		$description = '' !== $config['seo']['description'] ? $config['seo']['description'] : $product->get_short_description();
		$image       = $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'large' ) : '';
		$tags        = self::tags(
			array(
				'title'       => '' !== $config['seo']['title'] ? $config['seo']['title'] : $product->get_name(),
				'description' => $description,
				'url'         => get_permalink( $product->get_id() ),
				'image'       => $image ? $image : '',
				'site'        => get_bloginfo( 'name' ),
				'locale'      => 'ar' === get_locale() ? 'ar_AR' : get_locale(), // Facebook wants language_TERRITORY.
				'price'       => (string) $product->get_price(),
				'currency'    => get_woocommerce_currency(),
			)
		);
		foreach ( $tags as $property => $content ) {
			echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . '">' . "\n";
		}
	}
}
