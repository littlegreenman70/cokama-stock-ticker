<?php
/**
 * Parser tests.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Source\Parser;
use PHPUnit\Framework\TestCase;

/**
 * JSON paths, CSV rows and the failure messages.
 */
final class ParserTest extends TestCase {

	/**
	 * Parser.
	 *
	 * @var Parser
	 */
	private $parser;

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
		$this->parser = new Parser();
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
	 * A fixture file.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private function fixture( $name ) {
		return (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/' . $name );
	}

	/**
	 * A nested JSON path is picked.
	 */
	public function test_json_nested_path() {
		$result = $this->parser->json( $this->fixture( 'quote.json' ), 'quote.price' );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 12.34, $result['value'] );
	}

	/**
	 * An array index in the path is picked.
	 */
	public function test_json_array_index() {
		$result = $this->parser->json( $this->fixture( 'quote.json' ), 'history.1.close' );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 12.34, $result['value'] );
	}

	/**
	 * A non-numeric field is refused, not cast to zero.
	 */
	public function test_json_non_numeric_field_is_refused() {
		$result = $this->parser->json( $this->fixture( 'quote.json' ), 'symbol' );

		$this->assertFalse( $result['ok'] );
		$this->assertNull( $result['value'] );
		$this->assertNotSame( '', $result['error'] );
	}

	/**
	 * A missing path is reported.
	 */
	public function test_json_missing_path() {
		$result = $this->parser->json( $this->fixture( 'quote.json' ), 'quote.open' );

		$this->assertFalse( $result['ok'] );
		$this->assertStringContainsString( 'quote.open', $result['error'] );
	}

	/**
	 * Broken JSON is reported.
	 */
	public function test_json_broken() {
		$result = $this->parser->json( $this->fixture( 'bad.json' ), 'quote.price' );

		$this->assertFalse( $result['ok'] );
	}

	/**
	 * Numeric fields are listed for the picker.
	 */
	public function test_json_fields_lists_numbers() {
		$fields = array_keys( $this->parser->json_fields( $this->fixture( 'quote.json' ) ) );

		$this->assertContains( 'quote.price', $fields );
		$this->assertContains( 'history.0.close', $fields );
		$this->assertNotContains( 'symbol', $fields );
	}

	/**
	 * CSV with semicolons and a European decimal comma.
	 */
	public function test_csv_semicolon_and_decimal_comma() {
		$result = $this->parser->csv(
			$this->fixture( 'prices.csv' ),
			array(
				'column'        => 2,
				'has_header'    => true,
				'row_mode'      => 'first',
				'match_column'  => 0,
				'match_value'   => '',
			)
		);

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 1234.5, $result['value'] );
	}

	/**
	 * CSV with commas.
	 */
	public function test_csv_comma() {
		$result = $this->parser->csv(
			$this->fixture( 'prices-comma.csv' ),
			array(
				'column'        => 2,
				'has_header'    => true,
				'row_mode'      => 'last',
				'match_column'  => 0,
				'match_value'   => '',
			)
		);

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 9.87, $result['value'] );
	}

	/**
	 * A matched row wins.
	 */
	public function test_csv_row_match() {
		$result = $this->parser->csv(
			$this->fixture( 'prices-comma.csv' ),
			array(
				'column'        => 2,
				'has_header'    => true,
				'row_mode'      => 'match',
				'match_column'  => 0,
				'match_value'   => 'CKM',
			)
		);

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 12.34, $result['value'] );
	}

	/**
	 * No matching row is reported.
	 */
	public function test_csv_row_match_missing() {
		$result = $this->parser->csv(
			$this->fixture( 'prices-comma.csv' ),
			array(
				'column'        => 2,
				'has_header'    => true,
				'row_mode'      => 'match',
				'match_column'  => 0,
				'match_value'   => 'ZZZ',
			)
		);

		$this->assertFalse( $result['ok'] );
	}

	/**
	 * An empty file is reported, not silently zero.
	 */
	public function test_csv_empty() {
		$result = $this->parser->csv( $this->fixture( 'empty.csv' ), array() );

		$this->assertFalse( $result['ok'] );
	}
}
