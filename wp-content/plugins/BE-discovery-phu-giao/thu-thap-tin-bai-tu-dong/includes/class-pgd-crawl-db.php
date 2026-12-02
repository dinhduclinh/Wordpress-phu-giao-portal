<?php
/**
 * Database schema for Module 5: Thu thập tin bài tự động (Crawling).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Crawl_DB {

	public static function sources_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_crawl_sources';
	}

	public static function logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_crawl_logs';
	}

	public static function articles_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_articles';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$sources_table   = self::sources_table();
		$logs_table      = self::logs_table();

		$sql_sources = "CREATE TABLE {$sources_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL,
			source_type varchar(30) NOT NULL DEFAULT 'rss',
			source_url varchar(1000) NOT NULL DEFAULT '',
			api_token varchar(500) NOT NULL DEFAULT '',
			item_selector varchar(255) NOT NULL DEFAULT '',
			content_selector varchar(255) NOT NULL DEFAULT '',
			default_content_type varchar(30) NOT NULL DEFAULT 'article',
			default_category varchar(40) NOT NULL DEFAULT 'digital',
			auto_categorize tinyint(1) NOT NULL DEFAULT 1,
			publish_mode varchar(20) NOT NULL DEFAULT 'pending',
			default_image varchar(1000) NOT NULL DEFAULT '',
			schedule_interval varchar(50) NOT NULL DEFAULT 'every',
			schedule_config text NULL,
			crawl_from_date varchar(10) NOT NULL DEFAULT '',
			max_items int(11) NOT NULL DEFAULT 5,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			last_run_at varchar(30) NOT NULL DEFAULT '',
			next_run_at varchar(30) NOT NULL DEFAULT '',
			last_status varchar(20) NOT NULL DEFAULT 'idle',
			last_error text NULL,
			consecutive_failures int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_active_next (is_active, next_run_at)
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source_id bigint(20) unsigned NOT NULL,
			source_name varchar(255) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'success',
			fetched_count int(11) NOT NULL DEFAULT 0,
			inserted_count int(11) NOT NULL DEFAULT 0,
			skipped_count int(11) NOT NULL DEFAULT 0,
			error_message text NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_source_created (source_id, created_at)
		) {$charset_collate};";

		dbDelta( $sql_sources );
		dbDelta( $sql_logs );
		update_option( 'pgd_crawl_db_version', PGD_CRAWL_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_crawl_db_version', '' ) !== PGD_CRAWL_DB_VERSION ) {
			self::install();
		}
	}
}
