<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Quản trị giao diện và trang chủ
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Quản trị giao diện và trang chủ Phú Giáo Discovery (Quản lý Banner, Quản lý Slogan, Thông tin tổng quan, Khối nội dung trang chủ, Menu, Liên kết, Thư viện).
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_BANNER_VERSION', '1.4.1' );
define( 'PGD_BANNER_DB_VERSION', '1.4.1' );
define( 'PGD_BANNER_FILE', __FILE__ );
define( 'PGD_BANNER_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_BANNER_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_BANNER_DIR . 'includes/class-pgd-db.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-banner-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-banner-rest.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-slogan-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-slogan-rest.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-overview-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-home-sections-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-map-hub-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-footer-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-about-us-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-highlight-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-link-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-library-repository.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-library-rest.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-ui-rest.php';
require_once PGD_BANNER_DIR . 'includes/class-pgd-admin.php';

/**
 * Plugin activation hook: create tables and seed initial data if empty.
 */
function pgd_activate_plugin() {
	PGD_DB::install();
	PGD_Banner_Repository::seed_defaults_if_empty();
	PGD_Link_Repository::seed_defaults_if_empty();
	PGD_Library_Repository::seed_defaults_if_empty();
}
register_activation_hook( __FILE__, 'pgd_activate_plugin' );

/**
 * Initialize plugin components.
 */
function pgd_init_plugin() {
	PGD_DB::maybe_upgrade();
	PGD_Link_Repository::seed_defaults_if_empty();
	PGD_Library_Repository::seed_defaults_if_empty();

	$banner_rest = new PGD_Banner_REST();
	add_action( 'rest_api_init', array( $banner_rest, 'register_routes' ) );

	$slogan_rest = new PGD_Slogan_REST();
	add_action( 'rest_api_init', array( $slogan_rest, 'register_routes' ) );

	$library_rest = new PGD_Library_REST();
	add_action( 'rest_api_init', array( $library_rest, 'register_routes' ) );

	$ui_rest = new PGD_UI_REST();
	add_action( 'rest_api_init', array( $ui_rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_init_plugin' );

/**
 * Enable CORS for Next.js frontend consuming phu-giao/v1 REST endpoints.
 */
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

/**
 * Redirect public frontend root to wp-login.php (when logged out) or wp-admin (when logged in).
 */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( admin_url() ) );
			exit;
		}
		if ( is_front_page() || is_home() ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}
);

add_action(
	'login_enqueue_scripts',
	function () {
		echo '<style>#backtoblog{display:none!important;}</style>';
	}
);
