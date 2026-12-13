<?php
/**
 * Hourly schedule.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Cron\Scheduler;
use Cokama\StockTicker\Support\Config;
use PHPUnit\Framework\TestCase;

/**
 * The free plugin offers exactly one hourly schedule.
 */
final class SchedulerTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}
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
	 * The hourly schedule exists and is one hour.
	 */
	public function test_hourly_schedule() {
		$schedules = ( new Scheduler() )->schedules( array() );

		$this->assertArrayHasKey( 'hourly', $schedules );
		$this->assertSame( 3600, $schedules['hourly']['interval'] );
	}

	/**
	 * No sub-hourly interval is offered in the free plugin.
	 */
	public function test_no_sub_hourly_interval() {
		$schedules = ( new Scheduler() )->schedules( array( 'hourly' => array( 'interval' => 3600 ) ) );

		foreach ( $schedules as $schedule ) {
			$this->assertGreaterThanOrEqual( 3600, (int) $schedule['interval'] );
		}
	}

	/**
	 * The event is scheduled when missing.
	 */
	public function test_ensure_schedules() {
		Functions\expect( 'wp_next_scheduled' )->with( Config::CRON )->once()->andReturn( false );
		Functions\expect( 'wp_schedule_event' )->once()->andReturn( true );

		( new Scheduler() )->ensure();

		$this->assertTrue( true );
	}

	/**
	 * An existing event is left alone.
	 */
	public function test_ensure_is_idempotent() {
		Functions\expect( 'wp_next_scheduled' )->with( Config::CRON )->once()->andReturn( 1234 );
		Functions\expect( 'wp_schedule_event' )->never();

		( new Scheduler() )->ensure();

		$this->assertTrue( true );
	}

	/**
	 * Deactivation removes every occurrence.
	 */
	public function test_unschedule() {
		Functions\expect( 'wp_next_scheduled' )->times( 3 )->andReturn( 100, 200, false );
		Functions\expect( 'wp_unschedule_event' )->twice()->withAnyArgs()->andReturn( true );

		Scheduler::unschedule();

		$this->assertTrue( true );
	}
}
