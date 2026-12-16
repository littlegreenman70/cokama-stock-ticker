<?php
/**
 * German translation proof for the ticker renderer and admin screen.
 *
 * @package Cokama\StockTicker\Tests\Integration
 */

namespace Cokama\StockTicker\Tests\Integration;

use Cokama\StockTicker\Admin\Admin;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Vendor\Cokama\Core\Core;
use WP_UnitTestCase;

/**
 * Loads the shipped de_DE catalog and checks real front-end and admin output.
 */
final class TranslationTest extends WP_UnitTestCase {

	/**
	 * Switch to German, load the bundled catalog and clear options.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		delete_option( Config::OPTION );
		delete_option( Config::STATE );
		delete_option( Config::HEADER );
		switch_to_locale( 'de_DE' );
		$this->assertTrue( load_textdomain( 'cokama-stock-ticker', dirname( __DIR__, 2 ) . '/languages/cokama-stock-ticker-de_DE.mo' ) );
	}

	/**
	 * Restore the locale and clear options.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		unload_textdomain( 'cokama-stock-ticker' );
		restore_previous_locale();
		delete_option( Config::OPTION );
		delete_option( Config::STATE );
		delete_option( Config::HEADER );
		parent::tearDown();
	}

	/**
	 * The shortcode output uses the German updated label.
	 *
	 * @return void
	 */
	public function test_shortcode_renders_german_strings() {
		update_option(
			Config::OPTION,
			array(
				'label'        => 'Share price',
				'decimals'     => 2,
				'prefix'       => '€',
				'show_change'  => true,
				'show_updated' => true,
				'theme'        => 'clean',
				'layout'       => 'card',
			),
			false
		);
		State::record_success( 12.34, time() - 60 );

		$html = do_shortcode( '[cokama_ticker]' );

		$this->assertStringContainsString( 'Zuletzt aktualisiert', $html );
		$this->assertStringNotContainsString( 'Last updated', $html );
	}

	/**
	 * The ticker admin form uses the German label heading.
	 *
	 * @return void
	 */
	public function test_admin_screen_renders_german_labels() {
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
		$admin = new Admin( $core, new Renderer() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET = array();

		ob_start();
		$admin->render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Bezeichnung', $html );
		$this->assertStringNotContainsString( '>Label<', $html );
	}
}
