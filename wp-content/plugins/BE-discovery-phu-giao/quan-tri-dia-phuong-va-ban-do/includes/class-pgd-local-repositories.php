<?php
/**
 * Repositories for Group 2: Quản trị địa phương và bản đồ (UC 1 - UC 7).
 */

defined( 'ABSPATH' ) || exit;

/* ── UC 1: Quản lý thông tin xã ── */
class PGD_Commune_Info_Repo {

	const OPTION_KEY          = 'pgd_commune_info';
	const BOUNDARY_OPTION_KEY = 'pgd_commune_boundary_polygon';

	public static function defaults() {
		return array(
			'history'         => 'Xã Phú Giáo mang đậm dấu ấn lịch sử cách mạng hào hùng với mốc son Chiến thắng Phước Thành ngày 18/9/1961.',
			'geography'       => 'Nằm ở phía Bắc Thành phố Hồ Chí Minh, có diện tích tự nhiên 130,8 km² với dòng Sông Bé hiền hòa chảy qua, địa hình đồi gò thoai thoải.',
			'economy'         => 'Phát triển mạnh nông nghiệp công nghệ cao (dưa lưới, bưởi da xanh, nấm linh chi, cây ăn trái), tiểu thủ công nghiệp và dịch vụ du lịch sinh thái.',
			'society'         => 'Gồm 17 ấp/khu phố với 38.812 nhân khẩu và 13.290 hộ dân; hệ thống trường học, y tế, thiết chế văn hóa đạt chuẩn quốc gia.',
			'address'         => 'Trung tâm hành chính, Ấp 5, Xã Phú Giáo, Thành phố Hồ Chí Minh',
			'phone'           => '0274 376 0123',
			'email'           => 'ubnd-phugiao@binhduong.gov.vn',
			'workingHours'    => '07:30 - 17:00 (Thứ 2 - Thứ 6)',
			'portalUrl'       => 'https://phugiao.binhduong.gov.vn',
			'centerCoords'    => array( 106.794756, 11.296818 ),
			'mapCenterCoords' => array( 106.864, 11.307 ),
		);
	}

	public static function get_boundary_polygon() {
		$custom = get_option( self::BOUNDARY_OPTION_KEY, null );
		if ( is_array( $custom ) && count( $custom ) >= 3 ) {
			return $custom;
		}
		$file = PGD_LOCAL_DIR . 'assets/data/phu-giao-boundary-polygon.json';
		if ( file_exists( $file ) ) {
			$decoded = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $decoded ) && count( $decoded ) >= 3 ) {
				return $decoded;
			}
		}
		return array();
	}

	public static function get() {
		$saved = get_option( self::OPTION_KEY, array() );
		$data  = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		if ( ! is_array( $data['centerCoords'] ?? null ) || count( $data['centerCoords'] ) !== 2 ) {
			$data['centerCoords'] = array( 106.794756, 11.296818 );
		} else {
			$data['centerCoords'] = array( (float) $data['centerCoords'][0], (float) $data['centerCoords'][1] );
		}
		if ( ! is_array( $data['mapCenterCoords'] ?? null ) || count( $data['mapCenterCoords'] ) !== 2 ) {
			$data['mapCenterCoords'] = array( 106.864, 11.307 );
		} else {
			$data['mapCenterCoords'] = array( (float) $data['mapCenterCoords'][0], (float) $data['mapCenterCoords'][1] );
		}
		$data['boundaryPolygon'] = self::get_boundary_polygon();
		return $data;
	}

	public static function update( array $data ) {
		$cur = self::get();

		$center_lng = isset( $data['centerLng'] ) ? (float) $data['centerLng'] : (float) ( $data['centerCoords'][0] ?? $cur['centerCoords'][0] );
		$center_lat = isset( $data['centerLat'] ) ? (float) $data['centerLat'] : (float) ( $data['centerCoords'][1] ?? $cur['centerCoords'][1] );

		$map_lng = isset( $data['mapCenterLng'] ) ? (float) $data['mapCenterLng'] : (float) ( $data['mapCenterCoords'][0] ?? $cur['mapCenterCoords'][0] );
		$map_lat = isset( $data['mapCenterLat'] ) ? (float) $data['mapCenterLat'] : (float) ( $data['mapCenterCoords'][1] ?? $cur['mapCenterCoords'][1] );

		$payload = array(
			'history'         => wp_kses_post( $data['history'] ?? $cur['history'] ),
			'geography'       => wp_kses_post( $data['geography'] ?? $cur['geography'] ),
			'economy'         => wp_kses_post( $data['economy'] ?? $cur['economy'] ),
			'society'         => wp_kses_post( $data['society'] ?? $cur['society'] ),
			'address'         => sanitize_text_field( $data['address'] ?? $cur['address'] ),
			'phone'           => sanitize_text_field( $data['phone'] ?? $cur['phone'] ),
			'email'           => sanitize_email( $data['email'] ?? $cur['email'] ),
			'workingHours'    => sanitize_text_field( $data['workingHours'] ?? $cur['workingHours'] ),
			'portalUrl'       => esc_url_raw( $data['portalUrl'] ?? $cur['portalUrl'] ),
			'centerCoords'    => array( $center_lng, $center_lat ),
			'mapCenterCoords' => array( $map_lng, $map_lat ),
		);
		update_option( self::OPTION_KEY, $payload );

		if ( array_key_exists( 'boundaryPolygon', $data ) ) {
			$poly = $data['boundaryPolygon'];
			if ( is_string( $poly ) ) {
				$poly = json_decode( $poly, true );
			}
			if ( is_array( $poly ) && count( $poly ) >= 3 ) {
				$clean_poly = array();
				foreach ( $poly as $pt ) {
					if ( is_array( $pt ) && count( $pt ) >= 2 ) {
						$clean_poly[] = array( (float) $pt[0], (float) $pt[1] );
					}
				}
				if ( count( $clean_poly ) >= 3 ) {
					update_option( self::BOUNDARY_OPTION_KEY, $clean_poly, false );
				}
			} elseif ( empty( $poly ) ) {
				delete_option( self::BOUNDARY_OPTION_KEY );
			}
		}

		return self::get();
	}
}

