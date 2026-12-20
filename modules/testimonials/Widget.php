<?php
/**
 * Testimonials, legacy widget (docs/widgets/testimonials.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Testimonials;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * What customers say: a list of cards, each a quote with the person's name, role, photo and an
 * optional star rating, in a grid or a carousel. The carousel is the browser's own scrolling, with
 * arrows, dots, keys and mouse dragging added by a small script; without it every card can still be
 * swiped to and read. It moves only when the visitor moves it.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'testimonials';

	/**
	 * Allowed values of the settings that pick between fixed options; the first is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'layout'         => array( 'grid', 'carousel' ),
			'photo_position' => array( 'author', 'top' ),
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
	 * Content tab: the testimonials and what each card shows.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_items',
			array( 'label' => __( 'Testimonials', 'clean-addons-for-elementor' ) )
		);

		$items = new Repeater();
		$items->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Optional: a few words above the quote, such as their verdict.', 'clean-addons-for-elementor' ),
			)
		);
		$items->add_control(
			'quote',
			array(
				'label'   => __( 'What they said', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'dynamic' => array( 'active' => true ),
			)
		);
		$items->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$items->add_control(
			'role',
			array(
				'label'       => __( 'Role or company', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$items->add_control(
			'photo',
			array(
				'label'   => __( 'Photo', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$items->add_control(
			'rating',
			array(
				'label'       => __( 'Rating', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 5,
				'step'        => 0.5,
				'description' => __( 'Stars out of 5; halves allowed. Empty for none.', 'clean-addons-for-elementor' ),
			)
		);
		$items->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
				'description' => __( 'Makes the name a link, such as to the original review.', 'clean-addons-for-elementor' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Testimonials', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{ name }}',
				'default'     => self::default_items(),
			)
		);

		$this->add_control(
			'quote_mark',
			array(
				'label'        => __( 'Quotation mark', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'photo_position',
			array(
				'label'   => __( 'Photo', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'author',
				'options' => array(
					'author' => __( 'Beside the name', 'clean-addons-for-elementor' ),
					'top'    => __( 'Above the quote', 'clean-addons-for-elementor' ),
				),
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
				),
				'selectors_dictionary' => array(
					'start'  => '--clad-tst-align: start; --clad-tst-items: flex-start;',
					'center' => '--clad-tst-align: center; --clad-tst-items: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab: a grid or a carousel, how many cards side by side, and the carousel's controls.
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
					'grid'     => __( 'Grid', 'clean-addons-for-elementor' ),
					'carousel' => __( 'Carousel', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Cards side by side', 'clean-addons-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-tst-columns: {{VALUE}};' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between cards', 'clean-addons-for-elementor' ), '--clad-tst-gap' );

		$carousel = array( 'layout' => 'carousel' );
		$this->add_control(
			'arrows',
			array(
				'label'        => __( 'Arrows', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
				'condition'    => $carousel,
			)
		);
		$this->add_control(
			'dots',
			array(
				'label'        => __( 'Dots', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => $carousel,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section. Each control overrides the design.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_cards',
			array(
				'label' => __( 'Cards', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-tst-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-tst-line' );
		Style_Controls::size( $this, 'card_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-tst-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-tst-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::spacing( $this, 'card_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-tst-padding' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-tst__card',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_quote',
			array(
				'label' => __( 'Quote', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'title_typography', '.clad-tst__title', __( 'Title typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'title_color', __( 'Title colour', 'clean-addons-for-elementor' ), '--clad-tst-title-color' );
		Style_Controls::typography( $this, 'quote_typography', '.clad-tst__quote', __( 'Quote typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'quote_color', __( 'Quote colour', 'clean-addons-for-elementor' ), '--clad-tst-quote-color' );
		Style_Controls::color( $this, 'mark_color', __( 'Quotation mark colour', 'clean-addons-for-elementor' ), '--clad-tst-mark-color' );
		Style_Controls::size( $this, 'mark_size', __( 'Quotation mark size', 'clean-addons-for-elementor' ), '--clad-tst-mark-size' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_author',
			array(
				'label' => __( 'Author', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'name_typography', '.clad-tst__name', __( 'Name typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'name_color', __( 'Name colour', 'clean-addons-for-elementor' ), '--clad-tst-name-color' );
		Style_Controls::typography( $this, 'role_typography', '.clad-tst__role', __( 'Role typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'role_color', __( 'Role colour', 'clean-addons-for-elementor' ), '--clad-tst-role-color' );
		Style_Controls::size( $this, 'photo_size', __( 'Photo size', 'clean-addons-for-elementor' ), '--clad-tst-photo-size' );
		Style_Controls::size( $this, 'photo_radius', __( 'Photo corner radius', 'clean-addons-for-elementor' ), '--clad-tst-photo-radius', array( '%', 'px' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_rating',
			array(
				'label' => __( 'Rating', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'star_color', __( 'Star colour', 'clean-addons-for-elementor' ), '--clad-tst-star' );
		Style_Controls::color( $this, 'star_empty_color', __( 'Empty star colour', 'clean-addons-for-elementor' ), '--clad-tst-star-empty' );
		Style_Controls::size( $this, 'star_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-tst-star-size' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_nav',
			array(
				'label'     => __( 'Arrows and dots', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		Style_Controls::color( $this, 'arrow_color', __( 'Arrow colour', 'clean-addons-for-elementor' ), '--clad-tst-arrow-color' );
		Style_Controls::color( $this, 'arrow_background', __( 'Arrow background', 'clean-addons-for-elementor' ), '--clad-tst-arrow-bg' );
		Style_Controls::color( $this, 'dot_color', __( 'Dot colour', 'clean-addons-for-elementor' ), '--clad-tst-dot' );
		Style_Controls::color( $this, 'dot_current_color', __( 'Current dot colour', 'clean-addons-for-elementor' ), '--clad-tst-dot-now' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['items'] ) {
			$this->render_empty( __( 'Add a testimonial in the Content tab: what they said, and their name.', 'clean-addons-for-elementor' ) );
			return;
		}
		foreach ( $view['items'] as $i => $item ) {
			$view['items'][ $i ]['photo_html'] = self::image_html( $item['photo'] );
		}
		$this->render_template( 'testimonials', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, a number
	 * or a URL for esc_url().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-tst-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$carousel           = 'carousel' === $view['layout'];
		$view['quote_mark'] = 'yes' === ( $settings['quote_mark'] ?? '' );
		$view['arrows']     = $carousel && 'yes' === ( $settings['arrows'] ?? '' );
		$view['dots']       = $carousel && 'yes' === ( $settings['dots'] ?? '' );

		$items = array();
		foreach ( is_array( $settings['items'] ?? null ) ? $settings['items'] : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$quote = self::text( $raw['quote'] ?? '' );
			if ( '' === $quote ) {
				continue;
			}
			$link    = is_array( $raw['link'] ?? null ) ? $raw['link'] : array();
			$items[] = array(
				'key'      => preg_replace( '/[^a-z0-9]/i', '', self::text( $raw['_id'] ?? '' ) ),
				'title'    => self::text( $raw['title'] ?? '' ),
				'quote'    => $quote,
				'name'     => self::text( $raw['name'] ?? '' ),
				'role'     => self::text( $raw['role'] ?? '' ),
				'photo'    => $raw['photo'] ?? null,
				'rating'   => self::rating( $raw['rating'] ?? null ),
				'url'      => self::url( $link['url'] ?? '' ),
				'external' => ! empty( $link['is_external'] ),
				'nofollow' => ! empty( $link['nofollow'] ),
			);
		}
		$view['items'] = $items;
		return $view;
	}

	/**
	 * A rating out of 5, to the nearest half, or null when empty or not a number.
	 *
	 * @param mixed $value Saved rating.
	 */
	public static function rating( $value ): ?float {
		if ( ! is_numeric( $value ) ) {
			return null;
		}
		return round( min( 5, max( 0, (float) $value ) ) * 2 ) / 2;
	}

	/**
	 * What screen readers hear for a rating, such as "Rated 4.5 out of 5".
	 *
	 * @param float $rating Rating out of 5.
	 */
	public static function rating_text( float $rating ): string {
		/* translators: %s: a rating such as 4 or 4.5. */
		return sprintf( __( 'Rated %s out of 5', 'clean-addons-for-elementor' ), number_format_i18n( $rating, floor( $rating ) === $rating ? 0 : 1 ) );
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
	 * A photo: the media library's thumbnail with its srcset, or a plain image for an external or
	 * dynamic URL. Decorative (empty alt): the name beside it says who it is.
	 *
	 * @param mixed $image Saved media setting.
	 */
	private static function image_html( $image ): string {
		if ( ! is_array( $image ) ) {
			return '';
		}
		$id = (int) ( $image['id'] ?? 0 );
		if ( $id > 0 ) {
			$html = wp_get_attachment_image(
				$id,
				'thumbnail',
				false,
				array(
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			if ( '' !== $html ) {
				return $html;
			}
		}
		$url = self::url( $image['url'] ?? '' );
		return '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async">' : '';
	}

	/**
	 * What a photo's markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function photo_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
		);
	}

	/**
	 * Testimonials a new widget starts with.
	 *
	 * @return list<array<string, mixed>>
	 */
	private static function default_items(): array {
		return array(
			array(
				'quote'  => __( 'They listened first, then built exactly what we needed. Our bookings doubled in the first month.', 'clean-addons-for-elementor' ),
				'name'   => __( 'Sam Carter', 'clean-addons-for-elementor' ),
				'role'   => __( 'Owner, a small bakery', 'clean-addons-for-elementor' ),
				'rating' => 5,
			),
			array(
				'quote'  => __( 'Clear answers, on time, every time.', 'clean-addons-for-elementor' ),
				'name'   => __( 'Alex Morgan', 'clean-addons-for-elementor' ),
				'role'   => __( 'Head of marketing', 'clean-addons-for-elementor' ),
				'rating' => 5,
			),
			array(
				'quote'  => __( 'The new site is quick, easy to update, and our customers find what they want without calling us.', 'clean-addons-for-elementor' ),
				'name'   => __( 'Jordan Lee', 'clean-addons-for-elementor' ),
				'role'   => __( 'Founder', 'clean-addons-for-elementor' ),
				'rating' => 4.5,
			),
		);
	}
}
