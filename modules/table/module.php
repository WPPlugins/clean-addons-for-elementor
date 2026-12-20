<?php
/**
 * Manifest of the table (docs/widgets/table.md).
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'table',
	'title'       => __( 'Table', 'clean-addons-for-elementor' ),
	'description' => __( 'Data tables edited like a spreadsheet: import, sorting, search, pagination and responsive layouts.', 'clean-addons-for-elementor' ),
	'icon'        => 'eicon-table',
	'keywords'    => array( 'table', 'data', 'spreadsheet', 'csv', 'rows', 'columns', 'sort', 'import' ),
	'category'    => 'data-lists',
	'editors'     => array( 'legacy' ),
	'assets'      => array(
		'style'   => 'table.css',
		'script'  => 'table.js',
		'designs' => array(
			'outline' => 'table-outline.css',
			'solid'   => 'table-solid.css',
		),
	),
	'controls'    => array( 'Data_Control' ),
	'routes'      => array( 'Import' ),
	'default'     => true,
	'since'       => '1.0.0',
	'demo'        => 'https://cleanaddons.com/widgets/table/',
);
