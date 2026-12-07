<?php

defined( 'ABSPATH' ) || exit;

class PGD_Zalo_Repo {

	const CATEGORY_LABELS = array(
		'admin'    => 'Hành chính',
		'event'    => 'Sự kiện',
		'warning'  => 'Cảnh báo',
		'feedback' => 'Phản ánh',
	);

	const CHANNEL_LABELS = array(
		'oa_cs'        => 'Zalo OA (Gửi trực tiếp)',
		'oa_broadcast' => 'Zalo OA (Gửi hàng loạt)',
		'zns'          => 'Zalo ZNS (Theo SĐT)',
	);

	const RULE_LABELS = array(
		'all_followers' => 'Người đã Quan tâm OA',
		'zns_phone'     => 'Số điện thoại hợp lệ (ZNS)',
		'manual'        => 'Phân nhóm thủ công',
	);

	/* -------------------------------------------------------------------------
	 * GROUPS (7.7 Đối tượng nhận - Phân nhóm)
	 * ---------------------------------------------------------------------- */

	public static function get_groups() {
		global $wpdb;
		$g_tbl = PGD_Zalo_DB::groups_table();
		$r_tbl = PGD_Zalo_DB::recipients_table();
		$rows  = $wpdb->get_results(
			"SELECT g.*, (SELECT COUNT(*) FROM {$r_tbl} r WHERE r.group_id = g.id AND r.status = 'active') AS member_count
			 FROM {$g_tbl} g ORDER BY g.id ASC",
			ARRAY_A
		);
		return array_map(
			function ( $row ) {
				return array(
					'id'              => (int) $row['id'],
					'code'            => $row['code'],
					'name'            => $row['name'],
					'description'     => $row['description'],
					'eligibilityRule' => $row['eligibility_rule'],
					'status'          => $row['status'],
					'memberCount'     => (int) $row['member_count'],
					'createdAt'       => $row['created_at'],
				);
			},
			$rows ?: array()
		);
	}

	public static function save_group( array $data, $id = 0 ) {
		global $wpdb;
		$name = sanitize_text_field( (string) ( $data['name'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_zalo_invalid', 'Tên nhóm không được để trống.', array( 'status' => 400 ) );
		}
		$code = sanitize_key( (string) ( $data['code'] ?? '' ) );
		if ( '' === $code ) {
			$code = 'GRP_' . strtoupper( substr( md5( $name . microtime( true ) ), 0, 6 ) );
		} else {
			$code = strtoupper( $code );
		}
		$rule = sanitize_key( (string) ( $data['eligibilityRule'] ?? 'all_followers' ) );
		if ( ! isset( self::RULE_LABELS[ $rule ] ) ) {
			$rule = 'all_followers';
		}
		$status = 'inactive' === sanitize_key( (string) ( $data['status'] ?? 'active' ) ) ? 'inactive' : 'active';

		$fields = array(
			'code'             => $code,
			'name'             => $name,
			'description'      => sanitize_text_field( (string) ( $data['description'] ?? '' ) ),
			'eligibility_rule' => $rule,
			'status'           => $status,
		);

		$tbl = PGD_Zalo_DB::groups_table();
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $fields, array( 'id' => absint( $id ) ) );
		} else {
			$wpdb->insert( $tbl, $fields );
			$id = (int) $wpdb->insert_id;
		}
		return array( 'id' => (int) $id );
	}

	public static function delete_group( $id ) {
		global $wpdb;
		$id = absint( $id );
		$wpdb->update( PGD_Zalo_DB::recipients_table(), array( 'group_id' => 0 ), array( 'group_id' => $id ) );
		return false !== $wpdb->delete( PGD_Zalo_DB::groups_table(), array( 'id' => $id ) );
	}

	/* -------------------------------------------------------------------------
	 * RECIPIENTS (7.7 Đối tượng nhận)
	 * ---------------------------------------------------------------------- */

