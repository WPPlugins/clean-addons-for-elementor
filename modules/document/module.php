<?php
/**
 * Manifest of the document viewer (docs/widgets/document.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'document',
	'title'       => __( 'Document Viewer', 'clean-addons-for-elementor' ),
	'description' => __( 'A PDF readable on the page, sharp on any screen, with pages, zoom and full screen, and a plain link when it can\'t be shown.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-document-file',
	'keywords'    => array( 'pdf', 'document', 'viewer', 'embed', 'file', 'brochure', 'menu', 'reader' ),
	'category'    => 'media',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'document.css',
		'script'  => 'document.js',
		'designs' => array(
			'outline' => 'document-outline.css',
			'solid'   => 'document-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/document-viewer/',
);
