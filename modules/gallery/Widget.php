<?php
/**
 * Gallery, legacy widget (docs/widgets/gallery.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Gallery;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;
use CleanAddons\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Photos from the media library in a grid, masonry columns or justified rows. Images can come in
 * named groups, which become filter buttons. A click opens the image full size in our viewer (the
 * browser's own dialog), in Elementor's lightbox, or as the file itself. Without a script every
 * image is shown and each link opens its file.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'gallery';

	/**
	 * Image sizes offered; srcset gives the browser the others.
	 */
	const IMAGE_SIZES = array( 'large', 'medium_large', 'medium', 'thumbnail', 'full' );

	/**
	 * Allowed values of the settings that pick between fixed options; the first is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'type'             => array( 'single', 'filtered' ),
			'order'            => array( '', 'random' ),
			'layout'           => array( 'grid', 'masonry', 'justified' ),
			'last_row'         => array( 'start', 'fill' ),
			'caption'          => array( 'none', 'caption', 'title', 'alt', 'description' ),
			'caption_position' => array( 'below', 'over', 'hover' ),
			'link'             => array( 'viewer', 'elementor', 'file', 'custom', 'none' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->image_controls();
		$this->layout_controls();
		$this->caption_controls();
		$this->opening_controls();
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
	 * Content tab: the images, in one set or in named groups with filters.
	 */
	private function image_controls(): void {
		$this->start_controls_section(
			'section_images',
			array( 'label' => __( 'Images', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Images', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'single',
				'options' => array(
					'single'   => __( 'One set', 'clean-addons-for-elementor' ),
					'filtered' => __( 'Groups, with filters', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'images',
			array(
				'label'     => __( 'Add images', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::GALLERY,
				'default'   => array(),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'type' => 'single' ),
			)
		);

		$groups = new Repeater();
		$groups->add_control(
			'name',
			array(
				'label'       => __( 'Filter name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'The button that shows only these images. Empty: they show under the first filter only.', 'clean-addons-for-elementor' ),
			)
		);
		$groups->add_control(
			'images',
			array(
				'label'   => __( 'Add images', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::GALLERY,
				'default' => array(),
				'dynamic' => array( 'active' => true ),
			)
		);
		$groups->add_control(
			'first',
			array(
				'label'        => __( 'Shown first', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'This group\'s filter is chosen as the page opens, rather than the first filter.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'groups',
			array(
				'label'       => __( 'Groups', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $groups->get_controls(),
				'title_field' => '{{ name }}',
				'default'     => array(
					array( 'name' => __( 'Interiors', 'clean-addons-for-elementor' ) ),
					array( 'name' => __( 'Gardens', 'clean-addons-for-elementor' ) ),
				),
				'condition'   => array( 'type' => 'filtered' ),
			)
		);
		$this->add_control(
			'all_label',
			array(
				'label'       => __( 'Label of the filter for every image', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'All', 'clean-addons-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Empty: no such filter, and the first group shows first, unless another is set to.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'type' => 'filtered' ),
			)
		);
		$this->add_control(
			'order',
			array(
				'label'     => __( 'Order', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => __( 'As added', 'clean-addons-for-elementor' ),
					'random' => __( 'Random', 'clean-addons-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'       => __( 'Image size', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'large',
				'options'     => array(
					'large'        => __( 'Large', 'clean-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'clean-addons-for-elementor' ),
					'medium'       => __( 'Medium', 'clean-addons-for-elementor' ),
					'thumbnail'    => __( 'Thumbnail', 'clean-addons-for-elementor' ),
					'full'         => __( 'Full', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'The largest the browser loads; it picks a smaller one for small screens.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'       => __( 'Images shown at first', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'step'        => 1,
				'description' => __( 'The rest come with a "Show more" button, as many again each time. Empty: all of them.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'more_label',
			array(
				'label'     => __( 'Button label', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Show more', 'clean-addons-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'limit!' => '' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how the images are laid out.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'      => __( 'Grid: same shape', 'clean-addons-for-elementor' ),
					'masonry'   => __( 'Masonry: columns, each image whole', 'clean-addons-for-elementor' ),
					'justified' => __( 'Justified: rows, each image whole', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'clean-addons-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '4',
				'tablet_default' => '3',
				'mobile_default' => '2',
				'options'        => array_combine( array( '1', '2', '3', '4', '5', '6', '7', '8' ), array( '1', '2', '3', '4', '5', '6', '7', '8' ) ),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-gallery-columns: {{VALUE}};' ),
				'condition'      => array( 'layout!' => 'justified' ),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'                => __( 'Shape', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '1-1',
				'options'              => array(
					'1-1'  => __( 'Square', 'clean-addons-for-elementor' ),
					'4-3'  => __( 'Landscape, 4:3', 'clean-addons-for-elementor' ),
					'3-2'  => __( 'Landscape, 3:2', 'clean-addons-for-elementor' ),
					'16-9' => __( 'Wide, 16:9', 'clean-addons-for-elementor' ),
					'3-4'  => __( 'Portrait, 3:4', 'clean-addons-for-elementor' ),
					'2-3'  => __( 'Portrait, 2:3', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'1-1'  => '1',
					'4-3'  => '4 / 3',
					'3-2'  => '3 / 2',
					'16-9' => '16 / 9',
					'3-4'  => '3 / 4',
					'2-3'  => '2 / 3',
				),
				'selectors'            => array( '{{WRAPPER}}' => '--clad-gallery-ratio: {{VALUE}};' ),
				'description'          => __( 'Images are cropped to it, from the middle.', 'clean-addons-for-elementor' ),
				'condition'            => array( 'layout' => 'grid' ),
			)
		);
		$this->add_responsive_control(
			'row_height',
			array(
				'label'          => __( 'Row height', 'clean-addons-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array(
					'px' => array(
						'min' => 60,
						'max' => 600,
					),
				),
				'default'        => array(
					'unit' => 'px',
					'size' => 240,
				),
				'tablet_default' => array(
					'unit' => 'px',
					'size' => 200,
				),
				'mobile_default' => array(
					'unit' => 'px',
					'size' => 140,
				),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-gallery-row: {{SIZE}}{{UNIT}};' ),
				'description'    => __( 'Rows grow from it to fill the width, so each is a little taller.', 'clean-addons-for-elementor' ),
				'condition'      => array( 'layout' => 'justified' ),
			)
		);
		$this->add_control(
			'last_row',
			array(
				'label'     => __( 'Last row', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'start',
				'options'   => array(
					'start' => __( 'At its height, from the start', 'clean-addons-for-elementor' ),
					'fill'  => __( 'Filling the width', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'layout' => 'justified' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between images', 'clean-addons-for-elementor' ), '--clad-gallery-gap' );
		$this->end_controls_section();
	}

	/**
	 * Content tab: captions, from the media library.
	 */
	private function caption_controls(): void {
		$this->start_controls_section(
			'section_captions',
			array( 'label' => __( 'Captions', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Caption', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => array(
					'none'        => __( 'None', 'clean-addons-for-elementor' ),
					'caption'     => __( 'The image\'s caption', 'clean-addons-for-elementor' ),
					'title'       => __( 'The image\'s title', 'clean-addons-for-elementor' ),
					'alt'         => __( 'The image\'s alternative text', 'clean-addons-for-elementor' ),
					'description' => __( 'The image\'s description', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'As written in the media library.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'caption_position',
			array(
				'label'       => __( 'Where', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'below',
				'options'     => array(
					'below' => __( 'Below the image', 'clean-addons-for-elementor' ),
					'over'  => __( 'Over the image', 'clean-addons-for-elementor' ),
					'hover' => __( 'Over it, on hover and focus', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'On touch screens, which can\'t hover, captions on hover always show.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'caption!' => 'none' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: what a click on an image does.
	 */
	private function opening_controls(): void {
		$this->start_controls_section(
			'section_opening',
			array( 'label' => __( 'Opening an image', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'A click opens', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'viewer',
				'options'     => array(
					'viewer'    => __( 'The image, in this gallery\'s viewer', 'clean-addons-for-elementor' ),
					'elementor' => __( 'The image, in Elementor\'s lightbox', 'clean-addons-for-elementor' ),
					'file'      => __( 'The image file', 'clean-addons-for-elementor' ),
					'custom'    => __( 'Each image\'s own link', 'clean-addons-for-elementor' ),
					'none'      => __( 'Nothing', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'Elementor\'s lightbox looks as set in Site Settings, like other images on the site. Each image\'s own link is set in the media library: its Gallery link, in its details. An image without one has no link.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'link_new_tab',
			array(
				'label'        => __( 'Open in a new tab', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'link' => 'custom' ),
			)
		);
		$viewer = array( 'link' => 'viewer' );
		$this->add_control(
			'viewer_caption',
			array(
				'label'        => __( 'Caption in the viewer', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'The one chosen under Captions, or the image\'s caption when none is.', 'clean-addons-for-elementor' ),
				'condition'    => $viewer,
			)
		);
		$this->add_control(
			'viewer_count',
			array(
				'label'        => __( 'Image count, "3 of 12"', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => $viewer,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab, after the design: images, captions, filters, the button and the viewer.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_images',
			array(
				'label' => __( 'Images', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'image_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-gallery-radius', array( 'px', 'em', 'rem', '%' ) );
		Style_Controls::color( $this, 'image_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-gallery-line' );
		Style_Controls::size( $this, 'image_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-gallery-line-width', array( 'px' ) );
		$this->add_control(
			'hover',
			array(
				'label'        => __( 'On hover', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'zoom',
				'options'      => array(
					'none' => __( 'Nothing', 'clean-addons-for-elementor' ),
					'zoom' => __( 'A slight zoom', 'clean-addons-for-elementor' ),
					'dim'  => __( 'A slight shade', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-gallery-hover-',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_captions',
			array(
				'label'     => __( 'Captions', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption!' => 'none' ),
			)
		);
		Style_Controls::typography( $this, 'caption_typography', '.clad-gallery__caption' );
		Style_Controls::color( $this, 'caption_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-gallery-caption-color' );
		Style_Controls::color( $this, 'caption_background', __( 'Background over the image', 'clean-addons-for-elementor' ), '--clad-gallery-caption-bg' );
		$this->add_responsive_control(
			'caption_align',
			array(
				'label'     => __( 'Alignment', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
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
				'selectors' => array( '{{WRAPPER}}' => '--clad-gallery-caption-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_filters',
			array(
				'label'     => __( 'Filters', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'type' => 'filtered' ),
			)
		);
		$this->add_responsive_control(
			'filter_align',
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
					'start'  => 'flex-start',
					'center' => 'center',
					'end'    => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}}' => '--clad-gallery-filter-align: {{VALUE}};' ),
			)
		);
		Style_Controls::typography( $this, 'filter_typography', '.clad-gallery__filter' );
		Style_Controls::color( $this, 'filter_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-gallery-filter-ink' );
		Style_Controls::color( $this, 'filter_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-gallery-filter-bg' );
		Style_Controls::color( $this, 'filter_active_color', __( 'Chosen filter\'s text colour', 'clean-addons-for-elementor' ), '--clad-gallery-filter-now-ink' );
		Style_Controls::color( $this, 'filter_active_background', __( 'Chosen filter\'s background', 'clean-addons-for-elementor' ), '--clad-gallery-filter-now-bg' );
		Style_Controls::size( $this, 'filter_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-gallery-filter-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::size( $this, 'filter_space', __( 'Space below the filters', 'clean-addons-for-elementor' ), '--clad-gallery-filter-space' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_more',
			array(
				'label'     => __( '"Show more" button', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'limit!' => '' ),
			)
		);
		Style_Controls::typography( $this, 'more_typography', '.clad-gallery__more' );
		Style_Controls::color( $this, 'more_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-gallery-more-ink' );
		Style_Controls::color( $this, 'more_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-gallery-more-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_viewer',
			array(
				'label'     => __( 'Viewer', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'link' => 'viewer' ),
			)
		);
		Style_Controls::color( $this, 'viewer_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-gallery-viewer-bg' );
		Style_Controls::color( $this, 'viewer_color', __( 'Text and buttons', 'clean-addons-for-elementor' ), '--clad-gallery-viewer-ink' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$view     = self::view( $settings, (string) $this->get_id() );
		$caption  = 'none' !== $view['caption'] ? $view['caption'] : 'caption';
		$widths   = Media::breakpoints();
		// Elementor's optimized image loading, on by default, lazy-loads every image after the
		// page's first few; adding our own would print the attribute twice. Without it, the first
		// row loads at once, as it's likely in view, and the rest as they come near.
		$eager = Media::elementor_lazy_loads() ? PHP_INT_MAX : ( 'justified' === $view['layout'] ? 4 : $view['columns']['desktop'] );
		$items = array();
		foreach ( $view['items'] as $i => $item ) {
			$ratio = $item['id'] > 0 ? self::ratio( $item['id'] ) : 1.0;
			$media = self::media( $item['id'], $item['url'], $view['image_size'], $caption, self::sizes( $view, $ratio, $widths ), $i >= $eager );
			if ( null !== $media ) {
				$items[] = array_merge( $item, $media );
			}
		}
		if ( array() === $items ) {
			$this->render_empty( __( 'Add images in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		$view['items'] = self::arrange( $items, $view['initial'], $view['limit'] );
		$this->render_template( 'gallery', $view );
	}

	/**
	 * Template values from settings, before the media library is read: whitelisted choices, the
	 * groups that have a name and images, and each image once, with the groups it's in (counted
	 * from 1). Everything the template prints is whitelisted, a number, or text for esc_html().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-gallery-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$size               = (string) ( $settings['image_size'] ?? '' );
		$view['image_size'] = in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'large';
		$view['viewer']     = 'viewer' === $view['link'];
		$view['new_tab']    = 'custom' === $view['link'] && 'yes' === ( $settings['link_new_tab'] ?? '' );
		$view['show_note']  = $view['viewer'] && 'yes' === ( $settings['viewer_caption'] ?? '' );
		$view['show_count'] = $view['viewer'] && 'yes' === ( $settings['viewer_count'] ?? '' );
		$limit              = $settings['limit'] ?? '';
		$view['limit']      = is_numeric( $limit ) && (int) $limit > 0 ? (int) $limit : 0;
		$view['more_label'] = self::text( $settings['more_label'] ?? '' );
		$view['more_label'] = '' !== $view['more_label'] ? $view['more_label'] : __( 'Show more', 'clean-addons-for-elementor' );

		// What the tiles measure at each width, for the images' sizes. Responsive controls' defaults
		// don't reach the front end's settings (Elementor writes them into its CSS only), so a
		// device left as it came takes its own default here, as in that CSS.
		$view['columns'] = array();
		$view['row']     = array();
		foreach ( array(
			'desktop' => array( '', 4, 240 ),
			'tablet'  => array( '_tablet', 3, 200 ),
			'mobile'  => array( '_mobile', 2, 140 ),
		) as $device => list( $suffix, $columns, $row ) ) {
			$value                      = $settings[ 'columns' . $suffix ] ?? '';
			$view['columns'][ $device ] = is_numeric( $value ) && (int) $value >= 1 && (int) $value <= 8 ? (int) $value : $columns;
			$value                      = $settings[ 'row_height' . $suffix ]['size'] ?? '';
			$view['row'][ $device ]     = is_numeric( $value ) && (float) $value > 0 ? (int) round( (float) $value ) : $row;
		}
		$shape              = explode( '-', (string) ( $settings['ratio'] ?? '' ) );
		$view['tile_ratio'] = 2 === count( $shape ) && (int) $shape[0] > 0 && (int) $shape[1] > 0 ? (float) ( (int) $shape[0] / (int) $shape[1] ) : 1.0;

		$sets = 'filtered' === $view['type']
			? ( is_array( $settings['groups'] ?? null ) ? $settings['groups'] : array() )
			: array( array( 'images' => $settings['images'] ?? array() ) );

		$groups = array();
		$items  = array();
		$first  = 0;
		foreach ( $sets as $set ) {
			if ( ! is_array( $set ) ) {
				continue;
			}
			$images = self::images( $set['images'] ?? array() );
			if ( array() === $images ) {
				continue;
			}
			$name  = 'filtered' === $view['type'] ? self::text( $set['name'] ?? '' ) : '';
			$group = 0;
			if ( '' !== $name ) {
				$groups[] = $name;
				$group    = count( $groups );
				if ( 0 === $first && 'yes' === ( $set['first'] ?? '' ) ) {
					$first = $group;
				}
			}
			foreach ( $images as $key => $image ) {
				if ( ! isset( $items[ $key ] ) ) {
					$items[ $key ] = $image + array( 'groups' => array() );
				}
				if ( $group > 0 && ! in_array( $group, $items[ $key ]['groups'], true ) ) {
					$items[ $key ]['groups'][] = $group;
				}
			}
		}
		$items = array_values( $items );
		if ( 'random' === $view['order'] ) {
			shuffle( $items );
		}

		$view['groups']    = $groups;
		$view['filters']   = 'filtered' === $view['type'] && array() !== $groups;
		$view['all_label'] = $view['filters'] ? self::text( $settings['all_label'] ?? '' ) : '';
		// The group set to show first; else every image, or the first group when there's no
		// filter for every image.
		$view['initial'] = ! $view['filters'] ? 0 : ( $first > 0 ? $first : ( '' === $view['all_label'] ? 1 : 0 ) );
		$view['items']   = $items;
		return $view;
	}

	/**
	 * Which images start hidden while the script plays: those outside the first filter, and those
	 * past the number shown at first. Without a script, every image shows.
	 *
	 * @param list<array<string, mixed>> $items   Items, in order.
	 * @param int                        $initial Group shown first, 0 for all.
	 * @param int                        $limit   Images shown at first, 0 for all.
	 * @return list<array<string, mixed>>
	 */
	public static function arrange( array $items, int $initial, int $limit ): array {
		$shown = 0;
		foreach ( $items as $i => $item ) {
			$in                   = 0 === $initial || in_array( $initial, $item['groups'], true );
			$items[ $i ]['out']   = ! $in;
			$items[ $i ]['later'] = false;
			if ( $in ) {
				++$shown;
				$items[ $i ]['later'] = $limit > 0 && $shown > $limit;
			}
		}
		return $items;
	}

	/**
	 * The `sizes` an image's srcset is chosen by: how wide its tile is at each width, so a phone or
	 * a narrow column doesn't fetch the large file. Grid and masonry tiles are a share of the screen
	 * by their columns (more, for an image the grid's shape crops at the sides); justified tiles are
	 * the row's height times the image's shape, with room for the row to grow.
	 *
	 * @param array<string, mixed> $view   From view().
	 * @param float                $ratio  The image's width over its height.
	 * @param array<string, int>   $widths Largest width of the tablet and the phone, in px.
	 */
	public static function sizes( array $view, float $ratio, array $widths ): string {
		$ratio = $ratio > 0 ? $ratio : 1.0;
		$parts = array();
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
			if ( 'justified' === $view['layout'] ) {
				$size = (int) ceil( $view['row'][ $device ] * $ratio * 1.25 ) . 'px';
			} else {
				$crop = 'grid' === $view['layout'] ? max( 1.0, $ratio / $view['tile_ratio'] ) : 1.0;
				$size = round( 100 / $view['columns'][ $device ] * $crop, 2 ) . 'vw';
			}
			$parts[] = isset( $widths[ $device ] ) ? '(max-width: ' . $widths[ $device ] . 'px) ' . $size : $size;
		}
		return implode( ', ', $parts );
	}

	/**
	 * An attachment's width over its height, from its metadata.
	 *
	 * @param int $id Attachment id.
	 */
	private static function ratio( int $id ): float {
		$meta = wp_get_attachment_metadata( $id );
		return is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? (int) $meta['width'] / (int) $meta['height'] : 1.0;
	}

	/**
	 * A gallery setting as images, keyed so each is listed once: by attachment, or by address for
	 * an image from a dynamic tag with no attachment behind it.
	 *
	 * @param mixed $value Saved gallery setting.
	 * @return array<string, array{id: int, url: string}>
	 */
	public static function images( $value ): array {
		$images = array();
		foreach ( is_array( $value ) ? $value : array() as $image ) {
			if ( ! is_array( $image ) ) {
				continue;
			}
			$id  = is_numeric( $image['id'] ?? null ) ? (int) $image['id'] : 0;
			$url = $id > 0 ? '' : esc_url_raw( self::text( $image['url'] ?? '' ) );
			if ( $id <= 0 && '' === $url ) {
				continue;
			}
			$images[ $id > 0 ? 'id' . $id : 'url' . $url ] = array(
				'id'  => max( 0, $id ),
				'url' => $url,
			);
		}
		return $images;
	}

	/**
	 * What the template needs of one image, from the media library: the tile's markup and shape,
	 * the full image for the viewer, its caption, and a name for its link when it has no
	 * alternative text. Null when the attachment is gone or isn't an image.
	 *
	 * @param int    $id      Attachment id, or 0.
	 * @param string $url     Address of an image without an attachment.
	 * @param string $size    Whitelisted image size.
	 * @param string $caption Whitelisted caption source.
	 * @param string $sizes   The tile's sizes attribute, from sizes(); WordPress's own when empty.
	 * @param bool   $lazy    Whether the image loads only as it comes near the screen.
	 * @return array<string, mixed>|null
	 */
	public static function media( int $id, string $url, string $size, string $caption, string $sizes = '', bool $lazy = true ): ?array {
		if ( $id <= 0 ) {
			return array(
				'html'   => '<img class="clad-gallery__image" src="' . esc_url( $url ) . '" alt=""' . ( $lazy ? ' loading="lazy"' : '' ) . ' decoding="async">',
				'ratio'  => 1.0,
				'full'   => $url,
				'srcset' => '',
				'width'  => 0,
				'height' => 0,
				'alt'    => '',
				'text'   => '',
				'name'   => '',
				'link'   => '',
			);
		}
		$tile = wp_get_attachment_image_src( $id, $size );
		$full = wp_get_attachment_image_src( $id, 'full' );
		if ( ! is_array( $tile ) || ! is_array( $full ) || ! wp_attachment_is_image( $id ) ) {
			return null;
		}
		$alt        = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
		$attributes = array( 'class' => 'clad-gallery__image' );
		if ( '' !== $sizes ) {
			$attributes['sizes'] = $sizes;
		}
		if ( $lazy ) {
			$attributes['loading'] = 'lazy';
		}
		$html = wp_get_attachment_image( $id, $size, false, $attributes );
		if ( '' === $html ) {
			return null;
		}
		$post   = get_post( $id );
		$title  = $post ? trim( wp_strip_all_tags( get_the_title( $post ) ) ) : '';
		$texts  = array(
			'caption'     => (string) wp_get_attachment_caption( $id ),
			'title'       => $title,
			'alt'         => $alt,
			'description' => $post ? (string) $post->post_content : '',
		);
		$srcset = wp_get_attachment_image_srcset( $id, 'full' );
		return array(
			'html'   => $html,
			'ratio'  => (int) $tile[2] > 0 ? round( (int) $tile[1] / (int) $tile[2], 4 ) : 1.0,
			'full'   => (string) $full[0],
			'srcset' => is_string( $srcset ) ? $srcset : '',
			'width'  => (int) $full[1],
			'height' => (int) $full[2],
			'alt'    => $alt,
			'text'   => trim( wp_strip_all_tags( $texts[ $caption ] ?? '' ) ),
			// A link around an image with no alternative text needs a name of its own.
			'name'   => '' === $alt ? $title : '',
			// Its own link, from the media library (Media_Link).
			'link'   => esc_url_raw( (string) get_post_meta( $id, Media_Link::META, true ) ),
		);
	}

	/**
	 * What an image's markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function image_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
		);
	}

	/**
	 * Masonry packed where the template prints it, right after the images, so the browser never
	 * paints the plain grid first and nothing moves when gallery.js arrives (it measured a layout
	 * shift of 0.12 with a masonry gallery in view). It's pack() in gallery.js, which takes over:
	 * resizes, filters, fonts. Where a speed plugin delays or moves inline scripts, it finds no
	 * gallery around it and leaves the packing to gallery.js, as before.
	 */
	public static function pack_now(): string {
		return '(function(s){var r=s&&s.parentNode,l=r&&r.querySelector(":scope>.clad-gallery__items");'
			. 'if(!l||!r.classList.contains("clad-gallery--masonry")||r.dataset.cladReady||(window.CSS&&CSS.supports&&CSS.supports("display","grid-lanes")))return;'
			. 'r.classList.add("is-packed");var g=parseFloat(getComputedStyle(l).columnGap)||0;'
			. '[].forEach.call(l.children,function(i){if(i.firstElementChild&&!/\bis-(out|later)\b/.test(i.className))'
			. 'i.style.setProperty("--clad-gallery-span",String(Math.max(1,Math.ceil(i.firstElementChild.getBoundingClientRect().height+g))));});'
			. '})(document.currentScript);';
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
