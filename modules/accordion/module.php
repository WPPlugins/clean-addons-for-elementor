<?php
/**
 * Manifest of the accordion and FAQ widget (docs/widgets/accordion.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'accordion',
	'title'       => __( 'Accordion and FAQ', 'clean-addons-for-elementor' ),
	'description' => __( 'Questions and answers, or any sections, that open one at a time or together, with FAQ schema if you want it.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-accordion',
	'keywords'    => array( 'accordion', 'faq', 'questions', 'answers', 'toggle', 'collapse', 'expand', 'details', 'schema' ),
	'category'    => 'interactive',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'accordion.css',
		'script'  => 'accordion.js',
		'designs' => array(
			'outline' => 'accordion-outline.css',
			'solid'   => 'accordion-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/accordion/',
);
