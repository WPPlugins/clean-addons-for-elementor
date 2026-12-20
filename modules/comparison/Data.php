<?php
/**
 * The comparison's features: what the grid saves, made safe to render.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Comparison;

defined( 'ABSPATH' ) || exit;

/**
 * The setting is `{ rows: [ { label, group, cells: { <plan id>: { type, text, note } } } ] }`.
 * Cells are keyed by the plan repeater's `_id`, so they follow a plan when it moves.
 *
 * These keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Data {

	const MAX_ROWS = 200;

	/**
	 * Cell types. Values are stored in pages. A cell without one is empty.
	 */
	const TYPES = array( 'check', 'cross', 'dash', 'text' );

	/**
	 * Rows grouped under their headings, with one cell per plan, in the plans' order. Rows before
	 * the first heading form a group without a label, and a heading without rows is left out.
	 *
	 * @param mixed    $raw      Saved setting.
	 * @param string[] $plan_ids Ids of the plans shown.
	 * @return list<array{label: string, rows: list<array{label: string, cells: list<array{type: string, text: string, note: string}>}>}>
	 */
	public static function groups( $raw, array $plan_ids ): array {
		$saved  = is_array( $raw ) && is_array( $raw['rows'] ?? null ) ? $raw['rows'] : array();
		$groups = array();
		$label  = '';
		$rows   = array();

		foreach ( array_slice( $saved, 0, self::MAX_ROWS ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			if ( ! empty( $row['group'] ) ) {
				if ( array() !== $rows ) {
					$groups[] = array(
						'label' => $label,
						'rows'  => $rows,
					);
				}
				$label = self::text( $row['label'] ?? '' );
				$rows  = array();
				continue;
			}
			$cells       = array();
			$saved_cells = is_array( $row['cells'] ?? null ) ? $row['cells'] : array();
			foreach ( $plan_ids as $plan ) {
				$cells[] = self::cell( $saved_cells[ $plan ] ?? null );
			}
			$name = self::text( $row['label'] ?? '' );
			if ( '' === $name && array() === array_filter( array_map( array( self::class, 'has_content' ), $cells ) ) ) {
				continue;
			}
			$rows[] = array(
				'label' => $name,
				'cells' => $cells,
			);
		}
		if ( array() !== $rows ) {
			$groups[] = array(
				'label' => $label,
				'rows'  => $rows,
			);
		}
		return $groups;
	}

	/**
	 * A known cell. Text without any text is an empty cell.
	 *
	 * @param mixed $raw Saved cell.
	 * @return array{type: string, text: string, note: string}
	 */
	private static function cell( $raw ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$type = (string) ( $raw['type'] ?? '' );
		$text = self::text( $raw['text'] ?? '' );
		if ( ! in_array( $type, self::TYPES, true ) || ( 'text' === $type && '' === $text ) ) {
			$type = '';
		}
		return array(
			'type' => $type,
			'text' => 'text' === $type ? $text : '',
			'note' => self::text( $raw['note'] ?? '' ),
		);
	}

	/**
	 * Whether a cell shows anything.
	 *
	 * @param array{type: string, text: string, note: string} $cell A cell.
	 */
	private static function has_content( array $cell ): bool {
		return '' !== $cell['type'] || '' !== $cell['note'];
	}

	/**
	 * A text value, trimmed.
	 *
	 * @param mixed $value Saved value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
