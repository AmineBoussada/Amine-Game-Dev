<?php
/**
 * Extract the translatable strings of the Déco Store Core plugin into a POT file.
 * Usage: php bin/i18n-extract.php  → wp-content/plugins/deco-store-core/languages/deco-store-core.pot,
 * then every languages/deco-store-core-<locale>.po is updated: existing translations are kept,
 * new strings are added untranslated, removed strings are dropped. Run bin/i18n-compile.php afterwards.
 * Recognises __, _e, esc_html__, esc_html_e, esc_attr__, esc_attr_e (msgid, domain) and _n (singular, plural, n, domain)
 * with literal strings and the text domain "deco-store-core"; "translators:" comments are kept.
 */
$root   = dirname( __DIR__ ) . '/wp-content/plugins/deco-store-core';
$domain = 'deco-store-core';
$single = array( '__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e' );
$files  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root ) );
$out    = array();
foreach ( $files as $file ) {
	if ( 'php' !== $file->getExtension() ) {
		continue;
	}
	$rel     = substr( $file->getPathname(), strlen( $root ) + 1 );
	$tokens  = token_get_all( file_get_contents( $file->getPathname() ) );
	$comment = '';
	$count   = count( $tokens );
	for ( $i = 0; $i < $count; $i++ ) {
		$t = $tokens[ $i ];
		if ( is_array( $t ) && T_COMMENT === $t[0] && false !== stripos( $t[1], 'translators:' ) ) {
			$comment = trim( preg_replace( '#^/\*+|\*+/$|^//#', '', trim( $t[1] ) ) );
			continue;
		}
		if ( ! is_array( $t ) || T_STRING !== $t[0] || ( ! in_array( $t[1], $single, true ) && '_n' !== $t[1] ) ) {
			continue;
		}
		$name = $t[1];
		$j    = $i + 1;
		while ( $j < $count && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
			++$j;
		}
		if ( '(' !== $tokens[ $j ] ) {
			continue;
		}
		// Collect top-level arguments as raw token lists.
		$args  = array( array() );
		$depth = 0;
		for ( ++$j; $j < $count; $j++ ) {
			$tok = $tokens[ $j ];
			if ( '(' === $tok || '[' === $tok ) {
				++$depth;
			} elseif ( ')' === $tok || ']' === $tok ) {
				if ( 0 === $depth ) {
					break;
				}
				--$depth;
			} elseif ( ',' === $tok && 0 === $depth ) {
				$args[] = array();
				continue;
			}
			if ( is_array( $tok ) && in_array( $tok[0], array( T_WHITESPACE, T_COMMENT ), true ) ) {
				continue;
			}
			$args[ count( $args ) - 1 ][] = $tok;
		}
		$lit = static function ( $arg ) {
			if ( 1 !== count( $arg ) || ! is_array( $arg[0] ) || T_CONSTANT_ENCAPSED_STRING !== $arg[0][0] ) {
				return null;
			}
			$raw = $arg[0][1];
			if ( "'" === $raw[0] ) {
				return str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), substr( $raw, 1, -1 ) );
			}
			return stripcslashes( substr( $raw, 1, -1 ) );
		};
		if ( '_n' === $name ) {
			$s = isset( $args[0] ) ? $lit( $args[0] ) : null;
			$p = isset( $args[1] ) ? $lit( $args[1] ) : null;
			$d = isset( $args[3] ) ? $lit( $args[3] ) : null;
		} else {
			$s = isset( $args[0] ) ? $lit( $args[0] ) : null;
			$p = null;
			$d = isset( $args[1] ) ? $lit( $args[1] ) : null;
		}
		if ( null === $s || $domain !== $d ) {
			$comment = '';
			continue;
		}
		$key = $s . "\x04" . (string) $p;
		if ( ! isset( $out[ $key ] ) ) {
			$out[ $key ] = array( 'msgid' => $s, 'plural' => $p, 'refs' => array(), 'comment' => '' );
		}
		$out[ $key ]['refs'][] = $rel . ':' . $t[2];
		if ( '' !== $comment ) {
			$out[ $key ]['comment'] = $comment;
		}
		$comment = '';
	}
}
ksort( $out );
$esc = static function ( $s ) {
	return '"' . str_replace( array( '\\', '"', "\n", "\t" ), array( '\\\\', '\\"', '\\n', '\\t' ), $s ) . '"';
};
$pot = "# Déco Store Core — translation template (source language: Arabic).\nmsgid \"\"\nmsgstr \"\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\"X-Domain: deco-store-core\\n\"\n\n";
foreach ( $out as $e ) {
	if ( '' !== $e['comment'] ) {
		$pot .= '#. ' . $e['comment'] . "\n";
	}
	$pot .= '#: ' . implode( ' ', array_slice( $e['refs'], 0, 5 ) ) . "\n";
	$pot .= 'msgid ' . $esc( $e['msgid'] ) . "\n";
	if ( null !== $e['plural'] ) {
		$pot .= 'msgid_plural ' . $esc( $e['plural'] ) . "\nmsgstr[0] \"\"\nmsgstr[1] \"\"\n\n";
	} else {
		$pot .= "msgstr \"\"\n\n";
	}
}
file_put_contents( $root . '/languages/deco-store-core.pot', $pot );
// Update the translations.
$parse = static function ( $file ) {
	$entries = array();
	$cur     = array();
	$field   = '';
	$flush   = static function () use ( &$cur, &$entries ) {
		if ( isset( $cur['msgid'] ) && '' !== $cur['msgid'] ) {
			$entries[ $cur['msgid'] . "\x04" . ( isset( $cur['msgid_plural'] ) ? $cur['msgid_plural'] : '' ) ] = $cur;
		}
		$cur = array();
	};
	foreach ( file( $file ) as $line ) {
		$line = rtrim( $line, "\r\n" );
		if ( '' === $line ) {
			$flush();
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
	$flush();
	return $entries;
};
foreach ( glob( $root . '/languages/deco-store-core-*.po' ) as $po_file ) {
	$old    = $parse( $po_file );
	$header = preg_split( '/\n\n/', file_get_contents( $po_file ), 2 )[0];
	$po     = $header . "\n\n";
	$todo   = 0;
	foreach ( $out as $key => $e ) {
		$prev = isset( $old[ $key ] ) ? $old[ $key ] : array();
		$po  .= '#: ' . implode( ' ', array_slice( $e['refs'], 0, 3 ) ) . "\n" . 'msgid ' . $esc( $e['msgid'] ) . "\n";
		if ( null !== $e['plural'] ) {
			$s0   = isset( $prev['msgstr[0]'] ) ? $prev['msgstr[0]'] : '';
			$s1   = isset( $prev['msgstr[1]'] ) ? $prev['msgstr[1]'] : '';
			$todo += '' === $s0 ? 1 : 0;
			$po  .= 'msgid_plural ' . $esc( $e['plural'] ) . "\nmsgstr[0] " . $esc( $s0 ) . "\nmsgstr[1] " . $esc( $s1 ) . "\n\n";
		} else {
			$str   = isset( $prev['msgstr'] ) ? $prev['msgstr'] : '';
			$todo += '' === $str ? 1 : 0;
			$po   .= 'msgstr ' . $esc( $str ) . "\n\n";
		}
	}
	file_put_contents( $po_file, rtrim( $po ) . "\n" );
	echo basename( $po_file ) . ': ' . $todo . " untranslated\n";
}
echo count( $out ) . " strings\n";
