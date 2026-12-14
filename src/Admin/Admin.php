<?php
/**
 * The Cokama Tools > Stock Ticker screen.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Admin;

use Cokama\StockTicker\Cron\Refresher;
use Cokama\StockTicker\Frontend\Renderer;
use Cokama\StockTicker\Source\Fetcher;
use Cokama\StockTicker\Source\Parser;
use Cokama\StockTicker\Storage\State;
use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Support\Crypto;
use Cokama\StockTicker\Support\Number;
use Cokama\StockTicker\Vendor\Cokama\Core\Core;
use Cokama\StockTicker\Vendor\Cokama\Import\Theme\Theme;

/**
 * One screen: the source form, Test now, Refresh now and the fetch log.
 */
final class Admin {

	/**
	 * Shared core.
	 *
	 * @var Core
	 */
	private $core;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Build the admin.
	 *
	 * @param Core     $core     Core.
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Core $core, Renderer $renderer ) {
		$this->core     = $core;
		$this->renderer = $renderer;
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_cokama_tk_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_cokama_tk_refresh', array( $this, 'handle_refresh' ) );
		add_action( 'wp_ajax_cokama_tk_fields', array( $this, 'handle_fields' ) );
		add_action( 'wp_ajax_cokama_tk_dismiss_pro', array( $this, 'handle_dismiss_pro' ) );
		add_action( 'admin_notices', array( $this, 'stale_notice' ) );
	}

	/**
	 * Submenu under Cokama Tools.
	 *
	 * @return void
	 */
	public function menu() {
		$this->core->menu()->add_submenu(
			__( 'Cokama Stock Ticker', 'cokama-stock-ticker' ),
			__( 'Stock Ticker', 'cokama-stock-ticker' ),
			COKAMA_TK_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Callback from another plugin that takes over this admin screen.
	 *
	 * Cokama Stock Ticker Pro returns a callable here so the free form, its
	 * preview and its admin assets step aside while the Pro screen renders.
	 *
	 * @return callable|null
	 */
	private function screen_callback() {
		$callback = apply_filters( 'cokama_tk_admin_screen_callback', null );

		return is_callable( $callback ) ? $callback : null;
	}

	/**
	 * Screen assets.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( ! $this->core->is_our_screen( $hook ) ) {
			return;
		}
		if ( null !== $this->screen_callback() ) {
			return;
		}

		wp_enqueue_style( 'cokama-tk-admin', COKAMA_TK_URL . 'assets/css/admin.css', array(), COKAMA_TK_VERSION );
		wp_enqueue_script( 'cokama-tk-admin', COKAMA_TK_URL . 'assets/js/admin.js', array(), COKAMA_TK_VERSION, true );
		wp_localize_script(
			'cokama-tk-admin',
			'cokamaTkAdmin',
			array(
				'ajax'  => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce' => wp_create_nonce( 'cokama_tk_fields' ),
				'i18n'  => array(
					'found'  => __( 'Numeric fields found. Choose one below.', 'cokama-stock-ticker' ),
					'none'   => __( 'No numeric fields were found. Check the address and the format.', 'cokama-stock-ticker' ),
					'failed' => __( 'That request did not work. Try again.', 'cokama-stock-ticker' ),
					'busy'   => __( 'Looking…', 'cokama-stock-ticker' ),
				),
			)
		);
	}

	/**
	 * Admin notice when the value is stale.
	 *
	 * @return void
	 */
	public function stale_notice() {
		if ( ! current_user_can( Config::capability() ) ) {
			return;
		}
		$state = State::get();
		if ( empty( $state['stale'] ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Cokama Stock Ticker: the feed is failing, so the last good value is being shown and marked stale.', 'cokama-stock-ticker' );
		echo ' <a href="' . esc_url( admin_url( 'admin.php?page=' . COKAMA_TK_SLUG ) ) . '">' . esc_html__( 'Open the ticker', 'cokama-stock-ticker' ) . '</a>';
		echo '</p></div>';
	}

	/**
	 * The screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage the ticker.', 'cokama-stock-ticker' ) );
		}
		$callback = $this->screen_callback();
		if ( null !== $callback ) {
			call_user_func( $callback );
			return;
		}

		$settings   = Config::all();
		$state      = State::get();
		$header     = get_option( Config::HEADER, array() );
		$has_header = is_array( $header ) && ! empty( $header['name'] ) && ! empty( $header['value'] );
		$test       = get_option( 'cokama_tk_last_test', array() );
		$notice     = (string) get_transient( 'cokama_tk_notice_' . get_current_user_id() );
		delete_transient( 'cokama_tk_notice_' . get_current_user_id() );

		echo '<div class="wrap cokama-tk-wrap">';
		echo '<h1>' . esc_html__( 'Cokama Stock Ticker', 'cokama-stock-ticker' ) . '</h1>';

		if ( 'saved' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'cokama-stock-ticker' ) . '</p></div>';
		}
		if ( 'tested' === $notice ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Tested. Stored data has not changed.', 'cokama-stock-ticker' ) . '</p></div>';
		}

		echo '<div class="cokama-tk-admin__cols">';
		echo '<div class="cokama-tk-admin__main">';
		$this->form( $settings, $has_header );
		$this->preview();
		$this->test_panel( $test );
		echo '</div>';
		echo '<aside class="cokama-tk-admin__side">';
		$this->status( $state );
		$this->log( $state );
		$this->pro_line();
		echo '</aside>';
		echo '</div>';

		echo '<p class="cokama-tk-market">' . esc_html__( 'Share prices and other market data usually come with the data provider\'s terms (delays, attribution, display rules, fees). Meeting those terms is your responsibility. Cokama Stock Ticker only shows the value you point it at.', 'cokama-stock-ticker' ) . '</p>';
		echo '</div>';
	}

	/**
	 * The source form.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @param bool                $has_header Saved header present.
	 * @return void
	 */
	private function form( array $settings, $has_header ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cokama-tk-form">';
		wp_nonce_field( 'cokama_tk_save' );
		echo '<input type="hidden" name="action" value="cokama_tk_save" />';

		echo '<h2>' . esc_html__( 'The value', 'cokama-stock-ticker' ) . '</h2>';
		$this->field( 'label', __( 'Label', 'cokama-stock-ticker' ), $settings['label'], 'text', __( 'For example: Cokama plc share price', 'cokama-stock-ticker' ) );
		$this->field( 'url', __( 'Web address', 'cokama-stock-ticker' ), $settings['url'], 'url', __( 'https:// only. The address of the CSV or JSON feed.', 'cokama-stock-ticker' ) );

		echo '<p class="cokama-tk-row"><label for="cokama-tk-format">' . esc_html__( 'Format', 'cokama-stock-ticker' ) . '</label> <select id="cokama-tk-format" name="format">';
		foreach ( array(
			'json' => __( 'JSON', 'cokama-stock-ticker' ),
			'csv'  => __( 'CSV', 'cokama-stock-ticker' ),
		) as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . ( $settings['format'] === $id ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		echo '<div data-format="json">';
		$this->field( 'json_path', __( 'JSON field path', 'cokama-stock-ticker' ), $settings['json_path'], 'text', __( 'For example quote.price or data.0.close', 'cokama-stock-ticker' ) );
		echo '<p><button type="button" class="button" id="cokama-tk-find">' . esc_html__( 'Find fields', 'cokama-stock-ticker' ) . '</button></p>';
		echo '<div id="cokama-tk-fields" aria-live="polite"></div>';
		echo '</div>';

		echo '<div data-format="csv" hidden>';
		$this->field( 'csv_column', __( 'Column number', 'cokama-stock-ticker' ), (string) ( (int) $settings['csv_column'] + 1 ), 'number', __( 'The first column is 1.', 'cokama-stock-ticker' ) );
		echo '<p class="cokama-tk-row"><label for="cokama-tk-csv-header">' . esc_html__( 'First row is a header', 'cokama-stock-ticker' ) . '</label> <input type="checkbox" id="cokama-tk-csv-header" name="csv_has_header" value="1"' . ( ! empty( $settings['csv_has_header'] ) ? ' checked' : '' ) . ' /></p>';
		echo '<p class="cokama-tk-row"><label for="cokama-tk-csv-mode">' . esc_html__( 'Which row', 'cokama-stock-ticker' ) . '</label> <select id="cokama-tk-csv-mode" name="csv_row_mode">';
		foreach ( array(
			'first' => __( 'First row', 'cokama-stock-ticker' ),
			'last'  => __( 'Last row', 'cokama-stock-ticker' ),
			'match' => __( 'A row I match', 'cokama-stock-ticker' ),
		) as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . ( $settings['csv_row_mode'] === $id ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
		$this->field( 'csv_match_column', __( 'Match column number', 'cokama-stock-ticker' ), (string) ( (int) $settings['csv_match_column'] + 1 ), 'number', __( 'For example 1 for a Symbol column.', 'cokama-stock-ticker' ) );
		$this->field( 'csv_match_value', __( 'Match value', 'cokama-stock-ticker' ), $settings['csv_match_value'], 'text', __( 'For example CRH', 'cokama-stock-ticker' ) );
		echo '</div>';

		echo '<h2>' . esc_html__( 'Optional request header', 'cokama-stock-ticker' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Only for feeds that need an API key. Stored encrypted with your WordPress salts. Never shown again and never logged.', 'cokama-stock-ticker' ) . '</p>';
		$this->field( 'header_name', __( 'Header name', 'cokama-stock-ticker' ), (string) $settings['header_name'], 'text', __( 'For example X-Api-Key', 'cokama-stock-ticker' ) );
		echo '<p class="cokama-tk-row"><label for="cokama-tk-header-value">' . esc_html__( 'Header value', 'cokama-stock-ticker' ) . '</label> <input type="password" id="cokama-tk-header-value" name="header_value" value="" autocomplete="new-password" /></p>';
		if ( $has_header ) {
			echo '<p class="cokama-tk-row"><label>' . esc_html__( 'A key is saved.', 'cokama-stock-ticker' ) . '</label> <label><input type="checkbox" name="remove_header" value="1" /> ' . esc_html__( 'Remove saved key', 'cokama-stock-ticker' ) . '</label></p>';
		}

		echo '<h2>' . esc_html__( 'Number and change', 'cokama-stock-ticker' ) . '</h2>';
		$this->field( 'decimals', __( 'Decimals', 'cokama-stock-ticker' ), (string) $settings['decimals'], 'number', '' );
		$this->field( 'prefix', __( 'Prefix', 'cokama-stock-ticker' ), $settings['prefix'], 'text', __( 'For example € or $', 'cokama-stock-ticker' ) );
		$this->field( 'suffix', __( 'Suffix', 'cokama-stock-ticker' ), $settings['suffix'], 'text', __( 'For example p or %', 'cokama-stock-ticker' ) );
		echo '<p class="cokama-tk-row"><label for="cokama-tk-thousands">' . esc_html__( 'Thousands separator', 'cokama-stock-ticker' ) . '</label> <input type="checkbox" id="cokama-tk-thousands" name="thousands" value="1"' . ( ! empty( $settings['thousands'] ) ? ' checked' : '' ) . ' /></p>';
		echo '<p class="cokama-tk-row"><label for="cokama-tk-show-change">' . esc_html__( 'Show change', 'cokama-stock-ticker' ) . '</label> <input type="checkbox" id="cokama-tk-show-change" name="show_change" value="1"' . ( ! empty( $settings['show_change'] ) ? ' checked' : '' ) . ' /> ';
		echo '<label><input type="checkbox" name="show_percent" value="1"' . ( ! empty( $settings['show_percent'] ) ? ' checked' : '' ) . ' /> ' . esc_html__( 'Also show the percentage', 'cokama-stock-ticker' ) . '</label></p>';
		echo '<p class="cokama-tk-row"><label for="cokama-tk-show-updated">' . esc_html__( 'Show last updated', 'cokama-stock-ticker' ) . '</label> <input type="checkbox" id="cokama-tk-show-updated" name="show_updated" value="1"' . ( ! empty( $settings['show_updated'] ) ? ' checked' : '' ) . ' /></p>';

		echo '<p class="cokama-tk-row"><label for="cokama-tk-up">' . esc_html__( 'Up colour', 'cokama-stock-ticker' ) . '</label> <input type="color" id="cokama-tk-up" name="up_colour" value="' . esc_attr( (string) $settings['up_colour'] ) . '" /> ';
		echo '<label for="cokama-tk-down">' . esc_html__( 'Down colour', 'cokama-stock-ticker' ) . '</label> <input type="color" id="cokama-tk-down" name="down_colour" value="' . esc_attr( (string) $settings['down_colour'] ) . '" /></p>';

		echo '<h2>' . esc_html__( 'Look', 'cokama-stock-ticker' ) . '</h2>';
		echo '<div class="cokama-tk-themes">';
		foreach ( Theme::themes() as $id => $theme ) {
			echo '<label class="cokama-tk-theme"><input type="radio" name="theme" value="' . esc_attr( (string) $id ) . '"' . ( $settings['theme'] === $id ? ' checked' : '' ) . ' /> ';
			echo '<span class="cokama-tk-theme__dot" style="background:' . esc_attr( isset( $theme['dot'] ) ? (string) $theme['dot'] : '#fff' ) . '"></span> ' . esc_html( isset( $theme['label'] ) ? (string) $theme['label'] : (string) $id ) . '</label>';
		}
		echo '</div>';

		echo '<p class="cokama-tk-row"><label for="cokama-tk-layout">' . esc_html__( 'Layout', 'cokama-stock-ticker' ) . '</label> <select id="cokama-tk-layout" name="layout">';
		foreach ( Config::layouts() as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . ( $settings['layout'] === $id ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		echo '<p class="cokama-tk-row"><label for="cokama-tk-remove">' . esc_html__( 'Remove all data on uninstall', 'cokama-stock-ticker' ) . '</label> <input type="checkbox" id="cokama-tk-remove" name="remove_on_uninstall" value="1"' . ( ! empty( $settings['remove_on_uninstall'] ) ? ' checked' : '' ) . ' /></p>';

		echo '<p class="cokama-tk-actions">';
		submit_button( __( 'Save', 'cokama-stock-ticker' ), 'primary', 'submit', false );
		echo ' <button type="submit" class="button" name="test" value="1">' . esc_html__( 'Test now', 'cokama-stock-ticker' ) . '</button>';
		echo '</p>';
		echo '</form>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cokama-tk-refresh">';
		wp_nonce_field( 'cokama_tk_refresh' );
		echo '<input type="hidden" name="action" value="cokama_tk_refresh" />';
		submit_button( __( 'Refresh now', 'cokama-stock-ticker' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * One text/number/url field.
	 *
	 * @param string $name  Name.
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 * @param string $type  Input type.
	 * @param string $help  Help.
	 * @return void
	 */
	private function field( $name, $label, $value, $type, $help ) {
		$id = 'cokama-tk-' . str_replace( '_', '-', $name );
		echo '<p class="cokama-tk-row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label> ';
		echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text" />';
		if ( '' !== $help ) {
			echo '<span class="description">' . esc_html( $help ) . '</span>';
		}
		echo '</p>';
	}

	/**
	 * Live preview of the current render.
	 *
	 * @return void
	 */
	private function preview() {
		echo '<h2>' . esc_html__( 'Preview', 'cokama-stock-ticker' ) . '</h2>';
		echo '<div class="cokama-tk-preview">' . wp_kses_post( $this->renderer->render() ) . '</div>';
	}

	/**
	 * Result of the last Test now.
	 *
	 * @param mixed $test Test result.
	 * @return void
	 */
	private function test_panel( $test ) {
		if ( ! is_array( $test ) || ! isset( $test['ok'] ) ) {
			return;
		}

		echo '<h2>' . esc_html__( 'Last test', 'cokama-stock-ticker' ) . '</h2>';
		echo '<div class="cokama-tk-test">';
		if ( ! empty( $test['ok'] ) ) {
			echo '<p class="cokama-tk-test__value">' . esc_html__( 'Value', 'cokama-stock-ticker' ) . ': <strong>' . esc_html( Number::format( (float) $test['value'], (int) Config::get( 'decimals', 2 ), ! empty( Config::get( 'thousands', true ) ) ) ) . '</strong></p>';
			echo '<p class="cokama-tk-test__snippet"><code>' . esc_html( (string) $test['snippet'] ) . '</code></p>';
		} else {
			echo '<p class="cokama-tk-test__error">' . esc_html( (string) $test['error'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Status: value, cron health, stale.
	 *
	 * @param array<string,mixed> $state State.
	 * @return void
	 */
	private function status( array $state ) {
		echo '<h2>' . esc_html__( 'Status', 'cokama-stock-ticker' ) . '</h2>';
		echo '<ul class="cokama-tk-status">';
		if ( ! empty( $state['stale'] ) ) {
			echo '<li class="is-stale">' . esc_html__( 'Stale: three fetches failed in a row. The last good value is still shown.', 'cokama-stock-ticker' ) . '</li>';
		}
		if ( null !== $state['updated_at'] && $state['updated_at'] > 0 ) {
			echo '<li>' . esc_html__( 'Last good fetch', 'cokama-stock-ticker' ) . ': ' . esc_html( (string) wp_date( 'j M Y, H:i', (int) $state['updated_at'] ) ) . '</li>';
		} else {
			echo '<li>' . esc_html__( 'No successful fetch yet.', 'cokama-stock-ticker' ) . '</li>';
		}
		echo '<li>' . esc_html( $this->cron_line() ) . '</li>';
		if ( ! empty( $state['last_error'] ) ) {
			echo '<li>' . esc_html__( 'Last error', 'cokama-stock-ticker' ) . ': ' . esc_html( (string) $state['last_error'] ) . '</li>';
		}
		echo '</ul>';

		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			echo '<p class="cokama-tk-cron-help">' . esc_html__( 'WP-Cron is off. Add this line to your host\'s cron:', 'cokama-stock-ticker' ) . '</p>';
			echo '<code class="cokama-tk-cron">' . esc_html( '0 * * * * wget -q -O - ' . site_url( 'wp-cron.php?doing_wp_cron' ) ) . '</code>';
		}
	}

	/**
	 * Plain-English cron state.
	 *
	 * @return string
	 */
	private function cron_line() {
		$next = wp_next_scheduled( Config::CRON );
		if ( false === $next ) {
			return __( 'The hourly refresh is not scheduled. Save or reactivate the plugin.', 'cokama-stock-ticker' );
		}

		return sprintf(
			/* translators: %s: time. */
			__( 'Refreshes hourly through WP-Cron. Next run: %s.', 'cokama-stock-ticker' ),
			(string) wp_date( 'j M Y, H:i', (int) $next )
		);
	}

	/**
	 * Fetch log.
	 *
	 * @param array<string,mixed> $state State.
	 * @return void
	 */
	private function log( array $state ) {
		echo '<h2>' . esc_html__( 'Recent fetches', 'cokama-stock-ticker' ) . '</h2>';
		$log = is_array( $state['log'] ) ? array_reverse( $state['log'] ) : array();
		if ( empty( $log ) ) {
			echo '<p>' . esc_html__( 'No fetches yet.', 'cokama-stock-ticker' ) . '</p>';

			return;
		}

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Time', 'cokama-stock-ticker' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Result', 'cokama-stock-ticker' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Value', 'cokama-stock-ticker' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $log as $entry ) {
			echo '<tr>';
			echo '<td>' . esc_html( (string) wp_date( 'j M, H:i', (int) $entry['time'] ) ) . '</td>';
			echo '<td>' . ( 'ok' === $entry['result'] ? esc_html__( 'OK', 'cokama-stock-ticker' ) : esc_html( (string) $entry['error'] ) ) . '</td>';
			echo '<td>' . ( null === $entry['value'] ? '&mdash;' : esc_html( Number::format( (float) $entry['value'], 2, false ) ) ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * One plain Pro line, dismissible.
	 *
	 * @return void
	 */
	private function pro_line() {
		$user = get_current_user_id();
		if ( get_user_meta( $user, 'cokama_tk_pro_dismissed', true ) ) {
			return;
		}

		echo '<p class="cokama-tk-pro">';
		echo esc_html__( 'Want several prices, minute-by-minute updates and a scrolling ticker?', 'cokama-stock-ticker' );
		echo ' <a href="' . esc_url( 'https://cokama.com/tools/cokama-stock-ticker/?utm_source=wp-plugin&utm_medium=link&utm_campaign=tk-free' ) . '">' . esc_html__( 'Cokama All Access: every Cokama Pro plugin, $10/year + VAT, 30-day money-back', 'cokama-stock-ticker' ) . '</a>';
		echo ' <button type="button" class="button-link" data-cokama-tk-dismiss>' . esc_html__( 'Dismiss', 'cokama-stock-ticker' ) . '</button>';
		echo '</p>';
	}

	/**
	 * Save the form, or run a test.
	 *
	 * @return void
	 */
	public function handle_save() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'cokama-stock-ticker' ), 403 );
		}
		check_admin_referer( 'cokama_tk_save' );

		$settings = Config::all();
		$post     = wp_unslash( $_POST );

		$settings['label']               = isset( $post['label'] ) ? sanitize_text_field( (string) $post['label'] ) : '';
		$settings['url']                 = isset( $post['url'] ) ? esc_url_raw( (string) $post['url'] ) : '';
		$settings['format']              = isset( $post['format'] ) && 'csv' === $post['format'] ? 'csv' : 'json';
		$settings['json_path']           = isset( $post['json_path'] ) ? sanitize_text_field( (string) $post['json_path'] ) : '';
		$settings['csv_column']          = isset( $post['csv_column'] ) ? max( 0, (int) $post['csv_column'] - 1 ) : 1;
		$settings['csv_has_header']      = ! empty( $post['csv_has_header'] );
		$settings['csv_row_mode']        = isset( $post['csv_row_mode'] ) && in_array( $post['csv_row_mode'], array( 'first', 'last', 'match' ), true ) ? (string) $post['csv_row_mode'] : 'first';
		$settings['csv_match_column']    = isset( $post['csv_match_column'] ) ? max( 0, (int) $post['csv_match_column'] - 1 ) : 0;
		$settings['csv_match_value']     = isset( $post['csv_match_value'] ) ? sanitize_text_field( (string) $post['csv_match_value'] ) : '';
		$settings['decimals']            = isset( $post['decimals'] ) ? max( 0, min( 6, (int) $post['decimals'] ) ) : 2;
		$settings['prefix']              = isset( $post['prefix'] ) ? sanitize_text_field( (string) $post['prefix'] ) : '';
		$settings['suffix']              = isset( $post['suffix'] ) ? sanitize_text_field( (string) $post['suffix'] ) : '';
		$settings['thousands']           = ! empty( $post['thousands'] );
		$settings['show_change']         = ! empty( $post['show_change'] );
		$settings['show_percent']        = ! empty( $post['show_percent'] );
		$settings['show_updated']        = ! empty( $post['show_updated'] );
		$settings['up_colour']           = Config::hex( isset( $post['up_colour'] ) ? (string) $post['up_colour'] : '' );
		$settings['down_colour']         = Config::hex( isset( $post['down_colour'] ) ? (string) $post['down_colour'] : '' );
		$settings['theme']               = isset( $post['theme'] ) ? sanitize_key( (string) $post['theme'] ) : 'clean';
		$settings['layout']              = isset( $post['layout'] ) && array_key_exists( (string) $post['layout'], Config::layouts() ) ? (string) $post['layout'] : 'card';
		$settings['remove_on_uninstall'] = ! empty( $post['remove_on_uninstall'] );
		$settings['header_name']         = isset( $post['header_name'] ) ? preg_replace( '/[^A-Za-z0-9-]/', '', (string) $post['header_name'] ) : '';

		if ( '' === $settings['up_colour'] ) {
			$settings['up_colour'] = '#1a7f37';
		}
		if ( '' === $settings['down_colour'] ) {
			$settings['down_colour'] = '#b32d2e';
		}
		if ( ! array_key_exists( $settings['theme'], Theme::themes() ) ) {
			$settings['theme'] = 'clean';
		}

		update_option( Config::OPTION, $settings, false );

		$stored = get_option( Config::HEADER, array() );
		$stored = is_array( $stored ) ? $stored : array();

		if ( ! empty( $post['remove_header'] ) ) {
			delete_option( Config::HEADER );
		} elseif ( '' !== (string) $settings['header_name'] && isset( $post['header_value'] ) && '' !== (string) $post['header_value'] ) {
			$value = (string) $post['header_value'];
			update_option(
				Config::HEADER,
				array(
					'name'  => (string) $settings['header_name'],
					'value' => Crypto::encrypt( $value ),
				),
				false
			);
		} elseif ( isset( $stored['name'] ) && (string) $stored['name'] !== (string) $settings['header_name'] ) {
			delete_option( Config::HEADER );
		}

		$flag = 'saved';
		if ( ! empty( $post['test'] ) ) {
			( new Refresher() )->run( true );
			$flag = 'tested';
		}

		set_transient( 'cokama_tk_notice_' . get_current_user_id(), $flag, 30 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . COKAMA_TK_SLUG ) );
		exit;
	}

	/**
	 * Refresh now.
	 *
	 * @return void
	 */
	public function handle_refresh() {
		$this->guard( 'cokama_tk_refresh' );
		( new Refresher() )->run( false );
		set_transient( 'cokama_tk_notice_' . get_current_user_id(), 'saved', 30 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . COKAMA_TK_SLUG ) );
		exit;
	}

	/**
	 * Find fields for the JSON picker.
	 *
	 * @return void
	 */
	public function handle_fields() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do that.', 'cokama-stock-ticker' ) ), 403 );
		}
		check_ajax_referer( 'cokama_tk_fields', 'nonce' );

		$url     = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['url'] ) ) : '';
		$fetched = ( new Fetcher() )->body( $url );
		if ( ! $fetched['ok'] ) {
			wp_send_json_error( array( 'message' => $fetched['error'] ) );
		}

		$fields = ( new Parser() )->json_fields( $fetched['body'] );
		wp_send_json_success( array( 'fields' => array_keys( $fields ) ) );
	}

	/**
	 * Remember that the one Pro line was dismissed.
	 *
	 * @return void
	 */
	public function handle_dismiss_pro() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do that.', 'cokama-stock-ticker' ) ), 403 );
		}
		check_ajax_referer( 'cokama_tk_fields', 'nonce' );
		update_user_meta( get_current_user_id(), 'cokama_tk_pro_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * Capability and nonce.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private function guard( $action ) {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'cokama-stock-ticker' ), 403 );
		}
		check_admin_referer( $action );
	}
}
