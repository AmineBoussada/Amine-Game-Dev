<?php
/**
 * One renderer per section type. Input: the view model and the section.
 * Output: escaped HTML ('' when the section has nothing real to show).
 * No database queries and no price computation here (images are printed
 * with wp_get_attachment_image for responsive srcset).
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

use DecoStore\Orders\OrderWidget;

defined( 'ABSPATH' ) || exit;

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Every renderer has the same signature.

/**
 * Section renderers.
 */
class SectionRenderer {

	/**
	 * Has an image been printed yet? (The first one loads eagerly.)
	 *
	 * @var bool
	 */
	private static $first_image = true;

	/**
	 * Reset per page.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$first_image = true;
	}

	/**
	 * Small inline icons (decorative, aria-hidden).
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
			'cash'  => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>',
			'truck' => '<path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/>',
			'store' => '<path d="M4 9l1.5-4h13L20 9M4 9v10h16V9M4 9h16M9 19v-5h6v5"/>',
			'cart'  => '<path d="M3 4h2l2.2 10.2a1 1 0 0 0 1 .8h8.6a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
			'up'    => '<path d="M6 14l6-6 6 6"/>',
			'x'     => '<path d="M7 7l10 10M17 7L7 17"/>',
			'star'  => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
		);
		return '<svg class="ds-lp-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
	}

	/**
	 * Responsive image; lazy except the first image of the page.
	 *
	 * @param int    $id    Attachment id.
	 * @param string $alt   Alt text ('' = decorative).
	 * @param string $size  Image size.
	 * @param string $css   CSS class.
	 * @return string
	 */
	private static function img( $id, $alt, $size = 'large', $css = '' ) {
		if ( ! $id ) {
			return '';
		}
		$attrs = array(
			'alt'   => $alt,
			'class' => $css,
		);
		if ( self::$first_image ) {
			$attrs['loading']       = 'eager';
			$attrs['fetchpriority'] = 'high';
			self::$first_image      = false;
		} else {
			$attrs['loading'] = 'lazy';
		}
		return (string) wp_get_attachment_image( (int) $id, $size, false, $attrs );
	}

	/**
	 * Section title (h2) or ''.
	 *
	 * @param string $text Title.
	 * @param string $id   Element id.
	 * @return string
	 */
	private static function title( $text, $id ) {
		return '' === $text ? '' : '<h2 class="ds-lp-sec__title" id="' . esc_attr( $id ) . '">' . esc_html( $text ) . '</h2>';
	}

	/**
	 * Button that scrolls to the order form.
	 *
	 * @param string $label Label.
	 * @param string $css   Extra class.
	 * @return string
	 */
	private static function to_form( $label, $css = '' ) {
		return '<a class="ds-lp-btn ' . esc_attr( $css ) . '" href="#ds-lp-order" data-ds-to-form>' . self::icon( 'cart' ) . '<span>' . esc_html( $label ) . '</span></a>';
	}

	/**
	 * Render one section ('' when hidden or empty).
	 *
	 * @param array $vm      View model.
	 * @param array $section Section.
	 * @return string
	 */
	public static function render( array $vm, array $section ) {
		if ( ! $section['visible'] || ! LandingConfig::has_content( $section ) ) {
			return '';
		}
		$method = 'render_' . $section['type'];
		if ( ! method_exists( __CLASS__, $method ) ) {
			return '';
		}
		$inner = self::$method( $vm, $section['data'], 'ds-lp-t-' . $section['id'] );
		if ( '' === $inner ) {
			return '';
		}
		$id = 'order_form' === $section['type'] ? 'ds-lp-order' : 'ds-lp-' . $section['id'];
		return '<section id="' . esc_attr( $id ) . '" class="ds-lp-sec ds-lp-sec--' . esc_attr( str_replace( '_', '-', $section['type'] ) ) . '">' . $inner . '</section>';
	}

