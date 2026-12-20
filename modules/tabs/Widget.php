<?php
/**
 * Tabs, legacy widget (docs/widgets/tabs.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Tabs;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;
use CleanAddons\Editor\Saved_Templates;

defined( 'ABSPATH' ) || exit;

/**
 * Content in tabs. Each panel is a native `<details>` in one `name` group, and each tab a link to
 * its panel, so with no script a click still opens its panel (the browser opens the `<details>`
 * holding a link's target) and the browser's search opens the panel it finds. tabs.js makes it the
 * WAI tabs pattern: roles, the arrow keys, one stop for the tab list.
 *
 * Per device, the same markup shows as tabs or as an accordion (each title above its panel): a
 * responsive setting writes custom properties, so Elementor's breakpoints decide, a site's own
 * included, with no script and nothing moving as the page loads.
 *
 * A panel holds text (with shortcodes) or one of the site's Elementor templates, so any widgets
 * can go inside.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'tabs';

	/**
	 * Allowed values of the settings that pick between fixed options; the first is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'position'      => array( 'top', 'start', 'end' ),
			'align'         => array( 'start', 'center', 'end', 'stretch' ),
			'icon_position' => array( 'before', 'above' ),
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
	 * Content tab: the tabs.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_tabs',
			array( 'label' => __( 'Tabs', 'clean-addons-for-elementor' ) )
		);

		$items = new Repeater();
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
			'icon',
			array(
				'label' => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
				'skin'  => 'inline',
			)
		);
		$items->add_control(
			'content_type',
			array(
				'label'   => __( 'Content', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'     => __( 'Text', 'clean-addons-for-elementor' ),
					'template' => __( 'A saved template', 'clean-addons-for-elementor' ),
				),
			)
		);
		$items->add_control(
			'content',
			array(
				'label'     => __( 'Text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'content_type' => 'text' ),
			)
		);
		$items->add_control(
			'template',
			array(
				'label'       => __( 'Template', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => Saved_Templates::options(),
				'description' => __( 'Any template from Templates > Saved Templates, so the tab can hold any widgets.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'content_type' => 'template' ),
			)
		);
		$items->add_control(
			'anchor',
			array(
				'label'       => __( 'Link name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => _x( 'delivery', 'an example link name, lowercase, no spaces', 'clean-addons-for-elementor' ),
				'description' => __( 'A link ending in #delivery opens this tab, and choosing the tab puts it in the address, to share. Letters, numbers and hyphens.', 'clean-addons-for-elementor' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Tabs', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{ title }}',
				'default'     => self::default_items(),
			)
		);
		$this->add_control(
			'active',
			array(
				'label'       => __( 'Open first', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'step'        => 1,
				'default'     => 1,
				'separator'   => 'before',
				'description' => __( 'Which tab shows when the page loads, counting from 1. A link to a tab\'s link name opens that one instead.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: where the tabs sit, and tabs or an accordion per device. The device setting
	 * writes custom properties that the stylesheet reads, so Elementor's breakpoints decide.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'view',
			array(
				'label'                => __( 'Show as', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'tabs',
				'mobile_default'       => 'accordion',
				'options'              => array(
					'tabs'      => __( 'Tabs', 'clean-addons-for-elementor' ),
					'accordion' => __( 'An accordion', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'tabs'      => '--clad-tabs-list: flex; --clad-tabs-toggle: none; --clad-tabs-panel-top: 1.5em; --clad-tabs-joined: 1;',
					'accordion' => '--clad-tabs-list: none; --clad-tabs-toggle: flex; --clad-tabs-panel-top: 0; --clad-tabs-joined: 0;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'description'          => __( 'As an accordion, each title sits above its own content, which suits a narrow screen. Phones get one unless you choose otherwise.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'position',
			array(
				'label'   => __( 'Tabs', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'top',
				'toggle'  => false,
				'options' => array(
					'top'   => array(
						'title' => __( 'Above the content', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'start' => array(
						'title' => __( 'Beside it, first', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'end'   => array(
						'title' => __( 'Beside it, last', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
			)
		);
		$this->add_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'start',
				'toggle'    => false,
				'options'   => array(
					'start'   => array(
						'title' => __( 'Start', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-align-start-h',
					),
					'center'  => array(
						'title' => __( 'Centre', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'     => array(
						'title' => __( 'End', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-align-end-h',
					),
					'stretch' => array(
						'title' => __( 'Full width', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-align-stretch-h',
					),
				),
				'condition' => array( 'position' => 'top' ),
			)
		);
		$this->add_control(
			'icon_position',
			array(
				'label'       => __( 'Icons', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::CHOOSE,
				'default'     => 'before',
				'toggle'      => false,
				'options'     => array(
					'before' => array(
						'title' => __( 'Before the title', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'above'  => array(
						'title' => __( 'Above the title', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
				),
				'description' => __( 'For tabs that have an icon, chosen with their title.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section. Each control overrides the design.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_tabs',
			array(
				'label' => __( 'Tabs', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'tab_typography', '.clad-tabs__label' );
		Style_Controls::color( $this, 'tab_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-tabs-ink' );
		Style_Controls::color( $this, 'tab_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-tabs-bg' );
		Style_Controls::color( $this, 'tab_active_color', __( 'Colour when chosen', 'clean-addons-for-elementor' ), '--clad-tabs-active-ink' );
		Style_Controls::color( $this, 'tab_active_background', __( 'Background when chosen', 'clean-addons-for-elementor' ), '--clad-tabs-active-bg' );
		Style_Controls::spacing( $this, 'tab_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-tabs-tab-padding' );
		Style_Controls::size( $this, 'tab_gap', __( 'Space between tabs', 'clean-addons-for-elementor' ), '--clad-tabs-gap' );
		Style_Controls::size( $this, 'icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-tabs-icon-size' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_panel',
			array(
				'label' => __( 'Content', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'panel_typography', '.clad-tabs__panel' );
		Style_Controls::color( $this, 'panel_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-tabs-panel-ink' );
		Style_Controls::color( $this, 'panel_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-tabs-panel-bg' );
		Style_Controls::color( $this, 'panel_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-tabs-line' );
		Style_Controls::size( $this, 'panel_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-tabs-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'panel_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-tabs-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::spacing( $this, 'panel_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-tabs-panel-padding' );
		Style_Controls::size( $this, 'panel_space', __( 'Space from the tabs', 'clean-addons-for-elementor' ), '--clad-tabs-space' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-tabs__panels',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['items'] ) {
			$this->render_empty( __( 'Add a tab in the Content tab, with at least its title.', 'clean-addons-for-elementor' ) );
			return;
		}
		foreach ( $view['items'] as $i => $item ) {
			$view['items'][ $i ]['html'] = 'template' === $item['type']
				? Saved_Templates::html( $item['template'] )
				: ( '' !== $item['content'] ? (string) $this->parse_text_editor( $item['content'] ) : '' );
		}
		$this->render_template( 'tabs', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, icon
	 * markup or HTML filtered by wp_kses_post().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-tabs-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}

		$items   = array();
		$anchors = array();
		foreach ( is_array( $settings['items'] ?? null ) ? $settings['items'] : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$title = self::text( $raw['title'] ?? '' );
			if ( '' === $title ) {
				continue;
			}
			$anchor = self::anchor( self::text( $raw['anchor'] ?? '' ) );
			if ( isset( $anchors[ $anchor ] ) ) {
				$anchor = '';
			}
			if ( '' !== $anchor ) {
				$anchors[ $anchor ] = true;
			}
			$type    = 'template' === ( $raw['content_type'] ?? '' ) ? 'template' : 'text';
			$items[] = array(
				'key'      => preg_replace( '/[^a-z0-9]/i', '', self::text( $raw['_id'] ?? '' ) ),
				'title'    => $title,
				'icon'     => Icons::html( $raw['icon'] ?? null ),
				'anchor'   => $anchor,
				'panel'    => '' !== $anchor ? $anchor : $view['id'] . '-' . ( count( $items ) + 1 ),
				'type'     => $type,
				'content'  => 'text' === $type ? wp_kses_post( trim( self::text( $raw['content'] ?? '' ) ) ) : '',
				'template' => 'template' === $type ? absint( $raw['template'] ?? 0 ) : 0,
			);
		}
		$view['items'] = $items;
		// Counting from 1, as the panel shows it; past the last tab, the last.
		$active         = max( 1, (int) ( is_numeric( $settings['active'] ?? null ) ? $settings['active'] : 1 ) );
		$view['active'] = array() === $items ? 0 : min( $active, count( $items ) ) - 1;
		return $view;
	}

	/**
	 * A link name as an id: lowercase letters, digits, hyphens and underscores, or ''.
	 *
	 * @param string $value What was typed, with or without its '#'.
	 */
	public static function anchor( string $value ): string {
		$value = strtolower( trim( ltrim( trim( $value ), '#' ) ) );
		$value = (string) preg_replace( '/\s+/', '-', $value );
		$value = (string) preg_replace( '/[^a-z0-9_-]/', '', $value );
		return trim( $value, '-_' );
	}

	/**
	 * A setting as trimmed text.
	 *
	 * @param mixed $value Raw value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Three sample tabs for a new widget, so it shows what it does at once.
	 *
	 * @return list<array<string, string>>
	 */
	private static function default_items(): array {
		return array(
			array(
				'title'   => __( 'Overview', 'clean-addons-for-elementor' ),
				'content' => '<p>' . __( 'What it is and who it\'s for, in a few lines. Each tab holds text or a saved template.', 'clean-addons-for-elementor' ) . '</p>',
			),
			array(
				'title'   => __( 'Details', 'clean-addons-for-elementor' ),
				'content' => '<p>' . __( 'Sizes, materials and everything else a careful reader looks for.', 'clean-addons-for-elementor' ) . '</p>',
			),
			array(
				'title'   => __( 'Delivery', 'clean-addons-for-elementor' ),
				'content' => '<p>' . __( 'How long it takes, what it costs, and how to send it back.', 'clean-addons-for-elementor' ) . '</p>',
			),
		);
	}
}
