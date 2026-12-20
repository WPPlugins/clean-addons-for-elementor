<?php
/**
 * Chart, legacy widget (docs/widgets/chart.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Chart;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * Numbers from the spreadsheet window, drawn on a canvas by Chart.js, with a data table from the same
 * numbers. Controls that change the drawing re-render the widget, since a canvas can't follow CSS.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'chart';

	/**
	 * How many colours the Style tab offers. They repeat after the last.
	 */
	const COLOURS = 8;

	/**
	 * Types: value => translated name of the type.
	 *
	 * @return array<string, string>
	 */
	public static function types(): array {
		return array(
			'bar'      => __( 'Bar chart', 'clean-addons-for-elementor' ),
			'line'     => __( 'Line chart', 'clean-addons-for-elementor' ),
			'area'     => __( 'Area chart', 'clean-addons-for-elementor' ),
			'pie'      => __( 'Pie chart', 'clean-addons-for-elementor' ),
			'doughnut' => __( 'Doughnut chart', 'clean-addons-for-elementor' ),
			'radar'    => __( 'Radar chart', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * What a new chart shows.
	 *
	 * @return array{columns: array<mixed>, head: list<string>, rows: list<list<string>>}
	 */
	public static function sample(): array {
		return array(
			'columns' => array(),
			'head'    => array(
				__( 'Quarter', 'clean-addons-for-elementor' ),
				__( 'Sales', 'clean-addons-for-elementor' ),
				__( 'Costs', 'clean-addons-for-elementor' ),
			),
			'rows'    => array(
				array( __( 'Q1', 'clean-addons-for-elementor' ), '120', '80' ),
				array( __( 'Q2', 'clean-addons-for-elementor' ), '150', '95' ),
				array( __( 'Q3', 'clean-addons-for-elementor' ), '180', '110' ),
				array( __( 'Q4', 'clean-addons-for-elementor' ), '210', '125' ),
			),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->chart_controls();
		$this->axis_controls();
		$this->number_controls();
		$this->access_controls();
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);
		// The canvas reads the design's shapes and colours when it draws, so a change redraws it.
		foreach ( array( 'design', 'scheme', 'accent' ) as $id ) {
			$this->update_control( $id, array( 'render_type' => 'template' ) );
		}
		$this->style_controls();
	}

	/**
	 * Content tab: the data and the chart's shape.
	 */
	private function chart_controls(): void {
		$this->start_controls_section(
			'section_data',
			array( 'label' => __( 'Data', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'data',
			array(
				'type'    => Data_Control::TYPE,
				'default' => self::sample(),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_chart',
			array( 'label' => __( 'Chart', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bar',
				'options' => array(
					'bar'      => __( 'Bar', 'clean-addons-for-elementor' ),
					'line'     => _x( 'Line', 'chart type', 'clean-addons-for-elementor' ),
					'area'     => __( 'Area', 'clean-addons-for-elementor' ),
					'pie'      => __( 'Pie', 'clean-addons-for-elementor' ),
					'doughnut' => __( 'Doughnut', 'clean-addons-for-elementor' ),
					'radar'    => __( 'Radar', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'direction',
			array(
				'label'     => __( 'Bars', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'vertical',
				'options'   => array(
					'vertical'   => __( 'Vertical', 'clean-addons-for-elementor' ),
					'horizontal' => __( 'Horizontal', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'type' => 'bar' ),
			)
		);
		$this->add_control(
			'stacked',
			array(
				'label'     => __( 'Stacked', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'type' => array( 'bar', 'area' ) ),
			)
		);
		$this->add_control(
			'smooth',
			array(
				'label'     => __( 'Smooth lines', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'type' => array( 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'points',
			array(
				'label'     => __( 'Points', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'type' => array( 'line', 'area', 'radar' ) ),
			)
		);
		$this->add_control(
			'bar_width',
			array(
				'label'       => __( 'Bar width', 'clean-addons-for-elementor' ),
				'description' => __( 'How much of each label\'s space its bars fill.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'condition'   => array( 'type' => 'bar' ),
			)
		);
		$this->add_control(
			'bar_radius',
			array(
				'label'       => __( 'Corner radius', 'clean-addons-for-elementor' ),
				'description' => __( 'Empty: as the design.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'condition'   => array( 'type' => 'bar' ),
			)
		);
		$this->add_control(
			'hole',
			array(
				'label'      => __( 'Hole size', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 10,
						'max' => 90,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 60,
				),
				'condition'  => array( 'type' => 'doughnut' ),
			)
		);
		$this->add_control(
			'reverse',
			array(
				'label'       => __( 'Reverse order', 'clean-addons-for-elementor' ),
				'description' => __( 'The last label comes first, on the chart and in its data table.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 150,
						'max' => 900,
					),
					'vh' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => '--clad-chart-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'legend',
			array(
				'label'     => __( 'Legend', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'    => __( 'Top', 'clean-addons-for-elementor' ),
					'bottom' => __( 'Bottom', 'clean-addons-for-elementor' ),
					'start'  => __( 'Start', 'clean-addons-for-elementor' ),
					'end'    => __( 'End', 'clean-addons-for-elementor' ),
					'none'   => __( 'None', 'clean-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'numbers',
			array(
				'label'       => __( 'Numbers on the chart', 'clean-addons-for-elementor' ),
				'description' => __( 'A number that has no room is left out. The tooltip and the data table still have it.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'numbers_as',
			array(
				'label'     => __( 'Show as', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'value',
				'options'   => array(
					'value'   => __( 'Value', 'clean-addons-for-elementor' ),
					'percent' => __( 'Percentage', 'clean-addons-for-elementor' ),
				),
				'condition' => array(
					'numbers' => 'yes',
					'type'    => array( 'pie', 'doughnut' ),
				),
			)
		);
		$this->add_control(
			'tooltips',
			array(
				'label'   => __( 'Tooltips', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'       => __( 'Animate on first view', 'clean-addons-for-elementor' ),
				'description' => __( 'Off for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'       => __( 'Animation length', 'clean-addons-for-elementor' ),
				'description' => __( 'In milliseconds. Empty: one second.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'ms' ),
				'range'       => array(
					'ms' => array(
						'min'  => 200,
						'max'  => 3000,
						'step' => 100,
					),
				),
				'condition'   => array( 'animate' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: titles, limits and grid lines.
	 */
	private function axis_controls(): void {
		$this->start_controls_section(
			'section_axes',
			array(
				'label'     => __( 'Axes', 'clean-addons-for-elementor' ),
				'condition' => array( 'type' => array( 'bar', 'line', 'area', 'radar' ) ),
			)
		);
		$this->add_control(
			'label_title',
			array(
				'label'     => __( 'Labels axis title', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'type' => array( 'bar', 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'value_title',
			array(
				'label'     => __( 'Values axis title', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'type' => array( 'bar', 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'min',
			array(
				'label'       => __( 'Lowest value', 'clean-addons-for-elementor' ),
				'description' => __( 'Empty follows the data.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
			)
		);
		$this->add_control(
			'max',
			array(
				'label'       => __( 'Highest value', 'clean-addons-for-elementor' ),
				'description' => __( 'Empty follows the data.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
			)
		);
		$this->add_control(
			'axis_labels',
			array(
				'label'     => __( 'Labels along their axis', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'axis_values',
			array(
				'label'   => __( 'Numbers along their axis', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'grid',
			array(
				'label'     => __( 'Grid lines', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'grid_labels',
			array(
				'label'       => __( 'Lines between labels', 'clean-addons-for-elementor' ),
				'description' => __( 'Across the chart, one for each label.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'condition'   => array(
					'grid' => 'yes',
					'type' => array( 'bar', 'line', 'area' ),
				),
			)
		);
		$this->add_control(
			'grid_width',
			array(
				'label'       => __( 'Line thickness', 'clean-addons-for-elementor' ),
				'description' => __( 'Of the grid lines.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 1,
						'max' => 4,
					),
				),
				'condition'   => array( 'grid' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how numbers read, on the axes, in tooltips and in the data table.
	 */
	private function number_controls(): void {
		$this->start_controls_section(
			'section_numbers',
			array( 'label' => __( 'Number format', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'thousands',
			array(
				'label'   => __( 'Thousands separator', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'decimals',
			array(
				'label'       => __( 'Decimals', 'clean-addons-for-elementor' ),
				'description' => __( 'Empty shows each number as typed.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 6,
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label'   => __( 'Before the number', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'   => __( 'After the number', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: what people who can't see the chart get.
	 */
	private function access_controls(): void {
		$this->start_controls_section(
			'section_access',
			array( 'label' => __( 'Accessibility', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'summary',
			array(
				'label'       => __( 'Text summary', 'clean-addons-for-elementor' ),
				'description' => __( 'What the chart shows, for screen readers. Empty says its type, series and labels.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'data_table',
			array(
				'label'   => __( 'Data table', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sr',
				'options' => array(
					'sr'      => __( 'For screen readers only', 'clean-addons-for-elementor' ),
					'visible' => __( 'Visible, under the chart', 'clean-addons-for-elementor' ),
					'none'    => __( 'None', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Card', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		// The gaps between shapes and the rings round points show the card, so it redraws.
		$this->canvas_colour( 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-chart-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-chart-border' );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-chart-radius', array( 'px', 'em' ) );
		Style_Controls::spacing( $this, 'card_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-chart-padding' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_colours',
			array(
				'label' => __( 'Colours', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'colours_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Series take these in order, and pie and doughnut slices too. Empty uses the accent first, then colours chosen to stay apart, and they repeat after the last.', 'clean-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		for ( $i = 1; $i <= self::COLOURS; $i++ ) {
			$this->canvas_colour(
				'colour_' . $i,
				/* translators: %d: position of the colour. */
				sprintf( __( 'Colour %d', 'clean-addons-for-elementor' ), $i ),
				'--clad-chart-c' . $i
			);
		}
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text and grid', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$redraw = array( 'render_type' => 'template' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'           => 'text',
				'selector'       => '{{WRAPPER}} .clad-chart__plot',
				// What a canvas can draw. Elementor's own setting, not a query.
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
				'exclude'        => array( 'text_transform', 'text_decoration', 'line_height', 'letter_spacing', 'word_spacing' ),
				'fields_options' => array(
					'font_family' => $redraw,
					'font_size'   => $redraw,
					'font_weight' => $redraw,
					'font_style'  => $redraw,
				),
			)
		);
		$this->canvas_colour( 'text_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-chart-text' );
		$this->canvas_colour( 'grid_color', __( 'Grid colour', 'clean-addons-for-elementor' ), '--clad-chart-grid' );
		$this->canvas_colour( 'number_color', __( 'Numbers on the chart', 'clean-addons-for-elementor' ), '--clad-chart-number' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_table',
			array(
				'label'     => __( 'Data table', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'data_table' => 'visible' ),
			)
		);
		Style_Controls::typography( $this, 'table_typography', '.clad-chart__table' );
		Style_Controls::color( $this, 'table_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-chart-table-border' );
		$this->end_controls_section();
	}

	/**
	 * A colour the canvas draws with: the script reads it, so a change redraws the widget.
	 *
	 * @param string $id       Control id.
	 * @param string $label    Translated label.
	 * @param string $property Custom property.
	 */
	private function canvas_colour( string $id, string $label, string $property ): void {
		$this->add_control(
			$id,
			array(
				'label'       => $label,
				'type'        => Controls_Manager::COLOR,
				'render_type' => 'template',
				'selectors'   => array( '{{WRAPPER}}' => $property . ': {{VALUE}};' ),
			)
		);
	}

	/**
	 * Prints the chart.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['series'] || array() === $view['labels'] ) {
			$this->render_empty( __( 'Add numbers with "Edit data" in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$hints = array();
			if ( $view['extra'] ) {
				$hints[] = __( 'A pie or doughnut shows the first series only.', 'clean-addons-for-elementor' );
			}
			if ( $view['skipped'] > 0 ) {
				$hints[] = sprintf(
					/* translators: %d: number of cells. */
					_n( '%d cell isn\'t a number, so it was left out.', '%d cells aren\'t numbers, so they were left out.', $view['skipped'], 'clean-addons-for-elementor' ),
					$view['skipped']
				);
			}
			$view['hint'] = implode( ' ', $hints );
		}
		$this->render_template( 'chart', $view );
	}

	/**
	 * Template values from settings. Choices are whitelisted, numbers are numbers, and text is
	 * escaped where the template prints it. The canvas draws text as text, never as HTML.
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$data  = Data::read( $settings['data'] ?? null );
		$types = self::types();
		$type  = (string) ( $settings['type'] ?? '' );
		$type  = isset( $types[ $type ] ) ? $type : 'bar';
		// Rings of slices can't be told apart, so a pie or doughnut shows one series.
		$extra = in_array( $type, array( 'pie', 'doughnut' ), true ) && count( $data['series'] ) > 1;
		if ( $extra ) {
			$data['series'] = array_slice( $data['series'], 0, 1 );
		}
		// Reversed here, so the chart, its legend, its summary and its data table all read the same way.
		if ( 'yes' === ( $settings['reverse'] ?? '' ) ) {
			$data['labels'] = array_reverse( $data['labels'] );
			foreach ( $data['series'] as $i => $one ) {
				$data['series'][ $i ]['values'] = array_reverse( $one['values'] );
			}
		}
		$legend = (string) ( $settings['legend'] ?? '' );
		$legend = in_array( $legend, array( 'top', 'bottom', 'start', 'end', 'none' ), true ) ? $legend : 'top';
		$table  = (string) ( $settings['data_table'] ?? '' );
		$table  = in_array( $table, array( 'sr', 'visible', 'none' ), true ) ? $table : 'sr';
		$number = self::number_format( $settings );
		$hole   = self::size( $settings['hole'] ?? null, 10, 90 );
		$width  = self::size( $settings['bar_width'] ?? null, 10, 100 );
		$radius = self::size( $settings['bar_radius'] ?? null, 0, 40 );
		$round  = in_array( $type, array( 'pie', 'doughnut' ), true );

		$series = array();
		$cells  = array();
		foreach ( $data['series'] as $one ) {
			$series[] = array(
				'name'   => $one['name'],
				'values' => $one['values'],
			);
			$cells[]  = array(
				'name'  => $one['name'],
				'cells' => array_map(
					static function ( $value ) use ( $number ) {
						return null === $value ? '–' : self::format( $value, $number );
					},
					$one['values']
				),
			);
		}

		$summary = Data::text( $settings['summary'] ?? '' );

		return array(
			'id'      => 'clad-chart-' . $id,
			'summary' => '' !== $summary ? $summary : self::auto_summary( $types[ $type ], $data ),
			'table'   => 'none' === $table ? '' : $table,
			'heading' => $data['heading'],
			'labels'  => $data['labels'],
			'series'  => $cells,
			// Printed here, so it takes its place before the chart is drawn and nothing moves. Its
			// buttons work once the script draws.
			'legend'  => array(
				'name'    => $round ? __( 'Show or hide slices', 'clean-addons-for-elementor' ) : __( 'Show or hide series', 'clean-addons-for-elementor' ),
				'items'   => 'none' === $legend ? array() : ( $round ? $data['labels'] : array_column( $data['series'], 'name' ) ),
				'first'   => in_array( $legend, array( 'top', 'start' ), true ),
				'colours' => self::COLOURS,
			),
			'skipped' => array_sum( array_column( $data['series'], 'wrong' ) ),
			'extra'   => $extra,
			'hint'    => '',
			'config'  => array(
				'type'       => $type,
				'labels'     => $data['labels'],
				'series'     => $series,
				'horizontal' => 'horizontal' === ( $settings['direction'] ?? '' ),
				'stacked'    => in_array( $type, array( 'bar', 'area' ), true ) && 'yes' === ( $settings['stacked'] ?? '' ),
				'smooth'     => 'yes' === ( $settings['smooth'] ?? '' ),
				'points'     => 'yes' === ( $settings['points'] ?? '' ),
				'hole'       => null !== $hole ? $hole : 60,
				'barWidth'   => $width,
				// Empty: the design's corners.
				'barRadius'  => $radius,
				'numbers'    => 'yes' === ( $settings['numbers'] ?? '' ),
				'numbersAs'  => $round && 'percent' === ( $settings['numbers_as'] ?? '' ) ? 'percent' : 'value',
				'legend'     => $legend,
				'tooltips'   => 'yes' === ( $settings['tooltips'] ?? '' ),
				'animate'    => 'yes' === ( $settings['animate'] ?? '' ),
				'duration'   => self::size( $settings['duration'] ?? null, 200, 3000 ) ?? 1000,
				'grid'       => 'yes' === ( $settings['grid'] ?? '' ),
				'gridLabels' => 'yes' === ( $settings['grid_labels'] ?? '' ),
				'gridWidth'  => self::size( $settings['grid_width'] ?? null, 1, 4 ) ?? 1,
				'axisLabels' => 'yes' === ( $settings['axis_labels'] ?? '' ),
				'axisValues' => 'yes' === ( $settings['axis_values'] ?? '' ),
				'labelTitle' => Data::text( $settings['label_title'] ?? '' ),
				'valueTitle' => Data::text( $settings['value_title'] ?? '' ),
				'min'        => self::limit( $settings['min'] ?? null ),
				'max'        => self::limit( $settings['max'] ?? null ),
				'number'     => $number,
			),
		);
	}

	/**
	 * A slider's size within its range, or null when it's empty.
	 *
	 * @param mixed $setting Slider setting.
	 * @param int   $min     Smallest size.
	 * @param int   $max     Largest size.
	 */
	private static function size( $setting, int $min, int $max ): ?int {
		$size = is_array( $setting ) ? ( $setting['size'] ?? null ) : null;
		return is_numeric( $size ) ? (int) max( $min, min( $max, (float) $size ) ) : null;
	}

	/**
	 * A lowest or highest value, or null to follow the data.
	 *
	 * @param mixed $value Setting.
	 */
	private static function limit( $value ): ?float {
		return is_numeric( $value ) ? (float) $value : null;
	}

	/**
	 * The number format, with the site's own separators.
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @return array{grouping: bool, decimals: int|null, prefix: string, suffix: string, group: string, point: string}
	 */
	private static function number_format( array $settings ): array {
		global $wp_locale;
		$decimals = $settings['decimals'] ?? null;
		$group    = isset( $wp_locale->number_format['thousands_sep'] ) ? (string) $wp_locale->number_format['thousands_sep'] : ',';
		$point    = isset( $wp_locale->number_format['decimal_point'] ) ? (string) $wp_locale->number_format['decimal_point'] : '.';

		return array(
			'grouping' => 'yes' === ( $settings['thousands'] ?? '' ),
			'decimals' => is_numeric( $decimals ) ? max( 0, min( 6, (int) $decimals ) ) : null,
			// Not trimmed: a space between the number and its unit is on purpose.
			'prefix'   => is_scalar( $settings['prefix'] ?? null ) ? (string) $settings['prefix'] : '',
			'suffix'   => is_scalar( $settings['suffix'] ?? null ) ? (string) $settings['suffix'] : '',
			// WordPress can give an entity here, which the canvas would draw as it is.
			'group'    => html_entity_decode( $group, ENT_QUOTES, 'UTF-8' ),
			'point'    => html_entity_decode( $point, ENT_QUOTES, 'UTF-8' ),
		);
	}

	/**
	 * A number as the script's tooltips and axes write it.
	 *
	 * @param float                                                                                                   $value  The number.
	 * @param array{grouping: bool, decimals: int|null, prefix: string, suffix: string, group: string, point: string} $number The format.
	 */
	public static function format( float $value, array $number ): string {
		$size = abs( $value );
		$text = null === $number['decimals']
			? rtrim( rtrim( number_format( $size, 10, '.', '' ), '0' ), '.' )
			: number_format( $size, $number['decimals'], '.', '' );

		$parts = explode( '.', $text );
		$whole = $number['grouping'] ? (string) preg_replace( '/\B(?=(\d{3})+(?!\d))/', $number['group'], $parts[0] ) : $parts[0];

		return ( $value < 0 ? '-' : '' ) . $number['prefix'] . $whole . ( isset( $parts[1] ) ? $number['point'] . $parts[1] : '' ) . $number['suffix'];
	}

	/**
	 * A summary from the data, when the editor gives none.
	 *
	 * @param string                                                                                                                $type The type's name.
	 * @param array{heading: string, labels: list<string>, series: list<array{name: string, values: list<float|null>, wrong: int}>} $data The data.
	 */
	private static function auto_summary( string $type, array $data ): string {
		$names = array_map(
			static function ( $one ) {
				return $one['name'];
			},
			$data['series']
		);
		$count = count( $data['labels'] );
		if ( 0 === $count ) {
			return $type;
		}
		return sprintf(
			/* translators: 1: type of chart, 2: list of series names, 3: first label, 4: last label. */
			__( '%1$s: %2$s, from %3$s to %4$s.', 'clean-addons-for-elementor' ),
			$type,
			wp_sprintf_l( '%l', $names ),
			$data['labels'][0],
			$data['labels'][ $count - 1 ]
		);
	}
}
