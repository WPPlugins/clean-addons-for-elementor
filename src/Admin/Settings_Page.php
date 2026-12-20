<?php
/**
 * The module settings screen (spec §3.5): its own menu, Clean Addons, beside Elementor's.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * One top-level page. No dashboard, no news, no ads (STRATEGY §3, principle 3), and no one
 * else's notices: the page is ours (owner, 2026-11-18).
 */
final class Settings_Page {

	const SLUG = 'clad-settings';

	/**
	 * The menu's icon until the brand's own is made: a dashicon, so it takes the admin colour scheme.
	 */
	const ICON = 'dashicons-screenoptions';

	/**
	 * Where the menu goes when Elementor's can't be found: just after the usual third-party spot.
	 */
	const FALLBACK_POSITION = 58.6;

	/**
	 * Hook suffix of our page, set when the menu is added.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Hooked on `admin_menu` at priority 30, after Elementor adds its own menu.
	 */
	public function add_menu(): void {
		$hook = add_menu_page(
			__( 'Clean Addons', 'clean-addons-for-elementor' ),
			__( 'Clean Addons', 'clean-addons-for-elementor' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' ),
			self::ICON,
			$this->position()
		);

		if ( $hook ) {
			$this->hook = $hook;
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
			add_action( 'in_admin_header', array( $this, 'quiet_screen' ), PHP_INT_MAX );
		}
	}

	/**
	 * Just below Elementor's menu, wherever it is. Elementor 4 shows "elementor-home" near the
	 * top; Elementor 3 shows "elementor" lower down. If neither is there, a fixed spot.
	 */
	private function position(): float {
		global $menu;

		$found = array();
		foreach ( (array) $menu as $position => $item ) {
			if ( isset( $item[2] ) && in_array( $item[2], array( 'elementor-home', 'elementor' ), true ) ) {
				$found[ $item[2] ] = (float) $position;
			}
		}

		if ( isset( $found['elementor-home'] ) ) {
			return $found['elementor-home'] + 0.1;
		}
		if ( isset( $found['elementor'] ) ) {
			return $found['elementor'] + 0.1;
		}
		return self::FALLBACK_POSITION;
	}

	/**
	 * On our page only, other plugins' notices and footer texts are taken off (Elementor's usage
	 * invitation and rating request among them). `in_admin_header` fires just before the notices.
	 */
	public function quiet_screen(): void {
		$screen = get_current_screen();
		if ( ! $screen || $screen->id !== $this->hook ) {
			return;
		}

		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			remove_all_actions( $hook );
		}
		// WordPress's own "Thank you for creating with WordPress" stays.
		remove_all_filters( 'admin_footer_text' );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ),
				esc_html__( 'Settings', 'clean-addons-for-elementor' )
			)
		);
		return $links;
	}

	/**
	 * Loads the screen's script and style on our page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook ) {
			return;
		}

		$asset_file = CLAD_PATH . 'assets/admin/build/settings.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			// Not built yet: render() explains.
			return;
		}
		// @phpstan-ignore include.fileNotFound (a build output, checked just above)
		$asset = include $asset_file;

		wp_enqueue_script( 'clad-settings', CLAD_URL . 'assets/admin/build/settings.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'clad-settings', 'clean-addons-for-elementor', CLAD_PATH . 'languages' );
		wp_enqueue_style( 'wp-components' );
		if ( is_readable( CLAD_PATH . 'assets/admin/build/settings.css' ) ) {
			wp_enqueue_style( 'clad-settings', CLAD_URL . 'assets/admin/build/settings.css', array( 'wp-components' ), $asset['version'] );
			wp_style_add_data( 'clad-settings', 'rtl', 'replace' );
		}
	}

	/**
	 * The page shell; the React app renders into it.
	 */
	public function render(): void {
		echo '<div class="wrap"><h1>' . esc_html__( 'Clean Addons', 'clean-addons-for-elementor' ) . '</h1>';
		if ( ! is_readable( CLAD_PATH . 'assets/admin/build/settings.asset.php' ) ) {
			echo '<p>' . esc_html__( 'The settings screen has not been built yet.', 'clean-addons-for-elementor' ) . '</p></div>';
			return;
		}
		echo '<div id="clad-settings-root"></div></div>';
	}
}
