<?php
/**
 * Database schema & migrations for BE Discovery Phú Giáo.
 */

defined( 'ABSPATH' ) || exit;

class PGD_DB {

	/**
	 * Return full table name for banners.
	 */
	public static function banners_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_banners';
	}

	/**
	 * Return full table name for links.
	 */
	public static function links_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_links';
	}

	/**
	 * Return full table name for media library.
	 */
	public static function library_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_media_library';
	}

	/**
	 * Return full table name for home highlights.
	 */
	public static function highlights_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_highlights';
	}

	/**
	 * Create or update database tables using dbDelta.
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$banners_table   = self::banners_table();

		$sql_banners = "CREATE TABLE {$banners_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			position varchar(50) NOT NULL DEFAULT 'hero_home',
			slide_type varchar(30) NOT NULL DEFAULT 'overview',
			name varchar(255) NOT NULL,
			timeline_label varchar(120) NOT NULL DEFAULT '',
			sub_name varchar(255) NOT NULL DEFAULT '',
			slogan varchar(500) NOT NULL DEFAULT '',
			badge_text varchar(255) NOT NULL DEFAULT '',
			description text NULL,
			media_type varchar(20) NOT NULL DEFAULT 'image',
			image_url varchar(1000) NOT NULL DEFAULT '',
			video_url varchar(1000) NOT NULL DEFAULT '',
			cta_text varchar(120) NOT NULL DEFAULT '',
			cta_link varchar(500) NOT NULL DEFAULT '',
			stats_json longtext NULL,
			highlights_json longtext NULL,
			sort_order int(11) NOT NULL DEFAULT 0,
			start_at datetime NULL DEFAULT NULL,
			end_at datetime NULL DEFAULT NULL,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_position_active_order (position, is_active, sort_order),
			KEY idx_schedule (start_at, end_at)
		) {$charset_collate};";

		$links_table = self::links_table();
		$sql_links   = "CREATE TABLE {$links_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			group_key varchar(40) NOT NULL DEFAULT 'portal',
			title varchar(255) NOT NULL,
			url varchar(1000) NOT NULL,
			icon varchar(60) NOT NULL DEFAULT 'landmark',
			description varchar(500) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			sub_links text DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY idx_group_order (group_key, is_active, sort_order)
		) {$charset_collate};";

		$library_table = self::library_table();
		$sql_library   = "CREATE TABLE {$library_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			media_type varchar(20) NOT NULL DEFAULT 'image',
			category varchar(40) NOT NULL DEFAULT 'landscape',
			title varchar(255) NOT NULL,
			description text NULL,
			file_url varchar(1000) NOT NULL DEFAULT '',
			thumbnail_url varchar(1000) NOT NULL DEFAULT '',
			attachment_url varchar(1000) NOT NULL DEFAULT '',
			location_name varchar(255) NOT NULL DEFAULT '',
			area_name varchar(120) NOT NULL DEFAULT '',
			author_name varchar(120) NOT NULL DEFAULT '',
			captured_date varchar(30) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_lib_type_cat (media_type, category, is_active, sort_order)
		) {$charset_collate};";

		$highlights_table = self::highlights_table();
		$sql_highlights   = "CREATE TABLE {$highlights_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			category varchar(40) NOT NULL DEFAULT 'chi_tieu',
			title varchar(255) NOT NULL,
			metric_value varchar(120) NOT NULL DEFAULT '',
			description text NULL,
			image_url varchar(1000) NOT NULL DEFAULT '',
			link_url varchar(1000) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_cat_active_order (category, is_active, sort_order)
		) {$charset_collate};";

		dbDelta( $sql_banners );
		dbDelta( $sql_links );
		dbDelta( $sql_library );
		dbDelta( $sql_highlights );
		if ( class_exists( 'PGD_Home_Sections_Repository' ) ) {
			PGD_Home_Sections_Repository::migrate_legacy_labels();
		}
		update_option( 'pgd_banner_db_version', PGD_BANNER_DB_VERSION );
	}

	/**
	 * Run install if DB version changed.
	 */
	public static function maybe_upgrade() {
		$installed = get_option( 'pgd_banner_db_version', '' );
		if ( $installed !== PGD_BANNER_DB_VERSION ) {
			self::install();
		}
	}
}
