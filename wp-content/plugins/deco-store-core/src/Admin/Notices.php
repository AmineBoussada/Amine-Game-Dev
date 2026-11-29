<?php
/**
 * Per-user notices shown after a POST + redirect on Déco Store screens.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Notice queue (transient per user and screen).
 */
class Notices {

	/**
	 * Transient key.
	 *
	 * @param string $scope Screen.
	 * @return string
	 */
	private static function key( $scope ) {
		return 'ds_notice_' . $scope . '_' . get_current_user_id();
	}

	/**
	 * Queue a notice.
	 *
	 * @param string $scope Screen.
	 * @param string $type  success | error | warning.
	 * @param string $text  Message.
	 * @return void
	 */
	public static function add( $scope, $type, $text ) {
		$list   = get_transient( self::key( $scope ) );
		$list   = is_array( $list ) ? $list : array();
		$list[] = array( $type, $text );
		set_transient( self::key( $scope ), $list, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Print and clear the queue.
	 *
	 * @param string $scope Screen.
	 * @return void
	 */
	public static function render( $scope ) {
		$list = get_transient( self::key( $scope ) );
		delete_transient( self::key( $scope ) );
		foreach ( is_array( $list ) ? $list : array() as $n ) {
			echo '<div class="notice notice-' . esc_attr( $n[0] ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
		}
	}
}
