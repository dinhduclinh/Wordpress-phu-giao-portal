<?php
/**
 * Repositories for Group 3: Quản trị doanh nghiệp và dự án.
 */

defined( 'ABSPATH' ) || exit;

/* ── UC 2: Quản lý ngành nghề ── */
class PGD_Industry_Repo {

	public static function get_all( $only_active = false ) {
		global $wpdb;
		$table = PGD_Biz_DB::industries_table();
		$where = $only_active ? 'WHERE is_active = 1' : '';
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY sort_order ASC, id ASC", ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::industries_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$table = PGD_Biz_DB::industries_table();
		$name  = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_industry', 'Tên ngành nghề không được để trống.', array( 'status' => 400 ) );
		}
		$slug = sanitize_title( $data['slug'] ?? $name );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) ) ) {
			$slug .= '-' . wp_rand( 100, 999 );
		}
		$sort_order = absint( $data['sortOrder'] ?? 0 );
		if ( ! $sort_order ) {
			$sort_order = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" ) + 1;
		}
		$wpdb->insert(
			$table,
			array(
				'slug'        => $slug,
				'name'        => $name,
				'description' => sanitize_text_field( $data['description'] ?? '' ),
				'color'       => sanitize_hex_color( $data['color'] ?? '#059669' ) ?: '#059669',
				'sort_order'  => $sort_order,
				'is_active'   => filter_var( $data['isActive'] ?? true, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			)
		);
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy ngành nghề.', array( 'status' => 404 ) );
		}
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_industry', 'Tên ngành nghề không được để trống.', array( 'status' => 400 ) );
		}
		$wpdb->update(
			PGD_Biz_DB::industries_table(),
			array(
				'name'        => $name,
				'description' => sanitize_text_field( $data['description'] ?? '' ),
				'color'       => sanitize_hex_color( $data['color'] ?? '#059669' ) ?: '#059669',
				'is_active'   => filter_var( $data['isActive'] ?? true, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			),
			array( 'id' => $id )
		);
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( PGD_Biz_DB::industries_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		return true;
	}

	private static function format_row( array $row ) {
		return array(
			'id'          => (int) $row['id'],
			'slug'        => $row['slug'],
			'name'        => $row['name'],
			'description' => $row['description'],
			'color'       => $row['color'],
			'sortOrder'   => (int) $row['sort_order'],
			'isActive'    => (bool) $row['is_active'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_industries_seeded' ) ) {
			return;
		}
		$table = PGD_Biz_DB::industries_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_industries_seeded', 1 );
			return;
		}
		$defaults = array(
			array( 'slug' => 'nong-nghiep-cong-nghe-cao', 'name' => 'Nông nghiệp công nghệ cao', 'color' => '#16a34a', 'description' => 'Trồng trọt hữu cơ, nhà màng, xuất khẩu' ),
			array( 'slug' => 'cong-nghiep-che-bien', 'name' => 'Công nghiệp & Chế biến', 'color' => '#475569', 'description' => 'Cụm công nghiệp, chế biến mủ cao su, sản xuất' ),
			array( 'slug' => 'thuong-mai-dich-vu', 'name' => 'Thương mại & Dịch vụ', 'color' => '#0284c7', 'description' => 'Bán lẻ, tài chính ngân hàng, dịch vụ' ),
			array( 'slug' => 'am-thuc-nha-hang', 'name' => 'Ẩm thực & Nhà hàng', 'color' => '#f97316', 'description' => 'Quán ăn, nhà hàng, đặc sản địa phương' ),
			array( 'slug' => 'y-te-nha-thuoc', 'name' => 'Y tế & Nhà thuốc', 'color' => '#dc2626', 'description' => 'Phòng khám, nhà thuốc, chăm sóc sức khỏe' ),
		);
		foreach ( $defaults as $idx => $item ) {
			$item['sortOrder'] = $idx + 1;
			self::create( $item );
		}
		update_option( 'pgd_industries_seeded', 1 );
	}
}

