<?php

defined( 'ABSPATH' ) || exit;

class PGD_Zalo_DB {

	public static function groups_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_zalo_groups';
	}

	public static function recipients_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_zalo_recipients';
	}

	public static function templates_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_zalo_templates';
	}

	public static function logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'pgd_zalo_logs';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$groups     = self::groups_table();
		$recipients = self::recipients_table();
		$templates  = self::templates_table();
		$logs       = self::logs_table();

		$sql_groups = "CREATE TABLE {$groups} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(60) NOT NULL,
			name varchar(180) NOT NULL,
			description varchar(500) NOT NULL DEFAULT '',
			eligibility_rule varchar(40) NOT NULL DEFAULT 'all_followers',
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_group_code (code)
		) {$charset};";

		$sql_recipients = "CREATE TABLE {$recipients} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			zalo_user_id varchar(120) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			display_name varchar(180) NOT NULL DEFAULT '',
			avatar_url varchar(500) NOT NULL DEFAULT '',
			group_id bigint(20) unsigned NOT NULL DEFAULT 0,
			area varchar(120) NOT NULL DEFAULT '',
			is_follower tinyint(1) NOT NULL DEFAULT 0,
			zns_consent tinyint(1) NOT NULL DEFAULT 1,
			status varchar(20) NOT NULL DEFAULT 'active',
			last_interaction_at varchar(30) NOT NULL DEFAULT '',
			last_synced_at varchar(30) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_zalo_uid (zalo_user_id),
			KEY idx_phone (phone),
			KEY idx_group_status (group_id, status)
		) {$charset};";

		$sql_templates = "CREATE TABLE {$templates} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(60) NOT NULL,
			name varchar(220) NOT NULL,
			category varchar(30) NOT NULL DEFAULT 'admin',
			channel varchar(30) NOT NULL DEFAULT 'oa_cs',
			zalo_template_id varchar(80) NOT NULL DEFAULT '',
			title varchar(300) NOT NULL DEFAULT '',
			content longtext NOT NULL,
			cta_text varchar(120) NOT NULL DEFAULT '',
			cta_url varchar(500) NOT NULL DEFAULT '',
			image_url varchar(500) NOT NULL DEFAULT '',
			variables_json longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_tpl_code (code),
			KEY idx_cat_status (category, status)
		) {$charset};";

		$sql_logs = "CREATE TABLE {$logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_title varchar(260) NOT NULL DEFAULT '',
			category varchar(30) NOT NULL DEFAULT 'admin',
			channel varchar(30) NOT NULL DEFAULT 'oa_cs',
			template_id bigint(20) unsigned NOT NULL DEFAULT 0,
			recipient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			recipient_name varchar(180) NOT NULL DEFAULT '',
			target_address varchar(160) NOT NULL DEFAULT '',
			feedback_id bigint(20) unsigned NOT NULL DEFAULT 0,
			feedback_ticket varchar(40) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'sent',
			zalo_msg_id varchar(120) NOT NULL DEFAULT '',
			error_code varchar(40) NOT NULL DEFAULT '',
			error_message varchar(500) NOT NULL DEFAULT '',
			is_sandbox tinyint(1) NOT NULL DEFAULT 0,
			payload_json longtext NULL,
			response_json longtext NULL,
			sent_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_status_cat (status, category),
			KEY idx_feedback (feedback_id),
			KEY idx_sent_at (sent_at)
		) {$charset};";

		dbDelta( $sql_groups );
		dbDelta( $sql_recipients );
		dbDelta( $sql_templates );
		dbDelta( $sql_logs );

		self::seed_defaults_if_empty();
		update_option( 'pgd_zalo_db_version', PGD_ZALO_DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pgd_zalo_db_version', '' ) !== PGD_ZALO_DB_VERSION ) {
			self::install();
		}
	}

	public static function default_settings() {
		return array(
			'sandbox_mode'                  => 0,
			'oa_id'                         => '3486916052383479726',
			'oa_name'                       => 'Ủy ban nhân dân xã Phú Giáo',
			'app_id'                        => '4270310599160019901',
			'app_secret'                    => '',
			'oa_secret_key'                 => '',
			'access_token'                  => 'yhCV8eZVTqBrjXKgYTn-I_Mv72g9oovDjDf4Ly7jUpB1oM4Rp_rxVzVcQ5Qgq5L0fEP0P9_oTWUNd6CrhuXTLucnIK2ktLroeSOpPjYt1mEbsmahZSGmFQp09HY7hXm1lhWDE9cUOncyf0iSbDK-BhFD8227fXu_keCF7fAT9o6laZOPc8ixEUEV9L3FYoaqu-4-8yZJ5KNosnvbrUme0xM39n2UgIeMj8n48ScFUpxGc6axz8b618-vNntwftGZn8C2D--JO1FA_WWhsCaaCQ2aEpQKeWamdwPYL869ILoAk5bxzz9KOuZfGbYHrZHGlTycL8RK4JBovNmGvu4H8_EJ71tsWHDwof4SNj-ETstegcSFyPDcFCsdR5tBY6L2yODrM8IF7KAAwd1VfjLSQANMKLUutcTAGqrSMr6BmN11',
			'refresh_token'                 => 'CFHGAjtEZsCtyLeYtCs6QZV-KoBSsiuTK9TgEjpoxnXSgKGYoiNC5NlYPGUKtkmEU9jND-taq0Hcmmi_-l6DDb2sLsF1qzHQTvPhLVtMzaCHYNzz_kVYTdwVE4tGsAS0Nv440h6ZYnqo_Yy0qBkh5Zp3AZw8bfmC6_D27PENmW4XrcmCkF7X7oUEGGBD_juZKeLSCl7ys7y6iGHhWzsGOsg7BqdWtxfpIR4NIUQ3aqLrumz4cuwPPZBECqkoXR5hAS4MGeQfe58xwW9lqTIKNtY44tZKlvKtFEPE7xcT-nPLyb0ikxBaR2JTF3cGjeyb8ie0DuwQrJqzzGiIqPgs25_e2q3WhgvgJFqJIgAMntK1vdH_buVNJXhlRaIMbSTm6DDWQhI6md0Fxtrzih-bOYs2CNLrsWhiUDxGY60',
			'token_expires_at'              => '',
			'refresh_expires_at'            => '',
			'auto_notify_feedback_received' => 1,
			'auto_notify_feedback_resolved' => 1,
			'feedback_received_template_id' => 0,
			'feedback_resolved_template_id' => 0,
			'last_connection_status'        => 'connected',
			'last_connection_message'       => 'Đã cấu hình sẵn kết nối Zalo OA Ủy ban nhân dân xã Phú Giáo.',
			'last_checked_at'               => '',
			'webhook_events_count'          => 0,
			'last_webhook_at'               => '',
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;

		if ( false === get_option( 'pgd_zalo_settings', false ) ) {
			add_option( 'pgd_zalo_settings', self::default_settings() );
		}

		$groups_count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::groups_table() );
		if ( 0 === $groups_count ) {
			$default_groups = array(
				array(
					'code'             => 'GRP_FOLLOWERS',
					'name'             => 'Người dân theo dõi OA',
					'description'      => 'Nhóm công dân đã bấm Quan tâm (Follow) Zalo OA chính thức của xã.',
					'eligibility_rule' => 'all_followers',
					'status'           => 'active',
				),
				array(
					'code'             => 'GRP_HAMLET_LEADERS',
					'name'             => 'Ban điều hành các Ấp',
					'description'      => 'Trưởng ấp, tổ trưởng tổ nhân dân tiếp nhận thông báo chỉ đạo điều hành.',
					'eligibility_rule' => 'all_followers',
					'status'           => 'active',
				),
				array(
					'code'             => 'GRP_BUSINESS',
					'name'             => 'Doanh nghiệp & Hộ kinh doanh',
					'description'      => 'Nhận thông báo chính sách hỗ trợ, sự kiện xúc tiến thương mại.',
					'eligibility_rule' => 'zns_phone',
					'status'           => 'active',
				),
				array(
					'code'             => 'GRP_FEEDBACK_CITIZENS',
					'name'             => 'Người dân gửi phản ánh (ZNS)',
					'description'      => 'Tập hợp số điện thoại người dân gửi phản ánh hợp lệ để báo tiếp nhận & kết quả.',
					'eligibility_rule' => 'zns_phone',
					'status'           => 'active',
				),
			);
			foreach ( $default_groups as $g ) {
				$wpdb->insert( self::groups_table(), $g );
			}
		}

		$tpl_count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::templates_table() );
		if ( 0 === $tpl_count ) {
			$default_templates = array(
				array(
					'code'             => 'TPL_HC_01',
					'name'             => 'Thông báo thủ tục hành chính',
					'category'         => 'admin',
					'channel'          => 'oa_broadcast',
					'zalo_template_id' => '',
					'title'            => 'Thông báo hành chính - UBND Xã Phú Giáo',
					'content'          => "THÔNG BÁO HÀNH CHÍNH - UBND XÃ PHÚ GIÁO\nKính gửi Ông/Bà [Tên người nhận],\nĐề nghị người dân theo dõi thông báo mới nhất tại Cổng thông tin điện tử xã.",
					'cta_text'         => 'Xem chi tiết',
					'cta_url'          => '/tin-tuc',
					'variables_json'   => wp_json_encode( array( 'ten_nguoi_nhan' ) ),
					'status'           => 'active',
				),
				array(
					'code'             => 'TPL_SK_01',
					'name'             => 'Thông báo sự kiện địa phương',
					'category'         => 'event',
					'channel'          => 'oa_broadcast',
					'zalo_template_id' => '',
					'title'            => 'Sự kiện tại Xã Phú Giáo',
					'content'          => "THÔNG BÁO SỰ KIỆN - UBND XÃ PHÚ GIÁO\nKính mời Ông/Bà [Tên người nhận] tham dự sự kiện tại địa phương.",
					'cta_text'         => 'Xem lịch sự kiện',
					'cta_url'          => '/tin-tuc',
					'variables_json'   => wp_json_encode( array( 'ten_nguoi_nhan' ) ),
					'status'           => 'active',
				),
				array(
					'code'             => 'TPL_CB_01',
					'name'             => 'Cảnh báo khẩn cấp / An ninh / Thời tiết',
					'category'         => 'warning',
					'channel'          => 'oa_cs',
					'zalo_template_id' => '',
					'title'            => 'Cảnh báo khẩn - UBND Xã Phú Giáo',
					'content'          => "[CẢNH BÁO KHẨN - UBND XÃ PHÚ GIÁO]\nKính gửi [Tên người nhận],\nĐề nghị người dân chủ động phòng tránh và phối hợp cùng chính quyền địa phương.",
					'cta_text'         => 'Xem hướng dẫn',
					'cta_url'          => '/phan-anh',
					'variables_json'   => wp_json_encode( array( 'ten_nguoi_nhan', 'noi_dung' ) ),
					'status'           => 'active',
				),
				array(
					'code'             => 'TPL_PA_RECEIVED',
					'name'             => 'Thông báo đã tiếp nhận phản ánh',
					'category'         => 'feedback',
					'channel'          => 'zns',
					'zalo_template_id' => 'ZNS_PA_RECEIVED_DEMO',
					'title'            => 'Tiếp nhận phản ánh kiến nghị',
					'content'          => "THÔNG BÁO TIẾP NHẬN PHẢN ÁNH - UBND XÃ PHÚ GIÁO\nChào [Tên người nhận], phản ánh mã [Mã hồ sơ] (\"[Tiêu đề]\") đã được tiếp nhận xử lý.\nTra cứu tiến độ tại: [Link tra cứu]",
					'cta_text'         => 'Tra cứu tiến độ',
					'cta_url'          => '/phan-anh',
					'variables_json'   => wp_json_encode( array( 'ten_nguoi_nhan', 'ma_ho_so', 'tieu_de', 'link_tra_cuu' ) ),
					'status'           => 'active',
				),
				array(
					'code'             => 'TPL_PA_RESOLVED',
					'name'             => 'Thông báo kết quả xử lý phản ánh',
					'category'         => 'feedback',
					'channel'          => 'zns',
					'zalo_template_id' => 'ZNS_PA_RESOLVED_DEMO',
					'title'            => 'Kết quả xử lý phản ánh',
					'content'          => "THÔNG BÁO KẾT QUẢ XỬ LÝ PHẢN ÁNH - UBND XÃ PHÚ GIÁO\nChào [Tên người nhận], phản ánh mã [Mã hồ sơ] (\"[Tiêu đề]\") đã có kết quả ([Trạng thái]).\nVui lòng xem chi tiết kết quả và tài liệu đính kèm tại: [Link tra cứu]",
					'cta_text'         => 'Xem kết quả & Đánh giá',
					'cta_url'          => '/phan-anh',
					'variables_json'   => wp_json_encode( array( 'ten_nguoi_nhan', 'ma_ho_so', 'trang_thai', 'ket_qua' ) ),
					'status'           => 'active',
				),
			);

			$inserted_ids = array();
			foreach ( $default_templates as $t ) {
				$wpdb->insert( self::templates_table(), $t );
				$inserted_ids[ $t['code'] ] = (int) $wpdb->insert_id;
			}

			$settings = get_option( 'pgd_zalo_settings', self::default_settings() );
			if ( empty( $settings['feedback_received_template_id'] ) && ! empty( $inserted_ids['TPL_PA_RECEIVED'] ) ) {
				$settings['feedback_received_template_id'] = $inserted_ids['TPL_PA_RECEIVED'];
			}
			if ( empty( $settings['feedback_resolved_template_id'] ) && ! empty( $inserted_ids['TPL_PA_RESOLVED'] ) ) {
				$settings['feedback_resolved_template_id'] = $inserted_ids['TPL_PA_RESOLVED'];
			}
			update_option( 'pgd_zalo_settings', $settings );
		}
	}
}
