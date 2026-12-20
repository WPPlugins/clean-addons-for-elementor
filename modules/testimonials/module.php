<?php
/**
 * Manifest of the testimonials widget (docs/widgets/testimonials.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'testimonials',
	'title'       => __( 'Testimonials', 'clean-addons-for-elementor' ),
	'description' => __( 'What customers say, as cards in a grid or a carousel, with photos, roles and star ratings.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-testimonial',
	'keywords'    => array( 'testimonials', 'reviews', 'quotes', 'customers', 'clients', 'rating', 'stars', 'carousel', 'slider' ),
	'category'    => 'people',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'testimonials.css',
		'script'  => 'testimonials.js',
		'designs' => array(
			'outline' => 'testimonials-outline.css',
			'solid'   => 'testimonials-solid.css',
		),
	),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/testimonials/',
);
