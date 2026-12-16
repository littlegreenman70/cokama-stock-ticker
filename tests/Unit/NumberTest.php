<?php
/**
 * Number cleaning and formatting.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Support\Number;
use PHPUnit\Framework\TestCase;

/**
 * Feeds are messy; the numbers must not be.
 */
final class NumberTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'apply_filters' )->alias(
			static function ( $filter, $value ) {
				return $value;
			}
		);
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
	 * European currency with a decimal comma.
	 */
	public function test_cleans_european_currency() {
		$this->assertSame( 1234.5, Number::clean( '€1.234,50' ) );
	}

	/**
	 * Thousands with a decimal point.
	 */
	public function test_cleans_anglo_thousands() {
		$this->assertSame( 1234.5, Number::clean( '1,234.50' ) );
	}

	/**
	 * A plain decimal.
	 */
	public function test_cleans_plain() {
		$this->assertSame( 12.34, Number::clean( ' 12.34 ' ) );
	}

	/**
	 * A negative percentage.
	 */
	public function test_cleans_negative_percent() {
		$this->assertSame( -12.5, Number::clean( '-12.5%' ) );
	}

	/**
	 * A non-breaking space does not break it.
	 */
	public function test_cleans_nbsp() {
		$this->assertSame( 1500.0, Number::clean( "1\u{00A0}500.00" ) );
	}

	/**
	 * Text is not a number.
	 */
	public function test_refuses_text() {
		$this->assertNull( Number::clean( 'no value' ) );
	}

	/**
	 * Empty is not a number.
	 */
	public function test_refuses_empty() {
		$this->assertNull( Number::clean( '' ) );
	}

	/**
	 * Formatting uses the separators the filters return.
	 */
	public function test_format() {
		$this->assertSame( '1,234.50', Number::format( 1234.5, 2, true ) );
		$this->assertSame( '1234.5', Number::format( 1234.5, 1, false ) );
	}

	/**
	 * Percentage change, both directions and a flat one.
	 */
	public function test_percent() {
		$this->assertSame( 10.0, Number::percent( 110, 100 ) );
		$this->assertSame( -10.0, Number::percent( 90, 100 ) );
		$this->assertSame( 0.0, Number::percent( 100, 100 ) );
	}

	/**
	 * Percentage against zero is not defined and must not divide.
	 */
	public function test_percent_zero() {
		$this->assertNull( Number::percent( 10, 0 ) );
	}
}
