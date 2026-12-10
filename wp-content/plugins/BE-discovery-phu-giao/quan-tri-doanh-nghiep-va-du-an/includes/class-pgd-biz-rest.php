<?php
/**
 * REST API controller for Group 3: Quản trị doanh nghiệp và dự án (/wp-json/phu-giao/v1/*).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Biz_REST {

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		// UC 2: Ngành nghề
		register_rest_route(
			$ns,
			'/industries',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_all = filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN ) && current_user_can( 'manage_options' );
						return rest_ensure_response( array( 'data' => PGD_Industry_Repo::get_all( ! $include_all ) ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Industry_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/industries/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Industry_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Industry_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		// UC 1 & 3: Doanh nghiệp & Vị trí
		register_rest_route(
			$ns,
			'/businesses',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_inactive = (
							filter_var( $r->get_param( 'include_inactive' ), FILTER_VALIDATE_BOOLEAN ) ||
							filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN )
						) && current_user_can( 'manage_options' );
						$items            = PGD_Business_Repo::get_all(
							array(
								'slug'        => $r->get_param( 'slug' ) ?: '',
								'industry_id' => $r->get_param( 'industry_id' ),
								'search'      => $r->get_param( 'search' ) ?: '',
								'only_active' => ! $include_inactive,
							)
						);
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Business_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/businesses/by-slug/(?P<slug>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$include_inactive = (
						filter_var( $r->get_param( 'include_inactive' ), FILTER_VALIDATE_BOOLEAN ) ||
						filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN )
					) && current_user_can( 'manage_options' );
					$item             = PGD_Business_Repo::get_by_slug( $r->get_param( 'slug' ), ! $include_inactive );
					if ( ! $item ) {
						return new WP_Error( 'pgd_not_found', 'Không tìm thấy hồ sơ doanh nghiệp.', array( 'status' => 404 ) );
					}
					return rest_ensure_response( array( 'data' => $item ) );
				},
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$ns,
			'/businesses/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Business_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Business_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/businesses/(?P<id>\d+)/coords',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$p   = (array) $r->get_json_params();
					$res = PGD_Business_Repo::update_location( $r->get_param( 'id' ), $p['lng'] ?? 0, $p['lat'] ?? 0, $p['address'] ?? null );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// UC 4 & 5: Công trình, dự án & Tiến độ
		register_rest_route(
			$ns,
			'/projects',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$items = PGD_Project_Repo::get_all( array( 'status' => $r->get_param( 'status' ) ?: 'all' ) );
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Project_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/projects/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Project_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Project_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/projects/(?P<id>\d+)/progress',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$res = PGD_Project_Repo::update_progress( $r->get_param( 'id' ), (array) $r->get_json_params() );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);

		// Khu công nghiệp & Công ty trong Khu công nghiệp
		register_rest_route(
			$ns,
			'/industrial-parks',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_all = filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN ) && current_user_can( 'manage_options' );
						return rest_ensure_response( array( 'data' => PGD_Industrial_Park_Repo::get_all( ! $include_all ) ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Industrial_Park_Repo::create( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/industrial-parks/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$item = PGD_Industrial_Park_Repo::get_by_id( $r->get_param( 'id' ) );
						return $item ? rest_ensure_response( array( 'data' => $item ) ) : new WP_Error( 'pgd_not_found', 'Không tìm thấy khu công nghiệp.', array( 'status' => 404 ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Industrial_Park_Repo::update( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Industrial_Park_Repo::delete( $r->get_param( 'id' ) );
						return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/industrial-park-companies',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_all = filter_var( $r->get_param( 'include_all' ), FILTER_VALIDATE_BOOLEAN ) && current_user_can( 'manage_options' );
						$park_id     = absint( $r->get_param( 'park_id' ) );
						return rest_ensure_response( array( 'data' => PGD_Industrial_Park_Repo::get_companies( $park_id, ! $include_all ) ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Industrial_Park_Repo::create_company( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : new WP_REST_Response( array( 'data' => $res ), 201 );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/industrial-park-companies/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Industrial_Park_Repo::update_company( $r->get_param( 'id' ), (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'admin_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Industrial_Park_Repo::delete_company( $r->get_param( 'id' ) );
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
