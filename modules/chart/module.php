<?php
/**
 * Manifest of the chart (docs/widgets/chart.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'chart',
	'title'       => __( 'Chart', 'clean-addons-for-elementor' ),
	'description' => __( 'Bar, line, area, pie, doughnut and radar charts from data you type, paste or import, with an accessible data table.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-counter',
	'keywords'    => array( 'chart', 'graph', 'bar', 'line', 'area', 'pie', 'doughnut', 'radar', 'data' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'chart.css',
		'script'  => 'chart.js',
		'designs' => array(
			'outline' => 'chart-outline.css',
			'solid'   => 'chart-solid.css',
		),
		'vendor'  => array( 'chartjs' ),
	),
	'controls'    => array( 'Data_Control' ),
	'routes'      => array( '\\CleanAddons\\Modules\\Table\\Import' ),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/chart/',
);
