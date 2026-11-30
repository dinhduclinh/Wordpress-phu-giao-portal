<?php
/**
 * Repository for Home Page Sections (UC 4: Khối nội dung trang chủ).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Home_Sections_Repository {

	const OPTION_KEY = 'pgd_home_sections';

	public static function defaults() {
		return array(
			array( 'key' => 'hero', 'label' => 'Hero Banner Timeline', 'isVisible' => true, 'sortOrder' => 1 ),
			array( 'key' => 'news_ticker', 'label' => 'Tin tức nổi bật (Ticker)', 'isVisible' => true, 'sortOrder' => 2 ),
			array( 'key' => 'map_hub', 'label' => 'Bản đồ tương tác & Tìm kiếm', 'isVisible' => true, 'sortOrder' => 3 ),
			array( 'key' => 'digital_portals', 'label' => 'Cổng thông tin liên kết', 'isVisible' => true, 'sortOrder' => 4 ),
			array( 'key' => 'arcgis_map', 'label' => 'Hệ thống bản đồ số ArcGIS', 'isVisible' => true, 'sortOrder' => 5 ),
			array( 'key' => 'spotlight', 'label' => 'Điểm nhấn Phú Giáo (Spotlight)', 'isVisible' => true, 'sortOrder' => 6 ),
			array( 'key' => 'news_magazine', 'label' => 'Tạp chí & Tin tức', 'isVisible' => true, 'sortOrder' => 7 ),
			array( 'key' => 'curated_offers', 'label' => 'Đặc sản & Sản phẩm OCOP', 'isVisible' => true, 'sortOrder' => 8 ),
			array( 'key' => 'events_poster', 'label' => 'Sự kiện & Lễ hội', 'isVisible' => true, 'sortOrder' => 9 ),
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION_KEY, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::defaults();
		}
		usort(
			$saved,
			function ( $a, $b ) {
				return (int) ( $a['sortOrder'] ?? 0 ) <=> (int) ( $b['sortOrder'] ?? 0 );
			}
		);
		return array_values( $saved );
	}

	public static function update( array $sections ) {
		$defaults_by_key = array();
		foreach ( self::defaults() as $def ) {
			$defaults_by_key[ $def['key'] ] = $def;
		}

		$clean = array();
		$order = 1;
		foreach ( $sections as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$key = sanitize_key( $item['key'] ?? '' );
			if ( ! isset( $defaults_by_key[ $key ] ) ) {
				continue;
			}
			$clean[] = array(
				'key'       => $key,
				'label'     => sanitize_text_field( $item['label'] ?? $defaults_by_key[ $key ]['label'] ),
				'isVisible' => filter_var( $item['isVisible'] ?? true, FILTER_VALIDATE_BOOLEAN ),
				'sortOrder' => $order++,
			);
		}

		if ( empty( $clean ) ) {
			$clean = self::defaults();
		}

		update_option( self::OPTION_KEY, $clean );
		return self::get();
	}
}
