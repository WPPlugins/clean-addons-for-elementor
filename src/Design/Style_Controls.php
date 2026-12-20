<?php
/**
 * Shared style controls for legacy widgets (spec §3.7).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Design;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * Every widget styles itself through CSS custom properties on its wrapper (`--clad-…`), and its
 * stylesheet reads them with var(). The controls below write those properties.
 *
 * Defaults live in the stylesheet, not in the controls: colours come from the design tokens in
 * assets/design.css, and fonts inherit from the theme (spec §3.7). Widgets not yet moved to the
 * design language still inherit the theme's colours.
 *
 * Kept small on purpose: helpers are added when a real widget needs them (STRATEGY §3, principle 4).
 */
final class Style_Controls {

	/**
	 * A colour bound to a custom property. Empty by default, so the stylesheet's fallback applies
	 * (a design token); the kit's global colours stay one click away in the picker.
	 *
	 * @param \Elementor\Controls_Stack $widget   The widget.
	 * @param string                    $id       Control id.
	 * @param string                    $label    Translated label.
	 * @param string                    $property Custom property, e.g. `--clad-probe-color`.
	 */
	public static function color( $widget, string $id, string $label, string $property ): void {
		$widget->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}}' => $property . ': {{VALUE}};' ),
			)
		);
	}

	/**
	 * The design language's widget-wide choices (spec §3.7): one of the widget's three designs, a
	 * light or dark colour scheme, and the accent. They make the first section of its Style tab.
	 *
	 * The design and the scheme are classes on Elementor's wrapper (`clad-design-outline`,
	 * `clad-scheme-dark`), which the stylesheets read. The accent writes `--clad-accent-color`, which
	 * every tint derives from.
	 *
	 * @param \Elementor\Controls_Stack $widget  The widget.
	 * @param array<string, string>     $designs Design key => translated name, the default first. Its
	 *                                           other keys match the manifest's `designs`.
	 */
	public static function design( $widget, array $designs = array() ): void {
		$widget->start_controls_section(
			'section_style_design',
			array(
				'label' => __( 'Design', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		if ( count( $designs ) > 1 ) {
			$widget->add_control(
				'design',
				array(
					'label'        => __( 'Design', 'clean-addons-for-elementor' ),
					'type'         => Controls_Manager::SELECT,
					'default'      => (string) array_key_first( $designs ),
					'options'      => $designs,
					'prefix_class' => 'clad-design-',
				)
			);
		}
		$widget->add_control(
			'scheme',
			array(
				'label'        => __( 'Colour scheme', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'light',
				'options'      => array(
					'light' => __( 'Light', 'clean-addons-for-elementor' ),
					'dark'  => __( 'Dark', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-scheme-',
				'description'  => __( 'Dark suits a dark section or a dark site.', 'clean-addons-for-elementor' ),
			)
		);
		self::color( $widget, 'accent', __( 'Accent colour', 'clean-addons-for-elementor' ), '--clad-accent-color' );
		$widget->end_controls_section();
	}

	/**
	 * Typography for an element. Empty by default, so the theme's fonts apply; the kit's global
	 * fonts stay one click away.
	 *
	 * @param \Elementor\Controls_Stack $widget   The widget.
	 * @param string                    $id       Control id.
	 * @param string                    $selector Element selector inside the wrapper, e.g. `.clad-probe__label`.
	 * @param string                    $label    Translated label, needed when a section has more than one
	 *                                            (otherwise each reads "Typography").
	 */
	public static function typography( $widget, string $id, string $selector, string $label = '' ): void {
		$args = array(
			'name'     => $id,
			'selector' => '{{WRAPPER}} ' . $selector,
		);
		if ( '' !== $label ) {
			$args['label'] = $label;
		}
		$widget->add_group_control( Group_Control_Typography::get_type(), $args );
	}

	/**
	 * A responsive length (a width, a gap, an icon size) bound to a custom property.
	 *
	 * @param \Elementor\Controls_Stack $widget   The widget.
	 * @param string                    $id       Control id.
	 * @param string                    $label    Translated label.
	 * @param string                    $property Custom property, e.g. `--clad-specs-gap`.
	 * @param string[]                  $units    Units offered, the first is the default.
	 */
	public static function size( $widget, string $id, string $label, string $property, array $units = array( 'px', 'em', 'rem' ) ): void {
		$range = array(
			'px'  => array(
				'min' => 0,
				'max' => 200,
			),
			'em'  => array(
				'min'  => 0,
				'max'  => 10,
				'step' => 0.1,
			),
			'rem' => array(
				'min'  => 0,
				'max'  => 10,
				'step' => 0.1,
			),
			'%'   => array(
				'min' => 0,
				'max' => 100,
			),
		);
		$widget->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => $units,
				'range'      => array_intersect_key( $range, array_flip( $units ) ),
				'selectors'  => array( '{{WRAPPER}}' => $property . ': {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Responsive padding (or margin) bound to a custom property.
	 *
	 * @param \Elementor\Controls_Stack $widget   The widget.
	 * @param string                    $id       Control id.
	 * @param string                    $label    Translated label.
	 * @param string                    $property Custom property, e.g. `--clad-probe-padding`.
	 */
	public static function spacing( $widget, string $id, string $label, string $property ): void {
		$widget->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array( '{{WRAPPER}}' => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}
}
