<?php
/**
 * Repository for Home Page Sections (UC 4: Khối nội dung trang chủ).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Home_Sections_Repository {

	const OPTION_KEY = 'pgd_home_sections';

	public static function defaults() {
		return array(
			array( 'key' => 'hero', 'label' => 'Banner trang chủ', 'isVisible' => true, 'sortOrder' => 1 ),
			array( 'key' => 'news_ticker', 'label' => 'Thông báo quan trọng', 'isVisible' => true, 'sortOrder' => 2 ),
			array( 'key' => 'highlights', 'label' => 'Thông tin nổi bật', 'isVisible' => true, 'sortOrder' => 3 ),
			array( 'key' => 'map_hub', 'label' => 'Bản đồ số 360°', 'isVisible' => true, 'sortOrder' => 4 ),
			array( 'key' => 'digital_portals', 'label' => 'Liên kết nhanh', 'isVisible' => true, 'sortOrder' => 5 ),
			array( 'key' => 'arcgis_map', 'label' => 'Địa điểm nổi bật', 'isVisible' => true, 'sortOrder' => 6 ),
			array( 'key' => 'news_magazine', 'label' => 'Tin tức mới nhất', 'isVisible' => true, 'sortOrder' => 7 ),
			array( 'key' => 'events_poster', 'label' => 'Sự kiện & Hoạt động địa phương', 'isVisible' => true, 'sortOrder' => 8 ),
		);
	}

	public static function get() {
		$defaults        = self::defaults();
		$defaults_by_key = array();
		foreach ( $defaults as $def ) {
			$defaults_by_key[ $def['key'] ] = $def;
		}

		$saved = get_option( self::OPTION_KEY, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return $defaults;
		}

		$seen = array();
		$list = array();
		foreach ( $saved as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$key = sanitize_key( $item['key'] ?? '' );
			if ( ! isset( $defaults_by_key[ $key ] ) || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$list[]       = array(
				'key'       => $key,
				'label'     => sanitize_text_field( $item['label'] ?? $defaults_by_key[ $key ]['label'] ),
				'isVisible' => filter_var( $item['isVisible'] ?? true, FILTER_VALIDATE_BOOLEAN ),
				'sortOrder' => (int) ( $item['sortOrder'] ?? $defaults_by_key[ $key ]['sortOrder'] ),
			);
		}

		if ( empty( $list ) ) {
			return $defaults;
		}

		// Merge any newly added default section (e.g. 'highlights') into existing saved configuration.
		foreach ( $defaults as $def ) {
			if ( ! isset( $seen[ $def['key'] ] ) ) {
				$list[] = $def;
			}
		}

		usort(
			$list,
			function ( $a, $b ) {
				return (int) ( $a['sortOrder'] ?? 0 ) <=> (int) ( $b['sortOrder'] ?? 0 );
			}
		);

		$order = 1;
		foreach ( $list as &$row ) {
			$row['sortOrder'] = $order++;
		}
		unset( $row );

		return array_values( $list );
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
			$label = sanitize_text_field( (string) ( $item['label'] ?? '' ) );
			if ( '' === $label ) {
				$label = $defaults_by_key[ $key ]['label'];
			}
			$clean[] = array(
				'key'       => $key,
				'label'     => $label,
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

	/**
	 * Migrate legacy technical default labels in saved DB options to user-friendly labels
	 * while preserving visibility, sort order, and any custom labels.
	 */
	public static function migrate_legacy_labels() {
		$saved = get_option( self::OPTION_KEY, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return;
		}

		$legacy_map = array(
			'hero'            => array( 'Hero Banner Timeline' ),
			'news_ticker'     => array( 'Tin tức nổi bật (Ticker)', 'Tin tức nổi bật' ),
			'highlights'      => array( 'Thông tin nổi bật (Chỉ tiêu, Thành tựu, Hoạt động)' ),
			'map_hub'         => array( 'Bản đồ tương tác & Tìm kiếm', 'Bản đồ tương tác' ),
			'digital_portals' => array( 'Cổng thông tin liên kết' ),
			'arcgis_map'      => array( 'Hệ thống bản đồ số ArcGIS', 'Bản đồ số ArcGIS' ),
			'news_magazine'   => array( 'Tạp chí & Tin tức' ),
			'events_poster'   => array( 'Sự kiện & Lễ hội' ),
		);

		$friendly_by_key = array();
		foreach ( self::defaults() as $def ) {
			$friendly_by_key[ $def['key'] ] = $def['label'];
		}

		$changed = false;
		foreach ( $saved as &$item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$key   = sanitize_key( $item['key'] ?? '' );
			$label = (string) ( $item['label'] ?? '' );
			if ( isset( $legacy_map[ $key ], $friendly_by_key[ $key ] ) && in_array( $label, $legacy_map[ $key ], true ) ) {
				$item['label'] = $friendly_by_key[ $key ];
				$changed       = true;
			}
		}
		unset( $item );

		if ( $changed ) {
			update_option( self::OPTION_KEY, $saved );
		}
	}
}
