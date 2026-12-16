<?php
/**
 * State: last good value, failures and the log.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Storage\State;
use PHPUnit\Framework\TestCase;

/**
 * The store keeps the value and marks it stale on the third failure.
 */
final class StateTest extends TestCase {

	/**
	 * In-memory options.
	 *
	 * @var array<string,mixed>
	 */
	private $options = array();

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->options = array();

		Functions\when( 'get_option' )->alias(
			function ( $key, $fallback = false ) {
				return array_key_exists( $key, $this->options ) ? $this->options[ $key ] : $fallback;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $key, $value ) {
				$this->options[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			function ( $key ) {
				unset( $this->options[ $key ] );
				return true;
			}
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
	}

	/**
	 * Tear down.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A fresh site is empty and not stale.
	 */
	public function test_fresh_state() {
		$state = State::get();

		$this->assertNull( $state['value'] );
		$this->assertFalse( $state['stale'] );
		$this->assertSame( array(), $state['log'] );
	}

	/**
	 * A success stores the value, the previous value and its timestamp.
	 */
	public function test_success_stores_previous() {
		State::record_success( 10.0, 1000 );
		$state = State::record_success( 12.0, 2000 );

		$this->assertSame( 12.0, $state['value'] );
		$this->assertSame( 10.0, $state['previous'] );
		$this->assertSame( 1000, $state['previous_at'] );
		$this->assertFalse( $state['stale'] );
		$this->assertSame( 0, $state['failures'] );
	}

	/**
	 * Three failures mark the value stale; the value stays.
	 */
	public function test_stale_after_three_failures() {
		State::record_success( 10.0, 1000 );
		State::record_failure( 'first', 2000 );
		State::record_failure( 'second', 3000 );
		$this->assertFalse( State::get()['stale'] );

		$state = State::record_failure( 'third', 4000 );

		$this->assertTrue( $state['stale'] );
		$this->assertSame( 10.0, $state['value'] );
		$this->assertSame( 'third', $state['last_error'] );
	}

	/**
	 * A success after a failure clears the stale flag.
	 */
	public function test_recovery_clears_stale() {
		State::record_success( 10.0, 1000 );
		State::record_failure( 'a', 2000 );
		State::record_failure( 'b', 3000 );
		State::record_failure( 'c', 4000 );
		$state = State::record_success( 11.0, 5000 );

		$this->assertFalse( $state['stale'] );
		$this->assertSame( 0, $state['failures'] );
		$this->assertSame( 11.0, $state['value'] );
	}

	/**
	 * The log holds the last twenty, newest last.
	 */
	public function test_log_is_capped() {
		for ( $i = 0; $i < 25; $i++ ) {
			State::record_success( (float) $i, 1000 + $i );
		}
		$state = State::get();

		$this->assertCount( 20, $state['log'] );
		$this->assertSame( 24.0, $state['log'][19]['value'] );
	}

	/**
	 * Delete empties the option.
	 */
	public function test_delete() {
		State::record_success( 5.0, 1000 );
		State::delete();

		$this->assertNull( State::get()['value'] );
	}
}
