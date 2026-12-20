<?php
/**
 * Manifest of the post grid widget (docs/widgets/post-grid.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'post-grid',
	'title'       => __( 'Post Grid', 'clean-addons-for-elementor' ),
	'description' => __( 'Your latest posts or pages as cards, with their image, category, date and a few lines, and numbered pages or a "Load more" button.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-posts-grid',
	'keywords'    => array( 'posts', 'post grid', 'blog', 'news', 'articles', 'latest posts', 'pages', 'cards', 'load more', 'pagination' ),
	'category'    => 'posts',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'post-grid.css',
		'script'  => 'post-grid.js',
		'designs' => array(
			'outline' => 'post-grid-outline.css',
			'solid'   => 'post-grid-solid.css',
		),
	),
	'controls'    => array( 'Post_Picker' ),
	// /page/2/ for a grid with links on a post, and no indexing of a linkless grid's fetches.
	'hooks'       => array( 'Paging' ),
	'routes'      => array( 'Post_Choices' ),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/post-grid/',
);
