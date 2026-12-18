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

		// UC I.1.4: Thông tin nổi bật (Chỉ tiêu, Thành tựu, Hoạt động tiêu biểu)
		register_rest_route(
			$ns,
			'/highlights',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$include_inactive = filter_var( $request->get_param( 'include_inactive' ), FILTER_VALIDATE_BOOLEAN );
						$only_active      = ! ( $include_inactive && current_user_can( 'manage_options' ) );
						$items            = PGD_Highlight_Repository::get_all(
							array(
								'category'    => $request->get_param( 'category' ) ?: ( $request->get_param( 'type' ) ?: 'all' ),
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
						$res = PGD_Highlight_Repository::create( (array) $request->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => 'PUT, PATCH',
					'callback'            => function ( WP_REST_Request $request ) {
						$body = (array) $request->get_json_params();
						$id   = absint( $request->get_param( 'id' ) ?: ( $body['id'] ?? 0 ) );
						if ( ! $id ) {
							return new WP_Error( 'pgd_missing_id', __( 'Thiếu ID mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
						}
						$res = PGD_Highlight_Repository::update( $id, $body );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$body = (array) $request->get_json_params();
						$id   = absint( $request->get_param( 'id' ) ?: ( $body['id'] ?? 0 ) );
						if ( ! $id ) {
							return new WP_Error( 'pgd_missing_id', __( 'Thiếu ID mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
						}
						$res = PGD_Highlight_Repository::delete( $id );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => array( 'deleted' => true, 'id' => $id ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/highlights/reorder',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $request ) {
					$ids = ( $request->get_json_params() )['ids'] ?? array();
					return rest_ensure_response( array( 'data' => PGD_Highlight_Repository::reorder( (array) $ids ) ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/highlights/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$item = PGD_Highlight_Repository::get_by_id( $request->get_param( 'id' ) );
						if ( ! $item || ( empty( $item['isActive'] ) && ! current_user_can( 'manage_options' ) ) ) {
							return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
						}
						return rest_ensure_response( array( 'data' => $item ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$res = PGD_Highlight_Repository::update( $request->get_param( 'id' ), (array) $request->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$id  = absint( $request->get_param( 'id' ) );
						$res = PGD_Highlight_Repository::delete( $id );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => array( 'deleted' => true, 'id' => $id ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);
		// Bản đồ số 360° (Map Hub: Ảnh nền, Phụ đề, Danh sách thẻ & link)
		register_rest_route(
			$ns,
			'/map-hub',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_Map_Hub_Repository::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$body = (array) $request->get_json_params();
						return rest_ensure_response( array( 'data' => PGD_Map_Hub_Repository::update( $body ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/map-hub/reset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function () {
					return rest_ensure_response( array( 'data' => PGD_Map_Hub_Repository::reset_defaults() ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// Quản lý Chân trang (Footer)
		register_rest_route(
			$ns,
			'/footer',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_Footer_Repository::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$body = (array) $request->get_json_params();
						return rest_ensure_response( array( 'data' => PGD_Footer_Repository::update( $body ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/footer/reset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function () {
					return rest_ensure_response( array( 'data' => PGD_Footer_Repository::reset_defaults() ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// Quản lý Trang Về chúng tôi
		register_rest_route(
			$ns,
			'/about-us',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_About_Us_Repository::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $request ) {
						$body = (array) $request->get_json_params();
						return rest_ensure_response( array( 'data' => PGD_About_Us_Repository::update( $body ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/about-us/reset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function () {
					return rest_ensure_response( array( 'data' => PGD_About_Us_Repository::reset_defaults() ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);
	}

	public function admin_check() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'pgd_cap_ui_manage' ) ) {
			return new WP_Error( 'pgd_forbidden', __( 'Bạn không có quyền thực hiện thao tác này.', 'be-discovery-phu-giao' ), array( 'status' => 403 ) );
		}
		return true;
	}
}