/* ── UC 1 & 3: Quản lý doanh nghiệp & Vị trí doanh nghiệp ── */
class PGD_Business_Repo {

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Biz_DB::businesses_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['industry_id'] ) ) {
			$where[]  = 'industry_id = %d';
			$params[] = absint( $args['industry_id'] );
		}
		if ( ! empty( $args['only_active'] ) ) {
			$where[] = "status = 'active'";
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(name LIKE %s OR owner_name LIKE %s OR address LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::businesses_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$table = PGD_Biz_DB::businesses_table();
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $clean['slug'] ) ) ) {
			$clean['slug'] .= '-' . wp_rand( 100, 999 );
		}
		$wpdb->insert( $table, $clean );
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy doanh nghiệp.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		unset( $clean['slug'] );
		$wpdb->update( PGD_Biz_DB::businesses_table(), $clean, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function update_location( $id, $lng, $lat, $address = null ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy doanh nghiệp.', array( 'status' => 404 ) );
		}
		$update = array(
			'lng' => (float) $lng,
			'lat' => (float) $lat,
		);
		if ( null !== $address ) {
			$update['address'] = sanitize_text_field( $address );
		}
		$wpdb->update( PGD_Biz_DB::businesses_table(), $update, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( PGD_Biz_DB::businesses_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		return true;
	}

	private static function sanitize( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_biz', 'Tên doanh nghiệp không được để trống.', array( 'status' => 400 ) );
		}
		$industry_id   = absint( $data['industryId'] ?? 0 );
		$industry_name = sanitize_text_field( $data['industryName'] ?? '' );
		if ( $industry_id > 0 && '' === $industry_name ) {
			$ind = PGD_Industry_Repo::get_by_id( $industry_id );
			if ( $ind ) {
				$industry_name = $ind['name'];
			}
		}
		$status = sanitize_key( $data['status'] ?? 'active' );
		if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			$status = 'active';
		}

		return array(
			'slug'          => sanitize_title( $data['slug'] ?? $name ),
			'name'          => $name,
			'industry_id'   => $industry_id,
			'industry_name' => $industry_name,
			'owner_name'    => sanitize_text_field( $data['ownerName'] ?? '' ),
			'tax_code'      => sanitize_text_field( $data['taxCode'] ?? '' ),
			'phone'         => sanitize_text_field( $data['phone'] ?? '' ),
			'email'         => sanitize_email( $data['email'] ?? '' ),
			'website'       => esc_url_raw( $data['website'] ?? '' ),
			'address'       => sanitize_text_field( $data['address'] ?? '' ),
			'hamlet_name'   => sanitize_text_field( $data['hamletName'] ?? '' ),
			'lng'           => (float) ( $data['lng'] ?? $data['coords'][0] ?? 106.793477 ),
			'lat'           => (float) ( $data['lat'] ?? $data['coords'][1] ?? 11.287678 ),
			'hero_image'    => esc_url_raw( $data['heroImage'] ?? '' ),
			'description'   => sanitize_textarea_field( $data['description'] ?? '' ),
			'status'        => $status,
		);
	}

	private static function format_row( array $row ) {
		return array(
			'id'           => (int) $row['id'],
			'slug'         => $row['slug'],
			'name'         => $row['name'],
			'industryId'   => (int) $row['industry_id'],
			'industryName' => $row['industry_name'],
			'ownerName'    => $row['owner_name'],
			'taxCode'      => $row['tax_code'],
			'phone'        => $row['phone'],
			'email'        => $row['email'],
			'website'      => $row['website'],
			'address'      => $row['address'],
			'hamletName'   => $row['hamlet_name'],
			'coords'       => array( (float) $row['lng'], (float) $row['lat'] ),
			'lng'          => (float) $row['lng'],
			'lat'          => (float) $row['lat'],
			'heroImage'    => $row['hero_image'],
			'description'  => (string) ( $row['description'] ?? '' ),
			'status'       => $row['status'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_businesses_seeded' ) ) {
			return;
		}
		$table = PGD_Biz_DB::businesses_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_businesses_seeded', 1 );
			return;
		}
		$defaults = array(
			array( 'slug' => 'unifarm-phu-giao', 'name' => 'Khu Nông Nghiệp Công Nghệ Cao Unifarm', 'industryName' => 'Nông nghiệp công nghệ cao', 'address' => 'Vùng chuyên canh liên ấp Tây Bắc, Xã Phú Giáo', 'hamletName' => 'Ấp Bình An', 'lng' => 106.823554, 'lat' => 11.355042, 'description' => 'Mô hình nông nghiệp 4.0 xuất khẩu chuối, dưa lưới chuẩn quốc tế.' ),
			array( 'slug' => 'cao-su-phuoc-hoa', 'name' => 'Công Ty Cổ Phần Cao Su Phước Hòa', 'industryName' => 'Công nghiệp & Chế biến', 'address' => 'Ấp 1, Xã Phú Giáo', 'hamletName' => 'Ấp 1', 'lng' => 106.786000, 'lat' => 11.293900, 'description' => 'Doanh nghiệp chế biến mủ cao su truyền thống hàng đầu khu vực.' ),
			array( 'slug' => 'agribank-phu-giao', 'name' => 'Agribank Chi Nhánh Xã Phú Giáo', 'industryName' => 'Thương mại & Dịch vụ', 'address' => 'Số 01 Đường Độc Lập, Ấp 2, Xã Phú Giáo', 'hamletName' => 'Ấp 2', 'lng' => 106.802000, 'lat' => 11.294000, 'description' => 'Ngân hàng nông nghiệp và phát triển nông thôn phục vụ người dân địa phương.' ),
		);
		foreach ( $defaults as $item ) {
			self::create( $item );
		}
		update_option( 'pgd_businesses_seeded', 1 );
	}
}

