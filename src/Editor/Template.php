<?php
/**
 * Renders a module's PHP template.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Editor;

defined( 'ABSPATH' ) || exit;

/**
 * Legacy widgets render `templates/<name>.php`. The template receives one array, `$view`,
 * and escapes everything it prints.
 */
final class Template {

	/**
	 * Prints a template.
	 *
	 * @param string               $file Absolute path to the template.
	 * @param array<string, mixed> $view Values for the template.
	 */
	public static function render( string $file, array $view ): void {
		if ( ! is_readable( $file ) ) {
			_doing_it_wrong( __METHOD__, esc_html( "Template not found: {$file}" ), '0.1.0' );
			return;
		}
		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- the included template reads $view.
		( static function ( string $clad_template, array $view ) {
			include $clad_template;
		} )( $file, $view );
	}
}
