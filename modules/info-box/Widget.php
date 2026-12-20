<?php
/**
 * Info Box, legacy widget (docs/widgets/info-box.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\InfoBox;

use Elementor\Controls_Manager;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A card with an icon, image or number, a title, a description and a link: on a button, on the
 * title, or on the whole card. The card fills its column's height and keeps its button at the
 * bottom, so cards in a row line up. CSS only, no script.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'info-box';

	/**
	 * Image sizes offered, as in the pricing table; anything else falls back to medium.
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'large', 'full' );

	/**
	 * Allowed values of the plain choices, the first being the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'media'     => array( 'icon', 'image', 'number', 'none' ),
			'title_tag' => array( 'h3', 'h2', 'h4', 'h5', 'h6', 'p', 'div' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->link_controls();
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
	 * Content tab: the media and the text.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Info box', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'media',
			array(
				'label'   => __( 'Show', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'icon'   => __( 'Icon', 'clean-addons-for-elementor' ),
					'image'  => __( 'Image', 'clean-addons-for-elementor' ),
					'number' => __( 'Number or short text', 'clean-addons-for-elementor' ),
					'none'   => __( 'Nothing', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-bolt',
					'library' => 'fa-solid',
				),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'       => __( 'Image', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Its alternative text comes from the media library. Leave that empty when the title already says it all.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'media' => 'image' ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image size', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium',
				'options'   => array(
					'thumbnail' => __( 'Thumbnail', 'clean-addons-for-elementor' ),
					'medium'    => __( 'Medium', 'clean-addons-for-elementor' ),
					'large'     => __( 'Large', 'clean-addons-for-elementor' ),
					'full'      => __( 'Full', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'media' => 'image' ),
			)
		);
		$this->add_control(
			'number',
			array(
				'label'     => __( 'Number or short text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'default'   => '01',
				'condition' => array( 'media' => 'number' ),
			)
		);
		$this->add_control(
			'above',
			array(
				'label'       => __( 'Text above the title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'default'     => __( 'Quick to set up', 'clean-addons-for-elementor' ),
			)
		);
		$tags = self::choices()['title_tag'];
		sort( $tags );
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title tag', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array_combine( $tags, array_map( 'strtoupper', $tags ) ),
			)
		);
		$this->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'dynamic' => array( 'active' => true ),
				'default' => __( 'Say in a sentence or two what this is and why it matters to your visitor.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'New', 'clean-addons-for-elementor' ),
				'description' => __( 'A short label in the top corner.', 'clean-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: where the box leads.
	 */
	private function link_controls(): void {
		$this->start_controls_section(
			'section_link',
			array( 'label' => __( 'Link', 'clean-addons-for-elementor' ) )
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
		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Button text', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'default'     => __( 'Learn more', 'clean-addons-for-elementor' ),
				'description' => __( 'Shows with a link. Without text, the title is the link.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'button_icon',
			array(
				'label'   => __( 'Button icon', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'skin'    => 'inline',
				'default' => array(
					'value'   => 'fas fa-arrow-right',
					'library' => 'fa-solid',
				),
			)
		);
		$this->add_control(
			'button_icon_side',
			array(
				'label'                => __( 'Button icon position', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'after',
				'toggle'               => false,
				'options'              => array(
					'before' => array(
						'title' => __( 'Before the text', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'after'  => array(
						'title' => __( 'After the text', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'before' => '--clad-ib-button-dir: row-reverse;',
					'after'  => '--clad-ib-button-dir: row;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'whole_box',
			array(
				'label'       => __( 'Whole box clickable', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'A click anywhere on the box follows the link. Keyboards and screen readers still meet one link, on the title.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: where the media sits and how the text aligns.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'position',
			array(
				'label'                => __( 'Icon or image', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'top'   => array(
						'title' => __( 'Above', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'start' => array(
						'title' => __( 'Before the text', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'end'   => array(
						'title' => __( 'After the text', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'top'   => '--clad-ib-flow: column; --clad-ib-cross: var(--clad-ib-items, flex-start);',
					'start' => '--clad-ib-flow: row; --clad-ib-cross: var(--clad-ib-valign, flex-start);',
					'end'   => '--clad-ib-flow: row-reverse; --clad-ib-cross: var(--clad-ib-valign, flex-start);',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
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
					'start'  => '--clad-ib-align: start; --clad-ib-items: flex-start;',
					'center' => '--clad-ib-align: center; --clad-ib-items: center;',
					'end'    => '--clad-ib-align: end; --clad-ib-items: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->add_responsive_control(
			'media_valign',
			array(
				'label'                => __( 'Icon or image beside the text', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'top'    => array(
						'title' => __( 'Top', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'middle' => array(
						'title' => __( 'Middle', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-middle',
					),
				),
				'selectors_dictionary' => array(
					'top'    => '--clad-ib-valign: flex-start;',
					'middle' => '--clad-ib-valign: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between parts', 'clean-addons-for-elementor' ), '--clad-ib-gap' );
		$this->end_controls_section();
	}

	/**
	 * Style tab, after the Design section. Each setting defaults to the design's, and a value set
	 * here wins over every design (info-box.css).
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'box_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-ib-bg' );
		Style_Controls::color( $this, 'box_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-ib-line' );
		Style_Controls::size( $this, 'box_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-ib-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'box_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-ib-radius', array( 'px', 'em', 'rem', '%' ) );
		Style_Controls::spacing( $this, 'box_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-ib-padding' );
		Style_Controls::color( $this, 'box_hover_background', __( 'Background on hover', 'clean-addons-for-elementor' ), '--clad-ib-hover-bg' );
		Style_Controls::color( $this, 'box_hover_border', __( 'Border colour on hover', 'clean-addons-for-elementor' ), '--clad-ib-hover-line' );
		// As the pricing table's cards: Lift by default (owner, 2026-11-09, decisions.md).
		$this->add_control(
			'box_hover',
			array(
				'label'        => __( 'Hover effect', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'lift',
				'options'      => array(
					'none' => __( 'None', 'clean-addons-for-elementor' ),
					'lift' => __( 'Lift', 'clean-addons-for-elementor' ),
					'grow' => __( 'Grow', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-ib-hover-',
				'description'  => __( 'Stays still for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_media',
			array(
				'label' => __( 'Icon, image or number', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-ib-icon' );
		Style_Controls::size( $this, 'image_width', __( 'Image width', 'clean-addons-for-elementor' ), '--clad-ib-image', array( 'px', 'em', 'rem', '%' ) );
		Style_Controls::typography( $this, 'number_typography', '.clad-ib__media--number' );
		Style_Controls::color( $this, 'media_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-ib-media-color' );
		Style_Controls::color( $this, 'media_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-ib-media-bg' );
		Style_Controls::color( $this, 'media_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-ib-media-line' );
		Style_Controls::color( $this, 'media_hover_color', __( 'Colour on hover', 'clean-addons-for-elementor' ), '--clad-ib-media-hover-color' );
		Style_Controls::color( $this, 'media_hover_background', __( 'Background on hover', 'clean-addons-for-elementor' ), '--clad-ib-media-hover-bg' );
		Style_Controls::size( $this, 'media_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-ib-media-radius', array( 'px', 'em', '%' ) );
		Style_Controls::size( $this, 'media_gap', __( 'Space to the text', 'clean-addons-for-elementor' ), '--clad-ib-media-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'above_typography', '.clad-ib__above', __( 'Line above typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'above_color', __( 'Text above colour', 'clean-addons-for-elementor' ), '--clad-ib-above-color' );
		Style_Controls::typography( $this, 'title_typography', '.clad-ib__title', __( 'Title typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'title_color', __( 'Title colour', 'clean-addons-for-elementor' ), '--clad-ib-title-color' );
		Style_Controls::color( $this, 'title_hover_color', __( 'Title colour on hover', 'clean-addons-for-elementor' ), '--clad-ib-title-hover-color' );
		Style_Controls::typography( $this, 'text_typography', '.clad-ib__text', __( 'Description typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'text_color', __( 'Description colour', 'clean-addons-for-elementor' ), '--clad-ib-text-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'button_style',
			array(
				'label'        => __( 'Style', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array(
					''     => __( 'As the design', 'clean-addons-for-elementor' ),
					'text' => __( 'Text link', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-ib-button-',
			)
		);
		Style_Controls::typography( $this, 'button_typography', '.clad-ib__button' );
		Style_Controls::color( $this, 'button_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-ib-button-color' );
		Style_Controls::color( $this, 'button_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-ib-button-bg' );
		Style_Controls::color( $this, 'button_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-ib-button-line' );
		Style_Controls::color( $this, 'button_hover_color', __( 'Text colour on hover', 'clean-addons-for-elementor' ), '--clad-ib-button-hover-color' );
		Style_Controls::color( $this, 'button_hover_background', __( 'Background on hover', 'clean-addons-for-elementor' ), '--clad-ib-button-hover-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_badge',
			array(
				'label' => __( 'Badge', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'badge_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-ib-badge-color' );
		Style_Controls::color( $this, 'badge_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-ib-badge-bg' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$view     = self::view( $settings, (string) $this->get_id() );

		if ( '' === $view['title'] && '' === $view['description'] ) {
			$this->render_empty( __( 'Write a title or a description in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		$view['media_html']  = 'icon' === $view['media'] ? Icons::html( $settings['icon'] ?? null ) : ( 'image' === $view['media'] ? self::image_html( $settings['image'] ?? null, $view['image_size'] ) : '' );
		$view['button_icon'] = '' !== $view['button'] ? Icons::html( $settings['button_icon'] ?? null ) : '';
		if ( in_array( $view['media'], array( 'icon', 'image' ), true ) && '' === $view['media_html'] ) {
			$view['media'] = 'none';
		}
		$this->render_template( 'info-box', $view );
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
		$view = array( 'id' => 'clad-ib-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$link = is_array( $settings['link'] ?? null ) ? $settings['link'] : array();

		$view['number']      = self::text( $settings['number'] ?? '' );
		$view['above']       = self::text( $settings['above'] ?? '' );
		$view['title']       = self::text( $settings['title'] ?? '' );
		$view['description'] = self::text( $settings['description'] ?? '' );
		$view['badge']       = self::text( $settings['badge'] ?? '' );
		$view['url']         = self::url( $link['url'] ?? '' );
		$view['external']    = ! empty( $link['is_external'] );
		$view['nofollow']    = ! empty( $link['nofollow'] );
		$size                = (string) ( $settings['image_size'] ?? '' );
		$view['image_size']  = in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'medium';
		// Without a link there's no button and nothing to click; without a title, the button carries it.
		$view['button']    = '' !== $view['url'] ? self::text( $settings['button_text'] ?? '' ) : '';
		$view['whole_box'] = '' !== $view['url'] && 'yes' === ( $settings['whole_box'] ?? '' ) && '' !== $view['title'];
		if ( 'number' === $view['media'] && '' === $view['number'] ) {
			$view['media'] = 'none';
		}
		// Who holds the link: the title on a whole-box card or without a button, else the button.
		$view['title_link'] = '' !== $view['url'] && '' !== $view['title'] && ( $view['whole_box'] || '' === $view['button'] );
		return $view;
	}

	/**
	 * An image: the media library's chosen size with its srcset and alternative text, or a plain
	 * decorative image for an external or dynamic URL.
	 *
	 * @param mixed  $image Saved media setting.
	 * @param string $size  Whitelisted image size.
	 */
	private static function image_html( $image, string $size ): string {
		if ( ! is_array( $image ) ) {
			return '';
		}
		$id = (int) ( $image['id'] ?? 0 );
		if ( $id > 0 ) {
			$html = wp_get_attachment_image( $id, $size, false, array( 'loading' => 'lazy' ) );
			if ( '' !== $html ) {
				return $html;
			}
		}
		$url = self::url( $image['url'] ?? '' );
		return '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async">' : '';
	}

	/**
	 * What the media's icon or image markup may contain, for wp_kses() in the template.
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
}