/* ── UC 4 & 5: Quản lý công trình, dự án & Cập nhật tiến độ ── */
class PGD_Project_Repo {

	const STATUS_LABELS = array(
		'planning'    => 'Chuẩn bị đầu tư',
		'in_progress' => 'Đang thi công',
		'completed'   => 'Hoàn thành',
		'paused'      => 'Tạm dừng',
	);

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Biz_DB::projects_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::projects_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$table = PGD_Biz_DB::projects_table();
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $clean['slug'] ) ) ) {
			$clean['slug'] .= '-' . wp_rand( 100, 999 );
		}
		$wpdb->insert( $table, $clean );
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy công trình/dự án.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		unset( $clean['slug'] );
		if ( ! array_key_exists( 'milestones', $data ) ) {
			unset( $clean['milestones_json'] );
		}
		if ( ! array_key_exists( 'images', $data ) ) {
			unset( $clean['images_json'] );
		}
		$wpdb->update( PGD_Biz_DB::projects_table(), $clean, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function update_progress( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy công trình/dự án.', array( 'status' => 404 ) );
		}
		$status = sanitize_key( $data['status'] ?? 'in_progress' );
		if ( ! isset( self::STATUS_LABELS[ $status ] ) ) {
			$status = 'in_progress';
		}
		$percent = max( 0, min( 100, (int) ( $data['progressPercent'] ?? 0 ) ) );

		$milestones = array();
		if ( is_array( $data['milestones'] ?? null ) ) {
			foreach ( $data['milestones'] as $m ) {
				if ( ! is_array( $m ) ) {
					continue;
				}
				$title = sanitize_text_field( $m['title'] ?? '' );
				if ( '' !== $title ) {
					$milestones[] = array(
						'title'  => $title,
						'date'   => sanitize_text_field( $m['date'] ?? '' ),
						'status' => sanitize_text_field( $m['status'] ?? 'Hoàn thành' ),
					);
				}
			}
		}

		$images = array();
		if ( is_array( $data['images'] ?? null ) ) {
			foreach ( $data['images'] as $img ) {
				$url = esc_url_raw( (string) $img );
				if ( '' !== $url ) {
					$images[] = $url;
				}
			}
		}

		$wpdb->update(
			PGD_Biz_DB::projects_table(),
			array(
				'status'           => $status,
				'progress_percent' => $percent,
				'milestones_json'  => wp_json_encode( $milestones, JSON_UNESCAPED_UNICODE ),
				'images_json'      => wp_json_encode( $images ),
			),
			array( 'id' => $id )
		);
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( PGD_Biz_DB::projects_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		return true;
	}

	private static function sanitize( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_project', 'Tên công trình/dự án không được để trống.', array( 'status' => 400 ) );
		}
		$status = sanitize_key( $data['status'] ?? 'in_progress' );
		if ( ! isset( self::STATUS_LABELS[ $status ] ) ) {
			$status = 'in_progress';
		}

		return array(
			'slug'             => sanitize_title( $data['slug'] ?? $name ),
			'name'             => $name,
			'project_type'     => sanitize_text_field( $data['projectType'] ?? 'Hạ tầng giao thông' ),
			'investor'         => sanitize_text_field( $data['investor'] ?? '' ),
			'contractor'       => sanitize_text_field( $data['contractor'] ?? '' ),
			'location'         => sanitize_text_field( $data['location'] ?? '' ),
			'lng'              => (float) ( $data['lng'] ?? $data['coords'][0] ?? 106.793477 ),
			'lat'              => (float) ( $data['lat'] ?? $data['coords'][1] ?? 11.287678 ),
			'budget'           => sanitize_text_field( $data['budget'] ?? '' ),
			'start_date'       => sanitize_text_field( $data['startDate'] ?? '' ),
			'end_date'         => sanitize_text_field( $data['endDate'] ?? '' ),
			'progress_percent' => max( 0, min( 100, (int) ( $data['progressPercent'] ?? 0 ) ) ),
			'status'           => $status,
			'description'      => sanitize_textarea_field( $data['description'] ?? '' ),
			'milestones_json'  => wp_json_encode( is_array( $data['milestones'] ?? null ) ? $data['milestones'] : array(), JSON_UNESCAPED_UNICODE ),
			'images_json'      => wp_json_encode( is_array( $data['images'] ?? null ) ? $data['images'] : array() ),
		);
	}

	private static function format_row( array $row ) {
		$status = $row['status'];
		return array(
			'id'              => (int) $row['id'],
			'slug'            => $row['slug'],
			'name'            => $row['name'],
			'projectType'     => $row['project_type'],
			'investor'        => $row['investor'],
			'contractor'      => $row['contractor'],
			'location'        => $row['location'],
			'coords'          => array( (float) $row['lng'], (float) $row['lat'] ),
			'lng'             => (float) $row['lng'],
			'lat'             => (float) $row['lat'],
			'budget'          => $row['budget'],
			'startDate'       => $row['start_date'],
			'endDate'         => $row['end_date'],
			'progressPercent' => (int) $row['progress_percent'],
			'status'          => $status,
			'statusLabel'     => self::STATUS_LABELS[ $status ] ?? $status,
			'description'     => (string) ( $row['description'] ?? '' ),
			'milestones'      => json_decode( (string) ( $row['milestones_json'] ?? '[]' ), true ) ?: array(),
			'images'          => json_decode( (string) ( $row['images_json'] ?? '[]' ), true ) ?: array(),
			'updatedAt'       => $row['updated_at'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_projects_seeded' ) ) {
			return;
		}
		$table = PGD_Biz_DB::projects_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_projects_seeded', 1 );
			return;
		}
		self::create(
			array(
				'slug'            => 'cum-cong-nghiep-tam-lap',
				'name'            => 'Cụm Công nghiệp Tam Lập 1 & 2',
				'projectType'     => 'Hạ tầng công nghiệp',
				'investor'        => 'UBND Xã Phú Giáo & Đối tác hạ tầng',
				'contractor'      => 'Công ty Xây dựng Hạ tầng Miền Đông',
				'location'        => 'Ấp Tam Lập, Xã Phú Giáo',
				'lng'             => 106.879000,
				'lat'             => 11.288000,
				'budget'          => '450 tỷ VNĐ',
				'startDate'       => '2025-03-01',
				'endDate'         => '2027-06-30',
				'progressPercent' => 65,
				'status'          => 'in_progress',
				'description'     => 'Xây dựng hạ tầng kỹ thuật đồng bộ thu hút doanh nghiệp chế biến nông sản và công nghiệp sạch.',
				'milestones'      => array(
					array( 'title' => 'Giải phóng mặt bằng & san lấp', 'date' => '2025-09-15', 'status' => 'Hoàn thành' ),
					array( 'title' => 'Thi công đường trục chính & điện nước', 'date' => '2026-08-30', 'status' => 'Đang thực hiện' ),
				),
			)
		);
		self::create(
			array(
				'slug'            => 'tuyen-duong-so-4-0-phuoc-vinh',
				'name'            => 'Tuyến đường 4.0 & Số hóa hộ kinh doanh',
				'projectType'     => 'Chuyển đổi số',
				'investor'        => 'UBND Xã Phú Giáo',
				'contractor'      => 'Trung tâm Chuyển đổi số Phú Giáo',
				'location'        => 'Trung tâm Ấp 5 - Ấp 2, Xã Phú Giáo',
				'lng'             => 106.798888,
				'lat'             => 11.304895,
				'budget'          => '12 tỷ VNĐ',
				'startDate'       => '2026-01-01',
				'endDate'         => '2026-12-31',
				'progressPercent' => 90,
				'status'          => 'in_progress',
				'description'     => 'Số hóa toàn bộ cơ sở kinh doanh, thanh toán không tiền mặt và bản đồ GIS tuyến đường trung tâm.',
				'milestones'      => array(
					array( 'title' => 'Khảo sát & gắn mã QR hộ kinh doanh', 'date' => '2026-05-20', 'status' => 'Hoàn thành' ),
				),
			)
		);
		update_option( 'pgd_projects_seeded', 1 );
	}
}
