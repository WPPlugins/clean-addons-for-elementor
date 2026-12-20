<?php
/**
 * Manifest of the steps widget (docs/widgets/steps.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'steps',
	'title'       => __( 'Steps', 'clean-addons-for-elementor' ),
	'description' => __( 'A process in numbered steps, vertical or horizontal per screen size, with connector lines.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-editor-list-ol',
	'keywords'    => array( 'steps', 'process', 'how it works', 'numbered', 'stages', 'workflow' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'steps.css',
		'designs' => array(
			'outline' => 'steps-outline.css',
			'solid'   => 'steps-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/steps/',
);
