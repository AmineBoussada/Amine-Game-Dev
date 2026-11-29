<?php
/**
 * Shows the landing page instead of the WooCommerce product page when it is
 * enabled for the product. A stored config that no longer validates falls
 * back to the normal product page (never a blank page) and staff see a
 * notice. A signed preview link shows the draft to its author only.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

use DecoStore\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end routing.
 */
class Router {

	/**
	 * View model of the page being rendered (null = not a landing page).
	 *
	 * @var array|null
	 */
	private static $vm = null;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
	}

	/**
	 * Preview signing secret (derived from the site salts).
	 *
	 * @return string
	 */
	public static function secret() {
		return hash_hmac( 'sha256', 'ds-landing-preview', wp_salt( 'auth' ) );
	}

	/**
	 * Preview URL of a product's draft for the current user.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	public static function preview_url( $product_id ) {
		return add_query_arg( 'ds_lp_preview', PreviewToken::issue( $product_id, get_current_user_id(), time(), self::secret() ), get_permalink( $product_id ) );
	}

	/**
	 * May the current user edit this product's landing page?
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	public static function can_edit( $product_id ) {
		return current_user_can( Capabilities::MANAGE_LANDING ) && current_user_can( 'edit_product', $product_id ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce meta capability of the product post type.
	}

	/**
	 * Is a valid preview requested for this product?
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	public static function is_preview( $product_id ) {
		$token = isset( $_GET['ds_lp_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['ds_lp_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed, user-bound token.
		return '' !== $token && self::can_edit( $product_id ) && PreviewToken::verify( $token, $product_id, get_current_user_id(), time(), self::secret() );
	}

	/**
	 * The current view model (for the template file).
	 *
	 * @return array|null
	 */
	public static function view_model() {
		return self::$vm;
	}

	/**
	 * Filter for template_include.
	 *
	 * @param string $template Template chosen by WordPress.
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! is_singular( 'product' ) ) {
			return $template;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return $template;
		}
		$preview = self::is_preview( $product->get_id() );
		if ( ! $preview && ! Repository::enabled( $product ) ) {
			return $template;
		}
		$stored = $preview ? Repository::draft( $product ) : Repository::published( $product );
		if ( ! $stored['valid'] ) {
			if ( self::can_edit( $product->get_id() ) ) {
				add_action( 'woocommerce_before_single_product', array( __CLASS__, 'invalid_notice' ) );
			}
			return $template; // Never a blank page: the normal product page is shown.
		}
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's own global for the product being viewed.
		self::$vm           = ViewModel::build( $product, $stored['config'], $preview );
		self::assets();
		self::head( $product, $stored['config'], $preview );
		return DS_CORE_DIR . 'templates/landing.php';
	}

	/**
	 * Notice for staff when the saved page is not valid.
	 *
	 * @return void
	 */
	public static function invalid_notice() {
		echo '<p class="woocommerce-info">' . esc_html__( 'صفحة الهبوط لهذا المنتج غير صالحة، لذلك تظهر صفحة المنتج العادية. افتح المنتج في لوحة التحكم لتصحيحها. (هذه الرسالة تظهر لفريق المتجر فقط.)', 'deco-store-core' ) . '</p>';
	}

	/**
	 * Assets, only on landing pages.
	 *
	 * @return void
	 */
	private static function assets() {
		wp_enqueue_style( 'ds-core-forms', DS_CORE_URL . 'assets/forms.css', array(), DS_CORE_VERSION );
		wp_enqueue_style( 'ds-core-landing', DS_CORE_URL . 'assets/landing.css', array( 'ds-core-forms' ), DS_CORE_VERSION );
		wp_enqueue_script(
			'ds-core-landing',
			DS_CORE_URL . 'assets/landing.js',
			array(),
			DS_CORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Head: body classes, SEO title/description, robots for previews.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Config.
	 * @param bool        $preview Preview.
	 * @return void
	 */
	private static function head( $product, array $config, $preview ) {
		add_filter(
			'body_class',
			static function ( $classes ) use ( $config ) {
				$classes[] = 'ds-landing';
				$classes[] = 'ds-landing--' . $config['template'];
				return $classes;
			}
		);
		$seo_plugin = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
		if ( '' !== $config['seo']['title'] && ! $seo_plugin ) {
			add_filter(
				'document_title_parts',
				static function ( $parts ) use ( $config ) {
					$parts['title'] = $config['seo']['title'];
					return $parts;
				}
			);
		}
		if ( '' !== $config['seo']['description'] && ! $seo_plugin ) {
			add_action(
				'wp_head',
				static function () use ( $config ) {
					echo '<meta name="description" content="' . esc_attr( $config['seo']['description'] ) . '">' . "\n";
				},
				1
			);
		}
		if ( $preview ) {
			nocache_headers();
			add_filter( 'wp_robots', 'wp_robots_no_robots' );
		}
	}
}
