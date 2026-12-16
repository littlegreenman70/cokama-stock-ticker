<?php
/**
 * Uninstall behaviour and the encrypted header.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Support\Crypto;
use PHPUnit\Framework\TestCase;

/**
 * Removing data only when the owner asked, and never booting the plugin.
 */
final class UninstallTest extends TestCase {

	/**
	 * Set up.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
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
	 * Run uninstall.php with a given settings option.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return void
	 */
	private function uninstall( array $settings ) {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'cokama-stock-ticker/cokama-stock-ticker.php' );
		}
		Functions\when( 'get_option' )->alias(
			static function ( $key, $fallback = false ) use ( $settings ) {
				return Config::OPTION === $key ? $settings : $fallback;
			}
		);
		require dirname( __DIR__, 2 ) . '/uninstall.php';
	}

	/**
	 * The plugin is not booted by uninstall.php.
	 */
	public function test_uninstall_does_not_boot_the_plugin() {
		$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' );

		$this->assertStringNotContainsString( 'cokama-stock-ticker.php', $source );
		$this->assertStringNotContainsString( 'Plugin::boot', $source );
	}

	/**
	 * Nothing is deleted when the box is off.
	 */
	public function test_box_off_keeps_data() {
		Functions\expect( 'delete_option' )->never();
		Functions\expect( 'wp_next_scheduled' )->never();

		$this->uninstall( array( 'remove_on_uninstall' => false ) );

		$this->assertTrue( true );
	}

	/**
	 * Everything is deleted and cron removed when the box is on.
	 */
	public function test_box_on_removes_data() {
		Functions\expect( 'delete_option' )->atLeast()->once();
		Functions\expect( 'wp_next_scheduled' )->andReturn( false );
		Functions\when( 'get_users' )->justReturn( array() );

		$this->uninstall( array( 'remove_on_uninstall' => true ) );

		$this->assertTrue( true );
	}

	/**
	 * The header round-trips and never appears as plain text in the stored form.
	 */
	public function test_header_is_encrypted_at_rest() {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			$this->markTestSkipped( 'openssl is not available.' );
		}

		Functions\when( 'wp_salt' )->justReturn( 'test-salt-value' );

		$stored = Crypto::encrypt( 'my-secret-key' );

		$this->assertNotSame( '', $stored );
		$this->assertStringNotContainsString( 'my-secret-key', $stored );
		$this->assertSame( 'my-secret-key', Crypto::decrypt( $stored ) );
	}

	/**
	 * An empty or broken value decrypts to nothing, never to a warning.
	 */
	public function test_decrypt_bad_value() {
		Functions\when( 'wp_salt' )->justReturn( 'test-salt-value' );

		$this->assertSame( '', Crypto::decrypt( '' ) );
		$this->assertSame( '', Crypto::decrypt( 'not-hex' ) );
	}
}
