<?php
/**
 * The URL import's REST route (spec §7).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Table;

use CleanAddons\Admin\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * `POST clad/v1/table/import` fetches a CSV or JSON address an editor typed and returns its rows.
 * WordPress checks the REST nonce for cookie-authenticated requests. Nothing is stored: no address,
 * no cache. This is the only request the free plugin ever makes, and only when an editor asks.
 */
final class Import {

	const MAX_BYTES = 2 * MB_IN_BYTES;
	const TIMEOUT   = 10;

	/**
	 * Content types accepted. Spreadsheet exports are often labelled as plain text or as Excel.
	 */
	const TYPES = array( 'text/csv', 'application/csv', 'text/plain', 'text/tab-separated-values', 'application/vnd.ms-excel', 'application/json', 'text/json' );

	/**
	 * Hooked on `rest_api_init` through the registry.
	 */
	public function register_routes(): void {
		register_rest_route(
			Rest::ROUTE_NAMESPACE,
			'/table/import',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import' ),
				'permission_callback' => array( $this, 'can_import' ),
				'args'                => array(
					'url' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);
	}

	/**
	 * Anyone who can edit posts can use the editor's import.
	 */
	public function can_import(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Fetches and parses.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import( \WP_REST_Request $request ) {
		$url    = (string) $request->get_param( 'url' );
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return self::error( 'clad_import_url', __( 'Enter an address that starts with http:// or https://.', 'clean-addons-for-elementor' ) );
		}

		// Blocks private and local addresses, also after a redirect.
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => self::TIMEOUT,
				'redirection'         => 3,
				'limit_response_size' => self::MAX_BYTES + 1,
				'headers'             => array( 'Accept' => 'text/csv, application/json, text/plain;q=0.8' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::error( 'clad_import_fetch', __( 'This address could not be reached. It must be public, on the usual web ports.', 'clean-addons-for-elementor' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return self::error( 'clad_import_status', sprintf( __( 'This address answered with an error (%d).', 'clean-addons-for-elementor' ), $code ) );
		}

		$header = wp_remote_retrieve_header( $response, 'content-type' );
		$header = is_array( $header ) ? (string) reset( $header ) : $header;
		$type   = strtolower( trim( explode( ';', $header )[0] ) );
		if ( ! in_array( $type, self::TYPES, true ) ) {
			return self::error( 'clad_import_type', __( 'This address doesn\'t return CSV or JSON. For a Google Sheet, use File > Share > Publish to web, and choose CSV.', 'clean-addons-for-elementor' ) );
		}

		$body = (string) wp_remote_retrieve_body( $response );
		if ( strlen( $body ) > self::MAX_BYTES ) {
			return self::error( 'clad_import_size', __( 'This file is larger than 2 MB.', 'clean-addons-for-elementor' ) );
		}

		$parsed = Parser::parse( self::utf8( $body ) );
		if ( null === $parsed ) {
			return self::error( 'clad_import_parse', __( 'No rows could be read from this address.', 'clean-addons-for-elementor' ) );
		}
		return rest_ensure_response( $parsed );
	}

	/**
	 * Text as UTF-8. Spreadsheets on Windows often save in Windows-1252.
	 *
	 * @param string $text Fetched text.
	 */
	private static function utf8( string $text ): string {
		if ( preg_match( '//u', $text ) ) {
			return $text;
		}
		if ( function_exists( 'mb_convert_encoding' ) ) {
			return (string) mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
		}
		return wp_check_invalid_utf8( $text, true );
	}

	/**
	 * An error the editor shows as it is.
	 *
	 * @param string $code    Error code.
	 * @param string $message Translated message.
	 */
	private static function error( string $code, string $message ): \WP_Error {
		return new \WP_Error( $code, $message, array( 'status' => 400 ) );
	}
}
