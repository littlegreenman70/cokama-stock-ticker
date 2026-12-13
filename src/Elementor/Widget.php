<?php
/**
 * The Cokama Stock Ticker Elementor widget. Display only.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Elementor;

use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Vendor\Cokama\Import\Theme\Theme;

/**
 * Same options as the shortcode.
 */
final class Widget extends \Elementor\Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'cokama-ticker';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cokama Stock Ticker', 'cokama-stock-ticker' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-number-field';
	}

	/**
	 * Category.
	 *
	 * @return array<int,string>
	 */
	public function get_categories() {
		return array( 'cokama' );
	}

	/**
	 * Keywords.
	 *
	 * @return array<int,string>
	 */
	public function get_keywords() {
		return array( 'ticker', 'price', 'stock', 'cokama', 'value' );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'cokama_tk_display',
			array( 'label' => __( 'Display', 'cokama-stock-ticker' ) )
		);

		$themes = array( '' => __( 'Use the ticker setting', 'cokama-stock-ticker' ) );
		foreach ( Theme::themes() as $id => $theme ) {
			$themes[ (string) $id ] = isset( $theme['label'] ) ? (string) $theme['label'] : (string) $id;
		}

		$this->add_control(
			'cokama_tk_theme',
			array(
				'label'   => __( 'Theme', 'cokama-stock-ticker' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $themes,
				'default' => '',
			)
		);

		$layouts = array( '' => __( 'Use the ticker setting', 'cokama-stock-ticker' ) );
		foreach ( Config::layouts() as $id => $label ) {
			$layouts[ (string) $id ] = (string) $label;
		}

		$this->add_control(
			'cokama_tk_layout',
			array(
				'label'   => __( 'Layout', 'cokama-stock-ticker' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $layouts,
				'default' => '',
			)
		);

		$this->add_control(
			'cokama_tk_size',
			array(
				'label'   => __( 'Size', 'cokama-stock-ticker' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''       => __( 'Normal', 'cokama-stock-ticker' ),
					'small'  => __( 'Small', 'cokama-stock-ticker' ),
					'medium' => __( 'Medium', 'cokama-stock-ticker' ),
					'large'  => __( 'Large', 'cokama-stock-ticker' ),
				),
				'default' => '',
			)
		);

		$this->add_control(
			'cokama_tk_align',
			array(
				'label'   => __( 'Alignment', 'cokama-stock-ticker' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''       => __( 'Use the theme', 'cokama-stock-ticker' ),
					'left'   => __( 'Left', 'cokama-stock-ticker' ),
					'center' => __( 'Centre', 'cokama-stock-ticker' ),
					'right'  => __( 'Right', 'cokama-stock-ticker' ),
				),
				'default' => '',
			)
		);

		$this->add_control(
			'cokama_tk_change',
			array(
				'label'   => __( 'Change', 'cokama-stock-ticker' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''  => __( 'Use the ticker setting', 'cokama-stock-ticker' ),
					'1' => __( 'Show', 'cokama-stock-ticker' ),
					'0' => __( 'Hide', 'cokama-stock-ticker' ),
				),
				'default' => '',
			)
		);

		$this->add_control(
			'cokama_tk_updated',
			array(
				'label'   => __( 'Last updated', 'cokama-stock-ticker' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''  => __( 'Use the ticker setting', 'cokama-stock-ticker' ),
					'1' => __( 'Show', 'cokama-stock-ticker' ),
					'0' => __( 'Hide', 'cokama-stock-ticker' ),
				),
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$map      = array(
			'theme'        => 'cokama_tk_theme',
			'layout'       => 'cokama_tk_layout',
			'size'         => 'cokama_tk_size',
			'align'        => 'cokama_tk_align',
			'show_change'  => 'cokama_tk_change',
			'show_updated' => 'cokama_tk_updated',
		);

		$overrides = array();
		foreach ( $map as $key => $control ) {
			if ( isset( $settings[ $control ] ) && '' !== $settings[ $control ] ) {
				$overrides[ $key ] = (string) $settings[ $control ];
			}
		}

		echo wp_kses_post( ( new Renderer() )->render( $overrides ) );
	}
}
