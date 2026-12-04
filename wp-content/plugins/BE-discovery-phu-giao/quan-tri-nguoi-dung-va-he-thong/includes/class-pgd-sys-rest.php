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
}
