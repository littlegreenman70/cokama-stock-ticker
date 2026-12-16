<?php
/**
 * Plugin bootstrap.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker;

use Cokama\StockTicker\Vendor\Cokama\Import\Support\Strings;
use Cokama\StockTicker\Admin\Admin;
use Cokama\StockTicker\Cli\Commands;
use Cokama\StockTicker\Cron\Scheduler;
use Cokama\StockTicker\Elementor\Elementor;
use Cokama\StockTicker\Frontend\Assets;
use Cokama\StockTicker\Frontend\Block;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Vendor\Cokama\Core\Core;

/**
 * Wires the plugin together once WordPress is loaded.
 */
final class Plugin {

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Shared core.
	 *
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * Renderer.
	 *
	 * @var Renderer|null
	 */
	private $renderer = null;

	/**
	 * Boot once.
	 *
	 * @return void
	 */
	public static function boot() {
		Strings::set_text_domain( 'cokama-stock-ticker' );
		self::instance();
	}

	/**
	 * Instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->start();
		}

		return self::$instance;
	}

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	private function start() {
		$this->core = Core::boot(
			array(
				'plugin_file' => COKAMA_TK_FILE,
				'slug'        => COKAMA_TK_SLUG,
				'prefix'      => 'cokama_tk',
				'name'        => __( 'Cokama Stock Ticker', 'cokama-stock-ticker' ),
				'version'     => COKAMA_TK_VERSION,
				'text_domain' => 'cokama-stock-ticker',
				'capability'  => Config::capability(),
				'description' => __( 'One live value, from a CSV or JSON feed, refreshed hourly.', 'cokama-stock-ticker' ),
				'tagline'     => __( 'One number, kept current.', 'cokama-stock-ticker' ),
				'wporg_url'   => 'https://wordpress.org/plugins/cokama-stock-ticker/',
				'icon'        => 'dashicons-chart-line',
			)
		);

		$this->renderer = new Renderer();

		$assets = new Assets();
		$assets->register();

		( new Scheduler() )->hooks();
		( new Block( $this->renderer ) )->hooks();
		( new Elementor() )->hooks();

		add_shortcode( 'cokama_ticker', array( $this->renderer, 'shortcode' ) );

		if ( is_admin() ) {
			( new Admin( $this->core, $this->renderer ) )->hooks();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			Commands::register();
		}
	}

	/**
	 * The shared core instance, for the admin screen.
	 *
	 * @return Core
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * Activation: schedule the hourly refresh.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( ! wp_next_scheduled( Config::CRON ) ) {
			wp_schedule_event( time() + 60, 'hourly', Config::CRON );
		}
	}

	/**
	 * Deactivation: unschedule.
	 *
	 * @return void
	 */
	public static function deactivate() {
		Scheduler::unschedule();
	}
}
