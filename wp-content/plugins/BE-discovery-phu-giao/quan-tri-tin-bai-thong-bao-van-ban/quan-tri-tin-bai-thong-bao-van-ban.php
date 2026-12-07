<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Quản trị tin bài, thông báo, văn bản
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Biên tập tin bài, quản lý thông báo hành chính/tin khẩn, quy trình kiểm duyệt, lập lịch xuất bản và lịch sử chỉnh sửa cho Phú Giáo Discovery.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_CONTENT_VERSION', '1.3.1' );
define( 'PGD_CONTENT_DB_VERSION', '1.3.0' );
define( 'PGD_CONTENT_FILE', __FILE__ );
define( 'PGD_CONTENT_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_CONTENT_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_CONTENT_DIR . 'includes/class-pgd-content-db.php';
require_once PGD_CONTENT_DIR . 'includes/class-pgd-content-repositories.php';
require_once PGD_CONTENT_DIR . 'includes/class-pgd-content-rest.php';
require_once PGD_CONTENT_DIR . 'includes/class-pgd-content-admin.php';

function pgd_content_activate_plugin() {
	PGD_Content_DB::install();
	PGD_Article_Repo::seed_defaults_if_empty();
}
register_activation_hook( __FILE__, 'pgd_content_activate_plugin' );

function pgd_content_init_plugin() {
	PGD_Content_DB::maybe_upgrade();
	PGD_Article_Repo::seed_defaults_if_empty();
	PGD_Article_Repo::sync_uc_categories_v1();

	$rest = new PGD_Content_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Content_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_content_init_plugin' );

if ( ! function_exists( 'pgd_rest_cors_headers' ) ) {
	function pgd_rest_cors_headers() {
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
		header( 'Access-Control-Allow-Headers: Content-Type, Authorization, X-WP-Nonce' );
	}
	add_action( 'rest_api_init', function () {
		remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );
		add_filter( 'rest_pre_serve_request', function ( $value ) {
			pgd_rest_cors_headers();
			return $value;
		} );
	}, 15 );
}
