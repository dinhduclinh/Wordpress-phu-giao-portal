<?php

defined( 'ABSPATH' ) || exit;

class PGD_Sys_Repo {

	const ROLE_DEFINITIONS = array(
		'pgd_admin'     => array(
			'label' => 'Quản trị',
			'desc'  => 'Toàn quyền quản trị tài khoản, phân quyền, cấu hình, sao lưu và dữ liệu toàn xã.',
			'caps'  => array(
				'read'                    => true,
				'upload_files'            => true,
				'edit_posts'              => true,
				'edit_others_posts'       => true,
				'publish_posts'           => true,
				'delete_posts'            => true,
				'delete_others_posts'     => true,
				'manage_options'          => true,
				'pgd_cap_content_edit'    => true,
				'pgd_cap_content_approve' => true,
				'pgd_cap_feedback_view'   => true,
				'pgd_cap_feedback_handle' => true,
				'pgd_cap_feedback_assign' => true,
				'pgd_cap_map_manage'      => true,
				'pgd_cap_biz_manage'      => true,
				'pgd_cap_ui_manage'       => true,
				'pgd_cap_zalo_manage'     => true,
				'pgd_cap_stats_view'      => true,
				'pgd_cap_system_manage'   => true,
			),
		),
		'pgd_editor'    => array(
			'label' => 'Biên tập',
			'desc'  => 'Soạn thảo tin bài, thông báo, văn bản, cập nhật doanh nghiệp và bản đồ số.',
			'caps'  => array(
				'read'                    => true,
				'upload_files'            => true,
				'edit_posts'              => true,
				'edit_others_posts'       => true,
				'publish_posts'           => false,
				'pgd_cap_content_edit'    => true,
				'pgd_cap_content_approve' => false,
				'pgd_cap_feedback_view'   => true,
				'pgd_cap_feedback_handle' => false,
				'pgd_cap_map_manage'      => true,
				'pgd_cap_biz_manage'      => true,
				'pgd_cap_ui_manage'       => true,
				'pgd_cap_zalo_manage'     => false,
				'pgd_cap_stats_view'      => false,
				'pgd_cap_system_manage'   => false,
			),
		),
		'pgd_moderator' => array(
			'label' => 'Kiểm duyệt',
			'desc'  => 'Kiểm duyệt nội dung tin bài, xuất bản thông báo và phân loại/duyệt phản ánh.',
			'caps'  => array(
				'read'                    => true,
				'upload_files'            => true,
				'edit_posts'              => true,
				'edit_others_posts'       => true,
				'publish_posts'           => true,
				'pgd_cap_content_edit'    => true,
				'pgd_cap_content_approve' => true,
				'pgd_cap_feedback_view'   => true,
				'pgd_cap_feedback_handle' => false,
				'pgd_cap_map_manage'      => false,
				'pgd_cap_biz_manage'      => true,
				'pgd_cap_ui_manage'       => false,
				'pgd_cap_zalo_manage'     => true,
				'pgd_cap_stats_view'      => true,
				'pgd_cap_system_manage'   => false,
			),
		),
		'pgd_handler'   => array(
			'label' => 'Cán bộ tiếp nhận',
			'desc'  => 'Tiếp nhận phản ánh và chuyển đến Trưởng ấp hoặc Chính quyền.',
			'caps'  => array(
				'read'                    => true,
				'upload_files'            => true,
				'edit_posts'              => true,
				'edit_others_posts'       => true,
				'pgd_cap_content_edit'    => false,
				'pgd_cap_content_approve' => false,
				'pgd_cap_feedback_view'   => true,
				'pgd_cap_feedback_handle' => false,
				'pgd_cap_feedback_assign' => true,
				'pgd_cap_map_manage'      => true,
				'pgd_cap_biz_manage'      => false,
				'pgd_cap_ui_manage'       => false,
				'pgd_cap_zalo_manage'     => true,
				'pgd_cap_stats_view'      => true,
				'pgd_cap_system_manage'   => false,
			),
		),
		'pgd_leader'    => array(
			'label' => 'Lãnh đạo',
			'desc'  => 'Theo dõi toàn bộ thống kê, tiến độ xử lý, nhật ký hệ thống và phê duyệt chỉ đạo.',
			'caps'  => array(
				'read'                    => true,
				'edit_posts'              => true,
				'edit_others_posts'       => true,
				'publish_posts'           => true,
				'pgd_cap_content_edit'    => false,
				'pgd_cap_content_approve' => true,
				'pgd_cap_feedback_view'   => true,
				'pgd_cap_feedback_handle' => false,
				'pgd_cap_feedback_assign' => false,
				'pgd_cap_map_manage'      => true,
				'pgd_cap_biz_manage'      => true,
				'pgd_cap_ui_manage'       => false,
				'pgd_cap_zalo_manage'     => true,
				'pgd_cap_stats_view'      => true,
				'pgd_cap_system_manage'   => false,
			),
		),
		'pgd_hamlet_leader' => array(
			'label' => 'Trưởng ấp',
			'desc'  => 'Xem và xử lý phản ánh được chuyển đến đúng ấp được phân công.',
			'caps'  => array( 'read' => true, 'upload_files' => true, 'pgd_cap_feedback_view' => true, 'pgd_cap_feedback_handle' => true, 'pgd_cap_feedback_assign' => false ),
		),
		'pgd_government' => array(
			'label' => 'Chính quyền',
			'desc'  => 'Theo dõi tất cả phản ánh trên toàn xã; không tiếp nhận, phân công hoặc xử lý đơn.',
			'caps'  => array( 'read' => true, 'pgd_cap_feedback_view' => true, 'pgd_cap_feedback_handle' => false, 'pgd_cap_feedback_assign' => false, 'pgd_cap_stats_view' => true ),
		),
	);

