<?php
/**
 * Turn a JSON or CSV body into one number.
 *
 * @package Cokama\StockTicker
 */

namespace Cokama\StockTicker\Source;

use Cokama\StockTicker\Support\Number;

/**
 * Pure parsing: no WordPress calls, so the rules can be unit tested.
 */
final class Parser {

	/**
	 * Read a value from a JSON body.
	 *
	 * @param string $body JSON text.
	 * @param string $path Dot path, such as quote.price or data.0.close.
	 * @return array{ok:bool,value:float|null,snippet:string,error:string}
	 */
	public function json( $body, $path ) {
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) ) {
			return $this->fail( __( 'That web address did not return readable JSON.', 'cokama-stock-ticker' ) );
		}

		$path = trim( (string) $path );
		if ( '' === $path ) {
			return $this->fail( __( 'Choose the field that holds the value.', 'cokama-stock-ticker' ) );
		}

		$node = $data;
		foreach ( explode( '.', $path ) as $segment ) {
			$segment = trim( $segment );
			if ( '' === $segment ) {
				continue;
			}
			if ( is_array( $node ) && array_key_exists( $segment, $node ) ) {
				$node = $node[ $segment ];
				continue;
			}
			if ( is_array( $node ) && ctype_digit( $segment ) && array_key_exists( (int) $segment, $node ) ) {
				$node = $node[ (int) $segment ];
				continue;
			}

			return $this->fail(
				sprintf(
					/* translators: %s: field path. */
					__( 'The field %s was not in the feed.', 'cokama-stock-ticker' ),
					$path
				)
			);
		}

		$number = Number::clean( $node );
		if ( null === $number ) {
			return $this->fail( __( 'The chosen field is not a number.', 'cokama-stock-ticker' ) );
		}

		return array(
			'ok'      => true,
			'value'   => $number,
			'snippet' => $this->snippet( $node ),
			'error'   => '',
		);
	}

	/**
	 * Every numeric field in a JSON body, for the "Find fields" button.
	 *
	 * @param string $body JSON text.
	 * @return array<string,float>
	 */
	public function json_fields( $body ) {
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) ) {
			return array();
		}

		$found = array();
		$this->walk( $data, '', $found, 0 );

		return $found;
	}

	/**
	 * Walk a decoded JSON tree collecting numeric leaves.
	 *
	 * @param array<mixed>        $node   Node.
	 * @param string              $prefix Path so far.
	 * @param array<string,float> $found  Found values.
	 * @param int                 $depth  Depth.
	 * @return void
	 */
	private function walk( array $node, $prefix, array &$found, $depth ) {
		if ( $depth > 6 || count( $found ) >= 100 ) {
			return;
		}
		foreach ( $node as $key => $value ) {
			$path = '' === $prefix ? (string) $key : $prefix . '.' . (string) $key;
			if ( is_array( $value ) ) {
				$this->walk( $value, $path, $found, $depth + 1 );
				continue;
			}
			$number = Number::clean( $value );
			if ( null !== $number ) {
				$found[ $path ] = $number;
			}
		}
	}

	/**
	 * Read a value from a CSV body.
	 *
	 * @param string              $body    CSV text.
	 * @param array<string,mixed> $options column, has_header, row_mode, match_column, match_value.
	 * @return array{ok:bool,value:float|null,snippet:string,error:string}
	 */
	public function csv( $body, array $options = array() ) {
		$rows = $this->rows( $body );
		if ( empty( $rows ) ) {
			return $this->fail( __( 'That web address did not return readable CSV.', 'cokama-stock-ticker' ) );
		}

		$has_header = ! empty( $options['has_header'] );
		$column     = isset( $options['column'] ) ? (int) $options['column'] : 1;
		$header     = $has_header ? array_shift( $rows ) : array();

		if ( empty( $rows ) ) {
			return $this->fail( __( 'The CSV has a header but no rows.', 'cokama-stock-ticker' ) );
		}

		$row = null;
		if ( isset( $options['row_mode'] ) && 'match' === $options['row_mode'] ) {
			$match_column = isset( $options['match_column'] ) ? (int) $options['match_column'] : 0;
			$match_value  = isset( $options['match_value'] ) ? trim( (string) $options['match_value'] ) : '';
			foreach ( $rows as $candidate ) {
				if ( isset( $candidate[ $match_column ] ) && 0 === strcasecmp( trim( (string) $candidate[ $match_column ] ), $match_value ) ) {
					$row = $candidate;
					break;
				}
			}
			if ( null === $row ) {
				return $this->fail(
					sprintf(
						/* translators: %s: value to match. */
						__( 'No row in the CSV matches %s.', 'cokama-stock-ticker' ),
						$match_value
					)
				);
			}
		} elseif ( isset( $options['row_mode'] ) && 'last' === $options['row_mode'] ) {
			$row = $rows[ count( $rows ) - 1 ];
		} else {
			$row = $rows[0];
		}

		if ( ! isset( $row[ $column ] ) ) {
			return $this->fail( __( 'The chosen column is not in the CSV.', 'cokama-stock-ticker' ) );
		}

		$number = Number::clean( $row[ $column ] );
		if ( null === $number ) {
			return $this->fail( __( 'The chosen CSV cell is not a number.', 'cokama-stock-ticker' ) );
		}

		$label = array();
		foreach ( $row as $index => $cell ) {
			$name    = isset( $header[ $index ] ) && '' !== trim( (string) $header[ $index ] ) ? trim( (string) $header[ $index ] ) : '#' . ( (int) $index + 1 );
			$label[] = $name . '=' . trim( (string) $cell );
		}

		return array(
			'ok'      => true,
			'value'   => $number,
			'snippet' => implode( ', ', $label ),
			'error'   => '',
		);
	}

	/**
	 * Split a CSV body into rows and pick the delimiter.
	 *
	 * @param string $body CSV text.
	 * @return array<int,array<int,string>>
	 */
	private function rows( $body ) {
		$body = trim( (string) $body );
		if ( '' === $body ) {
			return array();
		}

		$first_line = strtok( $body, "\n" );
		$delimiter  = ',';
		if ( false !== $first_line ) {
			$counts = array(
				','  => substr_count( $first_line, ',' ),
				';'  => substr_count( $first_line, ';' ),
				"\t" => substr_count( $first_line, "\t" ),
			);
			arsort( $counts );
			$keys      = array_keys( $counts );
			$delimiter = (string) $keys[0];
		}

		$rows = array();
		foreach ( preg_split( '/\r\n|\n|\r/', $body ) as $line ) {
			if ( '' === trim( (string) $line ) ) {
				continue;
			}
			$row = str_getcsv( (string) $line, $delimiter, '"', '\\' );
			if ( array( null ) === $row || array( '' ) === $row ) {
				continue;
			}
			$rows[] = array_map( 'strval', $row );
			if ( count( $rows ) > 5000 ) {
				break;
			}
		}

		return $rows;
	}

	/**
	 * Failed parse.
	 *
	 * @param string $message Message.
	 * @return array{ok:bool,value:null,snippet:string,error:string}
	 */
	private function fail( $message ) {
		return array(
			'ok'      => false,
			'value'   => null,
			'snippet' => '',
			'error'   => (string) $message,
		);
	}

	/**
	 * Short, escaped-by-the-caller snippet of the raw value.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function snippet( $value ) {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
		if ( is_scalar( $value ) ) {
			return substr( (string) $value, 0, 120 );
		}

		return '';
	}
}
