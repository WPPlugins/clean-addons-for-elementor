<?php
/**
 * Manifest of the team member widget (docs/widgets/team-member.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'team-member',
	'title'       => __( 'Team Member', 'clean-addons-for-elementor' ),
	'description' => __( 'The people behind a site, one or a whole team, with photos, roles, a few lines about each and their profile links.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-person',
	'keywords'    => array( 'team', 'member', 'staff', 'people', 'person', 'profile', 'about', 'social', 'employees' ),
	'category'    => 'people',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'team-member.css',
		'designs' => array(
			'outline' => 'team-member-outline.css',
			'solid'   => 'team-member-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/team-member/',
);