	const CAPABILITY_LABELS = array(
		'pgd_cap_content_edit'    => 'Soạn tin bài / Văn bản',
		'pgd_cap_content_approve' => 'Duyệt & Xuất bản nội dung',
		'pgd_cap_feedback_view'   => 'Xem phản ánh kiến nghị',
		'pgd_cap_feedback_assign' => 'Tiếp nhận & Phân công phản ánh',
		'pgd_cap_feedback_handle' => 'Xử lý & Trả lời phản ánh',
		'pgd_cap_map_manage'      => 'Quản lý Địa phương & Bản đồ',
		'pgd_cap_biz_manage'      => 'Quản lý Doanh nghiệp & Dự án',
		'pgd_cap_ui_manage'       => 'Quản lý Giao diện & Trang chủ',
		'pgd_cap_zalo_manage'     => 'Tích hợp & Gửi Zalo OA',
		'pgd_cap_stats_view'      => 'Xem Thống kê & Báo cáo',
		'pgd_cap_system_manage'   => 'Quản trị Người dùng & Hệ thống',
	);

	const DATA_SCOPE_FIELDS = array(
		'infrastructure'   => 'Hạ tầng - Giao thông',
		'environment'      => 'Môi trường - Đô thị',
		'security'         => 'An ninh trật tự',
		'admin'            => 'Hành chính công',
		'education_health' => 'Giáo dục - Y tế',
		'other'            => 'Lĩnh vực khác',
	);

	const DATA_SCOPE_CATEGORIES = array(
		'tin-tuc'   => 'Tin tức - Sự kiện',
		'thong-bao' => 'Thông báo',
		'van-ban'   => 'Văn bản chỉ đạo',
		'du-lich'   => 'Khám phá & Du lịch',
	);

	public static function ensure_roles_registered( $force = false ) {
		if ( ! $force && '1.0' === get_option( 'pgd_roles_synced_v1' ) ) {
			return;
		}

		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			if ( ! $admin_role->has_cap( 'pgd_cap_feedback_assign' ) ) {
				$admin_role->add_cap( 'pgd_cap_feedback_assign' );
			}
			foreach ( self::CAPABILITY_LABELS as $cap => $label ) {
				if ( ! $admin_role->has_cap( $cap ) ) {
					$admin_role->add_cap( $cap );
				}
			}
		}

		foreach ( self::ROLE_DEFINITIONS as $slug => $def ) {
			$role = get_role( $slug );
			if ( ! $role ) {
				$role = add_role( $slug, $def['label'], $def['caps'] );
			}
			if ( $role ) {
				foreach ( array_keys( self::CAPABILITY_LABELS ) as $cap ) {
					$should_have = ! empty( $def['caps'][ $cap ] );
					$currently   = $role->has_cap( $cap );
					if ( $should_have && ! $currently ) {
						$role->add_cap( $cap );
					} elseif ( ! $should_have && $currently ) {
						$role->remove_cap( $cap );
					}
				}
			}
		}

