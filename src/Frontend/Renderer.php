<?php
/**
 * One renderer for the shortcode, the block and the Elementor widget.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Frontend;

use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Support\Number;
use Cokama\StockTicker\Vendor\Cokama\Import\Theme\Theme;

/**
 * Server-side only: the value comes from the stored state, so page caching
 * works and no script is needed on the front end.
 */
final class Renderer {

	/**
	 * Shortcode handler.
	 *
	 * @param array<string,mixed> $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'show_change'  => '',
				'show_updated' => '',
				'size'         => '',
				'align'        => '',
				'theme'        => '',
				'layout'       => '',
			),
			$atts,
			'cokama_ticker'
		);

		return $this->render( $atts );
	}

	/**
	 * Render the ticker.
	 *
	 * @param array<string,mixed> $overrides Per-placement overrides.
	 * @return string
	 */
	public function render( array $overrides = array() ) {
		Assets::enqueue();
		$settings = Config::all();
		$state    = State::get();

		$layout = isset( $overrides['layout'] ) && '' !== $overrides['layout'] ? sanitize_key( (string) $overrides['layout'] ) : (string) $settings['layout'];
		if ( ! array_key_exists( $layout, Config::layouts() ) ) {
			$layout = 'card';
		}

		$theme = isset( $overrides['theme'] ) && '' !== $overrides['theme'] ? sanitize_key( (string) $overrides['theme'] ) : (string) $settings['theme'];
		$theme = Theme::resolve( $theme );

		$size = isset( $overrides['size'] ) ? sanitize_key( (string) $overrides['size'] ) : '';
		$size = in_array( $size, array( 'small', 'medium', 'large' ), true ) ? $size : '';

		$align = isset( $overrides['align'] ) ? sanitize_key( (string) $overrides['align'] ) : '';
		$align = in_array( $align, array( 'left', 'center', 'right' ), true ) ? $align : '';

		$show_change  = $this->flag( $overrides, 'show_change', ! empty( $settings['show_change'] ) );
		$show_updated = $this->flag( $overrides, 'show_updated', ! empty( $settings['show_updated'] ) );

		$label = (string) $settings['label'];
		$value = null === $state['value'] ? null : (float) $state['value'];

		$classes = array(
			'cokama-ticker',
			'cokama-ticker--layout-' . $layout,
			'cokama-ticker--theme-' . $theme,
		);
		if ( '' !== $size ) {
			$classes[] = 'cokama-ticker--size-' . $size;
		}
		if ( '' !== $align ) {
			$classes[] = 'cokama-ticker--align-' . $align;
		}
		if ( ! empty( $state['stale'] ) ) {
			$classes[] = 'is-stale';
		}

		$accent = Config::hex( (string) apply_filters( 'cokama_tk_accent', Config::theme_accent() ) );
		if ( '' === $accent ) {
			$accent = '#2271b1';
		}

		$html = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" style="' . esc_attr( Theme::css( $theme, $accent, '--cokama-ticker' ) ) . '">';
		if ( '' !== $label ) {
			$html .= '<p class="cokama-ticker__label">' . esc_html( $label ) . '</p>';
		}

		if ( null === $value ) {
			$html .= '<p class="cokama-ticker__value cokama-ticker__value--empty">' . esc_html__( 'Waiting for the first fetch.', 'cokama-stock-ticker' ) . '</p>';
		} else {
			$html .= '<p class="cokama-ticker__value"><data value="' . esc_attr( (string) $value ) . '">';
			$html .= esc_html( (string) $settings['prefix'] . Number::format( $value, (int) $settings['decimals'], ! empty( $settings['thousands'] ) ) . (string) $settings['suffix'] );
			$html .= '</data></p>';

			if ( $show_change ) {
				$html .= $this->change( $value, $state, $settings );
			}
		}

		if ( ! empty( $state['stale'] ) ) {
			$html .= '<p class="cokama-ticker__stale">' . esc_html__( 'This value could not be refreshed. It was last good at the time below.', 'cokama-stock-ticker' ) . '</p>';
		}

		if ( $show_updated && ! empty( $state['updated_at'] ) ) {
			$html .= '<p class="cokama-ticker__updated">' . esc_html__( 'Last updated', 'cokama-stock-ticker' ) . ' ';
			$html .= '<time datetime="' . esc_attr( (string) wp_date( 'c', (int) $state['updated_at'] ) ) . '">' . esc_html( (string) wp_date( (string) get_option( 'time_format' ), (int) $state['updated_at'] ) ) . '</time></p>';
		}

		$html .= '</div>';

		/**
		 * Filter the rendered ticker.
		 *
		 * @param string              $html     Markup.
		 * @param array<string,mixed> $settings Settings.
		 * @param array<string,mixed> $state    State.
		 */
		return (string) apply_filters( 'cokama_tk_render', $html, $settings, $state );
	}

