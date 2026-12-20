<?php
/**
 * Manifest of the pricing table (docs/widgets/pricing.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'pricing',
	'title'       => __( 'Pricing Table', 'clean-addons-for-elementor' ),
	'description' => __( 'Several plans side by side, with a monthly/yearly switch, badges and aligned features on equal-height cards.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-price-table',
	'keywords'    => array( 'pricing', 'price', 'plans', 'monthly', 'yearly', 'billing', 'subscription', 'packages' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'pricing.css',
		'designs' => array(
			'outline' => 'pricing-outline.css',
			'solid'   => 'pricing-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/pricing-table/',
);
