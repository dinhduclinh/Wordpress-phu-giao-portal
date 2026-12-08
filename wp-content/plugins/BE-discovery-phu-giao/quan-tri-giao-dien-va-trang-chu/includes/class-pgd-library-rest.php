<?php
/**
 * REST API endpoints for UC II.1.7 (Quản lý thư viện) & UC I.1.8 (Hình ảnh địa phương).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Library_REST {

	public function register_routes() {
		register_rest_route(
			PGD_REST_NAMESPACE,
			'/library',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_items' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'check_admin' ),
				),
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/library/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'PUT, PATCH',
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'check_admin' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'check_admin' ),
				),
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/library/(?P<id>\d+)/toggle',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'toggle_item' ),
				'permission_callback' => array( $this, 'check_admin' ),
			)
		);
	}

	public function check_admin() {
		return current_user_can( 'pgd_cap_ui_manage' ) || current_user_can( 'manage_options' );
	}

	public function list_items( WP_REST_Request $req ) {
		$include_inactive = ! empty( $req->get_param( 'include_inactive' ) ) && ( current_user_can( 'pgd_cap_ui_manage' ) || current_user_can( 'manage_options' ) );
		$items            = PGD_Library_Repository::get_all(
			array(
				'include_inactive' => $include_inactive,
				'media_type'       => $req->get_param( 'media_type' ),
				'category'         => $req->get_param( 'category' ),
				'area'             => $req->get_param( 'area' ),
				'search'           => $req->get_param( 'search' ),
			)
		);

		return new WP_REST_Response( array( 'data' => $items ), 200 );
	}

	public function get_item( WP_REST_Request $req ) {
		$item = PGD_Library_Repository::get_by_id( (int) $req['id'] );
		if ( ! $item ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy mục thư viện.', array( 'status' => 404 ) );
		}
		return new WP_REST_Response( array( 'data' => $item ), 200 );
	}

	public function create_item( WP_REST_Request $req ) {
		$data = $req->get_json_params();
		if ( ! is_array( $data ) ) {
			$data = $req->get_params();
		}
		$created = PGD_Library_Repository::create( $data );
		if ( is_wp_error( $created ) ) {
			return $created;
		}
		return new WP_REST_Response( array( 'data' => $created ), 201 );
	}

	public function update_item( WP_REST_Request $req ) {
		$data = $req->get_json_params();
		if ( ! is_array( $data ) ) {
			$data = $req->get_params();
		}
		$updated = PGD_Library_Repository::update( (int) $req['id'], $data );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		return new WP_REST_Response( array( 'data' => $updated ), 200 );
	}

	public function delete_item( WP_REST_Request $req ) {
		$res = PGD_Library_Repository::delete( (int) $req['id'] );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return new WP_REST_Response( array( 'data' => array( 'deleted' => true ) ), 200 );
	}

	public function toggle_item( WP_REST_Request $req ) {
		$data      = $req->get_json_params();
		$is_active = isset( $data['isActive'] ) ? (bool) $data['isActive'] : true;
		$updated   = PGD_Library_Repository::toggle( (int) $req['id'], $is_active );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		return new WP_REST_Response( array( 'data' => $updated ), 200 );
	}
}
