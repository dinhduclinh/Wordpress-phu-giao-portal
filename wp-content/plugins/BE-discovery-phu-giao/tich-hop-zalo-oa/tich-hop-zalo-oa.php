<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Tích hợp Zalo OA
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Tích hợp Zalo Official Account (OA & ZNS): kết nối OA, quản lý mẫu thông báo, phân nhóm đối tượng nhận, gửi thông báo, tự động báo phản ánh, lịch sử gửi và thống kê tương tác.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_ZALO_VERSION', '1.0.0' );
define( 'PGD_ZALO_DB_VERSION', '1.0.0' );
define( 'PGD_ZALO_FILE', __FILE__ );
define( 'PGD_ZALO_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_ZALO_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_ZALO_DIR . 'includes/class-pgd-zalo-db.php';
require_once PGD_ZALO_DIR . 'includes/class-pgd-zalo-client.php';
require_once PGD_ZALO_DIR . 'includes/class-pgd-zalo-repo.php';
require_once PGD_ZALO_DIR . 'includes/class-pgd-zalo-rest.php';
require_once PGD_ZALO_DIR . 'includes/class-pgd-zalo-admin.php';

function pgd_zalo_activate_plugin() {
	PGD_Zalo_DB::install();
	if ( ! wp_next_scheduled( 'pgd_zalo_refresh_token_event' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'pgd_zalo_refresh_token_event' );
	}
}
register_activation_hook( __FILE__, 'pgd_zalo_activate_plugin' );

function pgd_zalo_deactivate_plugin() {
	wp_clear_scheduled_hook( 'pgd_zalo_refresh_token_event' );
}
register_deactivation_hook( __FILE__, 'pgd_zalo_deactivate_plugin' );

function pgd_zalo_init_plugin() {
	PGD_Zalo_DB::maybe_upgrade();

	$rest = new PGD_Zalo_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	// Cron auto-refresh Zalo OA token before expiration.
	add_action( 'pgd_zalo_refresh_token_event', array( 'PGD_Zalo_Client', 'cron_refresh_token' ) );

	// Hook into Feedback plugin events (7.4 Thông báo phản ánh).
	add_action( 'pgd_feedback_created', array( 'PGD_Zalo_Repo', 'handle_feedback_created' ), 10, 1 );
	add_action( 'pgd_feedback_updated', array( 'PGD_Zalo_Repo', 'handle_feedback_updated' ), 10, 2 );

	if ( is_admin() ) {
		$admin = new PGD_Zalo_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_zalo_init_plugin', 25 );
