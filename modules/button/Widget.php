<?php
/**
 * Button, legacy widget (docs/widgets/button.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Button;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A link styled as a button: text, an optional second line and icon, in three sizes. Without a
 * link it shows as a button but isn't one, so keyboards skip it. CSS only, no script.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'button';

	/**
	 * Allowed values of the plain choices, the first being the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'icon_side' => array( 'after', 'before' ),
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
	 * Content tab: what the button says and where it leads.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_button',
			array( 'label' => __( 'Button', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default' => __( 'Get started', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'sub',
			array(
				'label'       => __( 'Second line', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Smaller, under the text: a price, a file size, "Free for 14 days".', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow', 'custom_attributes' ),
				'placeholder' => 'https://',
				'description' => __( 'Without a link, it looks like a button but does nothing. Extra attributes: data-, aria-, title, download and hreflang.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
				'skin'  => 'inline',
			)
		);
		$this->add_control(
			'icon_side',
			array(
				'label'     => __( 'Icon position', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'after',
				'toggle'    => false,
				'options'   => array(
					'before' => array(
						'title' => __( 'Before the text', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'after'  => array(
						'title' => __( 'After the text', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'condition' => array( 'icon[value]!' => '' ),
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Name for screen readers', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Needed when the button shows only an icon. With text, leave it empty: screen readers read the text.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'button_id',
			array(
				'label'       => __( 'Button ID', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'ai'          => array( 'active' => false ),
				'description' => __( 'An id on the link itself, for analytics. Letters, numbers, - and _ only.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: size and alignment.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'size',
			array(
				'label'        => __( 'Size', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'md',
				'options'      => array(
					'sm' => __( 'Small', 'clean-addons-for-elementor' ),
					'md' => __( 'Medium', 'clean-addons-for-elementor' ),
					'lg' => __( 'Large', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-btn-size-',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Centre', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => __( 'End', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
					'stretch' => array(
						'title' => __( 'Full width', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors_dictionary' => array(
					'start'   => '--clad-btn-justify: flex-start; --clad-btn-width: auto;',
					'center'  => '--clad-btn-justify: center; --clad-btn-width: auto;',
					'end'     => '--clad-btn-justify: flex-end; --clad-btn-width: auto;',
					'stretch' => '--clad-btn-justify: stretch; --clad-btn-width: 100%;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab, after the design section: each control overrides the design.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'text_typography', '.clad-btn', __( 'Text typography', 'clean-addons-for-elementor' ) );
		Style_Controls::typography( $this, 'sub_typography', '.clad-btn__sub', __( 'Second line typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'text_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-btn-color' );
		Style_Controls::color( $this, 'background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-btn-bg' );
		Style_Controls::color( $this, 'border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-btn-line' );
		Style_Controls::size( $this, 'border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-btn-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-btn-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::spacing( $this, 'padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-btn-padding' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-btn',
			)
		);
		Style_Controls::color( $this, 'hover_color', __( 'Text colour on hover', 'clean-addons-for-elementor' ), '--clad-btn-hover-color' );
		Style_Controls::color( $this, 'hover_background', __( 'Background on hover', 'clean-addons-for-elementor' ), '--clad-btn-hover-bg' );
		Style_Controls::color( $this, 'hover_border', __( 'Border colour on hover', 'clean-addons-for-elementor' ), '--clad-btn-hover-line' );
		$this->add_control(
			'hover',
			array(
				'label'        => __( 'Hover effect', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'none',
				'options'      => array(
					'none' => __( 'Colours only', 'clean-addons-for-elementor' ),
					'lift' => __( 'Lift', 'clean-addons-for-elementor' ),
					'grow' => __( 'Grow', 'clean-addons-for-elementor' ),
					'icon' => __( 'Move the icon', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-btn-hover-',
				'description'  => __( 'Stays still for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_icon',
			array(
				'label' => __( 'Icon', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'icon_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-btn-icon' );
		Style_Controls::size( $this, 'icon_gap', __( 'Space to the text', 'clean-addons-for-elementor' ), '--clad-btn-gap' );
		Style_Controls::color( $this, 'icon_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-btn-icon-color' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings     = $this->get_settings_for_display();
		$settings     = is_array( $settings ) ? $settings : array();
		$view         = self::view( $settings );
		$view['icon'] = Icons::html( $settings['icon'] ?? null );

		// Nothing to show, or nothing to call an icon-only button by.
		if ( '' === $view['text'] && ( '' === $view['icon'] || '' === $view['label'] ) ) {
			$this->render_empty( __( 'Write the button\'s text, or its name for screen readers when it shows only an icon.', 'clean-addons-for-elementor' ) );
			return;
		}
		$this->render_template( 'button', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, or a URL
	 * for esc_url().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings ): array {
		$view = array();
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$link = is_array( $settings['link'] ?? null ) ? $settings['link'] : array();

		$view['text']      = self::text( $settings['text'] ?? '' );
		$view['sub']       = '' !== $view['text'] ? self::text( $settings['sub'] ?? '' ) : '';
		$view['label']     = self::text( $settings['label'] ?? '' );
		$view['url']       = self::url( $link['url'] ?? '' );
		$view['external']  = '' !== $view['url'] && ! empty( $link['is_external'] );
		$view['nofollow']  = '' !== $view['url'] && ! empty( $link['nofollow'] );
		$view['attrs']     = '' !== $view['url'] ? self::attributes( $link['custom_attributes'] ?? '' ) : array();
		$view['button_id'] = (string) preg_replace( '/[^A-Za-z0-9_-]/', '', self::text( $settings['button_id'] ?? '' ) );
		return $view;
	}

	/**
	 * The link's extra attributes, typed in Elementor's link options as key|value pairs, comma
	 * separated. Only attributes that can't run script or change where the link goes are kept:
	 * data-*, aria-*, title, download and hreflang. Values are escaped in the template.
	 *
	 * @param mixed $raw Saved custom attributes.
	 * @return array<string, string>
	 */
	public static function attributes( $raw ): array {
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}
		$kept = array();
		foreach ( explode( ',', $raw ) as $pair ) {
			$parts = explode( '|', $pair, 2 );
			$key   = strtolower( trim( $parts[0] ) );
			if ( 1 !== preg_match( '/^(data-[a-z0-9_.-]+|aria-[a-z]+|title|download|hreflang)$/', $key ) || 'aria-describedby' === $key ) {
				continue;
			}
			$kept[ $key ] = trim( $parts[1] ?? '' );
		}
		return $kept;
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
