<?php
/**
 * Pricing table, legacy widget (docs/widgets/pricing.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Pricing;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * Plans as cards of equal height, their parts lined up across the row, with an optional switch
 * between two billing periods. No script on the front end.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'pricing';

	/**
	 * Marks that need no icon library, used until a widget chooses its own.
	 */
	const INCLUDED_MARK = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	const EXCLUDED_MARK = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>';

	/**
	 * Image sizes a plan's image can use.
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'large', 'full' );

	/**
	 * Hover effects on the cards. Lift by default (owner, 2026-11-09); None, or anything unknown, adds nothing.
	 */
	const HOVER_EFFECTS = array( 'lift', 'grow' );

	/**
	 * Allowed name tags.
	 *
	 * @return string[]
	 */
	public static function name_tags(): array {
		return array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' );
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->billing_controls();
		$this->layout_controls();
		$this->style_controls();
	}

	/**
	 * Content tab: the plans.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_plans',
			array( 'label' => __( 'Plans', 'clean-addons-for-elementor' ) )
		);

		$plans = new Repeater();
		$plans->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$plans->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$plans->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'dynamic' => array( 'active' => true ),
			)
		);
		$plans->add_control(
			'first_heading',
			array(
				'label'     => __( 'Price', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$plans->add_control(
			'price',
			array(
				'label'       => __( 'Price', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'A number takes the currency. Words, such as "Free", stay as they are.', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'period',
			array(
				'label'       => __( 'Period label', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'a month', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'original',
			array(
				'label'       => __( 'Original price', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Shown struck through.', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'second_heading',
			array(
				'label'     => __( 'Price in the second billing period', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$plans->add_control(
			'price_2',
			array(
				'label'       => __( 'Price', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Used with the billing switch. Empty keeps the price above in both periods.', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'period_2',
			array(
				'label'       => __( 'Period label', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'a year', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'original_2',
			array(
				'label'   => __( 'Original price', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$plans->add_control(
			'features',
			array(
				'label'       => __( 'Features', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 6,
				'separator'   => 'before',
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'One per line. Start a line with a minus (-) for a feature that isn\'t included.', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'button',
			array(
				'label'     => __( 'Button text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$plans->add_control(
			'link',
			array(
				'label'       => __( 'Button link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
			)
		);
		$plans->add_control(
			'link_2',
			array(
				'label'       => __( 'Button link in the second period', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
				'description' => __( 'Empty keeps the link above in both periods.', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'button_note',
			array(
				'label'       => __( 'Text under the button', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'A short line, such as "No card needed".', 'clean-addons-for-elementor' ),
			)
		);
		$plans->add_control(
			'highlight',
			array(
				'label'     => __( 'Highlight this plan', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'separator' => 'before',
			)
		);
		$plans->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'A short label above the name, such as "Most popular".', 'clean-addons-for-elementor' ),
			)
		);

		$this->add_control(
			'plans',
			array(
				'label'       => __( 'Plans', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $plans->get_controls(),
				'title_field' => '{{ name }}',
				'default'     => self::default_plans(),
			)
		);
		$this->add_control(
			'name_tag',
			array(
				'label'     => __( 'Name tag', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array_combine( self::name_tags(), array_map( 'strtoupper', self::name_tags() ) ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'       => __( 'Image size', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'medium',
				'options'     => array(
					'thumbnail' => __( 'Thumbnail', 'clean-addons-for-elementor' ),
					'medium'    => __( 'Medium', 'clean-addons-for-elementor' ),
					'large'     => __( 'Large', 'clean-addons-for-elementor' ),
					'full'      => __( 'Full', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'For the plans that have an image.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: the billing switch and the currency.
	 */
	private function billing_controls(): void {
		$this->start_controls_section(
			'section_billing',
			array( 'label' => __( 'Billing', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'billing',
			array(
				'label'       => __( 'Billing switch', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Lets visitors switch every plan between two periods at once.', 'clean-addons-for-elementor' ),
			)
		);
		$billing = array( 'billing' => 'yes' );
		$this->add_control(
			'period_label',
			array(
				'label'     => __( 'First period', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Monthly', 'clean-addons-for-elementor' ),
				'condition' => $billing,
			)
		);
		$this->add_control(
			'period_label_2',
			array(
				'label'     => __( 'Second period', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Yearly', 'clean-addons-for-elementor' ),
				'condition' => $billing,
			)
		);
		$this->add_control(
			'save',
			array(
				'label'       => __( 'Label for the second period', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Save 20%', 'clean-addons-for-elementor' ),
				'description' => __( 'What the page says. It isn\'t worked out from the prices.', 'clean-addons-for-elementor' ),
				'condition'   => $billing,
			)
		);
		$this->add_control(
			'selected_period',
			array(
				'label'     => __( 'Selected at first', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1',
				'options'   => array(
					'1' => __( 'First period', 'clean-addons-for-elementor' ),
					'2' => __( 'Second period', 'clean-addons-for-elementor' ),
				),
				'condition' => $billing,
			)
		);
		$this->add_control(
			'currency',
			array(
				'label'     => __( 'Currency', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '$',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'currency_position',
			array(
				'label'   => __( 'Currency position', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the price', 'clean-addons-for-elementor' ),
					'after'  => __( 'After the price', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: columns per breakpoint, and the marks.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Plans in a row', 'clean-addons-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '',
				'mobile_default' => '1',
				'options'        => array(
					''  => __( 'As many as fit', 'clean-addons-for-elementor' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-pricing-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);
		Style_Controls::size( $this, 'plan_gap', __( 'Space between plans', 'clean-addons-for-elementor' ), '--clad-pricing-gap' );
		$this->add_control(
			'included_icon',
			array(
				'label'       => __( 'Included icon', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'excluded_icon',
			array(
				'label'       => __( 'Not included icon', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab: typography, colours, spacing, borders, states (spec §3.7).
	 */
	private function style_controls(): void {
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);

		$this->start_controls_section(
			'section_style_cards',
			array(
				'label' => __( 'Cards', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'card_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-pricing-color' );
		Style_Controls::color( $this, 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-pricing-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-pricing-border' );
		Style_Controls::color( $this, 'card_hover_border', __( 'Border colour on hover', 'clean-addons-for-elementor' ), '--clad-pricing-hover-border' );
		Style_Controls::size( $this, 'card_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-pricing-border-width', array( 'px' ) );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-pricing-radius' );
		Style_Controls::spacing( $this, 'card_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-pricing-padding' );
		$this->add_control(
			'card_hover',
			array(
				'label'       => __( 'Hover effect', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'lift',
				'options'     => array(
					'none' => __( 'None', 'clean-addons-for-elementor' ),
					'lift' => __( 'Lift', 'clean-addons-for-elementor' ),
					'grow' => __( 'Grow', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'Stays still for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_image',
			array(
				'label' => __( 'Image', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'image_width', __( 'Width', 'clean-addons-for-elementor' ), '--clad-pricing-image-width', array( 'px', 'em', '%' ) );
		Style_Controls::size( $this, 'image_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-pricing-image-radius' );
		Style_Controls::size( $this, 'image_gap', __( 'Space below', 'clean-addons-for-elementor' ), '--clad-pricing-image-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Name and description', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'name_typography', '.clad-pricing__name', __( 'Name typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'name_color', __( 'Name colour', 'clean-addons-for-elementor' ), '--clad-pricing-name-color' );
		Style_Controls::typography( $this, 'description_typography', '.clad-pricing__description', __( 'Description typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'description_color', __( 'Description colour', 'clean-addons-for-elementor' ), '--clad-pricing-description-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_price',
			array(
				'label' => __( 'Price', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'price_typography', '.clad-pricing__amount', __( 'Price typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'price_color', __( 'Price colour', 'clean-addons-for-elementor' ), '--clad-pricing-price-color' );
		Style_Controls::typography( $this, 'period_typography', '.clad-pricing__period', __( 'Period typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'period_color', __( 'Period colour', 'clean-addons-for-elementor' ), '--clad-pricing-period-color' );
		Style_Controls::color( $this, 'original_color', __( 'Original price colour', 'clean-addons-for-elementor' ), '--clad-pricing-original-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_features',
			array(
				'label' => __( 'Features', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'feature_typography', '.clad-pricing__feature' );
		Style_Controls::color( $this, 'feature_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-pricing-feature-color' );
		Style_Controls::color( $this, 'included_color', __( 'Included icon colour', 'clean-addons-for-elementor' ), '--clad-pricing-included' );
		Style_Controls::color( $this, 'excluded_color', __( 'Not included icon colour', 'clean-addons-for-elementor' ), '--clad-pricing-excluded' );
		Style_Controls::size( $this, 'feature_gap', __( 'Space between features', 'clean-addons-for-elementor' ), '--clad-pricing-feature-gap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_highlight',
			array(
				'label' => __( 'Highlighted plan', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'highlight_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-pricing-highlight-bg' );
		Style_Controls::color( $this, 'badge_color', __( 'Badge text colour', 'clean-addons-for-elementor' ), '--clad-pricing-badge-color' );
		Style_Controls::typography( $this, 'badge_typography', '.clad-pricing__badge' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_billing',
			array(
				'label' => __( 'Billing switch', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'switch_typography', '.clad-pricing__option label' );
		Style_Controls::color( $this, 'switch_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-pricing-switch-color' );
		Style_Controls::color( $this, 'switch_active_color', __( 'Colour when chosen', 'clean-addons-for-elementor' ), '--clad-pricing-switch-active-color' );
		Style_Controls::color( $this, 'switch_active_background', __( 'Background when chosen', 'clean-addons-for-elementor' ), '--clad-pricing-switch-active-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_buttons',
			array(
				'label' => __( 'Buttons', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'button_typography', '.clad-pricing__button', __( 'Button typography', 'clean-addons-for-elementor' ) );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'button_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-pricing-button-color' );
		Style_Controls::color( $this, 'button_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-pricing-button-bg' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'button_hover_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-pricing-button-hover-color' );
		Style_Controls::color( $this, 'button_hover_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-pricing-button-hover-bg' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'note_heading',
			array(
				'label'     => __( 'Text under the button', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		Style_Controls::typography( $this, 'note_typography', '.clad-pricing__note', __( 'Note typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'note_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-pricing-note-color' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$view     = self::view( $settings, (string) $this->get_id() );

		if ( array() === $view['plans'] ) {
			$this->render_empty( __( 'Add plans in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		$included              = Icons::html( $settings['included_icon'] ?? null );
		$excluded              = Icons::html( $settings['excluded_icon'] ?? null );
		$view['included_icon'] = '' !== $included ? $included : self::INCLUDED_MARK;
		$view['excluded_icon'] = '' !== $excluded ? $excluded : self::EXCLUDED_MARK;
		$this->render_template( 'pricing', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text or a URL
	 * for esc_url().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$tag      = (string) ( $settings['name_tag'] ?? '' );
		$switched = 'yes' === ( $settings['billing'] ?? '' );
		$currency = self::text( $settings['currency'] ?? '' );
		$after    = 'after' === ( $settings['currency_position'] ?? '' );
		$size     = (string) ( $settings['image_size'] ?? '' );
		$hover    = (string) ( $settings['card_hover'] ?? 'lift' );
		$plans    = array();
		$rows     = 0;
		// A switch that changes nothing stays out of the page.
		$differs = false;
		// One plan's image gives every card a row for it, so the names still line up.
		$images = false;

		foreach ( is_array( $settings['plans'] ?? null ) ? $settings['plans'] : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$name     = self::text( $raw['name'] ?? '' );
			$first    = self::text( $raw['price'] ?? '' );
			$features = self::features( $raw['features'] ?? '' );
			if ( '' === $name && '' === $first && array() === $features ) {
				continue;
			}
			$periods = self::periods( $raw, $switched, $currency, $after );
			$buttons = self::buttons( $raw, $switched );
			$differs = $differs || array() !== array_filter( array_column( array_merge( $periods, $buttons ), 'shows' ) );
			$image   = self::image( $raw['image'] ?? null );
			$images  = $images || $image['id'] > 0 || '' !== $image['url'];
			$rows    = max( $rows, count( $features ) );
			$plans[] = array(
				'image'       => $image,
				'name'        => $name,
				'description' => self::text( $raw['description'] ?? '' ),
				'badge'       => self::text( $raw['badge'] ?? '' ),
				'highlight'   => 'yes' === ( $raw['highlight'] ?? '' ),
				'periods'     => $periods,
				'features'    => $features,
				'buttons'     => $buttons,
				'note'        => self::text( $raw['button_note'] ?? '' ),
			);
		}

		return array(
			'id'           => 'clad-pricing-' . preg_replace( '/[^a-z0-9]/i', '', $id ),
			'name_tag'     => in_array( $tag, self::name_tags(), true ) ? $tag : 'h3',
			'billing'      => $differs ? array(
				array(
					'label' => self::text( $settings['period_label'] ?? '' ),
					'save'  => '',
				),
				array(
					'label' => self::text( $settings['period_label_2'] ?? '' ),
					'save'  => self::text( $settings['save'] ?? '' ),
				),
			) : array(),
			'selected'     => '2' === (string) ( $settings['selected_period'] ?? '' ) ? 2 : 1,
			'feature_rows' => $rows,
			'plans'        => $plans,
			'has_images'   => $images,
			'image_size'   => in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'medium',
			'hover'        => in_array( $hover, self::HOVER_EFFECTS, true ) ? $hover : '',
		);
	}

	/**
	 * A plan's prices: one, or one per billing period. A period without a price of its own keeps
	 * the first, with its label and original price.
	 *
	 * @param array<string, mixed> $raw      Saved plan.
	 * @param bool                 $switched Whether the billing switch is on.
	 * @param string               $currency Currency.
	 * @param bool                 $after    Whether the currency follows the price.
	 * @return list<array{shows: int, price: string, before: string, after: string, period: string, original: string}>
	 */
	private static function periods( array $raw, bool $switched, string $currency, bool $after ): array {
		$period = static function ( int $shows, string $suffix ) use ( $raw, $currency, $after ): array {
			$price    = self::text( $raw[ 'price' . $suffix ] ?? '' );
			$original = self::text( $raw[ 'original' . $suffix ] ?? '' );
			$sign     = self::is_amount( '' !== $price ? $price : $original ) ? $currency : '';
			return array(
				'shows'    => $shows,
				'price'    => $price,
				'before'   => $after ? '' : $sign,
				'after'    => $after ? $sign : '',
				'period'   => self::text( $raw[ 'period' . $suffix ] ?? '' ),
				'original' => $original,
			);
		};
		if ( ! $switched || '' === self::text( $raw['price_2'] ?? '' ) ) {
			return array( $period( 0, '' ) );
		}
		return array( $period( 1, '' ), $period( 2, '_2' ) );
	}

	/**
	 * A plan's button, and a second one when the second period links elsewhere. A button needs both
	 * its text and a safe link.
	 *
	 * @param array<string, mixed> $raw      Saved plan.
	 * @param bool                 $switched Whether the billing switch is on.
	 * @return list<array{shows: int, text: string, url: string, external: bool, nofollow: bool}>
	 */
	private static function buttons( array $raw, bool $switched ): array {
		$text = self::text( $raw['button'] ?? '' );
		$link = is_array( $raw['link'] ?? null ) ? $raw['link'] : array();
		$next = is_array( $raw['link_2'] ?? null ) ? $raw['link_2'] : array();
		$url  = self::url( $link['url'] ?? '' );
		$url2 = $switched ? self::url( $next['url'] ?? '' ) : '';
		if ( '' === $text || ( '' === $url && '' === $url2 ) ) {
			return array();
		}
		$button = static function ( int $shows, string $address, array $from ) use ( $text ): array {
			return array(
				'shows'    => $shows,
				'text'     => $text,
				'url'      => $address,
				'external' => ! empty( $from['is_external'] ),
				'nofollow' => ! empty( $from['nofollow'] ),
			);
		};
		if ( '' === $url2 || $url2 === $url ) {
			return array( $button( 0, $url, $link ) );
		}
		$buttons = array();
		if ( '' !== $url ) {
			$buttons[] = $button( 1, $url, $link );
		}
		$buttons[] = $button( 2, $url2, $next );
		return $buttons;
	}

	/**
	 * Features from their text: one per line, and a leading minus means not included.
	 *
	 * @param mixed $text Saved text.
	 * @return list<array{text: string, included: bool}>
	 */
	private static function features( $text ): array {
		$features = array();
		$lines    = preg_split( '/\R/u', self::text( $text ) );
		foreach ( false !== $lines ? $lines : array() as $line ) {
			$line     = trim( $line );
			$excluded = '-' === substr( $line, 0, 1 );
			$line     = $excluded ? ltrim( substr( $line, 1 ) ) : $line;
			if ( '' !== $line ) {
				$features[] = array(
					'text'     => $line,
					'included' => ! $excluded,
				);
			}
		}
		return $features;
	}

	/**
	 * A plan's image: an attachment, or a safe address where a dynamic tag gives only that.
	 *
	 * @param mixed $image Saved image.
	 * @return array{id: int, url: string}
	 */
	private static function image( $image ): array {
		$image = is_array( $image ) ? $image : array();
		return array(
			'id'  => absint( $image['id'] ?? 0 ),
			'url' => self::url( $image['url'] ?? '' ),
		);
	}

	/**
	 * What a plan's image markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function image_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
		);
	}

	/**
	 * Whether a price is a number, which takes the currency, and not a word such as "Free".
	 *
	 * @param string $price A price.
	 */
	private static function is_amount( string $price ): bool {
		return (bool) preg_match( '/^\d[\d\s.,\']*$/u', $price );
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
	 * Plans a new widget starts with. Their buttons link to "#", as Elementor's own samples do, so a
	 * new widget shows them.
	 *
	 * @return list<array<string, string|array<string, string>>>
	 */
	private static function default_plans(): array {
		$month = __( 'a month', 'clean-addons-for-elementor' );
		$year  = __( 'a year', 'clean-addons-for-elementor' );
		return array(
			array(
				'name'        => __( 'Basic', 'clean-addons-for-elementor' ),
				'description' => __( 'For getting started.', 'clean-addons-for-elementor' ),
				'price'       => '9',
				'period'      => $month,
				'price_2'     => '86',
				'period_2'    => $year,
				'features'    => __( "One user\nEmail support\n- Guided setup\n- Phone support", 'clean-addons-for-elementor' ),
				'button'      => __( 'Choose Basic', 'clean-addons-for-elementor' ),
				'link'        => array( 'url' => '#' ),
			),
			array(
				'name'        => __( 'Plus', 'clean-addons-for-elementor' ),
				'description' => __( 'For growing teams.', 'clean-addons-for-elementor' ),
				'price'       => '19',
				'period'      => $month,
				'price_2'     => '182',
				'period_2'    => $year,
				'features'    => __( "Five users\nEmail support\nGuided setup\n- Phone support", 'clean-addons-for-elementor' ),
				'button'      => __( 'Choose Plus', 'clean-addons-for-elementor' ),
				'link'        => array( 'url' => '#' ),
				'highlight'   => 'yes',
				'badge'       => __( 'Most popular', 'clean-addons-for-elementor' ),
			),
			array(
				'name'        => __( 'Team', 'clean-addons-for-elementor' ),
				'description' => __( 'For whole companies.', 'clean-addons-for-elementor' ),
				'price'       => '49',
				'period'      => $month,
				'price_2'     => '470',
				'period_2'    => $year,
				'features'    => __( "Any number of users\nEmail support\nGuided setup\nPhone support", 'clean-addons-for-elementor' ),
				'button'      => __( 'Choose Team', 'clean-addons-for-elementor' ),
				'link'        => array( 'url' => '#' ),
			),
		);
	}
}
