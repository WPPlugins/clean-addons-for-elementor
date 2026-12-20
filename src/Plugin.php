<?php
/**
 * Boots the plugin once WordPress and Elementor are loaded.
 *
 * @package CleanAddons
 */

namespace CleanAddons;

use CleanAddons\Admin\Settings_Page;
use CleanAddons\Admin\Rest;
use CleanAddons\Registry\Registry;
use CleanAddons\Registry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's single entry point.
 */
final class Plugin {

	/**
	 * The running instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Hooked on `plugins_loaded`: checks Elementor, then wires everything up.
	 */
	public static function boot(): void {
		if ( null !== self::$instance ) {
			return;
		}

		if ( ! did_action( 'elementor/loaded' ) || ! defined( 'ELEMENTOR_VERSION' ) ) {
			add_action( 'admin_notices', array( Notices::class, 'elementor_missing' ) );
			return;
		}

		if ( version_compare( ELEMENTOR_VERSION, CLAD_MIN_ELEMENTOR, '<' ) ) {
			add_action( 'admin_notices', array( Notices::class, 'elementor_too_old' ) );
			return;
		}

		self::$instance = new self();
		self::$instance->hooks();
	}

	/**
	 * The running instance, or null before boot (or when Elementor is missing).
	 */
	public static function instance(): ?Plugin {
		return self::$instance;
	}

	/**
	 * Sets up the registry with Free's own modules.
	 */
	private function __construct() {
		$this->registry = new Registry( new Settings() );
		$this->registry->add_source(
			array(
				'dir'       => CLAD_PATH . 'modules/',
				'url'       => CLAD_URL . 'modules/',
				'namespace' => __NAMESPACE__ . '\\Modules\\',
				'tier'      => 'free',
			)
		);
	}

	/**
	 * The module registry.
	 */
	public function registry(): Registry {
		return $this->registry;
	}

	/**
	 * Hooks into WordPress and Elementor.
	 */
	private function hooks(): void {
		$assets = new Assets( $this->registry );

		add_action( 'elementor/elements/categories_registered', array( $this->registry, 'register_categories' ) );
		add_action( 'elementor/widgets/register', array( $this->registry, 'register_widgets' ) );
		add_action( 'elementor/controls/register', array( $this->registry, 'register_controls' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $assets, 'register_styles' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $assets, 'register_scripts' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $assets, 'enqueue_editor' ) );

		add_action( 'rest_api_init', array( new Rest( $this->registry ), 'register_routes' ) );
		add_action( 'rest_api_init', array( $this->registry, 'register_routes' ) );
		add_action( 'init', array( $this->registry, 'register_hooks' ) );

		if ( is_admin() ) {
			$page = new Settings_Page();
			// 30: after Elementor adds its own menu, so ours can sit just below it.
			add_action( 'admin_menu', array( $page, 'add_menu' ), 30 );
			add_filter( 'plugin_action_links_' . plugin_basename( CLAD_FILE ), array( $page, 'action_links' ) );
		}
	}
}
