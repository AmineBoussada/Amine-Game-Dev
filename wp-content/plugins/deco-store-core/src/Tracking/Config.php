<?php
/**
 * Tracking settings: pixel ids, access tokens, consent mode.
 *
 * Stored in their own option, never autoloaded, so the access tokens are not
 * read on every request. sanitize() is a pure function (unit-tested): an
 * invalid value is refused with an error, the previous value is kept.
 *
 * @package DecoStore
 */

namespace DecoStore\Tracking;

defined( 'ABSPATH' ) || exit;

/**
 * Settings schema and access.
 */
class Config {

	const OPTION = 'ds_core_tracking';

	/**
	 * Defaults. Tracking is off until the owner turns it on.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'        => false,
			'consent'        => 'banner',
			'fb_pixel_id'    => '',
			'fb_token'       => '',
			'fb_test_code'   => '',
			'fb_api_version' => 'v22.0',
			'tt_pixel_id'    => '',
			'tt_token'       => '',
			'tt_test_code'   => '',
		);
	}

	/**
	 * Secret keys: never printed back, a blank submission keeps the stored value.
	 *
	 * @return string[]
	 */
	public static function secrets() {
		return array( 'fb_token', 'tt_token' );
	}

	/**
	 * Validate a submission.
	 *
	 * @param array $input   Submitted values.
	 * @param array $current Stored values.
	 * @return array{config:array,errors:string[]} errors = invalid field keys.
	 */
	public static function sanitize( array $input, array $current ) {
		$config = array_merge( self::defaults(), array_intersect_key( $current, self::defaults() ) );
		$errors = array();
		$text   = static function ( $key ) use ( $input ) {
			return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
		};

		$config['enabled'] = ! empty( $input['enabled'] ) && '0' !== $input['enabled'];
		$config['consent'] = isset( $input['consent'] ) && 'always' === $input['consent'] ? 'always' : 'banner';

		$rules = array(
			'fb_pixel_id'    => '/^\d{5,20}$/',
			'fb_test_code'   => '/^[A-Za-z0-9]{3,30}$/',
			'fb_api_version' => '/^v\d{1,2}\.\d$/',
			'tt_pixel_id'    => '/^[A-Za-z0-9]{10,40}$/',
			'tt_test_code'   => '/^[A-Za-z0-9]{3,30}$/',
		);
		foreach ( $rules as $key => $pattern ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$value = $text( $key );
			if ( '' === $value && 'fb_api_version' !== $key ) {
				$config[ $key ] = '';
			} elseif ( preg_match( $pattern, $value ) ) {
				$config[ $key ] = $value;
			} else {
				$errors[] = $key;
			}
		}
		foreach ( self::secrets() as $key ) {
			$value = $text( $key );
			if ( ! empty( $input[ $key . '_clear' ] ) ) {
				$config[ $key ] = '';
			} elseif ( '' !== $value ) {
				if ( preg_match( '/^[A-Za-z0-9_\-|.]{20,600}$/', $value ) ) {
					$config[ $key ] = $value;
				} else {
					$errors[] = $key;
				}
			}
		}
		return array(
			'config' => $config,
			'errors' => array_values( array_unique( $errors ) ),
		);
	}

	/**
	 * Stored values over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $stored ) ? array_intersect_key( $stored, self::defaults() ) : array() );
	}

	/**
	 * Save (not autoloaded).
	 *
	 * @param array $config Values.
	 * @return void
	 */
	public static function save( array $config ) {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, $config, '', 'no' );
		} else {
			update_option( self::OPTION, $config, false );
		}
	}

	/**
	 * Is Facebook configured (pixel id)?
	 *
	 * @param array $c Config.
	 * @return bool
	 */
	public static function facebook( array $c ) {
		return ! empty( $c['enabled'] ) && '' !== $c['fb_pixel_id'];
	}

	/**
	 * Is TikTok configured (pixel id)?
	 *
	 * @param array $c Config.
	 * @return bool
	 */
	public static function tiktok( array $c ) {
		return ! empty( $c['enabled'] ) && '' !== $c['tt_pixel_id'];
	}
}