	/**
	 * The change line with an arrow and a screen-reader word.
	 *
	 * @param float               $value    Value.
	 * @param array<string,mixed> $state    State.
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	private function change( $value, array $state, array $settings ) {
		if ( null === $state['previous'] ) {
			return '';
		}

		$change = $value - (float) $state['previous'];
		$class  = 'same';
		$word   = __( 'unchanged', 'cokama-stock-ticker' );
		$icon   = 'flat';
		if ( $change > 0.0000001 ) {
			$class = 'up';
			$word  = __( 'up', 'cokama-stock-ticker' );
			$icon  = 'up';
		} elseif ( $change < -0.0000001 ) {
			$class = 'down';
			$word  = __( 'down', 'cokama-stock-ticker' );
			$icon  = 'down';
		}

		if ( 'same' === $class ) {
			$html  = '<p class="cokama-ticker__change cokama-ticker__change--same" style="color:var(--cokama-ticker-muted)">';
			$html .= $this->icon( $icon );
			$html .= '<span class="screen-reader-text">' . esc_html( $word ) . ' </span>';
			$html .= '<span aria-hidden="true">' . esc_html__( 'No change', 'cokama-stock-ticker' ) . '</span>';
			$html .= '</p>';

			return $html;
		}

		$text = ( $change > 0 ? '+' : '' ) . Number::format( $change, (int) $settings['decimals'], ! empty( $settings['thousands'] ) );
		if ( ! empty( $settings['show_percent'] ) ) {
			$percent = Number::percent( $value, (float) $state['previous'] );
			if ( null !== $percent ) {
				$text .= ' (' . ( $percent > 0 ? '+' : '' ) . Number::format( $percent, 2, false ) . '%)';
			}
		}

		$colour = 'up' === $class ? (string) $settings['up_colour'] : (string) $settings['down_colour'];
		$colour = Config::hex( $colour );
		if ( '' === $colour ) {
			$colour = 'down' === $class ? '#b32d2e' : '#1a7f37';
		}

		$html  = '<p class="cokama-ticker__change cokama-ticker__change--' . esc_attr( $class ) . '" style="color:' . esc_attr( $colour ) . '">';
		$html .= $this->icon( $icon );
		$html .= '<span class="screen-reader-text">' . esc_html( $word ) . ' </span>';
		$html .= '<span aria-hidden="true">' . esc_html( $text ) . '</span>';
		$html .= '</p>';

		return $html;
	}

	/**
	 * Inline SVG arrows. No icon font, no request.
	 *
	 * @param string $direction up, down or flat.
	 * @return string
	 */
	private function icon( $direction ) {
		if ( 'up' === $direction ) {
			return '<svg class="cokama-ticker__arrow" width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M8 2l5 6H9v6H7V8H3z" fill="currentColor"/></svg>';
		}
		if ( 'down' === $direction ) {
			return '<svg class="cokama-ticker__arrow" width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M8 14l-5-6h4V2h2v6h4z" fill="currentColor"/></svg>';
		}

		return '<svg class="cokama-ticker__arrow" width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 7h10v2H3z" fill="currentColor"/></svg>';
	}

	/**
	 * Read a shortcode boolean, falling back to the setting.
	 *
	 * @param array<string,mixed> $overrides Overrides.
	 * @param string              $key       Key.
	 * @param bool                $fallback  Setting.
	 * @return bool
	 */
	private function flag( array $overrides, $key, $fallback ) {
		if ( ! isset( $overrides[ $key ] ) || '' === $overrides[ $key ] ) {
			return $fallback;
		}

		$value = strtolower( (string) $overrides[ $key ] );

		return in_array( $value, array( '1', 'yes', 'true', 'on' ), true );
	}
}
