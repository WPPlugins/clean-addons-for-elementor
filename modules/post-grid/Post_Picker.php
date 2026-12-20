<?php
/**
 * A post picker for the panel: Elementor's own select2, searching published posts and pages as you
 * type, so any of them can be chosen however many there are.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\PostGrid;

use CleanAddons\Assets;
use CleanAddons\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Saves a list of post ids, as a multiple select2 does. Its view (post-picker.js) asks
 * `clad/v1/posts/choices` for what matches the words typed, and for the titles of those already
 * chosen when the panel opens. Its code loads in Elementor's editor only.
 */
final class Post_Picker extends \Elementor\Control_Select2 {

	const TYPE = 'clad-post-picker';

	/**
	 * Control type.
	 *
	 * @return string
	 */
	public function get_type() {
		return self::TYPE;
	}

	/**
	 * Several posts, on their own line.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_default_settings() {
		return array_merge(
			parent::get_default_settings(),
			array(
				'multiple'    => true,
				'label_block' => true,
				'options'     => array(),
			)
		);
	}

	/**
	 * Loads the view. Elementor calls this in its editor only.
	 *
	 * @return void
	 */
	public function enqueue() {
		$plugin = Plugin::instance();
		$module = $plugin ? $plugin->registry()->get( 'post-grid' ) : null;
		if ( ! $module ) {
			return;
		}
		wp_enqueue_script( 'clad-post-picker', $module->url() . 'assets/post-picker.js', array( 'jquery', 'elementor-editor' ), Assets::version( $module, 'post-picker.js' ), true );
		wp_localize_script(
			'clad-post-picker',
			'cladPostPicker',
			array(
				'rest'  => rest_url( Post_Choices::ROUTE_NAMESPACE . Post_Choices::ROUTE ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'search'  => __( 'Type to search posts and pages', 'clean-addons-for-elementor' ),
					'loading' => __( 'Loading…', 'clean-addons-for-elementor' ),
					/* translators: %s: a post's number (id). */
					'gone'    => __( 'Post %s, no longer published', 'clean-addons-for-elementor' ),
				),
			)
		);
	}
}
