<?php
/**
 * Unified REST API controller for UC 3, UC 4, UC 6:
 * /overview, /home-sections, /links
 */

defined( 'ABSPATH' ) || exit;

class PGD_UI_REST {

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		// UC 3: Thông tin tổng quan
		register_rest_route(
			$ns,
			'/overview',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_Overview_Repository::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$res = PGD_Overview_Repository::update( (array) $request->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		// UC 4: Khối nội dung trang chủ
		register_rest_route(
			$ns,
			'/home-sections',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_Home_Sections_Repository::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$body     = (array) $request->get_json_params();
						$sections = $body['sections'] ?? $body;
						return rest_ensure_response( array( 'data' => PGD_Home_Sections_Repository::update( (array) $sections ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		// UC 6: Quản lý liên kết
		register_rest_route(
			$ns,
			'/links',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$include_inactive = filter_var( $request->get_param( 'include_inactive' ), FILTER_VALIDATE_BOOLEAN );
						$only_active      = ! ( $include_inactive && current_user_can( 'manage_options' ) );
						$items            = PGD_Link_Repository::get_all(
							array(
								'group'       => $request->get_param( 'group' ) ?: 'all',
								'only_active' => $only_active,
							)
						);
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$res = PGD_Link_Repository::create( (array) $request->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/links/reorder',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $request ) {
					$ids = ( $request->get_json_params() )['ids'] ?? array();
					return rest_ensure_response( array( 'data' => PGD_Link_Repository::reorder( (array) $ids ) ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/links/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$res = PGD_Link_Repository::update( $request->get_param( 'id' ), (array) $request->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						PGD_Link_Repository::delete( $request->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);
	}

	public function admin_check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'pgd_forbidden', __( 'Bạn không có quyền thực hiện thao tác này.', 'be-discovery-phu-giao' ), array( 'status' => 403 ) );
		}
		return true;
	}
}
