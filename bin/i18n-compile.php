<?php
/**
 * Compile wp-content/plugins/deco-store-core/languages/*.po into .mo files (GNU MO format, no external tool needed).
 * Usage: php bin/i18n-compile.php
 */
$dir = dirname( __DIR__ ) . '/wp-content/plugins/deco-store-core/languages';
foreach ( glob( $dir . '/deco-store-core-*.po' ) as $po_file ) {
	$entries = array();
	$cur     = array();
	$field   = '';
	$lines   = file( $po_file );
	$lines[] = '';
	foreach ( $lines as $line ) {
		$line = rtrim( $line, "\r\n" );
		if ( '' === $line ) {
			if ( isset( $cur['msgid'] ) ) {
				$id = $cur['msgid'];
				if ( isset( $cur['msgid_plural'] ) ) {
					$id  .= "\0" . $cur['msgid_plural'];
					$str  = ( isset( $cur['msgstr[0]'] ) ? $cur['msgstr[0]'] : '' ) . "\0" . ( isset( $cur['msgstr[1]'] ) ? $cur['msgstr[1]'] : '' );
					$skip = '' === ( isset( $cur['msgstr[0]'] ) ? $cur['msgstr[0]'] : '' );
				} else {
					$str  = isset( $cur['msgstr'] ) ? $cur['msgstr'] : '';
					$skip = '' === $str;
				}
				if ( ! $skip ) {
					$entries[ $id ] = $str; // The header (msgid "") is kept too.
				}
			}
			$cur   = array();
			$field = '';
			continue;
		}
		if ( '#' === $line[0] ) {
			continue;
		}
		if ( preg_match( '/^(msgid|msgid_plural|msgstr(?:\[\d\])?) "(.*)"$/', $line, $m ) ) {
			$field         = $m[1];
			$cur[ $field ] = stripcslashes( $m[2] );
		} elseif ( preg_match( '/^"(.*)"$/', $line, $m ) && '' !== $field ) {
			$cur[ $field ] .= stripcslashes( $m[1] );
		}
	}
	ksort( $entries, SORT_STRING );
	$n       = count( $entries );
	$ids     = '';
	$strs    = '';
	$id_tab  = array();
	$str_tab = array();
	foreach ( $entries as $id => $str ) {
		$id_tab[]  = array( strlen( $id ), strlen( $ids ) );
		$ids      .= $id . "\0";
		$str_tab[] = array( strlen( $str ), strlen( $strs ) );
		$strs     .= $str . "\0";
	}
	$header_size = 28;
	$o_ids       = $header_size;
	$o_strs      = $o_ids + 8 * $n;
	$ids_start   = $o_strs + 8 * $n;
	$strs_start  = $ids_start + strlen( $ids );
	$mo          = pack( 'Vl6', 0x950412de, 0, $n, $o_ids, $o_strs, 0, $ids_start );
	foreach ( $id_tab as $t ) {
		$mo .= pack( 'VV', $t[0], $ids_start + $t[1] );
	}
	foreach ( $str_tab as $t ) {
		$mo .= pack( 'VV', $t[0], $strs_start + $t[1] );
	}
	$mo .= $ids . $strs;
	file_put_contents( substr( $po_file, 0, -3 ) . '.mo', $mo );
	echo basename( $po_file ) . ' → ' . basename( substr( $po_file, 0, -3 ) ) . ".mo ($n entries)\n";
}
