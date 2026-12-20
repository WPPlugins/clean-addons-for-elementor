<?php
/**
 * The post picker's REST route.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\PostGrid;

use CleanAddons\Admin\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * `GET clad/v1/posts/choices` lists published posts and pages for the post picker: those whose
 * title matches `search`, a page of them at a time, or the ones named in `include` (to show the
 * titles of posts already chosen). Only for people who can edit posts; WordPress checks the REST
 * nonce. It reads what is public anyway: titles of published posts.
 */
final class Post_Choices {

	const ROUTE_NAMESPACE = Rest::ROUTE_NAMESPACE;
	const ROUTE           = '/posts/choices';
	const PER_PAGE        = 20;
	const MAX_INCLUDE     = Widget::MAX_COUNT;

	/**
	 * Hooked on `rest_api_init` through the registry.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'choices' ),
				'permission_callback' => array( $this, 'can_choose' ),
				'args'                => array(
					'search'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'include' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'page'    => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
						'maximum' => 1000,
					),
				),
			)
		);
	}

	/**
	 * Anyone who can edit posts can use the picker.
	 */
	public function can_choose(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * The matching posts, as select2 reads them.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function choices( \WP_REST_Request $request ): \WP_REST_Response {
		$include = self::ids( (string) $request->get_param( 'include' ) );
		$args    = array(
			'post_type'           => array( 'post', 'page' ),
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => array() !== $include,
		);
		if ( array() !== $include ) {
			$args['post__in']       = $include;
			$args['orderby']        = 'post__in';
			$args['posts_per_page'] = count( $include );
		} else {
			$args['s']              = (string) $request->get_param( 'search' );
			$args['orderby']        = '' !== $args['s'] ? 'relevance' : 'date';
			$args['posts_per_page'] = self::PER_PAGE;
			$args['paged']          = max( 1, (int) $request->get_param( 'page' ) );
		}
		$query = new \WP_Query( $args );
		return new \WP_REST_Response(
			array(
				'results' => self::results( is_array( $query->posts ) ? $query->posts : array() ),
				'more'    => array() === $include && (int) $query->max_num_pages > (int) $args['paged'],
			)
		);
	}

	/**
	 * Each post as `{ id, text }`: its title, and "(page)" after a page's.
	 *
	 * @param array<int, mixed> $posts Posts.
	 * @return list<array{id: string, text: string}>
	 */
	public static function results( array $posts ): array {
		$results = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ) );
			$title = '' !== $title ? $title : __( '(no title)', 'clean-addons-for-elementor' );
			if ( 'page' === $post->post_type ) {
				/* translators: %s: a page's title. */
				$title = sprintf( __( '%s (page)', 'clean-addons-for-elementor' ), $title );
			}
			$results[] = array(
				'id'   => (string) $post->ID,
				'text' => $title,
			);
		}
		return $results;
	}

	/**
	 * Post ids from a comma-separated list, positive and at most MAX_INCLUDE.
	 *
	 * @param string $text The list.
	 * @return list<int>
	 */
	public static function ids( string $text ): array {
		$ids = array();
		foreach ( explode( ',', $text ) as $part ) {
			$part = trim( $part );
			if ( ctype_digit( $part ) && (int) $part > 0 ) {
				$ids[] = (int) $part;
			}
		}
		$ids = array_values( array_unique( $ids ) );
		return array_slice( $ids, 0, self::MAX_INCLUDE );
	}
}
