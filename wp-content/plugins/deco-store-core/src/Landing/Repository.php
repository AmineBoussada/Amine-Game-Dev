<?php
/**
 * Landing page storage in product meta (WooCommerce CRUD):
 *   _ds_lp_enabled        '' (follow the store setting) | yes | no
 *   _ds_lp_config         published config (JSON)
 *   _ds_lp_config_draft   draft being edited (JSON)
 *   _ds_lp_config_prev    previous published config, for one-step rollback
 *   _ds_lp_version        bumped on every publish
 * A product without config uses the default template built from its
 * WooCommerce data.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

use DecoStore\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Read and write landing configs.
 */
class Repository {

	const ENABLED   = '_ds_lp_enabled';
	const PUBLISHED = '_ds_lp_config';
	const DRAFT     = '_ds_lp_config_draft';
	const PREVIOUS  = '_ds_lp_config_prev';
	const VERSION   = '_ds_lp_version';

	/**
	 * Is the landing page used for this product?
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function enabled( $product ) {
		$flag = (string) $product->get_meta( self::ENABLED );
		if ( 'no' === $flag ) {
			return false;
		}
		return 'yes' === $flag || (bool) Settings::get( 'landing_all_products' );
	}

	/**
	 * Per-product switch value ('' | yes | no).
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function flag( $product ) {
		$flag = (string) $product->get_meta( self::ENABLED );
		return in_array( $flag, array( 'yes', 'no' ), true ) ? $flag : '';
	}

	/**
	 * Decode a stored config: normalised config + whether it was valid.
	 *
	 * @param string $json Stored JSON.
	 * @return array{config:array,valid:bool,stored:bool}
	 */
	private static function decode( $json ) {
		if ( '' === (string) $json ) {
			return array(
				'config' => LandingConfig::defaults(),
				'valid'  => true,
				'stored' => false,
			);
		}
		$raw    = json_decode( (string) $json, true );
		$result = LandingConfig::normalize( is_array( $raw ) ? $raw : null );
		return array(
			'config' => $result['config'],
			'valid'  => is_array( $raw ) && ! $result['errors'],
			'stored' => true,
		);
	}

	/**
	 * Published config.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{config:array,valid:bool,stored:bool}
	 */
	public static function published( $product ) {
		return self::decode( (string) $product->get_meta( self::PUBLISHED ) );
	}

	/**
	 * Landing template a customer sees for this product now ('' = normal product page).
	 * Stored on each order (`_ds_template`) for the reports.
	 *
	 * @param \WC_Product $product Product (a variation uses its product).
	 * @return string
	 */
	public static function template_for( $product ) {
		if ( $product->get_parent_id() && $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
		}
		if ( ! $product || ! self::enabled( $product ) ) {
			return '';
		}
		$stored = self::published( $product );
		return $stored['valid'] ? (string) $stored['config']['template'] : '';
	}

	/**
	 * Draft (falls back to the published config).
	 *
	 * @param \WC_Product $product Product.
	 * @return array{config:array,valid:bool,stored:bool}
	 */
	public static function draft( $product ) {
		$draft = (string) $product->get_meta( self::DRAFT );
		return '' !== $draft ? self::decode( $draft ) : self::published( $product );
	}

	/**
	 * Has the draft changes that are not published?
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function has_unpublished( $product ) {
		$draft = (string) $product->get_meta( self::DRAFT );
		if ( '' === $draft ) {
			return false;
		}
		$live = self::published( $product )['config'];
		return self::draft( $product )['config'] !== $live;
	}

	/**
	 * Save the switch and the draft (already normalised).
	 *
	 * @param \WC_Product $product Product.
	 * @param string      $flag    '' | yes | no.
	 * @param array       $config  Normalised config.
	 * @return void
	 */
	public static function save_draft( $product, $flag, array $config ) {
		$product->update_meta_data( self::ENABLED, in_array( $flag, array( 'yes', 'no' ), true ) ? $flag : '' );
		$product->update_meta_data( self::DRAFT, wp_json_encode( $config ) );
		$product->save_meta_data();
	}

	/**
	 * Publish the draft; the published config becomes the rollback copy.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	public static function publish( $product ) {
		$current = (string) $product->get_meta( self::PUBLISHED );
		if ( '' !== $current ) {
			$product->update_meta_data( self::PREVIOUS, $current );
		}
		$product->update_meta_data( self::PUBLISHED, wp_json_encode( self::draft( $product )['config'] ) );
		$product->delete_meta_data( self::DRAFT );
		$product->update_meta_data( self::VERSION, (int) $product->get_meta( self::VERSION ) + 1 );
		$product->save_meta_data();
	}

	/**
	 * Put the previous published config back (and keep the current one as the new rollback copy).
	 *
	 * @param \WC_Product $product Product.
	 * @return bool False when there is nothing to roll back to.
	 */
	public static function rollback( $product ) {
		$prev = (string) $product->get_meta( self::PREVIOUS );
		if ( '' === $prev ) {
			return false;
		}
		$current = (string) $product->get_meta( self::PUBLISHED );
		$product->update_meta_data( self::PUBLISHED, $prev );
		$product->update_meta_data( self::PREVIOUS, $current );
		$product->delete_meta_data( self::DRAFT );
		$product->update_meta_data( self::VERSION, (int) $product->get_meta( self::VERSION ) + 1 );
		$product->save_meta_data();
		return true;
	}

	/**
	 * Is there a rollback copy?
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function can_rollback( $product ) {
		return '' !== (string) $product->get_meta( self::PREVIOUS );
	}
}
