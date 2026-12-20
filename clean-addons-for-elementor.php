<?php
/**
 * Plugin Name:       Clean Addons for Elementor
 * Plugin URI:        https://cleanaddons.com/
 * Description:       Twenty widgets for Elementor: tables, charts, pricing, timelines, galleries, post grids, tabs, accordions and more. Light, accessible and calm.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Clean Addons
 * Author URI:        https://profiles.wordpress.org/cleanaddons/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clean-addons-for-elementor
 * Domain Path:       /languages
 *
 * Elementor tested up to: 4.4.3
 *
 * @package CleanAddons
 */

defined( 'ABSPATH' ) || exit;

define( 'CLAD_VERSION', '1.0.0' );
define( 'CLAD_FILE', __FILE__ );
define( 'CLAD_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLAD_URL', plugin_dir_url( __FILE__ ) );

/** Oldest Elementor the legacy widgets support (spec §2). */
define( 'CLAD_MIN_ELEMENTOR', '3.30.0' );


require_once CLAD_PATH . 'src/Autoloader.php';
\CleanAddons\Autoloader::register( 'CleanAddons\\', CLAD_PATH . 'src/' );

add_action( 'plugins_loaded', array( \CleanAddons\Plugin::class, 'boot' ) );
