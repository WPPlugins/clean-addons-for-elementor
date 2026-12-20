<?php
/**
 * Manifest of the table of contents (docs/widgets/toc.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'toc',
	'title'       => __( 'Table of Contents', 'clean-addons-for-elementor' ),
	'description' => __( 'A table of contents built from the page\'s headings: nested or flat, numbered, collapsible, with smooth scrolling and the current section highlighted.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-table-of-contents',
	'keywords'    => array( 'table of contents', 'toc', 'contents', 'headings', 'navigation', 'anchor', 'outline' ),
	'category'    => 'navigation',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'toc.css',
		'script'  => 'toc.js',
		'designs' => array(
			'outline' => 'toc-outline.css',
			'solid'   => 'toc-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/table-of-contents/',
);
