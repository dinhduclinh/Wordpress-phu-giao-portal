<?php

defined( 'ABSPATH' ) || exit;

class PGD_Zalo_Client {

	const OAUTH_AUTHORIZE_URL = 'https://oauth.zaloapp.com/v4/permission';
	const OAUTH_TOKEN_URL     = 'https://oauth.zaloapp.com/v4/oa/access_token';
	const OA_API_BASE         = 'https://openapi.zalo.me';
	const ZNS_API_URL         = 'https://business.openapi.zalo.me/message/template';

	public static function get_settings() {
		$saved = get_option( 'pgd_zalo_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), PGD_Zalo_DB::default_settings() );
	}

	public static function update_settings( array $patch ) {
		$current = self::get_settings();
		$next    = array_merge( $current, $patch );
		update_option( 'pgd_zalo_settings', $next );
		return $next;
	}

	public static function is_sandbox() {
		return false;
	}

	/**
	 * Build OAuth v4 PKCE authorize URL so admin can connect the official OA in 1 click.
	 */
	public static function get_oauth_authorize_url( $redirect_uri ) {
		$settings = self::get_settings();
		$app_id   = trim( (string) $settings['app_id'] );
		if ( '' === $app_id ) {
			return new WP_Error( 'pgd_zalo_missing_app_id', 'Vui lòng nhập App ID trước khi lấy liên kết ủy quyền.', array( 'status' => 400 ) );
		}

		$verifier  = wp_generate_password( 43, false, false );
		$challenge = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );
		$state     = wp_generate_password( 16, false, false );

		set_transient(
			'pgd_zalo_pkce_' . $state,
			array(
				'verifier'     => $verifier,
				'redirect_uri' => $redirect_uri,
			),
			15 * MINUTE_IN_SECONDS
		);

		return add_query_arg(
			array(
				'app_id'         => $app_id,
				'redirect_uri'   => $redirect_uri,
				'code_challenge' => $challenge,
				'state'          => $state,
			),
			self::OAUTH_AUTHORIZE_URL
		);
	}

