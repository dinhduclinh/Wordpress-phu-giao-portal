<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Quản trị địa phương và bản đồ
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Quản trị thông tin xã, ấp/thôn, địa điểm, tọa độ, lớp bản đồ, nhập dữ liệu GeoJSON/CSV và kiểm duyệt dữ liệu trước công khai.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_LOCAL_VERSION', '1.3.0' );
define( 'PGD_LOCAL_DB_VERSION', '1.2.0' );
define( 'PGD_LOCAL_FILE', __FILE__ );
define( 'PGD_LOCAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_LOCAL_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_LOCAL_DIR . 'includes/class-pgd-local-db.php';
require_once PGD_LOCAL_DIR . 'includes/class-pgd-local-repositories.php';
require_once PGD_LOCAL_DIR . 'includes/class-pgd-local-rest.php';
require_once PGD_LOCAL_DIR . 'includes/class-pgd-local-admin.php';

function pgd_local_activate_plugin() {
	PGD_Local_DB::install();
	PGD_Hamlet_Repo::seed_defaults_if_empty();
	PGD_Place_Repo::seed_defaults_if_empty();
	PGD_Place_Repo::sync_school_medical_v1();
	PGD_Leader_Repo::seed_defaults_if_empty();
}
register_activation_hook( __FILE__, 'pgd_local_activate_plugin' );

function pgd_local_init_plugin() {
	PGD_Local_DB::maybe_upgrade();
	PGD_Hamlet_Repo::seed_defaults_if_empty();
	PGD_Place_Repo::seed_defaults_if_empty();
	PGD_Place_Repo::sync_school_medical_v1();
	PGD_Leader_Repo::seed_defaults_if_empty();

	$rest = new PGD_Local_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Local_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_local_init_plugin' );

if ( ! function_exists( 'pgd_rest_cors_headers' ) ) {
	function pgd_rest_cors_headers() {
		add_filter(
			'rest_pre_serve_request',
			function ( $served, $result, $request ) {
				$route = $request->get_route();
				if ( strpos( $route, '/' . PGD_REST_NAMESPACE ) === 0 ) {
					header( 'Access-Control-Allow-Origin: *' );
					header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
					header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
				}
				return $served;
			},
			10,
			3
		);
	}
	add_action( 'rest_api_init', 'pgd_rest_cors_headers', 15 );
}
