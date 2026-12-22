<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Quản trị người dùng và hệ thống
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Quản lý tài khoản cán bộ, phân quyền chức năng (5 vai trò), phân quyền dữ liệu, cấu hình hệ thống (Logo, tên xã, liên hệ, email, SEO), nhật ký thao tác, sao lưu/phục hồi dữ liệu và bảo mật.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_SYS_VERSION', '1.0.0' );
define( 'PGD_SYS_DB_VERSION', '1.0.0' );
define( 'PGD_SYS_FILE', __FILE__ );
define( 'PGD_SYS_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_SYS_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_SYS_DIR . 'includes/class-pgd-sys-db.php';
require_once PGD_SYS_DIR . 'includes/class-pgd-sys-repo.php';
require_once PGD_SYS_DIR . 'includes/class-pgd-sys-hooks.php';
require_once PGD_SYS_DIR . 'includes/class-pgd-sys-rest.php';
require_once PGD_SYS_DIR . 'includes/class-pgd-sys-admin.php';

function pgd_sys_activate_plugin() {
	PGD_Sys_DB::install();
	PGD_Sys_Repo::ensure_roles_registered();
}
register_activation_hook( __FILE__, 'pgd_sys_activate_plugin' );

function pgd_sys_init_plugin() {
	PGD_Sys_DB::maybe_upgrade();
	PGD_Sys_Repo::ensure_roles_registered();

	PGD_Sys_Hooks::init();

	$rest = new PGD_Sys_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Sys_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_sys_init_plugin', 25 );

add_action( 'login_init', function () {
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : 'login';
	if ( in_array( $action, array( 'logout', 'lostpassword', 'rp', 'resetpass' ), true ) ) {
		return;
	}
	$host   = $_SERVER['HTTP_HOST'] ?? '';
	$base   = ( false !== strpos( $host, 'wplocal.local' ) ) ? 'http://localhost:3000/dang-nhap' : '/dang-nhap';
	$target = ! empty( $_GET['loggedout'] ) ? add_query_arg( 'loggedout', '1', $base ) : $base;
	wp_redirect( $target );
	exit;
} );

add_action( 'init', function () {
	if ( empty( $_GET['pgd_sso'] ) ) {
		return;
	}
	$token = sanitize_text_field( wp_unslash( $_GET['pgd_sso'] ) );
	$uid   = (int) get_transient( 'pgd_sso_' . $token );
	if ( $uid > 0 ) {
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true );
		wp_safe_redirect( remove_query_arg( 'pgd_sso' ) );
		exit;
	}
}, 1 );
