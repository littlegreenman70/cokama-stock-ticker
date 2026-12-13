<?php
/**
 * Fetch a feed over HTTPS and hand the body to the parser.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Source;

use Cokama\StockTicker\Support\Config;
use Cokama\StockTicker\Support\Crypto;

/**
 * One request per fetch, only to the address the user entered.
 */
final class Fetcher {

	/**
	 * Parse a body with the stored settings.
	 *
	 * @param Parser              $parser   Parser.
	 * @param string              $body     Body.
	 * @param array<string,mixed> $settings Settings.
	 * @return array{ok:bool,value:float|null,snippet:string,error:string}
	 */
	public function parse( Parser $parser, $body, array $settings ) {
		if ( 'csv' === ( isset( $settings['format'] ) ? $settings['format'] : 'json' ) ) {
			return $parser->csv(
				$body,
				array(
					'column'       => isset( $settings['csv_column'] ) ? (int) $settings['csv_column'] : 1,
					'has_header'   => ! empty( $settings['csv_has_header'] ),
					'row_mode'     => isset( $settings['csv_row_mode'] ) ? (string) $settings['csv_row_mode'] : 'first',
					'match_column' => isset( $settings['csv_match_column'] ) ? (int) $settings['csv_match_column'] : 0,
					'match_value'  => isset( $settings['csv_match_value'] ) ? (string) $settings['csv_match_value'] : '',
				)
			);
		}

		return $parser->json( $body, isset( $settings['json_path'] ) ? (string) $settings['json_path'] : '' );
	}

	/**
	 * Fetch the configured address.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @param Parser              $parser   Parser.
	 * @return array{ok:bool,value:float|null,snippet:string,error:string,body:string}
	 */
	public function fetch( array $settings, Parser $parser ) {
		$url    = isset( $settings['url'] ) ? trim( (string) $settings['url'] ) : '';
		$refuse = $this->unsafe_reason( $url );
		if ( '' !== $refuse ) {
			return $this->failed( $refuse );
		}

		$args = array(
			'timeout'     => 15,
			'redirection' => 3,
			'headers'     => $this->headers(),
			'user-agent'  => 'Cokama-Stock-Ticker/' . COKAMA_TK_VERSION . '; ' . home_url( '/' ),
		);

		$response = wp_safe_remote_get( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $this->failed( $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return $this->failed(
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'The feed answered with HTTP %d.', 'cokama-stock-ticker' ),
					$code
				)
			);
		}

		$body = (string) wp_remote_retrieve_body( $response );
		$max  = (int) apply_filters( 'cokama_tk_max_bytes', 1024 * 1024 );
		if ( strlen( $body ) > $max ) {
			return $this->failed( __( 'The feed is larger than the size limit.', 'cokama-stock-ticker' ) );
		}

		$parsed         = $this->parse( $parser, $body, $settings );
		$parsed['body'] = $body;

		return $parsed;
	}

	/**
	 * Download the body for the field picker.
	 *
	 * @param string $url URL.
	 * @return array{ok:bool,body:string,error:string}
	 */
	public function body( $url ) {
		$refuse = $this->unsafe_reason( (string) $url );
		if ( '' !== $refuse ) {
			return array(
				'ok'    => false,
				'body'  => '',
				'error' => $refuse,
			);
		}

		$response = wp_safe_remote_get(
			(string) $url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'headers'     => $this->headers(),
				'user-agent'  => 'Cokama-Stock-Ticker/' . COKAMA_TK_VERSION . '; ' . home_url( '/' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'body'  => '',
				'error' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return array(
				'ok'    => false,
				'body'  => '',
				'error' => sprintf(
					/* translators: %d: HTTP status code. */
					__( 'The feed answered with HTTP %d.', 'cokama-stock-ticker' ),
					$code
				),
			);
		}

		$body = (string) wp_remote_retrieve_body( $response );
		$max  = (int) apply_filters( 'cokama_tk_max_bytes', 1024 * 1024 );
		if ( strlen( $body ) > $max ) {
			return array(
				'ok'    => false,
				'body'  => '',
				'error' => __( 'The feed is larger than the size limit.', 'cokama-stock-ticker' ),
			);
		}

		return array(
			'ok'    => true,
			'body'  => $body,
			'error' => '',
		);
	}

	/**
	 * The optional saved request header, or none.
	 *
	 * @return array<string,string>
	 */
	private function headers() {
		$stored = get_option( Config::HEADER, array() );
		if ( ! is_array( $stored ) || empty( $stored['name'] ) || empty( $stored['value'] ) ) {
			return array();
		}

		$name = preg_replace( '/[^A-Za-z0-9-]/', '', (string) $stored['name'] );
		if ( '' === $name ) {
			return array();
		}

		$value = Crypto::decrypt( (string) $stored['value'] );
		if ( '' === $value ) {
			return array();
		}

		return array( $name => $value );
	}

	/**
	 * Why a URL may not be fetched, or an empty string when it is fine.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public function unsafe_reason( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return __( 'Enter a full web address that starts with https://', 'cokama-stock-ticker' );
		}
		if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
			return __( 'The web address must start with https://', 'cokama-stock-ticker' );
		}

		$host = strtolower( (string) $parts['host'] );
		if ( 'localhost' === $host || '.local' === substr( $host, -6 ) || '.internal' === substr( $host, -9 ) ) {
			return __( 'Private and local addresses are not allowed.', 'cokama-stock-ticker' );
		}

		$ip = filter_var( $host, FILTER_VALIDATE_IP );
		if ( false !== $ip && false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return __( 'Private and local addresses are not allowed.', 'cokama-stock-ticker' );
		}

		return '';
	}

	/**
	 * Failure result.
	 *
	 * @param string $message Message.
	 * @return array{ok:bool,value:null,snippet:string,error:string,body:string}
	 */
	private function failed( $message ) {
		return array(
			'ok'      => false,
			'value'   => null,
			'snippet' => '',
			'error'   => (string) $message,
			'body'    => '',
		);
	}
}
