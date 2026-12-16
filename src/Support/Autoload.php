<?php
/**
 * Fallback autoloader for the unprefixed source tree.
 *
 * Composer's PSR-4 map covers src/ in development. In a release zip the
 * vendor-prefixed autoloader loads the core library and this tiny loader maps
 * the plugin's own classes, so no Composer runtime is needed on the site.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Support;

/**
 * PSR-4 loader for Cokama\StockTicker.
 */
final class Autoload {

	/**
	 * Register the loader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register(
			static function ( $class_name ) {
				$prefix = 'Cokama\\StockTicker\\';
				$length = strlen( $prefix );
				if ( 0 !== strncmp( $prefix, $class_name, $length ) ) {
					return;
				}

				$relative = substr( $class_name, $length );
				$file     = __DIR__ . '/../' . str_replace( '\\', '/', $relative ) . '.php';
				if ( is_readable( $file ) ) {
					require_once $file;
				}
			}
		);
	}
}
