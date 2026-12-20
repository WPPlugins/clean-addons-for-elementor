<?php
/**
 * Manifest of the gallery widget (docs/widgets/gallery.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'gallery',
	'title'       => __( 'Gallery', 'clean-addons-for-elementor' ),
	'description' => __( 'Photos in a grid, masonry or justified rows, with filters, captions and a viewer that opens them full size.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-gallery-grid',
	'keywords'    => array( 'gallery', 'images', 'photos', 'grid', 'masonry', 'justified', 'filter', 'portfolio', 'lightbox' ),
	'category'    => 'media',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'gallery.css',
		'script'  => 'gallery.js',
		'designs' => array(
			'outline' => 'gallery-outline.css',
			'solid'   => 'gallery-solid.css',
		),
	),
	// A link per image, kept on the image in the media library.
	'hooks'       => array( 'Media_Link' ),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/gallery/',
);