	public static function get_recipients( array $args = array() ) {
		global $wpdb;
		$tbl   = PGD_Zalo_DB::recipients_table();
		$g_tbl = PGD_Zalo_DB::groups_table();

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['group_id'] ) && 'all' !== $args['group_id'] ) {
			$where[]  = 'r.group_id = %d';
			$params[] = absint( $args['group_id'] );
		}
		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$where[]  = 'r.status = %s';
			$params[] = sanitize_key( $args['status'] );
		}
		if ( ! empty( $args['channel'] ) && 'all' !== $args['channel'] ) {
			if ( 'zns' === $args['channel'] ) {
				$where[] = "r.zns_consent = 1 AND r.phone <> ''";
			} else {
				$where[] = "r.is_follower = 1 AND r.zalo_user_id <> ''";
			}
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(r.display_name LIKE %s OR r.phone LIKE %s OR r.zalo_user_id LIKE %s OR r.area LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$page      = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page  = min( 100, max( 1, absint( $args['per_page'] ?? 10 ) ) );
		$offset    = ( $page - 1 ) * $per_page;

		$count_sql = "SELECT COUNT(*) FROM {$tbl} r WHERE {$where_sql}";
		$total     = empty( $params ) ? (int) $wpdb->get_var( $count_sql ) : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );

		$query_sql = "SELECT r.*, COALESCE(g.name, '') AS group_name
			FROM {$tbl} r
			LEFT JOIN {$g_tbl} g ON g.id = r.group_id
			WHERE {$where_sql}
			ORDER BY r.id DESC
			LIMIT %d OFFSET %d";
		$q_params  = array_merge( $params, array( $per_page, $offset ) );
		$rows      = $wpdb->get_results( $wpdb->prepare( $query_sql, $q_params ), ARRAY_A );

		return array(
			'items'      => array_map( array( __CLASS__, 'format_recipient' ), $rows ?: array() ),
			'total'      => $total,
			'page'       => $page,
			'perPage'    => $per_page,
			'totalPages' => max( 1, (int) ceil( $total / $per_page ) ),
		);
	}

	private static function format_recipient( array $row ) {
		return array(
			'id'                => (int) $row['id'],
			'zaloUserId'        => $row['zalo_user_id'],
			'phone'             => $row['phone'],
			'displayName'       => $row['display_name'],
			'avatarUrl'         => $row['avatar_url'],
			'groupId'           => (int) $row['group_id'],
			'groupName'         => $row['group_name'] ?? '',
			'area'              => $row['area'],
			'isFollower'        => (bool) $row['is_follower'],
			'znsConsent'        => (bool) $row['zns_consent'],
			'eligibleOa'        => (bool) ( $row['is_follower'] && '' !== $row['zalo_user_id'] && 'active' === $row['status'] ),
			'eligibleZns'       => (bool) ( $row['zns_consent'] && '' !== $row['phone'] && 'active' === $row['status'] ),
			'status'            => $row['status'],
			'lastInteractionAt' => $row['last_interaction_at'],
			'lastSyncedAt'      => $row['last_synced_at'],
		);
	}

	public static function save_recipient( array $data, $id = 0 ) {
		global $wpdb;
		$display_name = sanitize_text_field( (string) ( $data['displayName'] ?? '' ) );
		$zalo_uid     = sanitize_text_field( (string) ( $data['zaloUserId'] ?? '' ) );
		$phone        = sanitize_text_field( (string) ( $data['phone'] ?? '' ) );

		if ( '' === $display_name ) {
			return new WP_Error( 'pgd_zalo_invalid', 'Tên người nhận không được để trống.', array( 'status' => 400 ) );
		}
		if ( '' === $zalo_uid && '' === $phone ) {
			return new WP_Error( 'pgd_zalo_invalid', 'Cần ít nhất Zalo User ID hoặc Số điện thoại.', array( 'status' => 400 ) );
		}

		$status = sanitize_key( (string) ( $data['status'] ?? 'active' ) );
		if ( ! in_array( $status, array( 'active', 'unfollowed', 'blocked' ), true ) ) {
			$status = 'active';
		}

		$fields = array(
			'zalo_user_id' => $zalo_uid,
			'phone'        => $phone,
			'display_name' => $display_name,
			'avatar_url'   => esc_url_raw( (string) ( $data['avatarUrl'] ?? '' ) ),
			'group_id'     => absint( $data['groupId'] ?? 0 ),
			'area'         => sanitize_text_field( (string) ( $data['area'] ?? '' ) ),
			'is_follower'  => ! empty( $data['isFollower'] ) ? 1 : 0,
			'zns_consent'  => isset( $data['znsConsent'] ) ? ( ! empty( $data['znsConsent'] ) ? 1 : 0 ) : 1,
			'status'       => $status,
		);

		$tbl = PGD_Zalo_DB::recipients_table();
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $fields, array( 'id' => absint( $id ) ) );
		} else {
			$wpdb->insert( $tbl, $fields );
			$id = (int) $wpdb->insert_id;
		}
		return array( 'id' => (int) $id );
	}

	public static function delete_recipient( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( PGD_Zalo_DB::recipients_table(), array( 'id' => absint( $id ) ) );
	}

	/**
	 * Sync OA followers + optionally import feedback citizen phones.
	 */
	public static function sync_followers() {
		global $wpdb;
		$res = PGD_Zalo_Client::fetch_followers( 0, 50 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$tbl          = PGD_Zalo_DB::recipients_table();
		$g_tbl        = PGD_Zalo_DB::groups_table();
		$default_grp  = (int) $wpdb->get_var( "SELECT id FROM {$g_tbl} WHERE code = 'GRP_FOLLOWERS' LIMIT 1" );
		$feedback_grp = (int) $wpdb->get_var( "SELECT id FROM {$g_tbl} WHERE code = 'GRP_FEEDBACK_CITIZENS' LIMIT 1" );
		$now          = current_time( 'Y-m-d H:i:s' );
		$synced       = 0;

		foreach ( $res['users'] as $u ) {
			$uid = sanitize_text_field( (string) $u['user_id'] );
			if ( '' === $uid ) {
				continue;
			}
			$existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tbl} WHERE zalo_user_id = %s LIMIT 1", $uid ) );
			$payload     = array(
				'zalo_user_id'   => $uid,
				'display_name'   => sanitize_text_field( (string) ( $u['display_name'] ?? 'Công dân Zalo' ) ),
				'avatar_url'     => esc_url_raw( (string) ( $u['avatar'] ?? '' ) ),
				'is_follower'    => 1,
				'status'         => 'active',
				'last_synced_at' => $now,
			);
			if ( ! empty( $u['phone'] ) ) {
				$payload['phone'] = sanitize_text_field( (string) $u['phone'] );
			}
			if ( ! empty( $u['area'] ) ) {
				$payload['area'] = sanitize_text_field( (string) $u['area'] );
			}
			if ( $existing_id > 0 ) {
				$wpdb->update( $tbl, $payload, array( 'id' => $existing_id ) );
			} else {
				$payload['group_id']    = $default_grp;
				$payload['zns_consent'] = 1;
				$wpdb->insert( $tbl, $payload );
			}
			++$synced;
		}

		// Also import unique sender phones from wp_pgd_feedbacks into GRP_FEEDBACK_CITIZENS.
		$fb_imported = 0;
		$fb_table    = $wpdb->prefix . 'pgd_feedbacks';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $fb_table ) ) === $fb_table ) {
			$fb_rows = $wpdb->get_results(
				"SELECT sender_name, sender_phone, area FROM {$fb_table} WHERE sender_phone <> '' GROUP BY sender_phone ORDER BY id DESC LIMIT 100",
				ARRAY_A
			);
			foreach ( $fb_rows ?: array() as $fb ) {
				$phone = sanitize_text_field( (string) $fb['sender_phone'] );
				$ex_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tbl} WHERE phone = %s LIMIT 1", $phone ) );
				if ( 0 === $ex_id ) {
					$wpdb->insert(
						$tbl,
						array(
							'phone'          => $phone,
							'display_name'   => sanitize_text_field( (string) $fb['sender_name'] ),
							'area'           => sanitize_text_field( (string) $fb['area'] ),
							'group_id'       => $feedback_grp,
							'is_follower'    => 0,
							'zns_consent'    => 1,
							'status'         => 'active',
							'last_synced_at' => $now,
						)
					);
					++$fb_imported;
				}
			}
		}

		return array(
			'ok'               => true,
			'sandbox'          => ! empty( $res['sandbox'] ),
			'followersSynced'  => $synced,
			'feedbackImported' => $fb_imported,
		);
	}

	/* -------------------------------------------------------------------------
	 * TEMPLATES (7.2 Mẫu thông báo)
	 * ---------------------------------------------------------------------- */

	public static function get_templates( array $args = array() ) {
		global $wpdb;
		$tbl    = PGD_Zalo_DB::templates_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['category'] ) && 'all' !== $args['category'] ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_key( $args['category'] );
		}
		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(name LIKE %s OR code LIKE %s OR title LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql  = 'SELECT * FROM ' . $tbl . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		$rows = empty( $params ) ? $wpdb->get_results( $sql, ARRAY_A ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		return array_map( array( __CLASS__, 'format_template' ), $rows ?: array() );
	}

	public static function get_template_by_id( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PGD_Zalo_DB::templates_table() . ' WHERE id = %d', absint( $id ) ), ARRAY_A );
		return $row ? self::format_template( $row ) : null;
	}

	private static function format_template( array $row ) {
		$vars = json_decode( (string) ( $row['variables_json'] ?? '[]' ), true );
		return array(
			'id'             => (int) $row['id'],
			'code'           => $row['code'],
			'name'           => $row['name'],
			'category'       => $row['category'],
			'categoryLabel'  => self::CATEGORY_LABELS[ $row['category'] ] ?? $row['category'],
			'channel'        => $row['channel'],
			'channelLabel'   => self::CHANNEL_LABELS[ $row['channel'] ] ?? $row['channel'],
			'zaloTemplateId' => $row['zalo_template_id'],
			'title'          => $row['title'],
			'content'        => $row['content'],
			'ctaText'        => $row['cta_text'],
			'ctaUrl'         => $row['cta_url'],
			'imageUrl'       => $row['image_url'],
			'variables'      => is_array( $vars ) ? $vars : array(),
			'status'         => $row['status'],
			'createdAt'      => $row['created_at'],
		);
	}

	public static function save_template( array $data, $id = 0 ) {
		global $wpdb;
		$name    = sanitize_text_field( (string) ( $data['name'] ?? '' ) );
		$content = self::html_to_zalo_text( (string) ( $data['content'] ?? '' ) );
		if ( '' === $name || '' === $content ) {
			return new WP_Error( 'pgd_zalo_invalid', 'Tên mẫu và nội dung không được để trống.', array( 'status' => 400 ) );
		}

		$cat = sanitize_key( (string) ( $data['category'] ?? 'admin' ) );
		if ( ! isset( self::CATEGORY_LABELS[ $cat ] ) ) {
			$cat = 'admin';
		}
		$channel = sanitize_key( (string) ( $data['channel'] ?? 'oa_cs' ) );
		if ( ! isset( self::CHANNEL_LABELS[ $channel ] ) ) {
			$channel = 'oa_cs';
		}
		$code = sanitize_text_field( (string) ( $data['code'] ?? '' ) );
		if ( '' === $code ) {
			$code = 'TPL_' . strtoupper( substr( md5( $name . microtime( true ) ), 0, 6 ) );
		}
		$status = sanitize_key( (string) ( $data['status'] ?? 'active' ) );
		if ( ! in_array( $status, array( 'active', 'draft', 'inactive' ), true ) ) {
			$status = 'active';
		}

		preg_match_all( '/\{\{([a-zA-Z0-9_]+)\}\}/', $content, $matches );
		$vars = array_values( array_unique( $matches[1] ?? array() ) );

		$fields = array(
			'code'             => $code,
			'name'             => $name,
			'category'         => $cat,
			'channel'          => $channel,
			'zalo_template_id' => sanitize_text_field( (string) ( $data['zaloTemplateId'] ?? '' ) ),
			'title'            => sanitize_text_field( (string) ( $data['title'] ?? $name ) ),
			'content'          => $content,
			'cta_text'         => sanitize_text_field( (string) ( $data['ctaText'] ?? '' ) ),
			'cta_url'          => esc_url_raw( (string) ( $data['ctaUrl'] ?? '' ) ),
			'image_url'        => esc_url_raw( (string) ( $data['imageUrl'] ?? '' ) ),
			'variables_json'   => wp_json_encode( $vars ),
			'status'           => $status,
		);

		$tbl = PGD_Zalo_DB::templates_table();
		if ( $id > 0 ) {
			$wpdb->update( $tbl, $fields, array( 'id' => absint( $id ) ) );
		} else {
			$wpdb->insert( $tbl, $fields );
			$id = (int) $wpdb->insert_id;
		}
		return array( 'id' => (int) $id );
	}

	public static function delete_template( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( PGD_Zalo_DB::templates_table(), array( 'id' => absint( $id ) ) );
	}

	public static function html_to_zalo_text( $raw ) {
		$s = (string) $raw;
		if ( false !== strpos( $s, '<' ) ) {
			$s = preg_replace( '/<li[^>]*>/i', "\n- ", $s );
			$s = preg_replace( '/<\/(p|div|li|h[1-6])>/i', "\n", $s );
			$s = preg_replace( '/<br\s*\/?>/i', "\n", $s );
			$s = wp_strip_all_tags( $s );
			$s = html_entity_decode( $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$s = preg_replace( "/\n{3,}/", "\n\n", $s );
		}
		return trim( $s );
	}

	public static function render_template_text( $content, array $vars ) {
		$content = self::html_to_zalo_text( $content );
		$friendly_map = array(
			'ten_nguoi_nhan' => '[Tên người nhận]',
			'tieu_de'        => '[Tiêu đề]',
			'thoi_gian'      => '[Thời gian]',
			'dia_diem'       => '[Địa điểm]',
			'noi_dung'       => '[Nội dung]',
			'ma_ho_so'       => '[Mã hồ sơ]',
			'trang_thai'     => '[Trạng thái]',
			'ket_qua'        => '[Kết quả]',
			'link_tra_cuu'   => '[Link tra cứu]',
		);
		$search  = array();
		$replace = array();
		foreach ( $vars as $k => $v ) {
			$search[]  = '{{' . $k . '}}';
			$replace[] = (string) $v;
			if ( isset( $friendly_map[ $k ] ) ) {
				$search[]  = $friendly_map[ $k ];
				$replace[] = (string) $v;
			}
		}
		return str_replace( $search, $replace, (string) $content );
	}

	/* -------------------------------------------------------------------------
	 * SEND CAMPAIGN (7.3 Gửi thông báo)
	 * ---------------------------------------------------------------------- */

	public static function send_campaign( array $data ) {
		global $wpdb;
		$title       = sanitize_text_field( (string) ( $data['campaignTitle'] ?? '' ) );
		$category    = sanitize_key( (string) ( $data['category'] ?? 'admin' ) );
		$channel     = sanitize_key( (string) ( $data['channel'] ?? 'oa_cs' ) );
		$template_id = absint( $data['templateId'] ?? 0 );
		$group_id    = absint( $data['groupId'] ?? 0 );
		$custom_msg  = self::html_to_zalo_text( (string) ( $data['customContent'] ?? '' ) );
		$vars_input  = is_array( $data['variables'] ?? null ) ? $data['variables'] : array();
		$manual_list = array_filter( array_map( 'absint', (array) ( $data['recipientIds'] ?? array() ) ) );

		$tpl = $template_id > 0 ? self::get_template_by_id( $template_id ) : null;
		if ( '' === $title ) {
			$title = $tpl ? $tpl['name'] : 'Thông báo Zalo OA';
		}

		$r_tbl  = PGD_Zalo_DB::recipients_table();
		$where  = array( "status = 'active'" );
		$params = array();

		if ( 'zns' === $channel ) {
			$where[] = "zns_consent = 1 AND phone <> ''";
		} else {
			$where[] = "is_follower = 1 AND zalo_user_id <> ''";
		}

		if ( ! empty( $manual_list ) ) {
			$in_sql   = implode( ',', $manual_list );
			$where[]  = "id IN ({$in_sql})";
		} elseif ( $group_id > 0 ) {
			$where[]  = 'group_id = %d';
			$params[] = $group_id;
		}

		$sql        = "SELECT * FROM {$r_tbl} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT 200';
		$recipients = empty( $params ) ? $wpdb->get_results( $sql, ARRAY_A ) : $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		if ( empty( $recipients ) ) {
			return new WP_Error( 'pgd_zalo_no_recipients', 'Không có đối tượng nhận hợp lệ cho kênh gửi đã chọn.', array( 'status' => 400 ) );
		}

		$sent_count   = 0;
		$failed_count = 0;

		foreach ( $recipients as $r ) {
			$vars = array_merge(
				$vars_input,
				array(
					'ten_nguoi_nhan' => $r['display_name'] ?: 'Quý công dân',
					'tieu_de'        => $title,
				)
			);
			$raw_text = '' !== trim( $custom_msg ) ? $custom_msg : ( $tpl['content'] ?? $title );
			$text     = self::render_template_text( $raw_text, $vars );
			$target   = ( 'zns' === $channel ) ? $r['phone'] : $r['zalo_user_id'];

			$send_res = PGD_Zalo_Client::send_message(
				$channel,
				$target,
				array(
					'text'             => $text,
					'zalo_template_id' => $tpl['zaloTemplateId'] ?? '',
					'template_data'    => $vars,
				)
			);

			self::insert_log(
				array(
					'campaign_title'  => $title,
					'category'        => $category,
					'channel'         => $channel,
					'template_id'     => $template_id,
					'recipient_id'    => (int) $r['id'],
					'recipient_name'  => $r['display_name'],
					'target_address'  => $target,
					'status'          => ! empty( $send_res['ok'] ) ? 'sent' : 'failed',
					'zalo_msg_id'     => $send_res['msg_id'] ?? '',
					'error_code'      => $send_res['error_code'] ?? '',
					'error_message'   => $send_res['error_message'] ?? '',
					'is_sandbox'      => ! empty( $send_res['sandbox'] ) ? 1 : 0,
					'payload_json'    => wp_json_encode( $send_res['payload'] ?? array() ),
					'response_json'   => wp_json_encode( $send_res['response'] ?? array() ),
				)
			);

			if ( ! empty( $send_res['ok'] ) ) {
				++$sent_count;
			} else {
				++$failed_count;
			}
		}

		return array(
			'ok'          => true,
			'total'       => count( $recipients ),
			'sentCount'   => $sent_count,
			'failedCount' => $failed_count,
		);
	}

	/* -------------------------------------------------------------------------
	 * FEEDBACK NOTIFICATIONS (7.4 Thông báo phản ánh)
	 * ---------------------------------------------------------------------- */

	public static function handle_feedback_created( $feedback ) {
		// Submitted feedback is pending moderation; auto notify triggers when verified/received or resolved.
		if ( ! is_array( $feedback ) ) {
			return;
		}
		if ( 'received' === ( $feedback['processStatus'] ?? '' ) ) {
			self::auto_notify_feedback( $feedback, 'received' );
		}
	}

	public static function handle_feedback_updated( $updated, $previous ) {
		if ( ! is_array( $updated ) || ! is_array( $previous ) ) {
			return;
		}
		$prev_mod  = $previous['moderationStatus'] ?? '';
		$next_mod  = $updated['moderationStatus'] ?? '';
		$prev_proc = $previous['processStatus'] ?? '';
		$next_proc = $updated['processStatus'] ?? '';

		if ( 'verified' === $next_mod && 'verified' !== $prev_mod ) {
			self::auto_notify_feedback( $updated, 'received' );
		} elseif ( 'received' === $next_proc && 'submitted' === $prev_proc ) {
			self::auto_notify_feedback( $updated, 'received' );
		}

		if ( in_array( $next_proc, array( 'resolved', 'rejected' ), true ) && $next_proc !== $prev_proc ) {
			self::auto_notify_feedback( $updated, 'resolved' );
		}
	}

	private static function auto_notify_feedback( array $feedback, $event_type ) {
		$settings = PGD_Zalo_Client::get_settings();
		if ( 'received' === $event_type && empty( $settings['auto_notify_feedback_received'] ) ) {
			return;
		}
		if ( 'resolved' === $event_type && empty( $settings['auto_notify_feedback_resolved'] ) ) {
			return;
		}
		if ( empty( $feedback['senderPhone'] ) ) {
			return;
		}
		$tpl_id = 'received' === $event_type
			? absint( $settings['feedback_received_template_id'] ?? 0 )
			: absint( $settings['feedback_resolved_template_id'] ?? 0 );

		self::send_feedback_notification( $feedback, $event_type, $tpl_id );
	}

	public static function send_feedback_notification( array $feedback, $event_type = 'received', $template_id = 0 ) {
		global $wpdb;
		$phone = trim( (string) ( $feedback['senderPhone'] ?? '' ) );
		if ( '' === $phone ) {
			return new WP_Error( 'pgd_zalo_no_phone', 'Phản ánh này chưa có số điện thoại người gửi.', array( 'status' => 400 ) );
		}

		if ( $template_id <= 0 ) {
			$code        = 'received' === $event_type ? 'TPL_PA_RECEIVED' : 'TPL_PA_RESOLVED';
			$template_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . PGD_Zalo_DB::templates_table() . ' WHERE code = %s LIMIT 1', $code ) );
		}
		$tpl     = $template_id > 0 ? self::get_template_by_id( $template_id ) : null;
		$channel = $tpl['channel'] ?? 'zns';
		if ( 'zns' !== $channel ) {
			$channel = 'zns';
		}

		$status_label = 'resolved' === ( $feedback['processStatus'] ?? '' ) ? 'Đã giải quyết' : ( 'rejected' === ( $feedback['processStatus'] ?? '' ) ? 'Đã từ chối' : 'Đã tiếp nhận' );
		$resp_plain   = self::html_to_zalo_text( (string) ( $feedback['responseContent'] ?? '' ) );
		$short_result = '' !== $resp_plain ? mb_substr( $resp_plain, 0, 120, 'UTF-8' ) . ( mb_strlen( $resp_plain, 'UTF-8' ) > 120 ? '...' : '' ) : 'Đã có kết quả xử lý.';

		$sys_cfg = class_exists( 'PGD_Sys_Repo' ) ? PGD_Sys_Repo::get_system_settings() : array();
		$fe_base = trim( (string) ( $sys_cfg['frontend_url'] ?? '' ) );
		if ( '' === $fe_base ) {
			$fe_base = trim( (string) get_option( 'pgd_frontend_url', '' ) );
		}
		if ( '' === $fe_base ) {
			$wp_home = home_url();
			$host    = (string) wp_parse_url( $wp_home, PHP_URL_HOST );
			$is_loc  = '' === $host || false !== strpos( $host, 'localhost' ) || false !== strpos( $host, '.local' ) || '127.0.0.1' === $host;
			$fe_base = $is_loc ? 'http://localhost:3000' : $wp_home;
		}
		$fe_base    = rtrim( (string) apply_filters( 'pgd_frontend_url', $fe_base ), '/' );
		$lookup_url = $fe_base . '/phan-anh';

		$vars = array(
			'ten_nguoi_nhan' => $feedback['senderName'] ?? 'Quý công dân',
			'ma_ho_so'       => $feedback['ticketCode'] ?? '',
			'tieu_de'        => $feedback['title'] ?? '',
			'trang_thai'     => $status_label,
			'ket_qua'        => $short_result,
			'link_tra_cuu'   => $lookup_url,
		);

		$default_msg = 'received' === $event_type
			? "THÔNG BÁO TIẾP NHẬN PHẢN ÁNH - UBND XÃ PHÚ GIÁO\nChào [Tên người nhận], phản ánh mã [Mã hồ sơ] (\"[Tiêu đề]\") đã được tiếp nhận xử lý.\nTra cứu tiến độ tại: [Link tra cứu]"
			: "THÔNG BÁO KẾT QUẢ XỬ LÝ PHẢN ÁNH - UBND XÃ PHÚ GIÁO\nChào [Tên người nhận], phản ánh mã [Mã hồ sơ] (\"[Tiêu đề]\") đã có kết quả ([Trạng thái]).\nVui lòng xem chi tiết kết quả và tài liệu đính kèm tại: [Link tra cứu]";
		$text = self::render_template_text( $tpl['content'] ?? $default_msg, $vars );

		// If this citizen phone is also an active OA follower, prefer free OA message; otherwise send ZNS by phone.
		$r_tbl   = PGD_Zalo_DB::recipients_table();
		$zalo_uid = (string) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT zalo_user_id FROM {$r_tbl} WHERE phone = %s AND is_follower = 1 AND zalo_user_id <> '' AND status = 'active' LIMIT 1",
				$phone
			)
		);
		if ( '' !== $zalo_uid ) {
			$channel = 'oa_cs';
			$target  = $zalo_uid;
		} else {
			$target = $phone;
		}

		$zns_data = array(
			'ten_nguoi_nhan' => mb_substr( (string) $vars['ten_nguoi_nhan'], 0, 30, 'UTF-8' ),
			'ma_ho_so'       => mb_substr( (string) $vars['ma_ho_so'], 0, 30, 'UTF-8' ),
			'tieu_de'        => mb_substr( (string) $vars['tieu_de'], 0, 100, 'UTF-8' ),
			'trang_thai'     => mb_substr( (string) $vars['trang_thai'], 0, 30, 'UTF-8' ),
			'ket_qua'        => mb_substr( (string) $vars['ket_qua'], 0, 120, 'UTF-8' ),
			'link_tra_cuu'   => $lookup_url,
		);

		$res = PGD_Zalo_Client::send_message(
			$channel,
			$target,
			array(
				'text'             => $text,
				'zalo_template_id' => $tpl['zaloTemplateId'] ?? ( 'received' === $event_type ? 'ZNS_PA_RECEIVED_DEMO' : 'ZNS_PA_RESOLVED_DEMO' ),
				'template_data'    => $zns_data,
				'tracking_id'      => $feedback['ticketCode'] ?? '',
			)
		);

		$log_id = self::insert_log(
			array(
				'campaign_title'  => 'received' === $event_type ? 'Thông báo tiếp nhận phản ánh' : 'Thông báo kết quả xử lý phản ánh',
				'category'        => 'feedback',
				'channel'         => $channel,
				'template_id'     => $template_id,
				'recipient_id'    => 0,
				'recipient_name'  => $feedback['senderName'] ?? '',
				'target_address'  => $phone,
				'feedback_id'     => absint( $feedback['id'] ?? 0 ),
				'feedback_ticket' => $feedback['ticketCode'] ?? '',
				'status'          => ! empty( $res['ok'] ) ? 'sent' : 'failed',
				'zalo_msg_id'     => $res['msg_id'] ?? '',
				'error_code'      => $res['error_code'] ?? '',
				'error_message'   => $res['error_message'] ?? '',
				'is_sandbox'      => ! empty( $res['sandbox'] ) ? 1 : 0,
				'payload_json'    => wp_json_encode( $res['payload'] ?? array() ),
				'response_json'   => wp_json_encode( $res['response'] ?? array() ),
			)
		);

		return array(
			'ok'     => ! empty( $res['ok'] ),
			'logId'  => $log_id,
			'result' => $res,
		);
	}

	/* -------------------------------------------------------------------------
	 * LOGS (7.5 Lịch sử gửi)
	 * ---------------------------------------------------------------------- */

	public static function insert_log( array $data ) {
		global $wpdb;
		$wpdb->insert(
			PGD_Zalo_DB::logs_table(),
			array(
				'campaign_title'  => sanitize_text_field( (string) ( $data['campaign_title'] ?? '' ) ),
				'category'        => sanitize_key( (string) ( $data['category'] ?? 'admin' ) ),
				'channel'         => sanitize_key( (string) ( $data['channel'] ?? 'oa_cs' ) ),
				'template_id'     => absint( $data['template_id'] ?? 0 ),
				'recipient_id'    => absint( $data['recipient_id'] ?? 0 ),
				'recipient_name'  => sanitize_text_field( (string) ( $data['recipient_name'] ?? '' ) ),
				'target_address'  => sanitize_text_field( (string) ( $data['target_address'] ?? '' ) ),
				'feedback_id'     => absint( $data['feedback_id'] ?? 0 ),
				'feedback_ticket' => sanitize_text_field( (string) ( $data['feedback_ticket'] ?? '' ) ),
				'status'          => sanitize_key( (string) ( $data['status'] ?? 'sent' ) ),
				'zalo_msg_id'     => sanitize_text_field( (string) ( $data['zalo_msg_id'] ?? '' ) ),
				'error_code'      => sanitize_text_field( (string) ( $data['error_code'] ?? '' ) ),
				'error_message'   => sanitize_text_field( (string) ( $data['error_message'] ?? '' ) ),
				'is_sandbox'      => ! empty( $data['is_sandbox'] ) ? 1 : 0,
				'payload_json'    => (string) ( $data['payload_json'] ?? '{}' ),
				'response_json'   => (string) ( $data['response_json'] ?? '{}' ),
				'sent_at'         => current_time( 'Y-m-d H:i:s' ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function get_logs( array $args = array() ) {
		global $wpdb;
		$tbl    = PGD_Zalo_DB::logs_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['category'] ) && 'all' !== $args['category'] ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_key( $args['category'] );
		}
		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}
		if ( ! empty( $args['channel'] ) && 'all' !== $args['channel'] ) {
			$where[]  = 'channel = %s';
			$params[] = sanitize_key( $args['channel'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(campaign_title LIKE %s OR recipient_name LIKE %s OR target_address LIKE %s OR feedback_ticket LIKE %s OR error_message LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$page      = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page  = min( 100, max( 1, absint( $args['per_page'] ?? 10 ) ) );
		$offset    = ( $page - 1 ) * $per_page;

		$count_sql = "SELECT COUNT(*) FROM {$tbl} WHERE {$where_sql}";
		$total     = empty( $params ) ? (int) $wpdb->get_var( $count_sql ) : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );

		$query_sql = "SELECT * FROM {$tbl} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
		$rows      = $wpdb->get_results( $wpdb->prepare( $query_sql, array_merge( $params, array( $per_page, $offset ) ) ), ARRAY_A );

		return array(
			'items'      => array_map( array( __CLASS__, 'format_log' ), $rows ?: array() ),
			'total'      => $total,
			'page'       => $page,
			'perPage'    => $per_page,
			'totalPages' => max( 1, (int) ceil( $total / $per_page ) ),
		);
	}

	private static function format_log( array $row ) {
		return array(
			'id'             => (int) $row['id'],
			'campaignTitle'  => $row['campaign_title'],
			'category'       => $row['category'],
			'categoryLabel'  => self::CATEGORY_LABELS[ $row['category'] ] ?? $row['category'],
			'channel'        => $row['channel'],
			'channelLabel'   => self::CHANNEL_LABELS[ $row['channel'] ] ?? $row['channel'],
			'templateId'     => (int) $row['template_id'],
			'recipientName'  => $row['recipient_name'],
			'targetAddress'  => $row['target_address'],
			'feedbackId'     => (int) $row['feedback_id'],
			'feedbackTicket' => $row['feedback_ticket'],
			'status'         => $row['status'],
			'zaloMsgId'      => $row['zalo_msg_id'],
			'errorCode'      => $row['error_code'],
			'errorMessage'   => $row['error_message'],
			'isSandbox'      => (bool) $row['is_sandbox'],
			'payloadJson'    => $row['payload_json'],
			'responseJson'   => $row['response_json'],
			'sentAt'         => $row['sent_at'],
		);
	}

	public static function retry_log( $log_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PGD_Zalo_DB::logs_table() . ' WHERE id = %d', absint( $log_id ) ), ARRAY_A );
		if ( ! $row ) {
			return new WP_Error( 'pgd_zalo_not_found', 'Không tìm thấy bản ghi lịch sử.', array( 'status' => 404 ) );
		}
		$payload = json_decode( (string) $row['payload_json'], true );
		$res     = PGD_Zalo_Client::send_message( $row['channel'], $row['target_address'], is_array( $payload ) ? $payload : array() );

		$wpdb->update(
			PGD_Zalo_DB::logs_table(),
			array(
				'status'        => ! empty( $res['ok'] ) ? 'sent' : 'failed',
				'zalo_msg_id'   => $res['msg_id'] ?? '',
				'error_code'    => $res['error_code'] ?? '',
				'error_message' => $res['error_message'] ?? '',
				'is_sandbox'    => ! empty( $res['sandbox'] ) ? 1 : 0,
				'response_json' => wp_json_encode( $res['response'] ?? array() ),
				'sent_at'       => current_time( 'Y-m-d H:i:s' ),
			),
			array( 'id' => absint( $log_id ) )
		);
		return array(
			'ok'     => ! empty( $res['ok'] ),
			'result' => $res,
		);
	}

	/* -------------------------------------------------------------------------
	 * STATS (7.6 Thống kê tương tác)
	 * ---------------------------------------------------------------------- */

	public static function get_stats() {
		global $wpdb;
		$l_tbl = PGD_Zalo_DB::logs_table();
		$r_tbl = PGD_Zalo_DB::recipients_table();

		$total_sent   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$l_tbl} WHERE status = 'sent'" );
		$total_failed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$l_tbl} WHERE status = 'failed'" );
		$total_all    = $total_sent + $total_failed;
		$success_rate = $total_all > 0 ? round( ( $total_sent / $total_all ) * 100, 1 ) : 0;

		$followers_active = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$r_tbl} WHERE is_follower = 1 AND status = 'active'" );
		$zns_eligible     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$r_tbl} WHERE zns_consent = 1 AND phone <> '' AND status = 'active'" );

		$by_category_raw = $wpdb->get_results(
			"SELECT category,
				SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_cnt,
				SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_cnt
			 FROM {$l_tbl} GROUP BY category",
			ARRAY_A
		);
		$by_category = array();
		foreach ( self::CATEGORY_LABELS as $k => $label ) {
			$by_category[ $k ] = array( 'category' => $k, 'label' => $label, 'sent' => 0, 'failed' => 0 );
		}
		foreach ( $by_category_raw ?: array() as $row ) {
			$k = $row['category'];
			if ( isset( $by_category[ $k ] ) ) {
				$by_category[ $k ]['sent']   = (int) $row['sent_cnt'];
				$by_category[ $k ]['failed'] = (int) $row['failed_cnt'];
			}
		}

		$daily_raw = $wpdb->get_results(
			"SELECT DATE(sent_at) AS d,
				SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_cnt,
				SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_cnt
			 FROM {$l_tbl}
			 WHERE sent_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
			 GROUP BY DATE(sent_at)
			 ORDER BY d ASC",
			ARRAY_A
		);

		$settings = PGD_Zalo_Client::get_settings();

		return array(
			'summary'    => array(
				'totalAll'        => $total_all,
				'totalSent'       => $total_sent,
				'totalFailed'     => $total_failed,
				'successRate'     => $success_rate,
				'followersActive' => $followers_active,
				'znsEligible'     => $zns_eligible,
				'webhookEvents'   => (int) ( $settings['webhook_events_count'] ?? 0 ),
				'lastWebhookAt'   => $settings['last_webhook_at'] ?? '',
				'sandboxMode'     => ! empty( $settings['sandbox_mode'] ),
			),
			'byCategory' => array_values( $by_category ),
			'daily'      => array_map(
				function ( $r ) {
					return array(
						'date'   => $r['d'],
						'sent'   => (int) $r['sent_cnt'],
						'failed' => (int) $r['failed_cnt'],
					);
				},
				$daily_raw ?: array()
			),
		);
	}

	/* -------------------------------------------------------------------------
	 * WEBHOOK EVENT HANDLER
	 * ---------------------------------------------------------------------- */

	public static function handle_webhook_event( array $payload ) {
		global $wpdb;
		$event = sanitize_key( (string) ( $payload['event_name'] ?? '' ) );
		$uid   = sanitize_text_field( (string) ( $payload['follower']['id'] ?? ( $payload['sender']['id'] ?? '' ) ) );
		$tbl   = PGD_Zalo_DB::recipients_table();
		$now   = current_time( 'Y-m-d H:i:s' );

		if ( '' !== $uid ) {
			$existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tbl} WHERE zalo_user_id = %s LIMIT 1", $uid ) );
			if ( 'follow' === $event ) {
				if ( $existing_id > 0 ) {
					$wpdb->update( $tbl, array( 'is_follower' => 1, 'status' => 'active', 'last_interaction_at' => $now ), array( 'id' => $existing_id ) );
				} else {
					$g_id = (int) $wpdb->get_var( 'SELECT id FROM ' . PGD_Zalo_DB::groups_table() . " WHERE code = 'GRP_FOLLOWERS' LIMIT 1" );
					$wpdb->insert(
						$tbl,
						array(
							'zalo_user_id'        => $uid,
							'display_name'        => 'Zalo User ' . substr( $uid, -6 ),
							'group_id'            => $g_id,
							'is_follower'         => 1,
							'zns_consent'         => 1,
							'status'              => 'active',
							'last_interaction_at' => $now,
						)
					);
				}
			} elseif ( 'unfollow' === $event && $existing_id > 0 ) {
				$wpdb->update( $tbl, array( 'is_follower' => 0, 'status' => 'unfollowed', 'last_interaction_at' => $now ), array( 'id' => $existing_id ) );
			} elseif ( $existing_id > 0 ) {
				$wpdb->update( $tbl, array( 'last_interaction_at' => $now ), array( 'id' => $existing_id ) );
			}
		}

		$settings = PGD_Zalo_Client::get_settings();
		PGD_Zalo_Client::update_settings(
			array(
				'webhook_events_count' => (int) ( $settings['webhook_events_count'] ?? 0 ) + 1,
				'last_webhook_at'      => $now,
			)
		);
	}
}
