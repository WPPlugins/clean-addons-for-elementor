<?php
/**
 * The table's data: what the data editor saves, made safe to render.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Table;

defined( 'ABSPATH' ) || exit;

/**
 * The setting is `{ columns: [ {align, sort, hide, width} ], head: [ cell ], rows: [ [ cell ] ] }`.
 * A cell is a string (plain text), `null` (covered by a neighbour's span, or empty), or an object:
 * `{ type, text, url, new_tab, id, alt, icon, colspan, rowspan }`.
 *
 * These keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Data {

	const MAX_ROWS    = 1000;
	const MAX_COLUMNS = 50;

	/**
	 * Cell types. Values are stored in pages.
	 */
	const TYPES = array( 'text', 'rich', 'number', 'icon', 'image', 'button', 'link' );

	/**
	 * Column alignments ('' follows the widget's).
	 */
	const ALIGNS = array( '', 'start', 'center', 'end' );

	/**
	 * Column sort types.
	 */
	const SORTS = array( 'auto', 'text', 'number', 'date', 'date-dmy', 'none' );

	/**
	 * Devices a column can be hidden on.
	 */
	const DEVICES = array( 'desktop', 'tablet', 'mobile' );

	/**
	 * Makes saved data safe and regular: a rectangle within the limits, known types only, spans
	 * that fit, and every position either a cell or covered by exactly one span.
	 *
	 * @param mixed $raw    Saved setting.
	 * @param bool  $footer Whether the last row is the footer: it leaves the rows, and spans from above stop short of it.
	 * @return array{columns: list<array{align: string, sort: string, hide: list<string>, width: string}>, head: list<array<string, mixed>|null>, rows: list<list<array<string, mixed>|null>>, foot: list<array<string, mixed>|null>}
	 */
	public static function normalize( $raw, bool $footer = false ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$head = isset( $raw['head'] ) && is_array( $raw['head'] ) ? array_values( $raw['head'] ) : array();
		$rows = array();
		foreach ( isset( $raw['rows'] ) && is_array( $raw['rows'] ) ? $raw['rows'] : array() as $row ) {
			if ( count( $rows ) >= self::MAX_ROWS ) {
				break;
			}
			if ( is_array( $row ) ) {
				$rows[] = array_values( $row );
			}
		}
		$saved = isset( $raw['columns'] ) && is_array( $raw['columns'] ) ? array_values( $raw['columns'] ) : array();

		$count = count( $head );
		foreach ( $rows as $row ) {
			$count = max( $count, count( $row ) );
		}
		$count = min( $count, self::MAX_COLUMNS );

		// A table of one row has nothing for a footer to close.
		$foot = $footer && count( $rows ) > 1 ? array_pop( $rows ) : array();

		$columns = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$columns[] = self::column( $saved[ $i ] ?? array() );
		}

		$has_head = false;
		foreach ( $head as $cell ) {
			if ( null !== $cell && '' !== $cell ) {
				$has_head = true;
			}
		}

		return array(
			'columns' => $columns,
			'head'    => $has_head ? self::grid( array( $head ), $count, false )[0] : array(),
			'rows'    => self::grid( $rows, $count, true ),
			'foot'    => $foot ? self::grid( array( $foot ), $count, false )[0] : array(),
		);
	}

	/**
	 * One column's settings.
	 *
	 * @param mixed $raw Saved column.
	 * @return array{align: string, sort: string, hide: list<string>, width: string}
	 */
	private static function column( $raw ): array {
		$raw   = is_array( $raw ) ? $raw : array();
		$align = self::text( $raw['align'] ?? '' );
		$sort  = self::text( $raw['sort'] ?? 'auto' );
		$width = trim( self::text( $raw['width'] ?? '' ) );
		return array(
			'align' => in_array( $align, self::ALIGNS, true ) ? $align : '',
			'sort'  => in_array( $sort, self::SORTS, true ) ? $sort : 'auto',
			'hide'  => array_values( array_intersect( self::DEVICES, isset( $raw['hide'] ) && is_array( $raw['hide'] ) ? $raw['hide'] : array() ) ),
			// A length only: it goes in a style attribute.
			'width' => preg_match( '/^\d{1,4}(\.\d{1,2})?(px|%|em|rem)$/', $width ) ? $width : '',
		);
	}

	/**
	 * Rows as a rectangle. A position covered by a span is null; a cell's span shrinks to fit
	 * what's free, so spans can't overlap or leave the table.
	 *
	 * @param list<array<int, mixed>> $rows     Raw rows.
	 * @param int                     $count    Number of columns.
	 * @param bool                    $rowspans Whether rows may be spanned (not in the header).
	 * @return list<list<array<string, mixed>|null>>
	 */
	private static function grid( array $rows, int $count, bool $rowspans ): array {
		$total = count( $rows );
		/**
		 * Positions covered by a span.
		 *
		 * @var array<int, array<int, bool>> $taken
		 */
		$taken = array();
		$out   = array();
		foreach ( $rows as $r => $row ) {
			$cells = array();
			for ( $c = 0; $c < $count; $c++ ) {
				if ( isset( $taken[ $r ][ $c ] ) ) {
					$cells[] = null;
					continue;
				}
				$cell    = self::cell( $row[ $c ] ?? '' );
				$colspan = 1;
				while ( $colspan < $cell['colspan'] && $c + $colspan < $count && ! isset( $taken[ $r ][ $c + $colspan ] ) ) {
					++$colspan;
				}
				$rowspan         = $rowspans ? min( $cell['rowspan'], $total - $r ) : 1;
				$cell['colspan'] = $colspan;
				$cell['rowspan'] = $rowspan;
				for ( $y = 0; $y < $rowspan; $y++ ) {
					for ( $x = 0; $x < $colspan; $x++ ) {
						if ( $y || $x ) {
							$taken[ $r + $y ][ $c + $x ] = true;
						}
					}
				}
				$cells[] = $cell;
			}
			$out[] = $cells;
		}
		return $out;
	}

	/**
	 * One cell, with every key set.
	 *
	 * @param mixed $raw Saved cell.
	 * @return array{type: string, text: string, url: string, new_tab: bool, id: int, alt: string, icon: array<mixed>, colspan: int, rowspan: int}
	 */
	private static function cell( $raw ): array {
		if ( ! is_array( $raw ) ) {
			$raw = array( 'text' => $raw );
		}
		$type = self::text( $raw['type'] ?? 'text' );
		return array(
			'type'    => in_array( $type, self::TYPES, true ) ? $type : 'text',
			'text'    => self::text( $raw['text'] ?? '' ),
			// Drops unsafe protocols such as `javascript:` and `data:` (spec §4).
			'url'     => esc_url_raw( trim( self::text( $raw['url'] ?? '' ) ) ),
			'new_tab' => ! empty( $raw['new_tab'] ),
			'id'      => absint( $raw['id'] ?? 0 ),
			'alt'     => self::text( $raw['alt'] ?? '' ),
			'icon'    => isset( $raw['icon'] ) && is_array( $raw['icon'] ) ? $raw['icon'] : array(),
			'colspan' => max( 1, absint( $raw['colspan'] ?? 1 ) ),
			'rowspan' => max( 1, absint( $raw['rowspan'] ?? 1 ) ),
		);
	}

	/**
	 * A scalar as a string; anything else as ''.
	 *
	 * @param mixed $value Saved value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
