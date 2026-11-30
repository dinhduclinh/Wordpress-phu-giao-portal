<?php
/**
 * Repository for Slogan & Site Identity settings (UC 2).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Slogan_Repository {

	const OPTION_KEY = 'pgd_slogan_settings';

	/**
	 * Default slogan settings matching FE defaults.
	 */
	public static function defaults() {
		return array(
			'communeName'  => 'Xã Phú Giáo',
			'brandTitle'   => 'Phú Giáo',
			'brandAccent'  => 'Discovery',
			'slogan'       => 'Khám phá vùng đất xanh',
			'heroSlogan'   => 'Chạm vào thiên nhiên, khám phá miền đất xanh Phú Giáo',
			'introduction' => 'Cổng thông tin & Bản đồ số Du lịch Phú Giáo, Thành phố Hồ Chí Minh. Khám phá danh lam thắng cảnh di tích lịch sử hào hùng, du lịch sinh thái nông nghiệp công nghệ cao và ẩm thực đất đỏ trù phú.',
		);
	}

	/**
	 * Get slogan settings merged with defaults.
	 */
	public static function get() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$merged              = wp_parse_args( $saved, self::defaults() );
		$merged['updatedAt'] = get_option( self::OPTION_KEY . '_updated_at', null );
		return $merged;
	}

	/**
	 * Save sanitized slogan settings.
	 */
	public static function update( array $data ) {
		$current = self::get();

		$commune_name = sanitize_text_field( $data['communeName'] ?? $data['commune_name'] ?? $current['communeName'] );
		$brand_title  = sanitize_text_field( $data['brandTitle'] ?? $data['brand_title'] ?? $current['brandTitle'] );
		$brand_accent = sanitize_text_field( $data['brandAccent'] ?? $data['brand_accent'] ?? $current['brandAccent'] );
		$slogan       = sanitize_text_field( $data['slogan'] ?? $current['slogan'] );
		$hero_slogan  = sanitize_text_field( $data['heroSlogan'] ?? $data['hero_slogan'] ?? $current['heroSlogan'] );
		$introduction = sanitize_textarea_field( $data['introduction'] ?? $current['introduction'] );

		if ( '' === $commune_name ) {
			return new WP_Error( 'pgd_invalid_commune_name', __( 'Tên xã không được để trống.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}
		if ( '' === $slogan ) {
			return new WP_Error( 'pgd_invalid_slogan', __( 'Khẩu hiệu (slogan) không được để trống.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}

		$payload = array(
			'communeName'  => $commune_name,
			'brandTitle'   => $brand_title ?: $commune_name,
			'brandAccent'  => $brand_accent,
			'slogan'       => $slogan,
			'heroSlogan'   => $hero_slogan,
			'introduction' => $introduction,
		);

		update_option( self::OPTION_KEY, $payload );
		update_option( self::OPTION_KEY . '_updated_at', current_time( 'mysql' ) );

		return self::get();
	}
}
