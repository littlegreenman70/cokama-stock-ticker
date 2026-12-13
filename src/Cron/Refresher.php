<?php
/**
 * One refresh: fetch, parse, store, and email only when the state changes.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Cron;

use Cokama\StockTicker\Source\Fetcher;
use Cokama\StockTicker\Source\Parser;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;

/**
 * Shared by the hourly event, "Refresh now" and "Test now".
 */
final class Refresher {

	/**
	 * Fetch once and update the stored state.
	 *
	 * @param bool $test When true, do not change the stored value.
	 * @return array<string,mixed> The fetch result plus the state.
	 */
	public function run( $test = false ) {
		$settings = Config::all();
		$parser   = new Parser();
		$fetcher  = new Fetcher();

		$was_stale = (bool) State::get()['stale'];
		$result    = $fetcher->fetch( $settings, $parser );

		if ( $result['ok'] ) {
			$state = $test ? State::get() : State::record_success( (float) $result['value'] );
			if ( ! $test && $was_stale ) {
				$this->notify( 'recovered', $state );
			}
		} elseif ( ! $test ) {
			$state = State::record_failure( (string) $result['error'] );
			if ( $state['stale'] && ! $was_stale ) {
				$this->notify( 'stale', $state );
			}
		}

		if ( $test ) {
			update_option( 'cokama_tk_last_test', $result, false );
		}

		return $result;
	}

	/**
	 * One email per state change, to the site admin.
	 *
	 * @param string              $kind  stale or recovered.
	 * @param array<string,mixed> $state State.
	 * @return void
	 */
	private function notify( $kind, array $state ) {
		$to = (string) apply_filters( 'cokama_tk_alert_email', get_option( 'admin_email' ) );
		if ( '' === $to ) {
			return;
		}

		$label = (string) Config::get( 'label', '' );
		$label = '' !== $label ? $label : __( 'Your live value', 'cokama-stock-ticker' );

		if ( 'stale' === $kind ) {
			$subject = sprintf(
				/* translators: %s: ticker label. */
				__( '%s: the feed has failed three times', 'cokama-stock-ticker' ),
				$label
			);
			$body = sprintf(
				/* translators: 1: last good value, 2: error message, 3: site URL. */
				__( "The last good value was %1\$s.\n\nThe feed said: %2\$s\n\nYour site: %3\$s\n\nThe value stays on the page, marked stale. Nothing else has changed.", 'cokama-stock-ticker' ),
				null === $state['value'] ? '' : (string) $state['value'],
				(string) $state['last_error'],
				home_url( '/' )
			);
		} else {
			$subject = sprintf(
				/* translators: %s: ticker label. */
				__( '%s: the feed is working again', 'cokama-stock-ticker' ),
				$label
			);
			$body = sprintf(
				/* translators: 1: value, 2: site URL. */
				__( "The feed is answering again and the value is now %1\$s.\n\nYour site: %2\$s", 'cokama-stock-ticker' ),
				null === $state['value'] ? '' : (string) $state['value'],
				home_url( '/' )
			);
		}

		wp_mail( $to, $subject, $body );
	}
}
