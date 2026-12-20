<?php
/**
 * Table, legacy widget (docs/widgets/table.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Table;

use Elementor\Controls_Manager;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A real `<table>`, rendered in full by the server. The script adds sorting, search and pagination
 * on top, so every row is there without JavaScript and in print. The rows are edited in the data
 * editor (Data_Control), since a panel repeater can't hold the rows this widget is for (decisions.md).
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'table';

	/**
	 * Image sizes offered for image cells.
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'large', 'full' );

	/**
	 * What the rows-per-page menu offers, with the widget's own number added.
	 */
	const PAGE_SIZES = array( 10, 25, 50, 100 );

	/**
	 * The table a new widget starts with.
	 *
	 * @return array{columns: list<array<string, mixed>>, head: list<string>, rows: list<list<string>>}
	 */
	public static function sample(): array {
		return array(
			'columns' => array(),
			'head'    => array(
				__( 'Plan', 'clean-addons-for-elementor' ),
				__( 'Seats', 'clean-addons-for-elementor' ),
				__( 'Storage', 'clean-addons-for-elementor' ),
			),
			'rows'    => array(
				array( __( 'Starter', 'clean-addons-for-elementor' ), '1', sprintf( /* translators: %s: a number of gigabytes. */ __( '%s GB', 'clean-addons-for-elementor' ), number_format_i18n( 10 ) ) ),
				array( __( 'Team', 'clean-addons-for-elementor' ), '5', sprintf( /* translators: %s: a number of gigabytes. */ __( '%s GB', 'clean-addons-for-elementor' ), number_format_i18n( 100 ) ) ),
				array( __( 'Business', 'clean-addons-for-elementor' ), '25', sprintf( /* translators: %s: a number of terabytes. */ __( '%s TB', 'clean-addons-for-elementor' ), number_format_i18n( 1 ) ) ),
			),
		);
	}

	/**
	 * The editor's hint for a table with no rows.
	 */
	public static function empty_hint(): string {
		return __( 'Add rows with "Edit data" in the Content tab.', 'clean-addons-for-elementor' );
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->data_controls();
		$this->feature_controls();
		$this->responsive_controls();
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);
		$this->table_style_controls();
		$this->text_style_controls();
		$this->content_style_controls();
		$this->tools_style_controls();
	}

	/**
	 * Content tab: the data and the caption.
	 */
	private function data_controls(): void {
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
		$this->add_control(
			'row_headers',
			array(
				'label'       => __( 'First column is a header', 'clean-addons-for-elementor' ),
				'description' => __( 'For tables where each row is named by its first cell.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'footer_row',
			array(
				'label'       => __( 'Last row is a footer', 'clean-addons-for-elementor' ),
				'description' => __( 'For totals: it stays at the end, outside sorting, search and pages.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Caption', 'clean-addons-for-elementor' ),
				'description' => __( 'Says what the table shows.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'caption_mode',
			array(
				'label'     => __( 'Show the caption', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'above',
				'options'   => self::caption_modes(),
				'condition' => array( 'caption!' => '' ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image size in cells', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'thumbnail',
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
	 * Caption modes: value => translated label.
	 *
	 * @return array<string, string>
	 */
	public static function caption_modes(): array {
		return array(
			'above'  => __( 'Above the table', 'clean-addons-for-elementor' ),
			'below'  => __( 'Below the table', 'clean-addons-for-elementor' ),
			'hidden' => __( 'For screen readers only', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * Which columns the Column colour setting colours: value => translated label.
	 *
	 * @return array<string, string>
	 */
	public static function highlights(): array {
		return array(
			''      => __( 'None', 'clean-addons-for-elementor' ),
			'first' => __( 'First column', 'clean-addons-for-elementor' ),
			'last'  => __( 'Last column', 'clean-addons-for-elementor' ),
			'even'  => __( 'Even columns', 'clean-addons-for-elementor' ),
			'odd'   => __( 'Odd columns', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * Content tab: sorting, search, pagination, row count.
	 */
	private function feature_controls(): void {
		$this->start_controls_section(
			'section_features',
			array( 'label' => __( 'Sorting, search and pages', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'sorting',
			array(
				'label' => __( 'Sorting', 'clean-addons-for-elementor' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'sort_first',
			array(
				'label'       => __( 'Sorted at first by column', 'clean-addons-for-elementor' ),
				'description' => __( 'Its number, counting from the first column (1). Empty: in the order typed.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => Data::MAX_COLUMNS,
				'condition'   => array( 'sorting' => 'yes' ),
			)
		);
		$this->add_control(
			'sort_order',
			array(
				'label'     => __( 'Order', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'asc',
				'options'   => array(
					'asc'  => __( 'Ascending', 'clean-addons-for-elementor' ),
					'desc' => __( 'Descending', 'clean-addons-for-elementor' ),
				),
				'condition' => array(
					'sorting'     => 'yes',
					'sort_first!' => '',
				),
			)
		);
		$this->add_control(
			'search',
			array(
				'label' => __( 'Search box', 'clean-addons-for-elementor' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'pagination',
			array(
				'label' => __( 'Pagination', 'clean-addons-for-elementor' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'per_page',
			array(
				'label'     => __( 'Rows per page', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 10,
				'min'       => 1,
				'max'       => Data::MAX_ROWS,
				'condition' => array( 'pagination' => 'yes' ),
			)
		);
		$this->add_control(
			'page_menu',
			array(
				'label'       => __( 'Visitors choose rows per page', 'clean-addons-for-elementor' ),
				'description' => __( 'Adds a menu with 10, 25, 50 and 100.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'condition'   => array( 'pagination' => 'yes' ),
			)
		);
		$this->add_control(
			'row_count',
			array(
				'label'       => __( 'Row count', 'clean-addons-for-elementor' ),
				'description' => __( 'Such as "Showing 1–10 of 48".', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: the header while scrolling, and the custom properties that hide columns per
	 * device, through Elementor's breakpoints, so a site's own breakpoints work with no script.
	 */
	private function responsive_controls(): void {
		$this->start_controls_section(
			'section_responsive',
			array( 'label' => __( 'Scrolling', 'clean-addons-for-elementor' ) )
		);
		// Says which device is showing, so columns can be hidden per device through the same
		// breakpoints. Each device switches the others back on (`initial` makes the fallback apply).
		$this->add_responsive_control(
			'device',
			array(
				'type'                 => Controls_Manager::HIDDEN,
				'default'              => 'desktop',
				'tablet_default'       => 'tablet',
				'mobile_default'       => 'mobile',
				'selectors_dictionary' => array(
					'desktop' => '--clad-table-hide-desktop: none; --clad-table-hide-tablet: initial; --clad-table-hide-mobile: initial;',
					'tablet'  => '--clad-table-hide-desktop: initial; --clad-table-hide-tablet: none; --clad-table-hide-mobile: initial;',
					'mobile'  => '--clad-table-hide-desktop: initial; --clad-table-hide-tablet: initial; --clad-table-hide-mobile: none;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'sticky',
			array(
				'label'       => __( 'Sticky header', 'clean-addons-for-elementor' ),
				'description' => __( 'Keeps the header row in view while the page scrolls.', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'separator'   => 'before',
			)
		);
		$this->add_responsive_control(
			'sticky_top',
			array(
				'label'      => __( 'Distance from the top', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 300,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => '--clad-table-sticky-top: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'sticky' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab: the card, lines, spacing, alignment. Lines start as the design's own: between rows
	 * in Soft, a grid in Outline, none in Solid (its rows are told apart by colour).
	 */
	private function table_style_controls(): void {
		$this->start_controls_section(
			'section_style_table',
			array(
				'label' => __( 'Table', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'table_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-table-bg' );
		Style_Controls::color( $this, 'table_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-table-border' );
		$this->add_control(
			'borders',
			array(
				'label'                => __( 'Lines', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'separator'            => 'before',
				'options'              => array(
					''     => __( 'As the design', 'clean-addons-for-elementor' ),
					'rows' => __( 'Between rows', 'clean-addons-for-elementor' ),
					'all'  => __( 'All', 'clean-addons-for-elementor' ),
					'none' => __( 'None', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'rows' => '--clad-table-line: var(--clad-table-line-width, 1px); --clad-table-side: 0px;',
					'all'  => '--clad-table-line: var(--clad-table-line-width, 1px); --clad-table-side: var(--clad-table-line-width, 1px);',
					'none' => '--clad-table-line: 0px; --clad-table-side: 0px;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::color( $this, 'line_color', __( 'Line colour', 'clean-addons-for-elementor' ), '--clad-table-line-color' );
		Style_Controls::size( $this, 'line_width', __( 'Line thickness', 'clean-addons-for-elementor' ), '--clad-table-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-table-radius', array( 'px', 'em' ) );
		Style_Controls::spacing( $this, 'cell_padding', __( 'Cell padding', 'clean-addons-for-elementor' ), '--clad-table-padding' );
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Text alignment', 'clean-addons-for-elementor' ),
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
				// At the end, a sort arrow goes before its header's text (table.css).
				'selectors_dictionary' => array(
					'start'  => '--clad-table-align: start; --clad-table-sort-flow: row;',
					'center' => '--clad-table-align: center; --clad-table-sort-flow: row;',
					'end'    => '--clad-table-align: end; --clad-table-sort-flow: row-reverse;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab: header, rows, caption.
	 */
	private function text_style_controls(): void {
		$this->start_controls_section(
			'section_style_header',
			array(
				'label' => __( 'Header', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'header_typography', '.clad-table__table > thead > tr > th' );
		Style_Controls::color( $this, 'header_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-table-header-color' );
		Style_Controls::color( $this, 'header_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-table-header-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_rows',
			array(
				'label' => __( 'Rows', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'body_typography', '.clad-table__table > tbody > tr > *' );
		Style_Controls::color( $this, 'body_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-table-color' );
		Style_Controls::color( $this, 'row_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-table-row-bg' );
		Style_Controls::color( $this, 'even_background', __( 'Every other row\'s background', 'clean-addons-for-elementor' ), '--clad-table-even-bg' );
		Style_Controls::color( $this, 'hover_background', __( 'Row background on hover', 'clean-addons-for-elementor' ), '--clad-table-hover-bg' );
		Style_Controls::color( $this, 'hover_color', __( 'Row text on hover', 'clean-addons-for-elementor' ), '--clad-table-hover-color' );
		$this->add_control(
			'column_highlight',
			array(
				'label'     => __( 'Column colour', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => self::highlights(),
				'separator' => 'before',
			)
		);
		Style_Controls::color( $this, 'column_background', __( 'Column background', 'clean-addons-for-elementor' ), '--clad-table-col-bg' );
		Style_Controls::color( $this, 'column_color', __( 'Column text', 'clean-addons-for-elementor' ), '--clad-table-col-color' );
		foreach ( array( 'column_background', 'column_color' ) as $id ) {
			$this->update_control( $id, array( 'condition' => array( 'column_highlight!' => '' ) ) );
		}
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_footer',
			array(
				'label'     => __( 'Footer', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'footer_row' => 'yes' ),
			)
		);
		Style_Controls::typography( $this, 'footer_typography', '.clad-table__table > tfoot > tr > *' );
		Style_Controls::color( $this, 'footer_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-table-footer-color' );
		Style_Controls::color( $this, 'footer_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-table-footer-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_caption',
			array(
				'label'     => __( 'Caption', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption!' => '' ),
			)
		);
		Style_Controls::typography( $this, 'caption_typography', '.clad-table__caption' );
		Style_Controls::color( $this, 'caption_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-table-caption-color' );
		$this->end_controls_section();
	}

	/**
	 * Style tab: links, buttons, icons and images in cells.
	 */
	private function content_style_controls(): void {
		$this->start_controls_section(
			'section_style_content',
			array(
				'label' => __( 'Links, buttons, icons, images', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'link_color', __( 'Link colour', 'clean-addons-for-elementor' ), '--clad-table-link-color' );
		Style_Controls::color( $this, 'button_background', __( 'Button background', 'clean-addons-for-elementor' ), '--clad-table-button-bg' );
		Style_Controls::color( $this, 'button_color', __( 'Button text', 'clean-addons-for-elementor' ), '--clad-table-button-color' );
		Style_Controls::size( $this, 'button_radius', __( 'Button corner radius', 'clean-addons-for-elementor' ), '--clad-table-button-radius', array( 'px', 'em' ) );
		Style_Controls::color( $this, 'icon_color', __( 'Icon colour', 'clean-addons-for-elementor' ), '--clad-table-icon-color' );
		Style_Controls::size( $this, 'icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-table-icon-size' );
		Style_Controls::size( $this, 'image_width', __( 'Image width', 'clean-addons-for-elementor' ), '--clad-table-image-width' );
		$this->end_controls_section();
	}

	/**
	 * Style tab: the search box and the page buttons.
	 */
	private function tools_style_controls(): void {
		$this->start_controls_section(
			'section_style_tools',
			array(
				'label' => __( 'Search and pages', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'tools_typography', '.clad-table__tool-text' );
		Style_Controls::color( $this, 'tools_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-table-tools-color' );
		Style_Controls::color( $this, 'tools_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-table-tools-bg' );
		Style_Controls::color( $this, 'tools_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-table-tools-border' );
		Style_Controls::color( $this, 'page_background', __( 'Current page background', 'clean-addons-for-elementor' ), '--clad-table-page-bg' );
		Style_Controls::color( $this, 'page_color', __( 'Current page text', 'clean-addons-for-elementor' ), '--clad-table-page-color' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render(): void {
		$view = self::view( $this->get_settings_for_display(), (string) $this->get_id() );
		if ( ! $view['rows'] && ! $view['head'] ) {
			$this->render_empty( self::empty_hint() );
			return;
		}
		$this->render_template( 'table', $view );
	}

	/**
	 * Settings as template values: whitelisted, with each cell's classes and label worked out.
	 *
	 * @param array<string, mixed> $settings   Saved settings.
	 * @param string               $element_id Elementor's element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $element_id ): array {
		$data = Data::normalize( $settings['data'] ?? self::sample(), 'yes' === ( $settings['footer_row'] ?? '' ) );

		$caption = trim( is_scalar( $settings['caption'] ?? '' ) ? (string) ( $settings['caption'] ?? '' ) : '' );
		$mode    = (string) ( $settings['caption_mode'] ?? 'above' );
		$size    = (string) ( $settings['image_size'] ?? 'thumbnail' );
		$search  = 'yes' === ( $settings['search'] ?? '' );
		$pages   = 'yes' === ( $settings['pagination'] ?? '' );
		$count   = 'yes' === ( $settings['row_count'] ?? '' );
		$sorting = 'yes' === ( $settings['sorting'] ?? '' );
		$number  = $pages ? max( 1, absint( $settings['per_page'] ?? 10 ) ) : 0;
		$columns = count( $data['columns'] );
		$first   = is_numeric( $settings['sort_first'] ?? '' ) ? (int) $settings['sort_first'] : 0;
		$order   = (string) ( $settings['sort_order'] ?? 'asc' );
		$light   = (string) ( $settings['column_highlight'] ?? '' );
		$sizes   = array();
		if ( $pages && 'yes' === ( $settings['page_menu'] ?? '' ) ) {
			$sizes = array_values( array_unique( array_merge( self::PAGE_SIZES, array( $number ) ) ) );
			sort( $sizes );
		}

		return array(
			'id'           => 'clad-table-' . preg_replace( '/[^a-zA-Z0-9]/', '', $element_id ),
			'caption'      => $caption,
			'caption_mode' => array_key_exists( $mode, self::caption_modes() ) ? $mode : 'above',
			'image_size'   => in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'thumbnail',
			'row_headers'  => 'yes' === ( $settings['row_headers'] ?? '' ),
			'sticky'       => 'yes' === ( $settings['sticky'] ?? '' ),
			'sorting'      => $sorting,
			// The column the table opens sorted by, counted from 0; -1 for none, or one past the end.
			'sort_first'   => $sorting && $first >= 1 && $first <= $columns ? $first - 1 : -1,
			'sort_order'   => 'desc' === $order ? 'desc' : 'asc',
			'highlight'    => array_key_exists( $light, self::highlights() ) ? $light : '',
			'search'       => $search,
			'count'        => $count,
			'per_page'     => $number,
			'page_sizes'   => $sizes,
			'columns'      => $data['columns'],
			'head'         => $data['head'],
			'rows'         => $data['rows'],
			'foot'         => $data['foot'],
			'phrases'      => self::phrases(),
		);
	}

	/**
	 * What the script says, translated here since it has no strings of its own.
	 *
	 * @return array<string, string>
	 */
	public static function phrases(): array {
		return array(
			/* translators: 1: first row shown, 2: last row shown, 3: number of rows. */
			'count' => __( 'Showing %1$s–%2$s of %3$s', 'clean-addons-for-elementor' ),
			'none'  => __( 'No matching rows', 'clean-addons-for-elementor' ),
			/* translators: %s: column name. */
			'asc'   => __( 'Sorted by %s, ascending', 'clean-addons-for-elementor' ),
			/* translators: %s: column name. */
			'desc'  => __( 'Sorted by %s, descending', 'clean-addons-for-elementor' ),
			'prev'  => __( 'Previous', 'clean-addons-for-elementor' ),
			'next'  => __( 'Next', 'clean-addons-for-elementor' ),
			/* translators: %s: page number. */
			'page'  => __( 'Page %s', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * What image markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function image_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
		);
	}
}
