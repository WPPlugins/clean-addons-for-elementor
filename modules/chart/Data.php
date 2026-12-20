<?php
/**
 * The chart's data: what the spreadsheet window saves, read as labels and series of numbers.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Chart;

defined( 'ABSPATH' ) || exit;

/**
 * The setting has the table's shape: `{ head: [ cell ], rows: [ [ cell ] ] }`. The first column holds
 * the labels and each other column is a series, named by its header.
 */
final class Data {

	const MAX_ROWS   = 1000;
	const MAX_SERIES = 50;

	/**
	 * The largest size a number can have and still print exactly.
	 */
	const MAX_NUMBER = 1e15;

	/**
	 * Labels and series. Rows and columns with nothing in them are left out.
	 *
	 * @param mixed $raw Saved setting.
	 * @return array{heading: string, labels: list<string>, series: list<array{name: string, values: list<float|null>, wrong: int}>}
	 */
	public static function read( $raw ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$head = isset( $raw['head'] ) && is_array( $raw['head'] ) ? array_values( $raw['head'] ) : array();
		$rows = array();
		foreach ( isset( $raw['rows'] ) && is_array( $raw['rows'] ) ? $raw['rows'] : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$row = array_map( array( self::class, 'text' ), array_values( $row ) );
			if ( '' !== implode( '', $row ) && count( $rows ) < self::MAX_ROWS ) {
				$rows[] = $row;
			}
		}

		$count = count( $head );
		foreach ( $rows as $row ) {
			$count = max( $count, count( $row ) );
		}

		$labels = array();
		foreach ( $rows as $row ) {
			$labels[] = $row[0] ?? '';
		}

		$series = array();
		for ( $c = 1; $c < $count; $c++ ) {
			if ( self::MAX_SERIES === count( $series ) ) {
				break;
			}
			$name    = self::text( $head[ $c ] ?? '' );
			$values  = array();
			$numbers = 0;
			$wrong   = 0;
			foreach ( $rows as $row ) {
				$cell  = $row[ $c ] ?? '';
				$value = self::number( $cell );
				if ( null !== $value ) {
					++$numbers;
				} elseif ( '' !== $cell ) {
					++$wrong;
				}
				$values[] = $value;
			}
			if ( 0 === $numbers && '' === $name && 0 === $wrong ) {
				continue;
			}
			$series[] = array(
				'name'   => '' !== $name ? $name : sprintf(
					/* translators: %d: position of the series. */
					__( 'Series %d', 'clean-addons-for-elementor' ),
					count( $series ) + 1
				),
				'values' => $values,
				'wrong'  => $wrong,
			);
		}

		return array(
			'heading' => self::text( $head[0] ?? '' ),
			'labels'  => $labels,
			'series'  => $series,
		);
	}

	/**
	 * What a cell says. The window saves strings, but a setting can hold anything.
	 *
	 * @param mixed $cell Saved cell.
	 */
	public static function text( $cell ): string {
		if ( is_array( $cell ) ) {
			$cell = $cell['text'] ?? '';
		}
		return is_scalar( $cell ) ? trim( (string) $cell ) : '';
	}

	/**
	 * The number a cell holds, as spreadsheets write them: `1,234.5`, `1.234,5`, `1 234`, `$40`,
	 * `12%`, `10 GB`. Anything else is no number, and a formula is never evaluated (spec §7).
	 *
	 * A lone comma before three digits is taken as thousands, and a lone dot always as a decimal
	 * point, since the cell can't say which it meant.
	 *
	 * @param string $text Cell text.
	 */
	public static function number( string $text ): ?float {
		// Spaces and apostrophes group digits, and U+2212 is the typographic minus.
		$text = (string) preg_replace( '/[\s\x{00A0}\x{202F}\']+/u', '', str_replace( "\u{2212}", '-', $text ) );
		if ( ! preg_match( '/^([-+])?(?:\p{Sc}|[A-Za-z]{3})?([-+])?(\d[\d.,]*|[.,]\d+)(?:%|\p{Sc}|\p{L}{1,5})?$/u', $text, $parts ) ) {
			return null;
		}
		$negative = '-' === $parts[1] || '-' === $parts[2];
		$digits   = $parts[3];
		$comma    = strrpos( $digits, ',' );
		$dot      = strrpos( $digits, '.' );

		if ( false !== $comma && false !== $dot ) {
			$point  = max( $comma, $dot );
			$digits = str_replace( array( ',', '.' ), '', substr( $digits, 0, $point ) ) . '.' . substr( $digits, $point + 1 );
		} elseif ( false !== $comma ) {
			$digits = self::one_separator( $digits, ',', true );
		} elseif ( false !== $dot ) {
			$digits = self::one_separator( $digits, '.', false );
		}

		if ( ! is_numeric( $digits ) ) {
			return null;
		}
		$number = (float) $digits;
		if ( $number > self::MAX_NUMBER ) {
			return null;
		}
		return $negative ? -$number : $number;
	}

	/**
	 * Digits with one kind of separator, as a plain number.
	 *
	 * @param string           $digits    Digits and separators.
	 * @param non-empty-string $separator The separator.
	 * @param bool             $thousands Whether a lone separator before three digits means thousands.
	 */
	private static function one_separator( string $digits, string $separator, bool $thousands ): string {
		$groups = explode( $separator, $digits );
		if ( count( $groups ) > 2 ) {
			return implode( '', $groups );
		}
		if ( $thousands && 3 === strlen( $groups[1] ) && '' !== $groups[0] && strlen( $groups[0] ) <= 3 && '0' !== $groups[0] ) {
			return $groups[0] . $groups[1];
		}
		return ( '' !== $groups[0] ? $groups[0] : '0' ) . '.' . $groups[1];
	}
}
