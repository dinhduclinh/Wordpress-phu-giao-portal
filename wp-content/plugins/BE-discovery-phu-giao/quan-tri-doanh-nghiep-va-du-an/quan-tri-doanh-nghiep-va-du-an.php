<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Quản trị doanh nghiệp và dự án
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Quản lý doanh nghiệp, ngành nghề, vị trí bản đồ, công trình dự án và cập nhật tiến độ cho Phú Giáo Discovery.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_BIZ_VERSION', '1.3.0' );
define( 'PGD_BIZ_DB_VERSION', '1.3.0' );
define( 'PGD_BIZ_FILE', __FILE__ );
define( 'PGD_BIZ_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_BIZ_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_BIZ_DIR . 'includes/class-pgd-biz-db.php';
require_once PGD_BIZ_DIR . 'includes/class-pgd-biz-repositories.php';
require_once PGD_BIZ_DIR . 'includes/class-pgd-industrial-park-repo.php';
require_once PGD_BIZ_DIR . 'includes/class-pgd-biz-rest.php';
require_once PGD_BIZ_DIR . 'includes/class-pgd-biz-admin.php';

function pgd_biz_activate_plugin() {
	PGD_Biz_DB::install();
	PGD_Industry_Repo::seed_defaults_if_empty();
	PGD_Business_Repo::seed_defaults_if_empty();
	PGD_Industry_Repo::sync_uc_industries_v1();
	PGD_Project_Repo::seed_defaults_if_empty();
	PGD_Industrial_Park_Repo::seed_defaults_if_empty();
}
register_activation_hook( __FILE__, 'pgd_biz_activate_plugin' );

function pgd_biz_init_plugin() {
	PGD_Biz_DB::maybe_upgrade();
	PGD_Industry_Repo::seed_defaults_if_empty();
	PGD_Business_Repo::seed_defaults_if_empty();
	PGD_Industry_Repo::sync_uc_industries_v1();
	PGD_Project_Repo::seed_defaults_if_empty();
	PGD_Industrial_Park_Repo::seed_defaults_if_empty();

	$rest = new PGD_Biz_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Biz_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_biz_init_plugin' );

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
