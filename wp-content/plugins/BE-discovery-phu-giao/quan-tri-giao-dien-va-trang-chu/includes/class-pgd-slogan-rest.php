<?php
/**
 * REST API endpoints for Slogan management (/wp-json/phu-giao/v1/slogan).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Slogan_REST {

	/**
	 * Register REST routes under phu-giao/v1.
	 */
	public function register_routes() {
		register_rest_route(
			PGD_REST_NAMESPACE,
			'/slogan',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_slogan' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_slogan' ),
					'permission_callback' => array( $this, 'admin_permission_check' ),
				),
			)
		);
	}

	/**
	 * Admin permission check.
	 */
	public function admin_permission_check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'pgd_forbidden',
				__( 'Bạn không có quyền cập nhật slogan.', 'be-discovery-phu-giao' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * GET /slogan
	 */
	public function get_slogan() {
		return rest_ensure_response(
			array(
				'data' => PGD_Slogan_Repository::get(),
			)
		);
	}

	/**
	 * POST/PUT/PATCH /slogan
	 */
	public function update_slogan( WP_REST_Request $request ) {
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = $request->get_body_params();
		}

		$updated = PGD_Slogan_Repository::update( (array) $payload );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		return rest_ensure_response(
			array(
				'data' => $updated,
			)
		);
	}
}
