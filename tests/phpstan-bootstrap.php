<?php
/**
 * PHPStan bootstrap: the plugin's constants and the prefixed engine autoloader.
 *
 * @package Cokama\StockTicker
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/wordpress-stub/' );
define( 'COKAMA_TK_VERSION', '1.2.22' );
define( 'COKAMA_TK_FILE', dirname( __DIR__ ) . '/cokama-stock-ticker.php' );
define( 'COKAMA_TK_DIR', dirname( __DIR__ ) . '/' );
define( 'COKAMA_TK_URL', 'https://example.test/wp-content/plugins/cokama-stock-ticker/' );
define( 'COKAMA_TK_SLUG', 'cokama-stock-ticker' );
define( 'COKAMA_TK_PREFIX', 'cokama_tk_' );

require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
require_once dirname( __DIR__ ) . '/src/Support/Autoload.php';

\Cokama\StockTicker\Support\Autoload::register();
