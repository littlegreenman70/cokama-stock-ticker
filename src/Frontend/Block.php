<?php
/**
 * The Cokama Stock Ticker block.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Frontend;

use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Vendor\Cokama\Import\Theme\Theme;

/**
 * Dynamic block, rendered on the server by the shared renderer.
 */
final class Block {

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Build the block.
	 *
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register from block.json.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) || ! file_exists( COKAMA_TK_DIR . 'block/block.json' ) ) {
			return;
		}

		register_block_type(
			COKAMA_TK_DIR . 'block',
			array( 'render_callback' => array( $this, 'render' ) )
		);
		wp_set_script_translations( 'cokama-stock-ticker-editor-script', 'cokama-stock-ticker', COKAMA_TK_DIR . 'languages' );

		$themes = array(
			array(
				'label' => __( 'Use the ticker setting', 'cokama-stock-ticker' ),
				'value' => '',
			),
		);
		foreach ( Theme::themes() as $id => $theme ) {
			$themes[] = array(
				'label' => isset( $theme['label'] ) ? (string) $theme['label'] : (string) $id,
				'value' => (string) $id,
			);
		}

		$layouts = array(
			array(
				'label' => __( 'Use the ticker setting', 'cokama-stock-ticker' ),
				'value' => '',
			),
		);
		foreach ( Config::layouts() as $id => $label ) {
			$layouts[] = array(
				'label' => (string) $label,
				'value' => (string) $id,
			);
		}

		wp_localize_script(
			'cokama-stock-ticker-editor-script',
			'cokamaTkBlock',
			array(
				'themes'  => $themes,
				'layouts' => $layouts,
			)
		);
	}

	/**
	 * Render.
	 *
	 * @param array<string,mixed> $attributes Attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$map        = array(
			'show_change'  => 'showChange',
			'show_updated' => 'showUpdated',
			'size'         => 'size',
			'align'        => 'align',
			'theme'        => 'theme',
			'layout'       => 'layout',
		);
		$overrides  = array();
		foreach ( $map as $key => $attribute ) {
			if ( isset( $attributes[ $attribute ] ) && '' !== $attributes[ $attribute ] ) {
				$overrides[ $key ] = $attributes[ $attribute ];
			}
		}

		return $this->renderer->render( $overrides );
	}
}
