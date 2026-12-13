<?php
/**
 * Encrypt the optional request header so an API key never sits in the database
 * in plain text and is never printed or logged.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Support;

/**
 * Small AES wrapper keyed from the WordPress salts.
 */
final class Crypto {

	/**
	 * Cipher.
	 *
	 * @var string
	 */
	const CIPHER = 'aes-256-cbc';

	/**
	 * Key from the WordPress salts, with a stable fallback for tests.
	 *
	 * @return string
	 */
	private static function key() {
		$salt = '';
		foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'NONCE_KEY' ) as $constant ) {
			if ( defined( $constant ) ) {
				$salt .= (string) constant( $constant );
			}
		}
		if ( '' === $salt ) {
			$salt = function_exists( 'wp_salt' ) ? (string) wp_salt( 'auth' ) : 'cokama-stock-ticker';
		}

		return hash( 'sha256', $salt, true );
	}

	/**
	 * Whether this PHP build can encrypt.
	 *
	 * @return bool
	 */
	public static function available() {
		return function_exists( 'openssl_encrypt' ) && function_exists( 'openssl_decrypt' ) && in_array( self::CIPHER, openssl_get_cipher_methods(), true );
	}

	/**
	 * Encrypt a value.
	 *
	 * @param string $plain Plain text.
	 * @return string Empty when encryption is unavailable.
	 */
	public static function encrypt( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain || ! self::available() ) {
			return '';
		}
		$iv    = openssl_random_pseudo_bytes( (int) openssl_cipher_iv_length( self::CIPHER ) );
		$bytes = openssl_encrypt( $plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv );
		if ( false === $bytes ) {
			return '';
		}

		return bin2hex( $iv . $bytes );
	}

	/**
	 * Decrypt a value.
	 *
	 * @param string $stored Stored ciphertext.
	 * @return string Empty when it cannot be read.
	 */
	public static function decrypt( $stored ) {
		$stored = (string) $stored;
		if ( '' === $stored || ! self::available() ) {
			return '';
		}
		$hex = (string) preg_replace( '/[^0-9a-f]/i', '', $stored );
		if ( '' === $hex || 0 !== strlen( $hex ) % 2 ) {
			return '';
		}
		$raw = hex2bin( $hex );
		if ( false === $raw ) {
			return '';
		}
		$length = (int) openssl_cipher_iv_length( self::CIPHER );
		if ( strlen( $raw ) <= $length ) {
			return '';
		}
		$iv    = substr( $raw, 0, $length );
		$bytes = substr( $raw, $length );
		$plain = openssl_decrypt( $bytes, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv );

		return false === $plain ? '' : $plain;
	}
}
