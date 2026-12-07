<?php
/**
 * REST API controller for Group 2: Quản trị địa phương và bản đồ (/wp-json/phu-giao/v1/*).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Local_REST {

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		// UC 1: Thông tin xã
		register_rest_route(
			$ns,
			'/commune-info',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_Commune_Info_Repo::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						return rest_ensure_response( array( 'data' => PGD_Commune_Info_Repo::update( (array) $r->get_json_params() ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		// UC 2: Ấp/thôn
		register_rest_route(
			$ns,
			'/hamlets',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_all = filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN ) && current_user_can( 'manage_options' );
						$items       = PGD_Hamlet_Repo::get_all(
							array(
								'only_approved'   => ! $include_all,
								'approval_status' => $r->get_param( 'approval_status' ) ?: 'all',
							)
						);
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Hamlet_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/hamlets/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Hamlet_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Hamlet_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/hamlets/(?P<id>\d+)/approve',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$p   = (array) $r->get_json_params();
					$res = PGD_Hamlet_Repo::moderate( $r->get_param( 'id' ), $p['approvalStatus'] ?? 'approved', $p['reviewNote'] ?? '' );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// UC 3: Địa điểm
		register_rest_route(
			$ns,
			'/places',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$slug = sanitize_title( (string) $r->get_param( 'slug' ) );
						if ( '' !== $slug ) {
							$item = PGD_Place_Repo::get_by_slug( $slug );
							if ( ! $item ) {
								return new WP_Error( 'pgd_not_found', 'Không tìm thấy địa điểm.', array( 'status' => 404 ) );
							}
							return rest_ensure_response( array( 'data' => $item ) );
						}
						$include_all = filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN ) && current_user_can( 'manage_options' );
						$items       = PGD_Place_Repo::get_all(
							array(
								'category'        => $r->get_param( 'category' ) ?: 'all',
								'search'          => $r->get_param( 'search' ) ?: '',
								'approval_status' => $r->get_param( 'approval_status' ) ?: 'all',
								'only_public'     => ! $include_all,
							)
						);
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Place_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/places/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Place_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Place_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		// UC 4: Tọa độ
		register_rest_route(
			$ns,
			'/places/(?P<id>\d+)/coords',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$p   = (array) $r->get_json_params();
					$res = PGD_Place_Repo::update_coords( $r->get_param( 'id' ), $p['lng'] ?? 0, $p['lat'] ?? 0 );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// UC 5: Lớp bản đồ
		register_rest_route(
			$ns,
			'/map-layers',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response( array( 'data' => PGD_Map_Layer_Repo::get() ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE . ',' . WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$p      = (array) $r->get_json_params();
						$layers = $p['layers'] ?? $p;
						return rest_ensure_response( array( 'data' => PGD_Map_Layer_Repo::update( (array) $layers ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		// UC 6: Nhập dữ liệu bản đồ (GeoJSON / CSV)
		register_rest_route(
			$ns,
			'/map-import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$p               = (array) $r->get_json_params();
					$items           = $p['items'] ?? array();
					$default_approve = $p['approvalStatus'] ?? 'pending';
					$result          = PGD_Place_Repo::import_items( (array) $items, $default_approve );
					return rest_ensure_response( array( 'data' => $result ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// UC 7: Kiểm duyệt dữ liệu
		register_rest_route(
			$ns,
			'/places/(?P<id>\d+)/approve',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$p   = (array) $r->get_json_params();
					$res = PGD_Place_Repo::moderate( $r->get_param( 'id' ), $p['approvalStatus'] ?? 'approved', $p['reviewNote'] ?? '' );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// UC 8: Ban lãnh đạo xã
		register_rest_route(
			$ns,
			'/leaders',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_all = filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN ) && current_user_can( 'manage_options' );
						$items       = PGD_Leader_Repo::get_all(
							array(
								'only_active' => ! $include_all,
								'group'       => $r->get_param( 'group' ) ?: 'all',
							)
						);
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Leader_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/leaders/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Leader_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Leader_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);
	}

	public function admin_check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền thực hiện thao tác này.', array( 'status' => 403 ) );
		}
		return true;
	}
}
