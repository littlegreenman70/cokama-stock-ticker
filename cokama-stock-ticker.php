<?php
/**
 * Plugin Name: Cokama Stock Ticker
 * Plugin URI: https://cokama.com/plugins/cokama-stock-ticker/
 * Description: Show one live value, such as a share price or an exchange rate, from a CSV or JSON web address. Refreshed hourly.
 * Version: 1.2.22
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: iWorks Ireland
 * Author URI: https://cokama.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cokama-stock-ticker
 * Domain Path: /languages
 *
 * @package Cokama\StockTicker
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_TK_VERSION', '1.2.22' );
define( 'COKAMA_TK_FILE', __FILE__ );
define( 'COKAMA_TK_DIR', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_TK_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_TK_SLUG', 'cokama-stock-ticker' );
define( 'COKAMA_TK_PREFIX', 'cokama_tk_' );

$cokama_tk_autoload = COKAMA_TK_DIR . 'vendor-prefixed/autoload.php';
if ( is_readable( $cokama_tk_autoload ) ) {
	require_once $cokama_tk_autoload;
	require_once COKAMA_TK_DIR . 'src/Support/Autoload.php';
	Cokama\StockTicker\Support\Autoload::register();
} else {
	require_once COKAMA_TK_DIR . 'vendor/autoload.php';
}

register_activation_hook( __FILE__, array( 'Cokama\\StockTicker\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Cokama\\StockTicker\\Plugin', 'deactivate' ) );

add_action( 'init', array( 'Cokama\\StockTicker\\Plugin', 'boot' ), -1 );
