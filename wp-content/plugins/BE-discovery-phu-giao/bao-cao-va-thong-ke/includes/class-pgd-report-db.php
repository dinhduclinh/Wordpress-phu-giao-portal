<?php
/**
 * Database schema & activation for Báo cáo và thống kê.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Report_DB {

	const OPTION_DB_VERSION = 'pgd_report_db_version';

	public static function table_visit_logs() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_visit_logs';
	}

	public static function activate() {
		self::create_tables();
		update_option( self::OPTION_DB_VERSION, PGD_REPORT_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( self::OPTION_DB_VERSION ) !== PGD_REPORT_DB_VERSION ) {
			self::create_tables();
			update_option( self::OPTION_DB_VERSION, PGD_REPORT_DB_VERSION );
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$table           = self::table_visit_logs();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			visit_date date NOT NULL,
			page_path varchar(255) NOT NULL DEFAULT '/',
			content_type varchar(40) NOT NULL DEFAULT 'page',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			object_title varchar(255) NOT NULL DEFAULT '',
			session_hash varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY visit_date (visit_date),
			KEY content_type (content_type),
			KEY page_path (page_path(120)),
			KEY session_hash (session_hash)
		) {$charset_collate};";

		dbDelta( $sql );
	}
}
