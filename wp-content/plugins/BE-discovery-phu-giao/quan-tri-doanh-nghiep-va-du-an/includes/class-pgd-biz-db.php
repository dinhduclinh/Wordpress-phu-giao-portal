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

	public static function business_industries_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_business_industries';
	}

	public static function projects_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_projects';
	}

	public static function industrial_parks_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_industrial_parks';
	}

	public static function industrial_park_companies_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_industrial_park_companies';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate  = $wpdb->get_charset_collate();
		$industries_table = self::industries_table();
		$businesses_table = self::businesses_table();
		$biz_ind_table    = self::business_industries_table();
		$projects_table   = self::projects_table();
		$parks_table      = self::industrial_parks_table();
		$park_cos_table   = self::industrial_park_companies_table();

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
			products_services_json longtext NULL,
			gallery_json longtext NULL,
			status varchar(30) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY idx_slug (slug),
			KEY idx_status (status)
		) {$charset_collate};";

		$sql_biz_industries = "CREATE TABLE {$biz_ind_table} (
			business_id bigint(20) unsigned NOT NULL,
			industry_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (business_id, industry_id),
			KEY idx_industry (industry_id)
		) {$charset_collate};";

		$sql_parks = "CREATE TABLE {$parks_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(60) NOT NULL DEFAULT '',
			name varchar(255) NOT NULL,
			hamlet varchar(120) NOT NULL DEFAULT '',
			address varchar(500) NOT NULL DEFAULT '',
			area_ha decimal(10,2) NOT NULL DEFAULT 0,
			color varchar(20) NOT NULL DEFAULT '#ea580c',
			description longtext NULL,
			polygon_json longtext NULL,
			center_lat decimal(10,6) NOT NULL DEFAULT 0,
			center_lng decimal(10,6) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_active (is_active)
		) {$charset_collate};";

		$sql_park_cos = "CREATE TABLE {$park_cos_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			park_id bigint(20) unsigned NOT NULL,
			lot_code varchar(60) NOT NULL DEFAULT '',
			name varchar(255) NOT NULL,
			industry varchar(255) NOT NULL DEFAULT '',
			area_ha decimal(10,2) NOT NULL DEFAULT 0,
			representative varchar(255) NOT NULL DEFAULT '',
			contact_phone varchar(80) NOT NULL DEFAULT '',
			status varchar(30) NOT NULL DEFAULT 'operating',
			color varchar(20) NOT NULL DEFAULT '#f97316',
			description longtext NULL,
			polygon_json longtext NULL,
			center_lat decimal(10,6) NOT NULL DEFAULT 0,
			center_lng decimal(10,6) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_park (park_id),
			KEY idx_active (is_active)
		) {$charset_collate};";

		dbDelta( $sql_industries );
		dbDelta( $sql_businesses );
		dbDelta( $sql_biz_industries );
		dbDelta( $sql_projects );
		dbDelta( $sql_parks );
		dbDelta( $sql_park_cos );

		if ( defined( 'PG4WP_ROOT' ) ) {
			try {
				$wpdb->query( "ALTER TABLE {$businesses_table} ADD COLUMN products_services_json text NULL" );
			} catch ( \Throwable $e ) {
				// Ignore if column already exists.
			}
			try {
				$wpdb->query( "ALTER TABLE {$businesses_table} ADD COLUMN gallery_json text NULL" );
			} catch ( \Throwable $e ) {
				// Ignore if column already exists.
			}
		} else {
			try {
				$biz_cols = $wpdb->get_col( "SHOW COLUMNS FROM {$businesses_table}", 0 );
				if ( is_array( $biz_cols ) ) {
					if ( ! in_array( 'products_services_json', $biz_cols, true ) ) {
						$wpdb->query( "ALTER TABLE {$businesses_table} ADD COLUMN products_services_json longtext NULL AFTER description" );
					}
					if ( ! in_array( 'gallery_json', $biz_cols, true ) ) {
						$wpdb->query( "ALTER TABLE {$businesses_table} ADD COLUMN gallery_json longtext NULL AFTER products_services_json" );
					}
				}
			} catch ( \Throwable $e ) {
				// Ignore on non-MySQL drivers.
			}
		}

		$biz_rows = $wpdb->get_results( "SELECT id, industry_id FROM {$businesses_table} WHERE industry_id > 0", ARRAY_A );
		if ( is_array( $biz_rows ) ) {
			foreach ( $biz_rows as $br ) {
				$exists = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(*) FROM {$biz_ind_table} WHERE business_id = %d AND industry_id = %d",
						(int) $br['id'],
						(int) $br['industry_id']
					)
				);
				if ( 0 === $exists ) {
					$wpdb->insert(
						$biz_ind_table,
						array(
							'business_id' => (int) $br['id'],
							'industry_id' => (int) $br['industry_id'],
						),
						array( '%d', '%d' )
					);
				}
			}
		}
		update_option( 'pgd_biz_db_version', PGD_BIZ_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_biz_db_version', '' ) !== PGD_BIZ_DB_VERSION ) {
			self::install();
		}
	}
}
