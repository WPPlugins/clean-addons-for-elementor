<?php
/**
 * Manifest of the info box (docs/widgets/info-box.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'info-box',
	'title'       => __( 'Info Box', 'clean-addons-for-elementor' ),
	'description' => __( 'An icon, image or number with a title, a description and a link or button, above or beside, in a card that can link as a whole.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-info-box',
	'keywords'    => array( 'info box', 'icon box', 'image box', 'feature', 'service', 'card', 'box' ),
	'category'    => 'buttons-boxes',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'info-box.css',
		'designs' => array(
			'outline' => 'info-box-outline.css',
			'solid'   => 'info-box-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/info-box/',
);
