<?php

defined( 'ABSPATH' ) || exit;

class PGD_Sys_Hooks {

	public static function init() {
		// Security: block locked accounts + brute-force lockout.
		add_filter( 'authenticate', array( __CLASS__, 'check_account_and_lockout' ), 30, 3 );
		add_action( 'wp_login_failed', array( __CLASS__, 'on_login_failed' ), 10, 1 );
		add_action( 'wp_login', array( __CLASS__, 'on_login_success' ), 10, 2 );

		// Reuse the configured organization logo in WordPress login and admin bar.
		add_filter( 'login_headerurl', array( __CLASS__, 'login_logo_url' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'print_login_branding' ) );
		add_action( 'admin_head', array( __CLASS__, 'print_admin_bar_branding' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_admin_bar_branding' ) );

		// Audit logging for core WP & custom PGD actions.
		add_action( 'transition_post_status', array( __CLASS__, 'on_post_transition' ), 10, 3 );
		add_action( 'delete_post', array( __CLASS__, 'on_post_delete' ), 10, 1 );
		add_action( 'pgd_feedback_created', array( __CLASS__, 'on_feedback_created' ), 10, 1 );
		add_action( 'pgd_feedback_updated', array( __CLASS__, 'on_feedback_updated' ), 10, 2 );
	}

	private static function get_brand_logo_url() {
		$settings = PGD_Sys_Repo::get_system_settings();
		return esc_url( (string) ( $settings['logo_url'] ?? '' ) );
	}

	public static function login_logo_url( $url ) {
		$logo_url = self::get_brand_logo_url();
		return '' !== $logo_url ? home_url( '/' ) : $url;
	}

	public static function print_login_branding() {
		$logo_url = self::get_brand_logo_url();
		if ( '' === $logo_url ) {
			return;
		}
		?>
		<style id="pgd-login-branding">
			.login h1 a {
				background-image: url("<?php echo esc_url( $logo_url ); ?>") !important;
				background-size: contain !important;
				background-position: center !important;
				width: 100% !important;
				max-width: 280px;
				height: 100px !important;
			}
		</style>
		<?php
	}

	public static function print_admin_bar_branding() {
		if ( ! is_admin_bar_showing() ) {
			return;
		}
		$logo_url = self::get_brand_logo_url();
		if ( '' === $logo_url ) {
			return;
		}
		?>
		<style id="pgd-admin-bar-branding">
			#wpadminbar #wp-admin-bar-wp-logo > .ab-item .ab-icon {
				width: 24px;
				background-image: url("<?php echo esc_url( $logo_url ); ?>");
				background-position: center;
				background-repeat: no-repeat;
				background-size: contain;
			}
			#wpadminbar #wp-admin-bar-wp-logo > .ab-item .ab-icon:before {
				content: none !important;
			}
		</style>
		<?php
	}

	public static function check_account_and_lockout( $user, $username, $password ) {
		if ( '' === trim( (string) $username ) ) {
			return $user;
		}

		// 1. Check brute-force IP/username lockout.
		$ip       = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
		$key      = md5( $ip . '|' . strtolower( (string) $username ) );
		$lockouts = get_option( 'pgd_sys_lockouts', array() );
		if ( is_array( $lockouts ) && ! empty( $lockouts[ $key ]['locked_until'] ) && (int) $lockouts[ $key ]['locked_until'] > time() ) {
			$mins = max( 1, (int) ceil( ( (int) $lockouts[ $key ]['locked_until'] - time() ) / 60 ) );
			return new WP_Error( 'pgd_sys_locked_out', "Đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$mins} phút." );
		}

		// 2. Check if user account is locked by administrator.
		if ( $user instanceof WP_User ) {
			$status = get_user_meta( $user->ID, 'pgd_account_status', true );
			if ( 'locked' === $status ) {
				return new WP_Error( 'pgd_sys_account_locked', 'Tài khoản của bạn đã bị khóa bởi quản trị viên hệ thống.' );
			}
		}

		return $user;
	}

	public static function on_login_failed( $username ) {
		$sec      = PGD_Sys_Repo::get_security_settings();
		$max      = (int) $sec['max_login_attempts'];
		$lock_min = (int) $sec['lockout_minutes'];

		$ip       = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
		$key      = md5( $ip . '|' . strtolower( (string) $username ) );
		$lockouts = get_option( 'pgd_sys_lockouts', array() );
		if ( ! is_array( $lockouts ) ) {
			$lockouts = array();
		}

		$attempts = isset( $lockouts[ $key ]['attempts'] ) ? (int) $lockouts[ $key ]['attempts'] + 1 : 1;
		$entry    = array(
			'ip'           => $ip,
			'username'     => sanitize_text_field( (string) $username ),
			'attempts'     => $attempts,
			'locked_until' => ( $attempts >= $max ) ? ( time() + $lock_min * 60 ) : 0,
		);
		$lockouts[ $key ] = $entry;
		update_option( 'pgd_sys_lockouts', $lockouts );

		PGD_Sys_Repo::log_action( 'login_failed', 'auth', $username, 'Đăng nhập thất bại', "Lần thử thứ {$attempts} từ IP {$ip}", 0 );
	}

	public static function on_login_success( $user_login, $user ) {
		$ip       = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
		$key      = md5( $ip . '|' . strtolower( (string) $user_login ) );
		$lockouts = get_option( 'pgd_sys_lockouts', array() );
		if ( is_array( $lockouts ) && isset( $lockouts[ $key ] ) ) {
			unset( $lockouts[ $key ] );
			update_option( 'pgd_sys_lockouts', $lockouts );
		}

		PGD_Sys_Repo::log_action( 'login', 'auth', $user->ID, $user->display_name, 'Đăng nhập hệ thống thành công', $user->ID );
	}

	public static function on_post_transition( $new_status, $old_status, $post ) {
		if ( ! $post instanceof WP_Post || wp_is_post_revision( $post->ID ) || 'auto-draft' === $new_status ) {
			return;
		}
		if ( $new_status === $old_status && 'publish' !== $new_status ) {
			return;
		}
		$action = 'update';
		if ( 'publish' === $new_status && 'publish' !== $old_status ) {
			$action = 'publish';
		} elseif ( 'pending' === $new_status && 'publish' !== $old_status ) {
			$action = 'approve';
		} elseif ( 'auto-draft' === $old_status ) {
			$action = 'create';
		}
		PGD_Sys_Repo::log_action( $action, 'content', $post->ID, $post->post_title, "Trạng thái: {$old_status} -> {$new_status}" );
	}

	public static function on_post_delete( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || wp_is_post_revision( $post_id ) ) {
			return;
		}
		PGD_Sys_Repo::log_action( 'delete', 'content', $post_id, $post->post_title, 'Xóa bài viết / nội dung' );
	}

	public static function on_feedback_created( $feedback ) {
		if ( is_array( $feedback ) ) {
			PGD_Sys_Repo::log_action( 'create', 'feedback', $feedback['id'] ?? '', $feedback['ticketCode'] ?? '', 'Tiếp nhận phản ánh mới: ' . ( $feedback['title'] ?? '' ), 0 );
		}
	}

	public static function on_feedback_updated( $updated, $prev ) {
		if ( is_array( $updated ) ) {
			PGD_Sys_Repo::log_action(
				'update',
				'feedback',
				$updated['id'] ?? '',
				$updated['ticketCode'] ?? '',
				'Cập nhật phản ánh: ' . ( $updated['moderationStatus'] ?? '' ) . ' / ' . ( $updated['processStatus'] ?? '' )
			);
		}
	}
}
