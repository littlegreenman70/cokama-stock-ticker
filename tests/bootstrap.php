<?php
/**
 * PHPUnit bootstrap for unit and integration runs.
 *
 * @package Cokama\StockTicker\Tests
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';

$cokama_tk_suite = getenv( 'COKAMA_TK_TESTSUITE' );
if ( ! $cokama_tk_suite ) {
	$cokama_tk_suite = 'unit';
}

if ( 'integration' !== $cokama_tk_suite ) {
	defined( 'ABSPATH' ) || define( 'ABSPATH', dirname( __DIR__ ) . '/tests/wordpress/wordpress/' );
	define( 'COKAMA_TK_VERSION', '1.2.22' );
	define( 'COKAMA_TK_FILE', dirname( __DIR__ ) . '/cokama-stock-ticker.php' );
	define( 'COKAMA_TK_DIR', dirname( __DIR__ ) . '/' );
	define( 'COKAMA_TK_URL', 'https://example.test/wp-content/plugins/cokama-stock-ticker/' );
	define( 'COKAMA_TK_SLUG', 'cokama-stock-ticker' );
	define( 'COKAMA_TK_PREFIX', 'cokama_tk_' );
}

if ( 'integration' === $cokama_tk_suite ) {
	$cokama_tk_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $cokama_tk_wp_tests ) {
		$cokama_tk_wp_tests = dirname( __DIR__ ) . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $cokama_tk_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$cokama_tk_wp_tests}.\n" );
		exit( 1 );
	}

	if ( ! defined( 'DOING_AJAX' ) ) {
		define( 'DOING_AJAX', true );
	}

	require_once $cokama_tk_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () {
			require_once dirname( __DIR__ ) . '/cokama-stock-ticker.php';
		}
	);

	require_once $cokama_tk_wp_tests . '/includes/bootstrap.php';
}
