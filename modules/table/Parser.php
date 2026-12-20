<?php
/**
 * Reads CSV and JSON into rows of text, for the URL import (spec §7).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Table;

defined( 'ABSPATH' ) || exit;

/**
 * The server's half of the import. Paste and file imports are parsed by `table-editor.js`, which
 * follows the same rules; `tests/fixtures/table-import.json` holds the cases both must agree on.
 *
 * Cells are text: a formula stays the text of a formula, and nothing is evaluated.
 */
final class Parser {

	/**
	 * Lines kept: the limit, plus a header row.
	 */
	const MAX_LINES = Data::MAX_ROWS + 1;

	/**
	 * Parses a document.
	 *
	 * @param string $text The document, in UTF-8.
	 * @return array{rows: list<list<string>>, has_header: bool, truncated: bool}|null Null when it can't be read.
	 */
	public static function parse( string $text ) {
		$text = (string) preg_replace( '/^\xEF\xBB\xBF/', '', $text );
		if ( preg_match( '/^\s*[\[{]/', $text ) ) {
			$json = self::json( $text );
			if ( null !== $json ) {
				return $json;
			}
		}
		return self::csv( $text );
	}

	/**
	 * Parses CSV, working out the delimiter.
	 *
	 * @param string $text The document.
	 * @return array{rows: list<list<string>>, has_header: bool, truncated: bool}|null
	 */
	public static function csv( string $text ) {
		$lines = self::read_delimited( $text, self::delimiter( $text ), 0 );
		return $lines ? self::shape( $lines ) : null;
	}

	/**
	 * The delimiter that splits the first lines most evenly: comma, semicolon or tab.
	 *
	 * @param string $text The document.
	 */
	public static function delimiter( string $text ): string {
		$best  = ',';
		$score = 0;
		foreach ( array( ',', ';', "\t" ) as $candidate ) {
			$counts = array();
			foreach ( self::read_delimited( $text, $candidate, 20 ) as $line ) {
				$counts[] = count( $line );
			}
			$frequency = array_count_values( $counts );
			foreach ( $frequency as $fields => $times ) {
				if ( $fields > 1 && $fields * $times > $score ) {
					$score = $fields * $times;
					$best  = $candidate;
				}
			}
		}
		return $best;
	}

	/**
	 * Splits text into lines of fields: quoted fields may hold delimiters, line breaks and doubled
	 * quotes. Empty lines are dropped.
	 *
	 * @param string $text      The text.
	 * @param string $delimiter The delimiter.
	 * @param int    $limit     Lines to read, or 0 for up to one more than the limit.
	 * @return array<int, array<int, string>>
	 */
	private static function read_delimited( string $text, string $delimiter, int $limit ): array {
		$limit  = $limit ? $limit : self::MAX_LINES + 1;
		$length = strlen( $text );
		$lines  = array();
		$line   = array();
		$field  = '';
		$quoted = false;
		$i      = 0;
		$read   = 0;
		while ( $i < $length && $read < $limit ) {
			$char = $text[ $i ];
			if ( $quoted ) {
				if ( '"' !== $char ) {
					$next   = strpos( $text, '"', $i );
					$next   = false === $next ? $length : $next;
					$field .= substr( $text, $i, $next - $i );
					$i      = $next;
				} elseif ( '"' === ( $text[ $i + 1 ] ?? '' ) ) {
					$field .= '"';
					$i     += 2;
				} else {
					$quoted = false;
					++$i;
				}
				continue;
			}
			if ( '"' === $char && '' === $field ) {
				$quoted = true;
				++$i;
			} elseif ( $delimiter === $char ) {
				// Past the column limit, fields are read but not kept: one more than the limit is
				// enough for shape() to know the line was cut (security audit, 2026-11-29).
				if ( count( $line ) <= Data::MAX_COLUMNS ) {
					$line[] = $field;
				}
				$field = '';
				++$i;
			} elseif ( "\n" === $char || "\r" === $char ) {
				$read += self::end_line( $lines, $line, $field );
				$line  = array();
				$field = '';
				$i    += "\r" === $char && "\n" === ( $text[ $i + 1 ] ?? '' ) ? 2 : 1;
			} else {
				$field .= $char;
				++$i;
			}
		}
		if ( $read < $limit && ( '' !== $field || $line ) ) {
			self::end_line( $lines, $line, $field );
		}
		return $lines;
	}