		update_option( 'pgd_roles_synced_v1', '1.0', true );
	}

	/* -------------------------------------------------------------------------
	 * 8.1 QUẢN LÝ TÀI KHOẢN (wp_users + wp_usermeta)
	 * ---------------------------------------------------------------------- */

	public static function get_users( array $args = array() ) {
		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page = min( 100, max( 1, absint( $args['per_page'] ?? 10 ) ) );
		$role     = sanitize_key( (string) ( $args['role'] ?? 'all' ) );
		$status   = sanitize_key( (string) ( $args['status'] ?? 'all' ) );
		$search   = sanitize_text_field( (string) ( $args['search'] ?? '' ) );

		$query_args = array(
			'orderby' => 'ID',
			'order'   => 'DESC',
			'number'  => -1,
		);
		if ( '' !== $role && 'all' !== $role ) {
			if ( 'pgd_admin' === $role ) {
				$query_args['role__in'] = array( 'pgd_admin', 'administrator' );
			} else {
				$query_args['role'] = $role;
			}
		}
		if ( '' !== $search ) {
			$query_args['search']         = '*' . $search . '*';
			$query_args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		$all_users = get_users( $query_args );
		$filtered  = array();
		foreach ( $all_users as $u ) {
			$formatted = self::format_user( $u );
			if ( 'all' !== $status && $formatted['status'] !== $status ) {
				continue;
			}
			$filtered[] = $formatted;
		}

		$total       = count( $filtered );
		$offset      = ( $page - 1 ) * $per_page;
		$paged_items = array_slice( $filtered, $offset, $per_page );

		return array(
			'items'      => $paged_items,
			'total'      => $total,
			'page'       => $page,
			'perPage'    => $per_page,
			'totalPages' => max( 1, (int) ceil( $total / $per_page ) ),
		);
	}

	public static function format_user( WP_User $u ) {
		$status = get_user_meta( $u->ID, 'pgd_account_status', true );
		$status = 'locked' === $status ? 'locked' : 'active';
		$roles  = (array) $u->roles;
		$role   = $roles[0] ?? 'subscriber';

		$role_label = self::ROLE_DEFINITIONS[ $role ]['label'] ?? ( 'administrator' === $role ? 'Quản trị' : ( 'subscriber' === $role ? 'Người dân' : ucfirst( $role ) ) );
		$scope      = self::get_user_data_scope( $u->ID );

		return array(
			'id'         => (int) $u->ID,
			'username'   => $u->user_login,
			'displayName'=> $u->display_name,
			'email'      => $u->user_email,
			'phone'      => (string) get_user_meta( $u->ID, 'pgd_phone', true ),
			'department' => (string) get_user_meta( $u->ID, 'pgd_department', true ),
			'hamletArea' => (string) get_user_meta( $u->ID, 'pgd_hamlet_area', true ),
			'position'   => (string) get_user_meta( $u->ID, 'pgd_position', true ),
			'role'       => $role,
			'roleLabel'  => $role_label,
			'status'     => $status,
			'dataScope'  => $scope,
			'registered' => $u->user_registered,
		);
	}

	public static function save_user( array $data, $id = 0 ) {
		$id           = absint( $id );
		$display_name = sanitize_text_field( (string) ( $data['displayName'] ?? '' ) );
		$email        = sanitize_email( (string) ( $data['email'] ?? '' ) );
		$role         = sanitize_key( (string) ( $data['role'] ?? 'pgd_editor' ) );
		$password     = (string) ( $data['password'] ?? '' );

		if ( '' === $display_name || '' === $email ) {
			return new WP_Error( 'pgd_sys_invalid', 'Họ tên và Email không được để trống.', array( 'status' => 400 ) );
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'pgd_sys_invalid_email', 'Địa chỉ Email không hợp lệ.', array( 'status' => 400 ) );
		}
		if ( ! get_role( $role ) ) {
			$role = 'pgd_editor';
		}
		$hamlet_area = sanitize_text_field( (string) ( $data['hamletArea'] ?? '' ) );
		if ( 'pgd_hamlet_leader' === $role && '' === $hamlet_area ) {
			return new WP_Error( 'pgd_sys_hamlet_required', 'Vui lòng gán Trưởng ấp vào một ấp cụ thể.', array( 'status' => 400 ) );
		}
		if ( 'pgd_hamlet_leader' === $role && class_exists( 'PGD_Feedback_Repo' ) ) {
			$canonical_area = '';
			foreach ( PGD_Feedback_Repo::get_area_options() as $area_option ) {
				if ( 'khu vuc khac' === remove_accents( mb_strtolower( trim( $area_option ), 'UTF-8' ) ) ) { continue; }
				if ( remove_accents( mb_strtolower( trim( $area_option ), 'UTF-8' ) ) === remove_accents( mb_strtolower( trim( $hamlet_area ), 'UTF-8' ) ) ) { $canonical_area = $area_option; break; }
			}
			if ( '' === $canonical_area ) { return new WP_Error( 'pgd_sys_hamlet_invalid', 'Ấp được gán không có trong danh mục địa bàn.', array( 'status' => 400 ) ); }
			$hamlet_area = $canonical_area;
		}

		if ( '' !== $password ) {
			if ( isset( $data['passwordConfirm'] ) && $password !== (string) $data['passwordConfirm'] ) {
				return new WP_Error( 'pgd_sys_pw_mismatch', 'Mật khẩu nhập lại không khớp.', array( 'status' => 400 ) );
			}
			$pw_check = self::validate_password_policy( $password );
			if ( is_wp_error( $pw_check ) ) {
				return $pw_check;
			}
		}

		if ( $id > 0 ) {
			$user = get_user_by( 'id', $id );
			if ( ! $user ) {
				return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy tài khoản.', array( 'status' => 404 ) );
			}
			if ( $id === get_current_user_id() && in_array( 'administrator', (array) $user->roles, true ) && 'pgd_admin' === $role ) {
				$role = 'administrator';
			}
			$update_args = array(
				'ID'           => $id,
				'display_name' => $display_name,
				'user_email'   => $email,
				'role'         => $role,
			);
			if ( '' !== $password ) {
				$update_args['user_pass'] = $password;
			}
			$res = wp_update_user( $update_args );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$action_type = 'update';
		} else {
			$username = sanitize_user( (string) ( $data['username'] ?? '' ), true );
			if ( '' === $username || '' === $password ) {
				return new WP_Error( 'pgd_sys_invalid', 'Tên đăng nhập và mật khẩu là bắt buộc khi tạo mới.', array( 'status' => 400 ) );
			}
			if ( username_exists( $username ) ) {
				return new WP_Error( 'pgd_sys_dup_user', 'Tên đăng nhập đã tồn tại.', array( 'status' => 409 ) );
			}
			$res = wp_insert_user(
				array(
					'user_login'   => $username,
					'user_pass'    => $password,
					'user_email'   => $email,
					'display_name' => $display_name,
					'role'         => $role,
				)
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$id          = (int) $res;
			$action_type = 'create';
		}

		update_user_meta( $id, 'pgd_phone', sanitize_text_field( (string) ( $data['phone'] ?? '' ) ) );
		update_user_meta( $id, 'pgd_department', sanitize_text_field( (string) ( $data['department'] ?? '' ) ) );
		update_user_meta( $id, 'pgd_hamlet_area', $hamlet_area );
		update_user_meta( $id, 'pgd_position', sanitize_text_field( (string) ( $data['position'] ?? '' ) ) );
		$status = 'locked' === sanitize_key( (string) ( $data['status'] ?? 'active' ) ) ? 'locked' : 'active';
		if ( $id === get_current_user_id() ) {
			$status = 'active';
		}
		update_user_meta( $id, 'pgd_account_status', $status );

		self::log_action(
			$action_type,
			'users',
			$id,
			$display_name,
			'Vai trò: ' . $role . ' | Bộ phận: ' . ( $data['department'] ?? '' )
		);

		return self::format_user( get_user_by( 'id', $id ) );
	}

	public static function toggle_user_lock( $id ) {
		$id = absint( $id );
		if ( $id === get_current_user_id() ) {
			return new WP_Error( 'pgd_sys_self_lock', 'Không thể tự khóa tài khoản đang đăng nhập.', array( 'status' => 400 ) );
		}
		$user = get_user_by( 'id', $id );
		if ( ! $user ) {
			return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy tài khoản.', array( 'status' => 404 ) );
		}
		$cur  = get_user_meta( $id, 'pgd_account_status', true );
		$next = ( 'locked' === $cur ) ? 'active' : 'locked';
		update_user_meta( $id, 'pgd_account_status', $next );

		if ( 'locked' === $next && class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $id )->destroy_all();
		}

		self::log_action(
			'lock',
			'users',
			$id,
			$user->display_name,
			'locked' === $next ? 'Đã khóa tài khoản cán bộ' : 'Đã mở khóa tài khoản cán bộ'
		);

		return self::format_user( $user );
	}

	public static function change_user_password( $id, $password, $confirm ) {
		$id       = absint( $id );
		$password = (string) $password;
		$confirm  = (string) $confirm;
		$user     = get_user_by( 'id', $id );
		if ( ! $user ) {
			return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy tài khoản.', array( 'status' => 404 ) );
		}
		if ( '' === $password ) {
			return new WP_Error( 'pgd_sys_invalid', 'Vui lòng nhập mật khẩu mới.', array( 'status' => 400 ) );
		}
		if ( $password !== $confirm ) {
			return new WP_Error( 'pgd_sys_pw_mismatch', 'Mật khẩu nhập lại không khớp.', array( 'status' => 400 ) );
		}
		$pw_check = self::validate_password_policy( $password );
		if ( is_wp_error( $pw_check ) ) {
			return $pw_check;
		}
		$res = wp_update_user(
			array(
				'ID'        => $id,
				'user_pass' => $password,
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		self::log_action( 'update', 'users', $id, $user->display_name, 'Đổi mật khẩu tài khoản cán bộ' );
		return array( 'ok' => true );
	}

	/* -------------------------------------------------------------------------
	 * 8.2 PHÂN QUYỀN CHỨC NĂNG
	 * ---------------------------------------------------------------------- */

	public static function get_roles_matrix() {
		self::ensure_roles_registered();
		$out = array();
		foreach ( self::ROLE_DEFINITIONS as $slug => $def ) {
			$role_obj = get_role( $slug );
			$caps     = array();
			foreach ( self::CAPABILITY_LABELS as $cap => $label ) {
				$caps[ $cap ] = $role_obj ? $role_obj->has_cap( $cap ) : false;
			}
			$out[] = array(
				'slug'        => $slug,
				'label'       => $def['label'],
				'description' => $def['desc'],
				'caps'        => $caps,
			);
		}
		return array(
			'roles'        => $out,
			'capabilities' => self::CAPABILITY_LABELS,
		);
	}

	public static function update_role_caps( $role_slug, array $caps ) {
		$role_slug = sanitize_key( $role_slug );
		if ( ! isset( self::ROLE_DEFINITIONS[ $role_slug ] ) ) {
			return new WP_Error( 'pgd_sys_invalid_role', 'Vai trò không hợp lệ.', array( 'status' => 400 ) );
		}
		$role_obj = get_role( $role_slug );
		if ( ! $role_obj ) {
			return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy vai trò.', array( 'status' => 404 ) );
		}
		if ( 'pgd_handler' === $role_slug ) { $caps['pgd_cap_feedback_handle'] = false; $caps['pgd_cap_feedback_assign'] = true; }
		if ( in_array( $role_slug, array( 'pgd_leader', 'pgd_government' ), true ) ) { $caps['pgd_cap_feedback_handle'] = false; $caps['pgd_cap_feedback_assign'] = false; }
		if ( 'pgd_hamlet_leader' === $role_slug ) { $caps['pgd_cap_feedback_handle'] = true; $caps['pgd_cap_feedback_assign'] = false; }

		foreach ( self::CAPABILITY_LABELS as $cap => $label ) {
			if ( ! empty( $caps[ $cap ] ) ) {
				$role_obj->add_cap( $cap );
			} else {
				$role_obj->remove_cap( $cap );
			}
		}
		// Keep publish_posts synced with content approval capability.
		if ( ! empty( $caps['pgd_cap_content_approve'] ) ) {
			$role_obj->add_cap( 'publish_posts' );
		} else {
			$role_obj->remove_cap( 'publish_posts' );
		}

		self::log_action( 'update', 'roles', $role_slug, self::ROLE_DEFINITIONS[ $role_slug ]['label'], 'Cập nhật ma trận phân quyền chức năng' );
		return self::get_roles_matrix();
	}

	/* -------------------------------------------------------------------------
	 * 8.3 PHÂN QUYỀN DỮ LIỆU (Lĩnh vực, Chuyên mục, Bộ phận/Địa bàn)
	 * ---------------------------------------------------------------------- */

	public static function get_user_data_scope( $user_id ) {
		$raw = get_user_meta( absint( $user_id ), 'pgd_data_scope', true );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		return array(
			'allAccess'  => ! isset( $raw['allAccess'] ) ? true : (bool) $raw['allAccess'],
			'fields'     => array_values( array_map( 'sanitize_key', (array) ( $raw['fields'] ?? array() ) ) ),
			'categories' => array_values( array_map( 'sanitize_key', (array) ( $raw['categories'] ?? array() ) ) ),
		);
	}

	public static function save_user_data_scope( $user_id, array $scope ) {
		$user_id = absint( $user_id );
		$user    = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy tài khoản.', array( 'status' => 404 ) );
		}

		$clean = array(
			'allAccess'  => ! empty( $scope['allAccess'] ),
			'fields'     => array_values( array_intersect( array_keys( self::DATA_SCOPE_FIELDS ), array_map( 'sanitize_key', (array) ( $scope['fields'] ?? array() ) ) ) ),
			'categories' => array_values( array_intersect( array_keys( self::DATA_SCOPE_CATEGORIES ), array_map( 'sanitize_key', (array) ( $scope['categories'] ?? array() ) ) ) ),
		);
		update_user_meta( $user_id, 'pgd_data_scope', $clean );
		self::log_action( 'update', 'data_scope', $user_id, $user->display_name, 'Cập nhật phạm vi dữ liệu: ' . ( $clean['allAccess'] ? 'Toàn bộ' : 'Giới hạn theo lĩnh vực/chuyên mục/ấp' ) );
		return $clean;
	}

	public static function user_can_access_scope( $user_id, $type, $value ) {
		$user = get_user_by( 'id', absint( $user_id ) );
		if ( ! $user ) {
			return false;
		}
		if ( in_array( 'administrator', (array) $user->roles, true ) || in_array( 'pgd_admin', (array) $user->roles, true ) || in_array( 'pgd_leader', (array) $user->roles, true ) ) {
			return true;
		}
		$scope = self::get_user_data_scope( $user_id );
		if ( ! empty( $scope['allAccess'] ) ) {
			return true;
		}
		$list = $scope[ $type ] ?? array();
		return empty( $list ) ? false : in_array( $value, $list, true );
	}

	/* -------------------------------------------------------------------------
	 * 8.4 CẤU HÌNH HỆ THỐNG
	 * ---------------------------------------------------------------------- */

	public static function get_system_settings() {
		$saved = get_option( 'pgd_sys_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), PGD_Sys_DB::default_system_settings() );
	}

	public static function save_system_settings( array $data ) {
		$cur   = self::get_system_settings();
		$clean = array(
			'site_name'       => sanitize_text_field( (string) ( $data['site_name'] ?? $cur['site_name'] ) ),
			'commune_name'    => sanitize_text_field( (string) ( $data['commune_name'] ?? $cur['commune_name'] ) ),
			'frontend_url'    => esc_url_raw( rtrim( (string) ( $data['frontend_url'] ?? $cur['frontend_url'] ), '/' ) ),
			'slogan'          => sanitize_text_field( (string) ( $data['slogan'] ?? $cur['slogan'] ) ),
			'logo_url'        => esc_url_raw( (string) ( $data['logo_url'] ?? $cur['logo_url'] ) ),
			'address'         => sanitize_text_field( (string) ( $data['address'] ?? $cur['address'] ) ),
			'hotline'         => sanitize_text_field( (string) ( $data['hotline'] ?? $cur['hotline'] ) ),
			'contact_email'   => sanitize_email( (string) ( $data['contact_email'] ?? $cur['contact_email'] ) ),
			'working_hours'   => sanitize_text_field( (string) ( $data['working_hours'] ?? $cur['working_hours'] ) ),
			'seo_title'       => sanitize_text_field( (string) ( $data['seo_title'] ?? $cur['seo_title'] ) ),
			'seo_description' => sanitize_textarea_field( (string) ( $data['seo_description'] ?? $cur['seo_description'] ) ),
			'seo_keywords'    => sanitize_text_field( (string) ( $data['seo_keywords'] ?? $cur['seo_keywords'] ) ),
			'og_image'        => esc_url_raw( (string) ( $data['og_image'] ?? $cur['og_image'] ) ),
		);
		update_option( 'pgd_sys_settings', $clean );
		if ( '' !== $clean['site_name'] ) {
			update_option( 'blogname', $clean['site_name'] );
		}
		if ( '' !== $clean['contact_email'] && is_email( $clean['contact_email'] ) ) {
			update_option( 'admin_email', $clean['contact_email'] );
		}
		self::log_action( 'config', 'settings', 'system', $clean['commune_name'], 'Cập nhật cấu hình hệ thống, liên hệ & SEO' );
		return $clean;
	}

	/* -------------------------------------------------------------------------
	 * 8.5 NHẬT KÝ THAO TÁC (Audit Log)
	 * ---------------------------------------------------------------------- */

	public static function log_action( $action_type, $module, $object_id = '', $object_title = '', $detail = '', $user_id = null ) {
		global $wpdb;
		$uid  = null !== $user_id ? absint( $user_id ) : get_current_user_id();
		$user = $uid > 0 ? get_user_by( 'id', $uid ) : null;

		$username = $user ? $user->user_login : ( 'login_failed' === $action_type ? sanitize_text_field( (string) $object_id ) : 'system' );
		$role     = $user && ! empty( $user->roles ) ? (string) $user->roles[0] : '';

		$wpdb->insert(
			PGD_Sys_DB::audit_table(),
			array(
				'user_id'      => $uid,
				'username'     => $username,
				'user_role'    => $role,
				'action_type'  => sanitize_key( $action_type ),
				'module'       => sanitize_key( $module ),
				'object_id'    => sanitize_text_field( (string) $object_id ),
				'object_title' => mb_substr( sanitize_text_field( (string) $object_title ), 0, 300, 'UTF-8' ),
				'detail'       => sanitize_textarea_field( (string) $detail ),
				'ip_address'   => sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ),
				'created_at'   => gmdate( 'Y-m-d H:i:s', time() + 7 * HOUR_IN_SECONDS ),
			)
		);
	}

	public static function get_audit_logs( array $args = array() ) {
		global $wpdb;
		$tbl    = PGD_Sys_DB::audit_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['action_type'] ) && 'all' !== $args['action_type'] ) {
			$where[]  = 'action_type = %s';
			$params[] = sanitize_key( $args['action_type'] );
		}
		if ( ! empty( $args['module'] ) && 'all' !== $args['module'] ) {
			$where[]  = 'module = %s';
			$params[] = sanitize_key( $args['module'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(username LIKE %s OR object_title LIKE %s OR detail LIKE %s OR ip_address LIKE %s)';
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
			'items'      => array_map(
				function ( $r ) {
					return array(
						'id'          => (int) $r['id'],
						'userId'      => (int) $r['user_id'],
						'username'    => $r['username'],
						'userRole'    => $r['user_role'],
						'actionType'  => $r['action_type'],
						'module'      => $r['module'],
						'objectId'    => $r['object_id'],
						'objectTitle' => $r['object_title'],
						'detail'      => $r['detail'],
						'ipAddress'   => $r['ip_address'],
						'createdAt'   => $r['created_at'],
					);
				},
				$rows ?: array()
			),
			'total'      => $total,
			'page'       => $page,
			'perPage'    => $per_page,
			'totalPages' => max( 1, (int) ceil( $total / $per_page ) ),
		);
	}

	/* -------------------------------------------------------------------------
	 * 8.6 SAO LƯU & PHỤC HỒI DỮ LIỆU
	 * ---------------------------------------------------------------------- */

	private static function backup_dir() {
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'pgd-backups';
		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
			@file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" );
			@file_put_contents( $dir . '/.htaccess', "Deny from all\n" );
		}
		return $dir;
	}

	public static function get_backups() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . PGD_Sys_DB::backups_table() . ' ORDER BY id DESC LIMIT 50', ARRAY_A );
		return array_map(
			function ( $r ) {
				return array(
					'id'          => (int) $r['id'],
					'fileName'    => $r['file_name'],
					'fileSize'    => (int) $r['file_size'],
					'tablesCount' => (int) $r['tables_count'],
					'rowsCount'   => (int) $r['rows_count'],
					'note'        => $r['note'],
					'createdBy'   => $r['created_by'],
					'status'      => $r['status'],
					'createdAt'   => $r['created_at'],
				);
			},
			$rows ?: array()
		);
	}

	public static function create_backup( $note = '' ) {
		global $wpdb;
		$dir        = self::backup_dir();
		$file_name  = 'pgd-backup-' . wp_date( 'Ymd-His' ) . '-' . substr( md5( microtime( true ) ), 0, 6 ) . '.json';
		$file_path  = $dir . '/' . $file_name;
		$all_tables = $wpdb->get_col( 'SHOW TABLES' );

		$dump       = array(
			'generated_at' => current_time( 'Y-m-d H:i:s' ),
			'site_url'     => get_site_url(),
			'prefix'       => $wpdb->prefix,
			'tables'       => array(),
		);
		$tables_cnt = 0;
		$rows_cnt   = 0;

		foreach ( $all_tables as $tbl ) {
			// Backup all pgd custom tables + core WP tables (skip transient-heavy or audit/backup tables themselves).
			if ( 0 !== strpos( $tbl, $wpdb->prefix ) ) {
				continue;
			}
			if ( in_array( $tbl, array( PGD_Sys_DB::backups_table(), PGD_Sys_DB::audit_table() ), true ) ) {
				continue;
			}
			$rows                     = $wpdb->get_results( "SELECT * FROM `{$tbl}`", ARRAY_A );
			$dump['tables'][ $tbl ]   = $rows ?: array();
			++$tables_cnt;
			$rows_cnt += count( $dump['tables'][ $tbl ] );
		}

		$json = wp_json_encode( $dump );
		if ( false === @file_put_contents( $file_path, $json ) ) {
			return new WP_Error( 'pgd_sys_backup_write', 'Không thể ghi file sao lưu.', array( 'status' => 500 ) );
		}

		$user = wp_get_current_user();
		$wpdb->insert(
			PGD_Sys_DB::backups_table(),
			array(
				'file_name'    => $file_name,
				'file_path'    => $file_path,
				'file_size'    => filesize( $file_path ),
				'tables_count' => $tables_cnt,
				'rows_count'   => $rows_cnt,
				'note'         => sanitize_text_field( (string) $note ),
				'created_by'   => $user->user_login ?: 'system',
				'status'       => 'ready',
				'created_at'   => gmdate( 'Y-m-d H:i:s', time() + 7 * HOUR_IN_SECONDS ),
			)
		);
		$id = (int) $wpdb->insert_id;

		self::log_action( 'backup', 'backup', $id, $file_name, "Sao lưu {$tables_cnt} bảng ({$rows_cnt} bản ghi)" );
		return array(
			'id'          => $id,
			'fileName'    => $file_name,
			'tablesCount' => $tables_cnt,
			'rowsCount'   => $rows_cnt,
		);
	}

	public static function restore_backup( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PGD_Sys_DB::backups_table() . ' WHERE id = %d', absint( $id ) ), ARRAY_A );
		if ( ! $row || ! file_exists( $row['file_path'] ) ) {
			return new WP_Error( 'pgd_sys_not_found', 'Không tìm thấy file sao lưu.', array( 'status' => 404 ) );
		}

		$dump = json_decode( file_get_contents( $row['file_path'] ), true );
		if ( empty( $dump['tables'] ) || ! is_array( $dump['tables'] ) ) {
			return new WP_Error( 'pgd_sys_bad_backup', 'File sao lưu không hợp lệ.', array( 'status' => 400 ) );
		}

		$restored_tables = 0;
		$restored_rows   = 0;

		foreach ( $dump['tables'] as $tbl => $rows ) {
			// Restore custom wp_pgd_* tables safely (leave wp_users/wp_options untouched unless pgd_* to prevent kicking current admin out).
			if ( 0 !== strpos( $tbl, $wpdb->prefix . 'pgd_' ) ) {
				continue;
			}
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) );
			if ( $exists !== $tbl ) {
				continue;
			}
			$wpdb->query( "TRUNCATE TABLE `{$tbl}`" );
			foreach ( (array) $rows as $r ) {
				if ( is_array( $r ) ) {
					$wpdb->insert( $tbl, $r );
					++$restored_rows;
				}
			}
			++$restored_tables;
		}

		self::log_action( 'restore', 'backup', $id, $row['file_name'], "Phục hồi {$restored_tables} bảng ({$restored_rows} bản ghi)" );
		return array(
			'ok'             => true,
			'restoredTables' => $restored_tables,
			'restoredRows'   => $restored_rows,
		);
	}

	public static function delete_backup( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PGD_Sys_DB::backups_table() . ' WHERE id = %d', absint( $id ) ), ARRAY_A );
		if ( ! $row ) {
			return false;
		}
		if ( ! empty( $row['file_path'] ) && file_exists( $row['file_path'] ) ) {
			@unlink( $row['file_path'] );
		}
		$wpdb->delete( PGD_Sys_DB::backups_table(), array( 'id' => absint( $id ) ) );
		self::log_action( 'delete', 'backup', $id, $row['file_name'], 'Xóa bản sao lưu' );
		return true;
	}

	public static function get_backup_file( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PGD_Sys_DB::backups_table() . ' WHERE id = %d', absint( $id ) ), ARRAY_A );
	}

	/* -------------------------------------------------------------------------
	 * 8.7 BẢO MẬT
	 * ---------------------------------------------------------------------- */

	public static function get_security_settings() {
		$saved = get_option( 'pgd_sys_security', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), PGD_Sys_DB::default_security_settings() );
	}

	public static function save_security_settings( array $data ) {
		$clean = array(
			'max_login_attempts' => max( 3, min( 20, absint( $data['max_login_attempts'] ?? 5 ) ) ),
			'lockout_minutes'    => max( 1, min( 1440, absint( $data['lockout_minutes'] ?? 15 ) ) ),
			'min_password_len'   => max( 6, min( 32, absint( $data['min_password_len'] ?? 8 ) ) ),
			'require_strong_pw'  => ! empty( $data['require_strong_pw'] ) ? 1 : 0,
			'require_special_pw' => ! empty( $data['require_special_pw'] ) ? 1 : 0,
			'mask_citizen_pii'   => ! empty( $data['mask_citizen_pii'] ) ? 1 : 0,
			'force_rest_auth'    => ! empty( $data['force_rest_auth'] ) ? 1 : 0,
		);
		update_option( 'pgd_sys_security', $clean );
		self::log_action( 'config', 'security', 'policy', 'Cấu hình bảo mật', wp_json_encode( $clean ) );
		return $clean;
	}

	public static function validate_password_policy( $password ) {
		$sec = self::get_security_settings();
		$min = (int) $sec['min_password_len'];
		if ( strlen( $password ) < $min ) {
			return new WP_Error( 'pgd_sys_weak_pw', "Mật khẩu phải có ít nhất {$min} ký tự.", array( 'status' => 400 ) );
		}
		if ( ! empty( $sec['require_strong_pw'] ) ) {
			if ( ! preg_match( '/[A-Z]/', $password ) || ! preg_match( '/[0-9]/', $password ) ) {
				return new WP_Error( 'pgd_sys_weak_pw', 'Mật khẩu phải chứa ít nhất 1 chữ hoa và 1 chữ số.', array( 'status' => 400 ) );
			}
		}
		if ( ! empty( $sec['require_special_pw'] ) ) {
			if ( ! preg_match( '/[^A-Za-z0-9]/', $password ) ) {
				return new WP_Error( 'pgd_sys_weak_pw', 'Mật khẩu phải chứa ít nhất 1 ký tự đặc biệt.', array( 'status' => 400 ) );
			}
		}
		return true;
	}

	public static function get_lockouts() {
		$list = get_option( 'pgd_sys_lockouts', array() );
		if ( ! is_array( $list ) ) {
			return array();
		}
		$now   = time();
		$valid = array();
		foreach ( $list as $key => $item ) {
			if ( ! empty( $item['locked_until'] ) && (int) $item['locked_until'] > $now ) {
				$valid[ $key ] = $item;
			}
		}
		if ( count( $valid ) !== count( $list ) ) {
			update_option( 'pgd_sys_lockouts', $valid );
		}
		return array_values( $valid );
	}

	public static function clear_lockouts() {
		update_option( 'pgd_sys_lockouts', array() );
		self::log_action( 'update', 'security', 'lockouts', 'Xóa danh sách IP/TK bị tạm khóa', 'Mở khóa toàn bộ bộ đếm đăng nhập sai' );
		return true;
	}

	public static function destroy_other_sessions() {
		$uid = get_current_user_id();
		if ( $uid > 0 && class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $uid )->destroy_others( wp_get_session_token() );
		}
		self::log_action( 'update', 'security', $uid, 'Đăng xuất phiên khác', 'Đã đăng xuất toàn bộ phiên đăng nhập trên thiết bị khác' );
		return true;
	}
}
