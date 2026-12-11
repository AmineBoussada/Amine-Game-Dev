<?php
/**
 * Small server-rendered charts (no library). One series per chart and one
 * value axis; the series colour is the brand's Whirlpool (3:1+ on white),
 * text stays in text colours. Every chart has a hover title per mark and a
 * data table, so nothing relies on colour or on the picture alone.
 *
 * @package DecoStore
 */

namespace DecoStore\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * SVG column chart and table bars.
 */
class Chart {

	const W = 720;
	const H = 220;

	/**
	 * Whole-number step for 4 gridlines (1, 2, 3, 4, 5, 6 or 8 × a power of ten), so labels never repeat.
	 *
	 * @param int $max Largest value.
	 * @return int Step; the axis ends at 4 × step.
	 */
	public static function step( $max ) {
		$raw = max( 1, (int) ceil( $max / 4 ) );
		$pow = (int) pow( 10, (int) floor( log10( $raw ) ) );
		foreach ( array( 1, 2, 3, 4, 5, 6, 8, 10 ) as $f ) {
			if ( $raw <= $f * $pow ) {
				return $f * $pow;
			}
		}
		return 10 * $pow;
	}

	/**
	 * Column chart over days.
	 *
	 * @param string   $id     Element id.
	 * @param string   $title  Title (names the series).
	 * @param array    $points Label => value (int).
	 * @param callable $format Value formatter (int → string).
	 * @return string HTML.
	 */
	public static function columns( $id, $title, array $points, callable $format ) {
		$n      = max( 1, count( $points ) );
		$step   = self::step( $points ? max( $points ) : 0 );
		$max    = 4 * $step;
		$left   = 64;
		$bottom = 28;
		$top    = 10;
		$plot_w = self::W - $left - 8;
		$plot_h = self::H - $bottom - $top;
		$slot   = $plot_w / $n;
		$bar    = min( 24, max( 2, $slot - 2 ) );
		$svg    = '<svg class="ds-chart__svg" viewBox="0 0 ' . self::W . ' ' . self::H . '" role="img" aria-labelledby="' . esc_attr( $id ) . '-t" dir="ltr" preserveAspectRatio="none">';
		$svg   .= '<title id="' . esc_attr( $id ) . '-t">' . esc_html( $title ) . '</title>';
		for ( $i = 0; $i <= 4; $i++ ) {
			$v    = $step * $i;
			$y    = $top + $plot_h - $plot_h * $i / 4;
			$svg .= '<line class="ds-chart__grid" x1="' . $left . '" x2="' . ( self::W - 8 ) . '" y1="' . round( $y, 1 ) . '" y2="' . round( $y, 1 ) . '"/>';
			$svg .= '<text class="ds-chart__tick" x="' . ( $left - 6 ) . '" y="' . round( $y + 4, 1 ) . '" text-anchor="end">' . esc_html( $format( $v ) ) . '</text>';
		}
		$i      = 0;
		$labels = array_keys( $points );
		foreach ( $points as $label => $value ) {
			$h = $max > 0 ? $plot_h * $value / $max : 0;
			$x = $left + $slot * $i + ( $slot - $bar ) / 2;
			$y = $top + $plot_h - $h;
			if ( $value > 0 ) {
				$r    = min( 4, $bar / 2, $h );
				$path = sprintf( 'M%1$.1f %2$.1f V%3$.1f Q%1$.1f %4$.1f %5$.1f %4$.1f H%6$.1f Q%7$.1f %4$.1f %7$.1f %3$.1f V%2$.1f Z', $x, $top + $plot_h, $y + $r, $y, $x + $r, $x + $bar - $r, $x + $bar );
				$svg .= '<path class="ds-chart__bar" d="' . esc_attr( $path ) . '"><title>' . esc_html( $label . ': ' . $format( $value ) ) . '</title></path>';
			}
			// Invisible full-height hit area: hover works on empty and small days too.
			$svg .= '<rect class="ds-chart__hit" x="' . round( $left + $slot * $i, 1 ) . '" y="' . $top . '" width="' . round( $slot, 1 ) . '" height="' . $plot_h . '"><title>' . esc_html( $label . ': ' . $format( $value ) ) . '</title></rect>';
			++$i;
		}
		$shown = array_unique( array( 0, (int) floor( ( $n - 1 ) / 2 ), $n - 1 ) );
		foreach ( $shown as $k ) {
			if ( ! isset( $labels[ $k ] ) ) {
				continue;
			}
			$x    = $left + $slot * $k + $slot / 2;
			$svg .= '<text class="ds-chart__tick" x="' . round( $x, 1 ) . '" y="' . ( self::H - 8 ) . '" text-anchor="middle">' . esc_html( $labels[ $k ] ) . '</text>';
		}
		$svg .= '<line class="ds-chart__axis" x1="' . $left . '" x2="' . ( self::W - 8 ) . '" y1="' . ( $top + $plot_h ) . '" y2="' . ( $top + $plot_h ) . '"/></svg>';

		$table = '<details class="ds-chart__data"><summary>' . esc_html__( 'عرض البيانات كجدول', 'deco-store-core' ) . '</summary><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'اليوم', 'deco-store-core' ) . '</th><th scope="col">' . esc_html( $title ) . '</th></tr></thead><tbody>';
		foreach ( $points as $label => $value ) {
			$table .= '<tr><td dir="ltr">' . esc_html( $label ) . '</td><td>' . esc_html( $format( $value ) ) . '</td></tr>';
		}
		$table .= '</tbody></table></details>';
		return '<figure class="ds-chart" id="' . esc_attr( $id ) . '"><figcaption class="ds-chart__title">' . esc_html( $title ) . '</figcaption>' . $svg . $table . '</figure>';
	}

	/**
	 * Inline bar for a table cell (length = share of the largest value).
	 *
	 * @param int $value Value.
	 * @param int $max   Largest value.
	 * @return string HTML.
	 */
	public static function cell_bar( $value, $max ) {
		$pct = $max > 0 ? max( 0, min( 100, round( 100 * $value / $max ) ) ) : 0;
		return '<span class="ds-cellbar" aria-hidden="true"><span style="width:' . esc_attr( (string) $pct ) . '%"></span></span>';
	}
}
