<?php
/**
 * Manifest of the heading (docs/widgets/heading.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'heading',
	'title'       => __( 'Heading', 'clean-addons-for-elementor' ),
	'description' => __( 'A title with highlighted words, a small line above it, a description, a separator, an icon and a large word behind, in colour, gradient or outline.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-t-letter',
	'keywords'    => array( 'heading', 'title', 'dual color', 'two tone', 'highlight', 'gradient', 'subtitle', 'separator' ),
	'category'    => 'text',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'heading.css',
		'designs' => array(
			'outline' => 'heading-outline.css',
			'solid'   => 'heading-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/heading/',
);
