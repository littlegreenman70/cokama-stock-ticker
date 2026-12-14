<?php
/**
 * Renderer markup.
 *
 * @package Cokama\StockTicker\Tests\Unit
 */

namespace Cokama\StockTicker\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;
use PHPUnit\Framework\TestCase;

/**
 * One renderer, server-side, with no script.
 */
final class RendererTest extends TestCase {

	/**
	 * Options.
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
		$this->options = array(
			Config::OPTION => array(
				'label'       => 'Cokama plc share price',
				'decimals'    => 2,
				'prefix'      => '€',
				'suffix'      => '',
				'thousands'   => true,
				'show_change' => true,
				'show_percent' => true,
				'show_updated' => true,
				'theme'       => 'clean',
				'layout'      => 'card',
				'up_colour'   => '#1a7f37',
				'down_colour' => '#b32d2e',
			),
		);

		Functions\when( 'update_option' )->alias(
			function ( $key, $value ) {
				$this->options[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'apply_filters' )->alias(
			static function ( $filter, $value ) {
				return $value;
			}
		);
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'sanitize_key' )->alias(
			static function ( $value ) {
				return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $value ) );
			}
		);
		Functions\when( 'shortcode_atts' )->alias(
			static function ( $defaults, $atts ) {
				return array_merge( (array) $defaults, (array) $atts );
			}
		);
		Functions\when( 'wp_style_is' )->justReturn( true );
		Functions\when( 'wp_enqueue_style' )->justReturn( null );
		Functions\when( 'wp_register_style' )->justReturn( null );
		Functions\when( 'wp_get_global_settings' )->justReturn( array() );
		Functions\when( 'wp_date' )->alias(
			static function ( $format, $stamp = null ) {
				return gmdate( (string) $format, null === $stamp ? time() : (int) $stamp );
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $key, $fallback = false ) {
				if ( 'time_format' === $key ) {
					return 'H:i';
				}
				return array_key_exists( $key, $this->options ) ? $this->options[ $key ] : $fallback;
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
	 * Seed a value.
	 *
	 * @param float $value    Value.
	 * @param float $previous Previous.
	 * @param bool  $stale    Stale.
	 * @return void
	 */
	private function seed( $value, $previous = null, $stale = false ) {
		$this->options[ Config::STATE ] = array(
			'value'       => $value,
			'previous'    => $previous,
			'previous_at' => 1000,
			'updated_at'  => 2000,
			'failures'    => $stale ? 3 : 0,
			'stale'       => $stale,
			'last_error'  => $stale ? 'HTTP 500' : '',
			'log'         => array(),
		);
	}

	/**
	 * The value is a data element with the raw number and formatted text.
	 */
	public function test_value_markup() {
		$this->seed( 1234.5, 1200.0 );
		$html = ( new Renderer() )->render();

		$this->assertStringContainsString( 'class="cokama-ticker', $html );
		$this->assertStringContainsString( '<data value="1234.5">', $html );
		$this->assertStringContainsString( '€1,234.50', $html );
		$this->assertStringContainsString( '<time datetime=', $html );
		$this->assertStringContainsString( 'Last updated', $html );
	}

	/**
	 * An upward change has the up arrow and a screen-reader word.
	 */
	public function test_up_change() {
		$this->seed( 110.0, 100.0 );
		$html = ( new Renderer() )->render();

		$this->assertStringContainsString( 'cokama-ticker__change--up', $html );
		$this->assertStringContainsString( '<span class="screen-reader-text">up ', $html );
		$this->assertStringContainsString( '+10.00', $html );
		$this->assertStringContainsString( '+10.00%', $html );
	}

	/**
	 * A downward change has the down arrow and the down colour.
	 */
	public function test_down_change() {
		$this->seed( 90.0, 100.0 );
		$html = ( new Renderer() )->render();

		$this->assertStringContainsString( 'cokama-ticker__change--down', $html );
		$this->assertStringContainsString( '<span class="screen-reader-text">down ', $html );
		$this->assertStringContainsString( '#b32d2e', $html );
	}

	/**
	 * No change says so in words, with "unchanged" for screen readers.
	 */
	public function test_no_change_markup() {
		$this->seed( 12.34, 12.34 );
		$html = ( new Renderer() )->render();

		$this->assertStringContainsString( 'cokama-ticker__change--same', $html );
		$this->assertStringContainsString( '<span class="screen-reader-text">unchanged </span>', $html );
		$this->assertStringContainsString( '<span aria-hidden="true">No change</span>', $html );
		$this->assertStringNotContainsString( '0.00', $html );
	}

	/**
	 * Stale values say so.
	 */
	public function test_stale_marker() {
		$this->seed( 10.0, 9.0, true );
		$html = ( new Renderer() )->render();

		$this->assertStringContainsString( 'is-stale', $html );
		$this->assertStringContainsString( 'cokama-ticker__stale', $html );
	}

	/**
	 * The shortcode overrides the theme and layout.
	 */
	public function test_shortcode_overrides() {
		$this->seed( 10.0, 9.0 );
		$html = ( new Renderer() )->shortcode(
			array(
				'theme'  => 'dark',
				'layout' => 'inline',
				'size'   => 'small',
				'align'  => 'center',
			)
		);

		$this->assertStringContainsString( 'cokama-ticker--theme-dark', $html );
		$this->assertStringContainsString( 'cokama-ticker--layout-inline', $html );
		$this->assertStringContainsString( 'cokama-ticker--size-small', $html );
		$this->assertStringContainsString( 'cokama-ticker--align-center', $html );
	}

	/**
	 * No script is printed by the renderer.
	 */
	public function test_no_script() {
		$this->seed( 10.0, 9.0 );
		$html = ( new Renderer() )->render();

		$this->assertStringNotContainsString( '<script', $html );
	}

	/**
	 * An empty value is a plain sentence, not a zero.
	 */
	public function test_empty_state() {
		$html = ( new Renderer() )->render();

		$this->assertStringContainsString( 'Waiting for the first fetch.', $html );
		$this->assertStringNotContainsString( '<data', $html );
	}
}
