<?php

defined( 'ABSPATH' ) || exit;

class PGD_Feedback_REST {

	public function register_routes() {
		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedbacks',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_feedbacks' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_feedback' ),
					'permission_callback' => '__return_true',
				),
			)
		);
		register_rest_route( PGD_REST_NAMESPACE, '/feedbacks/received', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'mark_received' ), 'permission_callback' => array( $this, 'can_assign' ) ) );

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedbacks/lookup',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'lookup_feedback' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedbacks/upload',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upload_attachment' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedbacks/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_feedback' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_feedback' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_feedback' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedbacks/(?P<id>\d+)/satisfaction',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rate_satisfaction' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedback-stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			PGD_REST_NAMESPACE,
			'/feedback-hamlet-leaders',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function () {
					return rest_ensure_response( array( 'data' => PGD_Feedback_Repo::get_hamlet_leaders_list() ) );
				},
				'permission_callback' => '__return_true',
			)
		);
	}

	public function can_manage() {
		return current_user_can( 'pgd_cap_feedback_view' ) || current_user_can( 'manage_options' );
	}

	public function can_assign() { return current_user_can( 'pgd_cap_feedback_assign' ) || current_user_can( 'manage_options' ); }
	private function can_handle() { return current_user_can( 'pgd_cap_feedback_handle' ) || current_user_can( 'manage_options' ); }
	private function is_government() {
		$roles = (array) wp_get_current_user()->roles;
		return in_array( 'pgd_government', $roles, true ) && ! current_user_can( 'manage_options' ) && ! $this->can_assign();
	}
	private function can_view_all() { return $this->can_assign() || in_array( 'pgd_leader', (array) wp_get_current_user()->roles, true ); }
	private function can_access_item( $item ) {
		if ( ! $item || ! $this->can_manage() ) { return false; }
		if ( $this->can_view_all() ) { return true; }
		if ( $this->is_government() ) {
			return 'chinh_quyen' === $item['handlerType'] || ( 'truong_ap' === $item['handlerType'] && in_array( $item['processStatus'], array( 'resolved', 'closed' ), true ) );
		}
		if ( in_array( 'pgd_hamlet_leader', (array) wp_get_current_user()->roles, true ) ) {
			return 'truong_ap' === $item['handlerType'] && remove_accents( mb_strtolower( trim( $item['area'] ), 'UTF-8' ) ) === remove_accents( mb_strtolower( trim( (string) get_user_meta( get_current_user_id(), 'pgd_hamlet_area', true ) ), 'UTF-8' ) );
		}
		return false;
	}

	public function list_feedbacks( WP_REST_Request $req ) {
		$include_all = $req->get_param( 'include_all' ) && $this->can_view_all();
		$user = wp_get_current_user();
		$area_scope = in_array( 'pgd_hamlet_leader', (array) $user->roles, true ) ? (string) get_user_meta( $user->ID, 'pgd_hamlet_area', true ) : '';
		if ( in_array( 'pgd_hamlet_leader', (array) $user->roles, true ) && '' === $area_scope ) { return rest_ensure_response( array( 'data' => array() ) ); }
		if ( '' !== $area_scope || $this->is_government() ) { $include_all = true; }
		$items       = PGD_Feedback_Repo::get_all(
			array(
				'only_public'       => ! $include_all,
				'field'             => $req->get_param( 'field' ),
				'area'              => '' !== $area_scope ? $area_scope : $req->get_param( 'area' ),
				'priority'          => $req->get_param( 'priority' ),
				'handler_type'      => '' !== $area_scope ? 'truong_ap' : $req->get_param( 'handler_type' ),
				'government_scope'  => $this->is_government(),
				'moderation_status' => $req->get_param( 'moderation_status' ),
				'process_status'    => $req->get_param( 'process_status' ),
				'search'            => $req->get_param( 'search' ),
			)
		);
		return rest_ensure_response( array( 'data' => $items ) );
	}

	public function create_feedback( WP_REST_Request $req ) {
		$params = $req->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $req->get_params();
		}
		unset( $params['handlerType'], $params['handler_type'] ); // Chỉ lưu nơi người dân đề nghị; cán bộ tiếp nhận mới quyết định phân luồng.
		$res = PGD_Feedback_Repo::create( $params );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return new WP_REST_Response( array( 'data' => $res ), 201 );
	}

	public function lookup_feedback( WP_REST_Request $req ) {
		$code        = (string) $req->get_param( 'code' );
		$only_public = ! $this->can_manage();
		return rest_ensure_response( array( 'data' => PGD_Feedback_Repo::lookup( $code, $only_public ) ) );
	}

	public function upload_attachment( WP_REST_Request $req ) {
		$files = $req->get_file_params();
		if ( empty( $files['file'] ) || empty( $files['file']['tmp_name'] ) ) {
			return new WP_Error( 'pgd_no_file', 'Không tìm thấy tệp tải lên.', array( 'status' => 400 ) );
		}
		$file = $files['file'];
		$ext  = strtolower( pathinfo( (string) ( $file['name'] ?? '' ), PATHINFO_EXTENSION ) );
		$is_video = in_array( $ext, array( 'mp4', 'm4v', 'mov', 'webm', 'avi' ), true );
		$max_bytes = $is_video ? 50 * 1024 * 1024 : 10 * 1024 * 1024;
		if ( (int) ( $file['size'] ?? 0 ) > $max_bytes ) {
			$msg = $is_video ? 'Video vượt quá giới hạn 50MB.' : 'Tệp vượt quá giới hạn 10MB.';
			return new WP_Error( 'pgd_file_too_large', $msg, array( 'status' => 400 ) );
		}
		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'mp4|m4v'      => 'video/mp4',
			'mov'          => 'video/quicktime',
			'webm'         => 'video/webm',
			'avi'          => 'video/x-msvideo',
			'pdf'          => 'application/pdf',
			'doc'          => 'application/msword',
			'docx'         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		);
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);
		if ( isset( $uploaded['error'] ) ) {
			return new WP_Error( 'pgd_upload_error', $uploaded['error'], array( 'status' => 400 ) );
		}
		return rest_ensure_response(
			array(
				'data' => array(
					'name' => sanitize_file_name( $file['name'] ?? basename( $uploaded['file'] ) ),
					'url'  => esc_url_raw( $uploaded['url'] ),
				),
			)
		);
	}

	public function get_feedback( WP_REST_Request $req ) {
		$item = PGD_Feedback_Repo::get_by_id( (int) $req->get_param( 'id' ) );
		if ( ! $item ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy phản ánh.', array( 'status' => 404 ) );
		}
		if ( ! $this->can_access_item( $item ) ) { return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền xem phản ánh này.', array( 'status' => 403 ) ); }
		return rest_ensure_response( array( 'data' => $item ) );
	}

	public function mark_received( WP_REST_Request $req ) {
		$params = $req->get_json_params();
		if ( ! is_array( $params ) ) { $params = $req->get_params(); }
		$id = absint( $params['id'] ?? 0 );
		$item = PGD_Feedback_Repo::get_by_id( $id );
		if ( ! $item ) { return new WP_Error( 'pgd_not_found', 'Không tìm thấy phản ánh.', array( 'status' => 404 ) ); }
		$res = PGD_Feedback_Repo::mark_received(
			$id,
			(string) ( $params['handlerType'] ?? '' ),
			(string) ( $params['dueDate'] ?? '' )
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'data' => $res ) );
	}

	public function update_feedback( WP_REST_Request $req ) {
		$params = $req->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $req->get_params();
		}
		$item = PGD_Feedback_Repo::get_by_id( (int) $req->get_param( 'id' ) );
		if ( ! $this->can_access_item( $item ) ) { return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền cập nhật phản ánh này.', array( 'status' => 403 ) ); }
		$assign_fields = array_intersect( array_keys( $params ), array( 'moderationStatus', 'moderationNote', 'assignedDepartment', 'assignedStaff', 'dueDate' ) );
		if ( $assign_fields && ! $this->can_assign() ) { return new WP_Error( 'pgd_forbidden', 'Chỉ cán bộ tiếp nhận được phép tiếp nhận và phân công đơn.', array( 'status' => 403 ) ); }
		$handle_fields = array_intersect( array_keys( $params ), array( 'handlerType', 'responseContent', 'evidenceFiles', 'closeTicket' ) );
		if ( $handle_fields && ! $this->can_handle() && ! $this->can_assign() ) { return new WP_Error( 'pgd_forbidden', 'Tài khoản này chỉ được theo dõi, không được xử lý đơn.', array( 'status' => 403 ) ); }
		if ( isset( $params['handlerType'] ) && ! $this->can_assign() && (int) ( $item['transferCount'] ?? 0 ) >= 1 ) {
			return new WP_Error( 'pgd_transfer_limit', 'Đơn này đã được chuyển đối tượng xử lý 1 lần, không thể chuyển tiếp.', array( 'status' => 403 ) );
		}
		$res = PGD_Feedback_Repo::update( (int) $req->get_param( 'id' ), $params );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'data' => $res ) );
	}

	public function delete_feedback( WP_REST_Request $req ) {
		if ( ! current_user_can( 'manage_options' ) ) { return new WP_Error( 'pgd_forbidden', 'Chỉ quản trị hệ thống được xóa phản ánh.', array( 'status' => 403 ) ); }
		$ok = PGD_Feedback_Repo::delete( (int) $req->get_param( 'id' ) );
		return rest_ensure_response( array( 'deleted' => $ok ) );
	}

	public function rate_satisfaction( WP_REST_Request $req ) {
		$params = $req->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $req->get_params();
		}
		$res = PGD_Feedback_Repo::rate_satisfaction(
			(int) $req->get_param( 'id' ),
			(int) ( $params['rating'] ?? 5 ),
			(string) ( $params['note'] ?? '' )
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'data' => $res ) );
	}

	public function get_stats() {
		$user = wp_get_current_user();
		$is_hamlet_leader = in_array( 'pgd_hamlet_leader', (array) $user->roles, true );
		$area = $is_hamlet_leader ? (string) get_user_meta( $user->ID, 'pgd_hamlet_area', true ) : '';
		if ( ! $this->can_view_all() && ! $this->is_government() && '' === $area ) { return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền xem thống kê phản ánh.', array( 'status' => 403 ) ); }
		$handler_scope = $this->is_government() ? 'chinh_quyen' : ( $is_hamlet_leader ? 'truong_ap' : '' );
		return rest_ensure_response( array( 'data' => PGD_Feedback_Repo::get_stats( $area, $handler_scope ) ) );
	}
}
