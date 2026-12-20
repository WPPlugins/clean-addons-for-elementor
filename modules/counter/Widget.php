<?php
/**
 * Counter, legacy widget (docs/widgets/counter.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Counter;

use Elementor\Controls_Manager;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A number that counts up to its value when it comes into view, with an optional icon or image, a
 * title and a line of text.
 *
 * The server prints the final number, formatted, so a visitor without the script, a screen reader
 * and a search engine all get the real figure. The script only plays the count over it, in a box
 * already as wide as the widest value, so nothing around it moves (counter.js, counter.css).
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'counter';

	/**
	 * Image sizes offered, as in the info box; anything else falls back to thumbnail.
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'large', 'full' );

	/**
	 * Most decimals a value keeps.
	 */
	const MAX_DECIMALS = 4;

	/**
	 * Allowed values of the plain choices, the first being the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'media'     => array( 'icon', 'image', 'none' ),
			'title_tag' => array( 'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'div' ),
			'separator' => array( '', 'comma', 'dot', 'space', 'apostrophe', 'none' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->number_controls();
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
	 * Content tab: the number, its title and the icon.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Counter', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'end',
			array(
				'label'       => __( 'Number', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'step'        => 'any',
				'dynamic'     => array( 'active' => true ),
				'default'     => 1250,
				'description' => __( 'Decimals count too: 4.8 counts to 4.8.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label'       => __( 'Before the number', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => '$',
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'       => __( 'After the number', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'default'     => '+',
				'placeholder' => '%',
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'default'     => __( 'Projects delivered', 'clean-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$tags = self::choices()['title_tag'];
		sort( $tags );
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title tag', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'p',
				'options' => array_combine( $tags, array_map( 'strtoupper', $tags ) ),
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
			'media',
			array(
				'label'     => __( 'Show', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'icon',
				'options'   => array(
					'icon'  => __( 'Icon', 'clean-addons-for-elementor' ),
					'image' => __( 'Image', 'clean-addons-for-elementor' ),
					'none'  => __( 'Nothing', 'clean-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-chart-line',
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
				'default'   => 'thumbnail',
				'options'   => array(
					'thumbnail' => __( 'Thumbnail', 'clean-addons-for-elementor' ),
					'medium'    => __( 'Medium', 'clean-addons-for-elementor' ),
					'large'     => __( 'Large', 'clean-addons-for-elementor' ),
					'full'      => __( 'Full', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'media' => 'image' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how the number counts and is written.
	 */
	private function number_controls(): void {
		$this->start_controls_section(
			'section_count',
			array( 'label' => __( 'Counting', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'start',
			array(
				'label'   => __( 'Count from', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'step'    => 'any',
				'dynamic' => array( 'active' => true ),
				'default' => 0,
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'       => __( 'Duration (seconds)', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0.1,
				'max'         => 30,
				'step'        => 0.1,
				'default'     => 2,
				'description' => __( 'It counts once, when it comes into view, and slows down at the end. Visitors who ask their device for less motion see the number straight away.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Thousands separator', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''           => __( 'As the site\'s language', 'clean-addons-for-elementor' ),
					'comma'      => __( 'Comma: 1,250.5', 'clean-addons-for-elementor' ),
					'dot'        => __( 'Dot: 1.250,5', 'clean-addons-for-elementor' ),
					'space'      => __( 'Space: 1 250', 'clean-addons-for-elementor' ),
					'apostrophe' => __( 'Apostrophe: 1’250.5', 'clean-addons-for-elementor' ),
					'none'       => __( 'None: 1250', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: where the icon sits and how the text aligns.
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
					'top'   => '--clad-counter-flow: column; --clad-counter-cross: var(--clad-counter-items, center); --clad-counter-main: flex-start; --clad-counter-body: 0 1 auto;',
					'start' => '--clad-counter-flow: row; --clad-counter-cross: center; --clad-counter-body: 1 1 4em; --clad-counter-main: var(--clad-counter-justify, center);',
					'end'   => '--clad-counter-flow: row-reverse; --clad-counter-cross: center; --clad-counter-body: 1 1 4em; --clad-counter-main: var(--clad-counter-justify, center);',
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
					'start'  => '--clad-counter-align: start; --clad-counter-items: flex-start; --clad-counter-justify: flex-start;',
					'center' => '--clad-counter-align: center; --clad-counter-items: center; --clad-counter-justify: center;',
					'end'    => '--clad-counter-align: end; --clad-counter-items: flex-end; --clad-counter-justify: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'title_position',
			array(
				'label'                => __( 'Title', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'toggle'               => false,
				'default'              => 'below',
				'options'              => array(
					'above' => array(
						'title' => __( 'Above the number', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'below' => array(
						'title' => __( 'Below the number', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-bottom',
					),
				),
				'selectors_dictionary' => array(
					'above' => '--clad-counter-title-order: -1;',
					'below' => '--clad-counter-title-order: 0;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between the number and the text', 'clean-addons-for-elementor' ), '--clad-counter-gap' );
		$this->end_controls_section();
	}

	/**
	 * Style tab, after the Design section. Each setting defaults to the design's, and a value set
	 * here wins over every design (counter.css).
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'box',
			array(
				'label'        => __( 'Card', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array(
					''     => __( 'As the design', 'clean-addons-for-elementor' ),
					'none' => __( 'None: the number on the section', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-counter-box-',
			)
		);
		Style_Controls::color( $this, 'box_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-counter-bg' );
		Style_Controls::color( $this, 'box_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-counter-line' );
		Style_Controls::size( $this, 'box_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-counter-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'box_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-counter-radius', array( 'px', 'em', 'rem', '%' ) );
		Style_Controls::spacing( $this, 'box_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-counter-padding' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_media',
			array(
				'label' => __( 'Icon or image', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'icon_size', __( 'Icon size', 'clean-addons-for-elementor' ), '--clad-counter-icon' );
		Style_Controls::size( $this, 'image_width', __( 'Image width', 'clean-addons-for-elementor' ), '--clad-counter-image', array( 'px', 'em', 'rem', '%' ) );
		Style_Controls::color( $this, 'media_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-counter-media-color' );
		Style_Controls::color( $this, 'media_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-counter-media-bg' );
		Style_Controls::color( $this, 'media_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-counter-media-line' );
		Style_Controls::size( $this, 'media_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-counter-media-radius', array( 'px', 'em', '%' ) );
		Style_Controls::size( $this, 'media_gap', __( 'Space to the text', 'clean-addons-for-elementor' ), '--clad-counter-media-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_number',
			array(
				'label' => __( 'Number', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'number_typography', '.clad-counter__number' );
		Style_Controls::color( $this, 'number_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-counter-number-color' );
		Style_Controls::color( $this, 'affix_color', __( 'Before and after colour', 'clean-addons-for-elementor' ), '--clad-counter-affix-color' );
		Style_Controls::size( $this, 'affix_size', __( 'Before and after size', 'clean-addons-for-elementor' ), '--clad-counter-affix-size', array( 'em', '%' ) );
		$this->add_control(
			'affix_raised',
			array(
				'label'        => __( 'Raise them', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'Smaller and level with the top of the number, as in $9⁹⁹ or 98%.', 'clean-addons-for-elementor' ),
				'prefix_class' => 'clad-counter-raised-',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-counter__title', __( 'Title typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'title_color', __( 'Title colour', 'clean-addons-for-elementor' ), '--clad-counter-title-color' );
		Style_Controls::typography( $this, 'text_typography', '.clad-counter__text', __( 'Description typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'text_color', __( 'Description colour', 'clean-addons-for-elementor' ), '--clad-counter-text-color' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$view     = self::view( $settings, (string) $this->get_id() );

		if ( '' === $view['final'] ) {
			$this->render_empty( __( 'Enter a number in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		$view['media_html'] = 'icon' === $view['media'] ? Icons::html( $settings['icon'] ?? null ) : ( 'image' === $view['media'] ? self::image_html( $settings['image'] ?? null, $view['image_size'] ) : '' );
		if ( '' === $view['media_html'] ) {
			$view['media'] = 'none';
		}
		$this->render_template( 'counter', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, a number, or
	 * text for esc_html().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-counter-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$size               = (string) ( $settings['image_size'] ?? '' );
		$view['image_size'] = in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'thumbnail';
		// The space next to the number stays: " km" sits apart from it, "$ " too.
		$view['prefix'] = self::affix( $settings['prefix'] ?? '', 'ltrim' );
		$view['suffix'] = self::affix( $settings['suffix'] ?? '', 'rtrim' );
		$view['title']  = self::text( $settings['title'] ?? '' );
		$view['text']   = self::text( $settings['description'] ?? '' );

		$end                   = self::number( $settings['end'] ?? '' );
		$start                 = self::number( $settings['start'] ?? '' ) ?? array( 0.0, 0 );
		list( $group, $point ) = self::separators( $view['separator'] );
		$view['group']         = $group;
		$view['point']         = $point;
		if ( null === $end ) {
			$view['final'] = '';
			return $view;
		}
		// Both ends show as many decimals as the more precise one was written with: 0 to 4.8 counts in tenths.
		$decimals         = max( $end[1], $start[1] );
		$view['from']     = self::raw( $start[0] );
		$view['to']       = self::raw( $end[0] );
		$view['decimals'] = $decimals;
		$view['final']    = self::format( $end[0], $decimals, $group, $point );
		$view['first']    = self::format( $start[0], $decimals, $group, $point );
		// How many characters the number line holds, so the stylesheet can fit it to a narrow card.
		$view['chars']    = mb_strlen( $view['prefix'] . ( mb_strlen( $view['first'] ) > mb_strlen( $view['final'] ) ? $view['first'] : $view['final'] ) . $view['suffix'] );
		$duration         = is_numeric( $settings['duration'] ?? null ) ? (float) $settings['duration'] : 2.0;
		$view['duration'] = (int) round( 1000 * ( $duration > 0 ? min( $duration, 30.0 ) : 2.0 ) );
		return $view;
	}

	/**
	 * A number for the script: a dot for the decimal mark whatever the server's locale, no exponent.
	 *
	 * @param float $value The number.
	 */
	public static function raw( float $value ): string {
		$text = sprintf( '%.' . self::MAX_DECIMALS . 'F', $value );
		return false !== strpos( $text, '.' ) ? rtrim( rtrim( $text, '0' ), '.' ) : $text;
	}

	/**
	 * A number as the site's visitors read it, the same way counter.js writes each step.
	 *
	 * @param float  $value    The number.
	 * @param int    $decimals Decimals shown.
	 * @param string $group    Thousands separator.
	 * @param string $point    Decimal mark.
	 */
	public static function format( float $value, int $decimals, string $group, string $point ): string {
		$text = number_format( abs( $value ), $decimals, $point, $group );
		// No "-0" for a value that rounds to zero.
		return ( $value < 0 && preg_match( '/[1-9]/', $text ) ? '-' : '' ) . $text;
	}

	/**
	 * The thousands separator and decimal mark of a choice. The site's language comes from
	 * WordPress's own number format, as number_format_i18n() uses it.
	 *
	 * @param string $choice Whitelisted separator choice.
	 * @return array{0: string, 1: string}
	 */
	public static function separators( string $choice ): array {
		global $wp_locale;
		$format = isset( $wp_locale->number_format ) && is_array( $wp_locale->number_format ) ? $wp_locale->number_format : array();
		$group  = html_entity_decode( (string) ( $format['thousands_sep'] ?? ',' ), ENT_QUOTES, 'UTF-8' );
		$point  = html_entity_decode( (string) ( $format['decimal_point'] ?? '.' ), ENT_QUOTES, 'UTF-8' );
		$point  = '' !== $point ? $point : '.';
		switch ( $choice ) {
			case 'comma':
				return array( ',', '.' );
			case 'dot':
				return array( '.', ',' );
			case 'space':
				// A no-break space, so a number never splits across two lines.
				return array( "\u{00A0}", $point );
			case 'apostrophe':
				return array( '’', '.' );
			case 'none':
				return array( '', $point );
		}
		return array( ' ' === $group ? "\u{00A0}" : $group, $point );
	}

	/**
	 * A number setting as a value and the decimals it was written with (at most four), or null when
	 * it isn't a number. Thousands separators and spaces typed in are dropped: "1,250" is 1250.
	 *
	 * @param mixed $value Saved value, a number or the text of a dynamic tag.
	 * @return array{0: float, 1: int}|null
	 */
	public static function number( $value ): ?array {
		if ( ! is_scalar( $value ) || is_bool( $value ) ) {
			return null;
		}
		// An exponent is refused before the letters go, or "1e5" would read as 15.
		if ( preg_match( '/\d\s*e\s*[+\-]?\d/i', (string) $value ) ) {
			return null;
		}
		$text = preg_replace( '/[^0-9.\-]/', '', (string) $value );
		if ( ! is_string( $text ) || ! is_numeric( $text ) ) {
			return null;
		}
		$dot = strpos( $text, '.' );
		return array( (float) $text, false === $dot ? 0 : min( self::MAX_DECIMALS, strlen( $text ) - $dot - 1 ) );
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
		$url = esc_url_raw( self::text( $image['url'] ?? '' ) );
		return '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async">' : '';
	}

	/**
	 * What the icon or image markup may contain, for wp_kses() in the template.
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
	 * What goes before or after the number, trimmed on its outer side only. Spaces alone are nothing.
	 *
	 * @param mixed  $value Saved value.
	 * @param string $trim  'ltrim' before the number, 'rtrim' after it.
	 */
	private static function affix( $value, string $trim ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = 'ltrim' === $trim ? ltrim( (string) $value ) : rtrim( (string) $value );
		return '' !== trim( $text ) ? $text : '';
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
