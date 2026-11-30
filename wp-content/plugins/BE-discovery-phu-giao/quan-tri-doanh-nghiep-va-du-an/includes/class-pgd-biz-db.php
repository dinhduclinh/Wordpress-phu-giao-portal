<?php
/**
 * Database schema & migrations for Group 3: Quản trị doanh nghiệp và dự án.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Biz_DB {

	public static function industries_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_industries';
	}

	public static function businesses_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_businesses';
	}

	public static function projects_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_projects';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate  = $wpdb->get_charset_collate();
		$industries_table = self::industries_table();
		$businesses_table = self::businesses_table();
		$projects_table   = self::projects_table();

		$sql_industries = "CREATE TABLE {$industries_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(120) NOT NULL,
			name varchar(255) NOT NULL,
			description varchar(500) NOT NULL DEFAULT '',
			color varchar(20) NOT NULL DEFAULT '#059669',
			sort_order int(11) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug)
		) {$charset_collate};";

		$sql_businesses = "CREATE TABLE {$businesses_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(160) NOT NULL,
			name varchar(255) NOT NULL,
			industry_id bigint(20) unsigned NOT NULL DEFAULT 0,
			industry_name varchar(255) NOT NULL DEFAULT '',
			owner_name varchar(255) NOT NULL DEFAULT '',
			tax_code varchar(60) NOT NULL DEFAULT '',
			phone varchar(60) NOT NULL DEFAULT '',
			email varchar(120) NOT NULL DEFAULT '',
			website varchar(500) NOT NULL DEFAULT '',
			address varchar(500) NOT NULL DEFAULT '',
			hamlet_name varchar(120) NOT NULL DEFAULT '',
			lng decimal(10,6) NOT NULL DEFAULT 106.793477,
			lat decimal(10,6) NOT NULL DEFAULT 11.287678,
			hero_image varchar(1000) NOT NULL DEFAULT '',
			description text NULL,
			status varchar(30) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_industry_status (industry_id, status)
		) {$charset_collate};";

		$sql_projects = "CREATE TABLE {$projects_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(160) NOT NULL,
			name varchar(255) NOT NULL,
			project_type varchar(120) NOT NULL DEFAULT 'Hạ tầng giao thông',
			investor varchar(255) NOT NULL DEFAULT '',
			contractor varchar(255) NOT NULL DEFAULT '',
			location varchar(500) NOT NULL DEFAULT '',
			lng decimal(10,6) NOT NULL DEFAULT 106.793477,
			lat decimal(10,6) NOT NULL DEFAULT 11.287678,
			budget varchar(120) NOT NULL DEFAULT '',
			start_date varchar(30) NOT NULL DEFAULT '',
			end_date varchar(30) NOT NULL DEFAULT '',
			progress_percent int(11) NOT NULL DEFAULT 0,
			status varchar(30) NOT NULL DEFAULT 'in_progress',
			description text NULL,
			milestones_json longtext NULL,
			images_json longtext NULL,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_status (status)
		) {$charset_collate};";

		dbDelta( $sql_industries );
		dbDelta( $sql_businesses );
		dbDelta( $sql_projects );
		update_option( 'pgd_biz_db_version', PGD_BIZ_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_biz_db_version', '' ) !== PGD_BIZ_DB_VERSION ) {
			self::install();
		}
	}
}
