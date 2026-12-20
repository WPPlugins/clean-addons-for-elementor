<?php
/**
 * Manifest of the comparison table (docs/widgets/comparison.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'comparison',
	'title'       => __( 'Comparison Table', 'clean-addons-for-elementor' ),
	'description' => __( 'Plans or products side by side, with checks and crosses per feature, a highlighted plan and a one-plan view on phones.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-table',
	'keywords'    => array( 'comparison', 'compare', 'versus', 'plans', 'features', 'check', 'table', 'products' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'comparison.css',
		'designs' => array(
			'outline' => 'comparison-outline.css',
			'solid'   => 'comparison-solid.css',
		),
	),
	'controls'    => array( 'Features_Control' ),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/comparison-table/',
);
