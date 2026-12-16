<?php
/**
 * Hourly WP-Cron event for the free plugin.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Cron;

use Cokama\StockTicker\Support\Config;

/**
 * Registers exactly one hourly event. No sub-hourly interval is offered here;
 * a Pro add-on can add its own through the filter below.
 */
final class Scheduler {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'cron_schedules', array( $this, 'schedules' ) );
		add_action( Config::CRON, array( $this, 'refresh' ) );
		add_action( 'init', array( $this, 'ensure' ), 20 );
	}

	/**
	 * Add the hourly schedule if WordPress does not already have it.
	 *
	 * @param array<string,array<string,mixed>> $schedules Schedules.
	 * @return array<string,array<string,mixed>>
	 */
	public function schedules( $schedules ) {
		$schedules = is_array( $schedules ) ? $schedules : array();
		if ( ! isset( $schedules['hourly'] ) ) {
			$schedules['hourly'] = array(
				'interval' => HOUR_IN_SECONDS,
				'display'  => __( 'Once an hour', 'cokama-stock-ticker' ),
			);
		}

		return $schedules;
	}

	/**
	 * Schedule the event when it is missing.
	 *
	 * @return void
	 */
	public function ensure() {
		if ( ! wp_next_scheduled( Config::CRON ) ) {
			wp_schedule_event( time() + 60, 'hourly', Config::CRON );
		}
	}

	/**
	 * Remove the event on deactivation and uninstall.
	 *
	 * @return void
	 */
	public static function unschedule() {
		$timestamp = wp_next_scheduled( Config::CRON );
		while ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, Config::CRON );
			$timestamp = wp_next_scheduled( Config::CRON );
		}
	}

	/**
	 * Cron callback.
	 *
	 * @return void
	 */
	public function refresh() {
		( new Refresher() )->run( false );
	}
}
