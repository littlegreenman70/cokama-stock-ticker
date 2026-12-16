<?php
/**
 * Clean a value out of a feed and format it for display.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Support;

/**
 * Values arrive as "1234.5", "€1.234,50" or "1,234.50" depending on the feed.
 */
final class Number {

	/**
	 * Turn a feed value into a float, or null when it is not a number.
	 *
	 * @param mixed $raw Raw value.
	 * @return float|null
	 */
	public static function clean( $raw ) {
		if ( is_int( $raw ) || is_float( $raw ) ) {
			return (float) $raw;
		}
		if ( ! is_string( $raw ) ) {
			return null;
		}

		$value = trim( $raw );
		if ( '' === $value ) {
			return null;
		}

		$value = preg_replace( '/[\x{00A0}\s]/u', '', $value );
		$value = preg_replace( '/[^0-9,.\-+]/u', '', (string) $value );
		if ( '' === $value || '-' === $value || '+' === $value ) {
			return null;
		}

		$last_comma = strrpos( $value, ',' );
		$last_dot   = strrpos( $value, '.' );

		if ( false !== $last_comma && false !== $last_dot ) {
			// The later of the two is the decimal separator.
			if ( $last_comma > $last_dot ) {
				$value = str_replace( '.', '', $value );
				$value = str_replace( ',', '.', $value );
			} else {
				$value = str_replace( ',', '', $value );
			}
		} elseif ( false !== $last_comma ) {
			$digits = strlen( $value ) - $last_comma - 1;
			if ( 1 === $digits || 2 === $digits ) {
				$value = str_replace( ',', '.', $value );
			} else {
				$value = str_replace( ',', '', $value );
			}
		} elseif ( false !== $last_dot ) {
			$digits = strlen( $value ) - $last_dot - 1;
			if ( 3 === $digits && substr_count( $value, '.' ) > 1 ) {
				$value = str_replace( '.', '', $value );
			}
		}

		if ( ! is_numeric( $value ) ) {
			return null;
		}

		return (float) $value;
	}

	/**
	 * Format a number for display with the chosen decimals and separators.
	 *
	 * @param float $value    Value.
	 * @param int   $decimals Decimals.
	 * @param bool  $grouped  Thousands separator.
	 * @return string
	 */
	public static function format( $value, $decimals = 2, $grouped = true ) {
		$decimals  = max( 0, min( 6, (int) $decimals ) );
		$point     = (string) apply_filters( 'cokama_tk_decimal_separator', '.' );
		$thousands = $grouped ? (string) apply_filters( 'cokama_tk_thousands_separator', ',' ) : '';

		return number_format( (float) $value, $decimals, $point, $thousands );
	}

	/**
	 * Percentage change, or null when the previous value was zero.
	 *
	 * @param float      $current  Current value.
	 * @param float|null $previous Previous value.
	 * @return float|null
	 */
	public static function percent( $current, $previous ) {
		if ( null === $previous || 0.0 === (float) $previous ) {
			return null;
		}

		return ( ( (float) $current - (float) $previous ) / abs( (float) $previous ) ) * 100;
	}
}
