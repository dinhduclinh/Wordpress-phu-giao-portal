<?php
/**
 * REST API endpoints for Banner management (/wp-json/phu-giao/v1/banners).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Banner_REST {

	/**
	 * Register REST routes under phu-giao/v1.
	 */
	public function register_routes() {
		$namespace = PGD_REST_NAMESPACE;

		register_rest_route(
			$namespace,
			'/banners',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'admin_permission_check' ),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/banners/reorder',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'reorder_items' ),
				'permission_callback' => array( $this, 'admin_permission_check' ),
			)
		);

		register_rest_route(
			$namespace,
			'/banners/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'admin_permission_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'admin_permission_check' ),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/banners/(?P<id>\d+)/toggle',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'toggle_item' ),
				'permission_callback' => array( $this, 'admin_permission_check' ),
			)
		);
	}

	/**
	 * Permission check for admin-only mutations.
	 */
	public function admin_permission_check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'pgd_forbidden',
				__( 'Bạn không có quyền quản trị banner.', 'be-discovery-phu-giao' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * GET /banners
	 */
	public function get_items( WP_REST_Request $request ) {
		$position         = $request->get_param( 'position' );
		$include_inactive = filter_var( $request->get_param( 'include_inactive' ), FILTER_VALIDATE_BOOLEAN );

		// Only admins may view inactive/scheduled/expired banners.
		$only_visible = ! ( $include_inactive && current_user_can( 'manage_options' ) );

		$items = PGD_Banner_Repository::get_all(
			array(
				'position'     => $position ?: 'all',
				'only_visible' => $only_visible,
			)
		);

		return rest_ensure_response(
			array(
				'data'  => $items,
				'total' => count( $items ),
			)
		);
	}

	/**
	 * GET /banners/{id}
	 */
	public function get_item( WP_REST_Request $request ) {
		$id   = absint( $request->get_param( 'id' ) );
		$item = PGD_Banner_Repository::get_by_id( $id );

		if ( ! $item ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy banner.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}

		if ( 'active' !== $item['scheduleStatus'] && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Banner hiện không khả dụng.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array( 'data' => $item ) );
	}

	/**
	 * POST /banners
	 */
	public function create_item( WP_REST_Request $request ) {
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = $request->get_body_params();
		}

		$created = PGD_Banner_Repository::create( (array) $payload );
		if ( is_wp_error( $created ) ) {
			return $created;
		}

		return new WP_REST_Response( array( 'data' => $created ), 201 );
	}

	/**
	 * PUT/PATCH /banners/{id}
	 */
	public function update_item( WP_REST_Request $request ) {
		$id      = absint( $request->get_param( 'id' ) );
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = $request->get_body_params();
		}

		$updated = PGD_Banner_Repository::update( $id, (array) $payload );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		return rest_ensure_response( array( 'data' => $updated ) );
	}

	/**
	 * DELETE /banners/{id}
	 */
	public function delete_item( WP_REST_Request $request ) {
		$id      = absint( $request->get_param( 'id' ) );
		$deleted = PGD_Banner_Repository::delete( $id );
		if ( is_wp_error( $deleted ) ) {
			return $deleted;
		}

		return rest_ensure_response(
			array(
				'data' => array(
					'deleted' => true,
					'id'      => $id,
				),
			)
		);
	}

	/**
	 * POST /banners/reorder
	 */
	public function reorder_items( WP_REST_Request $request ) {
		$payload = $request->get_json_params();
		$ids     = $payload['ids'] ?? array();

		if ( ! is_array( $ids ) || empty( $ids ) ) {
			return new WP_Error( 'pgd_invalid_ids', __( 'Danh sách ID sắp xếp không hợp lệ.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}

		$items = PGD_Banner_Repository::reorder( $ids );
		return rest_ensure_response( array( 'data' => $items ) );
	}

	/**
	 * PATCH /banners/{id}/toggle
	 */
	public function toggle_item( WP_REST_Request $request ) {
		$id        = absint( $request->get_param( 'id' ) );
		$payload   = $request->get_json_params();
		$is_active = filter_var( $payload['isActive'] ?? $payload['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN );

		$updated = PGD_Banner_Repository::toggle_active( $id, $is_active );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		return rest_ensure_response( array( 'data' => $updated ) );
	}
}
