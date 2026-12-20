<?php
/**
 * One module, as described by its manifest (`modules/<id>/module.php`).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Registry;

use CleanAddons\Autoloader;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only view of a module manifest plus where it lives.
 *
 * The manifest is a PHP file returning an array, so its title and description go through
 * the text domain and get translated (a JSON manifest wouldn't be picked up by makepot).
 */
final class Module {

	/**
	 * Manifest data, normalised.
	 *
	 * @var array<string, mixed>
	 */
	private $data;

	/**
	 * The source this module came from: dir, url, namespace, tier.
	 *
	 * @var array<string, string>
	 */
	private $source;

	/**
	 * Builds a module from its manifest.
	 *
	 * @param array<string, mixed>  $data   Manifest array.
	 * @param array<string, string> $source Module source.
	 */
	public function __construct( array $data, array $source ) {
		$this->data           = array_merge(
			array(
				'title'       => $data['id'] ?? '',
				'description' => '',
				'icon'        => 'eicon-apps',
				'keywords'    => array(),
				'category'    => '',
				'editors'     => array( 'legacy' ),
				'assets'      => array(),
				'default'     => true,
				'since'       => '',
				'demo'        => '',
				'controls'    => array(),
				'routes'      => array(),
				'hooks'       => array(),
			),
			$data
		);
		$this->data['assets'] = array_merge(
			array(
				'style'   => '',
				'script'  => '',
				'vendor'  => array(),
				'designs' => array(),
			),
			(array) $this->data['assets']
		);
		$this->source         = $source;
	}

	/** Module id, e.g. `before-after`. */
	public function id(): string {
		return (string) $this->data['id'];
	}

	/** Translated title for the panel and settings screen. */
	public function title(): string {
		return (string) $this->data['title'];
	}

	/** Translated one-line description for the settings screen. */
	public function description(): string {
		return (string) $this->data['description'];
	}

	/** Elementor panel icon class. */
	public function icon(): string {
		return (string) $this->data['icon'];
	}

	/**
	 * Search words for Elementor's panel.
	 *
	 * @return string[]
	 */
	public function keywords(): array {
		return array_map( 'strval', (array) $this->data['keywords'] );
	}

	/** Category id, e.g. `data-lists` (Categories::all()). */
	public function category(): string {
		return (string) $this->data['category'];
	}

	/** `free` or `pro`, taken from the source. */
	public function tier(): string {
		return $this->source['tier'];
	}

	/**
	 * Whether the module ships a version for an editor.
	 *
	 * @param string $editor `legacy` (the only one for now: Atomic waits, decisions.md 2026-11-08).
	 */
	public function supports( string $editor ): bool {
		return in_array( $editor, (array) $this->data['editors'], true );
	}

	/** On by default for new installs. */
	public function default_enabled(): bool {
		return (bool) $this->data['default'];
	}

	/** Demo page URL on the website. */
	public function demo(): string {
		return (string) $this->data['demo'];
	}

	/** Absolute folder, with a trailing slash. */
	public function dir(): string {
		return $this->source['dir'] . $this->id() . '/';
	}

	/** Folder URL, with a trailing slash. */
	public function url(): string {
		return $this->source['url'] . $this->id() . '/';
	}

	/**
	 * Asset handle for the module's own style and script.
	 *
	 * @return non-empty-string
	 */
	public function handle(): string {
		return 'clad-' . $this->id();
	}

	/** File name of the module's stylesheet in `assets/`, or ''. */
	public function style(): string {
		return (string) $this->data['assets']['style'];
	}

	/** File name of the module's script in `assets/`, or ''. */
	public function script(): string {
		return (string) $this->data['assets']['script'];
	}

	/**
	 * Vendor library ids the script needs (registered by Assets).
	 *
	 * @return string[]
	 */
	public function vendor(): array {
		return array_map( 'strval', (array) $this->data['assets']['vendor'] );
	}

	/**
	 * The widget's extra designs (spec §3.7): design key => file name in `assets/`. The default
	 * design lives in the module's own stylesheet, so it isn't listed.
	 *
	 * @return array<string, string>
	 */
	public function designs(): array {
		return array_map( 'strval', (array) $this->data['assets']['designs'] );
	}

	/**
	 * Style handle of one of the widget's extra designs.
	 *
	 * @param string $design Design key, e.g. `outline`.
	 * @return non-empty-string
	 */
	public function design_handle( string $design ): string {
		return $this->handle() . '-' . $design;
	}

	/**
	 * Classes of the module's custom Elementor controls.
	 *
	 * @return string[]
	 */
	public function controls(): array {
		return $this->classes( (array) $this->data['controls'] );
	}

	/**
	 * Classes that add the module's REST routes (each has `register_routes()`).
	 *
	 * @return string[]
	 */
	public function routes(): array {
		return $this->classes( (array) $this->data['routes'] );
	}

	/**
	 * Classes that add the module's WordPress hooks outside Elementor (each has
	 * `register_hooks()`), such as a field in the media library.
	 *
	 * @return string[]
	 */
	public function hooks(): array {
		return $this->classes( (array) $this->data['hooks'] );
	}

	/**
	 * Full class names from names in the module's namespace. A name starting with a backslash is
	 * already full: the chart shares the table's import.
	 *
	 * @param array<int, mixed> $names Class names.
	 * @return string[]
	 */
	private function classes( array $names ): array {
		$prefix = $this->source['namespace'] . Autoloader::studly( $this->id() ) . '\\';
		$out    = array();
		foreach ( $names as $name ) {
			$name  = (string) $name;
			$out[] = 0 === strpos( $name, '\\' ) ? ltrim( $name, '\\' ) : $prefix . $name;
		}
		return $out;
	}

	/** Class name of the legacy widget. */
	public function legacy_class(): string {
		return $this->source['namespace'] . Autoloader::studly( $this->id() ) . '\\Widget';
	}
}
