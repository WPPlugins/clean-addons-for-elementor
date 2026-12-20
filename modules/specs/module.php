<?php
/**
 * Manifest of the specs list (docs/widgets/specs.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'specs',
	'title'       => __( 'Specs List', 'clean-addons-for-elementor' ),
	'description' => __( 'Specifications as grouped label and value rows, with units, icons and notes.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-bullet-list',
	'keywords'    => array( 'specs', 'specifications', 'features', 'attributes', 'details', 'key value' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'specs.css',
		'script'  => 'specs.js',
		'designs' => array(
			'outline' => 'specs-outline.css',
			'solid'   => 'specs-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/specs-list/',
);
