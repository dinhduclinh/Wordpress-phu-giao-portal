<?php

defined( 'ABSPATH' ) || exit;

class PGD_Sys_DB {

	public static function audit_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_audit_logs';
	}

	public static function backups_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_backups';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$audit   = self::audit_table();
		$backups = self::backups_table();

		$sql_audit = "CREATE TABLE {$audit} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			username varchar(100) NOT NULL DEFAULT '',
			user_role varchar(60) NOT NULL DEFAULT '',
			action_type varchar(40) NOT NULL DEFAULT 'update',
			module varchar(60) NOT NULL DEFAULT 'system',
			object_id varchar(60) NOT NULL DEFAULT '',
			object_title varchar(300) NOT NULL DEFAULT '',
			detail text NULL,
			ip_address varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_action_mod (action_type, module),
			KEY idx_user (user_id),
			KEY idx_created (created_at)
		) {$charset};";

		$sql_backups = "CREATE TABLE {$backups} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			file_name varchar(220) NOT NULL,
			file_path varchar(500) NOT NULL,
			file_size bigint(20) unsigned NOT NULL DEFAULT 0,
			tables_count int(11) unsigned NOT NULL DEFAULT 0,
			rows_count int(11) unsigned NOT NULL DEFAULT 0,
			note varchar(300) NOT NULL DEFAULT '',
			created_by varchar(100) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'ready',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		) {$charset};";

		dbDelta( $sql_audit );
		dbDelta( $sql_backups );

		self::seed_defaults_if_empty();
		update_option( 'pgd_sys_db_version', PGD_SYS_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_sys_db_version', '' ) !== PGD_SYS_DB_VERSION ) {
			self::install();
		}
	}

	public static function default_system_settings() {
		return array(
			'site_name'       => get_bloginfo( 'name' ) ?: 'Cổng thông tin điện tử Xã Phú Giáo',
			'commune_name'    => 'UBND Xã Phú Giáo',
			'frontend_url'    => '',
			'slogan'          => 'Minh bạch • Gần dân • Phục vụ',
			'logo_url'        => '',
			'address'         => 'Trung tâm Hành chính Xã Phú Giáo, TP. Hồ Chí Minh',
			'hotline'         => '0274 3672 113',
			'contact_email'   => get_option( 'admin_email' ) ?: 'ubnd@phugiao.gov.vn',
			'working_hours'   => 'Thứ 2 - Thứ 6: 07:30 - 11:30 | 13:30 - 17:00',
			'seo_title'       => 'Xã Phú Giáo Discovery - Cổng thông tin điện tử',
			'seo_description' => 'Cổng thông tin điện tử, bản đồ số, phản ánh kiến nghị và dịch vụ công trực tuyến Xã Phú Giáo.',
			'seo_keywords'    => 'Phú Giáo, cổng thông tin xã, phản ánh kiến nghị, bản đồ số',
			'og_image'        => '',
		);
	}

	public static function default_security_settings() {
		return array(
			'max_login_attempts' => 5,
			'lockout_minutes'    => 15,
			'min_password_len'   => 8,
			'require_strong_pw'  => 1,
			'mask_citizen_pii'   => 0,
			'force_rest_auth'    => 1,
		);
	}

	public static function seed_defaults_if_empty() {
		if ( false === get_option( 'pgd_sys_settings', false ) ) {
			add_option( 'pgd_sys_settings', self::default_system_settings() );
		}
		if ( false === get_option( 'pgd_sys_security', false ) ) {
			add_option( 'pgd_sys_security', self::default_security_settings() );
		}
	}
}
