<?php
/**
 * CSV downloads for Déco Store screens: UTF-8 with BOM (spreadsheet apps),
 * cells that a spreadsheet would run as a formula are neutralised.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * CSV helper.
 */
class Csv {

	/**
	 * Neutralise spreadsheet formulas in a cell (plain negative numbers are kept).
	 *
	 * @param mixed $value Cell.
	 * @return string
	 */
	public static function safe( $value ) {
		$value = \DecoStore\Core\PriceDisplay::strip( (string) $value );
		return preg_match( '/^[=+\-@\t\r]/', $value ) && ! preg_match( '/^-?\d+(\.\d+)?$/', $value ) ? "'" . $value : $value;
	}

	/**
	 * Stream a CSV file and stop.
	 *
	 * @param string $filename File name.
	 * @param array  $header   Header row.
	 * @param array  $rows     Rows.
	 * @return void
	 */
	public static function send( $filename, array $header, array $rows ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM.
		fputcsv( $out, array_map( array( __CLASS__, 'safe' ), $header ) );
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( array( __CLASS__, 'safe' ), array_values( $row ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming the download.
		exit;
	}
}
