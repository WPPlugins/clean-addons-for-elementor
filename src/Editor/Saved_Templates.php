<?php
/**
 * The site's saved Elementor templates, shown inside a widget's items.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Editor;

defined( 'ABSPATH' ) || exit;

/**
 * Widgets whose items can hold a saved template (the accordion's items, the tabs' panels) list
 * the templates in their panel and render them through Elementor.
 */
final class Saved_Templates {

	/**
	 * Templates being rendered, innermost last, so a template that holds a widget showing itself
	 * can't render forever. Shared by every widget, so one widget's template holding the other
	 * widget, which shows the first template again, stops too.
	 *
	 * @var int[]
	 */
	private static $rendering = array();

	/**
	 * A saved template's content, rendered by Elementor, or '' when it isn't a published template
	 * or is already being rendered.
	 *
	 * @param int $template Template post id.
	 */
	public static function html( int $template ): string {
		if ( $template <= 0 || in_array( $template, self::$rendering, true ) || 'elementor_library' !== get_post_type( $template ) || 'publish' !== get_post_status( $template ) ) {
			return '';
		}
		self::$rendering[] = $template;
		try {
			$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template, true );
		} finally {
			array_pop( self::$rendering );
		}
		return $html;
	}

	/**
	 * The site's saved templates for the panel's list, newest first. Only built in the admin (where
	 * the editor asks for controls), so the front end runs no query for it.
	 *
	 * @return array<int|string, string> Ids become integer keys in PHP.
	 */
	public static function options(): array {
		$options = array( '' => __( 'Choose a template', 'clean-addons-for-elementor' ) );
		if ( ! is_admin() ) {
			return $options;
		}
		$posts = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post ) {
			$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'clean-addons-for-elementor' );
			/* translators: 1: a template's title, 2: its id. */
			$options[ (string) $post->ID ] = sprintf( __( '%1$s (#%2$d)', 'clean-addons-for-elementor' ), $title, $post->ID );
		}
		return $options;
	}
}