/* ── UC 2: Quản lý ấp/thôn ── */
class PGD_Hamlet_Repo {

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Local_DB::hamlets_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['approval_status'] ) && 'all' !== $args['approval_status'] ) {
			$where[]  = 'approval_status = %s';
			$params[] = sanitize_key( $args['approval_status'] );
		}
		if ( ! empty( $args['only_approved'] ) ) {
			$where[] = "approval_status = 'approved'";
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY sort_order ASC, id ASC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Local_DB::hamlets_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$table = PGD_Local_DB::hamlets_table();
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		if ( empty( $clean['sort_order'] ) ) {
			$clean['sort_order'] = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" ) + 1;
		}
		$wpdb->insert( $table, $clean );
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_by_id( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy ấp/thôn.', array( 'status' => 404 ) );
		}
		if ( empty( $data['color'] ) ) {
			$data['color'] = $current['color'];
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$wpdb->update( PGD_Local_DB::hamlets_table(), $clean, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( PGD_Local_DB::hamlets_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		return true;
	}

	public static function moderate( $id, $status, $note = '' ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy ấp/thôn.', array( 'status' => 404 ) );
		}
		$allowed = array( 'approved', 'pending', 'rejected' );
		$status  = in_array( $status, $allowed, true ) ? $status : 'pending';
		$wpdb->update(
			PGD_Local_DB::hamlets_table(),
			array(
				'approval_status' => $status,
				'review_note'     => sanitize_text_field( $note ),
			),
			array( 'id' => $id )
		);
		return self::get_by_id( $id );
	}

	private static function sanitize( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_hamlet', 'Tên ấp/thôn không được để trống.', array( 'status' => 400 ) );
		}
		$slug = sanitize_title( $data['slug'] ?? $name );

		$polygon = $data['polygonCoords'] ?? array();
		if ( is_string( $polygon ) ) {
			$decoded = json_decode( $polygon, true );
			$polygon = is_array( $decoded ) ? $decoded : array();
		}

		$approval = sanitize_key( $data['approvalStatus'] ?? 'approved' );
		if ( ! in_array( $approval, array( 'approved', 'pending', 'rejected' ), true ) ) {
			$approval = 'approved';
		}

		$officials_raw = $data['officials'] ?? null;
		if ( is_string( $officials_raw ) ) {
			$officials_raw = json_decode( $officials_raw, true );
		}
		$officials = array();
		if ( is_array( $officials_raw ) ) {
			foreach ( $officials_raw as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$role = sanitize_text_field( $item['role'] ?? '' );
				$oname = sanitize_text_field( $item['name'] ?? '' );
				if ( '' !== $role || '' !== $oname ) {
					$officials[] = array( 'role' => $role, 'name' => $oname );
				}
			}
		}

		$facilities_raw = $data['facilities'] ?? null;
		if ( is_string( $facilities_raw ) ) {
			$facilities_raw = json_decode( $facilities_raw, true );
		}
		$facilities = array();
		$allowed_icons = array( 'home', 'pin', 'users', 'monument', 'festival', 'mask' );
		if ( is_array( $facilities_raw ) ) {
			foreach ( $facilities_raw as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$icon  = sanitize_key( $item['icon'] ?? 'home' );
				if ( ! in_array( $icon, $allowed_icons, true ) ) {
					$icon = 'home';
				}
				$label = sanitize_text_field( $item['label'] ?? '' );
				$value = sanitize_text_field( $item['value'] ?? '' );
				if ( '' !== $label || '' !== $value ) {
					$facilities[] = array( 'icon' => $icon, 'label' => $label, 'value' => $value );
				}
			}
		}

		$gallery_raw = $data['galleryImages'] ?? null;
		if ( is_string( $gallery_raw ) ) {
			$decoded = json_decode( $gallery_raw, true );
			if ( is_array( $decoded ) ) {
				$gallery_raw = $decoded;
			} else {
				$gallery_raw = array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', $gallery_raw ) ) );
			}
		}
		$gallery = array();
		if ( is_array( $gallery_raw ) ) {
			foreach ( $gallery_raw as $url ) {
				$clean = esc_url_raw( (string) $url );
				if ( '' !== $clean ) {
					$gallery[] = $clean;
				}
			}
		}

		$sanitized = array(
			'slug'            => $slug,
			'name'            => $name,
			'hamlet_type'     => sanitize_text_field( $data['type'] ?? 'Ấp' ),
			'population'      => absint( $data['population'] ?? 0 ),
			'households'      => absint( $data['households'] ?? 0 ),
			'area_km2'        => (float) ( $data['areaKm2'] ?? 0 ),
			'color'           => sanitize_hex_color( $data['color'] ?? '#10b981' ) ?: '#10b981',
			'status_label'    => sanitize_text_field( $data['status'] ?? '' ),
			'description'     => sanitize_textarea_field( $data['description'] ?? '' ),
			'center_lng'      => (float) ( $data['centerLng'] ?? $data['centerCoords'][0] ?? 106.793477 ),
			'center_lat'      => (float) ( $data['centerLat'] ?? $data['centerCoords'][1] ?? 11.287678 ),
			'polygon_json'    => wp_json_encode( $polygon ),
			'officials_json'  => wp_json_encode( $officials, JSON_UNESCAPED_UNICODE ),
			'facilities_json' => wp_json_encode( $facilities, JSON_UNESCAPED_UNICODE ),
			'cover_image'     => esc_url_raw( (string) ( $data['coverImage'] ?? '' ) ),
			'map_icon'        => esc_url_raw( (string) ( $data['mapIcon'] ?? '' ) ),
			'gallery_json'    => wp_json_encode( $gallery, JSON_UNESCAPED_UNICODE ),
			'approval_status' => $approval,
			'sort_order'      => absint( $data['sortOrder'] ?? 0 ),
		);
		return $sanitized;
	}

	private static function format_row( array $row ) {
		return array(
			'id'             => (int) $row['id'],
			'slug'           => $row['slug'],
			'name'           => $row['name'],
			'type'           => $row['hamlet_type'],
			'population'     => (int) $row['population'],
			'households'     => (int) $row['households'],
			'areaKm2'        => (float) $row['area_km2'],
			'color'          => $row['color'],
			'status'         => $row['status_label'],
			'description'    => (string) ( $row['description'] ?? '' ),
			'centerCoords'   => array( (float) $row['center_lng'], (float) $row['center_lat'] ),
			'polygonCoords'  => json_decode( (string) ( $row['polygon_json'] ?? '[]' ), true ) ?: array(),
			'officials'      => json_decode( (string) ( $row['officials_json'] ?? '[]' ), true ) ?: array(),
			'facilities'     => json_decode( (string) ( $row['facilities_json'] ?? '[]' ), true ) ?: array(),
			'coverImage'     => (string) ( $row['cover_image'] ?? '' ),
			'mapIcon'        => (string) ( $row['map_icon'] ?? '' ),
			'galleryImages'  => json_decode( (string) ( $row['gallery_json'] ?? '[]' ), true ) ?: array(),
			'approvalStatus' => $row['approval_status'],
			'reviewNote'     => $row['review_note'],
			'sortOrder'      => (int) $row['sort_order'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_hamlets_seeded_v3' ) ) {
			return;
		}
		$table        = PGD_Local_DB::hamlets_table();
		$polygon_file = PGD_LOCAL_DIR . 'assets/data/phu-giao-hamlet-polygons.json';
		$polygons     = file_exists( $polygon_file ) ? ( json_decode( (string) file_get_contents( $polygon_file ), true ) ?: array() ) : array();
		$defaults = array(
			array( 'slug' => 'ap-bau-tru', 'name' => 'Ấp Bàu Trứ', 'population' => 1450, 'households' => 540, 'areaKm2' => 4.8, 'color' => '#10b981', 'status' => 'Ấp nông thôn mới kiểu mẫu', 'centerLng' => 106.820585, 'centerLat' => 11.376578, 'description' => 'Ấp cửa ngõ phía Bắc xã Phú Giáo, nổi tiếng với các vườn cây ăn trái sinh thái, hồ tiêu hữu cơ và cảnh quan đồi gò ven suối trong lành.' ),
			array( 'slug' => 'ap-cay-cam', 'name' => 'Ấp Cây Cam', 'population' => 2588, 'households' => 690, 'areaKm2' => 6.2, 'color' => '#3b82f6', 'status' => 'Ấp văn hóa tiêu biểu', 'centerLng' => 106.824029, 'centerLat' => 11.367749, 'description' => 'Địa danh lịch sử gắn bó lâu đời với người dân Phú Giáo, trung tâm giao thương nông sản và vùng chuyên canh cao su trù phú lâu đời.' ),
			array( 'slug' => 'ap-binh-an', 'name' => 'Ấp Bình An', 'population' => 2282, 'households' => 780, 'areaKm2' => 5.5, 'color' => '#8b5cf6', 'status' => 'Ấp nông thôn mới nâng cao', 'centerLng' => 106.823554, 'centerLat' => 11.355042, 'description' => 'Vùng đất trù phú với các trang trại nông nghiệp ứng dụng công nghệ cao và hệ thống đường liên ấp được nhựa hóa 100%.' ),
			array( 'slug' => 'ap-binh-tien', 'name' => 'Ấp Bình Tiến', 'population' => 1970, 'households' => 640, 'areaKm2' => 4.9, 'color' => '#f59e0b', 'status' => 'Ấp văn hóa an toàn', 'centerLng' => 106.81593, 'centerLat' => 11.343449, 'description' => 'Khu vực tập trung dân cư trật tự, phát triển mô hình kinh tế nông - lâm kết hợp và dịch vụ thương mại địa phương phát triển mạnh.' ),
			array( 'slug' => 'ap-binh-thang', 'name' => 'Ấp Bình Thắng', 'population' => 2257, 'households' => 730, 'areaKm2' => 5.1, 'color' => '#ec4899', 'status' => 'Ấp văn hóa xuất sắc', 'centerLng' => 106.817861, 'centerLat' => 11.334534, 'description' => 'Nằm ở vị trí trung tâm kết nối các trục đường liên xã, có nhiều mô hình sản xuất nông nghiệp hữu cơ đạt chuẩn OCOP cấp tỉnh.' ),
			array( 'slug' => 'ap-tan-thinh', 'name' => 'Ấp Tân Thịnh', 'population' => 2724, 'households' => 860, 'areaKm2' => 7.8, 'color' => '#06b6d4', 'status' => 'Ấp thương mại & dịch vụ', 'centerLng' => 106.823382, 'centerLat' => 11.323403, 'description' => 'Ấp có diện tích trải dài kết nối khu trung tâm với vùng chuyên canh cây ăn trái, hệ thống thương mại nhộn nhịp ven trục liên huyện.' ),
			array( 'slug' => 'ap-dong-sen', 'name' => 'Ấp Đồng Sen', 'population' => 2273, 'households' => 790, 'areaKm2' => 8.5, 'color' => '#14b8a6', 'status' => 'Ấp sinh thái sông suối', 'centerLng' => 106.839831, 'centerLat' => 11.334107, 'description' => 'Vùng trũng sinh thái tự nhiên với cảnh quan hồ sen và suối nước uốn lượn, là điểm du lịch nông nghiệp trải nghiệm nổi tiếng.' ),
			array( 'slug' => 'ap-nuoc-vang', 'name' => 'Ấp Nước Vàng', 'population' => 1742, 'households' => 760, 'areaKm2' => 6.4, 'color' => '#eab308', 'status' => 'Ấp văn hóa tâm linh', 'centerLng' => 106.831293, 'centerLat' => 11.302159, 'description' => 'Địa danh gắn với dòng suối Nước Vàng nước trong thấy cát óng ánh và Giáo xứ Nước Vàng có bề dày lịch sử hơn nửa thế kỷ.' ),
			array( 'slug' => 'ap-4', 'name' => 'Ấp 4', 'population' => 2106, 'households' => 1050, 'areaKm2' => 9.1, 'color' => '#6366f1', 'status' => 'Ấp phát triển đô thị', 'centerLng' => 106.788, 'centerLat' => 11.3315, 'description' => 'Nằm ở cửa ngõ Tây Bắc tiếp giáp quốc lộ ĐT741, có mật độ giao thương sôi động và nhiều xưởng cơ khí công nghiệp phụ trợ.' ),
			array( 'slug' => 'ap-6', 'name' => 'Ấp 6', 'population' => 2425, 'households' => 680, 'areaKm2' => 4.6, 'color' => '#a855f7', 'status' => 'Ấp văn hóa tiêu biểu', 'centerLng' => 106.810254, 'centerLat' => 11.31427, 'description' => 'Ấp có nếp sống văn minh đô thị gắn kết với cảnh quan miệt vườn, nổi bật với phong trào rèn luyện thể thao quần chúng.' ),
			array( 'slug' => 'ap-5', 'name' => 'Ấp 5', 'population' => 2512, 'households' => 890, 'areaKm2' => 5.3, 'color' => '#0ea5e9', 'status' => 'Ấp trung tâm Phước Vĩnh', 'centerLng' => 106.798888, 'centerLat' => 11.304895, 'description' => 'Khu vực dân cư đông đúc thuộc đô thị Phước Vĩnh truyền thống, hạ tầng xã hội và tiện ích dân sinh hoàn chỉnh.' ),
			array( 'slug' => 'ap-1', 'name' => 'Ấp 1', 'population' => 2525, 'households' => 590, 'areaKm2' => 3.2, 'color' => '#84cc16', 'status' => 'Ấp nông thôn xanh ven sông', 'centerLng' => 106.78598, 'centerLat' => 11.293926, 'description' => 'Địa phận phía Tây giáp bờ sông Bé hữu tình, bờ kè sinh thái và đời sống cư dân đầm ấm thuận hòa.' ),
			array( 'slug' => 'ap-2', 'name' => 'Ấp 2', 'population' => 2280, 'households' => 570, 'areaKm2' => 2.8, 'color' => '#f97316', 'status' => 'Ấp văn hóa kiểu mẫu', 'centerLng' => 106.792181, 'centerLat' => 11.292839, 'description' => 'Vùng đệm kết nối vùng ven sông với lõi thị tứ, nổi bật với truyền thống hiếu học và phong trào xây dựng ngõ xóm văn minh.' ),
			array( 'slug' => 'ap-9', 'name' => 'Ấp 9', 'population' => 2646, 'households' => 710, 'areaKm2' => 3.9, 'color' => '#d946ef', 'status' => 'Ấp tiểu thủ công nghiệp', 'centerLng' => 106.805419, 'centerLat' => 11.295723, 'description' => 'Tập trung các cơ sở sản xuất đồ gỗ thủ công mỹ nghệ, sơ chế hạt điều và các dịch vụ cơ giới nông nghiệp hiện đại.' ),
			array( 'slug' => 'ap-3', 'name' => 'Ấp 3', 'population' => 2474, 'households' => 770, 'areaKm2' => 4.5, 'color' => '#10b981', 'status' => 'Ấp văn minh đô thị', 'centerLng' => 106.80242, 'centerLat' => 11.278457, 'description' => 'Nằm ở phía Tây Nam thị trấn, trục lộ thông thoáng nối liền các khu công nghiệp vệ tinh và đường liên vùng.' ),
			array( 'slug' => 'ap-8', 'name' => 'Ấp 8', 'population' => 1576, 'households' => 820, 'areaKm2' => 5.7, 'color' => '#3b82f6', 'status' => 'Ấp nông thôn VietGAP', 'centerLng' => 106.819152, 'centerLat' => 11.275837, 'description' => 'Vùng chuyên canh cây ăn trái có múi (bưởi da xanh, cam, quýt đường) chất lượng cao đạt chứng nhận chuẩn VietGAP.' ),
			array( 'slug' => 'ap-tam-lap', 'name' => 'Ấp Tam Lập', 'population' => 2982, 'households' => 1420, 'areaKm2' => 42.5, 'color' => '#10b981', 'status' => 'Vùng sinh thái lâm nghiệp & Lịch sử', 'centerLng' => 106.879, 'centerLat' => 11.288, 'description' => 'Toàn bộ thềm đất phía Đông xã Phú Giáo rộng lớn giáp sông Mã Đà, bạt ngàn rừng cao su và di tích lịch sử Chiến khu D vang danh.' ),
		);

		foreach ( $defaults as $idx => $item ) {
			$poly                  = $polygons[ $item['slug'] ] ?? array();
			$item['polygonCoords'] = $poly;
			$existing              = $wpdb->get_row( $wpdb->prepare( "SELECT id, polygon_json FROM {$table} WHERE slug = %s", $item['slug'] ), ARRAY_A );
			if ( ! $existing ) {
				$item['sortOrder'] = $idx + 1;
				self::create( $item );
			} elseif ( ! empty( $poly ) && ( empty( $existing['polygon_json'] ) || '[]' === trim( $existing['polygon_json'] ) ) ) {
				$wpdb->update(
					$table,
					array( 'polygon_json' => wp_json_encode( $poly ) ),
					array( 'id' => (int) $existing['id'] )
				);
			}
		}
		update_option( 'pgd_hamlets_seeded_v3', 1 );
	}
}

/* ── UC 5: Quản lý lớp bản đồ ── */
class PGD_Map_Layer_Repo {

	const OPTION_KEY = 'pgd_map_layers';

	public static function defaults() {
		return array(
			array( 'key' => 'hamlets', 'label' => 'Thôn / Ấp trực thuộc', 'description' => '17 ấp, khu dân cư trực thuộc xã', 'color' => '#dc2626', 'isVisible' => true, 'sortOrder' => 0 ),
			array( 'key' => 'admin', 'label' => 'Địa danh hành chính', 'description' => 'Trụ sở UBND, Công an, BCH Quân sự & Hành chính công', 'color' => '#2563eb', 'isVisible' => true, 'sortOrder' => 1 ),
			array( 'key' => 'school', 'label' => 'Trường học', 'description' => 'Mầm non, Tiểu học, THCS & THPT', 'color' => '#0284c7', 'isVisible' => true, 'sortOrder' => 2 ),
			array( 'key' => 'medical', 'label' => 'Y tế', 'description' => 'Trung tâm y tế, trạm y tế & phòng khám', 'color' => '#dc2626', 'isVisible' => true, 'sortOrder' => 3 ),
			array( 'key' => 'culture', 'label' => 'Văn hóa & Di tích', 'description' => 'Di tích lịch sử & Thiết chế văn hóa', 'color' => '#b45309', 'isVisible' => true, 'sortOrder' => 4 ),
			array( 'key' => 'nature', 'label' => 'Du lịch sinh thái', 'description' => 'Khu du lịch sinh thái & Cảnh quan thiên nhiên', 'color' => '#059669', 'isVisible' => true, 'sortOrder' => 5 ),
			array( 'key' => 'business', 'label' => 'Doanh nghiệp', 'description' => 'Doanh nghiệp, siêu thị & nông nghiệp CNC', 'color' => '#475569', 'isVisible' => true, 'sortOrder' => 6 ),
			array( 'key' => 'industrial_park', 'label' => 'Khu công nghiệp', 'description' => 'Khu công nghiệp và phân lô các công ty theo tọa độ', 'color' => '#ea580c', 'isVisible' => true, 'sortOrder' => 7 ),
			array( 'key' => 'market', 'label' => 'Chợ & Thương mại', 'description' => 'Chợ dân sinh & Trung tâm thương mại', 'color' => '#d97706', 'isVisible' => true, 'sortOrder' => 8 ),
			array( 'key' => 'ocop', 'label' => 'Nông sản & OCOP', 'description' => 'Nông sản sạch & Sản phẩm OCOP', 'color' => '#16a34a', 'isVisible' => true, 'sortOrder' => 9 ),
			array( 'key' => 'food', 'label' => 'Ẩm thực', 'description' => 'Địa điểm ăn uống & Cafe', 'color' => '#ea580c', 'isVisible' => true, 'sortOrder' => 10 ),
			array( 'key' => 'stay', 'label' => 'Lưu trú', 'description' => 'Khách sạn, nhà nghỉ & Homestay', 'color' => '#7c3aed', 'isVisible' => true, 'sortOrder' => 11 ),
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION_KEY, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::defaults();
		}
		$defaults_by_key = array();
		foreach ( self::defaults() as $def ) {
			$defaults_by_key[ $def['key'] ] = $def;
		}
		$has_ip      = false;
		$has_hamlets = false;
		$changed     = false;
		foreach ( $saved as &$item ) {
			$k = $item['key'] ?? '';
			if ( 'hamlets' === $k ) {
				$has_hamlets = true;
			}
			if ( 'industrial_park' === $k ) {
				$has_ip = true;
			}
			if ( 'business' === $k && 'Doanh nghiệp & KCN' === ( $item['label'] ?? '' ) ) {
				$item['label'] = 'Doanh nghiệp';
				$changed       = true;
			}
			if ( isset( $defaults_by_key[ $k ] ) && empty( $item['description'] ) ) {
				$item['description'] = $defaults_by_key[ $k ]['description'];
			}
		}
		unset( $item );
		if ( ! $has_hamlets && isset( $defaults_by_key['hamlets'] ) ) {
			$saved[] = $defaults_by_key['hamlets'];
			$changed = true;
		}
		if ( ! $has_ip && isset( $defaults_by_key['industrial_park'] ) ) {
			$saved[] = $defaults_by_key['industrial_park'];
			$changed = true;
		}
		usort(
			$saved,
			function ( $a, $b ) {
				return (int) ( $a['sortOrder'] ?? 0 ) <=> (int) ( $b['sortOrder'] ?? 0 );
			}
		);
		if ( $changed ) {
			update_option( self::OPTION_KEY, array_values( $saved ) );
		}
		return array_values( $saved );
	}

	public static function update( array $layers ) {
		$defaults_by_key = array();
		foreach ( self::defaults() as $def ) {
			$defaults_by_key[ $def['key'] ] = $def;
		}
		$clean = array();
		$order = 1;
		foreach ( $layers as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$key = sanitize_key( $item['key'] ?? '' );
			if ( ! isset( $defaults_by_key[ $key ] ) ) {
				continue;
			}
			$clean[] = array(
				'key'         => $key,
				'label'       => sanitize_text_field( $item['label'] ?? $defaults_by_key[ $key ]['label'] ),
				'description' => sanitize_text_field( $item['description'] ?? $defaults_by_key[ $key ]['description'] ),
				'color'       => sanitize_hex_color( $item['color'] ?? $defaults_by_key[ $key ]['color'] ) ?: $defaults_by_key[ $key ]['color'],
				'iconUrl'     => esc_url_raw( (string) ( $item['iconUrl'] ?? '' ) ),
				'isVisible'   => filter_var( $item['isVisible'] ?? true, FILTER_VALIDATE_BOOLEAN ),
				'sortOrder'   => $order++,
			);
		}
		update_option( self::OPTION_KEY, $clean ?: self::defaults() );
		return self::get();
	}

	public static function visible_keys() {
		$keys = array();
		foreach ( self::get() as $layer ) {
			if ( ! empty( $layer['isVisible'] ) ) {
				$keys[] = $layer['key'];
			}
		}
		return $keys;
	}
}

/* ── UC 3, 4, 6, 7: Quản lý địa điểm, tọa độ, nhập dữ liệu & kiểm duyệt ── */
class PGD_Place_Repo {

	const CATEGORY_LABELS = array(
		'admin'    => 'Hành chính',
		'school'   => 'Trường học',
		'medical'  => 'Y tế',
		'culture'  => 'Văn hóa & Di tích',
		'nature'   => 'Du lịch sinh thái',
		'business' => 'Doanh nghiệp',
		'market'   => 'Chợ & Thương mại',
		'ocop'     => 'Nông sản & OCOP',
		'food'     => 'Ẩm thực',
		'stay'     => 'Lưu trú',
	);

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Local_DB::places_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['category'] ) && 'all' !== $args['category'] ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_key( $args['category'] );
		}
		if ( ! empty( $args['approval_status'] ) && 'all' !== $args['approval_status'] ) {
			$where[]  = 'approval_status = %s';
			$params[] = sanitize_key( $args['approval_status'] );
		}
		if ( ! empty( $args['only_public'] ) ) {
			$where[]      = "approval_status = 'approved'";
			$visible_cats = PGD_Map_Layer_Repo::visible_keys();
			if ( empty( $visible_cats ) ) {
				return array();
			}
			$placeholders = implode( ',', array_fill( 0, count( $visible_cats ), '%s' ) );
			$where[]      = "category IN ({$placeholders})";
			$params       = array_merge( $params, $visible_cats );
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(title LIKE %s OR address LIKE %s OR hamlet_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY is_featured DESC, id DESC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Local_DB::places_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$table = PGD_Local_DB::places_table();
		$slug  = $clean['slug'];
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) ) ) {
			$clean['slug'] = $slug . '-' . wp_rand( 100, 999 );
		}
		$wpdb->insert( $table, $clean );
		$created = self::get_by_id( (int) $wpdb->insert_id );
		if ( $created ) {
			self::sync_to_businesses( $created );
		}
		return $created;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_by_id( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy địa điểm.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		unset( $clean['slug'] );
		$wpdb->update( PGD_Local_DB::places_table(), $clean, array( 'id' => $id ) );
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::sync_to_businesses( $updated, $current['category'] ?? '' );
		}
		return $updated;
	}

	public static function update_coords( $id, $lng, $lat ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy địa điểm.', array( 'status' => 404 ) );
		}
		$wpdb->update(
			PGD_Local_DB::places_table(),
			array(
				'lng' => (float) $lng,
				'lat' => (float) $lat,
			),
			array( 'id' => $id )
		);
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::sync_to_businesses( $updated );
		}
		return $updated;
	}

	public static function moderate( $id, $status, $note = '' ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy địa điểm.', array( 'status' => 404 ) );
		}
		$allowed = array( 'approved', 'pending', 'rejected' );
		$status  = in_array( $status, $allowed, true ) ? $status : 'pending';
		$wpdb->update(
			PGD_Local_DB::places_table(),
			array(
				'approval_status' => $status,
				'review_note'     => sanitize_text_field( $note ),
			),
			array( 'id' => $id )
		);
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::sync_to_businesses( $updated );
		}
		return $updated;
	}

	public static function delete( $id ) {
		global $wpdb;
		$cur = self::get_by_id( $id );
		$wpdb->delete( PGD_Local_DB::places_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		if ( $cur && 'business' === ( $cur['category'] ?? '' ) && ! empty( $cur['slug'] ) ) {
			$biz_table = $wpdb->prefix . 'pgd_businesses';
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $biz_table ) ) === $biz_table ) {
				$wpdb->delete( $biz_table, array( 'slug' => $cur['slug'] ) );
			}
		}
		return true;
	}

	private static function sync_to_businesses( array $place, $prev_category = '' ) {
		global $wpdb;
		$biz_table = $wpdb->prefix . 'pgd_businesses';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $biz_table ) ) !== $biz_table ) {
			return;
		}
		if ( 'business' !== ( $place['category'] ?? '' ) ) {
			if ( 'business' === $prev_category && ! empty( $place['slug'] ) ) {
				$wpdb->delete( $biz_table, array( 'slug' => $place['slug'] ) );
			}
			return;
		}
		$payload = array(
			'slug'          => $place['slug'],
			'name'          => $place['title'],
			'industry_name' => $place['categoryLabel'] ?: 'Doanh nghiệp',
			'phone'         => $place['phone'] ?? '',
			'address'       => $place['address'] ?? '',
			'hamlet_name'   => $place['hamletName'] ?? '',
			'lng'           => (float) $place['lng'],
			'lat'           => (float) $place['lat'],
			'hero_image'    => $place['heroImage'] ?? '',
			'description'   => $place['description'] ?? '',
			'status'        => ( 'approved' === ( $place['approvalStatus'] ?? 'approved' ) ) ? 'active' : 'inactive',
		);
		$existing_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$biz_table} WHERE slug = %s", $place['slug'] ) );
		if ( $existing_id ) {
			$wpdb->update( $biz_table, $payload, array( 'id' => (int) $existing_id ) );
		} else {
			$wpdb->insert( $biz_table, $payload );
		}
	}

	/**
	 * UC 6: Bulk import from normalized GeoJSON or CSV items (defaults to pending moderation).
	 */
	public static function import_items( array $items, $default_approval = 'pending' ) {
		$imported = 0;
		$errors   = array();
		foreach ( $items as $idx => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$item['approvalStatus'] = $item['approvalStatus'] ?? $default_approval;
			$res                    = self::create( $item );
			if ( is_wp_error( $res ) ) {
				$errors[] = sprintf( 'Dòng %d: %s', $idx + 1, $res->get_error_message() );
			} else {
				$imported++;
			}
		}
		return array(
			'imported' => $imported,
			'errors'   => $errors,
		);
	}

	private static function sanitize( array $data ) {
		$title = sanitize_text_field( $data['title'] ?? '' );
		if ( '' === $title ) {
			return new WP_Error( 'pgd_invalid_place', 'Tên địa điểm không được để trống.', array( 'status' => 400 ) );
		}
		$cat = sanitize_key( $data['category'] ?? 'culture' );
		if ( ! isset( self::CATEGORY_LABELS[ $cat ] ) ) {
			$cat = 'culture';
		}
		$approval = sanitize_key( $data['approvalStatus'] ?? 'approved' );
		if ( ! in_array( $approval, array( 'approved', 'pending', 'rejected' ), true ) ) {
			$approval = 'pending';
		}

		$lng = (float) ( $data['lng'] ?? $data['coords'][0] ?? 106.793477 );
		$lat = (float) ( $data['lat'] ?? $data['coords'][1] ?? 11.287678 );

		$details = isset( $data['details'] ) && is_array( $data['details'] ) ? $data['details'] : array();
		if ( isset( $details['customContent'] ) ) {
			$details['customContent'] = wp_kses_post( (string) $details['customContent'] );
		}
		$gallery = array();
		if ( is_array( $data['galleryImages'] ?? null ) ) {
			foreach ( $data['galleryImages'] as $img ) {
				$clean_url = esc_url_raw( (string) $img );
				if ( '' !== $clean_url ) {
					$gallery[] = $clean_url;
				}
			}
		}
		$highlights = array();
		if ( is_array( $data['highlights'] ?? null ) ) {
			foreach ( $data['highlights'] as $hl ) {
				$clean_hl = sanitize_text_field( (string) $hl );
				if ( '' !== $clean_hl ) {
					$highlights[] = $clean_hl;
				}
			}
		}

		return array(
			'slug'            => sanitize_title( $data['slug'] ?? $title ),
			'title'           => $title,
			'category'        => $cat,
			'category_label'  => sanitize_text_field( $data['categoryLabel'] ?? self::CATEGORY_LABELS[ $cat ] ),
			'badge_text'      => sanitize_text_field( $data['badgeText'] ?? '' ),
			'address'         => sanitize_text_field( $data['address'] ?? '' ),
			'hamlet_slug'     => sanitize_title( $data['hamletId'] ?? $data['hamletSlug'] ?? '' ),
			'hamlet_name'     => sanitize_text_field( $data['hamletName'] ?? '' ),
			'lng'             => $lng,
			'lat'             => $lat,
			'hero_image'      => esc_url_raw( $data['heroImage'] ?? '' ),
			'gallery_json'    => wp_json_encode( $gallery ),
			'rating'          => (float) ( $data['rating'] ?? 4.8 ),
			'reviews_count'   => absint( $data['reviewsCount'] ?? 0 ),
			'open_hours'      => sanitize_text_field( $data['openHours'] ?? '' ),
			'phone'           => sanitize_text_field( $data['phone'] ?? '' ),
			'description'     => wp_kses_post( (string) ( $data['description'] ?? '' ) ),
			'highlights_json' => wp_json_encode( $highlights, JSON_UNESCAPED_UNICODE ),
			'details_json'    => wp_json_encode( $details, JSON_UNESCAPED_UNICODE ),
			'is_featured'     => filter_var( $data['isFeatured'] ?? false, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			'approval_status' => $approval,
		);
	}

	public static function get_by_slug( $slug ) {
		global $wpdb;
		$table = PGD_Local_DB::places_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s LIMIT 1", sanitize_title( $slug ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	private static function format_row( array $row ) {
		$details = json_decode( (string) ( $row['details_json'] ?? '{}' ), true );
		return array(
			'id'             => (int) $row['id'],
			'slug'           => $row['slug'],
			'title'          => $row['title'],
			'category'       => $row['category'],
			'categoryLabel'  => $row['category_label'],
			'badgeText'      => $row['badge_text'],
			'address'        => $row['address'],
			'hamletId'       => $row['hamlet_slug'],
			'hamletName'     => $row['hamlet_name'],
			'coords'         => array( (float) $row['lng'], (float) $row['lat'] ),
			'lng'            => (float) $row['lng'],
			'lat'            => (float) $row['lat'],
			'heroImage'      => $row['hero_image'],
			'galleryImages'  => json_decode( (string) ( $row['gallery_json'] ?? '[]' ), true ) ?: array(),
			'rating'         => (float) $row['rating'],
			'reviewsCount'   => (int) $row['reviews_count'],
			'openHours'      => $row['open_hours'],
			'phone'          => $row['phone'],
			'description'    => (string) ( $row['description'] ?? '' ),
			'highlights'     => json_decode( (string) ( $row['highlights_json'] ?? '[]' ), true ) ?: array(),
			'details'        => is_array( $details ) ? $details : array(),
			'isFeatured'     => (bool) $row['is_featured'],
			'approvalStatus' => $row['approval_status'],
			'reviewNote'     => $row['review_note'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_places_seeded_v4' ) ) {
			return;
		}
		$table     = PGD_Local_DB::places_table();
		$json_file = PGD_LOCAL_DIR . 'assets/data/phu-giao-places.json';
		if ( file_exists( $json_file ) ) {
			$items = json_decode( (string) file_get_contents( $json_file ), true );
			if ( is_array( $items ) && ! empty( $items ) ) {
				$valid_biz_slugs = array();
				foreach ( $items as $it ) {
					if ( 'business' === ( $it['category'] ?? '' ) ) {
						$s = sanitize_title( $it['slug'] ?? ( $it['title'] ?? '' ) );
						if ( '' !== $s ) {
							$valid_biz_slugs[] = $s;
						}
					}
				}
				if ( ! empty( $valid_biz_slugs ) ) {
					$placeholders = implode( ',', array_fill( 0, count( $valid_biz_slugs ), '%s' ) );
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE category = 'business' AND slug NOT IN ({$placeholders})", $valid_biz_slugs ) );
				}

				$existing_slugs = $wpdb->get_col( "SELECT slug FROM {$table}" );
				$existing_map   = is_array( $existing_slugs ) ? array_flip( $existing_slugs ) : array();
				foreach ( $items as $item ) {
					$slug = sanitize_title( $item['slug'] ?? ( $item['title'] ?? '' ) );
					if ( '' === $slug || isset( $existing_map[ $slug ] ) ) {
						continue;
					}
					self::create( $item );
					$existing_map[ $slug ] = true;
				}
				update_option( 'pgd_places_seeded_v4', 1 );
				update_option( 'pgd_places_seeded_v3', 1 );
				update_option( 'pgd_places_seeded', 1 );
				return;
			}
		}

		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_places_seeded_v4', 1 );
			return;
		}
		$defaults = array(
			array( 'slug' => 'thpt-phuoc-vinh', 'title' => 'Trường THPT Phước Vĩnh', 'category' => 'school', 'badgeText' => 'Chuẩn Quốc Gia Mức Độ II', 'address' => 'Đường Trần Quang Diệu, Ấp 5, Xã Phú Giáo', 'hamletId' => 'ap-5', 'hamletName' => 'Ấp 5', 'lng' => 106.793477, 'lat' => 11.287678, 'heroImage' => '/images/schools/cong-truong.jpg', 'openHours' => '07:00 - 17:30', 'phone' => '0274 367 2235', 'isFeatured' => true ),
			array( 'slug' => 'ubnd-xa-phu-giao', 'title' => 'UBND Xã Phú Giáo', 'category' => 'admin', 'badgeText' => 'Cơ quan hành chính', 'address' => 'Trung tâm hành chính, Ấp 5, Xã Phú Giáo', 'hamletId' => 'ap-5', 'hamletName' => 'Ấp 5', 'lng' => 106.794756, 'lat' => 11.296818, 'heroImage' => '/images/destinations/dinh-tinh-truong-phuoc-thanh.jpg', 'openHours' => '07:30 - 17:00', 'isFeatured' => true ),
			array( 'slug' => 'trung-tam-y-te-phu-giao', 'title' => 'Trung tâm Y tế Phú Giáo', 'category' => 'medical', 'badgeText' => 'Cơ sở y tế tuyến khu vực', 'address' => 'Ấp 5, Xã Phú Giáo', 'hamletId' => 'ap-5', 'hamletName' => 'Ấp 5', 'lng' => 106.798120, 'lat' => 11.291450, 'heroImage' => '/images/hero-phu-giao-nature.jpg', 'openHours' => '24/7', 'isFeatured' => true ),
			array( 'slug' => 'thien-vien-truc-lam-thanh-nguyen', 'title' => 'Thiền viện Trúc Lâm Thanh Nguyên', 'category' => 'culture', 'badgeText' => 'Danh thắng Phật giáo', 'address' => 'Ấp Tam Lập, Xã Phú Giáo', 'hamletId' => 'ap-tam-lap', 'hamletName' => 'Ấp Tam Lập', 'lng' => 106.835000, 'lat' => 11.315000, 'heroImage' => '/images/destinations/thien-vien-truc-lam-thanh-nguyen.jpg', 'openHours' => '05:30 - 19:30', 'isFeatured' => true ),
			array( 'slug' => 'kdl-suoi-rac', 'title' => 'KDL Sinh thái Suối Rạc (Tà Lách)', 'category' => 'nature', 'badgeText' => 'Du lịch sinh thái tự nhiên', 'address' => 'Ấp Tân Thịnh, Xã Phú Giáo', 'hamletId' => 'ap-tan-thinh', 'hamletName' => 'Ấp Tân Thịnh', 'lng' => 106.842000, 'lat' => 11.328000, 'heroImage' => '/images/destinations/suoi-rat-phu-giao.jpg', 'openHours' => 'Mở cửa cả ngày', 'isFeatured' => true ),
		);
		foreach ( $defaults as $item ) {
			self::create( $item );
		}
		update_option( 'pgd_places_seeded_v2', 1 );
		update_option( 'pgd_places_seeded', 1 );
	}

	public static function sync_school_medical_v1() {
		global $wpdb;
		if ( get_option( 'pgd_places_school_medical_v6' ) ) {
			return;
		}
		$json_file = PGD_LOCAL_DIR . 'assets/data/phu-giao-places.json';
		if ( ! file_exists( $json_file ) ) {
			return;
		}
		$items = json_decode( (string) file_get_contents( $json_file ), true );
		if ( ! is_array( $items ) || empty( $items ) ) {
			return;
		}
		$table = PGD_Local_DB::places_table();
		$wpdb->query( "DELETE FROM {$table} WHERE category IN ('school', 'medical')" );
		foreach ( $items as $item ) {
			$cat = $item['category'] ?? '';
			if ( 'school' === $cat || 'medical' === $cat ) {
				self::create( $item );
			}
		}
		update_option( 'pgd_places_school_medical_v6', 1 );
	}
}

