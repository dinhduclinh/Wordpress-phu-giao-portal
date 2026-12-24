<?php

defined( 'ABSPATH' ) || exit;

class PGD_Sys_REST {

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		// 8.1 Users
		register_rest_route(
			$ns,
			'/system/users',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_users' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_user' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/system/users/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_user' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/users/(?P<id>\d+)/toggle-lock',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'toggle_lock' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/users/(?P<id>\d+)/password',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'change_password' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/users/(?P<id>\d+)/scope',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'save_scope' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		// 8.2 Roles Matrix
		register_rest_route(
			$ns,
			'/system/roles',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_roles' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/roles/(?P<slug>[a-z0-9_]+)',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update_role' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		// 8.4 System Settings (+ public endpoint for FE)
		register_rest_route(
			$ns,
			'/system/settings',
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
			'/system/public-config',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_public_config' ),
				'permission_callback' => '__return_true',
			)
		);

		// 8.5 Audit Logs
		register_rest_route(
			$ns,
			'/system/audit-logs',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_audit_logs' ),
				'permission_callback' => array( $this, 'can_view_audit' ),
			)
		);

		// 8.6 Backups
		register_rest_route(
			$ns,
			'/system/backups',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_backups' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_backup' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/system/backups/(?P<id>\d+)/restore',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'restore_backup' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/backups/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_backup' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/backups/(?P<id>\d+)/download',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'download_backup' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		// 8.7 Security
		register_rest_route(
			$ns,
			'/system/security',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_security' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_security' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/system/security/clear-lockouts',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'clear_lockouts' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/system/security/destroy-sessions',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'destroy_sessions' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/auth/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_register' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_login' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/facebook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_facebook' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/google',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_google' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/logout',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_logout' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/profile',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_update_profile' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/change-password',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'auth_change_password' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/auth/password-policy',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'auth_password_policy' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/comments',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_post_comments' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_post_comment' ),
					'permission_callback' => '__return_true',
				),
			)
		);
		register_rest_route(
			$ns,
			'/comments/edit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'edit_post_comment' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/comments/delete',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'delete_post_comment' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/comments/report',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'report_post_comment' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function can_manage() {
		return current_user_can( 'manage_options' ) || current_user_can( 'pgd_cap_system_manage' );
	}

	public function can_view_audit() {
		return $this->can_manage() || current_user_can( 'pgd_cap_stats_view' );
	}

	public function list_users( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::get_users( $req->get_params() ) ) );
	}

	public function create_user( WP_REST_Request $req ) {
		$res = PGD_Sys_Repo::save_user( $req->get_json_params() ?: array() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function update_user( WP_REST_Request $req ) {
		$res = PGD_Sys_Repo::save_user( $req->get_json_params() ?: array(), absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function toggle_lock( WP_REST_Request $req ) {
		$res = PGD_Sys_Repo::toggle_user_lock( absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function change_password( WP_REST_Request $req ) {
		$body = $req->get_json_params() ?: array();
		$res  = PGD_Sys_Repo::change_user_password(
			absint( $req['id'] ),
			$body['password'] ?? '',
			$body['passwordConfirm'] ?? ''
		);
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function save_scope( WP_REST_Request $req ) {
		$res = PGD_Sys_Repo::save_user_data_scope( absint( $req['id'] ), $req->get_json_params() ?: array() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function get_roles() {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::get_roles_matrix() ) );
	}

	public function update_role( WP_REST_Request $req ) {
		$body = $req->get_json_params() ?: array();
		$res  = PGD_Sys_Repo::update_role_caps( $req['slug'], (array) ( $body['caps'] ?? array() ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function get_settings() {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::get_system_settings() ) );
	}

	public function save_settings( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::save_system_settings( $req->get_json_params() ?: array() ) ) );
	}

	public function get_public_config() {
		$s = PGD_Sys_Repo::get_system_settings();
		return rest_ensure_response(
			array(
				'data' => array(
					'siteName'       => $s['site_name'],
					'communeName'    => $s['commune_name'],
					'slogan'         => $s['slogan'],
					'logoUrl'        => $s['logo_url'],
					'address'        => $s['address'],
					'hotline'        => $s['hotline'],
					'contactEmail'   => $s['contact_email'],
					'workingHours'   => $s['working_hours'],
					'seoTitle'       => $s['seo_title'],
					'seoDescription' => $s['seo_description'],
					'seoKeywords'    => $s['seo_keywords'],
					'ogImage'        => $s['og_image'],
				),
			)
		);
	}

	public function list_audit_logs( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::get_audit_logs( $req->get_params() ) ) );
	}

	public function list_backups() {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::get_backups() ) );
	}

	public function create_backup( WP_REST_Request $req ) {
		$body = $req->get_json_params() ?: array();
		$res  = PGD_Sys_Repo::create_backup( $body['note'] ?? '' );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function restore_backup( WP_REST_Request $req ) {
		$res = PGD_Sys_Repo::restore_backup( absint( $req['id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
	}

	public function delete_backup( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'deleted' => PGD_Sys_Repo::delete_backup( absint( $req['id'] ) ) ) );
	}

	public function download_backup( WP_REST_Request $req ) {
		$row = PGD_Sys_Repo::get_backup_file( absint( $req['id'] ) );
		if ( ! $row || ! file_exists( $row['file_path'] ) ) {
			return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy file sao lưu.', array( 'status' => 404 ) );
		}
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . basename( $row['file_name'] ) . '"' );
		header( 'Content-Length: ' . filesize( $row['file_path'] ) );
		readfile( $row['file_path'] );
		exit;
	}

	public function get_security() {
		return rest_ensure_response(
			array(
				'data' => array(
					'policy'   => PGD_Sys_Repo::get_security_settings(),
					'lockouts' => PGD_Sys_Repo::get_lockouts(),
				),
			)
		);
	}

	public function save_security( WP_REST_Request $req ) {
		return rest_ensure_response( array( 'data' => PGD_Sys_Repo::save_security_settings( $req->get_json_params() ?: array() ) ) );
	}

	public function clear_lockouts() {
		PGD_Sys_Repo::clear_lockouts();
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public function destroy_sessions() {
		PGD_Sys_Repo::destroy_other_sessions();
		return rest_ensure_response( array( 'ok' => true ) );
	}

	private function generate_auth_token( $user_id ) {
		$header  = rtrim( strtr( base64_encode( wp_json_encode( array( 'alg' => 'HS256', 'typ' => 'JWT' ) ) ), '+/', '-_' ), '=' );
		$payload = rtrim( strtr( base64_encode( wp_json_encode( array( 'uid' => (int) $user_id, 'exp' => time() + DAY_IN_SECONDS ) ) ), '+/', '-_' ), '=' );
		$sig     = rtrim( strtr( base64_encode( hash_hmac( 'sha256', "$header.$payload", wp_salt( 'auth' ), true ) ), '+/', '-_' ), '=' );
		return "$header.$payload.$sig";
	}

	private function verify_auth_token( $token ) {
		$parts = explode( '.', (string) $token );
		if ( 3 !== count( $parts ) ) {
			return 0;
		}
		list( $header, $payload, $sig ) = $parts;
		$expected = rtrim( strtr( base64_encode( hash_hmac( 'sha256', "$header.$payload", wp_salt( 'auth' ), true ) ), '+/', '-_' ), '=' );
		if ( ! hash_equals( $expected, $sig ) ) {
			return 0;
		}
		$data = json_decode( base64_decode( strtr( $payload, '-_', '+/' ) ), true );
		if ( empty( $data['uid'] ) || empty( $data['exp'] ) || (int) $data['exp'] < time() ) {
			return 0;
		}
		return (int) $data['uid'];
	}

	private function get_authenticated_user_id( WP_REST_Request $req ) {
		$auth_header = (string) $req->get_header( 'authorization' );
		if ( 0 === stripos( $auth_header, 'Bearer ' ) ) {
			$uid = $this->verify_auth_token( trim( substr( $auth_header, 7 ) ) );
			if ( $uid > 0 ) {
				return $uid;
			}
		}
		return (int) get_current_user_id();
	}

	private function format_public_user( WP_User $user ) {
		$roles     = array_values( (array) $user->roles );
		$is_staff  = ! empty( array_diff( $roles, array( 'subscriber' ) ) );
		$admin_url = '';
		if ( $is_staff ) {
			$sso_token = wp_generate_password( 32, false );
			set_transient( 'pgd_sso_' . $sso_token, (int) $user->ID, 300 );
			$admin_url = add_query_arg( 'pgd_sso', $sso_token, admin_url() );
		}
		return array(
			'id'          => (int) $user->ID,
			'username'    => $user->user_login,
			'email'       => $user->user_email,
			'displayName' => $user->display_name ?: $user->user_login,
			'roles'       => $roles,
			'isStaff'     => $is_staff,
			'adminUrl'    => $admin_url,
			'phone'       => (string) get_user_meta( $user->ID, 'pgd_phone', true ),
			'area'        => (string) get_user_meta( $user->ID, 'pgd_hamlet_area', true ),
			'address'     => (string) get_user_meta( $user->ID, 'pgd_address', true ),
			'gender'      => (string) get_user_meta( $user->ID, 'pgd_gender', true ),
			'avatar'      => (string) get_user_meta( $user->ID, 'pgd_avatar', true ),
			'hasPassword' => ! get_user_meta( $user->ID, 'pgd_facebook_id', true ) || (bool) get_user_meta( $user->ID, 'pgd_has_password', true ),
			'token'       => $this->generate_auth_token( $user->ID ),
		);
	}

	public function auth_register( WP_REST_Request $req ) {
		$body     = $req->get_json_params() ?: $req->get_params();
		$username = sanitize_user( (string) ( $body['username'] ?? '' ), true );
		$email    = sanitize_email( (string) ( $body['email'] ?? '' ) );
		$password = (string) ( $body['password'] ?? '' );

		if ( '' === $username || strlen( $username ) < 3 ) {
			return new WP_Error( 'pgd_invalid_username', 'Tên đăng nhập tối thiểu 3 ký tự.', array( 'status' => 400 ) );
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'pgd_invalid_email', 'Email không hợp lệ.', array( 'status' => 400 ) );
		}
		$pw_check = PGD_Sys_Repo::validate_password_policy( $password );
		if ( is_wp_error( $pw_check ) ) {
			return $pw_check;
		}
		if ( username_exists( $username ) ) {
			return new WP_Error( 'pgd_username_exists', 'Tên đăng nhập đã tồn tại.', array( 'status' => 409 ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'pgd_email_exists', 'Email này đã được đăng ký.', array( 'status' => 409 ) );
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => $username,
				'role'         => 'subscriber',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return new WP_Error( 'pgd_register_failed', $user_id->get_error_message(), array( 'status' => 400 ) );
		}

		update_user_meta( $user_id, 'pgd_phone', sanitize_text_field( (string) ( $body['phone'] ?? '' ) ) );
		update_user_meta( $user_id, 'pgd_hamlet_area', sanitize_text_field( (string) ( $body['area'] ?? '' ) ) );
		update_user_meta( $user_id, 'pgd_address', sanitize_text_field( (string) ( $body['address'] ?? '' ) ) );
		update_user_meta( $user_id, 'pgd_gender', sanitize_text_field( (string) ( $body['gender'] ?? '' ) ) );
		$avatar = (string) ( $body['avatar'] ?? '' );
		if ( '' !== $avatar ) {
			update_user_meta( $user_id, 'pgd_avatar', $avatar );
		}

		$user = get_user_by( 'id', $user_id );
		return rest_ensure_response( array( 'data' => $this->format_public_user( $user ) ) );
	}

	public function auth_login( WP_REST_Request $req ) {
		$body     = $req->get_json_params() ?: $req->get_params();
		$username = trim( (string) ( $body['username'] ?? '' ) );
		$password = (string) ( $body['password'] ?? '' );

		if ( '' === $username || '' === $password ) {
			return new WP_Error( 'pgd_missing_credentials', 'Vui lòng nhập tên đăng nhập và mật khẩu.', array( 'status' => 400 ) );
		}

		$user = wp_authenticate( $username, $password );
		if ( is_wp_error( $user ) ) {
			return new WP_Error( 'pgd_invalid_login', 'Tên đăng nhập hoặc mật khẩu không đúng.', array( 'status' => 401 ) );
		}
		if ( get_user_meta( $user->ID, 'pgd_account_locked', true ) ) {
			return new WP_Error( 'pgd_account_locked', 'Tài khoản của bạn đã bị khóa.', array( 'status' => 403 ) );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );

		return rest_ensure_response( array( 'data' => $this->format_public_user( $user ) ) );
	}

	public function auth_google( WP_REST_Request $req ) {
		$body       = $req->get_json_params() ?: $req->get_params();
		$credential = trim( (string) ( $body['credential'] ?? '' ) );
		if ( '' === $credential ) {
			return new WP_Error( 'pgd_gg_missing_token', 'Thiếu token xác thực từ Google.', array( 'status' => 400 ) );
		}

		$gg_res = wp_remote_get(
			add_query_arg( array( 'id_token' => $credential ), 'https://oauth2.googleapis.com/tokeninfo' ),
			array( 'timeout' => 10 )
		);
		if ( is_wp_error( $gg_res ) ) {
			return new WP_Error( 'pgd_gg_error', 'Không thể kết nối tới Google.', array( 'status' => 502 ) );
		}

		$gg_data = json_decode( wp_remote_retrieve_body( $gg_res ), true );
		if ( empty( $gg_data['sub'] ) ) {
			return new WP_Error( 'pgd_gg_invalid', 'Token Google không hợp lệ hoặc đã hết hạn.', array( 'status' => 401 ) );
		}

		$gg_id     = sanitize_text_field( (string) $gg_data['sub'] );
		$gg_name   = sanitize_text_field( (string) ( $gg_data['name'] ?? 'Người dùng Google' ) );
		$gg_email  = sanitize_email( (string) ( $gg_data['email'] ?? '' ) );
		$gg_avatar = esc_url_raw( (string) ( $gg_data['picture'] ?? '' ) );

		$users = get_users(
			array(
				'meta_key'   => 'pgd_google_id',
				'meta_value' => $gg_id,
				'number'     => 1,
			)
		);
		$user = ! empty( $users[0] ) ? $users[0] : null;

		if ( ! $user && $gg_email ) {
			$user = get_user_by( 'email', $gg_email );
		}

		if ( ! $user ) {
			$username = 'gg_' . substr( $gg_id, 0, 16 );
			$email    = $gg_email ?: ( $username . '@google.local' );
			$user_id  = wp_insert_user(
				array(
					'user_login'   => $username,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 20, true, true ),
					'display_name' => $gg_name,
					'role'         => 'subscriber',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				return new WP_Error( 'pgd_gg_register_failed', $user_id->get_error_message(), array( 'status' => 400 ) );
			}
			$user = get_userdata( $user_id );
		}

		update_user_meta( $user->ID, 'pgd_google_id', $gg_id );
		if ( $gg_avatar && '' === (string) get_user_meta( $user->ID, 'pgd_avatar', true ) ) {
			update_user_meta( $user->ID, 'pgd_avatar', $gg_avatar );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );

		return rest_ensure_response( array( 'data' => $this->format_public_user( $user ) ) );
	}

	public function auth_facebook( WP_REST_Request $req ) {
		$body         = $req->get_json_params() ?: $req->get_params();
		$access_token = trim( (string) ( $body['accessToken'] ?? '' ) );
		if ( '' === $access_token ) {
			return new WP_Error( 'pgd_fb_missing_token', 'Thiếu access token từ Facebook.', array( 'status' => 400 ) );
		}

		$fb_res = wp_remote_get(
			add_query_arg(
				array(
					'fields'       => 'id,name,email,picture.type(large)',
					'access_token' => $access_token,
				),
				'https://graph.facebook.com/me'
			),
			array( 'timeout' => 10 )
		);

		if ( is_wp_error( $fb_res ) ) {
			return new WP_Error( 'pgd_fb_error', 'Không thể kết nối tới Facebook.', array( 'status' => 502 ) );
		}

		$fb_data = json_decode( wp_remote_retrieve_body( $fb_res ), true );
		if ( empty( $fb_data['id'] ) ) {
			return new WP_Error( 'pgd_fb_invalid', 'Token Facebook không hợp lệ hoặc đã hết hạn.', array( 'status' => 401 ) );
		}

		$fb_id     = sanitize_text_field( (string) $fb_data['id'] );
		$fb_name   = sanitize_text_field( (string) ( $fb_data['name'] ?? 'Người dùng Facebook' ) );
		$fb_email  = sanitize_email( (string) ( $fb_data['email'] ?? '' ) );
		$fb_avatar = esc_url_raw( (string) ( $fb_data['picture']['data']['url'] ?? '' ) );

		$users = get_users(
			array(
				'meta_key'   => 'pgd_facebook_id',
				'meta_value' => $fb_id,
				'number'     => 1,
			)
		);
		$user = ! empty( $users[0] ) ? $users[0] : null;

		if ( ! $user && $fb_email ) {
			$user = get_user_by( 'email', $fb_email );
		}

		if ( ! $user ) {
			$username = 'fb_' . $fb_id;
			$email    = $fb_email ?: ( $username . '@facebook.local' );
			$user_id  = wp_insert_user(
				array(
					'user_login'   => $username,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 20, true, true ),
					'display_name' => $fb_name,
					'role'         => 'subscriber',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				return new WP_Error( 'pgd_fb_register_failed', $user_id->get_error_message(), array( 'status' => 400 ) );
			}
			$user = get_userdata( $user_id );
		}

		update_user_meta( $user->ID, 'pgd_facebook_id', $fb_id );
		if ( $fb_avatar && '' === (string) get_user_meta( $user->ID, 'pgd_avatar', true ) ) {
			update_user_meta( $user->ID, 'pgd_avatar', $fb_avatar );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );

		return rest_ensure_response( array( 'data' => $this->format_public_user( $user ) ) );
	}

	public function auth_logout() {
		wp_logout();
		return rest_ensure_response( array( 'data' => array( 'loggedOut' => true ) ) );
	}

	public function auth_update_profile( WP_REST_Request $req ) {
		$body    = $req->get_json_params() ?: $req->get_params();
		$user_id = $this->get_authenticated_user_id( $req );
		$user    = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user ) {
			return new WP_Error( 'pgd_unauthorized', 'Phiên đăng nhập hết hạn hoặc không hợp lệ.', array( 'status' => 401 ) );
		}

		$display_name = sanitize_text_field( (string) ( $body['displayName'] ?? $user->display_name ) );
		$email        = sanitize_email( (string) ( $body['email'] ?? $user->user_email ) );

		if ( '' === $display_name ) {
			return new WP_Error( 'pgd_invalid_name', 'Họ và tên không được để trống.', array( 'status' => 400 ) );
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'pgd_invalid_email', 'Email không hợp lệ.', array( 'status' => 400 ) );
		}
		$existing = email_exists( $email );
		if ( $existing && (int) $existing !== (int) $user_id ) {
			return new WP_Error( 'pgd_email_exists', 'Email này đã được sử dụng bởi tài khoản khác.', array( 'status' => 409 ) );
		}

		if ( isset( $body['username'] ) && 0 === strpos( $user->user_login, 'fb_' ) ) {
			$new_username = sanitize_user( (string) $body['username'], true );
			if ( '' !== $new_username && $new_username !== $user->user_login ) {
				if ( strlen( $new_username ) < 3 ) {
					return new WP_Error( 'pgd_invalid_username', 'Tên đăng nhập tối thiểu 3 ký tự.', array( 'status' => 400 ) );
				}
				if ( username_exists( $new_username ) ) {
					return new WP_Error( 'pgd_username_exists', 'Tên đăng nhập đã tồn tại.', array( 'status' => 409 ) );
				}
				global $wpdb;
				$wpdb->update(
					$wpdb->users,
					array( 'user_login' => $new_username ),
					array( 'ID' => $user_id ),
					array( '%s' ),
					array( '%d' )
				);
				clean_user_cache( $user_id );
			}
		}

		$updated = wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $display_name,
				'user_email'   => $email,
			)
		);
		if ( is_wp_error( $updated ) ) {
			return new WP_Error( 'pgd_update_failed', $updated->get_error_message(), array( 'status' => 400 ) );
		}

		if ( isset( $body['phone'] ) ) {
			update_user_meta( $user_id, 'pgd_phone', sanitize_text_field( (string) $body['phone'] ) );
		}
		if ( isset( $body['area'] ) ) {
			update_user_meta( $user_id, 'pgd_hamlet_area', sanitize_text_field( (string) $body['area'] ) );
		}
		if ( isset( $body['address'] ) ) {
			update_user_meta( $user_id, 'pgd_address', sanitize_text_field( (string) $body['address'] ) );
		}
		if ( isset( $body['gender'] ) ) {
			update_user_meta( $user_id, 'pgd_gender', sanitize_text_field( (string) $body['gender'] ) );
		}
		if ( isset( $body['avatar'] ) ) {
			$avatar = (string) $body['avatar'];
			if ( '' === $avatar || 0 === strpos( $avatar, 'data:image/' ) || 0 === strpos( $avatar, 'http' ) ) {
				update_user_meta( $user_id, 'pgd_avatar', $avatar );
			}
		}

		return rest_ensure_response( array( 'data' => $this->format_public_user( get_userdata( $user_id ) ) ) );
	}

	public function auth_change_password( WP_REST_Request $req ) {
		$body    = $req->get_json_params() ?: $req->get_params();
		$user_id = $this->get_authenticated_user_id( $req );
		$user    = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user ) {
			return new WP_Error( 'pgd_unauthorized', 'Phiên đăng nhập hết hạn hoặc không hợp lệ.', array( 'status' => 401 ) );
		}

		$current_password = (string) ( $body['currentPassword'] ?? '' );
		$new_password     = (string) ( $body['newPassword'] ?? '' );

		$needs_current = ! get_user_meta( $user_id, 'pgd_facebook_id', true ) || (bool) get_user_meta( $user_id, 'pgd_has_password', true );
		if ( $needs_current && ( '' === $current_password || ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) ) {
			return new WP_Error( 'pgd_wrong_password', 'Mật khẩu hiện tại không đúng.', array( 'status' => 400 ) );
		}
		$pw_check = PGD_Sys_Repo::validate_password_policy( $new_password );
		if ( is_wp_error( $pw_check ) ) {
			return $pw_check;
		}

		wp_set_password( $new_password, $user_id );
		update_user_meta( $user_id, 'pgd_has_password', 1 );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		return rest_ensure_response( array( 'data' => array( 'updated' => true ) ) );
	}

	public function auth_password_policy() {
		$sec = PGD_Sys_Repo::get_security_settings();
		return rest_ensure_response(
			array(
				'data' => array(
					'minLength'      => (int) ( $sec['min_password_len'] ?? 8 ),
					'requireStrong'  => ! empty( $sec['require_strong_pw'] ),
					'requireSpecial' => ! empty( $sec['require_special_pw'] ),
				),
			)
		);
	}

	private function resolve_post_id( $raw ) {
		if ( is_numeric( $raw ) ) {
			return absint( $raw );
		}
		$slug = sanitize_title( (string) $raw );
		if ( '' === $slug ) {
			return 0;
		}
		$posts = get_posts(
			array(
				'name'           => $slug,
				'post_type'      => 'any',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return ! empty( $posts[0] ) ? (int) $posts[0] : 0;
	}

	private function format_comment_item( $c ) {
		$uid     = (int) $c->user_id;
		$avatar  = $uid ? (string) get_user_meta( $uid, 'pgd_avatar', true ) : '';
		$history = get_comment_meta( $c->comment_ID, 'pgd_edit_history', true );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		return array(
			'id'           => (int) $c->comment_ID,
			'userId'       => $uid,
			'authorName'   => $c->comment_author,
			'authorAvatar' => $avatar,
			'content'      => $c->comment_content,
			'createdAt'    => $c->comment_date,
			'isEdited'     => ! empty( $history ),
			'editHistory'  => $history,
		);
	}

	public function list_post_comments( WP_REST_Request $req ) {
		$post_id = $this->resolve_post_id( $req->get_param( 'postId' ) );
		if ( ! $post_id ) {
			return rest_ensure_response( array( 'data' => array() ) );
		}
		$comments = get_comments(
			array(
				'post_id' => $post_id,
				'status'  => 'approve',
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			)
		);
		$items = array();
		foreach ( $comments as $c ) {
			$items[] = $this->format_comment_item( $c );
		}
		return rest_ensure_response(
			array(
				'data' => array(
					'items'        => $items,
					'commentsOpen' => comments_open( $post_id ),
					'showComments' => '0' !== get_post_meta( $post_id, '_pgd_show_comments', true ),
				),
			)
		);
	}

	public function create_post_comment( WP_REST_Request $req ) {
		$body    = $req->get_json_params() ?: $req->get_params();
		$post_id = $this->resolve_post_id( $body['postId'] ?? 0 );
		$content = trim( sanitize_textarea_field( (string) ( $body['content'] ?? '' ) ) );
		$user_id = $this->get_authenticated_user_id( $req );

		if ( ! $post_id || ! get_post( $post_id ) ) {
			return new WP_Error( 'pgd_invalid_post', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}
		if ( ! comments_open( $post_id ) ) {
			return new WP_Error( 'pgd_comments_closed', 'Bài viết này đã tắt bình luận.', array( 'status' => 403 ) );
		}
		if ( '' === $content ) {
			return new WP_Error( 'pgd_empty_comment', 'Vui lòng nhập nội dung bình luận.', array( 'status' => 400 ) );
		}

		$user = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user ) {
			return new WP_Error( 'pgd_login_required', 'Vui lòng đăng nhập để bình luận.', array( 'status' => 401 ) );
		}

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $post_id,
				'user_id'              => $user->ID,
				'comment_author'       => $user->display_name ?: $user->user_login,
				'comment_author_email' => $user->user_email,
				'comment_content'      => $content,
				'comment_approved'     => 1,
			)
		);
		if ( ! $comment_id ) {
			return new WP_Error( 'pgd_comment_failed', 'Không thể gửi bình luận.', array( 'status' => 500 ) );
		}

		$c = get_comment( $comment_id );
		return rest_ensure_response( array( 'data' => $this->format_comment_item( $c ) ) );
	}

	public function edit_post_comment( WP_REST_Request $req ) {
		$body       = $req->get_json_params() ?: $req->get_params();
		$comment_id = absint( $body['commentId'] ?? 0 );
		$user_id    = $this->get_authenticated_user_id( $req );
		$content    = trim( sanitize_textarea_field( (string) ( $body['content'] ?? '' ) ) );

		$c = $comment_id ? get_comment( $comment_id ) : null;
		if ( ! $c ) {
			return new WP_Error( 'pgd_comment_not_found', 'Không tìm thấy bình luận.', array( 'status' => 404 ) );
		}
		if ( ! $user_id || ( (int) $c->user_id !== (int) $user_id && ! user_can( $user_id, 'moderate_comments' ) ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền sửa bình luận này.', array( 'status' => 403 ) );
		}
		if ( '' === $content ) {
			return new WP_Error( 'pgd_empty_comment', 'Nội dung bình luận không được để trống.', array( 'status' => 400 ) );
		}

		$history = get_comment_meta( $comment_id, 'pgd_edit_history', true );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		array_unshift(
			$history,
			array(
				'content'  => $c->comment_content,
				'editedAt' => current_time( 'mysql' ),
			)
		);
		update_comment_meta( $comment_id, 'pgd_edit_history', $history );

		wp_update_comment(
			array(
				'comment_ID'      => $comment_id,
				'comment_content' => $content,
			)
		);

		return rest_ensure_response( array( 'data' => $this->format_comment_item( get_comment( $comment_id ) ) ) );
	}

	public function delete_post_comment( WP_REST_Request $req ) {
		$body       = $req->get_json_params() ?: $req->get_params();
		$comment_id = absint( $body['commentId'] ?? 0 );
		$user_id    = $this->get_authenticated_user_id( $req );

		$c = $comment_id ? get_comment( $comment_id ) : null;
		if ( ! $c ) {
			return new WP_Error( 'pgd_comment_not_found', 'Không tìm thấy bình luận.', array( 'status' => 404 ) );
		}
		if ( ! $user_id || ( (int) $c->user_id !== (int) $user_id && ! user_can( $user_id, 'moderate_comments' ) ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền xóa bình luận này.', array( 'status' => 403 ) );
		}

		wp_delete_comment( $comment_id, true );
		return rest_ensure_response( array( 'data' => array( 'deleted' => true ) ) );
	}

	public function report_post_comment( WP_REST_Request $req ) {
		$body       = $req->get_json_params() ?: $req->get_params();
		$comment_id = absint( $body['commentId'] ?? 0 );
		$user_id    = get_current_user_id() ?: absint( $body['userId'] ?? 0 );
		$reason     = sanitize_text_field( (string) ( $body['reason'] ?? 'Nội dung không phù hợp' ) );

		$c = $comment_id ? get_comment( $comment_id ) : null;
		if ( ! $c ) {
			return new WP_Error( 'pgd_comment_not_found', 'Không tìm thấy bình luận.', array( 'status' => 404 ) );
		}

		$reports = get_comment_meta( $comment_id, 'pgd_comment_reports', true );
		if ( ! is_array( $reports ) ) {
			$reports = array();
		}
		$reports[] = array(
			'userId'     => $user_id,
			'reason'     => $reason,
			'reportedAt' => current_time( 'mysql' ),
		);
		update_comment_meta( $comment_id, 'pgd_comment_reports', $reports );

		return rest_ensure_response( array( 'data' => array( 'reported' => true ) ) );
	}
}
