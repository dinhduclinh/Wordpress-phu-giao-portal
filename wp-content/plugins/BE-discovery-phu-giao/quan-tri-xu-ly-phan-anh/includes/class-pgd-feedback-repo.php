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
		'verified' => 'Đã xác minh',
		'spam'     => 'Spam / Không hợp lệ',
	);

	const PROCESS_LABELS = array(
		'new'        => 'Mới tiếp nhận',
		'assigned'   => 'Đã phân công',
		'processing' => 'Đang xử lý',
		'resolved'   => 'Đã giải quyết',
		'closed'     => 'Đã đóng',
	);

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table = PGD_Feedback_DB::table();
		$where = array( '1=1' );
		$vals  = array();

		if ( ! empty( $args['field'] ) && 'all' !== $args['field'] ) {
			$where[] = 'field = %s';
			$vals[]  = sanitize_key( $args['field'] );
		}
		if ( ! empty( $args['priority'] ) && 'all' !== $args['priority'] ) {
			$where[] = 'priority = %s';
			$vals[]  = sanitize_key( $args['priority'] );
		}
		if ( ! empty( $args['moderation_status'] ) && 'all' !== $args['moderation_status'] ) {
			$where[] = 'moderation_status = %s';
			$vals[]  = sanitize_key( $args['moderation_status'] );
		}
		if ( ! empty( $args['process_status'] ) && 'all' !== $args['process_status'] ) {
			$where[] = 'process_status = %s';
			$vals[]  = sanitize_key( $args['process_status'] );
		}
		if ( ! empty( $args['only_public'] ) ) {
			$where[] = "moderation_status = 'verified'";
		}
		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[] = '(ticket_code LIKE %s OR title LIKE %s OR sender_name LIKE %s OR area LIKE %s)';
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		if ( ! empty( $vals ) ) {
			$sql = $wpdb->prepare( $sql, $vals );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Feedback_DB::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function lookup( $code ) {
		global $wpdb;
		$table = PGD_Feedback_DB::table();
		$clean = sanitize_text_field( trim( (string) $code ) );
		if ( '' === $clean ) {
			return array();
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE (ticket_code = %s OR sender_phone = %s) AND moderation_status != 'spam' ORDER BY id DESC LIMIT 20",
				$clean,
				$clean
			),
			ARRAY_A
		);
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function create( array $data ) {
		global $wpdb;
		$sender_name = sanitize_text_field( trim( (string) ( $data['senderName'] ?? '' ) ) );
		$title       = sanitize_text_field( trim( (string) ( $data['title'] ?? '' ) ) );
		$content     = wp_kses_post( trim( (string) ( $data['content'] ?? '' ) ) );

		if ( '' === $sender_name || '' === $title || '' === wp_strip_all_tags( $content ) ) {
			return new WP_Error( 'pgd_invalid_feedback', 'Vui lòng nhập đầy đủ Họ tên, Tiêu đề và Nội dung phản ánh.', array( 'status' => 400 ) );
		}

		$field = sanitize_key( $data['field'] ?? 'other' );
		if ( ! isset( self::FIELD_LABELS[ $field ] ) ) {
			$field = 'other';
		}
		$priority = sanitize_key( $data['priority'] ?? 'normal' );
		if ( ! isset( self::PRIORITY_LABELS[ $priority ] ) ) {
			$priority = 'normal';
		}
		$channel = sanitize_key( $data['sourceChannel'] ?? 'web' );
		if ( ! in_array( $channel, array( 'web', 'mobile', 'direct' ), true ) ) {
			$channel = 'web';
		}

		$attachments = self::sanitize_files( $data['attachments'] ?? array() );
		$ticket_code = 'PA-' . current_time( 'Ymd' ) . '-' . wp_rand( 1000, 9999 );

		$table = PGD_Feedback_DB::table();
		$ok    = $wpdb->insert(
			$table,
			array(
				'ticket_code'       => $ticket_code,
				'source_channel'    => $channel,
				'sender_name'       => $sender_name,
				'sender_phone'      => sanitize_text_field( $data['senderPhone'] ?? '' ),
				'sender_email'      => sanitize_email( $data['senderEmail'] ?? '' ),
				'title'             => $title,
				'content'           => $content,
				'attachments_json'  => wp_json_encode( $attachments ),
				'field'             => $field,
				'area'              => sanitize_text_field( $data['area'] ?? '' ),
				'priority'          => $priority,
				'moderation_status' => 'pending',
				'process_status'    => 'new',
			)
		);
		if ( false === $ok ) {
			return new WP_Error( 'pgd_db_error', 'Không thể lưu phản ánh lúc này.', array( 'status' => 500 ) );
		}
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$existing = self::get_by_id( $id );
		if ( ! $existing ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy phản ánh.', array( 'status' => 404 ) );
		}

		$fields = array();
		if ( isset( $data['field'] ) && isset( self::FIELD_LABELS[ sanitize_key( $data['field'] ) ] ) ) {
			$fields['field'] = sanitize_key( $data['field'] );
		}
		if ( isset( $data['area'] ) ) {
			$fields['area'] = sanitize_text_field( $data['area'] );
		}
		if ( isset( $data['priority'] ) && isset( self::PRIORITY_LABELS[ sanitize_key( $data['priority'] ) ] ) ) {
			$fields['priority'] = sanitize_key( $data['priority'] );
		}
		if ( isset( $data['moderationStatus'] ) && isset( self::MODERATION_LABELS[ sanitize_key( $data['moderationStatus'] ) ] ) ) {
			$fields['moderation_status'] = sanitize_key( $data['moderationStatus'] );
		}
		if ( isset( $data['moderationNote'] ) ) {
			$fields['moderation_note'] = sanitize_text_field( $data['moderationNote'] );
		}
		if ( isset( $data['assignedDepartment'] ) ) {
			$fields['assigned_department'] = sanitize_text_field( $data['assignedDepartment'] );
		}
		if ( isset( $data['assignedStaff'] ) ) {
			$fields['assigned_staff'] = sanitize_text_field( $data['assignedStaff'] );
		}
		if ( isset( $data['dueDate'] ) ) {
			$due = sanitize_text_field( $data['dueDate'] );
			$fields['due_date'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ? $due : '';
		}
		if ( isset( $data['processStatus'] ) && isset( self::PROCESS_LABELS[ sanitize_key( $data['processStatus'] ) ] ) ) {
			$fields['process_status'] = sanitize_key( $data['processStatus'] );
		} elseif ( ! empty( $fields['assigned_department'] ) && 'new' === $existing['processStatus'] ) {
			$fields['process_status'] = 'assigned';
		}

		if ( isset( $data['responseContent'] ) ) {
			$resp_html                  = wp_kses_post( trim( (string) $data['responseContent'] ) );
			$fields['response_content'] = $resp_html;
			if ( '' !== wp_strip_all_tags( $resp_html ) ) {
				if ( '' === $existing['respondedAt'] ) {
					$fields['responded_at'] = current_time( 'Y-m-d H:i:s' );
				}
				$next_proc = $fields['process_status'] ?? $existing['processStatus'];
				if ( in_array( $next_proc, array( 'new', 'assigned', 'processing' ), true ) ) {
					$fields['process_status'] = 'resolved';
				}
			}
		}
		if ( isset( $data['evidenceFiles'] ) ) {
			$fields['evidence_json'] = wp_json_encode( self::sanitize_files( $data['evidenceFiles'] ) );
		}

		if ( ! empty( $fields ) ) {
			$wpdb->update( PGD_Feedback_DB::table(), $fields, array( 'id' => absint( $id ) ) );
		}
		return self::get_by_id( $id );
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

	public static function get_stats() {
		$all      = self::get_all();
		$total    = count( $all );
		$pending  = 0;
		$verified = 0;
		$spam     = 0;
		$in_prog  = 0;
		$resolved = 0;
		$overdue  = 0;
		$sat_sum  = 0;
		$sat_cnt  = 0;
		$sat_good = 0;

		$by_field = array();
		$by_area  = array();
		$by_dept  = array();

		foreach ( $all as $item ) {
			if ( 'pending' === $item['moderationStatus'] ) {
				++$pending;
			} elseif ( 'spam' === $item['moderationStatus'] ) {
				++$spam;
			} else {
				++$verified;
			}

			if ( 'spam' !== $item['moderationStatus'] ) {
				if ( in_array( $item['processStatus'], array( 'resolved', 'closed' ), true ) ) {
					++$resolved;
				} else {
					++$in_prog;
				}
				if ( $item['isOverdue'] ) {
					++$overdue;
				}
			}

			if ( $item['satisfactionRating'] > 0 ) {
				$sat_sum += $item['satisfactionRating'];
				++$sat_cnt;
				if ( $item['satisfactionRating'] >= 4 ) {
					++$sat_good;
				}
			}

			$f_label                = $item['fieldLabel'];
			$by_field[ $f_label ]   = ( $by_field[ $f_label ] ?? 0 ) + 1;
			$area_key               = '' !== $item['area'] ? $item['area'] : 'Chưa xác định';
			$by_area[ $area_key ]   = ( $by_area[ $area_key ] ?? 0 ) + 1;
			$dept_key               = '' !== $item['assignedDepartment'] ? $item['assignedDepartment'] : 'Chưa phân công';
			$by_dept[ $dept_key ]   = ( $by_dept[ $dept_key ] ?? 0 ) + 1;
		}

		$valid_total     = max( 0, $total - $spam );
		$completion_rate = $valid_total > 0 ? round( ( $resolved / $valid_total ) * 100, 1 ) : 0;
		$avg_sat         = $sat_cnt > 0 ? round( $sat_sum / $sat_cnt, 1 ) : 0;
		$sat_rate        = $sat_cnt > 0 ? round( ( $sat_good / $sat_cnt ) * 100, 1 ) : 0;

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
		$proc       = (string) ( $row['process_status'] ?? 'new' );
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
			'priority'           => (string) $row['priority'],
			'priorityLabel'      => self::PRIORITY_LABELS[ $row['priority'] ] ?? 'Bình thường',
			'moderationStatus'   => $mod,
			'moderationLabel'    => self::MODERATION_LABELS[ $mod ] ?? $mod,
			'moderationNote'     => (string) ( $row['moderation_note'] ?? '' ),
			'assignedDepartment' => (string) ( $row['assigned_department'] ?? '' ),
			'assignedStaff'      => (string) ( $row['assigned_staff'] ?? '' ),
			'processStatus'      => $proc,
			'processLabel'       => self::PROCESS_LABELS[ $proc ] ?? $proc,
			'dueDate'            => $due,
			'isOverdue'          => $is_overdue,
			'responseContent'    => (string) ( $row['response_content'] ?? '' ),
			'evidenceFiles'      => is_array( $evidence ) ? $evidence : array(),
			'respondedAt'        => (string) ( $row['responded_at'] ?? '' ),
			'satisfactionRating' => (int) ( $row['satisfaction_rating'] ?? 0 ),
			'satisfactionNote'   => (string) ( $row['satisfaction_note'] ?? '' ),
			'createdAt'          => (string) ( $row['created_at'] ?? '' ),
			'updatedAt'          => (string) ( $row['updated_at'] ?? '' ),
		);
	}
}
