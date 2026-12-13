<?php
/**
 * Refresh cycle and alert emails.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Cron\Refresher;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Support\Crypto;
use PHPUnit\Framework\TestCase;

/**
 * No network: the remote response is stubbed, so no market data is called.
 */
final class RefresherTest extends TestCase {

	/**
	 * Options.
	 *
	 * @var array<string,mixed>
	 */
	private $options = array();

	/**
	 * Emails sent.
	 *
	 * @var array<int,array<string,string>>
	 */
	private $mail = array();

	/**
	 * Last request arguments.
	 *
	 * @var array<string,mixed>
	 */
	private $request = array();

	/**
	 * Body to return.
	 *
	 * @var string
	 */
	private $body = '';

	/**
	 * HTTP code to return.
	 *
	 * @var int
	 */
	private $code = 200;

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->options = array( Config::OPTION => array( 'url' => 'https://example.test/quote.json', 'json_path' => 'quote.price' ) );
		$this->mail    = array();
		$this->request = array();
		$this->body    = '';
		$this->code    = 200;

		Functions\when( 'get_option' )->alias(
			function ( $key, $fallback = false ) {
				if ( 'admin_email' === $key ) {
					return 'admin@example.test';
				}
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
		Functions\when( 'apply_filters' )->alias(
			static function ( $filter, $value ) {
				return $value;
			}
		);
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'home_url' )->justReturn( 'https://example.test/' );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_safe_remote_get' )->alias(
			function ( $url, $args ) {
				$this->request = is_array( $args ) ? $args : array();
				return array(
					'response' => array( 'code' => $this->code ),
					'body'     => $this->body,
				);
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			function ( $response ) {
				return $response['response']['code'];
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			function ( $response ) {
				return $response['body'];
			}
		);
		Functions\when( 'wp_mail' )->alias(
			function ( $to, $subject, $body ) {
				$this->mail[] = array(
					'to'      => $to,
					'subject' => $subject,
					'body'    => $body,
				);
				return true;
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
	 * A good body.
	 *
	 * @param float $price Price.
	 * @return void
	 */
	private function good( $price = 12.0 ) {
		$this->code = 200;
		$this->body = (string) json_encode( array( 'quote' => array( 'price' => $price ) ) );
	}

	/**
	 * A bad fetch.
	 *
	 * @return void
	 */
	private function bad() {
		$this->code = 500;
		$this->body = '';
	}

	/**
	 * A success stores the value.
	 */
	public function test_success() {
		$this->good( 12.5 );
		$result = ( new Refresher() )->run( false );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 12.5, State::get()['value'] );
	}

	/**
	 * Three failures produce exactly one alert email, and a success one recovery.
	 */
	public function test_one_alert_and_one_recovery() {
		$this->good();
		( new Refresher() )->run( false );
		$this->assertCount( 0, $this->mail );

		$this->bad();
		( new Refresher() )->run( false );
		( new Refresher() )->run( false );
		$this->assertCount( 0, $this->mail );

		( new Refresher() )->run( false );
		$this->assertCount( 1, $this->mail );
		$this->assertStringContainsString( 'failed three times', $this->mail[0]['subject'] );

		( new Refresher() )->run( false );
		$this->assertCount( 1, $this->mail );

		$this->good( 13.0 );
		( new Refresher() )->run( false );
		$this->assertCount( 2, $this->mail );
		$this->assertStringContainsString( 'working again', $this->mail[1]['subject'] );
	}

	/**
	 * A test fetch does not change the stored value.
	 */
	public function test_test_does_not_change_state() {
		$this->good( 12.5 );
		( new Refresher() )->run( false );

		$this->good( 99.0 );
		$result = ( new Refresher() )->run( true );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 12.5, State::get()['value'] );
	}

	/**
	 * The saved header is sent, but never logged or returned in the state.
	 */
	public function test_header_is_sent_but_not_stored_in_state() {
		$this->options[ Config::HEADER ] = array(
			'name'  => 'X-Api-Key',
			'value' => Crypto::encrypt( 'super-secret-token' ),
		);
		$this->good( 12.0 );

		( new Refresher() )->run( false );

		$this->assertArrayHasKey( 'X-Api-Key', $this->request['headers'] );
		$this->assertSame( 'super-secret-token', $this->request['headers']['X-Api-Key'] );

		$encoded = (string) json_encode( State::get() );
		$this->assertStringNotContainsString( 'super-secret-token', $encoded );
	}
}
