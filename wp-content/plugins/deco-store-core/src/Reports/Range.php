<?php
/**
 * Report date range (pure, unit-tested). Dates are calendar days in the
 * store's time zone, inclusive. The comparison period is the same number
 * of days just before.
 *
 * @package DecoStore
 */

namespace DecoStore\Reports;

defined( 'ABSPATH' ) || exit;

/**
 * Date range parsing.
 */
class Range {

	const MAX_DAYS = 366;

	/**
	 * Presets and Arabic labels.
	 *
	 * @return array<string,string>
	 */
	public static function presets() {
		return array(
			'today'      => __( 'اليوم', 'deco-store-core' ),
			'7d'         => __( 'آخر 7 أيام', 'deco-store-core' ),
			'30d'        => __( 'آخر 30 يوماً', 'deco-store-core' ),
			'this_month' => __( 'هذا الشهر', 'deco-store-core' ),
			'last_month' => __( 'الشهر الماضي', 'deco-store-core' ),
			'custom'     => __( 'فترة مخصصة', 'deco-store-core' ),
		);
	}

	/**
	 * Valid Y-m-d?
	 *
	 * @param mixed $date Value.
	 * @return bool
	 */
	public static function valid_date( $date ) {
		if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return false;
		}
		$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, new \DateTimeZone( 'UTC' ) );
		return $d && $d->format( 'Y-m-d' ) === $date;
	}

	/**
	 * Resolve a request into a range.
	 *
	 * @param string $preset Preset id.
	 * @param string $from   Custom start (Y-m-d).
	 * @param string $to     Custom end (Y-m-d).
	 * @param string $today  Today in the store's time zone (Y-m-d).
	 * @return array{preset:string,from:string,to:string,days:int,error:string}
	 */
	public static function resolve( $preset, $from, $to, $today ) {
		$utc   = new \DateTimeZone( 'UTC' );
		$t     = new \DateTimeImmutable( $today, $utc );
		$error = '';
		switch ( $preset ) {
			case 'today':
				$a = $t;
				$b = $t;
				break;
			case '7d':
				$a = $t->modify( '-6 days' );
				$b = $t;
				break;
			case 'this_month':
				$a = $t->modify( 'first day of this month' );
				$b = $t;
				break;
			case 'last_month':
				$a = $t->modify( 'first day of last month' );
				$b = $t->modify( 'last day of last month' );
				break;
			case 'custom':
				if ( self::valid_date( $from ) && self::valid_date( $to ) && $from <= $to ) {
					$a = new \DateTimeImmutable( $from, $utc );
					$b = new \DateTimeImmutable( $to, $utc );
					if ( (int) $a->diff( $b )->days + 1 > self::MAX_DAYS ) {
						$a     = $b->modify( '-' . ( self::MAX_DAYS - 1 ) . ' days' );
						$error = 'too_long';
					}
					break;
				}
				$error  = 'bad_dates';
				$preset = '30d';
				$a      = $t->modify( '-29 days' );
				$b      = $t;
				break;
			default:
				$preset = '30d';
				$a      = $t->modify( '-29 days' );
				$b      = $t;
		}
		return array(
			'preset' => $preset,
			'from'   => $a->format( 'Y-m-d' ),
			'to'     => $b->format( 'Y-m-d' ),
			'days'   => (int) $a->diff( $b )->days + 1,
			'error'  => $error,
		);
	}

	/**
	 * The period of the same length just before.
	 *
	 * @param array $range Resolved range.
	 * @return array{from:string,to:string,days:int}
	 */
	public static function previous( array $range ) {
		$utc  = new \DateTimeZone( 'UTC' );
		$from = new \DateTimeImmutable( $range['from'], $utc );
		$to   = $from->modify( '-1 day' );
		return array(
			'from' => $to->modify( '-' . ( $range['days'] - 1 ) . ' days' )->format( 'Y-m-d' ),
			'to'   => $to->format( 'Y-m-d' ),
			'days' => $range['days'],
		);
	}

	/**
	 * Every day of a range.
	 *
	 * @param string $from Start.
	 * @param string $to   End.
	 * @return string[]
	 */
	public static function days( $from, $to ) {
		$out = array();
		$utc = new \DateTimeZone( 'UTC' );
		$d   = new \DateTimeImmutable( $from, $utc );
		$end = new \DateTimeImmutable( $to, $utc );
		for ( $i = 0; $d <= $end && $i <= self::MAX_DAYS; $i++ ) {
			$out[] = $d->format( 'Y-m-d' );
			$d     = $d->modify( '+1 day' );
		}
		return $out;
	}
}
