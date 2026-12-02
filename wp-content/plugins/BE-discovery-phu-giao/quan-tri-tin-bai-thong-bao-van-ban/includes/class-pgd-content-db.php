<?php
/**
 * Database schema for Group 4: Quản trị tin bài, thông báo, văn bản.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Content_DB {

	public static function articles_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_articles';
	}

	public static function revisions_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_article_revisions';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$articles_table  = self::articles_table();
		$revisions_table = self::revisions_table();

		$sql_articles = "CREATE TABLE {$articles_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(180) NOT NULL,
			title varchar(500) NOT NULL,
			content_type varchar(30) NOT NULL DEFAULT 'article',
			priority varchar(20) NOT NULL DEFAULT 'normal',
			doc_number varchar(100) NOT NULL DEFAULT '',
			category varchar(40) NOT NULL DEFAULT 'digital',
			category_label varchar(120) NOT NULL DEFAULT '',
			summary text NULL,
			content longtext NULL,
			hero_image varchar(1000) NOT NULL DEFAULT '',
			attachments_json longtext NULL,
			tags_json longtext NULL,
			read_time varchar(60) NOT NULL DEFAULT '',
			source_name varchar(255) NOT NULL DEFAULT '',
			source_url varchar(1000) NOT NULL DEFAULT '',
			source_hash varchar(64) NOT NULL DEFAULT '',
			crawl_source_id bigint(20) unsigned NOT NULL DEFAULT 0,
			published_at_label varchar(40) NOT NULL DEFAULT '',
			event_start_date varchar(40) NOT NULL DEFAULT '',
			event_end_date varchar(40) NOT NULL DEFAULT '',
			event_time varchar(80) NOT NULL DEFAULT '',
			event_location varchar(255) NOT NULL DEFAULT '',
			event_status varchar(30) NOT NULL DEFAULT 'upcoming',
			event_status_label varchar(60) NOT NULL DEFAULT '',
			author_name varchar(255) NOT NULL DEFAULT 'Cổng Thông Tin Điện Tử Xã Phú Giáo',
			views int(11) NOT NULL DEFAULT 0,
			is_featured tinyint(1) NOT NULL DEFAULT 0,
			workflow_status varchar(20) NOT NULL DEFAULT 'draft',
			review_note varchar(500) NOT NULL DEFAULT '',
			publish_at varchar(30) NOT NULL DEFAULT '',
			unpublish_at varchar(30) NOT NULL DEFAULT '',
			version_number int(11) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_type_status (content_type, workflow_status),
			KEY idx_category (category),
			KEY idx_source_hash (source_hash)
		) {$charset_collate};";

		$sql_revisions = "CREATE TABLE {$revisions_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			article_id bigint(20) unsigned NOT NULL,
			version_number int(11) NOT NULL DEFAULT 1,
			action_label varchar(120) NOT NULL DEFAULT '',
			editor_name varchar(160) NOT NULL DEFAULT 'admin',
			title_snapshot varchar(500) NOT NULL DEFAULT '',
			summary_snapshot text NULL,
			content_snapshot longtext NULL,
			workflow_status varchar(20) NOT NULL DEFAULT 'draft',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_article_ver (article_id, version_number)
		) {$charset_collate};";

		dbDelta( $sql_articles );
		dbDelta( $sql_revisions );
		update_option( 'pgd_content_db_version', PGD_CONTENT_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_content_db_version', '' ) !== PGD_CONTENT_DB_VERSION ) {
			self::install();
		}
	}
}
