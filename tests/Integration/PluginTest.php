<?php
/**
 * The plugin inside a real WordPress.
 *
 * @package Cokama\StockTicker\Tests\Integration
 */

namespace Cokama\StockTicker\Tests\Integration;

use Cokama\StockTicker\Cron\Scheduler;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;
use WP_UnitTestCase;

/**
 * Loading, cron and the server-side render.
 */
final class PluginTest extends WP_UnitTestCase {

	/**
	 * Clean up options.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		delete_option( Config::OPTION );
		delete_option( Config::STATE );
		delete_option( Config::HEADER );
		Scheduler::unschedule();
		parent::tearDown();
	}

	/**
	 * The plugin is loaded and the shortcode exists.
	 */
	public function test_shortcode_registered() {
		$this->assertTrue( shortcode_exists( 'cokama_ticker' ) );
	}

	/**
	 * The block type is registered.
	 */
	public function test_block_registered() {
		$this->assertTrue( \WP_Block_Type_Registry::get_instance()->is_registered( 'cokama/stock-ticker' ) );
	}

	/**
	 * Activation schedules the hourly event, deactivation removes it.
	 */
	public function test_cron_lifecycle() {
		\Cokama\StockTicker\Plugin::activate();
		$this->assertNotFalse( wp_next_scheduled( Config::CRON ) );

		\Cokama\StockTicker\Plugin::deactivate();
		$this->assertFalse( wp_next_scheduled( Config::CRON ) );
	}

	/**
	 * No sub-hourly schedule is registered in the free plugin.
	 */
	public function test_no_sub_hourly_schedule() {
		$schedules = wp_get_schedules();

		$this->assertArrayHasKey( 'hourly', $schedules );
		foreach ( $schedules as $id => $schedule ) {
			if ( 'hourly' !== $id ) {
				continue;
			}
			$this->assertSame( 3600, (int) $schedule['interval'] );
		}

		$this->assertArrayNotHasKey( 'cokama_tk_minute', $schedules );
	}

	/**
	 * The shortcode renders the stored value, with no script tag.
	 */
	public function test_shortcode_renders_value() {
		update_option(
			Config::OPTION,
			array(
				'label'        => 'Cokama plc share price',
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

		$html = do_shortcode( '[cokama_ticker theme="dark" layout="large"]' );

		$this->assertStringContainsString( 'cokama-ticker', $html );
		$this->assertStringContainsString( 'cokama-ticker--theme-dark', $html );
		$this->assertStringContainsString( '<data value="12.34">', $html );
		$this->assertStringContainsString( '€12.34', $html );
		$this->assertStringContainsString( '<time datetime=', $html );
		$this->assertStringNotContainsString( '<script', $html );
	}

	/**
	 * Every theme renders a ticker.
	 */
	public function test_every_theme_renders() {
		State::record_success( 10.0, time() );

		foreach ( \Cokama\StockTicker\Vendor\Cokama\Import\Theme\Theme::ids() as $theme ) {
			$html = ( new Renderer() )->render( array( 'theme' => $theme ) );
			$this->assertStringContainsString( 'cokama-ticker--theme-' . $theme, $html );
			$this->assertStringContainsString( '--cokama-ticker-bg:', $html );
		}
	}

	/**
	 * The stylesheet is registered only when a ticker renders.
	 */
	public function test_stylesheet_enqueued_by_shortcode() {
		State::record_success( 10.0, time() );
		do_shortcode( '[cokama_ticker]' );

		$this->assertTrue( wp_style_is( 'cokama-tk-frontend', 'enqueued' ) );
	}
}
