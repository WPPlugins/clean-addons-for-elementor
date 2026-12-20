<?php
/**
 * Manifest of the button (docs/widgets/button.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'button',
	'title'       => __( 'Button', 'clean-addons-for-elementor' ),
	'description' => __( 'A link that looks like a button, with an icon before or after its text, a second line, three sizes and calm hover effects.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-button',
	'keywords'    => array( 'button', 'link', 'call to action', 'cta', 'download' ),
	'category'    => 'buttons-boxes',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'button.css',
		'designs' => array(
			'outline' => 'button-outline.css',
			'solid'   => 'button-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/button/',
);
