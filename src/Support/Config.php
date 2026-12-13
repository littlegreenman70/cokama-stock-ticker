<?php
/**
 * Plugin options and defaults.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Support;

/**
 * One option row holds every ticker setting.
 */
final class Config {

	/**
	 * Settings option.
	 *
	 * @var string
	 */
	const OPTION = 'cokama_tk_settings';

	/**
	 * State option: last value, change, failures and the fetch log.
	 *
	 * @var string
	 */
	const STATE = 'cokama_tk_state';

	/**
	 * Encrypted request header option.
	 *
	 * @var string
	 */
	const HEADER = 'cokama_tk_header';

	/**
	 * Cron hook.
	 *
	 * @var string
	 */
	const CRON = 'cokama_tk_refresh';

	/**
	 * Capability needed to manage the ticker.
	 *
	 * @return string
	 */
	public static function capability() {
		$capability = (string) apply_filters( 'cokama_tk_capability', 'manage_options' );

		return '' === $capability ? 'manage_options' : $capability;
	}

	/**
	 * Defaults for a fresh site.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'label'               => '',
			'url'                 => '',
			'format'              => 'json',
			'json_path'           => '',
			'csv_column'          => 1,
			'csv_has_header'      => true,
			'csv_row_mode'        => 'first',
			'csv_match_column'    => 0,
			'csv_match_value'     => '',
			'decimals'            => 2,
			'prefix'              => '',
			'suffix'              => '',
			'thousands'           => true,
			'show_change'         => true,
			'show_percent'        => false,
			'show_updated'        => true,
			'up_colour'           => '#1a7f37',
			'down_colour'         => '#b32d2e',
			'theme'               => 'clean',
			'layout'              => 'card',
			'remove_on_uninstall' => false,
			'header_name'         => '',
		);
	}

	/**
	 * Saved settings merged over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array_merge( self::defaults(), $saved );
	}

	/**
	 * One setting.
	 *
	 * @param string $key      Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Layout choices.
	 *
	 * @return array<string,string>
	 */
	public static function layouts() {
		return array(
			'inline' => __( 'Inline', 'cokama-stock-ticker' ),
			'card'   => __( 'Card', 'cokama-stock-ticker' ),
			'large'  => __( 'Large figure', 'cokama-stock-ticker' ),
		);
	}

	/**
	 * A safe hex colour, or an empty string.
	 *
	 * @param string $colour Colour.
	 * @return string
	 */
	public static function hex( $colour ) {
		$colour = strtolower( trim( (string) $colour ) );
		if ( preg_match( '/^#([0-9a-f]{3})$/', $colour, $matches ) ) {
			return '#' . $matches[1][0] . $matches[1][0] . $matches[1][1] . $matches[1][1] . $matches[1][2] . $matches[1][2];
		}
		if ( preg_match( '/^#([0-9a-f]{6})$/', $colour ) ) {
			return $colour;
		}

		return '';
	}

	/**
	 * Accent colour to start from: the theme's primary palette colour, else blue.
	 *
	 * @return string
	 */
	public static function theme_accent() {
		$fallback = '#2271b1';
		$palette  = array();
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$settings = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
			$palette  = is_array( $settings ) ? $settings : array();
		}
		foreach ( $palette as $entry ) {
			if ( is_array( $entry ) && ! empty( $entry['color'] ) ) {
				$hex = self::hex( (string) $entry['color'] );
				if ( '' !== $hex ) {
					return $hex;
				}
			}
		}

		return $fallback;
	}
}
