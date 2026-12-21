<?php
/**
 * Database schema & migrations for Group 2: Quản trị địa phương và bản đồ.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Local_DB {

	public static function hamlets_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_hamlets';
	}

	public static function places_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_places';
	}

	public static function leaders_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_leaders';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$hamlets_table   = self::hamlets_table();
		$places_table    = self::places_table();
		$leaders_table   = self::leaders_table();

		$sql_hamlets = "CREATE TABLE {$hamlets_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(120) NOT NULL,
			name varchar(255) NOT NULL,
			hamlet_type varchar(50) NOT NULL DEFAULT 'Ấp',
			population int(11) NOT NULL DEFAULT 0,
			households int(11) NOT NULL DEFAULT 0,
			area_km2 decimal(10,2) NOT NULL DEFAULT 0.00,
			color varchar(20) NOT NULL DEFAULT '#10b981',
			status_label varchar(255) NOT NULL DEFAULT '',
			description text NULL,
			center_lng decimal(10,6) NOT NULL DEFAULT 106.793477,
			center_lat decimal(10,6) NOT NULL DEFAULT 11.287678,
			polygon_json longtext NULL,
			officials_json longtext NULL,
			facilities_json longtext NULL,
			cover_image varchar(500) NOT NULL DEFAULT '',
			map_icon varchar(500) NOT NULL DEFAULT '',
			gallery_json longtext NULL,
			approval_status varchar(20) NOT NULL DEFAULT 'approved',
			review_note varchar(500) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_approval_order (approval_status, sort_order)
		) {$charset_collate};";

		$sql_places = "CREATE TABLE {$places_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(160) NOT NULL,
			title varchar(255) NOT NULL,
			category varchar(40) NOT NULL DEFAULT 'culture',
			category_label varchar(100) NOT NULL DEFAULT '',
			badge_text varchar(255) NOT NULL DEFAULT '',
			address varchar(500) NOT NULL DEFAULT '',
			hamlet_slug varchar(120) NOT NULL DEFAULT '',
			hamlet_name varchar(120) NOT NULL DEFAULT '',
			lng decimal(10,6) NOT NULL DEFAULT 106.793477,
			lat decimal(10,6) NOT NULL DEFAULT 11.287678,
			hero_image varchar(1000) NOT NULL DEFAULT '',
			gallery_json longtext NULL,
			rating decimal(3,1) NOT NULL DEFAULT 4.8,
			reviews_count int(11) NOT NULL DEFAULT 0,
			open_hours varchar(255) NOT NULL DEFAULT '',
			phone varchar(60) NOT NULL DEFAULT '',
			description text NULL,
			highlights_json longtext NULL,
			details_json longtext NULL,
			is_featured tinyint(1) NOT NULL DEFAULT 0,
			approval_status varchar(20) NOT NULL DEFAULT 'approved',
			review_note varchar(500) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_cat_approval (category, approval_status),
			KEY idx_hamlet (hamlet_slug)
		) {$charset_collate};";

		$sql_leaders = "CREATE TABLE {$leaders_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(120) NOT NULL,
			name varchar(255) NOT NULL,
			sort_order int(11) NOT NULL DEFAULT 0,
			gender varchar(20) NOT NULL DEFAULT 'Nam',
			primary_role varchar(255) NOT NULL DEFAULT '',
			party_role varchar(255) NOT NULL DEFAULT '',
			tier varchar(20) NOT NULL DEFAULT 'tier3',
			tier_label varchar(120) NOT NULL DEFAULT '',
			department varchar(255) NOT NULL DEFAULT '',
			leader_group varchar(40) NOT NULL DEFAULT 'ubnd',
			display_section varchar(40) NOT NULL DEFAULT '',
			phone varchar(60) NOT NULL DEFAULT '',
			email varchar(120) NOT NULL DEFAULT '',
			room varchar(255) NOT NULL DEFAULT '',
			avatar varchar(1000) NOT NULL DEFAULT '',
			bio text NULL,
			duties_json longtext NULL,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_group_order (leader_group, sort_order)
		) {$charset_collate};";

		dbDelta( $sql_hamlets );
		dbDelta( $sql_places );
		dbDelta( $sql_leaders );
		update_option( 'pgd_local_db_version', PGD_LOCAL_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_local_db_version', '' ) !== PGD_LOCAL_DB_VERSION ) {
			self::install();
		}
	}
}
