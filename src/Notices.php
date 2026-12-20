<?php
/**
 * The only admin notices the plugin shows: when Elementor is missing or too old.
 *
 * @package CleanAddons
 */

namespace CleanAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Dependency notices, shown on the Plugins screen only (spec §2).
 */
final class Notices {

	/**
	 * Elementor isn't active.
	 */
	public static function elementor_missing(): void {
		self::print( __( 'Clean Addons for Elementor needs Elementor. Install and activate Elementor to use its widgets.', 'clean-addons-for-elementor' ) );
	}

	/**
	 * Elementor is older than the minimum we support.
	 */
	public static function elementor_too_old(): void {
		self::print(
			sprintf(
				/* translators: %s: minimum Elementor version, e.g. 3.30.0 */
				__( 'Clean Addons for Elementor needs Elementor %s or newer. Update Elementor to use its widgets.', 'clean-addons-for-elementor' ),
				CLAD_MIN_ELEMENTOR
			)
		);
	}

	/**
	 * Prints a warning notice on the Plugins screen, for users who can manage plugins.
	 *
	 * @param string $message Plain-text message.
	 */
	private static function print( string $message ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
	}
}