	/**
	 * Ends a line, keeping it unless it's empty. Returns how many lines it added.
	 *
	 * @param array<int, array<int, string>> $lines The lines so far.
	 * @param array<int, string>             $line  The line's earlier fields.
	 * @param string                         $field Its last field.
	 */
	private static function end_line( array &$lines, array $line, string $field ): int {
		if ( ! $line && '' === $field ) {
			return 0;
		}
		$line[]  = $field;
		$lines[] = $line;
		return 1;
	}

	/**
	 * Parses JSON: a list of lists, a list of objects (the keys become the header), or an object
	 * holding either under `rows` or `data`.
	 *
	 * @param string $text The document.
	 * @return array{rows: list<list<string>>, has_header: bool, truncated: bool}|null
	 */
	public static function json( string $text ) {
		$data = json_decode( $text, true );
		if ( is_array( $data ) && ! array_key_exists( 0, $data ) ) {
			$data = $data['rows'] ?? ( $data['data'] ?? null );
		}
		if ( ! is_array( $data ) || ! $data || ! array_key_exists( 0, $data ) ) {
			return null;
		}
		$data = array_values( array_filter( $data, 'is_array' ) );
		if ( ! $data ) {
			return null;
		}

		// The limits apply while reading, one row and one column past them so shape() still knows
		// the data was cut: a file of many rows, each with new keys, would otherwise become rows ×
		// keys cells before shape() trims it (security audit, 2026-11-29).
		if ( array_key_exists( 0, $data[0] ) || array() === $data[0] ) {
			$lines = array();
			foreach ( array_slice( $data, 0, self::MAX_LINES + 1 ) as $row ) {
				$lines[] = array_map( array( self::class, 'scalar' ), array_slice( array_values( $row ), 0, Data::MAX_COLUMNS + 1 ) );
			}
			return self::shape( $lines );
		}

		$data = array_slice( $data, 0, self::MAX_LINES );
		$keys = array();
		foreach ( $data as $row ) {
			foreach ( array_keys( $row ) as $key ) {
				if ( count( $keys ) > Data::MAX_COLUMNS ) {
					break 2;
				}
				$keys[ (string) $key ] = true;
			}
		}
		$keys  = array_map( 'strval', array_keys( $keys ) );
		$lines = array( $keys );
		foreach ( $data as $row ) {
			$line = array();
			foreach ( $keys as $key ) {
				$line[] = self::scalar( $row[ $key ] ?? '' );
			}
			$lines[] = $line;
		}
		return self::shape( $lines );
	}

	/**
	 * A JSON value as cell text. Nested values have no place in a cell.
	 *
	 * @param mixed $value Decoded value.
	 */
	private static function scalar( $value ): string {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Lines as a rectangle within the limits.
	 *
	 * @param array<int, array<int, string>> $lines Lines of fields.
	 * @return array{rows: list<list<string>>, has_header: bool, truncated: bool}
	 */
	private static function shape( array $lines ): array {
		$truncated = count( $lines ) > self::MAX_LINES;
		$lines     = array_slice( $lines, 0, self::MAX_LINES );
		$columns   = 0;
		foreach ( $lines as $line ) {
			$columns = max( $columns, count( $line ) );
		}
		if ( $columns > Data::MAX_COLUMNS ) {
			$truncated = true;
			$columns   = Data::MAX_COLUMNS;
		}
		foreach ( $lines as $i => $line ) {
			$lines[ $i ] = array_pad( array_slice( $line, 0, $columns ), $columns, '' );
		}
		return array(
			'rows'       => $lines,
			'has_header' => true,
			'truncated'  => $truncated,
		);
	}
}
