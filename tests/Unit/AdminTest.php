<?php
/**
 * Admin guards: capability and nonce on every handler.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Admin\Admin;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Vendor\Cokama\Core\Core;
use PHPUnit\Framework\TestCase;

/**
 * Handlers must refuse without the capability and without the nonce.
 */
final class AdminTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_option' )->justReturn( array() );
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
	 * The admin object.
	 *
	 * @return Admin
	 */
	private function admin() {
		$core = ( new \ReflectionClass( Core::class ) )->newInstanceWithoutConstructor();

		return new Admin( $core, new Renderer() );
	}

	/**
	 * Saving without the capability stops.
	 */
	public function test_save_needs_capability() {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'wp_die' )->alias(
			static function () {
				throw new \RuntimeException( 'stopped' );
			}
		);
		Functions\expect( 'check_admin_referer' )->never();

		$this->expectException( \RuntimeException::class );
		$this->admin()->handle_save();
	}

	/**
	 * Saving without the nonce stops.
	 */
	public function test_save_needs_nonce() {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'check_admin_referer' )->alias(
			static function () {
				throw new \RuntimeException( 'bad nonce' );
			}
		);

		$this->expectException( \RuntimeException::class );
		$this->admin()->handle_save();
	}

	/**
	 * Refresh without the capability stops.
	 */
	public function test_refresh_needs_capability() {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'wp_die' )->alias(
			static function () {
				throw new \RuntimeException( 'stopped' );
			}
		);

		$this->expectException( \RuntimeException::class );
		$this->admin()->handle_refresh();
	}

	/**
	 * The field finder refuses without the capability.
	 */
	public function test_fields_needs_capability() {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'check_ajax_referer' )->never();
		Functions\when( 'wp_send_json_error' )->alias(
			static function () {
				throw new \RuntimeException( 'stopped' );
			}
		);

		$this->expectException( \RuntimeException::class );
		$this->admin()->handle_fields();
	}

	/**
	 * The field finder checks the AJAX nonce.
	 */
	public function test_fields_needs_nonce() {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'check_ajax_referer' )->once()->with( 'cokama_tk_fields', 'nonce' );
		$_POST['url'] = 'https://example.test/quote.json';
		Functions\when( 'esc_url_raw' )->returnArg( 1 );
		Functions\when( 'wp_unslash' )->alias(
			static function () {
				throw new \RuntimeException( 'past the nonce' );
			}
		);

		$this->expectException( \RuntimeException::class );
		$this->admin()->handle_fields();
	}
}
