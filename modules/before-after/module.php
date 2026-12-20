<?php
/**
 * Manifest of the before/after comparison (docs/widgets/before-after.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'before-after',
	'title'       => __( 'Before/After', 'clean-addons-for-elementor' ),
	'description' => __( 'Two images compared with a slider: drag, hover or click, horizontal or vertical, keyboard accessible.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-image-before-after',
	'keywords'    => array( 'before', 'after', 'compare', 'comparison', 'slider', 'image', 'reveal' ),
	'category'    => 'media',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'before-after.css',
		'script'  => 'before-after.js',
		'designs' => array(
			'outline' => 'before-after-outline.css',
			'solid'   => 'before-after-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/before-after/',
);
