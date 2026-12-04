<?php
/**
 * French admin translation: complete, same placeholders as the Arabic source, compiled file up to date.
 *
 * @package DecoStore
 */

use PHPUnit\Framework\TestCase;

/**
 * Translation files.
 */
class TranslationsTest extends TestCase {

	/**
	 * Parse a PO/POT file.
	 *
	 * @param string $file Path.
	 * @return array[] msgid|plural => fields.
	 */
	private function parse( $file ) {
		$out   = array();
		$cur   = array();
		$field = '';
		$lines = file( $file );
		$lines[] = '';
		foreach ( $lines as $line ) {
			$line = rtrim( $line, "\r\n" );
			if ( '' === $line ) {
				if ( isset( $cur['msgid'] ) && '' !== $cur['msgid'] ) {
					$out[ $cur['msgid'] . "\x04" . ( isset( $cur['msgid_plural'] ) ? $cur['msgid_plural'] : '' ) ] = $cur;
				}
				$cur = array();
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
		return $out;
	}

	private function dir() {
		return dirname( __DIR__, 3 ) . '/wp-content/plugins/deco-store-core/languages';
	}

	private function placeholders( $text ) {
		preg_match_all( '/%(?:\d+\$)?[sd]/', $text, $m );
		sort( $m[0] );
		return $m[0];
	}

	public function test_french_is_complete_and_placeholders_match() {
		$pot = $this->parse( $this->dir() . '/deco-store-core.pot' );
		$fr  = $this->parse( $this->dir() . '/deco-store-core-fr_FR.po' );
		$this->assertGreaterThan( 800, count( $pot ) );
		$this->assertSame( array(), array_values( array_diff( array_keys( $pot ), array_keys( $fr ) ) ), 'strings missing from the French file' );
		foreach ( $fr as $e ) {
			$targets = isset( $e['msgid_plural'] ) ? array( $e['msgstr[0]'], $e['msgstr[1]'] ) : array( $e['msgstr'] );
			foreach ( $targets as $t ) {
				$this->assertNotSame( '', $t, 'untranslated: ' . $e['msgid'] );
				$this->assertSame( $this->placeholders( $e['msgid'] ), $this->placeholders( $t ), 'placeholders differ: ' . $e['msgid'] );
				$this->assertSame( 0, preg_match( '/[\x{0600}-\x{06FF}]/u', $t ), 'Arabic left in the French text: ' . $t );
			}
		}
	}

	public function test_compiled_file_is_up_to_date() {
		$po = $this->dir() . '/deco-store-core-fr_FR.po';
		$mo = $this->dir() . '/deco-store-core-fr_FR.mo';
		$this->assertFileExists( $mo );
		$data  = file_get_contents( $mo );
		$count = unpack( 'V', substr( $data, 8, 4 ) )[1];
		$this->assertSame( count( $this->parse( $po ) ) + 1, $count, 'run php bin/i18n-compile.php' ); // + header.
		$this->assertStringContainsString( 'Tableau de bord', $data );
	}
}
