<?php
/**
 * Plugin Name:       Phú Giáo Discovery - Thu thập tin bài tự động (Crawling)
 * Plugin URI:        https://phugiaodiscovery.vn
 * Description:       Cấu hình nguồn tin (Facebook Fanpage, RSS Feed, Website HTML), thu thập tự động, chống trùng lặp, dẫn nguồn và theo dõi lỗi cho Phú Giáo Discovery.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Phú Giáo Discovery Team
 * Text Domain:       be-discovery-phu-giao
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_CRAWL_VERSION', '1.3.0' );
define( 'PGD_CRAWL_DB_VERSION', '1.3.0' );
define( 'PGD_CRAWL_FILE', __FILE__ );
define( 'PGD_CRAWL_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGD_CRAWL_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'PGD_REST_NAMESPACE' ) ) {
	define( 'PGD_REST_NAMESPACE', 'phu-giao/v1' );
}

require_once PGD_CRAWL_DIR . 'includes/class-pgd-crawl-db.php';
require_once PGD_CRAWL_DIR . 'includes/class-pgd-crawl-engine.php';
require_once PGD_CRAWL_DIR . 'includes/class-pgd-crawl-rest.php';
require_once PGD_CRAWL_DIR . 'includes/class-pgd-crawl-admin.php';

function pgd_crawl_activate_plugin() {
	PGD_Crawl_DB::install();
	PGD_Crawl_Engine::seed_default_sources();
	PGD_Crawl_Engine::ensure_cron_scheduled();
}
register_activation_hook( __FILE__, 'pgd_crawl_activate_plugin' );

function pgd_crawl_deactivate_plugin() {
	wp_clear_scheduled_hook( PGD_Crawl_Engine::CRON_HOOK );
}
register_deactivation_hook( __FILE__, 'pgd_crawl_deactivate_plugin' );

function pgd_crawl_init_plugin() {
	PGD_Crawl_DB::maybe_upgrade();
	PGD_Crawl_Engine::init();

	$rest = new PGD_Crawl_REST();
	add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

	if ( is_admin() ) {
		$admin = new PGD_Crawl_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 'pgd_crawl_init_plugin', 20 );
