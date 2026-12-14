<?php
/**
 * Admin screens inside WordPress.
 *
 * @package Cokama\StockTicker\Tests\Integration
 */

namespace Cokama\StockTicker\Tests\Integration;

use Cokama\StockTicker\Admin\Admin;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Vendor\Cokama\Core\Core;
use WP_UnitTestCase;

/**
 * The screen loads for an administrator, and refuses everyone else.
 */
final class AdminTest extends WP_UnitTestCase {

	/**
	 * Admin.
	 *
	 * @var Admin
	 */
	private $admin;

	/**
	 * Build the admin object and make wp_die throw.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$core = Core::boot(
			array(
				'plugin_file' => COKAMA_TK_FILE,
				'slug'        => COKAMA_TK_SLUG,
				'prefix'      => 'cokama_tk',
				'name'        => 'Cokama Stock Ticker',
				'version'     => COKAMA_TK_VERSION,
				'text_domain' => 'cokama-stock-ticker',
			)
		);

		$this->admin = new Admin( $core, new Renderer() );

		$throw = static function () {
			return static function ( $message = '' ) {
				throw new \WPDieException( (string) $message );
			};
		};

		add_filter( 'wp_die_handler', $throw );
		add_filter( 'wp_die_ajax_handler', $throw );
	}

	/**
	 * Clean up.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		delete_option( Config::OPTION );
		unset( $_GET['page'] );
		parent::tearDown();
	}

	/**
	 * The submenu is registered under Cokama Tools.
	 */
	public function test_menu_registered() {
		global $submenu;

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->admin->menu();
		do_action( 'admin_menu' );

		$this->assertArrayHasKey( 'cokama-tools', (array) $submenu );
	}

	/**
	 * The screen contains the nonce, the form action and the market note.
	 */
	public function test_screen_has_nonce_and_form() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		ob_start();
		$this->admin->render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'cokama_tk_save', $html );
		$this->assertStringContainsString( '_wpnonce', $html );
		$this->assertStringContainsString( 'market data', $html );
		$this->assertStringContainsString( 'Find fields', $html );
	}

	/**
	 * Another plugin can take over the admin screen through the generic filter.
	 */
	public function test_screen_callback_takeover() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter(
			'cokama_tk_admin_screen_callback',
			static function () {
				return static function () {
					echo 'pro screen';
				};
			}
		);

		ob_start();
		$this->admin->render();
		$html = (string) ob_get_clean();

		$this->assertSame( 'pro screen', $html );
	}

	/**
	 * A subscriber is refused.
	 */
	public function test_subscriber_refused() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$this->expectException( \WPDieException::class );

		$this->admin->render();
	}

	/**
	 * Saving without a nonce stops.
	 */
	public function test_save_needs_nonce() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST['label'] = 'Test';

		$this->expectException( \WPDieException::class );

		$this->admin->handle_save();
	}
}
