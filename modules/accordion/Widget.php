<?php
/**
 * Accordion and FAQ, legacy widget (docs/widgets/accordion.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Accordion;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;
use CleanAddons\Editor\Saved_Templates;

defined( 'ABSPATH' ) || exit;

/**
 * Sections that open and close: questions and answers, or any content. Each item is a native
 * `<details>` with its title in the `<summary>`, so it opens and closes with no script, a visitor's
 * browser search opens the one it finds, and one-at-a-time is the browser's own `name` grouping.
 * accordion.js adds arrow keys between titles, opening an item from a link, and printing every
 * item open.
 *
 * An item's content is text (with shortcodes) or one of the site's Elementor templates, so any
 * widgets can go inside.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'accordion';

	/**
	 * Allowed values of the settings that pick between fixed options; the first is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'title_tag'     => array( 'h3', 'h2', 'h4', 'h5', 'h6', 'span' ),
			'icon'          => array( 'chevron', 'plus', 'none' ),
			'icon_position' => array( 'end', 'start' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->behaviour_controls();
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
	 * Content tab: the items.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_items',
			array( 'label' => __( 'Items', 'clean-addons-for-elementor' ) )
		);

		$items = new Repeater();
		$items->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'The question, or what the section is about.', 'clean-addons-for-elementor' ),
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
				'description' => __( 'Any template from Templates > Saved Templates, so the item can hold any widgets.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'content_type' => 'template' ),
			)
		);
		$items->add_control(
			'open',
			array(
				'label'        => __( 'Open when the page loads', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$items->add_control(
			'anchor',
			array(
				'label'       => __( 'Link name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => _x( 'shipping', 'an example link name, lowercase, no spaces', 'clean-addons-for-elementor' ),
				'description' => __( 'A link ending in #shipping opens this item and scrolls to it. Letters, numbers and hyphens.', 'clean-addons-for-elementor' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{ title }}',
				'default'     => self::default_items(),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'       => __( 'Title tag', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'h3',
				'options'     => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'span' => __( 'Plain', 'clean-addons-for-elementor' ),
				),
				'separator'   => 'before',
				'description' => __( 'A heading lets visitors jump from one question to the next.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'faq_schema',
			array(
				'label'        => __( 'FAQ schema', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Describes the items as questions and answers in the page’s code. Google stopped showing FAQ results in May 2026. Other search engines and AI tools still read it. Items with a template are left out.', 'clean-addons-for-elementor' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab: how items open, and their icon.
	 */
	private function behaviour_controls(): void {
		$this->start_controls_section(
			'section_behaviour',
			array( 'label' => __( 'Opening and icon', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'one_open',
			array(
				'label'        => __( 'One open at a time', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Opening an item closes the one that was open. Off, each opens and closes on its own.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'chevron',
				'options' => array(
					'chevron' => __( 'Arrow', 'clean-addons-for-elementor' ),
					'plus'    => __( 'Plus and minus', 'clean-addons-for-elementor' ),
					'none'    => __( 'None', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon position', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'end',
				'toggle'    => false,
				'options'   => array(
					'start' => array(
						'title' => __( 'Before the title', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'end'   => array(
						'title' => __( 'After the title', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'condition' => array( 'icon!' => 'none' ),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'       => __( 'Opening speed (ms)', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'ms' ),
				'range'       => array(
					'ms' => array(
						'min'  => 0,
						'max'  => 1000,
						'step' => 50,
					),
				),
				'selectors'   => array( '{{WRAPPER}}' => '--clad-acc-speed: {{SIZE}}ms;' ),
				'description' => __( 'How long an item takes to slide open, where the browser can animate it. Visitors who ask their device for less motion get none.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'search',
			array(
				'label'        => __( 'Search box', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Above the items: typing keeps only those whose title or text holds the words, for a long FAQ.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'search_label',
			array(
				'label'     => __( 'Search box text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search the questions', 'clean-addons-for-elementor' ),
				'condition' => array( 'search' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section. Each control overrides the design.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => __( 'Items', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'item_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-acc-bg' );
		Style_Controls::color( $this, 'item_open_background', __( 'Background when open', 'clean-addons-for-elementor' ), '--clad-acc-open-bg' );
		Style_Controls::color( $this, 'item_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-acc-line' );
		Style_Controls::size( $this, 'item_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-acc-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'item_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-acc-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::size( $this, 'item_gap', __( 'Space between items', 'clean-addons-for-elementor' ), '--clad-acc-gap' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'item_shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-acc__item',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_titles',
			array(
				'label' => __( 'Titles', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-acc__heading' );
		Style_Controls::color( $this, 'title_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-acc-title-ink' );
		Style_Controls::color( $this, 'title_open_color', __( 'Colour when open', 'clean-addons-for-elementor' ), '--clad-acc-title-open-ink' );
		Style_Controls::color( $this, 'title_hover_background', __( 'Background on hover, when closed', 'clean-addons-for-elementor' ), '--clad-acc-hover-bg' );
		Style_Controls::spacing( $this, 'title_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-acc-title-padding' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'icon!' => 'none' ),
			)
		);
		Style_Controls::color( $this, 'icon_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-acc-icon-ink' );
		Style_Controls::color( $this, 'icon_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-acc-icon-bg' );
		Style_Controls::size( $this, 'icon_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-acc-icon-size' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_content',
			array(
				'label' => __( 'Content', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'content_typography', '.clad-acc__content' );
		Style_Controls::color( $this, 'content_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-acc-content-ink' );
		Style_Controls::spacing( $this, 'content_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-acc-content-padding' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['items'] ) {
			$this->render_empty( __( 'Add an item in the Content tab, with at least its title.', 'clean-addons-for-elementor' ) );
			return;
		}
		foreach ( $view['items'] as $i => $item ) {
			$view['items'][ $i ]['html'] = 'template' === $item['type']
				? Saved_Templates::html( $item['template'] )
				: ( '' !== $item['content'] ? (string) $this->parse_text_editor( $item['content'] ) : '' );
		}
		$this->render_template( 'accordion', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, HTML
	 * filtered by wp_kses_post(), or JSON.
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-acc-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		// Saved before the switch existed, or never touched: one at a time, as the default.
		$view['one_open'] = 'yes' === ( $settings['one_open'] ?? 'yes' );
		$view['search']   = 'yes' === ( $settings['search'] ?? '' ) ? self::text( $settings['search_label'] ?? '' ) : '';
		if ( 'yes' === ( $settings['search'] ?? '' ) && '' === $view['search'] ) {
			$view['search'] = __( 'Search the questions', 'clean-addons-for-elementor' );
		}

		$items   = array();
		$anchors = array();
		$opened  = false;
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
			// With one open at a time, only the first marked open opens.
			$open    = 'yes' === ( $raw['open'] ?? '' ) && ! ( $view['one_open'] && $opened );
			$opened  = $opened || $open;
			$type    = 'template' === ( $raw['content_type'] ?? '' ) ? 'template' : 'text';
			$items[] = array(
				'key'      => preg_replace( '/[^a-z0-9]/i', '', self::text( $raw['_id'] ?? '' ) ),
				'title'    => $title,
				'anchor'   => $anchor,
				'open'     => $open,
				'type'     => $type,
				'content'  => 'text' === $type ? wp_kses_post( trim( self::text( $raw['content'] ?? '' ) ) ) : '',
				'template' => 'template' === $type ? absint( $raw['template'] ?? 0 ) : 0,
			);
		}
		$view['items']  = $items;
		$view['schema'] = 'yes' === ( $settings['faq_schema'] ?? '' ) ? self::schema( $items ) : '';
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
	 * The FAQPage JSON-LD for items with text, or '' when there's none. Encoded so no text can close
	 * the script element it's printed in.
	 *
	 * @param list<array{title: string, type: string, content: string}> $items Items from view().
	 */
	public static function schema( array $items ): string {
		$questions = array();
		foreach ( $items as $item ) {
			if ( 'text' !== $item['type'] ) {
				continue;
			}
			$answer = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $item['content'] ) ) ) );
			if ( '' === $answer ) {
				continue;
			}
			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $item['title'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}
		if ( array() === $questions ) {
			return '';
		}
		$json = wp_json_encode(
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $questions,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		return is_string( $json ) ? $json : '';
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
	 * Three sample questions for a new widget, so it shows what it does at once.
	 *
	 * @return list<array<string, string>>
	 */
	private static function default_items(): array {
		return array(
			array(
				'title'   => __( 'How long does delivery take?', 'clean-addons-for-elementor' ),
				'content' => '<p>' . __( 'Most orders arrive within three working days. You get a tracking link by email as soon as yours leaves us.', 'clean-addons-for-elementor' ) . '</p>',
				'open'    => 'yes',
			),
			array(
				'title'   => __( 'Can I change or cancel my order?', 'clean-addons-for-elementor' ),
				'content' => '<p>' . __( 'Yes, until it ships. Reply to your order email and tell us what you would like changed.', 'clean-addons-for-elementor' ) . '</p>',
			),
			array(
				'title'   => __( 'What if something arrives damaged?', 'clean-addons-for-elementor' ),
				'content' => '<p>' . __( 'Send us a photo within 30 days and we will replace it or refund you, whichever you prefer.', 'clean-addons-for-elementor' ) . '</p>',
			),
		);
	}
}
