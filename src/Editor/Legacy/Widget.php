<?php
/**
 * Base class for every module's legacy (v3) widget.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Editor\Legacy;

use CleanAddons\Editor\Template;
use CleanAddons\Plugin;
use CleanAddons\Registry\Categories;
use CleanAddons\Registry\Module;

defined( 'ABSPATH' ) || exit;

/**
 * A module's widget sets MODULE_ID and implements register_controls() and render().
 * Name, title, icon, category, keywords and asset dependencies come from the manifest.
 */
abstract class Widget extends \Elementor\Widget_Base {

	/**
	 * The module id, e.g. `table`. Set by each widget.
	 */
	const MODULE_ID = '';

	/**
	 * The module this widget belongs to.
	 *
	 * @throws \LogicException When the module isn't registered (a bug in the module).
	 */
	protected function module(): Module {
		$plugin = Plugin::instance();
		$module = $plugin ? $plugin->registry()->get( static::MODULE_ID ) : null;
		if ( ! $module ) {
			throw new \LogicException( esc_html( 'Unknown module: ' . static::MODULE_ID ) );
		}
		return $module;
	}

	/** Widget name, stored in pages: `clad-<module>` (spec §3.3). Never change it. */
	public function get_name() {
		return 'clad-' . static::MODULE_ID;
	}

	/** Panel title. */
	public function get_title() {
		return $this->module()->title();
	}

	/** Panel icon. */
	public function get_icon() {
		return $this->module()->icon();
	}

	/**
	 * Panel category: ours, or our site parts' (Categories::panel()).
	 *
	 * @return string[]
	 */
	public function get_categories(): array {
		return array( Categories::panel( $this->module()->category() ) );
	}

	/**
	 * Panel search words.
	 *
	 * @return string[]
	 */
	public function get_keywords(): array {
		return $this->module()->keywords();
	}

	/**
	 * Style handles Elementor enqueues when the widget is on the page.
	 *
	 * Elementor asks each widget on a page, with its settings, when it saves the page's assets and when
	 * it renders, so only the chosen design's stylesheet loads (spec §3.7). The editor gets every
	 * design, so switching shows at once.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		$module = $this->module();
		if ( '' === $module->style() ) {
			return array();
		}
		$handles = array( $module->handle() );
		$designs = $module->designs();
		if ( array() === $designs ) {
			return $handles;
		}
		$elementor = \Elementor\Plugin::$instance;
		if ( $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode() ) {
			foreach ( array_keys( $designs ) as $design ) {
				$handles[] = $module->design_handle( $design );
			}
			return $handles;
		}
		$design = (string) $this->get_settings( 'design' );
		if ( isset( $designs[ $design ] ) ) {
			$handles[] = $module->design_handle( $design );
		}
		return $handles;
	}

	/**
	 * Script handles Elementor enqueues when the widget is on the page.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return '' !== $this->module()->script() ? array( $this->module()->handle() ) : array();
	}

	/**
	 * No extra inner wrapper div: lean markup (spec §3.4). Elementor uses it when its
	 * optimized-markup feature is on.
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Empty state (spec §4): a short hint in the editor, nothing on the front end.
	 *
	 * @param string $hint Translated hint, e.g. "Add rows in the Content tab".
	 */
	protected function render_empty( string $hint ): void {
		if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		echo '<p class="clad-empty">' . esc_html( $hint ) . '</p>';
	}

	/**
	 * Prints `templates/<name>.php` of this module.
	 *
	 * @param string               $name Template name without extension.
	 * @param array<string, mixed> $view Values for the template.
	 */
	protected function render_template( string $name, array $view ): void {
		Template::render( $this->module()->dir() . 'templates/' . $name . '.php', $view );
	}
}
