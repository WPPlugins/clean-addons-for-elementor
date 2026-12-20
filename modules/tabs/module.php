<?php
/**
 * Manifest of the tabs widget (docs/widgets/tabs.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'tabs',
	'title'       => __( 'Tabs', 'clean-addons-for-elementor' ),
	'description' => __( 'Content in tabs, above or beside it, that becomes an accordion on phones.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-tabs',
	'keywords'    => array( 'tabs', 'tab', 'tabbed', 'panels', 'sections', 'switch', 'vertical tabs' ),
	'category'    => 'interactive',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'tabs.css',
		'script'  => 'tabs.js',
		'designs' => array(
			'outline' => 'tabs-outline.css',
			'solid'   => 'tabs-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/tabs/',
);
