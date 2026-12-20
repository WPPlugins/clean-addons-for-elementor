<?php
/**
 * Icons chosen in a widget's ICONS control, shared by every widget that shows them.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Design;

use Elementor\Icons_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Markup from Elementor's icon manager, and what that markup may contain when printed.
 */
final class Icons {

	/**
	 * Marks drawn without an icon library: a check, a cross and a dash, in the text's colour.
	 * The comparison table's cells and the specs list's yes and no values use them.
	 */
	const MARKS = array(
		'check' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'cross' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>',
		'dash'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 12h10" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>',
	);

	/**
	 * An icon's markup (inline SVG or an icon font tag), hidden from screen readers: the text
	 * next to it says what it is.
	 *
	 * Saved settings come from the browser, so an uploaded icon must really be an SVG attachment,
	 * and its address comes from WordPress. Elementor 4.3.6 checks this on save for its own ICONS
	 * controls; checking here also covers table cells, which aren't ICONS controls, and older
	 * Elementor versions.
	 *
	 * @param mixed $icon Saved icon setting.
	 */
	public static function html( $icon ): string {
		if ( ! is_array( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}
		if ( 'svg' === ( $icon['library'] ?? '' ) ) {
			$id = absint( $icon['value']['id'] ?? 0 );
			if ( ! $id || 'attachment' !== get_post_type( $id ) || 'image/svg+xml' !== get_post_mime_type( $id ) ) {
				return '';
			}
			$icon['value'] = array(
				'id'  => $id,
				'url' => (string) wp_get_attachment_url( $id ),
			);
		} elseif ( ! is_scalar( $icon['value'] ) ) {
			return '';
		}
		return (string) Icons_Manager::try_get_icon_html( $icon, array( 'aria-hidden' => 'true' ) );
	}

	/**
	 * What icon markup may contain, for wp_kses() in templates: Elementor's inline SVG icons,
	 * uploaded SVGs (which Elementor sanitises on upload) and icon font tags.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function kses(): array {
		$common = array(
			'class'       => true,
			'aria-hidden' => true,
			'fill'        => true,
			'stroke'      => true,
			'transform'   => true,
		);
		$shape  = array_merge(
			$common,
			array_fill_keys( array( 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'stroke-width', 'fill-rule', 'clip-rule', 'stroke-linecap', 'stroke-linejoin', 'opacity' ), true )
		);
		return array(
			'svg'      => array_merge(
				$common,
				array(
					'xmlns'   => true,
					'viewbox' => true,
					'width'   => true,
					'height'  => true,
					'role'    => true,
				)
			),
			'g'        => $common,
			'path'     => $shape,
			'circle'   => $shape,
			'ellipse'  => $shape,
			'rect'     => $shape,
			'line'     => $shape,
			'polyline' => $shape,
			'polygon'  => $shape,
			'i'        => $common,
			'span'     => $common,
		);
	}
}