	/**
	 * Exchange OAuth v4 authorization_code for access_token & refresh_token.
	 */
	public static function exchange_code_for_token( $code, $state ) {
		$pkce = get_transient( 'pgd_zalo_pkce_' . $state );
		if ( empty( $pkce['verifier'] ) ) {
			return new WP_Error( 'pgd_zalo_invalid_state', 'Phiên ủy quyền Zalo OAuth đã hết hạn hoặc không hợp lệ.', array( 'status' => 400 ) );
		}
		delete_transient( 'pgd_zalo_pkce_' . $state );

		$settings   = self::get_settings();
		$app_id     = trim( (string) $settings['app_id'] );
		$app_secret = trim( (string) $settings['app_secret'] );

		if ( '' === $app_id || '' === $app_secret ) {
			return new WP_Error( 'pgd_zalo_missing_creds', 'Thiếu App ID hoặc App Secret Key.', array( 'status' => 400 ) );
		}

		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 20,
				'headers' => array(
					'Content-Type' => 'application/x-www-form-urlencoded',
					'secret_key'   => $app_secret,
				),
				'body'    => array(
					'code'          => $code,
					'app_id'        => $app_id,
					'grant_type'    => 'authorization_code',
					'code_verifier' => $pkce['verifier'],
				),
			)
		);

		return self::handle_token_response( $response );
	}

	/**
	 * Refresh access_token using refresh_token.
	 */
	public static function refresh_access_token() {
		$settings      = self::get_settings();
		$app_id        = trim( (string) $settings['app_id'] );
		$app_secret    = trim( (string) $settings['app_secret'] );
		$refresh_token = trim( (string) $settings['refresh_token'] );

		if ( self::is_sandbox() ) {
			$now = current_time( 'timestamp' );
			return self::update_settings(
				array(
					'access_token'       => $settings['access_token'] ?: 'SBX_ACCESS_' . wp_generate_password( 12, false, false ),
					'refresh_token'      => $refresh_token ?: 'SBX_REFRESH_' . wp_generate_password( 12, false, false ),
					'token_expires_at'   => wp_date( 'Y-m-d H:i:s', $now + 25 * HOUR_IN_SECONDS ),
					'refresh_expires_at' => wp_date( 'Y-m-d H:i:s', $now + 90 * DAY_IN_SECONDS ),
					'last_checked_at'    => current_time( 'Y-m-d H:i:s' ),
				)
			);
		}

		if ( '' === $app_id || '' === $app_secret || '' === $refresh_token ) {
			return new WP_Error( 'pgd_zalo_missing_refresh', 'Chưa cấu hình đủ App ID, Secret Key hoặc Refresh Token.', array( 'status' => 400 ) );
		}

		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 20,
				'headers' => array(
					'Content-Type' => 'application/x-www-form-urlencoded',
					'secret_key'   => $app_secret,
				),
				'body'    => array(
					'refresh_token' => $refresh_token,
					'app_id'        => $app_id,
					'grant_type'    => 'refresh_token',
				),
			)
		);

		return self::handle_token_response( $response );
	}

	public static function cron_refresh_token() {
		$settings = self::get_settings();
		if ( ! empty( $settings['sandbox_mode'] ) || empty( $settings['refresh_token'] ) ) {
			return;
		}
		self::refresh_access_token();
	}

	private static function handle_token_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['access_token'] ) ) {
			$msg = $body['error_description'] ?? ( $body['error_name'] ?? 'Không thể lấy Access Token từ Zalo.' );
			return new WP_Error( 'pgd_zalo_oauth_error', $msg, array( 'status' => 400, 'raw' => $body ) );
		}

		$now        = current_time( 'timestamp' );
		$expires_in = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 90000;

		return self::update_settings(
			array(
				'access_token'            => sanitize_text_field( $body['access_token'] ),
				'refresh_token'           => sanitize_text_field( $body['refresh_token'] ?? '' ),
				'token_expires_at'        => wp_date( 'Y-m-d H:i:s', $now + $expires_in ),
				'refresh_expires_at'      => wp_date( 'Y-m-d H:i:s', $now + 90 * DAY_IN_SECONDS ),
				'last_connection_status'  => 'connected',
				'last_connection_message' => 'Đã kết nối OAuth v4 thành công.',
				'last_checked_at'         => current_time( 'Y-m-d H:i:s' ),
			)
		);
	}

	public static function ensure_valid_token() {
		$settings = self::get_settings();
		if ( self::is_sandbox() ) {
			return 'SANDBOX_TOKEN';
		}
		$token = trim( (string) $settings['access_token'] );
		if ( '' === $token ) {
			return new WP_Error( 'pgd_zalo_no_token', 'Chưa có Access Token Zalo OA.' );
		}
		if ( ! empty( $settings['token_expires_at'] ) && ! empty( $settings['refresh_token'] ) ) {
			$exp = strtotime( $settings['token_expires_at'] );
			if ( $exp && ( $exp - current_time( 'timestamp' ) ) < HOUR_IN_SECONDS ) {
				$refreshed = self::refresh_access_token();
				if ( ! is_wp_error( $refreshed ) && ! empty( $refreshed['access_token'] ) ) {
					return $refreshed['access_token'];
				}
			}
		}
		return $token;
	}

	/**
	 * Test connection by fetching OA profile.
	 */
	public static function test_connection() {
		$settings = self::get_settings();
		if ( self::is_sandbox() ) {
			$oa_name = $settings['oa_name'] ?: 'UBND Xã Phú Giáo (Sandbox)';
			$updated = self::update_settings(
				array(
					'last_connection_status'  => 'sandbox',
					'last_connection_message' => 'Kết nối Sandbox thành công — sẵn sàng mô phỏng toàn bộ 7 chức năng Zalo OA.',
					'last_checked_at'         => current_time( 'Y-m-d H:i:s' ),
				)
			);
			return array(
				'ok'       => true,
				'sandbox'  => true,
				'oaName'   => $oa_name,
				'oaId'     => $settings['oa_id'] ?: 'OA_SANDBOX_PHUGIAO',
				'message'  => $updated['last_connection_message'],
				'settings' => $updated,
			);
		}

		$token = self::ensure_valid_token();
		if ( is_wp_error( $token ) ) {
			self::update_settings(
				array(
					'last_connection_status'  => 'error',
					'last_connection_message' => $token->get_error_message(),
					'last_checked_at'         => current_time( 'Y-m-d H:i:s' ),
				)
			);
			return $token;
		}

		$res  = wp_remote_get(
			self::OA_API_BASE . '/v2.0/oa/getoa',
			array(
				'timeout' => 15,
				'headers' => array( 'access_token' => $token ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		$err  = isset( $body['error'] ) ? (int) $body['error'] : -1;
		if ( 0 !== $err ) {
			$msg = $body['message'] ?? 'Không thể kết nối Zalo OA (Mã lỗi: ' . $err . ')';
			self::update_settings(
				array(
					'last_connection_status'  => 'error',
					'last_connection_message' => $msg,
					'last_checked_at'         => current_time( 'Y-m-d H:i:s' ),
				)
			);
			return new WP_Error( 'pgd_zalo_api_error', $msg, array( 'status' => 400, 'raw' => $body ) );
		}

		$data    = $body['data'] ?? array();
		$oa_name = sanitize_text_field( $data['name'] ?? $settings['oa_name'] );
		$oa_id   = sanitize_text_field( (string) ( $data['oa_id'] ?? $settings['oa_id'] ) );
		$updated = self::update_settings(
			array(
				'oa_id'                   => $oa_id,
				'oa_name'                 => $oa_name,
				'last_connection_status'  => 'connected',
				'last_connection_message' => 'Kết nối thành công tới OA: ' . $oa_name . ( ! empty( $data['is_verified'] ) ? ' (Đã xác thực)' : ' (Chưa xác thực)' ),
				'last_checked_at'         => current_time( 'Y-m-d H:i:s' ),
			)
		);

		return array(
			'ok'       => true,
			'sandbox'  => false,
			'oaName'   => $oa_name,
			'oaId'     => $oa_id,
			'verified' => ! empty( $data['is_verified'] ),
			'message'  => $updated['last_connection_message'],
			'settings' => $updated,
		);
	}

	/**
	 * Fetch followers list from Zalo OA API v3.0 (getlist + detail).
	 */
	public static function fetch_followers( $offset = 0, $count = 50 ) {
		if ( self::is_sandbox() ) {
			return array(
				'ok'      => true,
				'sandbox' => true,
				'users'   => array(
					array( 'user_id' => 'ZUID_100001', 'display_name' => 'Nguyễn Văn An', 'avatar' => '', 'area' => 'Ấp 1', 'phone' => '0912345678' ),
					array( 'user_id' => 'ZUID_100002', 'display_name' => 'Trần Thị Bình', 'avatar' => '', 'area' => 'Ấp 2', 'phone' => '0987654321' ),
					array( 'user_id' => 'ZUID_100003', 'display_name' => 'Lê Minh Cường', 'avatar' => '', 'area' => 'Ấp Tân Thịnh', 'phone' => '0909112233' ),
					array( 'user_id' => 'ZUID_100004', 'display_name' => 'Phạm Thu Hà', 'avatar' => '', 'area' => 'Ấp Bình Thắng', 'phone' => '0933445566' ),
					array( 'user_id' => 'ZUID_100005', 'display_name' => 'Huỳnh Quốc Dũng', 'avatar' => '', 'area' => 'Ấp Nước Vàng', 'phone' => '0977889900' ),
				),
			);
		}

		$token = self::ensure_valid_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$data_param = wp_json_encode( array( 'offset' => (int) $offset, 'count' => (int) $count ) );
		$url        = add_query_arg( array( 'data' => $data_param ), self::OA_API_BASE . '/v3.0/oa/user/getlist' );
		$res        = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array( 'access_token' => $token ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );

		// Fallback to API v2.0 getfollowers if v3.0 is not enabled on this app.
		$use_v2 = false;
		if ( 0 !== (int) ( $body['error'] ?? -1 ) ) {
			$v2_url = add_query_arg( array( 'data' => $data_param ), self::OA_API_BASE . '/v2.0/oa/getfollowers' );
			$v2_res = wp_remote_get(
				$v2_url,
				array(
					'timeout' => 20,
					'headers' => array( 'access_token' => $token ),
				)
			);
			if ( ! is_wp_error( $v2_res ) ) {
				$v2_body = json_decode( wp_remote_retrieve_body( $v2_res ), true );
				if ( 0 === (int) ( $v2_body['error'] ?? -1 ) ) {
					$body   = $v2_body;
					$use_v2 = true;
				}
			}
		}

		if ( 0 !== (int) ( $body['error'] ?? -1 ) ) {
			return new WP_Error( 'pgd_zalo_getlist_error', $body['message'] ?? 'Lỗi lấy danh sách người quan tâm OA.', array( 'status' => 400, 'raw' => $body ) );
		}

		$raw_users = $body['data']['users'] ?? ( $body['data']['followers'] ?? array() );
		$users     = array();
		foreach ( $raw_users as $u ) {
			$uid = sanitize_text_field( (string) ( $u['user_id'] ?? '' ) );
			if ( '' === $uid ) {
				continue;
			}
			$detail  = self::fetch_user_detail( $uid, $token, $use_v2 );
			$users[] = array(
				'user_id'      => $uid,
				'display_name' => $detail['display_name'] ?: ( 'Zalo User ' . substr( $uid, -6 ) ),
				'avatar'       => $detail['avatar'] ?? '',
				'area'         => '',
				'phone'        => '',
			);
		}

		return array(
			'ok'      => true,
			'sandbox' => false,
			'total'   => (int) ( $body['data']['total'] ?? count( $users ) ),
			'users'   => $users,
		);
	}

	private static function fetch_user_detail( $user_id, $token, $prefer_v2 = false ) {
		$endpoints = $prefer_v2
			? array( self::OA_API_BASE . '/v2.0/oa/getprofile', self::OA_API_BASE . '/v3.0/oa/user/detail' )
			: array( self::OA_API_BASE . '/v3.0/oa/user/detail', self::OA_API_BASE . '/v2.0/oa/getprofile' );

		foreach ( $endpoints as $ep ) {
			$url = add_query_arg(
				array( 'data' => wp_json_encode( array( 'user_id' => (string) $user_id ) ) ),
				$ep
			);
			$res = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array( 'access_token' => $token ),
				)
			);
			if ( is_wp_error( $res ) ) {
				continue;
			}
			$body = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( 0 === (int) ( $body['error'] ?? -1 ) ) {
				$d = $body['data'] ?? array();
				return array(
					'display_name' => sanitize_text_field( (string) ( $d['display_name'] ?? '' ) ),
					'avatar'       => esc_url_raw( (string) ( $d['avatar'] ?? '' ) ),
				);
			}
		}
		return array();
	}

	/**
	 * Send message via OA CS (v3.0), OA Broadcast (v2.0), or ZNS Template (business.openapi.zalo.me).
	 */
	public static function send_message( $channel, $target, array $message_data ) {
		$channel = sanitize_key( $channel );
		$target  = trim( (string) $target );

		if ( self::is_sandbox() ) {
			if ( '0000000000' === $target || 'FAIL_TEST' === strtoupper( $target ) ) {
				return array(
					'ok'            => false,
					'sandbox'       => true,
					'msg_id'        => '',
					'error_code'    => '-213',
					'error_message' => 'Sandbox mô phỏng lỗi: Người nhận chưa quan tâm OA hoặc số điện thoại không hợp lệ.',
					'payload'       => $message_data,
					'response'      => array( 'error' => -213, 'sandbox' => true ),
				);
			}
			return array(
				'ok'            => true,
				'sandbox'       => true,
				'msg_id'        => 'SBX_' . strtoupper( substr( md5( $target . microtime( true ) ), 0, 14 ) ),
				'error_code'    => '0',
				'error_message' => '',
				'payload'       => $message_data,
				'response'      => array( 'error' => 0, 'message' => 'Success (Sandbox)', 'sandbox' => true ),
			);
		}

		$token = self::ensure_valid_token();
		if ( is_wp_error( $token ) ) {
			return array(
				'ok'            => false,
				'sandbox'       => false,
				'msg_id'        => '',
				'error_code'    => 'TOKEN_ERR',
				'error_message' => $token->get_error_message(),
				'payload'       => $message_data,
				'response'      => array(),
			);
		}

		if ( 'zns' === $channel ) {
			$phone = self::normalize_vn_phone( $target );
			$body  = array(
				'phone'         => $phone,
				'template_id'   => (string) ( $message_data['zalo_template_id'] ?? '' ),
				'template_data' => $message_data['template_data'] ?? array(),
				'tracking_id'   => (string) ( $message_data['tracking_id'] ?? wp_generate_uuid4() ),
			);
			$endpoint = self::ZNS_API_URL;
		} elseif ( 'oa_broadcast' === $channel ) {
			$body = array(
				'recipient' => array(
					'target' => array(
						'user_ids' => array( (string) $target ),
					),
				),
				'message'   => array(
					'text' => (string) ( $message_data['text'] ?? '' ),
				),
			);
			$endpoint = self::OA_API_BASE . '/v2.0/oa/message';
		} else {
			// Default: OA v3.0 Customer Service message.
			$body = array(
				'recipient' => array( 'user_id' => (string) $target ),
				'message'   => array( 'text' => (string) ( $message_data['text'] ?? '' ) ),
			);
			$endpoint = self::OA_API_BASE . '/v3.0/oa/message/cs';
		}

		$res = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 20,
				'headers' => array(
					'Content-Type' => 'application/json',
					'access_token' => $token,
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $res ) ) {
			return array(
				'ok'            => false,
				'sandbox'       => false,
				'msg_id'        => '',
				'error_code'    => 'HTTP_ERR',
				'error_message' => $res->get_error_message(),
				'payload'       => $body,
				'response'      => array(),
			);
		}

		$decoded = json_decode( wp_remote_retrieve_body( $res ), true );
		$err     = isset( $decoded['error'] ) ? (int) $decoded['error'] : -1;

		// Government / State Agency OAs use v2.0/oa/message when v3.0 returns -235.
		if ( -235 === $err && 'zns' !== $channel ) {
			$v2_body = array(
				'recipient' => array( 'user_id' => (string) $target ),
				'message'   => array( 'text' => (string) ( $message_data['text'] ?? '' ) ),
			);
			$v2_res  = wp_remote_post(
				self::OA_API_BASE . '/v2.0/oa/message',
				array(
					'timeout' => 20,
					'headers' => array(
						'Content-Type' => 'application/json',
						'access_token' => $token,
					),
					'body'    => wp_json_encode( $v2_body ),
				)
			);
			if ( ! is_wp_error( $v2_res ) ) {
				$v2_decoded = json_decode( wp_remote_retrieve_body( $v2_res ), true );
				if ( is_array( $v2_decoded ) ) {
					$body    = $v2_body;
					$decoded = $v2_decoded;
					$err     = isset( $decoded['error'] ) ? (int) $decoded['error'] : -1;
				}
			}
		}

		$ok = ( 0 === $err );

		return array(
			'ok'            => $ok,
			'sandbox'       => false,
			'msg_id'        => sanitize_text_field( (string) ( $decoded['data']['message_id'] ?? ( $decoded['data']['msg_id'] ?? '' ) ) ),
			'error_code'    => (string) $err,
			'error_message' => $ok ? '' : sanitize_text_field( (string) ( $decoded['message'] ?? 'Zalo API error' ) ),
			'payload'       => $body,
			'response'      => is_array( $decoded ) ? $decoded : array(),
		);
	}

	public static function normalize_vn_phone( $phone ) {
		$digits = preg_replace( '/\D+/', '', (string) $phone );
		if ( 0 === strpos( $digits, '0' ) ) {
			return '84' . substr( $digits, 1 );
		}
		return $digits;
	}

	public static function verify_webhook_signature( $raw_body, $signature_header ) {
		$settings = self::get_settings();
		$secret   = trim( (string) $settings['oa_secret_key'] );
		if ( '' === $secret ) {
			return true; // Skip check if OA secret key is not yet configured.
		}
		$data      = json_decode( $raw_body, true );
		$app_id    = (string) ( $data['app_id'] ?? $settings['app_id'] );
		$timestamp = (string) ( $data['timestamp'] ?? '' );
		$expected  = 'mac=' . hash( 'sha256', $app_id . $raw_body . $timestamp . $secret );
		return hash_equals( $expected, (string) $signature_header );
	}
}
