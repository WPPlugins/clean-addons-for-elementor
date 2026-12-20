<?php
/**
 * Steps, legacy widget (docs/widgets/steps.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Steps;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A process as an ordered list: a marker (number, icon or image), a title and a description per
 * step, joined by connector lines. Vertical or horizontal per breakpoint.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'steps';

	/**
	 * Marker types: value => translated label.
	 *
	 * @return array<string, string>
	 */
	public static function markers(): array {
		return array(
			'number' => __( 'Number', 'clean-addons-for-elementor' ),
			'icon'   => __( 'Icon', 'clean-addons-for-elementor' ),
			'image'  => __( 'Image', 'clean-addons-for-elementor' ),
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
	 * Content tab: the steps and their numbering.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_steps',
			array( 'label' => __( 'Steps', 'clean-addons-for-elementor' ) )
		);

		$steps = new Repeater();
		$steps->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$steps->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'Week 1', 'clean-addons-for-elementor' ),
				'description' => __( 'A short tag above the title, such as a duration.', 'clean-addons-for-elementor' ),
			)
		);
		$steps->add_control(
			'text',
			array(
				'label'   => __( 'Description', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::WYSIWYG,
				'dynamic' => array( 'active' => true ),
			)
		);
		$steps->add_control(
			'marker',
			array(
				'label'   => __( 'Marker', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'number',
				'options' => self::markers(),
			)
		);
		$steps->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'default'   => array(
					'value'   => 'fas fa-check',
					'library' => 'fa-solid',
				),
				'condition' => array( 'marker' => 'icon' ),
			)
		);
		$steps->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'marker' => 'image' ),
			)
		);
		$steps->add_control(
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

		$this->add_control(
			'steps',
			array(
				'label'       => __( 'Steps', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $steps->get_controls(),
				'title_field' => '{{ title }}',
				'default'     => self::default_steps(),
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
			'number_format',
			array(
				'label'   => __( 'Numbers', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'decimal',
				'options' => array(
					'decimal' => '1, 2, 3',
					'zero'    => '01, 02, 03',
				),
			)
		);
		$this->add_control(
			'start',
			array(
				'label'   => __( 'Start at', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'default' => 1,
			)
		);
		$this->add_control(
			'current',
			array(
				'label'       => __( 'Highlighted step', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'step'        => 1,
				'description' => __( 'Marks one step as the current one, by its place in the list (1 is the first). Empty for none.', 'clean-addons-for-elementor' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab: direction per breakpoint, alignment and spacing. The direction writes several
	 * custom properties at once, which the stylesheet turns into either layout (steps.css).
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'direction',
			array(
				'label'                => __( 'Direction', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'horizontal',
				'mobile_default'       => 'vertical',
				'options'              => array(
					'horizontal' => __( 'Horizontal', 'clean-addons-for-elementor' ),
					'vertical'   => __( 'Vertical', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'horizontal' => '--clad-steps-h: 1; --clad-steps-flow: column; --clad-steps-step-flow: column; --clad-steps-items: var(--clad-steps-h-items, center); --clad-steps-text: var(--clad-steps-h-text, center);',
					'vertical'   => '--clad-steps-h: 0; --clad-steps-flow: row; --clad-steps-step-flow: row; --clad-steps-items: flex-start; --clad-steps-text: start;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment when horizontal', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
				),
				'selectors_dictionary' => array(
					'start'  => '--clad-steps-h-items: flex-start; --clad-steps-h-text: start; --clad-steps-center: 0;',
					'center' => '--clad-steps-h-items: center; --clad-steps-h-text: center; --clad-steps-center: 1;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::size( $this, 'step_gap', __( 'Space between steps', 'clean-addons-for-elementor' ), '--clad-steps-gap' );
		Style_Controls::size( $this, 'marker_gap', __( 'Space after the marker', 'clean-addons-for-elementor' ), '--clad-steps-marker-gap' );
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section: typography, colours, spacing, borders, states.
	 * Each colour defaults to the design's, and a colour set here wins over every design (steps.css).
	 */
	private function style_controls(): void {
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
				'selectors'            => array( '{{WRAPPER}}' => '--clad-steps-marker-radius: {{VALUE}};' ),
			)
		);
		Style_Controls::size( $this, 'marker_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-steps-marker-size' );
		Style_Controls::size( $this, 'icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-steps-icon-size' );
		Style_Controls::size( $this, 'marker_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-steps-marker-border-width', array( 'px' ) );
		Style_Controls::typography( $this, 'marker_typography', '.clad-steps__marker' );

		$this->start_controls_tabs( 'marker_states' );
		$this->start_controls_tab( 'marker_normal', array( 'label' => __( 'Normal', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'marker_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-marker-color' );
		Style_Controls::color( $this, 'marker_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-steps-marker-bg' );
		Style_Controls::color( $this, 'marker_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-steps-marker-border' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'marker_hover', array( 'label' => __( 'Hover', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'marker_hover_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-marker-hover-color' );
		Style_Controls::color( $this, 'marker_hover_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-steps-marker-hover-bg' );
		Style_Controls::color( $this, 'marker_hover_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-steps-marker-hover-border' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'marker_current', array( 'label' => __( 'Highlighted', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'marker_current_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-marker-now-color' );
		Style_Controls::color( $this, 'marker_current_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-steps-marker-now-bg' );
		Style_Controls::color( $this, 'marker_current_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-steps-marker-now-border' );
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
				'selectors' => array( '{{WRAPPER}}' => '--clad-steps-line-style: {{VALUE}};' ),
			)
		);
		Style_Controls::color( $this, 'line_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-line-color' );
		Style_Controls::size( $this, 'line_width', __( 'Thickness', 'clean-addons-for-elementor' ), '--clad-steps-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'line_gap', __( 'Space around markers', 'clean-addons-for-elementor' ), '--clad-steps-line-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_labels',
			array(
				'label' => __( 'Labels', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'label_typography', '.clad-steps__label' );
		Style_Controls::color( $this, 'label_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-label-color' );
		Style_Controls::color( $this, 'label_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-steps-label-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_titles',
			array(
				'label' => __( 'Titles', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-steps__title' );
		Style_Controls::color( $this, 'title_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-title-color' );
		Style_Controls::color( $this, 'title_hover_color', __( 'Link colour on hover', 'clean-addons-for-elementor' ), '--clad-steps-title-hover-color' );
		Style_Controls::size( $this, 'title_gap', __( 'Space below', 'clean-addons-for-elementor' ), '--clad-steps-title-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Descriptions', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'text_typography', '.clad-steps__text' );
		Style_Controls::color( $this, 'text_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-steps-text-color' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['steps'] ) {
			$this->render_empty( __( 'Add steps in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		foreach ( $view['steps'] as $i => $step ) {
			$html = 'icon' === $step['marker'] ? Icons::html( $step['icon'] ) : ( 'image' === $step['marker'] ? self::image_html( $step['image'] ) : '' );
			// A missing icon or image falls back to the number.
			$view['steps'][ $i ]['marker']      = '' !== $html ? $step['marker'] : 'number';
			$view['steps'][ $i ]['marker_html'] = $html;
		}
		$this->render_template( 'steps', $view );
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
		$start   = max( 0, (int) ( $settings['start'] ?? 1 ) );
		$current = is_numeric( $settings['current'] ?? null ) ? (int) $settings['current'] : 0;
		$zero    = 'zero' === ( $settings['number_format'] ?? '' );
		$markers = self::markers();
		$steps   = array();

		foreach ( is_array( $settings['steps'] ?? null ) ? $settings['steps'] : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$title = self::text( $raw['title'] ?? '' );
			$text  = is_scalar( $raw['text'] ?? null ) ? trim( (string) $raw['text'] ) : '';
			if ( '' === $title && '' === trim( wp_strip_all_tags( $text ) ) ) {
				continue;
			}
			$number = $start + count( $steps );
			$marker = (string) ( $raw['marker'] ?? '' );
			$link   = is_array( $raw['link'] ?? null ) ? $raw['link'] : array();

			$steps[] = array(
				'number'   => $zero ? sprintf( '%02d', $number ) : (string) $number,
				'current'  => count( $steps ) + 1 === $current,
				'label'    => self::text( $raw['label'] ?? '' ),
				'title'    => $title,
				'text'     => '' !== $text ? wpautop( $text ) : '',
				'marker'   => isset( $markers[ $marker ] ) ? $marker : 'number',
				'icon'     => $raw['icon'] ?? null,
				'image'    => $raw['image'] ?? null,
				'url'      => self::url( $link['url'] ?? '' ),
				'external' => ! empty( $link['is_external'] ),
				'nofollow' => ! empty( $link['nofollow'] ),
			);
		}

		return array(
			'id'        => 'clad-steps-' . preg_replace( '/[^a-z0-9]/i', '', $id ),
			'title_tag' => in_array( $tag, self::title_tags(), true ) ? $tag : 'h3',
			'start'     => $start,
			'steps'     => $steps,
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
	 * An image marker: the media library's thumbnail with its srcset, or a plain image for an
	 * external or dynamic URL. Decorative (empty alt): the title says what the step is.
	 *
	 * @param mixed $image Saved media setting.
	 */
	private static function image_html( $image ): string {
		if ( ! is_array( $image ) ) {
			return '';
		}
		$id = (int) ( $image['id'] ?? 0 );
		if ( $id > 0 ) {
			$html = wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => '' ) );
			if ( '' !== $html ) {
				return $html;
			}
		}
		$url = self::url( $image['url'] ?? '' );
		return '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async">' : '';
	}

	/**
	 * What a marker's icon or image markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function marker_kses(): array {
		return array_merge(
			Icons::kses(),
			array(
				'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
			)
		);
	}

	/**
	 * Steps a new widget starts with.
	 *
	 * @return list<array<string, string>>
	 */
	private static function default_steps(): array {
		return array(
			array(
				'title' => __( 'Tell us what you need', 'clean-addons-for-elementor' ),
				'text'  => __( 'A short call or a message is enough to get started.', 'clean-addons-for-elementor' ),
			),
			array(
				'title' => __( 'Get a clear plan', 'clean-addons-for-elementor' ),
				'text'  => __( 'You receive the steps, the timing and the price in writing.', 'clean-addons-for-elementor' ),
			),
			array(
				'title' => __( 'See it come together', 'clean-addons-for-elementor' ),
				'text'  => __( 'You follow the progress at every stage until it is done.', 'clean-addons-for-elementor' ),
			),
		);
	}
}
