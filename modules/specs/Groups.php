<?php
/**
 * Turns the flat list of rows from the panel into groups for the templates.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Specs;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor has no nested repeaters, so the panel holds one list where a "group heading" row
 * starts a group. Rows before the first heading form a group without a heading.
 */
final class Groups {

	/**
	 * Builds the groups.
	 *
	 * @param array<int, mixed> $rows           Rows as saved: type, label, value, unit, note, mark, link, icon.
	 * @param int               $collapse_after Rows shown before "Show more"; 0 shows all.
	 * @return array{groups: list<array{heading: string, extra: bool, rows: list<array{label: string, value: string, unit: string, note: string, mark: string, url: string, external: bool, nofollow: bool, icon: mixed, extra: bool}>}>, extra: int}
	 *         Groups in order, and how many rows "Show more" reveals.
	 */
	public static function build( array $rows, int $collapse_after ): array {
		$groups = array();
		$group  = null;
		$count  = 0;

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = self::text( $row['label'] ?? '' );

			if ( 'group' === ( $row['type'] ?? '' ) ) {
				if ( null !== $group ) {
					$groups[] = $group;
				}
				$group = self::group( $label );
				continue;
			}

			$value = self::text( $row['value'] ?? '' );
			$mark  = in_array( $row['mark'] ?? '', array( 'yes', 'no' ), true ) ? $row['mark'] : '';
			if ( '' === $label && '' === $value && '' === $mark ) {
				continue;
			}
			if ( null === $group ) {
				$group = self::group( '' );
			}
			++$count;
			$link            = is_array( $row['link'] ?? null ) ? $row['link'] : array();
			$group['rows'][] = array(
				'label'    => $label,
				'value'    => $value,
				'unit'     => self::text( $row['unit'] ?? '' ),
				'note'     => self::text( $row['note'] ?? '' ),
				'mark'     => $mark,
				'url'      => self::url( $link['url'] ?? '' ),
				'external' => ! empty( $link['is_external'] ),
				'nofollow' => ! empty( $link['nofollow'] ),
				'icon'     => $row['icon'] ?? null,
				'extra'    => $collapse_after > 0 && $count > $collapse_after,
			);
		}
		if ( null !== $group ) {
			$groups[] = $group;
		}

		// A heading with no rows under it says nothing; drop it.
		$groups = array_values(
			array_filter(
				$groups,
				static function ( array $g ): bool {
					return array() !== $g['rows'];
				}
			)
		);
		foreach ( $groups as $i => $g ) {
			$groups[ $i ]['extra'] = ! in_array( false, array_column( $g['rows'], 'extra' ), true );
		}

		return array(
			'groups' => $groups,
			'extra'  => $collapse_after > 0 ? max( 0, $count - $collapse_after ) : 0,
		);
	}

	/**
	 * An empty group.
	 *
	 * @param string $heading Heading text, or '' for none.
	 * @return array{heading: string, extra: bool, rows: list<array{label: string, value: string, unit: string, note: string, mark: string, url: string, external: bool, nofollow: bool, icon: mixed, extra: bool}>}
	 */
	private static function group( string $heading ): array {
		return array(
			'heading' => $heading,
			'extra'   => false,
			'rows'    => array(),
		);
	}

	/**
	 * A setting as trimmed text.
	 *
	 * @param mixed $value Saved value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * A link target, or '' when empty or unsafe: esc_url_raw() drops `javascript:`, `data:` and
	 * other protocols WordPress doesn't allow.
	 *
	 * @param mixed $value Saved URL.
	 */
	private static function url( $value ): string {
		$url = self::text( $value );
		return '' !== $url ? esc_url_raw( $url ) : '';
	}
}
