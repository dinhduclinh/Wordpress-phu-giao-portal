<?php
/**
 * Plugin Name:       Báo cáo và thống kê - Phú Giáo Discovery
 * Plugin URI:        https://phugiao.gov.vn
 * Description:       Thống kê truy cập, thống kê tin bài, kiểm tra chất lượng dữ liệu và xuất báo cáo Excel/PDF theo mẫu.
 * Version:           1.0.0
 * Author:            Phú Giáo Discovery
 * Text Domain:       pgd-report
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_REPORT_VERSION', '1.0.0' );
define( 'PGD_REPORT_DB_VERSION', '1.0.0' );
define( 'PGD_REPORT_PATH', plugin_dir_path( __FILE__ ) );
define( 'PGD_REPORT_URL', plugin_dir_url( __FILE__ ) );

require_once PGD_REPORT_PATH . 'includes/class-pgd-report-db.php';
require_once PGD_REPORT_PATH . 'includes/class-pgd-report-repo.php';
require_once PGD_REPORT_PATH . 'includes/class-pgd-report-rest.php';
require_once PGD_REPORT_PATH . 'includes/class-pgd-report-export.php';
require_once PGD_REPORT_PATH . 'includes/class-pgd-report-admin.php';

register_activation_hook( __FILE__, array( 'PGD_Report_DB', 'activate' ) );

add_action( 'plugins_loaded', function () {
	PGD_Report_DB::maybe_upgrade();
	PGD_Report_REST::init();
	if ( is_admin() ) {
		PGD_Report_Export::init();
		PGD_Report_Admin::init();
	}
} );
