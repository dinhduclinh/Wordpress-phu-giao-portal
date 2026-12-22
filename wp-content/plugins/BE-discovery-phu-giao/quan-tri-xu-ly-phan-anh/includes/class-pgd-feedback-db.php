<?php

defined( 'ABSPATH' ) || exit;

class PGD_Feedback_DB {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_feedbacks';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$table           = self::table();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ticket_code varchar(40) NOT NULL,
			source_channel varchar(20) NOT NULL DEFAULT 'web',
			sender_name varchar(160) NOT NULL,
			sender_phone varchar(40) NOT NULL DEFAULT '',
			sender_email varchar(160) NOT NULL DEFAULT '',
			title varchar(500) NOT NULL,
			content longtext NOT NULL,
			attachments_json longtext NULL,
			field varchar(60) NOT NULL DEFAULT 'infrastructure',
			area varchar(120) NOT NULL DEFAULT '',
			address_detail varchar(300) NOT NULL DEFAULT '',
			latitude decimal(10,7) NULL,
			longitude decimal(10,7) NULL,
			priority varchar(20) NOT NULL DEFAULT 'normal',
			handler_type varchar(30) NOT NULL DEFAULT 'chinh_quyen',
			requested_handler_type varchar(30) NOT NULL DEFAULT 'chinh_quyen',
			moderation_status varchar(20) NOT NULL DEFAULT 'pending',
			transfer_count int(11) NOT NULL DEFAULT 0,
			moderation_note varchar(500) NOT NULL DEFAULT '',
			assigned_department varchar(160) NOT NULL DEFAULT '',
			assigned_staff varchar(160) NOT NULL DEFAULT '',
			process_status varchar(20) NOT NULL DEFAULT 'new',
			due_date varchar(20) NOT NULL DEFAULT '',
			response_content longtext NULL,
			evidence_json longtext NULL,
			responded_at varchar(30) NOT NULL DEFAULT '',
			satisfaction_rating tinyint(3) unsigned NOT NULL DEFAULT 0,
			satisfaction_note varchar(500) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			consent_at datetime NULL,
			idempotency_key varchar(64) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_ticket (ticket_code),
			KEY idx_idempotency (idempotency_key),
			KEY idx_mod_proc (moderation_status, process_status),
			KEY idx_field_area (field, area)
		) {$charset_collate};";

		dbDelta( $sql );
		update_option( 'pgd_feedback_db_version', PGD_FEEDBACK_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_feedback_db_version', '' ) !== PGD_FEEDBACK_DB_VERSION ) {
			self::install();
		}
	}
}
