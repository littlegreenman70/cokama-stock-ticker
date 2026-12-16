<?php
/**
 * WP-CLI helpers for the ticker.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Cli;

use Cokama\StockTicker\Cron\Refresher;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;

/**
 * `wp cokama-tk refresh` and `wp cokama-tk status`.
 */
final class Commands {

	/**
	 * Register.
	 *
	 * @return void
	 */
	public static function register() {
		\WP_CLI::add_command( 'cokama-tk refresh', array( __CLASS__, 'refresh' ) );
		\WP_CLI::add_command( 'cokama-tk status', array( __CLASS__, 'status' ) );
	}

	/**
	 * Refresh now.
	 *
	 * @return void
	 */
	public static function refresh() {
		$result = ( new Refresher() )->run( false );
		if ( $result['ok'] ) {
			\WP_CLI::success( sprintf( /* translators: %s: ticker value. */ __( 'Value: %s', 'cokama-stock-ticker' ), (string) $result['value'] ) );
			return;
		}
		\WP_CLI::error( (string) $result['error'] );
	}

	/**
	 * Print the stored state.
	 *
	 * @return void
	 */
	public static function status() {
		$state = State::get();
		\WP_CLI::line( sprintf( /* translators: %s: ticker value or none. */ __( 'value: %s', 'cokama-stock-ticker' ), null === $state['value'] ? __( 'none', 'cokama-stock-ticker' ) : (string) $state['value'] ) );
		\WP_CLI::line( sprintf( /* translators: %s: yes or no. */ __( 'stale: %s', 'cokama-stock-ticker' ), $state['stale'] ? __( 'yes', 'cokama-stock-ticker' ) : __( 'no', 'cokama-stock-ticker' ) ) );
		\WP_CLI::line( sprintf( /* translators: %d: failure count. */ __( 'failures: %d', 'cokama-stock-ticker' ), (int) $state['failures'] ) );
		\WP_CLI::line( sprintf( /* translators: %s: next scheduled cron time. */ __( 'next cron: %s', 'cokama-stock-ticker' ), (string) wp_next_scheduled( Config::CRON ) ) );
	}
}
