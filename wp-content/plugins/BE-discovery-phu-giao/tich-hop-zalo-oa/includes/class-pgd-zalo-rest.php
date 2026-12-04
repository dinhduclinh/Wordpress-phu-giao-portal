<?php

defined( 'ABSPATH' ) || exit;

class PGD_Zalo_REST {

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		// Settings & OAuth
		register_rest_route(
			$ns,
			'/zalo/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/test-connection',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_connection' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/refresh-token',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'refresh_token' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/oauth-url',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_oauth_url' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/oauth-callback',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle_oauth_callback' ),
				'permission_callback' => '__return_true',
			)
		);

		// Groups
		register_rest_route(
			$ns,
			'/zalo/groups',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_groups' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_group' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/groups/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_group' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_group' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		// Recipients
		register_rest_route(
			$ns,
			'/zalo/recipients',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_recipients' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_recipient' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/recipients/sync',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'sync_recipients' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/recipients/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_recipient' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_recipient' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		// Templates
		register_rest_route(
			$ns,
			'/zalo/templates',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_templates' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_template' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/templates/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_template' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_template' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		// Send & Feedback Notify
		register_rest_route(
			$ns,
			'/zalo/send',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'send_campaign' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/feedback-notify',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'send_feedback_notify' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		// Logs & Stats
		register_rest_route(
			$ns,
			'/zalo/logs',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_logs' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/logs/(?P<id>\d+)/retry',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'retry_log' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/zalo/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		// Public Zalo Webhook
		register_rest_route(
			$ns,
			'/zalo/webhook',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'verify_webhook' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'receive_webhook' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	public function can_manage() {
		return current_user_can( 'edit_others_posts' );
	}

	public function get_settings() {
		return rest_ensure_response( array( 'data' => PGD_Zalo_Client::get_settings() ) );
	}

	public function save_settings( WP_REST_Request $req ) {
		$body  = $req->get_json_params() ?: array();
		$patch = array();

		if ( isset( $body['sandbox_mode'] ) ) {
			$patch['sandbox_mode'] = ! empty( $body['sandbox_mode'] ) ? 1 : 0;
		}
		foreach ( array( 'oa_id', 'oa_name', 'app_id', 'app_secret', 'oa_secret_key', 'access_token', 'refresh_token' ) as $k ) {
			if ( isset( $body[ $k ] ) ) {
				$patch[ $k ] = sanitize_text_field( (string) $body[ $k ] );
			}
		}
		if ( isset( $body['auto_notify_feedback_received'] ) ) {
			$patch['auto_notify_feedback_received'] = ! empty( $body['auto_notify_feedback_received'] ) ? 1 : 0;
		}
		if ( isset( $body['auto_notify_feedback_resolved'] ) ) {
			$patch['auto_notify_feedback_resolved'] = ! empty( $body['auto_notify_feedback_resolved'] ) ? 1 : 0;
		}
		if ( isset( $body['feedback_received_template_id'] ) ) {
			$patch['feedback_received_template_id'] = absint( $body['feedback_received_template_id'] );
		}
		if ( isset( $body['feedback_resolved_template_id'] ) ) {
			$patch['feedback_resolved_template_id'] = absint( $body['feedback_resolved_template_id'] );
		}

		$updated = PGD_Zalo_Client::update_settings( $patch );
		return rest_ensure_response( array( 'data' => $updated ) );
	}

	public function test_connection() {
		$res = PGD_Zalo_Client::test_connection();
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'data' => $res ) );
	}

	public function refresh_token() {
		$res = PGD_Zalo_Client::refresh_access_token();
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'data' => $res ) );
	}

	public function get_oauth_url() {
		$callback = rest_url( PGD_REST_NAMESPACE . '/zalo/oauth-callback' );
		$url      = PGD_Zalo_Client::get_oauth_authorize_url( $callback );
		if ( is_wp_error( $url ) ) {
			return $url;
		}
		return rest_ensure_response( array( 'data' => array( 'url' => $url, 'callback' => $callback ) ) );
	}

	public function handle_oauth_callback( WP_REST_Request $req ) {
		$code  = sanitize_text_field( (string) $req->get_param( 'code' ) );
		$state = sanitize_text_field( (string) $req->get_param( 'state' ) );
		if ( '' === $code || '' === $state ) {
			return new WP_Error( 'pgd_zalo_missing_code', 'Thiếu mã xác thực từ Zalo OAuth.', array( 'status' => 400 ) );
		}
		$res = PGD_Zalo_Client::exchange_code_for_token( $code, $state );
		if ( is_wp_error( $res ) ) {
			wp_die( esc_html( $res->get_error_message() ), 'Zalo OAuth Error', array( 'response' => 400 ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=pgd-zalo-settings&oauth=ok' ) );
		exit;
	}

	public function list_groups() {
		return rest_ensure_response( array( 'data' => PGD_Zalo_Repo::get_groups() ) );
	}

	public function create_group( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::save_group( $req->get_json_params() ?: array() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function update_group( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::save_group( $req->get_json_params() ?: array(), absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function delete_group( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'deleted' => PGD_Zalo_Repo::delete_group( absint( $req['id'] ) ) ) );
	}

	public function list_recipients( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Zalo_Repo::get_recipients( $req->get_params() ) ) );
	}

	public function create_recipient( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::save_recipient( $req->get_json_params() ?: array() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function update_recipient( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::save_recipient( $req->get_json_params() ?: array(), absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function delete_recipient( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'deleted' => PGD_Zalo_Repo::delete_recipient( absint( $req['id'] ) ) ) );
	}

	public function sync_recipients() {
		$res = PGD_Zalo_Repo::sync_followers();
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function list_templates( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Zalo_Repo::get_templates( $req->get_params() ) ) );
	}

	public function create_template( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::save_template( $req->get_json_params() ?: array() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function update_template( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::save_template( $req->get_json_params() ?: array(), absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function delete_template( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'deleted' => PGD_Zalo_Repo::delete_template( absint( $req['id'] ) ) ) );
	}

	public function send_campaign( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::send_campaign( $req->get_json_params() ?: array() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function send_feedback_notify( WP_REST_Request $req ) {
		$body        = $req->get_json_params() ?: array();
		$feedback_id = absint( $body['feedbackId'] ?? 0 );
		$event_type  = 'resolved' === sanitize_key( (string) ( $body['eventType'] ?? 'received' ) ) ? 'resolved' : 'received';
		$template_id = absint( $body['templateId'] ?? 0 );

		if ( ! class_exists( 'PGD_Feedback_Repo' ) ) {
			return new WP_Error( 'pgd_missing_feedback', 'Plugin Quản lý xử lý phản ánh chưa được kích hoạt.', array( 'status' => 400 ) );
		}
		$fb = PGD_Feedback_Repo::get_by_id( $feedback_id );
		if ( ! $fb ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy phản ánh.', array( 'status' => 404 ) );
		}
		$res = PGD_Zalo_Repo::send_feedback_notification( $fb, $event_type, $template_id );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function list_logs( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Zalo_Repo::get_logs( $req->get_params() ) ) );
	}

	public function retry_log( WP_REST_Request $req ) {
		$res = PGD_Zalo_Repo::retry_log( absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function get_stats() {
		return rest_ensure_response( array( 'data' => PGD_Zalo_Repo::get_stats() ) );
	}

	public function verify_webhook( WP_REST_Request $req ) {
		return rest_ensure_response(
			array(
				'ok'        => true,
				'challenge' => sanitize_text_field( (string) $req->get_param( 'challenge' ) ),
			)
		);
	}

	public function receive_webhook( WP_REST_Request $req ) {
		$raw = $req->get_body();
		$sig = $req->get_header( 'x-zevent-signature' );
		if ( ! PGD_Zalo_Client::verify_webhook_signature( $raw, $sig ) ) {
			return new WP_Error( 'pgd_zalo_bad_sig', 'Invalid Zalo signature.', array( 'status' => 403 ) );
		}
		$payload = json_decode( $raw, true );
		if ( is_array( $payload ) ) {
			PGD_Zalo_Repo::handle_webhook_event( $payload );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
