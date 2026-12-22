<?php
/**
 * Repository for Group 6: Quản lý xử lý phản ánh.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Feedback_Repo {

	const FIELD_LABELS = array(
		'infrastructure'   => 'Hạ tầng - Giao thông',
		'environment'      => 'Môi trường - Đô thị',
		'security'         => 'An ninh trật tự',
		'admin'            => 'Hành chính công',
		'education_health' => 'Giáo dục - Y tế',
		'other'            => 'Lĩnh vực khác',
	);

	const PRIORITY_LABELS = array(
		'low'    => 'Thấp',
		'normal' => 'Bình thường',
		'high'   => 'Cao',
		'urgent' => 'Khẩn cấp',
	);

	const MODERATION_LABELS = array(
		'pending'  => 'Chờ kiểm duyệt',
		'verified' => 'Đã tiếp nhận',
		'rejected' => 'Đã từ chối',
		'spam'     => 'Spam / Không hợp lệ',
	);

	const PROCESS_LABELS = array(
		'submitted'  => 'Đã gửi',
		'received'   => 'Đã tiếp nhận',
		'processing' => 'Đang xử lý',
		'resolved'   => 'Đã giải quyết',
		'rejected'   => 'Đã từ chối',
		'closed'     => 'Đã đóng',
	);

	const HANDLER_TYPES = array(
		'cho_tiep_nhan' => 'Chờ cán bộ tiếp nhận',
		'truong_ap'   => 'Trưởng ấp',
		'chinh_quyen' => 'Chính quyền',
	);

	public static function get_hamlet_leader( $area ) {
		$key = self::normalize_area_name( $area );
		foreach ( self::get_hamlet_leaders_list() as $leader ) {
			if ( self::normalize_area_name( $leader['area'] ) === $key ) {
				return $leader;
			}
		}
		return null;
	}

	public static function get_hamlet_leaders_list() {
		$leaders = array();
		foreach ( get_users( array( 'role' => 'pgd_hamlet_leader', 'number' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $user ) {
			if ( 'locked' === get_user_meta( $user->ID, 'pgd_account_status', true ) ) {
				continue;
			}
			$area = trim( (string) get_user_meta( $user->ID, 'pgd_hamlet_area', true ) );
			if ( '' === $area ) {
				continue;
			}
			$leaders[] = array(
				'userId' => (int) $user->ID,
				'area'   => $area,
				'name'   => (string) $user->display_name,
				'phone'  => (string) get_user_meta( $user->ID, 'pgd_phone', true ),
			);
		}
		return $leaders;
	}

	private static function normalize_area_name( $area ) {
		return trim( preg_replace( '/\s+/', ' ', mb_strtolower( remove_accents( (string) $area ), 'UTF-8' ) ) );
	}

	public static function normalize_process_status( $status ) {
		$s = sanitize_key( (string) $status );
		if ( 'new' === $s || '' === $s ) {
			return 'submitted';
		}
		if ( 'assigned' === $s ) {
			return 'processing';
		}
		return isset( self::PROCESS_LABELS[ $s ] ) ? $s : 'submitted';
	}

	const DEFAULT_AREAS = array(
		'Ấp 1', 'Ấp 2', 'Ấp 3', 'Ấp 4', 'Ấp 5', 'Ấp 6', 'Ấp 8', 'Ấp 9',
		'Ấp Bàu Trứ', 'Ấp Bình An', 'Ấp Bình Thắng', 'Ấp Bình Tiến',
		'Ấp Cây Cam', 'Ấp Đồng Sen', 'Ấp Nước Vàng', 'Ấp Tam Lập', 'Ấp Tân Thịnh',
		'Khu vực khác',
	);

	public static function get_area_options() {
		global $wpdb;
		$hamlets_table = $wpdb->prefix . 'pgd_hamlets';
		$exists        = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $hamlets_table ) );
		if ( $exists === $hamlets_table ) {
			$names = $wpdb->get_col( "SELECT name FROM {$hamlets_table} ORDER BY name ASC" );
			if ( ! empty( $names ) ) {
				natsort( $names );
				$list = array_values( array_unique( array_map( 'strval', $names ) ) );
				if ( ! in_array( 'Khu vực khác', $list, true ) ) {
					$list[] = 'Khu vực khác';
				}
				return $list;
			}
		}
		return self::DEFAULT_AREAS;
	}

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table = PGD_Feedback_DB::table();
		$where = array( '1=1' );
		$vals  = array();

		if ( ! empty( $args['field'] ) && 'all' !== $args['field'] ) {
			$where[] = 'field = %s';
			$vals[]  = sanitize_key( $args['field'] );
		}
		if ( ! empty( $args['area'] ) && 'all' !== $args['area'] ) {
			$where[] = 'area = %s';
			$vals[]  = sanitize_text_field( $args['area'] );
		}
		if ( ! empty( $args['priority'] ) && 'all' !== $args['priority'] ) {
			$where[] = 'priority = %s';
			$vals[]  = sanitize_key( $args['priority'] );
		}
		if ( ! empty( $args['handler_type'] ) && 'all' !== $args['handler_type'] ) {
			$where[] = 'handler_type = %s';
			$vals[]  = sanitize_key( $args['handler_type'] );
		}
		if ( ! empty( $args['moderation_status'] ) && 'all' !== $args['moderation_status'] ) {
			$where[] = 'moderation_status = %s';
			$vals[]  = sanitize_key( $args['moderation_status'] );
		}
		if ( ! empty( $args['process_status'] ) && 'all' !== $args['process_status'] ) {
			$where[] = 'process_status = %s';
			$vals[]  = sanitize_key( $args['process_status'] );
		}
		if ( ! empty( $args['government_scope'] ) ) {
			$where[] = "(handler_type = 'chinh_quyen' OR (handler_type = 'truong_ap' AND process_status IN ('resolved', 'closed')))";
		}
		if ( ! empty( $args['only_public' ] ) ) {
			$where[] = "moderation_status = 'verified' AND process_status IN ('resolved', 'closed')";
		}
		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[] = '(ticket_code LIKE %s OR title LIKE %s OR sender_name LIKE %s OR area LIKE %s OR address_detail LIKE %s)';
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		if ( ! empty( $vals ) ) {
			$sql = $wpdb->prepare( $sql, $vals );
		}
		$rows  = $wpdb->get_results( $sql, ARRAY_A );
		$items = is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
		if ( ! empty( $args['only_public'] ) ) {
			foreach ( $items as &$it ) {
				$it['senderPhone'] = '';
				$it['senderEmail'] = '';
			}
		}
		return $items;
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Feedback_DB::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function lookup( $code, $only_public = true ) {
		global $wpdb;
		$table = PGD_Feedback_DB::table();
		$clean = sanitize_text_field( trim( (string) $code ) );
		if ( '' === $clean ) {
			return array();
		}
		$clean_phone = preg_replace( '/[\s.\-]+/', '', $clean );
		$rows        = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE (ticket_code = %s OR sender_phone = %s OR sender_phone = %s) AND moderation_status != 'spam' ORDER BY id DESC LIMIT 20",
				$clean,
				$clean,
				$clean_phone
			),
			ARRAY_A
		);
		$items = is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
		if ( $only_public ) {
			foreach ( $items as &$it ) {
				$it['senderName']     = '';
				$it['senderPhone']    = '';
				$it['senderEmail']    = '';
				$it['moderationNote'] = '';
			}
			unset( $it );
		}
		return $items;
	}

	public static function create( array $data ) {
		global $wpdb;

		$idempotency_key = sanitize_text_field( trim( (string) ( $data['idempotencyKey'] ?? $data['idempotency_key'] ?? '' ) ) );
		if ( strlen( $idempotency_key ) > 64 ) {
			return new WP_Error( 'pgd_invalid_idempotency', 'Khóa giao dịch không hợp lệ.', array( 'status' => 400 ) );
		}
		if ( '' !== $idempotency_key ) {
			$existing_row = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM " . PGD_Feedback_DB::table() . " WHERE idempotency_key = %s LIMIT 1", $idempotency_key ),
				ARRAY_A
			);
			if ( $existing_row ) {
				return self::format_row( $existing_row );
			}
		}

		$sender_name  = sanitize_text_field( trim( (string) ( $data['senderName'] ?? '' ) ) );
		$sender_phone = preg_replace( '/[\s.\-]+/', '', sanitize_text_field( trim( (string) ( $data['senderPhone'] ?? '' ) ) ) );
		$raw_email    = trim( (string) ( $data['senderEmail'] ?? '' ) );
		$sender_email = '' !== $raw_email ? sanitize_email( $raw_email ) : '';
		$area         = sanitize_text_field( trim( (string) ( $data['area'] ?? '' ) ) );
		$addr_detail  = sanitize_text_field( trim( (string) ( $data['addressDetail'] ?? '' ) ) );
		$raw_consent  = sanitize_text_field( trim( (string) ( $data['consentAt'] ?? $data['consent_at'] ?? '' ) ) );
		$consent_ts   = '' !== $raw_consent ? strtotime( $raw_consent ) : false;
		$consent_at   = false !== $consent_ts ? wp_date( 'Y-m-d H:i:s', $consent_ts ) : null;
		$latitude     = isset( $data['latitude'] ) && is_numeric( $data['latitude'] ) ? (float) $data['latitude'] : null;
		$longitude    = isset( $data['longitude'] ) && is_numeric( $data['longitude'] ) ? (float) $data['longitude'] : null;
		if ( ( null !== $latitude && ( $latitude < -90 || $latitude > 90 ) ) || ( null !== $longitude && ( $longitude < -180 || $longitude > 180 ) ) ) {
			return new WP_Error( 'pgd_invalid_location', 'Tọa độ vị trí phản ánh không hợp lệ.', array( 'status' => 400 ) );
		}
		$title        = sanitize_text_field( trim( (string) ( $data['title'] ?? '' ) ) );
		$content      = wp_kses_post( trim( (string) ( $data['content'] ?? '' ) ) );
		$plain_body   = trim( wp_strip_all_tags( $content ) );

		if ( mb_strlen( $sender_name, 'UTF-8' ) < 2 || mb_strlen( $sender_name, 'UTF-8' ) > 100 ) {
			return new WP_Error( 'pgd_invalid_name', 'Họ và tên phải từ 2 đến 100 ký tự.', array( 'status' => 400 ) );
		}
		if ( ! preg_match( '/^(0|\+?84)(3|5|7|8|9)\d{8}$/', $sender_phone ) ) {
			return new WP_Error( 'pgd_invalid_phone', 'Số điện thoại không hợp lệ. Vui lòng nhập số điện thoại Việt Nam 10 chữ số.', array( 'status' => 400 ) );
		}
		if ( '' !== $raw_email && ! is_email( $sender_email ) ) {
			return new WP_Error( 'pgd_invalid_email', 'Địa chỉ Email không đúng định dạng.', array( 'status' => 400 ) );
		}
		if ( '' === $area ) {
			return new WP_Error( 'pgd_invalid_area', 'Vui lòng chọn Địa bàn.', array( 'status' => 400 ) );
		}
		if ( mb_strlen( $title, 'UTF-8' ) < 5 || mb_strlen( $title, 'UTF-8' ) > 300 ) {
			return new WP_Error( 'pgd_invalid_title', 'Tiêu đề phản ánh phải từ 5 đến 300 ký tự.', array( 'status' => 400 ) );
		}
		if ( mb_strlen( $plain_body, 'UTF-8' ) < 10 || mb_strlen( $plain_body, 'UTF-8' ) > 5000 ) {
			return new WP_Error( 'pgd_invalid_content', 'Nội dung chi tiết phải từ 10 đến 5000 ký tự.', array( 'status' => 400 ) );
		}

		$field = sanitize_key( $data['field'] ?? 'other' );
		if ( ! isset( self::FIELD_LABELS[ $field ] ) ) {
			$field = 'other';
		}
		$priority = sanitize_key( $data['priority'] ?? 'normal' );
		if ( ! isset( self::PRIORITY_LABELS[ $priority ] ) ) {
			$priority = 'normal';
		}
		// Phản ánh mới luôn vào hàng chờ cán bộ tiếp nhận; công dân không phân công người xử lý.
		$handler_type = 'cho_tiep_nhan';
		$requested_handler_type = sanitize_key( $data['requestedHandlerType'] ?? 'chinh_quyen' );
		if ( ! in_array( $requested_handler_type, array( 'truong_ap', 'chinh_quyen' ), true ) ) {
			$requested_handler_type = 'chinh_quyen';
		}
		$assigned_dept  = 'Cán bộ tiếp nhận';
		$assigned_staff = '';
		$channel = sanitize_key( $data['sourceChannel'] ?? 'web' );
		if ( ! in_array( $channel, array( 'web', 'mobile', 'direct' ), true ) ) {
			$channel = 'web';
		}

		$attachments = array_slice( self::sanitize_files( $data['attachments'] ?? array() ), 0, 5 );
		$ticket_code = 'PA-' . current_time( 'Ymd' ) . '-' . wp_rand( 1000, 9999 );

		$table = PGD_Feedback_DB::table();
		$ok    = $wpdb->insert(
			$table,
			array(
				'ticket_code'         => $ticket_code,
				'source_channel'      => $channel,
				'sender_name'         => $sender_name,
				'sender_phone'        => $sender_phone,
				'sender_email'        => $sender_email,
				'title'               => $title,
				'content'             => $content,
				'attachments_json'    => wp_json_encode( $attachments ),
				'field'               => $field,
				'area'                => $area,
				'address_detail'      => mb_substr( $addr_detail, 0, 300, 'UTF-8' ),
				'latitude'            => $latitude,
				'longitude'           => $longitude,
				'consent_at'          => $consent_at,
				'priority'            => $priority,
				'handler_type'        => $handler_type,
				'requested_handler_type' => $requested_handler_type,
				'assigned_department' => $assigned_dept,
				'assigned_staff'      => $assigned_staff,
				'moderation_status'   => 'pending',
				'process_status'      => 'submitted',
				'idempotency_key'     => $idempotency_key,
				'created_at'          => current_time( 'mysql' ),
				'updated_at'          => current_time( 'mysql' ),
			)
		);
		if ( false === $ok ) {
			return new WP_Error( 'pgd_db_error', 'Không thể lưu phản ánh lúc này.', array( 'status' => 500 ) );
		}
		$created = self::get_by_id( (int) $wpdb->insert_id );
		do_action( 'pgd_feedback_created', $created );
		return $created;
	}

	/**
	 * Resolve department and staff assignment from handler type and hamlet area.
	 *
	 * @param string $handler_type Target handler ('truong_ap' or 'chinh_quyen').
	 * @param string $area         Hamlet area name.
	 * @return array<string,string>|WP_Error
	 */
	private static function resolve_handler_assignment( $handler_type, $area ) {
		if ( 'truong_ap' === $handler_type ) {
			$leader = self::get_hamlet_leader( $area );
			if ( ! $leader ) {
				return new WP_Error( 'pgd_no_hamlet_leader', 'Ấp này chưa có tài khoản Trưởng ấp đang hoạt động được gán. Hãy tạo hoặc gán đúng ấp cho tài khoản trước khi chuyển đơn.', array( 'status' => 409 ) );
			}
			return array(
				'handler_type'        => 'truong_ap',
				'assigned_department' => 'Ban điều hành ' . $leader['area'],
				'assigned_staff'      => $leader['name'] . ' (Trưởng ' . $leader['area'] . ( $leader['phone'] ? ' - ' . $leader['phone'] : '' ) . ')',
			);
		}
		return array(
			'handler_type'        => 'chinh_quyen',
			'assigned_department' => 'UBND Xã Phú Giáo',
			'assigned_staff'      => '',
		);
	}

	public static function mark_received( $id, $handler_type = '', $due_date = '' ) {
		global $wpdb;
		$existing = self::get_by_id( $id );
		if ( ! $existing ) {
			return null;
		}
		if ( in_array( $existing['processStatus'], array( 'submitted', 'received' ), true ) ) {
			$ht = sanitize_key( (string) $handler_type );
			if ( ! in_array( $ht, array( 'truong_ap', 'chinh_quyen' ), true ) ) {
				$ht = in_array( $existing['handlerType'], array( 'truong_ap', 'chinh_quyen' ), true )
					? $existing['handlerType']
					: ( in_array( $existing['requestedHandlerType'] ?? '', array( 'truong_ap', 'chinh_quyen' ), true ) ? $existing['requestedHandlerType'] : 'truong_ap' );
			}
			$resolved = self::resolve_handler_assignment( $ht, $existing['area'] );
			if ( ! is_array( $resolved ) ) {
				return $resolved;
			}
			$fields = array_merge(
				$resolved,
				array(
					'moderation_status' => 'verified',
					'process_status'    => 'processing',
				)
			);
			$due = sanitize_text_field( (string) $due_date );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ) {
				$fields['due_date'] = $due;
			}
			$wpdb->update(
				PGD_Feedback_DB::table(),
				$fields,
				array( 'id' => absint( $id ) )
			);
			$updated = self::get_by_id( $id );
			do_action( 'pgd_feedback_updated', $updated, $existing );
			return $updated;
		}
		return $existing;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$existing = self::get_by_id( $id );
		if ( ! $existing ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy phản ánh.', array( 'status' => 404 ) );
		}

		$fields = array();
		if ( isset( $data['handlerType'] ) ) {
			$ht = sanitize_key( $data['handlerType'] );
			if ( in_array( $ht, array( 'truong_ap', 'chinh_quyen' ), true ) ) {
				$resolved = self::resolve_handler_assignment( $ht, $existing['area'] );
				if ( ! is_array( $resolved ) ) {
					return $resolved;
				}
				$fields = array_merge( $fields, $resolved );
				if ( $ht !== $existing['handlerType'] && ! isset( $data['moderationStatus'] ) ) {
					$fields['transfer_count'] = (int) ( $existing['transferCount'] ?? 0 ) + 1;
				}
			}
		}
		if ( isset( $data['moderationStatus'] ) && isset( self::MODERATION_LABELS[ sanitize_key( $data['moderationStatus'] ) ] ) ) {
			$fields['moderation_status'] = sanitize_key( $data['moderationStatus'] );
		}
		if ( isset( $data['moderationNote'] ) ) {
			$fields['moderation_note'] = sanitize_text_field( $data['moderationNote'] );
		}
		if ( isset( $data['dueDate'] ) ) {
			$due = sanitize_text_field( $data['dueDate'] );
			$fields['due_date'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ? $due : '';
		}
		$next_mod     = $fields['moderation_status'] ?? $existing['moderationStatus'];
		$next_handler = $fields['handler_type'] ?? $existing['handlerType'];
		$cur_proc     = self::normalize_process_status( $existing['processStatus'] );

		if ( ! empty( $data['closeTicket'] ) ) {
			$fields['process_status'] = 'closed';
		} elseif ( isset( $fields['moderation_status'] ) ) {
			if ( 'verified' === $fields['moderation_status'] && 'submitted' === $cur_proc ) {
				$fields['process_status'] = in_array( $next_handler, array( 'truong_ap', 'chinh_quyen' ), true ) ? 'processing' : 'received';
			} elseif ( in_array( $fields['moderation_status'], array( 'rejected', 'spam' ), true ) ) {
				$fields['process_status'] = 'rejected';
			}
		}

		if ( 'verified' === $next_mod && in_array( $next_handler, array( 'truong_ap', 'chinh_quyen' ), true ) ) {
			if ( in_array( $fields['process_status'] ?? $cur_proc, array( 'submitted', 'received' ), true ) ) {
				$fields['process_status'] = 'processing';
			}
		}

		if ( isset( $data['responseContent'] ) ) {
			$resp_html                  = wp_kses_post( trim( (string) $data['responseContent'] ) );
			$fields['response_content'] = $resp_html;
			if ( '' !== wp_strip_all_tags( $resp_html ) ) {
				if ( '' === $existing['respondedAt'] ) {
					$fields['responded_at'] = current_time( 'Y-m-d H:i:s' );
				}
				$fields['process_status'] = 'resolved';
			}
		}
		if ( isset( $data['evidenceFiles'] ) ) {
			$fields['evidence_json'] = wp_json_encode( self::sanitize_files( $data['evidenceFiles'] ) );
		}

		if ( ! empty( $fields ) ) {
			$wpdb->update( PGD_Feedback_DB::table(), $fields, array( 'id' => absint( $id ) ) );
		}
		$updated = self::get_by_id( $id );
		do_action( 'pgd_feedback_updated', $updated, $existing );
		return $updated;
	}

	public static function rate_satisfaction( $id, $rating, $note = '' ) {
		global $wpdb;
		$existing = self::get_by_id( $id );
		if ( ! $existing ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy phản ánh.', array( 'status' => 404 ) );
		}
		$r = max( 1, min( 5, absint( $rating ) ) );
		$wpdb->update(
			PGD_Feedback_DB::table(),
			array(
				'satisfaction_rating' => $r,
				'satisfaction_note'   => sanitize_text_field( $note ),
			),
			array( 'id' => absint( $id ) )
		);
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( PGD_Feedback_DB::table(), array( 'id' => absint( $id ) ) );
	}

	public static function get_export_data( $area = '', $handler_type = '' ) {
		$args = array();
		if ( '' !== $area ) {
			$args['area'] = $area;
		}
		if ( '' !== $handler_type ) {
			$args['handler_type'] = $handler_type;
		}
		$rows       = self::get_all( $args );
		$summary    = array();
		$unresolved = array();
		$from       = '';
		$to         = '';

		foreach ( $rows as $row ) {
			if ( 'spam' === $row['moderationStatus'] ) {
				continue;
			}

			$created_at = (string) $row['createdAt'];
			$date       = substr( $created_at, 0, 10 );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				$from = '' === $from ? $date : min( $from, $date );
				$to   = '' === $to ? $date : max( $to, $date );
			}

			$process      = $row['processStatus'];
			$is_processed = 'rejected' === $row['moderationStatus'] || in_array( $process, array( 'resolved', 'rejected', 'closed' ), true );
			$department   = trim( $row['assignedDepartment'] );
			$staff        = trim( $row['assignedStaff'] );
			if ( 'truong_ap' === $row['handlerType'] ) {
				$staff = trim( (string) preg_replace( '/\s*\(Trưởng\s+.*$/iu', '', $staff ) );
				$unit  = 'Trưởng ấp' . ( '' !== $staff ? ' ' . $staff : '' );
			} elseif ( 'chinh_quyen' === $row['handlerType'] ) {
				$unit = 'Chính quyền' . ( '' !== $department && 'UBND Xã Phú Giáo' !== $department ? ' - ' . $department : '' );
			} else {
				$requested = sanitize_key( $row['requestedHandlerType'] );
				$unit      = 'Chờ tiếp nhận';
				if ( isset( self::HANDLER_TYPES[ $requested ] ) ) {
					$unit .= ' (đề nghị ' . self::HANDLER_TYPES[ $requested ] . ')';
				}
			}

			$area = trim( $row['area'] );
			if ( '' === $area ) {
				$area = 'Chưa xác định';
			}
			$key = serialize( array( $row['handlerType'], $department, $staff, $area, $unit ) );
			if ( ! isset( $summary[ $key ] ) ) {
				$summary[ $key ] = array(
					'unit'        => $unit,
					'area'        => $area,
					'processed'   => 0,
					'unprocessed' => 0,
				);
			}

			if ( $is_processed ) {
				++$summary[ $key ]['processed'];
				continue;
			}

			++$summary[ $key ]['unprocessed'];
			$requested      = sanitize_key( $row['requestedHandlerType'] );
			$unresolved[] = array(
				'senderName' => $row['senderName'],
				'content'    => trim( $row['title'] . "\n" . wp_strip_all_tags( $row['content'] ) ),
				'area'       => $area,
				'createdAt'  => $created_at,
				'status'     => $row['moderationLabel'] . ' / ' . $row['processLabel'],
				'requested'  => self::HANDLER_TYPES[ $requested ] ?? 'Chính quyền',
			);
		}

		$summary = array_values( $summary );
		usort(
			$summary,
			function ( $left, $right ) {
				$area_order = strnatcasecmp( $left['area'], $right['area'] );
				return 0 !== $area_order ? $area_order : strnatcasecmp( $left['unit'], $right['unit'] );
			}
		);
		foreach ( $summary as &$item ) {
			$total                  = $item['processed'] + $item['unprocessed'];
			$item['completionRate'] = $total > 0 ? $item['processed'] / $total : 0;
		}
		unset( $item );

		if ( '' === $from ) {
			$from = current_time( 'Y-m-d' );
			$to   = $from;
		}

		return array(
			'range'      => array(
				'from' => $from,
				'to'   => $to,
			),
			'summary'    => $summary,
			'unresolved' => $unresolved,
		);
	}

	public static function get_stats( $area = '', $handler_type = '' ) {
		$args = array();
		if ( '' !== $area ) { $args['area'] = $area; }
		if ( '' !== $handler_type ) { $args['handler_type'] = $handler_type; }
		$all = self::get_all( $args );
		$total    = count( $all );
		$pending  = 0;
		$verified = 0;
		$spam     = 0;
		$in_prog  = 0;
		$resolved = 0;
		$overdue  = 0;
		$sat_sum  = 0;
		$sat_cnt  = 0;

		$by_field        = array();
		$by_area         = array();
		$by_dept         = array();
		$by_field_detail = array();
		$by_area_detail  = array();
		$by_dept_detail  = array();
		$urgent_list     = array();

		$add_detail = function ( &$map, $key, $is_resolved, $is_overdue, $is_spam ) {
			if ( ! isset( $map[ $key ] ) ) {
				$map[ $key ] = array(
					'label'      => $key,
					'total'      => 0,
					'resolved'   => 0,
					'inProgress' => 0,
					'overdue'    => 0,
				);
			}
			++$map[ $key ]['total'];
			if ( ! $is_spam ) {
				if ( $is_resolved ) {
					++$map[ $key ]['resolved'];
				} else {
					++$map[ $key ]['inProgress'];
				}
				if ( $is_overdue ) {
					++$map[ $key ]['overdue'];
				}
			}
		};

		foreach ( $all as $item ) {
			$is_spam     = ( 'spam' === $item['moderationStatus'] );
			$is_resolved = in_array( $item['processStatus'], array( 'resolved', 'closed' ), true );
			$is_overdue  = ( ! $is_spam && ! $is_resolved && ! empty( $item['isOverdue'] ) );

			if ( 'pending' === $item['moderationStatus'] ) {
				++$pending;
			} elseif ( $is_spam ) {
				++$spam;
			} else {
				++$verified;
			}

			if ( ! $is_spam ) {
				if ( $is_resolved ) {
					++$resolved;
				} else {
					++$in_prog;
				}
				if ( $is_overdue ) {
					++$overdue;
				}
				if ( $is_overdue || in_array( $item['priority'], array( 'urgent', 'high' ), true ) && ! $is_resolved ) {
					$urgent_list[] = array(
						'id'                 => $item['id'],
						'ticketCode'         => $item['ticketCode'],
						'title'              => $item['title'],
						'area'               => $item['area'],
						'priorityLabel'      => $item['priorityLabel'],
						'processLabel'       => $item['processLabel'],
						'assignedDepartment' => $item['assignedDepartment'],
						'dueDate'            => $item['dueDate'],
						'isOverdue'          => $is_overdue,
					);
				}
			}

			if ( $item['satisfactionRating'] > 0 ) {
				$sat_sum += $item['satisfactionRating'];
				++$sat_cnt;
			}

			$f_label              = $item['fieldLabel'];
			$by_field[ $f_label ] = ( $by_field[ $f_label ] ?? 0 ) + 1;
			$area_key             = '' !== $item['area'] ? $item['area'] : 'Chưa xác định';
			$by_area[ $area_key ] = ( $by_area[ $area_key ] ?? 0 ) + 1;
			$dept_key             = '' !== $item['assignedDepartment'] ? $item['assignedDepartment'] : 'Chưa phân công';
			$by_dept[ $dept_key ] = ( $by_dept[ $dept_key ] ?? 0 ) + 1;

			$add_detail( $by_field_detail, $f_label, $is_resolved, $is_overdue, $is_spam );
			$add_detail( $by_area_detail, $area_key, $is_resolved, $is_overdue, $is_spam );
			$add_detail( $by_dept_detail, $dept_key, $is_resolved, $is_overdue, $is_spam );
		}

		$finalize_detail = function ( array $map ) {
			$rows = array_values( $map );
			foreach ( $rows as &$r ) {
				$valid               = max( 0, $r['resolved'] + $r['inProgress'] );
				$r['completionRate'] = $valid > 0 ? round( ( $r['resolved'] / $valid ) * 100, 1 ) : 0;
			}
			usort( $rows, function ( $a, $b ) { return $b['total'] <=> $a['total']; } );
			return $rows;
		};

		$valid_total     = max( 0, $total - $spam );
		$completion_rate = $valid_total > 0 ? round( ( $resolved / $valid_total ) * 100, 1 ) : 0;
		$avg_sat         = $sat_cnt > 0 ? round( $sat_sum / $sat_cnt, 1 ) : 0;
		$sat_rate        = $sat_cnt > 0 ? round( ( $sat_sum / ( $sat_cnt * 5 ) ) * 100, 1 ) : 0;

		arsort( $by_field );
		arsort( $by_area );
		arsort( $by_dept );

		return array(
			'total'            => $total,
			'validTotal'       => $valid_total,
			'pendingCount'     => $pending,
			'verifiedCount'    => $verified,
			'spamCount'        => $spam,
			'inProgressCount'  => $in_prog,
			'resolvedCount'    => $resolved,
			'overdueCount'     => $overdue,
			'completionRate'   => $completion_rate,
			'avgSatisfaction'  => $avg_sat,
			'satisfactionRate' => $sat_rate,
			'satisfactionCnt'  => $sat_cnt,
			'byField'          => $by_field,
			'byArea'           => $by_area,
			'byDepartment'     => $by_dept,
			'byFieldDetail'    => $finalize_detail( $by_field_detail ),
			'byAreaDetail'     => $finalize_detail( $by_area_detail ),
			'byDeptDetail'     => $finalize_detail( $by_dept_detail ),
			'urgentList'       => array_slice( $urgent_list, 0, 10 ),
		);
	}

	private static function sanitize_files( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $f ) {
			if ( is_string( $f ) && '' !== trim( $f ) ) {
				$out[] = array(
					'name' => basename( wp_parse_url( $f, PHP_URL_PATH ) ?: 'Tài liệu' ),
					'url'  => esc_url_raw( $f ),
				);
			} elseif ( is_array( $f ) && ! empty( $f['url'] ) ) {
				$out[] = array(
					'name' => sanitize_text_field( $f['name'] ?? basename( wp_parse_url( $f['url'], PHP_URL_PATH ) ?: 'Tài liệu' ) ),
					'url'  => esc_url_raw( $f['url'] ),
				);
			}
		}
		return $out;
	}

	private static function format_row( array $row ) {
		$due        = (string) ( $row['due_date'] ?? '' );
		$proc       = self::normalize_process_status( $row['process_status'] ?? '' );
		$mod        = (string) ( $row['moderation_status'] ?? 'pending' );
		$today      = current_time( 'Y-m-d' );
		$is_overdue = ( '' !== $due && $due < $today && 'spam' !== $mod && ! in_array( $proc, array( 'resolved', 'closed' ), true ) );

		$attachments = json_decode( (string) ( $row['attachments_json'] ?? '[]' ), true );
		$evidence    = json_decode( (string) ( $row['evidence_json'] ?? '[]' ), true );

		return array(
			'id'                 => (int) $row['id'],
			'ticketCode'         => (string) $row['ticket_code'],
			'sourceChannel'      => (string) $row['source_channel'],
			'senderName'         => (string) $row['sender_name'],
			'senderPhone'        => (string) $row['sender_phone'],
			'senderEmail'        => (string) $row['sender_email'],
			'title'              => (string) $row['title'],
			'content'            => (string) $row['content'],
			'attachments'        => is_array( $attachments ) ? $attachments : array(),
			'field'              => (string) $row['field'],
			'fieldLabel'         => self::FIELD_LABELS[ $row['field'] ] ?? 'Khác',
			'area'               => (string) $row['area'],
			'addressDetail'      => (string) ( $row['address_detail'] ?? '' ),
			'latitude'           => isset( $row['latitude'] ) ? (float) $row['latitude'] : null,
			'longitude'          => isset( $row['longitude'] ) ? (float) $row['longitude'] : null,
			'consentAt'          => (string) ( $row['consent_at'] ?? '' ),
			'priority'           => (string) $row['priority'],
			'priorityLabel'      => self::PRIORITY_LABELS[ $row['priority'] ] ?? 'Bình thường',
			'handlerType'        => (string) ( $row['handler_type'] ?? 'chinh_quyen' ),
			'transferCount'      => (int) ( $row['transfer_count'] ?? 0 ),
			'handlerTypeLabel'   => self::HANDLER_TYPES[ $row['handler_type'] ?? 'chinh_quyen' ] ?? 'Chính quyền',
			'requestedHandlerType' => (string) ( $row['requested_handler_type'] ?? 'chinh_quyen' ),
			'requestedHandlerTypeLabel' => self::HANDLER_TYPES[ $row['requested_handler_type'] ?? 'chinh_quyen' ] ?? 'Chính quyền',
			'moderationStatus'   => $mod,
			'moderationLabel'    => self::MODERATION_LABELS[ $mod ] ?? $mod,
			'moderationNote'     => (string) ( $row['moderation_note'] ?? '' ),
			'assignedDepartment' => (string) ( $row['assigned_department'] ?? '' ),
			'assignedStaff'      => (string) ( $row['assigned_staff'] ?? '' ),
			'processStatus'      => $proc,
			'processLabel'       => self::PROCESS_LABELS[ $proc ] ?? $proc,
			'dueDate'            => $due,
			'isOverdue'          => $is_overdue,
			'responseContent'    => (string) ( $row['response_content' ] ?? '' ),
			'evidenceFiles'      => is_array( $evidence ) ? $evidence : array(),
			'respondedAt'        => (string) ( $row['responded_at'] ?? '' ),
			'satisfactionRating' => (int) ( $row['satisfaction_rating'] ?? 0 ),
			'satisfactionNote'   => (string) ( $row['satisfaction_note'] ?? '' ),
			'createdAt'          => (string) ( $row['created_at'] ?? '' ),
			'updatedAt'          => (string) ( $row['updated_at'] ?? '' ),
		);
	}
}
