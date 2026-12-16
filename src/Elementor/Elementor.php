<?php
/**
 * Elementor integration.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Elementor;

/**
 * Registers the widget only when Elementor is loaded.
 */
final class Elementor {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'elementor/widgets/register', array( $this, 'register' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
	}

	/**
	 * Add a Cokama category.
	 *
	 * @param object $manager Elementor categories manager.
	 * @return void
	 */
	public function category( $manager ) {
		if ( is_object( $manager ) && method_exists( $manager, 'add_category' ) ) {
			$manager->add_category(
				'cokama',
				array(
					'title' => __( 'Cokama', 'cokama-stock-ticker' ),
					'icon'  => 'fa fa-chart-line',
				)
			);
		}
	}

	/**
	 * Register the widget.
	 *
	 * @param object $widgets Elementor widgets manager.
	 * @return void
	 */
	public function register( $widgets ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets ) || ! method_exists( $widgets, 'register' ) ) {
			return;
		}

		$widgets->register( new Widget() );
	}
}