	/**
	 * Hero: the only h1 of the page.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_hero( array $vm, array $d, $tid ) {
		$p     = $vm['product'];
		$img   = $d['image']['id'] ? self::img( $d['image']['id'], $d['image']['alt'], 'large', 'ds-lp-hero__img' ) : self::img( $p['image_id'], $p['name'], 'large', 'ds-lp-hero__img' );
		$html  = '<div class="ds-lp-hero__text"><h1 class="ds-lp-hero__title" id="' . esc_attr( $tid ) . '">' . esc_html( '' !== $d['headline'] ? $d['headline'] : $p['name'] ) . '</h1>';
		$html .= '' !== $d['subheadline'] ? '<p class="ds-lp-hero__sub">' . nl2br( esc_html( $d['subheadline'] ) ) . '</p>' : '';
		if ( $d['show_price'] && '' !== $p['price_html'] ) {
			$html .= '<p class="ds-lp-hero__price">' . wp_kses_post( $p['price_html'] ) . '</p>';
		}
		$html .= self::to_form( $vm['cta'], 'ds-lp-hero__cta' ) . '<p class="ds-lp-fine">' . esc_html__( 'الدفع عند الاستلام', 'deco-store-core' ) . '</p></div>';
		return ( '' !== $img ? '<div class="ds-lp-hero__media">' . $img . '</div>' : '' ) . $html;
	}

	/**
	 * Real reviews strip.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_reviews( array $vm, array $d, $tid ) {
		$r = $vm['reviews'];
		if ( ! $r['count'] ) {
			return '';
		}
		/* translators: %d: number of reviews. */
		$html = '<div class="ds-lp-proof"><p class="ds-lp-proof__score"><b>' . esc_html( number_format_i18n( $r['average'], 1 ) ) . '</b> ' . self::icon( 'star' ) . '<span>' . esc_html( sprintf( _n( 'تقييم من %d عميل', 'تقييم من %d عملاء', $r['count'], 'deco-store-core' ), $r['count'] ) ) . '</span></p>';
		if ( $r['items'] ) {
			$html .= '<ul class="ds-lp-proof__list" aria-label="' . esc_attr__( 'آراء العملاء', 'deco-store-core' ) . '">';
			foreach ( $r['items'] as $item ) {
				$html .= '<li><b>' . esc_html( $item['author'] ) . '</b> ' . ( $item['rating'] ? '<span class="ds-lp-proof__rating">' . esc_html( str_repeat( '★', min( 5, $item['rating'] ) ) ) . '</span>' : '' ) . '<p>' . esc_html( wp_trim_words( $item['text'], 30 ) ) . '</p></li>';
			}
			$html .= '</ul>';
		}
		return $html . '</div>';
	}

	/**
	 * Order form (the Orders widget).
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_order_form( array $vm, array $d, $tid ) {
		$widget = OrderWidget::render(
			$vm['product']['id'],
			$vm['form_id'],
			array(
				'preselect'    => $vm['config']['offers']['preselect'],
				'preview'      => $vm['preview'],
				'cards'        => $vm['cards'],
				'product_line' => true,
			)
		);
		return '<div class="ds-lp-order">' . self::title( '' !== $d['title'] ? $d['title'] : __( 'اطلب الآن والدفع عند الاستلام', 'deco-store-core' ), $tid ) . $widget . '</div>';
	}

	/**
	 * Offers overview (picking one selects it in the form).
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_offers( array $vm, array $d, $tid ) {
		if ( ! $vm['cards'] ) {
			return '';
		}
		$html = self::title( '' !== $d['title'] ? $d['title'] : __( 'العروض', 'deco-store-core' ), $tid ) . '<ul class="ds-lp-offers">';
		foreach ( $vm['cards'] as $card ) {
			$html .= '<li class="ds-lp-offer' . ( $card['best'] ? ' is-best' : '' ) . '">';
			$html .= $card['best'] ? '<span class="ds-lp-offer__flag">' . esc_html__( 'الأكثر توفيراً', 'deco-store-core' ) . '</span>' : '';
			$html .= '<b>' . esc_html( $card['label'] ) . '</b>';
			/* translators: %s: amount saved. */
			$html .= '' !== $card['saving'] ? '<span class="ds-lp-offer__saving">' . esc_html( sprintf( __( 'وفّر %s', 'deco-store-core' ), $card['saving'] ) ) . '</span>' : '';
			$html .= '<a class="ds-lp-offer__pick" href="#ds-lp-order" data-ds-pick-offer="' . esc_attr( (string) $card['id'] ) . '">' . esc_html__( 'اختر هذا العرض', 'deco-store-core' ) . '</a></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Pain points (round images + caption).
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_pain_points( array $vm, array $d, $tid ) {
		$html = self::title( $d['title'], $tid ) . '<ul class="ds-lp-pains">';
		foreach ( $d['items'] as $item ) {
			$html .= '<li class="ds-lp-pain"><span class="ds-lp-pain__circle">' . self::img( $item['image']['id'], $item['image']['alt'], 'medium' ) . '<span class="ds-lp-pain__x">' . self::icon( 'x' ) . '</span></span><span>' . esc_html( $item['caption'] ) . '</span></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Benefits list.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_benefits( array $vm, array $d, $tid ) {
		$html = self::title( $d['title'], $tid ) . '<ul class="ds-lp-benefits">';
		foreach ( $d['items'] as $item ) {
			$html .= '<li><span class="ds-lp-benefits__ck">' . self::icon( 'check' ) . '</span><span><b>' . esc_html( $item['title'] ) . '</b>' . ( '' !== $item['text'] ? '<span>' . nl2br( esc_html( $item['text'] ) ) . '</span>' : '' ) . '</span></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Specifications: WooCommerce attributes and/or manual rows.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_specs( array $vm, array $d, $tid ) {
		$rows = array_merge( $d['use_attributes'] ? $vm['product']['attributes'] : array(), $d['rows'] );
		if ( ! $rows ) {
			return '';
		}
		$html = self::title( '' !== $d['title'] ? $d['title'] : __( 'المواصفات', 'deco-store-core' ), $tid ) . '<table class="ds-lp-specs"><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . esc_html( $row['value'] ) . '</td></tr>';
		}
		return $html . '</tbody></table>';
	}

	/**
	 * Before / after pairs.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_before_after( array $vm, array $d, $tid ) {
		$html = self::title( $d['title'], $tid ) . '<div class="ds-lp-pairs">';
		foreach ( $d['items'] as $item ) {
			$html .= '<div class="ds-lp-pair">' . ( '' !== $item['caption'] ? '<p class="ds-lp-pair__cap">' . esc_html( $item['caption'] ) . '</p>' : '' ) . '<div class="ds-lp-pair__imgs">';
			$html .= '<figure>' . self::img( $item['before']['id'], $item['before']['alt'], 'medium_large' ) . '<figcaption>' . esc_html__( 'قبل', 'deco-store-core' ) . '</figcaption></figure>';
			if ( $item['after']['id'] ) {
				$html .= '<figure>' . self::img( $item['after']['id'], $item['after']['alt'], 'medium_large' ) . '<figcaption>' . esc_html__( 'بعد', 'deco-store-core' ) . '</figcaption></figure>';
			}
			$html .= '</div></div>';
		}
		return $html . '</div>';
	}

	/**
	 * "Order now" band.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_cta_band( array $vm, array $d, $tid ) {
		return self::to_form( '' !== $d['label'] ? $d['label'] : $vm['cta'], 'ds-lp-band' );
	}

	/**
	 * How ordering works.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_steps( array $vm, array $d, $tid ) {
		$html = self::title( $d['title'], $tid ) . '<ol class="ds-lp-steps">';
		foreach ( $d['items'] as $i => $item ) {
			$html .= '<li><span class="ds-lp-steps__n">' . esc_html( number_format_i18n( $i + 1 ) ) . '</span><b>' . esc_html( $item['title'] ) . '</b>' . ( '' !== $item['text'] ? '<span>' . esc_html( $item['text'] ) . '</span>' : '' ) . '</li>';
		}
		return $html . '</ol>';
	}

	/**
	 * Trust badges: cash on delivery + the delivery methods really enabled.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_trust( array $vm, array $d, $tid ) {
		$badges = array( array( 'cash', __( 'الدفع عند الاستلام', 'deco-store-core' ) ) );
		foreach ( $vm['delivery'] as $m ) {
			$badges[] = array( 'home' === $m['id'] ? 'truck' : 'store', $m['label'] );
		}
		$html = self::title( $d['title'], $tid ) . '<ul class="ds-lp-badges">';
		foreach ( $badges as $b ) {
			$html .= '<li><span class="ds-lp-badges__ring">' . self::icon( $b[0] ) . '</span><span>' . esc_html( $b[1] ) . '</span></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * FAQ (native details/summary: works without JavaScript).
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_faq( array $vm, array $d, $tid ) {
		$html = self::title( '' !== $d['title'] ? $d['title'] : __( 'الأسئلة الشائعة', 'deco-store-core' ), $tid ) . '<div class="ds-lp-faq">';
		foreach ( $d['items'] as $item ) {
			$html .= '<details><summary>' . esc_html( $item['q'] ) . '</summary><p>' . nl2br( esc_html( $item['a'] ) ) . '</p></details>';
		}
		return $html . '</div>';
	}

	/**
	 * WooCommerce long description.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_description( array $vm, array $d, $tid ) {
		$text = trim( $vm['product']['description'] );
		if ( '' === $text ) {
			return '';
		}
		return self::title( '' !== $d['title'] ? $d['title'] : __( 'الوصف', 'deco-store-core' ), $tid ) . '<div class="ds-lp-prose">' . wpautop( wp_kses_post( $text ) ) . '</div>';
	}

	/**
	 * WooCommerce gallery.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_gallery( array $vm, array $d, $tid ) {
		if ( ! $vm['product']['gallery_ids'] ) {
			return '';
		}
		$html = self::title( $d['title'], $tid ) . '<div class="ds-lp-gallery">';
		foreach ( $vm['product']['gallery_ids'] as $id ) {
			$alt   = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			$html .= self::img( $id, '' !== $alt ? $alt : $vm['product']['name'], 'large' );
		}
		return $html . '</div>';
	}

	/**
	 * Full-width uploaded creative.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_image( array $vm, array $d, $tid ) {
		$img = self::img( $d['image']['id'], $d['image']['alt'], 'full', 'ds-lp-creative' );
		if ( '' === $img ) {
			return '';
		}
		return $d['link_to_form'] ? '<a href="#ds-lp-order" data-ds-to-form class="ds-lp-creative-link">' . $img . '</a>' : $img;
	}

	/**
	 * Video (YouTube without cookies, or Vimeo), loaded lazily.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_video( array $vm, array $d, $tid ) {
		$src = LandingConfig::video_embed( $d['url'] );
		if ( '' === $src ) {
			return '';
		}
		$label = '' !== $d['title'] ? $d['title'] : $vm['product']['name'];
		return self::title( $d['title'], $tid ) . '<div class="ds-lp-video"><iframe src="' . esc_url( $src ) . '" title="' . esc_attr( $label ) . '" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
	}

	/**
	 * Owner's delivery text.
	 *
	 * @param array  $vm  View model.
	 * @param array  $d   Data.
	 * @param string $tid Title id.
	 * @return string
	 */
	private static function render_delivery_info( array $vm, array $d, $tid ) {
		return self::title( '' !== $d['title'] ? $d['title'] : __( 'التوصيل', 'deco-store-core' ), $tid ) . '<div class="ds-lp-prose">' . wpautop( esc_html( $d['text'] ) ) . '</div>';
	}
}
