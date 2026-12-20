<?php
/**
 * Heading, legacy widget (docs/widgets/heading.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Heading;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A title with highlighted words, and around it, each optional: a short line above, a description,
 * a separator, an icon and a large word behind. CSS only, no script.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'heading';

	/**
	 * Allowed values of the plain choices, the first being the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'title_tag'          => array( 'h2', 'h1', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ),
			'separator'          => array( 'none', 'line', 'icon', 'side' ),
			'separator_position' => array( 'middle', 'top', 'bottom' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->title_controls();
		$this->parts_controls();
		$this->layout_controls();
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);
		$this->style_title_controls();
		$this->style_parts_controls();
	}

	/**
	 * Content tab: the title, its highlighted words, its tag and link.
	 */
	private function title_controls(): void {
		$this->start_controls_section(
			'section_title',
			array( 'label' => __( 'Heading', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'dynamic'     => array( 'active' => true ),
				'default'     => __( 'Write your heading here', 'clean-addons-for-elementor' ),
				'description' => __( 'A new line here starts a new line in the title.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'highlight',
			array(
				'label'       => __( 'Highlighted words', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'dynamic'     => array( 'active' => true ),
				'default'     => __( 'heading', 'clean-addons-for-elementor' ),
				'description' => __( 'Words of the title to set apart, as they appear in it. For more than one place, put each on its own line.', 'clean-addons-for-elementor' ),
			)
		);
		$tags = self::choices()['title_tag'];
		sort( $tags );
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Tag', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array_combine( $tags, array_map( 'strtoupper', $tags ) ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: what goes around the title, each part optional.
	 */
	private function parts_controls(): void {
		$this->start_controls_section(
			'section_parts',
			array( 'label' => __( 'Around the title', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'above',
			array(
				'label'       => __( 'Text above', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'placeholder' => __( 'Our services', 'clean-addons-for-elementor' ),
				'description' => __( 'A short line above the title, grouped with it.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'     => __( 'Separator', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none' => __( 'None', 'clean-addons-for-elementor' ),
					'line' => _x( 'Line', 'heading separator', 'clean-addons-for-elementor' ),
					'icon' => __( 'Line with an icon', 'clean-addons-for-elementor' ),
					'side' => __( 'Line beside the title', 'clean-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'separator_icon',
			array(
				'label'     => __( 'Separator icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'default'   => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'condition' => array( 'separator' => 'icon' ),
			)
		);
		$this->add_control(
			'separator_position',
			array(
				'label'     => __( 'Separator position', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'middle',
				'options'   => array(
					'top'    => __( 'Above everything', 'clean-addons-for-elementor' ),
					'middle' => __( 'Below the title', 'clean-addons-for-elementor' ),
					'bottom' => __( 'Below everything', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'separator' => array( 'line', 'icon' ) ),
			)
		);
		$this->add_control(
			'back_text',
			array(
				'label'       => __( 'Large text behind', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'separator'   => 'before',
				'description' => __( 'A large faint word behind the heading. Decoration only: screen readers skip it.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: alignment and spacing.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'clean-addons-for-elementor' ),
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
					'start'  => '--clad-heading-align: start; --clad-heading-items: flex-start;',
					'center' => '--clad-heading-align: center; --clad-heading-items: center;',
					'end'    => '--clad-heading-align: end; --clad-heading-items: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between parts', 'clean-addons-for-elementor' ), '--clad-heading-gap' );
		$this->end_controls_section();
	}

	/**
	 * Style tab, after the Design section: the title and its highlighted words. Each colour
	 * defaults to the design's, and a colour set here wins over every design (heading.css).
	 */
	private function style_title_controls(): void {
		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Title', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-heading__title' );
		$this->add_control(
			'title_fill',
			array(
				'label'        => __( 'Fill', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'color',
				'options'      => self::fills(),
				'prefix_class' => 'clad-heading-fill-',
			)
		);
		Style_Controls::color( $this, 'title_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-title-color' );
		$this->gradient_controls( 'title', array( 'title_fill' => 'gradient' ) );
		Style_Controls::size( $this, 'stroke_width', __( 'Outline thickness', 'clean-addons-for-elementor' ), '--clad-heading-stroke', array( 'px' ) );
		Style_Controls::color( $this, 'title_hover_color', __( 'Link colour on hover', 'clean-addons-for-elementor' ), '--clad-heading-title-hover-color' );
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'title_shadow',
				'label'    => __( 'Text shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-heading__title',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_highlight',
			array(
				'label' => __( 'Highlighted words', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'highlight_style',
			array(
				'label'        => __( 'Style', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array(
					''          => __( 'As the design', 'clean-addons-for-elementor' ),
					'color'     => __( 'Colour', 'clean-addons-for-elementor' ),
					'underline' => __( 'Underline', 'clean-addons-for-elementor' ),
					'band'      => __( 'Band behind', 'clean-addons-for-elementor' ),
					'outline'   => __( 'Outline', 'clean-addons-for-elementor' ),
					'gradient'  => __( 'Gradient', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-heading-hl-',
			)
		);
		Style_Controls::typography( $this, 'highlight_typography', '.clad-heading__hl' );
		Style_Controls::color( $this, 'highlight_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-hl-color' );
		Style_Controls::color( $this, 'highlight_background', __( 'Band colour', 'clean-addons-for-elementor' ), '--clad-heading-hl-bg' );
		Style_Controls::color( $this, 'highlight_line', __( 'Underline colour', 'clean-addons-for-elementor' ), '--clad-heading-hl-line' );
		$this->gradient_controls( 'highlight', array( 'highlight_style' => 'gradient' ) );
		$this->end_controls_section();
	}

	/**
	 * Style tab: the parts around the title.
	 */
	private function style_parts_controls(): void {
		$this->start_controls_section(
			'section_style_above',
			array(
				'label' => __( 'Text above', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'above_style',
			array(
				'label'        => __( 'Style', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array(
					''      => __( 'As the design', 'clean-addons-for-elementor' ),
					'plain' => __( 'Plain text', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-heading-above-',
			)
		);
		Style_Controls::typography( $this, 'above_typography', '.clad-heading__above' );
		Style_Controls::color( $this, 'above_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-above-color' );
		Style_Controls::color( $this, 'above_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-heading-above-bg' );
		Style_Controls::color( $this, 'above_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-heading-above-line' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Description', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'text_typography', '.clad-heading__text' );
		Style_Controls::color( $this, 'text_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-text-color' );
		Style_Controls::size( $this, 'text_width', __( 'Maximum width', 'clean-addons-for-elementor' ), '--clad-heading-text-width', array( 'em', 'px', '%' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_separator',
			array(
				'label' => __( 'Separator', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'separator_width', __( 'Width', 'clean-addons-for-elementor' ), '--clad-heading-sep-width', array( 'em', 'px', '%' ) );
		Style_Controls::size( $this, 'separator_thickness', __( 'Thickness', 'clean-addons-for-elementor' ), '--clad-heading-sep-thick', array( 'px' ) );
		$this->add_control(
			'separator_style',
			array(
				'label'     => __( 'Line style', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => __( 'Solid', 'clean-addons-for-elementor' ),
					'dashed' => __( 'Dashed', 'clean-addons-for-elementor' ),
					'dotted' => __( 'Dotted', 'clean-addons-for-elementor' ),
					'double' => __( 'Double', 'clean-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--clad-heading-sep-style: {{VALUE}};' ),
			)
		);
		Style_Controls::color( $this, 'separator_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-sep-color' );
		Style_Controls::size( $this, 'separator_icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-heading-sep-icon' );
		Style_Controls::color( $this, 'separator_icon_color', __( 'Icon colour', 'clean-addons-for-elementor' ), '--clad-heading-sep-icon-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icon',
			array(
				'label' => __( 'Icon', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'icon_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-heading-icon-size' );
		Style_Controls::color( $this, 'icon_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-icon-color' );
		Style_Controls::color( $this, 'icon_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-heading-icon-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_back',
			array(
				'label' => __( 'Large text behind', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'back_typography', '.clad-heading__back' );
		Style_Controls::color( $this, 'back_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-heading-back-color' );
		$this->end_controls_section();
	}

	/**
	 * A gradient's two colours and its angle, shown when the gradient is chosen.
	 *
	 * @param string               $part      `title` or `highlight`.
	 * @param array<string, mixed> $condition When to show them.
	 */
	private function gradient_controls( string $part, array $condition ): void {
		$prefix = 'title' === $part ? '--clad-heading-g' : '--clad-heading-hl-g';
		foreach ( array(
			'start' => array( __( 'Gradient start', 'clean-addons-for-elementor' ), $prefix . '1' ),
			'end'   => array( __( 'Gradient end', 'clean-addons-for-elementor' ), $prefix . '2' ),
		) as $key => $control ) {
			$this->add_control(
				$part . '_gradient_' . $key,
				array(
					'label'     => $control[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}}' => $control[1] . ': {{VALUE}};' ),
					'condition' => $condition,
				)
			);
		}
		$this->add_control(
			$part . '_gradient_angle',
			array(
				'label'      => __( 'Gradient angle', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'deg' ),
				'range'      => array(
					'deg' => array(
						'min' => 0,
						'max' => 360,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => $prefix . '-angle: {{SIZE}}deg;' ),
				'condition'  => $condition,
			)
		);
	}

	/**
	 * The title's fills: value => translated label.
	 *
	 * @return array<string, string>
	 */
	public static function fills(): array {
		return array(
			'color'    => __( 'Colour', 'clean-addons-for-elementor' ),
			'gradient' => __( 'Gradient', 'clean-addons-for-elementor' ),
			'outline'  => __( 'Outline', 'clean-addons-for-elementor' ),
		);
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( '' === $view['title'] ) {
			$this->render_empty( __( 'Write a title in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		$view['icon_html']           = Icons::html( $settings['icon'] ?? null );
		$view['separator_icon_html'] = 'icon' === $view['separator'] ? Icons::html( $settings['separator_icon'] ?? null ) : '';
		$this->render_template( 'heading', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, or a URL
	 * for esc_url().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-heading-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$link = is_array( $settings['link'] ?? null ) ? $settings['link'] : array();

		$view['title']       = self::text( $settings['title'] ?? '' );
		$view['parts']       = self::split( $view['title'], self::text( $settings['highlight'] ?? '' ) );
		$view['is_heading']  = in_array( $view['title_tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true );
		$view['above']       = self::text( $settings['above'] ?? '' );
		$view['description'] = self::text( $settings['description'] ?? '' );
		$view['back_text']   = self::text( $settings['back_text'] ?? '' );
		$view['url']         = self::url( $link['url'] ?? '' );
		$view['external']    = ! empty( $link['is_external'] );
		$view['nofollow']    = ! empty( $link['nofollow'] );
		return $view;
	}

	/**
	 * The title in pieces, each highlighted or not. Each line of the highlight is a phrase, found in
	 * any letter case so the title keeps its own, at the first place it appears that no other phrase
	 * already took. Phrases not in the title are skipped.
	 *
	 * @param string $title     The title.
	 * @param string $highlight The phrases to highlight, one per line.
	 * @return list<array{0: string, 1: bool}> Text, and whether it's highlighted.
	 */
	public static function split( string $title, string $highlight ): array {
		$ranges = array();
		foreach ( (array) preg_split( '/\R/u', $highlight ) as $phrase ) {
			$phrase = trim( (string) $phrase );
			$length = mb_strlen( $phrase );
			$from   = 0;
			while ( $length > 0 && false !== ( $at = mb_stripos( $title, $phrase, $from ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
				$taken = array_filter(
					$ranges,
					static function ( array $range ) use ( $at, $length ): bool {
						return $at < $range[1] && $at + $length > $range[0];
					}
				);
				if ( ! $taken ) {
					$ranges[] = array( $at, $at + $length );
					break;
				}
				$from = $at + 1;
			}
		}
		sort( $ranges );

		$pieces = array();
		$done   = 0;
		foreach ( $ranges as $range ) {
			if ( $range[0] > $done ) {
				$pieces[] = array( mb_substr( $title, $done, $range[0] - $done ), false );
			}
			$pieces[] = array( mb_substr( $title, $range[0], $range[1] - $range[0] ), true );
			$done     = $range[1];
		}
		if ( $done < mb_strlen( $title ) ) {
			$pieces[] = array( mb_substr( $title, $done ), false );
		}
		return $pieces;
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
}
