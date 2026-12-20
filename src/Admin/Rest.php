<?php
/**
 * REST routes for the settings screen.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Admin;

use CleanAddons\Registry\Registry;
use CleanAddons\Registry\Categories;

defined( 'ABSPATH' ) || exit;

/**
 * `clad/v1/modules`: list modules and switch them on or off. Administrators only; WordPress
 * checks the REST nonce for cookie-authenticated requests.
 */
final class Rest {

	const ROUTE_NAMESPACE = 'clad/v1';

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Builds the controller.
	 *
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Registry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Hooked on `rest_api_init`.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/modules',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_modules' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_modules' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'modules' => array(
							'type'                 => 'object',
							'required'             => true,
							'additionalProperties' => array( 'type' => 'boolean' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Only administrators manage modules.
	 */
	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET: themes and modules with their state.
	 */
	public function list_modules(): \WP_REST_Response {
		return rest_ensure_response( $this->payload() );
	}

	/**
	 * POST: saves on/off values, then returns the new state.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function save_modules( \WP_REST_Request $request ): \WP_REST_Response {
		$values = (array) $request->get_param( 'modules' );
		$this->registry->settings()->save( $values, array_keys( $this->registry->all() ) );
		return rest_ensure_response( $this->payload() );
	}

	/**
	 * The screen's data.
	 *
	 * @return array<string, mixed>
	 */
	private function payload(): array {
		$settings = $this->registry->settings();
		$modules  = array();
		foreach ( $this->registry->all() as $module ) {
			$modules[] = array(
				'id'          => $module->id(),
				'title'       => $module->title(),
				'description' => $module->description(),
				'category'    => $module->category(),
				'tier'        => $module->tier(),
				'demo'        => $module->demo(),
				'enabled'     => $settings->is_enabled( $module ),
			);
		}

		// The groups in their order. A module in a category we don't know still shows, in a group of its own.
		$categories = Categories::all();
		foreach ( $modules as $module ) {
			if ( ! isset( $categories[ $module['category'] ] ) ) {
				$categories[ $module['category'] ] = '' === $module['category'] ? __( 'Other', 'clean-addons-for-elementor' ) : $module['category'];
			}
		}
		return array(
			'categories' => $categories,
			'modules'    => $modules,
		);
	}
}
