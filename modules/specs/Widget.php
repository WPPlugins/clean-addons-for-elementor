<?php
/**
 * Specs list, legacy widget (docs/widgets/specs.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Specs;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * Grouped label and value rows, as a description list.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'specs';

	/**
	 * Layouts: value => translated label.
	 *
	 * @return array<string, string>
	 */
	public static function layouts(): array {
		return array(
			'table' => __( 'Table', 'clean-addons-for-elementor' ),
			'list'  => __( 'Stacked', 'clean-addons-for-elementor' ),
			'cards' => __( 'Cards', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->layout_controls();
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);
		$this->style_controls();
	}

	/**
	 * Content tab: the rows, and "Show more".
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_rows',
			array( 'label' => __( 'Specifications', 'clean-addons-for-elementor' ) )
		);

		$rows = new Repeater();
		$rows->add_control(
			'type',
			array(
				'label'   => __( 'Row type', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'spec',
				'options' => array(
					'spec'  => __( 'Specification', 'clean-addons-for-elementor' ),
					'group' => __( 'Group heading', 'clean-addons-for-elementor' ),
				),
			)
		);
		$rows->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$spec_only = array( 'type' => 'spec' );
		$rows->add_control(
			'value',
			array(
				'label'       => __( 'Value', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => $spec_only,
			)
		);
		$rows->add_control(
			'unit',
			array(
				'label'     => __( 'Unit', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'condition' => $spec_only,
			)
		);
		$rows->add_control(
			'note',
			array(
				'label'       => __( 'Note', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => $spec_only,
			)
		);
		$rows->add_control(
			'mark',
			array(
				'label'       => __( 'Yes or no', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''    => __( 'Neither', 'clean-addons-for-elementor' ),
					'yes' => __( 'Yes: a check', 'clean-addons-for-elementor' ),
					'no'  => __( 'No: a cross', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'Shown before the value, or alone when there is none.', 'clean-addons-for-elementor' ),
				'condition'   => $spec_only,
			)
		);
		$rows->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
				'description' => __( 'Makes the value a link, or the label when there is no value.', 'clean-addons-for-elementor' ),
				'condition'   => $spec_only,
			)
		);
		$rows->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'condition' => $spec_only,
			)
		);

		$this->add_control(
			'rows',
			array(
				'label'       => __( 'Rows', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rows->get_controls(),
				'title_field' => '<# if ( "group" === type ) { #>— <# } #>{{ label }}',
				'default'     => self::default_rows(),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'Group heading tag', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array_combine( self::heading_tags(), array_map( 'strtoupper', self::heading_tags() ) ),
			)
		);

		$this->add_control(
			'collapse',
			array(
				'label'     => __( 'Show more', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'separator' => 'before',
			)
		);
		$collapse = array( 'collapse' => 'yes' );
		$this->add_control(
			'collapse_after',
			array(
				'label'     => __( 'Rows shown', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'default'   => 6,
				'condition' => $collapse,
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Show more text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Show more', 'clean-addons-for-elementor' ),
				'condition' => $collapse,
			)
		);
		$this->add_control(
			'less_text',
			array(
				'label'     => __( 'Show less text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Show less', 'clean-addons-for-elementor' ),
				'condition' => $collapse,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab: layout and columns of groups.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'table',
				'options' => self::layouts(),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns of groups', 'clean-addons-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '1',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-specs-columns: {{VALUE}};' ),
			)
		);
		Style_Controls::size( $this, 'label_width', __( 'Label column width', 'clean-addons-for-elementor' ), '--clad-specs-label-width', array( '%', 'px', 'em' ) );
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section: typography, colours, spacing, borders, states.
	 * Each colour defaults to the design's, and a colour set here wins over every design (specs.css).
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_cards',
			array(
				'label' => __( 'Cards', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-specs-card-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-specs-card-border' );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-specs-card-radius', array( 'px', 'em' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_groups',
			array(
				'label' => __( 'Group headings', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'heading_typography', '.clad-specs__heading' );
		Style_Controls::color( $this, 'heading_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-specs-heading-color' );
		Style_Controls::size( $this, 'group_gap', __( 'Space between groups', 'clean-addons-for-elementor' ), '--clad-specs-group-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_rows',
			array(
				'label' => __( 'Rows', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'label_typography', '.clad-specs__label', __( 'Label typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'label_color', __( 'Label colour', 'clean-addons-for-elementor' ), '--clad-specs-label-color' );
		Style_Controls::typography( $this, 'value_typography', '.clad-specs__value', __( 'Value typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'value_color', __( 'Value colour', 'clean-addons-for-elementor' ), '--clad-specs-value-color' );
		Style_Controls::color( $this, 'note_color', __( 'Note colour', 'clean-addons-for-elementor' ), '--clad-specs-note-color' );
		Style_Controls::color( $this, 'row_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-specs-row-bg' );
		Style_Controls::color( $this, 'stripe_background', __( 'Every other row\'s background', 'clean-addons-for-elementor' ), '--clad-specs-stripe-bg' );
		Style_Controls::color( $this, 'divider_color', __( 'Divider colour', 'clean-addons-for-elementor' ), '--clad-specs-divider' );
		Style_Controls::spacing( $this, 'row_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-specs-row-padding' );
		Style_Controls::size( $this, 'row_gap', __( 'Space between cards', 'clean-addons-for-elementor' ), '--clad-specs-card-gap' );
		Style_Controls::spacing( $this, 'row_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-specs-radius' );
		Style_Controls::color( $this, 'row_hover_background', __( 'Background on hover', 'clean-addons-for-elementor' ), '--clad-specs-row-hover-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icons',
			array(
				'label' => __( 'Icons', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'icon_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-specs-icon-color' );
		Style_Controls::size( $this, 'icon_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-specs-icon-size' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_marks',
			array(
				'label' => __( 'Yes and no', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'yes_color', __( 'Check colour', 'clean-addons-for-elementor' ), '--clad-specs-yes-color' );
		Style_Controls::color( $this, 'yes_background', __( 'Check background', 'clean-addons-for-elementor' ), '--clad-specs-yes-bg' );
		Style_Controls::color( $this, 'no_color', __( 'Cross colour', 'clean-addons-for-elementor' ), '--clad-specs-no-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_links',
			array(
				'label' => __( 'Links', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'link_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-specs-link-color' );
		Style_Controls::color( $this, 'link_hover_color', __( 'Colour on hover', 'clean-addons-for-elementor' ), '--clad-specs-link-hover-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_more',
			array(
				'label'     => __( 'Show more', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'collapse' => 'yes' ),
			)
		);
		Style_Controls::typography( $this, 'more_typography', '.clad-specs__more' );
		Style_Controls::color( $this, 'more_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-specs-more-color' );
		Style_Controls::color( $this, 'more_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-specs-more-bg' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['groups'] ) {
			$this->render_empty( __( 'Add rows in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		foreach ( $view['groups'] as $g => $group ) {
			foreach ( $group['rows'] as $r => $row ) {
				$view['groups'][ $g ]['rows'][ $r ]['icon'] = Icons::html( $row['icon'] );
			}
		}
		$this->render_template( 'specs', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted or text.
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id, for the "Show more" button's target.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$layouts  = self::layouts();
		$layout   = (string) ( $settings['layout'] ?? '' );
		$tag      = (string) ( $settings['heading_tag'] ?? '' );
		$collapse = 'yes' === ( $settings['collapse'] ?? '' );
		$after    = $collapse ? max( 1, (int) ( $settings['collapse_after'] ?? 6 ) ) : 0;
		$built    = Groups::build( is_array( $settings['rows'] ?? null ) ? $settings['rows'] : array(), $after );

		return array(
			'id'          => 'clad-specs-' . preg_replace( '/[^a-z0-9]/i', '', $id ),
			'layout'      => isset( $layouts[ $layout ] ) ? $layout : 'table',
			'heading_tag' => in_array( $tag, self::heading_tags(), true ) ? $tag : 'h3',
			'groups'      => $built['groups'],
			'extra'       => $built['extra'],
			'more_text'   => self::text( $settings['more_text'] ?? '', __( 'Show more', 'clean-addons-for-elementor' ) ),
			'less_text'   => self::text( $settings['less_text'] ?? '', __( 'Show less', 'clean-addons-for-elementor' ) ),
		);
	}

	/**
	 * Allowed group heading tags.
	 *
	 * @return string[]
	 */
	public static function heading_tags(): array {
		return array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' );
	}

	/**
	 * A text setting, or a fallback when empty.
	 *
	 * @param mixed  $value    Saved value.
	 * @param string $fallback Used when the value is empty.
	 */
	private static function text( $value, string $fallback ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		return '' !== $value ? $value : $fallback;
	}

	/**
	 * Rows a new widget starts with.
	 *
	 * @return list<array<string, string>>
	 */
	private static function default_rows(): array {
		return array(
			array(
				'type'  => 'group',
				'label' => __( 'Dimensions', 'clean-addons-for-elementor' ),
			),
			array(
				'type'  => 'spec',
				'label' => __( 'Width', 'clean-addons-for-elementor' ),
				'value' => '120',
				'unit'  => _x( 'cm', 'unit: centimetres', 'clean-addons-for-elementor' ),
			),
			array(
				'type'  => 'spec',
				'label' => __( 'Height', 'clean-addons-for-elementor' ),
				'value' => '75',
				'unit'  => _x( 'cm', 'unit: centimetres', 'clean-addons-for-elementor' ),
			),
			array(
				'type'  => 'spec',
				'label' => __( 'Weight', 'clean-addons-for-elementor' ),
				'value' => '18',
				'unit'  => _x( 'kg', 'unit: kilograms', 'clean-addons-for-elementor' ),
				'note'  => __( 'Without packaging', 'clean-addons-for-elementor' ),
			),
		);
	}
}
