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
		return current_user_can( 'edit_others_posts' );
	}

	public function list_feedbacks( WP_REST_Request $req ) {
		$include_all = $req->get_param( 'include_all' ) && $this->can_manage();
		$items       = PGD_Feedback_Repo::get_all(
			array(
				'only_public'       => ! $include_all,
				'field'             => $req->get_param( 'field' ),
				'area'              => $req->get_param( 'area' ),
				'priority'          => $req->get_param( 'priority' ),
				'handler_type'      => $req->get_param( 'handler_type' ),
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
		$res = PGD_Feedback_Repo::create( $params );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return new WP_REST_Response( array( 'data' => $res ), 201 );
	}

	public function lookup_feedback( WP_REST_Request $req ) {
		$code = (string) $req->get_param( 'code' );
		return rest_ensure_response( array( 'data' => PGD_Feedback_Repo::lookup( $code ) ) );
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
		return rest_ensure_response( array( 'data' => $item ) );
	}

	public function update_feedback( WP_REST_Request $req ) {
		$params = $req->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $req->get_params();
		}
		$res = PGD_Feedback_Repo::update( (int) $req->get_param( 'id' ), $params );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'data' => $res ) );
	}

	public function delete_feedback( WP_REST_Request $req ) {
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
		return rest_ensure_response( array( 'data' => PGD_Feedback_Repo::get_stats() ) );
	}
}
