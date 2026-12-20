<?php
/**
 * Before/after comparison, legacy widget (docs/widgets/before-after.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\BeforeAfter;

use Elementor\Controls_Manager;
use Elementor\Utils;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * Two images stacked, the second clipped at the divider. A native range input carries the
 * position, so arrow keys and screen readers move it; the script adds drag, hover and click.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'before-after';

	/**
	 * Aspect ratios: value => [ translated label, CSS ratio ]. `original` takes the after image's
	 * own ratio.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function ratios(): array {
		return array(
			'original' => array( __( 'Original (after image)', 'clean-addons-for-elementor' ), '' ),
			'16-9'     => array( '16:9', '16 / 9' ),
			'3-2'      => array( '3:2', '3 / 2' ),
			'4-3'      => array( '4:3', '4 / 3' ),
			'1-1'      => array( '1:1', '1 / 1' ),
			'4-5'      => array( '4:5', '4 / 5' ),
			'9-16'     => array( '9:16', '9 / 16' ),
		);
	}

	/**
	 * Allowed values of the plain choices, the first being the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'orientation'    => array( 'horizontal', 'vertical' ),
			'move'           => array( 'drag', 'hover', 'click' ),
			'labels'         => array( 'always', 'hover', 'none' ),
			'label_position' => array( 'start', 'center', 'end' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->image_controls();
		$this->comparison_controls();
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
	 * Content tab: the two images, their labels and alt text.
	 */
	private function image_controls(): void {
		$this->start_controls_section(
			'section_images',
			array( 'label' => __( 'Images', 'clean-addons-for-elementor' ) )
		);
		$sides = array(
			'before' => __( 'Before', 'clean-addons-for-elementor' ),
			'after'  => __( 'After', 'clean-addons-for-elementor' ),
		);
		foreach ( $sides as $side => $name ) {
			$this->add_control(
				$side . '_image',
				array(
					/* translators: %s: "Before" or "After" */
					'label'     => sprintf( __( '%s image', 'clean-addons-for-elementor' ), $name ),
					'type'      => Controls_Manager::MEDIA,
					'dynamic'   => array( 'active' => true ),
					'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
					'separator' => 'after' === $side ? 'before' : 'default',
				)
			);
			$this->add_control(
				$side . '_label',
				array(
					'label'   => __( 'Label', 'clean-addons-for-elementor' ),
					'type'    => Controls_Manager::TEXT,
					'default' => $name,
					'dynamic' => array( 'active' => true ),
				)
			);
			$this->add_control(
				$side . '_alt',
				array(
					'label'       => __( 'Alternative text', 'clean-addons-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'dynamic'     => array( 'active' => true ),
					'description' => __( 'Empty uses the alternative text from the media library.', 'clean-addons-for-elementor' ),
				)
			);
		}

		// WordPress's own sizes by translated names; a theme's or plugin's by its slug, as Elementor
		// names them.
		$named = array(
			'thumbnail'    => __( 'Thumbnail', 'clean-addons-for-elementor' ),
			'medium'       => __( 'Medium', 'clean-addons-for-elementor' ),
			'medium_large' => __( 'Medium large', 'clean-addons-for-elementor' ),
			'large'        => __( 'Large', 'clean-addons-for-elementor' ),
		);
		$sizes = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$sizes[ $size ] = $named[ $size ] ?? ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		$sizes['full'] = __( 'Full', 'clean-addons-for-elementor' );
		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image size', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'large',
				'options'   => $sizes,
				'separator' => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how the comparison moves and looks.
	 */
	private function comparison_controls(): void {
		$this->start_controls_section(
			'section_comparison',
			array( 'label' => __( 'Comparison', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'orientation',
			array(
				'label'   => __( 'Orientation', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal (side by side)', 'clean-addons-for-elementor' ),
					'vertical'   => __( 'Vertical (top and bottom)', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'move',
			array(
				'label'   => __( 'Move the divider by', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'drag',
				'options' => array(
					'drag'  => __( 'Dragging', 'clean-addons-for-elementor' ),
					'hover' => __( 'Following the mouse', 'clean-addons-for-elementor' ),
					'click' => __( 'Clicking or tapping', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'start',
			array(
				'label'      => __( 'Starting position', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 50,
				),
			)
		);
		$ratios = array();
		foreach ( self::ratios() as $value => $ratio ) {
			$ratios[ $value ] = $ratio[0];
		}
		$this->add_control(
			'ratio',
			array(
				'label'   => __( 'Aspect ratio', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'original',
				'options' => $ratios,
			)
		);
		$this->add_control(
			'labels',
			array(
				'label'     => __( 'Labels', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'always',
				'options'   => array(
					'always' => __( 'Always', 'clean-addons-for-elementor' ),
					'hover'  => __( 'On hover', 'clean-addons-for-elementor' ),
					'none'   => __( 'Hidden', 'clean-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'label_position',
			array(
				'label'     => __( 'Label position', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'start',
				'options'   => array(
					'start'  => __( 'Top or start', 'clean-addons-for-elementor' ),
					'center' => __( 'Middle', 'clean-addons-for-elementor' ),
					'end'    => __( 'Bottom or end', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'labels!' => 'none' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section. Each colour defaults to the design's, and a
	 * colour set here wins over every design (before-after.css).
	 */
	private function style_controls(): void {
		// The outer frame first, then its parts, as in every widget.
		$this->start_controls_section(
			'section_style_frame',
			array(
				'label' => __( 'Frame', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'frame_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-ba-radius', array( 'px', 'em', '%' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_handle',
			array(
				'label' => __( 'Divider and handle', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'line_color', __( 'Divider colour', 'clean-addons-for-elementor' ), '--clad-ba-line-color' );
		Style_Controls::size( $this, 'line_width', __( 'Divider thickness', 'clean-addons-for-elementor' ), '--clad-ba-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'knob_size', __( 'Handle size', 'clean-addons-for-elementor' ), '--clad-ba-knob-size', array( 'px', 'em' ) );
		Style_Controls::color( $this, 'knob_background', __( 'Handle background', 'clean-addons-for-elementor' ), '--clad-ba-knob-bg' );
		Style_Controls::color( $this, 'knob_color', __( 'Handle arrows', 'clean-addons-for-elementor' ), '--clad-ba-knob-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_labels',
			array(
				'label'     => __( 'Labels', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'labels!' => 'none' ),
			)
		);
		Style_Controls::typography( $this, 'label_typography', '.clad-ba__label' );
		Style_Controls::color( $this, 'label_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-ba-label-color' );
		Style_Controls::color( $this, 'label_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-ba-label-bg' );
		Style_Controls::spacing( $this, 'label_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-ba-label-padding' );
		Style_Controls::size( $this, 'label_offset', __( 'Distance from the edge', 'clean-addons-for-elementor' ), '--clad-ba-label-offset' );
		Style_Controls::size( $this, 'label_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-ba-label-radius' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		$size = (string) ( $settings['image_size'] ?? 'large' );
		foreach ( array( 'before', 'after' ) as $side ) {
			$view[ $side ]['html'] = self::image_html( $view[ $side ], $size );
		}
		if ( '' === $view['before']['html'] || '' === $view['after']['html'] ) {
			$this->render_empty( __( 'Choose a before and an after image in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		if ( '' === $view['ratio'] ) {
			$view['ratio'] = self::own_ratio( $view['after'], $size );
		}
		$this->render_template( 'before-after', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, a number or
	 * text; image markup is built in render().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-ba-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}

		$ratios        = self::ratios();
		$ratio         = (string) ( $settings['ratio'] ?? '' );
		$view['ratio'] = isset( $ratios[ $ratio ] ) ? $ratios[ $ratio ][1] : '';

		$start         = $settings['start']['size'] ?? 50;
		$view['start'] = is_numeric( $start ) ? (int) round( min( 100, max( 0, (float) $start ) ) ) : 50;

		$names = array(
			'before' => __( 'Before', 'clean-addons-for-elementor' ),
			'after'  => __( 'After', 'clean-addons-for-elementor' ),
		);
		foreach ( $names as $side => $name ) {
			$image = is_array( $settings[ $side . '_image' ] ?? null ) ? $settings[ $side . '_image' ] : array();
			$label = self::text( $settings[ $side . '_label' ] ?? '' );
			$media = (int) ( $image['id'] ?? 0 );
			$alt   = self::text( $settings[ $side . '_alt' ] ?? '' );
			if ( '' === $alt && $media > 0 ) {
				$alt = self::text( get_post_meta( $media, '_wp_attachment_image_alt', true ) );
			}

			$view[ $side ] = array(
				'id'    => $media,
				'url'   => self::url( $image['url'] ?? '' ),
				'label' => $label,
				// An image that says nothing about itself is at least named by its label.
				'alt'   => '' !== $alt ? $alt : ( '' !== $label ? $label : $name ),
			);
		}

		$view['range_label'] = sprintf(
			/* translators: 1: before image description, 2: after image description */
			__( 'Compare %1$s with %2$s', 'clean-addons-for-elementor' ),
			$view['before']['alt'],
			$view['after']['alt']
		);
		/* translators: %d: how much of the before image shows, in percent. Keep "%d" and "%%". */
		$view['valuetext'] = __( '%d%% before', 'clean-addons-for-elementor' );
		return $view;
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
	 * An image URL, or '' when empty or unsafe (spec §4).
	 *
	 * @param mixed $url Saved URL.
	 */
	private static function url( $url ): string {
		$url = self::text( $url );
		return '' !== $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * One image: the media library's, with its srcset, or a plain image for an external or
	 * dynamic URL. Not draggable, so dragging moves the divider instead of the picture.
	 *
	 * @param array{id: int, url: string, alt: string} $image Image values from view().
	 * @param string                                   $size  Image size.
	 */
	private static function image_html( array $image, string $size ): string {
		$attrs = array(
			'class'     => 'clad-ba__img',
			'alt'       => $image['alt'],
			'draggable' => 'false',
		);
		if ( $image['id'] > 0 ) {
			$html = wp_get_attachment_image( $image['id'], $size, false, $attrs );
			if ( '' !== $html ) {
				return $html;
			}
		}
		if ( '' === $image['url'] ) {
			return '';
		}
		return '<img class="clad-ba__img" src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $image['alt'] ) . '" draggable="false" loading="lazy" decoding="async">';
	}

	/**
	 * The after image's own ratio, as CSS (`1600 / 900`), or 3 / 2 when it isn't known.
	 *
	 * @param array{id: int} $image Image values from view().
	 * @param string         $size  Image size.
	 */
	private static function own_ratio( array $image, string $size ): string {
		$src = $image['id'] > 0 ? wp_get_attachment_image_src( $image['id'], $size ) : false;
		if ( is_array( $src ) && (int) $src[1] > 0 && (int) $src[2] > 0 ) {
			return (int) $src[1] . ' / ' . (int) $src[2];
		}
		return '3 / 2';
	}

	/**
	 * What image markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function image_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority', 'draggable' ), true ),
		);
	}
}
