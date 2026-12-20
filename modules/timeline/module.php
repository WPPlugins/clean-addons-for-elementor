<?php
/**
 * Manifest of the timeline widget (docs/widgets/timeline.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'timeline',
	'title'       => __( 'Timeline', 'clean-addons-for-elementor' ),
	'description' => __( 'A story in order: alternating, one-sided or horizontal per screen size, with images, icons and a colour per item.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-time-line',
	'keywords'    => array( 'timeline', 'history', 'roadmap', 'milestones', 'story', 'events', 'dates' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'timeline.css',
		'script'  => 'timeline.js',
		'designs' => array(
			'outline' => 'timeline-outline.css',
			'solid'   => 'timeline-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/timeline/',
);
