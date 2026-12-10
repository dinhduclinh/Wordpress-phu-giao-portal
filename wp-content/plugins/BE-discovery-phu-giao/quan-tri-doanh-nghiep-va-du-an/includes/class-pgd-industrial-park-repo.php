<?php
/**
 * Repository for Industrial Parks & Company Parcels (Khu công nghiệp & phân lô công ty).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Industrial_Park_Repo {

	const COMPANY_STATUS_LABELS = array(
		'operating'    => 'Đang hoạt động',
		'constructing' => 'Đang xây dựng',
		'available'    => 'Đất trống / Kêu gọi đầu tư',
	);

	/**
	 * Parse polygon coordinates from JSON array [[lng,lat],...], GeoJSON Polygon,
	 * or line-separated "lng, lat" pairs.
	 *
	 * @param mixed $raw Raw polygon input.
	 * @return array<int,array{0:float,1:float}>
	 */
	public static function parse_polygon( $raw ) {
		if ( is_string( $raw ) ) {
			$trimmed = trim( $raw );
			if ( '' === $trimmed ) {
				return array();
			}
			$decoded = json_decode( $trimmed, true );
			if ( is_array( $decoded ) ) {
				$raw = $decoded;
			} else {
				// Fallback: parse multi-line "lng, lat" pairs.
				$lines = preg_split( '/[\r\n;]+/', $trimmed );
				$pts   = array();
				foreach ( (array) $lines as $line ) {
					$parts = preg_split( '/[\s,]+/', trim( (string) $line ) );
					if ( is_array( $parts ) && count( $parts ) >= 2 && is_numeric( $parts[0] ) && is_numeric( $parts[1] ) ) {
						$pts[] = array( (float) $parts[0], (float) $parts[1] );
					}
				}
				return self::normalize_ring( $pts );
			}
		}

		if ( ! is_array( $raw ) ) {
			return array();
		}

		// Handle GeoJSON Polygon object {"type":"Polygon","coordinates":[[[lng,lat],...]]}.
		if ( isset( $raw['coordinates'] ) && is_array( $raw['coordinates'] ) ) {
			$raw = $raw['coordinates'];
		}
		// Handle nested ring [[[lng,lat],...]].
		if ( isset( $raw[0][0] ) && is_array( $raw[0][0] ) ) {
			$raw = $raw[0];
		}

		$pts = array();
		foreach ( $raw as $pt ) {
			if ( is_array( $pt ) && count( $pt ) >= 2 && is_numeric( $pt[0] ) && is_numeric( $pt[1] ) ) {
				$pts[] = array( (float) $pt[0], (float) $pt[1] );
			}
		}
		return self::normalize_ring( $pts );
	}

	private static function normalize_ring( array $pts ) {
		if ( count( $pts ) < 3 ) {
			return array();
		}
		$first = $pts[0];
		$last  = $pts[ count( $pts ) - 1 ];
		if ( abs( $first[0] - $last[0] ) > 1e-9 || abs( $first[1] - $last[1] ) > 1e-9 ) {
			$pts[] = $first;
		}
		return $pts;
	}

	public static function compute_centroid( array $ring ) {
		$count = count( $ring );
		if ( $count < 3 ) {
			return array( 0.0, 0.0 );
		}
		// Exclude closing duplicate vertex if present.
		$n = $count;
		if ( abs( $ring[0][0] - $ring[ $count - 1 ][0] ) < 1e-9 && abs( $ring[0][1] - $ring[ $count - 1 ][1] ) < 1e-9 ) {
			$n = $count - 1;
		}
		if ( $n <= 0 ) {
			return array( 0.0, 0.0 );
		}
		$sum_lng = 0.0;
		$sum_lat = 0.0;
		for ( $i = 0; $i < $n; $i++ ) {
			$sum_lng += (float) $ring[ $i ][0];
			$sum_lat += (float) $ring[ $i ][1];
		}
		return array( round( $sum_lng / $n, 6 ), round( $sum_lat / $n, 6 ) );
	}

	public static function get_all( $only_active = false ) {
		global $wpdb;
		$table = PGD_Biz_DB::industrial_parks_table();
		$where = $only_active ? 'WHERE is_active = 1' : '';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY id ASC", ARRAY_A );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array();
		}

		$all_companies = self::get_companies( 0, $only_active );
		$by_park       = array();
		foreach ( $all_companies as $co ) {
			$by_park[ (int) $co['parkId'] ][] = $co;
		}

		$out = array();
		foreach ( $rows as $row ) {
			$formatted              = self::format_park( $row );
			$formatted['companies'] = $by_park[ $formatted['id'] ] ?? array();
			$out[]                  = $formatted;
		}
		return $out;
	}

	/**
	 * @param int $id
	 * @return array<string,mixed>|null
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::industrial_parks_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$formatted              = self::format_park( $row );
		$formatted['companies'] = self::get_companies( $formatted['id'], false );
		return $formatted;
	}

	public static function create( array $data ) {
		global $wpdb;
		$name = sanitize_text_field( trim( (string) ( $data['name'] ?? '' ) ) );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_missing_name', 'Tên khu công nghiệp là bắt buộc.', array( 'status' => 400 ) );
		}

		$poly = self::parse_polygon( $data['polygonCoords'] ?? ( $data['polygonJson'] ?? array() ) );
		if ( count( $poly ) < 4 ) {
			return new WP_Error( 'pgd_invalid_polygon', 'Chuỗi tọa độ Khu công nghiệp phải có ít nhất 3 điểm hợp lệ dạng [[lng, lat], ...].', array( 'status' => 400 ) );
		}
		$centroid   = self::compute_centroid( $poly );
		$center_lng = isset( $data['centerLng'] ) && is_numeric( $data['centerLng'] ) && 0.0 !== (float) $data['centerLng'] ? (float) $data['centerLng'] : $centroid[0];
		$center_lat = isset( $data['centerLat'] ) && is_numeric( $data['centerLat'] ) && 0.0 !== (float) $data['centerLat'] ? (float) $data['centerLat'] : $centroid[1];

		$now = current_time( 'mysql' );
		$ok  = $wpdb->insert(
			PGD_Biz_DB::industrial_parks_table(),
			array(
				'code'         => sanitize_text_field( (string) ( $data['code'] ?? '' ) ),
				'name'         => $name,
				'hamlet'       => sanitize_text_field( (string) ( $data['hamlet'] ?? '' ) ),
				'address'      => sanitize_text_field( (string) ( $data['address'] ?? '' ) ),
				'area_ha'      => (float) ( $data['areaHa'] ?? 0 ),
				'color'        => sanitize_hex_color( (string) ( $data['color'] ?? '#ea580c' ) ) ?: '#ea580c',
				'description'  => wp_kses_post( (string) ( $data['description'] ?? '' ) ),
				'polygon_json' => wp_json_encode( $poly ),
				'center_lat'   => $center_lat,
				'center_lng'   => $center_lng,
				'is_active'    => isset( $data['isActive'] ) ? ( $data['isActive'] ? 1 : 0 ) : 1,
				'created_at'   => $now,
				'updated_at'   => $now,
			)
		);
		if ( false === $ok ) {
			return new WP_Error( 'pgd_db_error', 'Không thể lưu khu công nghiệp.', array( 'status' => 500 ) );
		}
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$existing = self::get_by_id( $id );
		if ( ! $existing ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy khu công nghiệp.', array( 'status' => 404 ) );
		}

		$fields = array( 'updated_at' => current_time( 'mysql' ) );
		if ( isset( $data['code'] ) ) {
			$fields['code'] = sanitize_text_field( (string) $data['code'] );
		}
		if ( isset( $data['name'] ) ) {
			$name = sanitize_text_field( trim( (string) $data['name'] ) );
			if ( '' === $name ) {
				return new WP_Error( 'pgd_missing_name', 'Tên khu công nghiệp là bắt buộc.', array( 'status' => 400 ) );
			}
			$fields['name'] = $name;
		}
		if ( isset( $data['hamlet'] ) ) {
			$fields['hamlet'] = sanitize_text_field( (string) $data['hamlet'] );
		}
		if ( isset( $data['address'] ) ) {
			$fields['address'] = sanitize_text_field( (string) $data['address'] );
		}
		if ( isset( $data['areaHa'] ) ) {
			$fields['area_ha'] = (float) $data['areaHa'];
		}
		if ( isset( $data['color'] ) ) {
			$fields['color'] = sanitize_hex_color( (string) $data['color'] ) ?: '#ea580c';
		}
		if ( isset( $data['description'] ) ) {
			$fields['description'] = wp_kses_post( (string) $data['description'] );
		}
		if ( isset( $data['isActive'] ) ) {
			$fields['is_active'] = $data['isActive'] ? 1 : 0;
		}
		if ( isset( $data['polygonCoords'] ) || isset( $data['polygonJson'] ) ) {
			$poly = self::parse_polygon( $data['polygonCoords'] ?? $data['polygonJson'] );
			if ( count( $poly ) < 4 ) {
				return new WP_Error( 'pgd_invalid_polygon', 'Chuỗi tọa độ Khu công nghiệp phải có ít nhất 3 điểm hợp lệ dạng [[lng, lat], ...].', array( 'status' => 400 ) );
			}
			$centroid               = self::compute_centroid( $poly );
			$fields['polygon_json'] = wp_json_encode( $poly );
			$fields['center_lng']   = $centroid[0];
			$fields['center_lat']   = $centroid[1];
		}

		$wpdb->update( PGD_Biz_DB::industrial_parks_table(), $fields, array( 'id' => absint( $id ) ) );
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$pid = absint( $id );
		$wpdb->delete( PGD_Biz_DB::industrial_park_companies_table(), array( 'park_id' => $pid ) );
		return false !== $wpdb->delete( PGD_Biz_DB::industrial_parks_table(), array( 'id' => $pid ) );
	}

	public static function get_companies( $park_id = 0, $only_active = false ) {
		global $wpdb;
		$table = PGD_Biz_DB::industrial_park_companies_table();
		$where = array( '1=1' );
		$vals  = array();
		if ( absint( $park_id ) > 0 ) {
			$where[] = 'park_id = %d';
			$vals[]  = absint( $park_id );
		}
		if ( $only_active ) {
			$where[] = 'is_active = 1';
		}
		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id ASC';
		if ( ! empty( $vals ) ) {
			$sql = $wpdb->prepare( $sql, $vals );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_company' ), $rows ) : array();
	}

	/**
	 * @param int $id
	 * @return array<string,mixed>|null
	 */
	public static function get_company_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::industrial_park_companies_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_company( $row ) : null;
	}

	public static function create_company( array $data ) {
		global $wpdb;
		$park_id = absint( $data['parkId'] ?? 0 );
		if ( $park_id <= 0 || ! self::get_by_id( $park_id ) ) {
			return new WP_Error( 'pgd_invalid_park', 'Vui lòng chọn Khu công nghiệp hợp lệ.', array( 'status' => 400 ) );
		}
		$name = sanitize_text_field( trim( (string) ( $data['name'] ?? '' ) ) );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_missing_name', 'Tên công ty trong khu công nghiệp là bắt buộc.', array( 'status' => 400 ) );
		}
		$poly = self::parse_polygon( $data['polygonCoords'] ?? ( $data['polygonJson'] ?? array() ) );
		if ( count( $poly ) < 4 ) {
			return new WP_Error( 'pgd_invalid_polygon', 'Chuỗi tọa độ công ty phải có ít nhất 3 điểm hợp lệ dạng [[lng, lat], ...].', array( 'status' => 400 ) );
		}
		$centroid = self::compute_centroid( $poly );
		$status   = sanitize_key( (string) ( $data['status'] ?? 'operating' ) );
		if ( ! isset( self::COMPANY_STATUS_LABELS[ $status ] ) ) {
			$status = 'operating';
		}

		$now = current_time( 'mysql' );
		$ok  = $wpdb->insert(
			PGD_Biz_DB::industrial_park_companies_table(),
			array(
				'park_id'        => $park_id,
				'lot_code'       => sanitize_text_field( (string) ( $data['lotCode'] ?? '' ) ),
				'name'           => $name,
				'industry'       => sanitize_text_field( (string) ( $data['industry'] ?? '' ) ),
				'area_ha'        => (float) ( $data['areaHa'] ?? 0 ),
				'representative' => sanitize_text_field( (string) ( $data['representative'] ?? '' ) ),
				'contact_phone'  => sanitize_text_field( (string) ( $data['contactPhone'] ?? '' ) ),
				'status'         => $status,
				'color'          => sanitize_hex_color( (string) ( $data['color'] ?? '#f97316' ) ) ?: '#f97316',
				'description'    => wp_kses_post( (string) ( $data['description'] ?? '' ) ),
				'polygon_json'   => wp_json_encode( $poly ),
				'center_lat'     => $centroid[1],
				'center_lng'     => $centroid[0],
				'is_active'      => isset( $data['isActive'] ) ? ( $data['isActive'] ? 1 : 0 ) : 1,
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);
		if ( false === $ok ) {
			return new WP_Error( 'pgd_db_error', 'Không thể lưu công ty trong khu công nghiệp.', array( 'status' => 500 ) );
		}
		return self::get_company_by_id( (int) $wpdb->insert_id );
	}

	public static function update_company( $id, array $data ) {
		global $wpdb;
		$existing = self::get_company_by_id( $id );
		if ( ! $existing ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy công ty trong khu công nghiệp.', array( 'status' => 404 ) );
		}

		$fields = array( 'updated_at' => current_time( 'mysql' ) );
		if ( isset( $data['parkId'] ) ) {
			$pid = absint( $data['parkId'] );
			if ( $pid <= 0 || ! self::get_by_id( $pid ) ) {
				return new WP_Error( 'pgd_invalid_park', 'Khu công nghiệp không hợp lệ.', array( 'status' => 400 ) );
			}
			$fields['park_id'] = $pid;
		}
		if ( isset( $data['lotCode'] ) ) {
			$fields['lot_code'] = sanitize_text_field( (string) $data['lotCode'] );
		}
		if ( isset( $data['name'] ) ) {
			$name = sanitize_text_field( trim( (string) $data['name'] ) );
			if ( '' === $name ) {
				return new WP_Error( 'pgd_missing_name', 'Tên công ty là bắt buộc.', array( 'status' => 400 ) );
			}
			$fields['name'] = $name;
		}
		if ( isset( $data['industry'] ) ) {
			$fields['industry'] = sanitize_text_field( (string) $data['industry'] );
		}
		if ( isset( $data['areaHa'] ) ) {
			$fields['area_ha'] = (float) $data['areaHa'];
		}
		if ( isset( $data['representative'] ) ) {
			$fields['representative'] = sanitize_text_field( (string) $data['representative'] );
		}
		if ( isset( $data['contactPhone'] ) ) {
			$fields['contact_phone'] = sanitize_text_field( (string) $data['contactPhone'] );
		}
		if ( isset( $data['status'] ) && isset( self::COMPANY_STATUS_LABELS[ sanitize_key( $data['status'] ) ] ) ) {
			$fields['status'] = sanitize_key( $data['status'] );
		}
		if ( isset( $data['color'] ) ) {
			$fields['color'] = sanitize_hex_color( (string) $data['color'] ) ?: '#f97316';
		}
		if ( isset( $data['description'] ) ) {
			$fields['description'] = wp_kses_post( (string) $data['description'] );
		}
		if ( isset( $data['isActive'] ) ) {
			$fields['is_active'] = $data['isActive'] ? 1 : 0;
		}
		if ( isset( $data['polygonCoords'] ) || isset( $data['polygonJson'] ) ) {
			$poly = self::parse_polygon( $data['polygonCoords'] ?? $data['polygonJson'] );
			if ( count( $poly ) < 4 ) {
				return new WP_Error( 'pgd_invalid_polygon', 'Chuỗi tọa độ công ty phải có ít nhất 3 điểm hợp lệ dạng [[lng, lat], ...].', array( 'status' => 400 ) );
			}
			$centroid               = self::compute_centroid( $poly );
			$fields['polygon_json'] = wp_json_encode( $poly );
			$fields['center_lng']   = $centroid[0];
			$fields['center_lat']   = $centroid[1];
		}

		$wpdb->update( PGD_Biz_DB::industrial_park_companies_table(), $fields, array( 'id' => absint( $id ) ) );
		return self::get_company_by_id( $id );
	}

	public static function delete_company( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( PGD_Biz_DB::industrial_park_companies_table(), array( 'id' => absint( $id ) ) );
	}

	/**
	 * Seed default Khu công nghiệp Tam Lập (Ấp Tam Lập) with 5 contiguous company parcels if empty.
	 */
	public static function seed_defaults_if_empty() {
		global $wpdb;
		$table = PGD_Biz_DB::industrial_parks_table();
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $count > 0 ) {
			return;
		}

		$park = self::create(
			array(
				'code'          => 'KCN-TL01',
				'name'          => 'Khu công nghiệp Tam Lập',
				'hamlet'        => 'Ấp Tam Lập',
				'address'       => 'Ấp Tam Lập, Xã Phú Giáo',
				'areaHa'        => 120,
				'color'         => '#ea580c',
				'description'   => 'Khu công nghiệp tập trung tại Ấp Tam Lập, quy hoạch phân khu gồm 5 lô nhà máy sản xuất công nghiệp sạch, chế biến nông lâm sản và kho vận.',
				'polygonCoords' => array(
					array( 106.892, 11.298 ),
					array( 106.924, 11.298 ),
					array( 106.924, 11.320 ),
					array( 106.892, 11.320 ),
					array( 106.892, 11.298 ),
				),
				'isActive'      => true,
			)
		);

		if ( is_wp_error( $park ) || ! is_array( $park ) || empty( $park['id'] ) ) {
			return;
		}

		$park_id = (int) $park['id'];
		$lots    = array(
			array(
				'lotCode'        => 'Lô A1',
				'name'           => 'Công ty TNHH Chế biến Gỗ Tam Lập',
				'industry'       => 'Chế biến gỗ & nội thất',
				'areaHa'         => 28,
				'representative' => 'Nguyễn Văn Minh',
				'contactPhone'   => '0274 3672 101',
				'status'         => 'operating',
				'color'          => '#f97316',
				'description'    => 'Nhà máy chế biến gỗ xuất khẩu, dây chuyền tự động hóa thân thiện môi trường.',
				'polygonCoords'  => array(
					array( 106.892, 11.309 ),
					array( 106.908, 11.309 ),
					array( 106.908, 11.320 ),
					array( 106.892, 11.320 ),
					array( 106.892, 11.309 ),
				),
			),
			array(
				'lotCode'        => 'Lô A2',
				'name'           => 'Công ty CP Bao bì & Nhựa Phú Giáo',
				'industry'       => 'Sản xuất bao bì công nghiệp',
				'areaHa'         => 28,
				'representative' => 'Trần Thị Lan',
				'contactPhone'   => '0274 3672 102',
				'status'         => 'operating',
				'color'          => '#3b82f6',
				'description'    => 'Sản xuất bao bì carton, bao bì nhựa sinh học phục vụ nông nghiệp và xuất khẩu.',
				'polygonCoords'  => array(
					array( 106.908, 11.309 ),
					array( 106.924, 11.309 ),
					array( 106.924, 11.320 ),
					array( 106.908, 11.320 ),
					array( 106.908, 11.309 ),
				),
			),
			array(
				'lotCode'        => 'Lô B1',
				'name'           => 'Công ty TNHH Nông sản CNC Bình Dương',
				'industry'       => 'Chế biến nông sản công nghệ cao',
				'areaHa'         => 21,
				'representative' => 'Lê Hoàng Nam',
				'contactPhone'   => '0274 3672 103',
				'status'         => 'operating',
				'color'          => '#10b981',
				'description'    => 'Sơ chế, đóng gói và bảo quản lạnh trái cây, nông sản đặc sản vùng Phú Giáo.',
				'polygonCoords'  => array(
					array( 106.892, 11.298 ),
					array( 106.903, 11.298 ),
					array( 106.903, 11.309 ),
					array( 106.892, 11.309 ),
					array( 106.892, 11.298 ),
				),
			),
			array(
				'lotCode'        => 'Lô B2',
				'name'           => 'Công ty CP Cơ khí Chính xác Tam Lập',
				'industry'       => 'Cơ khí chế tạo & linh kiện',
				'areaHa'         => 22,
				'representative' => 'Phạm Quốc Huy',
				'contactPhone'   => '0274 3672 104',
				'status'         => 'constructing',
				'color'          => '#8b5cf6',
				'description'    => 'Gia công cơ khí chính xác, linh kiện thiết bị nông nghiệp và kết cấu thép.',
				'polygonCoords'  => array(
					array( 106.903, 11.298 ),
					array( 106.9135, 11.298 ),
					array( 106.9135, 11.309 ),
					array( 106.903, 11.309 ),
					array( 106.903, 11.298 ),
				),
			),
			array(
				'lotCode'        => 'Lô B3',
				'name'           => 'Công ty TNHH Logistics & Kho vận Phú Giáo',
				'industry'       => 'Kho bãi & vận tải logistics',
				'areaHa'         => 21,
				'representative' => 'Võ Thành Đạt',
				'contactPhone'   => '0274 3672 105',
				'status'         => 'operating',
				'color'          => '#ec4899',
				'description'    => 'Trung tâm kho vận, lưu trữ hàng hóa và điều phối vận tải liên vùng.',
				'polygonCoords'  => array(
					array( 106.9135, 11.298 ),
					array( 106.924, 11.298 ),
					array( 106.924, 11.309 ),
					array( 106.9135, 11.309 ),
					array( 106.9135, 11.298 ),
				),
			),
		);

		foreach ( $lots as $lot ) {
			$lot['parkId']   = $park_id;
			$lot['isActive'] = true;
			self::create_company( $lot );
		}
	}

	/**
	 * @param array<string,mixed> $row
	 * @return array<string,mixed>
	 */
	private static function format_park( array $row ) {
		$poly = json_decode( (string) ( $row['polygon_json'] ?? '[]' ), true );
		if ( ! is_array( $poly ) ) {
			$poly = array();
		}
		return array(
			'id'            => (int) $row['id'],
			'code'          => (string) ( $row['code'] ?? '' ),
			'name'          => (string) $row['name'],
			'hamlet'        => (string) ( $row['hamlet'] ?? '' ),
			'address'       => (string) ( $row['address'] ?? '' ),
			'areaHa'        => (float) ( $row['area_ha'] ?? 0 ),
			'color'         => (string) ( $row['color'] ?: '#ea580c' ),
			'description'   => (string) ( $row['description'] ?? '' ),
			'polygonCoords' => $poly,
			'centerCoords'  => array( (float) ( $row['center_lng'] ?? 0 ), (float) ( $row['center_lat'] ?? 0 ) ),
			'isActive'      => (bool) ( $row['is_active'] ?? 1 ),
			'createdAt'     => (string) ( $row['created_at'] ?? '' ),
			'updatedAt'     => (string) ( $row['updated_at'] ?? '' ),
		);
	}

	/**
	 * @param array<string,mixed> $row
	 * @return array<string,mixed>
	 */
	private static function format_company( array $row ) {
		$poly = json_decode( (string) ( $row['polygon_json'] ?? '[]' ), true );
		if ( ! is_array( $poly ) ) {
			$poly = array();
		}
		$status = (string) ( $row['status'] ?? 'operating' );
		return array(
			'id'             => (int) $row['id'],
			'parkId'         => (int) $row['park_id'],
			'lotCode'        => (string) ( $row['lot_code'] ?? '' ),
			'name'           => (string) $row['name'],
			'industry'       => (string) ( $row['industry'] ?? '' ),
			'areaHa'         => (float) ( $row['area_ha'] ?? 0 ),
			'representative' => (string) ( $row['representative'] ?? '' ),
			'contactPhone'   => (string) ( $row['contact_phone'] ?? '' ),
			'status'         => $status,
			'statusLabel'    => self::COMPANY_STATUS_LABELS[ $status ] ?? $status,
			'color'          => (string) ( $row['color'] ?: '#f97316' ),
			'description'    => (string) ( $row['description'] ?? '' ),
			'polygonCoords'  => $poly,
			'centerCoords'   => array( (float) ( $row['center_lng'] ?? 0 ), (float) ( $row['center_lat'] ?? 0 ) ),
			'isActive'       => (bool) ( $row['is_active'] ?? 1 ),
			'createdAt'      => (string) ( $row['created_at'] ?? '' ),
			'updatedAt'      => (string) ( $row['updated_at'] ?? '' ),
		);
	}
}
