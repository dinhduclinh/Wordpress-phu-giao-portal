<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Quản lý xử lý phản ánh
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Tiếp nhận phản ánh từ web/mobile, phân loại, kiểm duyệt spam, phân công xử lý, theo dõi tiến độ, trả lời kèm minh chứng và thống kê cho Phú Giáo Discovery.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_FEEDBACK_VERSION', '1.0.0' );
define( 'PGD_FEEDBACK_DB_VERSION', '1.0.0' );
define( 'PGD_FEEDBACK_FILE', __FILE__ );
define( 'PGD_FEEDBACK_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_FEEDBACK_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_FEEDBACK_DIR . 'includes/class-pgd-feedback-db.php';
require_once PGD_FEEDBACK_DIR . 'includes/class-pgd-feedback-repo.php';
require_once PGD_FEEDBACK_DIR . 'includes/class-pgd-feedback-rest.php';
require_once PGD_FEEDBACK_DIR . 'includes/class-pgd-feedback-admin.php';

function pgd_feedback_activate_plugin() {
	PGD_Feedback_DB::install();
	PGD_Feedback_Repo::seed_defaults();
}
register_activation_hook( __FILE__, 'pgd_feedback_activate_plugin' );

function pgd_feedback_init_plugin() {
	PGD_Feedback_DB::maybe_upgrade();
	PGD_Feedback_Repo::seed_defaults();

	$rest = new PGD_Feedback_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Feedback_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_feedback_init_plugin', 20 );
