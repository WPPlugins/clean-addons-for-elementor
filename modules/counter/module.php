<?php
/**
 * Manifest of the counter (docs/widgets/counter.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'counter',
	'title'       => __( 'Counter', 'clean-addons-for-elementor' ),
	'description' => __( 'A number that counts up when it comes into view, with an icon and a title, and the right number for everyone who can\'t watch it count.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-counter',
	'keywords'    => array( 'counter', 'number', 'count up', 'stats', 'statistics', 'fun fact', 'milestone' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'counter.css',
		'script'  => 'counter.js',
		'designs' => array(
			'outline' => 'counter-outline.css',
			'solid'   => 'counter-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/counter/',
);
