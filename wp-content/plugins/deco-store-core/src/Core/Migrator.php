<?php
/**
 * Versioned, idempotent upgrade steps. Later phases add steps here (custom
 * tables, post types). Nothing is ever deleted by a migration.
 *
 * @package DecoStore
 */

namespace DecoStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs pending migrations.
 */
class Migrator {

	const OPTION  = 'ds_core_db_version';
	const CURRENT = 7;

	/**
	 * Migrations: target version => callable.
	 *
	 * @return array<int,callable>
	 */
	public static function migrations() {
		return array(
			1 => array( __CLASS__, 'migrate_1' ),
			2 => array( __CLASS__, 'migrate_2' ),
			3 => array( __CLASS__, 'migrate_3' ),
			4 => array( __CLASS__, 'migrate_4' ),
			5 => array( __CLASS__, 'migrate_5' ),
			6 => array( __CLASS__, 'migrate_6' ),
			7 => array( __CLASS__, 'migrate_7' ),
		);
	}

	/**
	 * Run pending migrations if the stored version is behind.
	 *
	 * @return void
	 */
	public static function maybe_run() {
		$from = (int) get_option( self::OPTION, 0 );
		if ( $from < self::CURRENT ) {
			self::run( $from );
		}
	}

	/**
	 * Run every migration newer than $from, in order.
	 *
	 * @param int $from Installed version.
	 * @return int The version reached.
	 */
	public static function run( $from ) {
		$reached = (int) $from;
		$steps   = self::migrations();
		ksort( $steps );
		foreach ( $steps as $version => $callback ) {
			if ( $version <= $from ) {
				continue;
			}
			call_user_func( $callback );
			$reached = $version;
			update_option( self::OPTION, $version, true ); // Read on every request: kept in memory (tiny).
			Logger::info( 'Migration applied', array( 'version' => $version ) );
		}
		return $reached;
	}

	/**
	 * Version 1: default settings and capabilities.
	 *
	 * @return void
	 */
	public static function migrate_1() {
		Settings::ensure_defaults();
		Capabilities::grant_defaults();
	}

	/**
	 * Version 2: delivery tables (geography, rates, pickup points).
	 *
	 * @return void
	 */
	public static function migrate_2() {
		Schema::install();
	}

	/**
	 * Version 3: forms. Creates the default form if the store has none.
	 *
	 * @return void
	 */
	public static function migrate_3() {
		if ( ! post_type_exists( \DecoStore\Forms\FormRepository::POST_TYPE ) ) {
			\DecoStore\Forms\FormRepository::register_post_type();
		}
		\DecoStore\Forms\FormRepository::ensure_default();
	}

	/**
	 * Version 4: inventory and suppliers (purchase lots, stock ledger). No supplier is created.
	 *
	 * @return void
	 */
	public static function migrate_4() {
		Schema::install();
	}

	/**
	 * Version 5 (performance): small options read on every product page are autoloaded
	 * (saves one query each). Large or admin-only options stay out of memory.
	 *
	 * @return void
	 */
	public static function migrate_5() {
		if ( function_exists( 'wp_set_options_autoload' ) ) {
			wp_set_options_autoload( array( self::OPTION, 'ds_default_form_id', 'ds_delivery_settings' ), true );
		}
	}

	/**
	 * Version 6: one order button per page, labelled «اطلب الآن». Forms still on the
	 * old default label «تأكيد الطلب» get the new one; custom labels are left alone.
	 *
	 * @return void
	 */
	public static function migrate_6() {
		$ids = get_posts(
			array(
				'post_type'   => \DecoStore\Forms\FormRepository::POST_TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$settings = json_decode( (string) get_post_meta( $id, '_ds_settings', true ), true );
			if ( is_array( $settings ) && isset( $settings['submit_label'] ) && 'تأكيد الطلب' === $settings['submit_label'] ) {
				$settings['submit_label'] = 'اطلب الآن';
				update_post_meta( $id, '_ds_settings', wp_slash( wp_json_encode( $settings ) ) );
			}
		}
	}

	/**
	 * Version 7: on deco product pages the trust badges move from under the hero
	 * to under the product details (only where the owner left them in the old place).
	 *
	 * @return void
	 */
	public static function migrate_7() {
		$keys = array( \DecoStore\Landing\Repository::PUBLISHED, \DecoStore\Landing\Repository::DRAFT );
		$ids  = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off upgrade step.
					'relation' => 'OR',
					array(
						'key'     => $keys[0],
						'compare' => 'EXISTS',
					),
					array(
						'key'     => $keys[1],
						'compare' => 'EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			foreach ( $keys as $key ) {
				$raw = json_decode( (string) get_post_meta( $id, $key, true ), true );
				$new = \DecoStore\Landing\LandingConfig::trust_after_details( $raw );
				if ( is_array( $raw ) && $new !== $raw ) {
					update_post_meta( $id, $key, wp_slash( wp_json_encode( $new ) ) );
				}
			}
		}
	}
}