/* ── UC 8: Quản lý Ban lãnh đạo xã ── */
class PGD_Leader_Repo {

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Local_DB::leaders_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['only_active'] ) ) {
			$where[] = 'is_active = 1';
		}
		if ( ! empty( $args['group'] ) && 'all' !== $args['group'] ) {
			$where[]  = 'leader_group = %s';
			$params[] = sanitize_key( $args['group'] );
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY sort_order ASC, id ASC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Local_DB::leaders_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$table = PGD_Local_DB::leaders_table();
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		if ( empty( $clean['sort_order'] ) ) {
			$clean['sort_order'] = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" ) + 1;
		}
		$clean['slug'] = self::unique_slug( $clean['slug'] ?: $clean['name'] );

		$ok = $wpdb->insert( $table, $clean );
		if ( false === $ok ) {
			return new WP_Error( 'pgd_db_error', 'Không thể thêm cán bộ lãnh đạo: ' . $wpdb->last_error, array( 'status' => 500 ) );
		}
		return self::get_by_id( $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$table = PGD_Local_DB::leaders_table();
		$cur   = self::get_by_id( $id );
		if ( ! $cur ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy cán bộ lãnh đạo.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data, $cur );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$wpdb->update( $table, $clean, array( 'id' => absint( $id ) ) );
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$table = PGD_Local_DB::leaders_table();
		return (bool) $wpdb->delete( $table, array( 'id' => absint( $id ) ), array( '%d' ) );
	}

	private static function sanitize( array $d, $existing = null ) {
		$name = sanitize_text_field( $d['name'] ?? ( $existing['name'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid', 'Họ và tên cán bộ không được để trống.', array( 'status' => 400 ) );
		}

		$allowed_groups = array( 'dang', 'hdnd', 'ubnd', 'mttq', 'su_nghiep', 'llvt' );
		$group          = sanitize_key( $d['group'] ?? ( $existing['group'] ?? 'ubnd' ) );
		if ( ! in_array( $group, $allowed_groups, true ) ) {
			$group = 'ubnd';
		}

		$allowed_tiers = array( 'tier1', 'tier2', 'tier3', 'tier4' );
		$tier          = sanitize_key( $d['tier'] ?? ( $existing['tier'] ?? 'tier3' ) );
		if ( ! in_array( $tier, $allowed_tiers, true ) ) {
			$tier = 'tier3';
		}

		$duties = $d['duties'] ?? ( $existing['duties'] ?? array() );
		if ( is_string( $duties ) ) {
			$duties = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $duties ) ) ) );
		} elseif ( ! is_array( $duties ) ) {
			$duties = array();
		} else {
			$duties = array_values( array_filter( array_map( 'sanitize_text_field', $duties ) ) );
		}

		$section = sanitize_key( $d['displaySection'] ?? ( $existing['displaySection'] ?? self::infer_section( $group, (int) ( $d['sortOrder'] ?? ( $existing['sortOrder'] ?? 99 ) ) ) ) );

		return array(
			'slug'            => sanitize_title( $d['slug'] ?? ( $existing['slug'] ?? $name ) ),
			'name'            => $name,
			'sort_order'      => (int) ( $d['sortOrder'] ?? ( $existing['sortOrder'] ?? 0 ) ),
			'gender'          => sanitize_text_field( $d['gender'] ?? ( $existing['gender'] ?? 'Nam' ) ),
			'primary_role'    => sanitize_text_field( $d['primaryRole'] ?? ( $existing['primaryRole'] ?? '' ) ),
			'party_role'      => sanitize_text_field( $d['partyRole'] ?? ( $existing['partyRole'] ?? '' ) ),
			'tier'            => $tier,
			'tier_label'      => sanitize_text_field( $d['tierLabel'] ?? ( $existing['tierLabel'] ?? '' ) ),
			'department'      => sanitize_text_field( $d['department'] ?? ( $existing['department'] ?? '' ) ),
			'leader_group'    => $group,
			'display_section' => $section,
			'phone'           => sanitize_text_field( $d['phone'] ?? ( $existing['phone'] ?? '' ) ),
			'email'           => sanitize_email( $d['email'] ?? ( $existing['email'] ?? '' ) ),
			'room'            => sanitize_text_field( $d['room'] ?? ( $existing['room'] ?? '' ) ),
			'avatar'          => esc_url_raw( $d['avatar'] ?? ( $existing['avatar'] ?? '' ) ),
			'bio'             => sanitize_textarea_field( $d['bio'] ?? ( $existing['bio'] ?? '' ) ),
			'duties_json'     => wp_json_encode( $duties, JSON_UNESCAPED_UNICODE ),
			'is_active'       => isset( $d['isActive'] ) ? ( $d['isActive'] ? 1 : 0 ) : ( isset( $existing['isActive'] ) ? ( $existing['isActive'] ? 1 : 0 ) : 1 ),
		);
	}

	private static function infer_section( $group, $sort_order ) {
		if ( 'dang' === $group ) {
			if ( 1 === $sort_order ) {
				return 'hero';
			}
			if ( 2 === $sort_order ) {
				return 'thuong_truc';
			}
			return 'co_quan_giup_viec';
		}
		if ( 'mttq' === $group ) {
			return 6 === $sort_order ? 'hero' : 'pho_chu_tich';
		}
		if ( 3 === $sort_order ) {
			return 'hero';
		}
		if ( in_array( $sort_order, array( 8, 9 ), true ) ) {
			return 'thuong_truc';
		}
		if ( in_array( $sort_order, array( 10, 11, 13, 27, 28, 37 ), true ) ) {
			return 'llvt_van_phong';
		}
		return 'don_vi_truc_thuoc';
	}

	private static function unique_slug( $base ) {
		global $wpdb;
		$table = PGD_Local_DB::leaders_table();
		$slug  = sanitize_title( $base ) ?: 'can-bo-' . wp_rand( 100, 999 );
		$try   = $slug;
		$i     = 2;
		while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $try ) ) ) {
			$try = $slug . '-' . $i;
			++$i;
		}
		return $try;
	}

	private static function format_row( array $row ) {
		$duties = json_decode( (string) ( $row['duties_json'] ?? '[]' ), true );
		return array(
			'dbId'           => (int) $row['id'],
			'id'             => $row['slug'],
			'slug'           => $row['slug'],
			'name'           => $row['name'],
			'sortOrder'      => (int) $row['sort_order'],
			'gender'         => $row['gender'],
			'primaryRole'    => $row['primary_role'],
			'partyRole'      => $row['party_role'],
			'tier'           => $row['tier'],
			'tierLabel'      => $row['tier_label'],
			'department'     => $row['department'],
			'group'          => $row['leader_group'],
			'displaySection' => $row['display_section'],
			'phone'          => $row['phone'],
			'email'          => $row['email'],
			'room'           => $row['room'],
			'avatar'         => $row['avatar'],
			'bio'            => (string) ( $row['bio'] ?? '' ),
			'duties'         => is_array( $duties ) ? $duties : array(),
			'isActive'       => (bool) $row['is_active'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_leaders_seeded_v1' ) ) {
			return;
		}
		$table = PGD_Local_DB::leaders_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_leaders_seeded_v1', 1 );
			return;
		}

		$seed_file = PGD_LOCAL_DIR . 'assets/data/phu-giao-leaders.json';
		if ( ! file_exists( $seed_file ) ) {
			return;
		}
		$items = json_decode( (string) file_get_contents( $seed_file ), true );
		if ( ! is_array( $items ) || empty( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {
			$group      = $item['group'] ?? 'ubnd';
			$sort_order = (int) ( $item['sortOrder'] ?? 0 );
			$item['slug']           = $item['id'] ?? '';
			$item['displaySection'] = self::infer_section( $group, $sort_order );
			$item['isActive']       = true;
			self::create( $item );
		}
		update_option( 'pgd_leaders_seeded_v1', 1 );
	}
}
