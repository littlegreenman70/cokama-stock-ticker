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
			\WP_CLI::success( 'Value: ' . (string) $result['value'] );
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
		\WP_CLI::line( 'value: ' . ( null === $state['value'] ? 'none' : (string) $state['value'] ) );
		\WP_CLI::line( 'stale: ' . ( $state['stale'] ? 'yes' : 'no' ) );
		\WP_CLI::line( 'failures: ' . (int) $state['failures'] );
		\WP_CLI::line( 'next cron: ' . (string) wp_next_scheduled( Config::CRON ) );
	}
}
