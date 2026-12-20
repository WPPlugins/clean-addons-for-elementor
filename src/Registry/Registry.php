<?php
/**
 * Finds modules, applies the on/off settings and registers the enabled ones with Elementor.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Registry;

use CleanAddons\Autoloader;

defined( 'ABSPATH' ) || exit;

/**
 * The module registry (STRATEGY §8, spec §3).
 *
 * A source is a folder of modules plus the namespace their classes live in. Free adds its own
 * `modules/` folder; add-ons add theirs through the `clad/module_sources` filter. A disabled
 * module costs one small manifest read: none of its classes load and nothing is registered.
 */
final class Registry {

	/**
	 * On/off settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Sources added by Free itself.
	 *
	 * @var array<int, array<string, string>>
	 */
	private $sources = array();

	/**
	 * Every module found, keyed by id. Null until first read.
	 *
	 * @var array<string, Module>|null
	 */
	private $modules = null;

	/**
	 * Builds the registry.
	 *
	 * @param Settings $settings On/off settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Adds a folder of modules.
	 *
	 * @param array<string, string> $source dir, url (trailing slashes), namespace (trailing backslash), tier (`free`|`pro`).
	 */
	public function add_source( array $source ): void {
		$this->sources[] = $source;
		$this->modules   = null;
	}

	/**
	 * The settings store.
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Every module found, enabled or not, keyed by id, in source order (Free first).
	 *
	 * @return array<string, Module>
	 */
	public function all(): array {
		if ( null !== $this->modules ) {
			return $this->modules;
		}

		/**
		 * Lets add-ons register folders of modules.
		 *
		 * @param array<int, array<string, string>> $sources Each with dir, url, namespace and tier.
		 */
		$sources = (array) apply_filters( 'clad/module_sources', $this->sources );

		$this->modules = array();
		foreach ( $sources as $source ) {
			if ( ! self::valid_source( $source ) ) {
				continue;
			}
			Autoloader::register( $source['namespace'], $source['dir'], true );

			foreach ( (array) glob( $source['dir'] . '*/module.php' ) as $file ) {
				$module = self::read( (string) $file, $source );
				// The first source to claim an id keeps it, so an add-on can't replace a Free module.
				if ( $module && ! isset( $this->modules[ $module->id() ] ) ) {
					$this->modules[ $module->id() ] = $module;
				}
			}
		}

		return $this->modules;
	}

	/**
	 * The module with this id, if it exists.
	 *
	 * @param string $id Module id.
	 */
	public function get( string $id ): ?Module {
		$all = $this->all();
		return $all[ $id ] ?? null;
	}

	/**
	 * Enabled modules, keyed by id.
	 *
	 * @return array<string, Module>
	 */
	public function enabled(): array {
		return array_filter(
			$this->all(),
			function ( Module $module ) {
				return $this->settings->is_enabled( $module );
			}
		);
	}

	/**
	 * Hooked on `elementor/elements/categories_registered`: our panel category, and the site parts'
	 * while a site template is edited (Categories). Nothing when no widget is on.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor's elements manager.
	 */
	public function register_categories( $elements_manager ): void {
		if ( ! $this->enabled() ) {
			return;
		}
		foreach ( Categories::panel_titles( Categories::is_site_template() ) as $id => $title ) {
			$elements_manager->add_category(
				$id,
				array(
					'title' => $title,
					'icon'  => 'eicon-apps',
				)
			);
		}
	}

	/**
	 * Hooked on `elementor/widgets/register`: registers the legacy widget of every enabled module.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor's widgets manager.
	 */
	public function register_widgets( $widgets_manager ): void {
		foreach ( $this->enabled() as $module ) {
			if ( $module->supports( 'legacy' ) ) {
				$this->register_class( $widgets_manager, $module->legacy_class() );
			}
		}
	}

	/**
	 * Hooked on `elementor/controls/register`: the custom controls of every enabled module.
	 *
	 * @param \Elementor\Controls_Manager $controls_manager Elementor's controls manager.
	 */
	public function register_controls( $controls_manager ): void {
		foreach ( $this->enabled() as $module ) {
			foreach ( $module->controls() as $class_name ) {
				if ( is_a( $class_name, \Elementor\Base_Control::class, true ) ) {
					$controls_manager->register( new $class_name() );
				}
			}
		}
	}

	/**
	 * Hooked on `rest_api_init`: the REST routes of every enabled module.
	 */
	public function register_routes(): void {
		$classes = array();
		foreach ( $this->enabled() as $module ) {
			$classes = array_merge( $classes, $module->routes() );
		}
		foreach ( array_unique( $classes ) as $class_name ) {
			$routes = new $class_name();
			if ( is_callable( array( $routes, 'register_routes' ) ) ) {
				$routes->register_routes();
			}
		}
	}

	/**
	 * Hooked on `init`: the WordPress hooks of every enabled module.
	 */
	public function register_hooks(): void {
		$classes = array();
		foreach ( $this->enabled() as $module ) {
			$classes = array_merge( $classes, $module->hooks() );
		}
		foreach ( array_unique( $classes ) as $class_name ) {
			if ( ! class_exists( $class_name ) ) {
				continue;
			}
			$hooks = new $class_name();
			if ( is_callable( array( $hooks, 'register_hooks' ) ) ) {
				$hooks->register_hooks();
			}
		}
	}

	/**
	 * Registers one widget class if it exists.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor's widgets manager.
	 * @param string                     $class_name      Widget class.
	 */
	private function register_class( $widgets_manager, string $class_name ): void {
		if ( ! is_a( $class_name, \Elementor\Widget_Base::class, true ) ) {
			_doing_it_wrong( __METHOD__, esc_html( "Widget class {$class_name} not found or not an Elementor widget." ), '0.1.0' );
			return;
		}
		$widgets_manager->register( new $class_name() );
	}

	/**
	 * Reads a manifest file into a module.
	 *
	 * @param string                $file   Path to module.php.
	 * @param array<string, string> $source The module's source.
	 */
	private static function read( string $file, array $source ): ?Module {
		$data = include $file;
		$dir  = basename( dirname( $file ) );

		if ( ! is_array( $data ) || ( $data['id'] ?? '' ) !== $dir || ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $dir ) ) {
			_doing_it_wrong( __METHOD__, esc_html( "Invalid module manifest: {$file}" ), '0.1.0' );
			return null;
		}

		return new Module( $data, $source );
	}

	/**
	 * Whether a source has everything it needs.
	 *
	 * @param mixed $source Candidate source.
	 */
	private static function valid_source( $source ): bool {
		if ( ! is_array( $source ) ) {
			return false;
		}
		foreach ( array( 'dir', 'url', 'namespace', 'tier' ) as $key ) {
			if ( empty( $source[ $key ] ) || ! is_string( $source[ $key ] ) ) {
				return false;
			}
		}
		return is_dir( $source['dir'] );
	}
}
