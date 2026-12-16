<?php
/**
 * Front-end and editor assets, only on screens that need them.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Frontend;

/**
 * Registers one small stylesheet. The free plugin ships no front-end script.
 */
final class Assets {

	/**
	 * Style handle.
	 *
	 * @var string
	 */
	const STYLE = 'cokama-tk-frontend';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'front' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor' ) );
	}

	/**
	 * Front end: only when a ticker is on the page.
	 *
	 * @return void
	 */
	public function front() {
		wp_register_style( self::STYLE, COKAMA_TK_URL . 'assets/css/frontend.css', array(), COKAMA_TK_VERSION );
	}

	/**
	 * Block editor preview needs the same look.
	 *
	 * @return void
	 */
	public function editor() {
		wp_enqueue_style( self::STYLE, COKAMA_TK_URL . 'assets/css/frontend.css', array(), COKAMA_TK_VERSION );
	}

	/**
	 * Load the stylesheet for a rendered ticker.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			wp_register_style( self::STYLE, COKAMA_TK_URL . 'assets/css/frontend.css', array(), COKAMA_TK_VERSION );
		}
		wp_enqueue_style( self::STYLE );
	}
}
