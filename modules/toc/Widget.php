<?php
/**
 * Table of contents, legacy widget (docs/widgets/toc.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Toc;

use Elementor\Controls_Manager;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * The server renders a `nav` shell, hidden, with the settings as data attributes; the script
 * reads the page's headings, builds the lists and shows it. A table of contents needs the rest of
 * the page, which a widget doesn't see on the server.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'toc';

	/**
	 * Allowed values of the plain choices, the first being the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'title_tag' => array( 'p', 'div', 'h2', 'h3', 'h4', 'h5', 'h6' ),
			'initial'   => array( 'open', 'closed', 'mobile' ),
			'numbering' => array( 'none', 'decimal', 'nested', 'roman' ),
		);
	}

	/**
	 * Switches and their defaults.
	 *
	 * @return array<string, bool>
	 */
	public static function switches(): array {
		return array(
			'collapsible' => true,
			'hierarchy'   => true,
			'fold'        => false,
			'smooth'      => true,
			'update_url'  => true,
			'highlight'   => true,
			'sticky'      => false,
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->box_controls();
		$this->heading_controls();
		$this->list_controls();
		$this->scroll_controls();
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
	 * Content tab: the title and the show/hide toggle.
	 */
	private function box_controls(): void {
		$this->start_controls_section(
			'section_toc',
			array( 'label' => __( 'Table of contents', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Contents', 'clean-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$tags = array();
		foreach ( self::choices()['title_tag'] as $tag ) {
			$tags[ $tag ] = strtoupper( $tag );
		}
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title tag', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'p',
				'options' => $tags,
			)
		);
		$this->add_control(
			'collapsible',
			array(
				'label'       => __( 'Show/hide toggle', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'The title becomes a button that shows or hides the list.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'initial',
			array(
				'label'     => __( 'At first', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'open',
				'options'   => self::initial_options(),
				'condition' => array( 'collapsible' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: which headings are listed.
	 */
	private function heading_controls(): void {
		$this->start_controls_section(
			'section_headings',
			array( 'label' => __( 'Headings', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'from',
			array(
				'label'   => __( 'From', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '2',
				'options' => self::levels(),
			)
		);
		$this->add_control(
			'to',
			array(
				'label'   => __( 'To', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '4',
				'options' => self::levels(),
			)
		);
		$this->add_control(
			'container',
			array(
				'label'       => __( 'Look in', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'main',
				'description' => __( 'A CSS selector, such as .post-content. Empty: the page\'s main content.', 'clean-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'exclude_text',
			array(
				'label'       => __( 'Skip headings with this text', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'description' => __( 'One per line. * stands for any text, as in "Step *". Letter case doesn\'t matter.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'exclude_selector',
			array(
				'label'       => __( 'Skip headings inside', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.no-toc',
				'description' => __( 'A CSS selector. Headings with the class clad-toc-skip, and those in the header, footer and sidebars, are always skipped.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'min',
			array(
				'label'       => __( 'Show with at least', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'default'     => 2,
				'description' => __( 'Headings. With fewer, the table of contents doesn\'t show.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how the list looks.
	 */
	private function list_controls(): void {
		$this->start_controls_section(
			'section_list',
			array( 'label' => __( 'List', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'hierarchy',
			array(
				'label'       => __( 'Nest sub-headings', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Off: one flat list.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'fold',
			array(
				'label'       => __( 'Fold sub-headings', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Sub-headings show only under the current section, or while the keyboard is on their heading, so a long list stays short. Needs the current section highlighted.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'hierarchy' => 'yes' ),
			)
		);
		$this->add_control(
			'numbering',
			array(
				'label'   => __( 'Numbers', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => self::numbering_options(),
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'       => __( 'After the number', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.',
				'condition'   => array( 'numbering!' => 'none' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: scrolling, the address bar, the highlight and sticking.
	 */
	private function scroll_controls(): void {
		$this->start_controls_section(
			'section_scrolling',
			array( 'label' => __( 'Scrolling', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'smooth',
			array(
				'label'       => __( 'Smooth scrolling', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Off for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
			)
		);
		Style_Controls::size( $this, 'offset', __( 'Space above the heading', 'clean-addons-for-elementor' ), '--clad-toc-offset' );
		$this->add_control(
			'offset_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Use the height of a sticky header, so it doesn\'t cover the heading.', 'clean-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'update_url',
			array(
				'label'       => __( 'Update the address', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Adds the heading\'s anchor to the address, so the section can be shared.', 'clean-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'highlight',
			array(
				'label'   => __( 'Highlight the current section', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'sticky',
			array(
				'label'       => __( 'Sticky', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Stays in view while its column scrolls past, as in a sidebar.', 'clean-addons-for-elementor' ),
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
				'selectors'  => array( '{{WRAPPER}}' => '--clad-toc-sticky-top: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'sticky' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section. Each colour defaults to the design's, and a
	 * colour set here wins over every design (toc.css). Padding pads the list; the title has its own.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'box_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-toc-bg' );
		Style_Controls::color( $this, 'box_border_color', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-toc-border-color' );
		Style_Controls::size( $this, 'box_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-toc-border-width', array( 'px' ) );
		Style_Controls::size( $this, 'box_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-toc-radius', array( 'px', 'em', '%' ) );
		Style_Controls::spacing( $this, 'box_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-toc-padding' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Title', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-toc__title' );
		Style_Controls::color( $this, 'title_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-toc-title-color' );
		Style_Controls::size( $this, 'title_gap', __( 'Space below', 'clean-addons-for-elementor' ), '--clad-toc-title-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_links',
			array(
				'label' => __( 'Links', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'link_typography', '.clad-toc__link' );
		$this->start_controls_tabs( 'link_states' );
		$this->start_controls_tab( 'link_normal', array( 'label' => __( 'Normal', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'link_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-toc-link-color' );
		Style_Controls::color( $this, 'number_color', __( 'Numbers', 'clean-addons-for-elementor' ), '--clad-toc-number-color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'link_hover', array( 'label' => __( 'Hover', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'link_hover_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-toc-link-hover-color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'link_active', array( 'label' => __( 'Current', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'link_active_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-toc-active-color' );
		Style_Controls::color( $this, 'link_active_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-toc-active-bg' );
		Style_Controls::color( $this, 'indicator_color', __( 'Marker', 'clean-addons-for-elementor' ), '--clad-toc-indicator-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		Style_Controls::size( $this, 'item_gap', __( 'Space between links', 'clean-addons-for-elementor' ), '--clad-toc-item-gap' );
		Style_Controls::size( $this, 'indent', __( 'Indent per level', 'clean-addons-for-elementor' ), '--clad-toc-indent' );
		$this->end_controls_section();
	}

	/**
	 * Heading levels for the From and To controls. PHP keeps the keys as integers; the saved
	 * values are the strings '1' to '6'.
	 *
	 * @return array<int, string>
	 */
	public static function levels(): array {
		$levels = array();
		for ( $i = 1; $i <= 6; $i++ ) {
			$levels[ $i ] = 'H' . $i;
		}
		return $levels;
	}

	/**
	 * Labels of the initial states.
	 *
	 * @return array<string, string>
	 */
	public static function initial_options(): array {
		return array(
			'open'   => __( 'Open', 'clean-addons-for-elementor' ),
			'closed' => __( 'Closed', 'clean-addons-for-elementor' ),
			'mobile' => __( 'Closed on phones, open elsewhere', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * Labels of the numbering styles.
	 *
	 * @return array<string, string>
	 */
	public static function numbering_options(): array {
		return array(
			'none'    => __( 'None', 'clean-addons-for-elementor' ),
			'decimal' => '1, 2, 3',
			'nested'  => '1, 1.1, 1.2',
			'roman'   => 'I, II, III',
		);
	}

	/**
	 * The accessible name when there is no title.
	 */
	public static function label(): string {
		return __( 'Table of contents', 'clean-addons-for-elementor' );
	}

	/**
	 * The editor's hint when the page has too few headings (spec §4).
	 */
	public static function empty_hint(): string {
		return __( 'No headings to list yet. Add headings to the page, or check the levels and exclusions in the Content tab.', 'clean-addons-for-elementor' );
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$this->render_template( 'toc', self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() ) );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, a number or
	 * text.
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-toc-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		foreach ( self::switches() as $key => $default ) {
			$view[ $key ] = isset( $settings[ $key ] ) ? 'yes' === $settings[ $key ] : $default;
		}

		// Folding needs nesting, and a current section to open.
		$view['fold'] = $view['fold'] && $view['hierarchy'] && $view['highlight'];

		$from = self::level( $settings['from'] ?? null, 2 );
		$to   = self::level( $settings['to'] ?? null, 4 );
		// A reversed range is read the right way round.
		$view['from'] = min( $from, $to );
		$view['to']   = max( $from, $to );

		$min         = $settings['min'] ?? 2;
		$view['min'] = is_numeric( $min ) ? max( 1, (int) $min ) : 2;

		$view['title']            = self::text( $settings['title'] ?? '' );
		$view['container']        = self::text( $settings['container'] ?? '' );
		$view['exclude_selector'] = self::text( $settings['exclude_selector'] ?? '' );
		$view['suffix']           = self::text( $settings['suffix'] ?? '' );
		// One pattern per line; the script trims each and skips empty ones.
		$view['exclude_text'] = self::text( $settings['exclude_text'] ?? '' );
		$view['label']        = self::label();
		$view['empty']        = self::empty_hint();
		return $view;
	}

	/**
	 * A heading level, 1 to 6.
	 *
	 * @param mixed $value    Saved value.
	 * @param int   $fallback Fallback.
	 */
	private static function level( $value, int $fallback ): int {
		$level = is_numeric( $value ) ? (int) $value : 0;
		return $level >= 1 && $level <= 6 ? $level : $fallback;
	}

	/**
	 * A text setting, trimmed.
	 *
	 * @param mixed $value Saved value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
