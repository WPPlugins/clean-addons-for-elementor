<?php
/**
 * The post grid's paging, outside Elementor (decisions.md, 2026-11-17):
 *
 * - a grid with links on a single post or page answers at WordPress's own `/page/2/`, which
 *   WordPress would otherwise send back to the post;
 * - the addresses a linkless grid's script fetches its pages from are never linked, and search
 *   engines are told not to index them if they come across one.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\PostGrid;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the two hooks.
 */
class Paging {

	/**
	 * Hooked by the registry on `init`, while the post grid is enabled.
	 */
	public function register_hooks(): void {
		add_filter( 'redirect_canonical', array( $this, 'keep_page' ) );
		add_action( 'send_headers', array( $this, 'noindex' ) );
	}

	/**
	 * Keeps `/page/2/` on a single post or page whose Elementor content has a grid with links.
	 *
	 * @param mixed $redirect Where WordPress would send the visitor, or false.
	 * @return mixed
	 */
	public function keep_page( $redirect ) {
		if ( ! is_singular() || Widget::wp_page() < 2 ) {
			return $redirect;
		}
		$id       = (int) get_queried_object_id();
		$document = $id > 0 ? \Elementor\Plugin::$instance->documents->get( $id ) : null;
		if ( $document instanceof \Elementor\Core\Base\Document && $document->is_built_with_elementor() && Widget::linked_in( (array) $document->get_elements_data() ) ) {
			return false;
		}
		return $redirect;
	}

	/**
	 * Not to be indexed: a page asked for by a linkless grid's script.
	 */
	public function noindex(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the keys' names are read.
		foreach ( array_keys( $_GET ) as $key ) {
			if ( 1 === preg_match( '/^clad-page-[a-z0-9]+$/', (string) $key ) && ! headers_sent() ) {
				header( 'X-Robots-Tag: noindex' );
				return;
			}
		}
	}
}
