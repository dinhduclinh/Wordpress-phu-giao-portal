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
		if ( strlen( $password ) < 6 ) {
			return new WP_Error( 'pgd_invalid_password', 'Mật khẩu tối thiểu 6 ký tự.', array( 'status' => 400 ) );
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
		$user_id = get_current_user_id() ?: (int) ( $body['userId'] ?? 0 );
		$user    = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy tài khoản.', array( 'status' => 404 ) );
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
		$user_id = get_current_user_id() ?: (int) ( $body['userId'] ?? 0 );
		$user    = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy tài khoản.', array( 'status' => 404 ) );
		}

		$current_password = (string) ( $body['currentPassword'] ?? '' );
		$new_password     = (string) ( $body['newPassword'] ?? '' );

		if ( '' === $current_password || ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
			return new WP_Error( 'pgd_wrong_password', 'Mật khẩu hiện tại không đúng.', array( 'status' => 400 ) );
		}
		if ( strlen( $new_password ) < 6 ) {
			return new WP_Error( 'pgd_invalid_password', 'Mật khẩu mới tối thiểu 6 ký tự.', array( 'status' => 400 ) );
		}

		wp_set_password( $new_password, $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		return rest_ensure_response( array( 'data' => array( 'updated' => true ) ) );
	}
}
