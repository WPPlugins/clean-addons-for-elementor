<?php
/**
 * Comparison table, legacy widget (docs/widgets/comparison.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Comparison;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use CleanAddons\Design\Icons;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * Plans as columns and features as rows, in a real table. Per screen size it shows every plan or
 * one at a time, with radio buttons choosing which: no script on the front end.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'comparison';

	/**
	 * The stylesheet has a rule per plan for showing one at a time.
	 */
	const MAX_PLANS = 6;

	/**
	 * Marks that need no icon library, used until a widget chooses its own.
	 */
	const MARKS = Icons::MARKS;

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->layout_controls();
		$this->style_controls();
	}

	/**
	 * Content tab: the plans and the features.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_plans',
			array( 'label' => __( 'Plans', 'clean-addons-for-elementor' ) )
		);

		$plans = new Repeater();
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
			'price',
			array(
				'label'       => __( 'Price line', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$plans->add_control(
			'button',
			array(
				'label'   => __( 'Button text', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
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
				/* translators: %s: maximum number of plans. */
				'description' => sprintf( __( 'Up to %s plans show.', 'clean-addons-for-elementor' ), self::MAX_PLANS ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_features',
			array( 'label' => __( 'Features', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'features',
			array(
				'type'        => Features_Control::TYPE,
				'label_block' => true,
				'default'     => self::default_features(),
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Description for screen readers', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: what shows per screen size, and the marks. The layout writes custom properties
	 * that the stylesheet reads, so Elementor's breakpoints decide, a site's own included.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'view',
			array(
				'label'                => __( 'Show', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'table',
				'mobile_default'       => 'one',
				'options'              => array(
					'table' => __( 'Every plan', 'clean-addons-for-elementor' ),
					'one'   => __( 'One plan at a time', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'table' => '--clad-comparison-switch: none; --clad-comparison-others: table-cell; --clad-comparison-min: 6.5em; --clad-comparison-wrap: break-word;',
					'one'   => '--clad-comparison-switch: flex; --clad-comparison-others: none; --clad-comparison-min: 0; --clad-comparison-wrap: anywhere;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'description'          => __( 'When every plan doesn\'t fit, the table scrolls sideways.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'check_icon',
			array(
				'label'       => __( 'Check icon', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'cross_icon',
			array(
				'label'       => __( 'Cross icon', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		$this->add_control(
			'dash_icon',
			array(
				'label'       => __( 'Dash icon', 'clean-addons-for-elementor' ),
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
			'section_style_table',
			array(
				'label' => __( 'Table', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'table_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-comparison-bg' );
		Style_Controls::color( $this, 'table_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-comparison-border' );
		Style_Controls::size( $this, 'table_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-comparison-radius' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_plans',
			array(
				'label' => __( 'Plans', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'name_typography', '.clad-comparison__name', __( 'Name typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'name_color', __( 'Name colour', 'clean-addons-for-elementor' ), '--clad-comparison-name-color' );
		Style_Controls::typography( $this, 'price_typography', '.clad-comparison__price', __( 'Price typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'price_color', __( 'Price colour', 'clean-addons-for-elementor' ), '--clad-comparison-price-color' );
		Style_Controls::color( $this, 'head_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-comparison-head-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_rows',
			array(
				'label' => __( 'Features', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'feature_typography', '.clad-comparison__table > tbody > tr > *' );
		Style_Controls::color( $this, 'feature_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-comparison-color' );
		Style_Controls::color( $this, 'row_background', __( 'Row background', 'clean-addons-for-elementor' ), '--clad-comparison-row-bg' );
		Style_Controls::color( $this, 'row_alt_background', __( 'Every other row\'s background', 'clean-addons-for-elementor' ), '--clad-comparison-row-alt-bg' );
		Style_Controls::color( $this, 'hover_background', __( 'Row background on hover', 'clean-addons-for-elementor' ), '--clad-comparison-hover-bg' );
		Style_Controls::color( $this, 'line_color', __( 'Line colour', 'clean-addons-for-elementor' ), '--clad-comparison-line' );
		Style_Controls::size( $this, 'feature_width', __( 'Width of the features column', 'clean-addons-for-elementor' ), '--clad-comparison-feature-width', array( 'px', 'em', '%' ) );
		Style_Controls::spacing( $this, 'cell_padding', __( 'Cell padding', 'clean-addons-for-elementor' ), '--clad-comparison-padding' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_groups',
			array(
				'label' => __( 'Group headings', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'group_typography', '.clad-comparison__group > th' );
		Style_Controls::color( $this, 'group_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-comparison-group-color' );
		Style_Controls::color( $this, 'group_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-comparison-group-bg' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_marks',
			array(
				'label' => __( 'Checks and crosses', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'mark_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-comparison-mark-size' );
		Style_Controls::color( $this, 'check_color', __( 'Check colour', 'clean-addons-for-elementor' ), '--clad-comparison-check' );
		Style_Controls::color( $this, 'cross_color', __( 'Cross colour', 'clean-addons-for-elementor' ), '--clad-comparison-cross' );
		Style_Controls::color( $this, 'dash_color', __( 'Dash colour', 'clean-addons-for-elementor' ), '--clad-comparison-dash' );
		Style_Controls::typography( $this, 'note_typography', '.clad-comparison__note' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_highlight',
			array(
				'label' => __( 'Highlighted plan', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'highlight_background', __( 'Column background', 'clean-addons-for-elementor' ), '--clad-comparison-highlight-bg' );
		Style_Controls::color( $this, 'badge_color', __( 'Badge text colour', 'clean-addons-for-elementor' ), '--clad-comparison-badge-color' );
		Style_Controls::typography( $this, 'badge_typography', '.clad-comparison__badge' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_buttons',
			array(
				'label' => __( 'Buttons', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'button_typography', '.clad-comparison__button' );
		$this->start_controls_tabs( 'button_states' );
		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'button_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-comparison-button-color' );
		Style_Controls::color( $this, 'button_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-comparison-button-bg' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'clean-addons-for-elementor' ) ) );
		Style_Controls::color( $this, 'button_hover_color', __( 'Colour', 'clean-addons-for-elementor' ), '--clad-comparison-button-hover-color' );
		Style_Controls::color( $this, 'button_hover_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-comparison-button-hover-bg' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$view     = self::view( $settings, (string) $this->get_id() );

		if ( array() === $view['groups'] ) {
			$this->render_empty( __( 'Add plans and features in the Content tab.', 'clean-addons-for-elementor' ) );
			return;
		}
		$marks = array();
		foreach ( array_keys( self::MARKS ) as $type ) {
			$html           = Icons::html( $settings[ $type . '_icon' ] ?? null );
			$marks[ $type ] = '' !== $html ? $html : self::MARKS[ $type ];
		}
		foreach ( $view['groups'] as $g => $group ) {
			foreach ( $group['rows'] as $r => $row ) {
				foreach ( $row['cells'] as $c => $cell ) {
					$view['groups'][ $g ]['rows'][ $r ]['cells'][ $c ]['icon'] = $marks[ $cell['type'] ] ?? '';
				}
			}
		}
		$this->render_template( 'comparison', $view );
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
		$plans = array();
		$ids   = array();
		$saved = is_array( $settings['plans'] ?? null ) ? $settings['plans'] : array();

		foreach ( array_slice( array_values( $saved ), 0, self::MAX_PLANS ) as $i => $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$link    = is_array( $raw['link'] ?? null ) ? $raw['link'] : array();
			$ids[]   = self::text( $raw['_id'] ?? '' );
			$plans[] = array(
				'name'      => self::text( $raw['name'] ?? '' ),
				'price'     => self::text( $raw['price'] ?? '' ),
				'badge'     => self::text( $raw['badge'] ?? '' ),
				'highlight' => 'yes' === ( $raw['highlight'] ?? '' ),
				'button'    => self::text( $raw['button'] ?? '' ),
				'url'       => self::url( $link['url'] ?? '' ),
				'external'  => ! empty( $link['is_external'] ),
				'nofollow'  => ! empty( $link['nofollow'] ),
			);
		}

		// One plan at a time starts on the highlighted plan.
		$shown = (int) array_search( true, array_column( $plans, 'highlight' ), true );
		$links = array_filter(
			$plans,
			static function ( array $plan ): bool {
				return '' !== $plan['button'] && '' !== $plan['url'];
			}
		);

		return array(
			'id'        => 'clad-comparison-' . preg_replace( '/[^a-z0-9]/i', '', $id ),
			'caption'   => self::text( $settings['caption'] ?? '' ),
			'plans'     => $plans,
			'groups'    => array() !== $plans ? Data::groups( $settings['features'] ?? null, $ids ) : array(),
			'shown'     => $shown,
			// A link inside already lets the keyboard reach a box that scrolls sideways.
			'focusable' => array() === $links,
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
	 * Plans a new widget starts with. Their ids key the sample features below. Their buttons link to
	 * "#", as Elementor's own samples do, so a new widget shows them.
	 *
	 * @return list<array<string, string|array<string, string>>>
	 */
	private static function default_plans(): array {
		return array(
			array(
				'_id'    => 'plan1',
				'name'   => __( 'Basic', 'clean-addons-for-elementor' ),
				'price'  => __( '$9 a month', 'clean-addons-for-elementor' ),
				'button' => __( 'Choose Basic', 'clean-addons-for-elementor' ),
				'link'   => array( 'url' => '#' ),
			),
			array(
				'_id'       => 'plan2',
				'name'      => __( 'Plus', 'clean-addons-for-elementor' ),
				'price'     => __( '$19 a month', 'clean-addons-for-elementor' ),
				'button'    => __( 'Choose Plus', 'clean-addons-for-elementor' ),
				'link'      => array( 'url' => '#' ),
				'highlight' => 'yes',
				'badge'     => __( 'Most popular', 'clean-addons-for-elementor' ),
			),
			array(
				'_id'    => 'plan3',
				'name'   => __( 'Team', 'clean-addons-for-elementor' ),
				'price'  => __( '$49 a month', 'clean-addons-for-elementor' ),
				'button' => __( 'Choose Team', 'clean-addons-for-elementor' ),
				'link'   => array( 'url' => '#' ),
			),
		);
	}

	/**
	 * Features a new widget starts with.
	 *
	 * @return array{rows: list<array<string, mixed>>}
	 */
	private static function default_features(): array {
		$row = static function ( string $label, $one, $two, $three ): array {
			$cell = static function ( $value ): array {
				return in_array( $value, array( 'check', 'cross', 'dash' ), true )
					? array( 'type' => $value )
					: array(
						'type' => 'text',
						'text' => $value,
					);
			};
			return array(
				'label' => $label,
				'cells' => array(
					'plan1' => $cell( $one ),
					'plan2' => $cell( $two ),
					'plan3' => $cell( $three ),
				),
			);
		};
		return array(
			'rows' => array(
				array(
					'label' => __( 'Getting started', 'clean-addons-for-elementor' ),
					'group' => true,
				),
				$row( __( 'Users', 'clean-addons-for-elementor' ), '1', '5', __( 'Any number', 'clean-addons-for-elementor' ) ),
				$row( __( 'Guided setup', 'clean-addons-for-elementor' ), 'cross', 'check', 'check' ),
				array(
					'label' => __( 'Support', 'clean-addons-for-elementor' ),
					'group' => true,
				),
				$row( __( 'Email', 'clean-addons-for-elementor' ), 'check', 'check', 'check' ),
				$row( __( 'Phone', 'clean-addons-for-elementor' ), 'dash', 'cross', 'check' ),
			),
		);
	}
}
