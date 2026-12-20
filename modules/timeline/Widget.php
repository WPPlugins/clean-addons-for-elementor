<?php
/**
 * Timeline, legacy widget (docs/widgets/timeline.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Timeline;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A story as an ordered list: a marker, a date or label, and a card with an image, a title and text
 * per item. Alternating, one-sided or horizontal per breakpoint. The connector and markers are CSS
 * only; the script adds the horizontal layout's arrows and the optional reveal.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'timeline';

	/**
	 * Image sizes an item's image can use.
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'large', 'full' );

	/**
	 * Reveal effects on scroll. None by default.
	 */
	const REVEALS = array( 'fade', 'slide' );

	/**
	 * Marker types: value => translated label.
	 *
	 * @return array<string, string>
	 */
	public static function markers(): array {
		return array(
			'dot'    => __( 'Dot', 'clean-addons-for-elementor' ),
			'number' => __( 'Number', 'clean-addons-for-elementor' ),
			'icon'   => __( 'Icon', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * Allowed title tags.
	 *
	 * @return string[]
	 */
	public static function title_tags(): array {
		return array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' );
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->layout_controls();
		$this->style_controls();
	}

	/**
	 * Content tab: the items.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_items',
			array( 'label' => __( 'Items', 'clean-addons-for-elementor' ) )
		);

		$items = new Repeater();
		$items->add_control(
			'label',
			array(
				'label'       => __( 'Date or label', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$items->add_control(
			'sublabel',
			array(
				'label'       => __( 'Second label', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'A smaller line under the date, such as a place.', 'clean-addons-for-elementor' ),
			)
		);
		$items->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$items->add_control(
			'text',
			array(
				'label'   => __( 'Description', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::WYSIWYG,
				'dynamic' => array( 'active' => true ),
			)
		);
		$items->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$items->add_control(
			'marker',
			array(
				'label'   => __( 'Marker', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dot',
				'options' => self::markers(),
			)
		);
		$items->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'default'   => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'condition' => array( 'marker' => 'icon' ),
			)
		);
		$items->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
				'description' => __( 'Makes the title a link.', 'clean-addons-for-elementor' ),
			)
		);
		$items->add_control(
			'color',
			array(
				'label'       => __( 'Item colour', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'For this item\'s marker, label and connector.', 'clean-addons-for-elementor' ),
				'selectors'   => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--clad-timeline-item-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{ label }} {{ title }}',
				'default'     => self::default_items(),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title tag', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array_combine( self::title_tags(), array_map( 'strtoupper', self::title_tags() ) ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image size', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'medium',
				'options' => array(
					'thumbnail' => __( 'Thumbnail', 'clean-addons-for-elementor' ),
					'medium'    => __( 'Medium', 'clean-addons-for-elementor' ),
					'large'     => __( 'Large', 'clean-addons-for-elementor' ),
					'full'      => __( 'Full', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: the layout per breakpoint, spacing and the reveal. A layout writes several custom
	 * properties at once, which the stylesheet turns into that layout (timeline.css).
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$vertical = '--clad-timeline-x: 0; --clad-timeline-flow: row; --clad-timeline-auto: minmax(0, 1fr); --clad-timeline-overflow: visible; --clad-timeline-snap: none; --clad-timeline-rows: none; ';
		$this->add_responsive_control(
			'layout',
			array(
				'label'                => __( 'Layout', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'alternate',
				'mobile_default'       => 'start',
				'options'              => array(
					'alternate'  => __( 'Alternating', 'clean-addons-for-elementor' ),
					'start'      => __( 'One side, line first', 'clean-addons-for-elementor' ),
					'end'        => __( 'One side, line last', 'clean-addons-for-elementor' ),
					'horizontal' => __( 'Horizontal', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'alternate'  => $vertical . '--clad-timeline-at: 0.5; --clad-timeline-cols: minmax(0, 1fr) auto minmax(0, 1fr); --clad-timeline-marker-col: 2; --clad-timeline-marker-row: 1; --clad-timeline-odd: 3; --clad-timeline-even: 1; --clad-timeline-label-odd: 1; --clad-timeline-label-even: 3; --clad-timeline-label-row: 1; --clad-timeline-card-row: 1; --clad-timeline-align-odd: end; --clad-timeline-align-even: start;',
					'start'      => $vertical . '--clad-timeline-at: 0; --clad-timeline-cols: auto minmax(0, 1fr); --clad-timeline-marker-col: 1; --clad-timeline-marker-row: 1 / span 2; --clad-timeline-odd: 2; --clad-timeline-even: 2; --clad-timeline-label-odd: 2; --clad-timeline-label-even: 2; --clad-timeline-label-row: 1; --clad-timeline-card-row: 2; --clad-timeline-align-odd: var(--clad-timeline-card-align, start); --clad-timeline-align-even: var(--clad-timeline-card-align, start);',
					'end'        => $vertical . '--clad-timeline-at: 1; --clad-timeline-cols: minmax(0, 1fr) auto; --clad-timeline-marker-col: 2; --clad-timeline-marker-row: 1 / span 2; --clad-timeline-odd: 1; --clad-timeline-even: 1; --clad-timeline-label-odd: 1; --clad-timeline-label-even: 1; --clad-timeline-label-row: 1; --clad-timeline-card-row: 2; --clad-timeline-align-odd: var(--clad-timeline-card-align, start); --clad-timeline-align-even: var(--clad-timeline-card-align, start);',
					'horizontal' => '--clad-timeline-x: 1; --clad-timeline-flow: column; --clad-timeline-auto: minmax(var(--clad-timeline-item-width, min(85%, 16rem)), 1fr); --clad-timeline-overflow: auto; --clad-timeline-snap: x proximity; --clad-timeline-rows: auto auto var(--clad-timeline-equal, auto); --clad-timeline-at: 0; --clad-timeline-cols: minmax(0, 1fr); --clad-timeline-marker-col: 1; --clad-timeline-marker-row: 1; --clad-timeline-odd: 1; --clad-timeline-even: 1; --clad-timeline-label-odd: 1; --clad-timeline-label-even: 1; --clad-timeline-label-row: 2; --clad-timeline-card-row: 3; --clad-timeline-align-odd: var(--clad-timeline-card-align, start); --clad-timeline-align-even: var(--clad-timeline-card-align, start);',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::size( $this, 'item_width', __( 'Item width when horizontal', 'clean-addons-for-elementor' ), '--clad-timeline-item-width', array( 'px', 'em', 'rem', '%' ) );
		$this->add_control(
			'equal_height',
			array(
				'label'     => __( 'Equal height cards when horizontal', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'selectors' => array( '{{WRAPPER}}' => '--clad-timeline-equal: 1fr;' ),
			)
		);
		$this->add_responsive_control(
			'card_align',
			array(
				'label'                => __( 'Content alignment', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors_dictionary' => array(
					'start'  => '--clad-timeline-card-align: start; --clad-timeline-image-start: 0; --clad-timeline-image-end: auto;',
					'center' => '--clad-timeline-card-align: center; --clad-timeline-image-start: auto; --clad-timeline-image-end: auto;',
					'end'    => '--clad-timeline-card-align: end; --clad-timeline-image-start: auto; --clad-timeline-image-end: 0;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::size( $this, 'item_gap', __( 'Space between items', 'clean-addons-for-elementor' ), '--clad-timeline-gap' );
		Style_Controls::size( $this, 'marker_gap', __( 'Space around the marker', 'clean-addons-for-elementor' ), '--clad-timeline-marker-gap' );
		$this->add_control(
			'reveal',
			array(
				'label'       => __( 'Reveal on scroll', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''      => __( 'None', 'clean-addons-for-elementor' ),
					'fade'  => __( 'Fade in', 'clean-addons-for-elementor' ),
					'slide' => __( 'Slide in', 'clean-addons-for-elementor' ),
				),
				'separator'   => 'before',
				'description' => __( 'Plays on the published page, not while editing. Stays still for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab: typography, colours, spacing, borders, states (spec §3.7).
	 */
	private function style_controls(): void {
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);

		$this->start_controls_section(
			'section_style_markers',
			array(
				'label' => __( 'Markers', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'marker_shape',
			array(
				'label'                => __( 'Shape', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'circle',
				'options'              => array(
					'circle'  => __( 'Circle', 'clean-addons-for-elementor' ),
					'rounded' => __( 'Rounded square', 'clean-addons-for-elementor' ),
					'square'  => __( 'Square', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'circle'  => '50%',
					'rounded' => '25%',
					'square'  => '0',
				),
				'selectors'            => array( '{{WRAPPER}}' => '--clad-timeline-marker-radius: {{VALUE}};' ),
			)
		);
		Style_Controls::size( $this, 'marker_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-timeline-marker-size' );
		Style_Controls::size( $this, 'icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-timeline-icon-size' );
		Style_Controls::size( $this, 'marker_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-timeline-marker-border-width', array( 'px' ) );
		Style_Controls::typography( $this, 'marker_typography', '.clad-timeline__marker' );

		$this->start_controls_tabs( 'marker_states' );
		$this->start_controls_tab( 'marker_normal', array( 'label' => __( 'Normal', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'marker_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-marker-color' );
		Style_Controls::color( $this, 'marker_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-timeline-marker-bg' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'marker_hover', array( 'label' => __( 'Hover', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'marker_hover_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-marker-hover-color' );
		Style_Controls::color( $this, 'marker_hover_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-timeline-marker-hover-bg' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_line',
			array(
				'label' => __( 'Connector', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'line_style',
			array(
				'label'     => __( 'Style', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => array(
					'solid'  => __( 'Solid', 'clean-addons-for-elementor' ),
					'dashed' => __( 'Dashed', 'clean-addons-for-elementor' ),
					'dotted' => __( 'Dotted', 'clean-addons-for-elementor' ),
					'none'   => __( 'None', 'clean-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--clad-timeline-line-style: {{VALUE}};' ),
			)
		);
		Style_Controls::color( $this, 'line_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-line-color' );
		Style_Controls::size( $this, 'line_width', __( 'Thickness', 'clean-addons-for-elementor' ), '--clad-timeline-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'line_gap', __( 'Space around markers', 'clean-addons-for-elementor' ), '--clad-timeline-line-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_labels',
			array(
				'label' => __( 'Dates and labels', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'label_typography', '.clad-timeline__label', __( 'Label typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'label_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-label-color' );
		$this->add_control(
			'sublabel_heading',
			array(
				'label'     => __( 'Second label', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		Style_Controls::typography( $this, 'sublabel_typography', '.clad-timeline__sublabel', __( 'Second label typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'sublabel_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-sublabel-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_cards',
			array(
				'label' => __( 'Cards', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-timeline-card-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-timeline-card-border' );
		Style_Controls::size( $this, 'card_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-timeline-card-border-width', array( 'px' ) );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-timeline-card-radius' );
		Style_Controls::spacing( $this, 'card_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-timeline-card-padding' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-timeline__card',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_image',
			array(
				'label' => __( 'Images', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'image_width', __( 'Width', 'clean-addons-for-elementor' ), '--clad-timeline-image-width', array( 'px', 'em', '%' ) );
		Style_Controls::size( $this, 'image_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-timeline-image-radius' );
		Style_Controls::size( $this, 'image_gap', __( 'Space below', 'clean-addons-for-elementor' ), '--clad-timeline-image-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_titles',
			array(
				'label' => __( 'Titles', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-timeline__title' );
		Style_Controls::color( $this, 'title_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-title-color' );
		Style_Controls::color( $this, 'title_hover_color', __( 'Link colour on hover', 'clean-addons-for-elementor' ), '--clad-timeline-title-hover-color' );
		Style_Controls::size( $this, 'title_gap', __( 'Space below', 'clean-addons-for-elementor' ), '--clad-timeline-title-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Descriptions', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'text_typography', '.clad-timeline__text' );
		Style_Controls::color( $this, 'text_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-text-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label' => __( 'Arrows', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'arrow_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-timeline-arrow-size' );
		$this->start_controls_tabs( 'arrow_states' );
		$this->start_controls_tab( 'arrow_normal', array( 'label' => __( 'Normal', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'arrow_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-arrow-color' );
		Style_Controls::color( $this, 'arrow_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-timeline-arrow-bg' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'arrow_hover', array( 'label' => __( 'Hover', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'arrow_hover_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-timeline-arrow-hover-color' );
		Style_Controls::color( $this, 'arrow_hover_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-timeline-arrow-hover-bg' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['items'] ) {
			$this->render_empty( __( 'Add items in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		foreach ( $view['items'] as $i => $item ) {
			$html = 'icon' === $item['marker'] ? Icons::html( $item['icon'] ) : '';
			// A missing icon falls back to the dot.
			$view['items'][ $i ]['marker']      = 'icon' === $item['marker'] && '' === $html ? 'dot' : $item['marker'];
			$view['items'][ $i ]['marker_html'] = $html;
		}
		$this->render_template( 'timeline', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, rich
	 * text for wp_kses_post() or a URL for esc_url().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$tag     = (string) ( $settings['title_tag'] ?? '' );
		$size    = (string) ( $settings['image_size'] ?? '' );
		$reveal  = (string) ( $settings['reveal'] ?? '' );
		$markers = self::markers();
		$items   = array();

		foreach ( is_array( $settings['items'] ?? null ) ? $settings['items'] : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$label  = self::text( $raw['label'] ?? '' );
			$second = self::text( $raw['sublabel'] ?? '' );
			$title  = self::text( $raw['title'] ?? '' );
			$text   = is_scalar( $raw['text'] ?? null ) ? trim( (string) $raw['text'] ) : '';
			$image  = self::image( $raw['image'] ?? null );
			$bare   = '' === trim( wp_strip_all_tags( $text ) );
			if ( '' === $label && '' === $second && '' === $title && $bare && 0 === $image['id'] && '' === $image['url'] ) {
				continue;
			}
			$marker = (string) ( $raw['marker'] ?? '' );
			$link   = is_array( $raw['link'] ?? null ) ? $raw['link'] : array();

			$items[] = array(
				'key'      => preg_replace( '/[^a-z0-9]/i', '', self::text( $raw['_id'] ?? '' ) ),
				'number'   => (string) ( count( $items ) + 1 ),
				'label'    => $label,
				'sublabel' => $second,
				'title'    => $title,
				'text'     => $bare ? '' : wpautop( $text ),
				'image'    => $image,
				'marker'   => isset( $markers[ $marker ] ) ? $marker : 'dot',
				'icon'     => $raw['icon'] ?? null,
				'url'      => self::url( $link['url'] ?? '' ),
				'external' => ! empty( $link['is_external'] ),
				'nofollow' => ! empty( $link['nofollow'] ),
			);
		}

		return array(
			'id'         => 'clad-timeline-' . preg_replace( '/[^a-z0-9]/i', '', $id ),
			'title_tag'  => in_array( $tag, self::title_tags(), true ) ? $tag : 'h3',
			'image_size' => in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'medium',
			'reveal'     => in_array( $reveal, self::REVEALS, true ) ? $reveal : '',
			'items'      => $items,
		);
	}

	/**
	 * An item's image: an attachment, or a safe address where a dynamic tag gives only that.
	 *
	 * @param mixed $image Saved image.
	 * @return array{id: int, url: string}
	 */
	private static function image( $image ): array {
		$image = is_array( $image ) ? $image : array();
		return array(
			'id'  => absint( $image['id'] ?? 0 ),
			'url' => self::url( $image['url'] ?? '' ),
		);
	}

	/**
	 * What a marker's icon or an item's image may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function media_kses(): array {
		return array_merge(
			Icons::kses(),
			array(
				'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
			)
		);
	}

	/**
	 * A text setting, trimmed.
	 *
	 * @param mixed $value Saved value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * A link target, or '' when empty or unsafe: esc_url_raw() drops `javascript:`, `data:` and
	 * other protocols WordPress doesn't allow (spec §4).
	 *
	 * @param mixed $url Saved URL.
	 */
	private static function url( $url ): string {
		$url = self::text( $url );
		return '' !== $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * Items a new widget starts with.
	 *
	 * @return list<array<string, string>>
	 */
	private static function default_items(): array {
		return array(
			array(
				'label' => __( 'Spring', 'clean-addons-for-elementor' ),
				'title' => __( 'It starts with an idea', 'clean-addons-for-elementor' ),
				'text'  => __( 'Say what happened, and why it mattered.', 'clean-addons-for-elementor' ),
			),
			array(
				'label' => __( 'Summer', 'clean-addons-for-elementor' ),
				'title' => __( 'The first real step', 'clean-addons-for-elementor' ),
				'text'  => __( 'Each item can have an image, an icon and its own colour.', 'clean-addons-for-elementor' ),
			),
			array(
				'label' => __( 'Autumn', 'clean-addons-for-elementor' ),
				'title' => __( 'Where things stand today', 'clean-addons-for-elementor' ),
				'text'  => __( 'Choose a layout per screen size in the Layout section.', 'clean-addons-for-elementor' ),
			),
		);
	}
}
