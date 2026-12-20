<?php
/**
 * Registers each enabled module's style and script, and the vendor libraries they need.
 *
 * @package CleanAddons
 */

namespace CleanAddons;

use CleanAddons\Registry\Module;
use CleanAddons\Registry\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Assets are only registered here. Elementor enqueues them when a widget that depends on them
 * is on the page (the widget's get_style_depends / get_script_depends), so nothing loads site-wide
 * (spec §3.4).
 */
final class Assets {

	/**
	 * Handle of the shared design stylesheet.
	 */
	public const DESIGN = 'clad-design';

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Builds the asset registrar.
	 *
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Registry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Vendor libraries, keyed by id. Each library is confirmed before it's added (STRATEGY §7,
	 * spec §11), and ships with its licence in `assets/vendor/<id>/`.
	 *
	 * A library that sets a global another plugin may have set too (big packs ship Chart.js 2, 3
	 * and 4) has a `before` script of ours, which runs just before it and saves what was there, so
	 * our module can put it back (research/2026-11-18-compat-packs.md).
	 *
	 * @return array<non-empty-string, array{src: non-empty-string, ver: string, before?: non-empty-string}>
	 */
	public static function vendors(): array {
		return array(
			'chartjs' => array(
				'src'    => CLAD_URL . 'assets/vendor/chartjs/chart.umd.min.js',
				'ver'    => '4.6.1',
				'before' => 'modules/chart/assets/chart-keep.js',
			),
		);
	}

	/**
	 * Hooked on `elementor/frontend/after_register_styles`.
	 */
	public function register_styles(): void {
		// The design language's tokens (spec §3.7), loaded once before any widget's own stylesheet.
		$design = CLAD_VERSION;
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$design = (string) @filemtime( CLAD_PATH . 'assets/design.css' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a missing file just gives an empty version.
		}
		wp_register_style( self::DESIGN, CLAD_URL . 'assets/design.css', array(), $design );

		foreach ( $this->registry->enabled() as $module ) {
			if ( '' !== $module->style() ) {
				wp_register_style( $module->handle(), $module->url() . 'assets/' . $module->style(), array( self::DESIGN ), self::version( $module, $module->style() ) );
				// Each extra design comes after the widget's own stylesheet, and loads only where it's used.
				foreach ( $module->designs() as $design => $file ) {
					wp_register_style( $module->design_handle( $design ), $module->url() . 'assets/' . $file, array( $module->handle() ), self::version( $module, $file ) );
				}
			}
		}
	}

	/**
	 * Hooked on `elementor/frontend/after_register_scripts`.
	 */
	public function register_scripts(): void {
		$vendors = self::vendors();
		foreach ( $vendors as $id => $vendor ) {
			// Deferred like the library, so it runs right before it, after every plain script on the page.
			$before = array();
			if ( isset( $vendor['before'] ) ) {
				$before = array( 'clad-vendor-' . $id . '-before' );
				wp_register_script(
					$before[0],
					CLAD_URL . $vendor['before'],
					array(),
					self::file_version( $vendor['before'] ),
					array(
						'in_footer' => true,
						'strategy'  => 'defer',
					)
				);
			}
			wp_register_script(
				'clad-vendor-' . $id,
				$vendor['src'],
				$before,
				$vendor['ver'],
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		foreach ( $this->registry->enabled() as $module ) {
			if ( '' === $module->script() ) {
				continue;
			}
			$deps = array( 'elementor-frontend' );
			foreach ( $module->vendor() as $id ) {
				if ( isset( $vendors[ $id ] ) ) {
					$deps[] = 'clad-vendor-' . $id;
				}
			}
			wp_register_script(
				$module->handle(),
				$module->url() . 'assets/' . $module->script(),
				$deps,
				self::version( $module, $module->script() ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Hooked on `elementor/editor/after_enqueue_scripts`: the panel's reset buttons (catalogue #118),
	 * in the editor only, and only while one of our widgets is on.
	 */
	public function enqueue_editor(): void {
		if ( ! $this->registry->enabled() ) {
			return;
		}
		wp_enqueue_style( 'clad-reset', CLAD_URL . 'assets/editor/reset.css', array(), self::file_version( 'assets/editor/reset.css' ) );
		wp_enqueue_script( 'clad-reset', CLAD_URL . 'assets/editor/reset.js', array( 'jquery', 'wp-i18n', 'elementor-editor' ), self::file_version( 'assets/editor/reset.js' ), true );
		wp_set_script_translations( 'clad-reset', 'clean-addons-for-elementor' );
	}

	/**
	 * Cache-busting version of a plugin-wide file: the plugin version, or the file time while
	 * debugging scripts.
	 *
	 * @param string $file Path from the plugin folder.
	 */
	private static function file_version( string $file ): string {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$mtime = @filemtime( CLAD_PATH . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a missing file just falls back to the version.
			if ( $mtime ) {
				return (string) $mtime;
			}
		}
		return CLAD_VERSION;
	}

	/**
	 * Cache-busting version: the plugin version, or the file time while debugging scripts.
	 *
	 * @param Module $module Module.
	 * @param string $file   Asset file name.
	 */
	public static function version( Module $module, string $file ): string {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$mtime = @filemtime( $module->dir() . 'assets/' . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a missing file just falls back to the version.
			if ( $mtime ) {
				return (string) $mtime;
			}
		}
		return CLAD_VERSION;
	}
}
