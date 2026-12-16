<?php
/**
 * Last good value, change, stale marker and the fetch log.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Storage;

use Cokama\StockTicker\Support\Config;

/**
 * Everything the front end needs is one option, so a cached page never waits.
 */
final class State {

	/**
	 * Failures before the value is marked stale.
	 *
	 * @var int
	 */
	const STALE_AFTER = 3;

	/**
	 * Log entries kept.
	 *
	 * @var int
	 */
	const LOG_SIZE = 20;

	/**
	 * Current state merged over an empty shell.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( Config::STATE, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array_merge(
			array(
				'value'       => null,
				'previous'    => null,
				'previous_at' => 0,
				'updated_at'  => 0,
				'failures'    => 0,
				'stale'       => false,
				'last_error'  => '',
				'log'         => array(),
			),
			$saved
		);
	}

	/**
	 * Record a successful fetch. The change is against this value.
	 *
	 * @param float $value Value.
	 * @param int   $time  Timestamp.
	 * @return array<string,mixed> State after the update.
	 */
	public static function record_success( $value, $time = 0 ) {
		$state = self::get();
		$time  = $time > 0 ? (int) $time : time();

		$previous = null !== $state['value'] ? (float) $state['value'] : null;

		$state['previous']    = $previous;
		$state['previous_at'] = null !== $previous ? (int) $state['updated_at'] : 0;
		$state['value']       = (float) $value;
		$state['updated_at']  = $time;
		$state['failures']    = 0;
		$state['stale']       = false;
		$state['last_error']  = '';
		$state['log']         = self::logged( $state['log'], $time, 'ok', (float) $value, '' );

		update_option( Config::STATE, $state, false );

		return $state;
	}

	/**
	 * Record a failed fetch. The old value stays; three failures mark it stale.
	 *
	 * @param string $error Message.
	 * @param int    $time  Timestamp.
	 * @return array<string,mixed> State after the update.
	 */
	public static function record_failure( $error, $time = 0 ) {
		$state = self::get();
		$time  = $time > 0 ? (int) $time : time();

		$state['failures']   = (int) $state['failures'] + 1;
		$state['stale']      = $state['failures'] >= self::STALE_AFTER && null !== $state['value'];
		$state['last_error'] = (string) $error;
		$state['log']        = self::logged( $state['log'], $time, 'failed', null, (string) $error );

		update_option( Config::STATE, $state, false );

		return $state;
	}

	/**
	 * Append to the capped log.
	 *
	 * @param array<int,array<string,mixed>> $log   Log.
	 * @param int                            $time  Timestamp.
	 * @param string                         $result Result.
	 * @param float|null                     $value Value.
	 * @param string                         $error Error.
	 * @return array<int,array<string,mixed>>
	 */
	private static function logged( $log, $time, $result, $value, $error ) {
		$log   = is_array( $log ) ? $log : array();
		$log[] = array(
			'time'   => (int) $time,
			'result' => (string) $result,
			'value'  => null === $value ? null : (float) $value,
			'error'  => (string) $error,
		);

		return array_slice( $log, -self::LOG_SIZE );
	}

	/**
	 * Delete everything this plugin stores.
	 *
	 * @return void
	 */
	public static function delete() {
		delete_option( Config::OPTION );
		delete_option( Config::STATE );
		delete_option( Config::HEADER );
	}
}
