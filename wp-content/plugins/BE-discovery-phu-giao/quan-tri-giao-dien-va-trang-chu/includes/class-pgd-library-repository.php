<?php
/**
 * Repository for UC II.1.7 (Quản lý thư viện) & UC I.1.8 (Hình ảnh địa phương).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Library_Repository {

	const OPTION_SEEDED = 'pgd_library_seeded_v1';

	const MEDIA_TYPES = array(
		'image'    => 'Hình ảnh',
		'video'    => 'Video',
		'document' => 'Tài liệu / Tệp đính kèm',
	);

	const CATEGORIES = array(
		'landscape' => 'Cảnh quan & Thiên nhiên',
		'culture'   => 'Văn hóa & Lễ hội',
		'life'      => 'Đời sống nhân dân',
		'heritage'  => 'Di tích & Lịch sử',
		'document'  => 'Tài liệu & Ấn phẩm',
	);

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table = PGD_DB::library_table();

		$where  = array( '1=1' );
		$params = array();

		if ( empty( $args['include_inactive'] ) ) {
			$where[] = 'is_active = 1';
		}

		if ( ! empty( $args['media_type'] ) && 'all' !== $args['media_type'] ) {
			$where[]  = 'media_type = %s';
			$params[] = sanitize_key( $args['media_type'] );
		}

		if ( ! empty( $args['category'] ) && 'all' !== $args['category'] ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_key( $args['category'] );
		}

		if ( ! empty( $args['area'] ) ) {
			$where[]  = 'area_name = %s';
			$params[] = sanitize_text_field( $args['area'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(title LIKE %s OR description LIKE %s OR location_name LIKE %s OR area_name LIKE %s OR author_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY sort_order ASC, id DESC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return array_map( array( __CLASS__, 'format_row' ), is_array( $rows ) ? $rows : array() );
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_DB::library_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$clean['created_at'] = current_time( 'mysql' );
		$clean['updated_at'] = current_time( 'mysql' );

		$wpdb->insert( PGD_DB::library_table(), $clean );
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy mục thư viện.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$clean['updated_at'] = current_time( 'mysql' );

		$wpdb->update( PGD_DB::library_table(), $clean, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy mục thư viện.', array( 'status' => 404 ) );
		}
		$wpdb->delete( PGD_DB::library_table(), array( 'id' => $id ), array( '%d' ) );
		return true;
	}

	public static function toggle( $id, $is_active ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy mục thư viện.', array( 'status' => 404 ) );
		}
		$wpdb->update(
			PGD_DB::library_table(),
			array(
				'is_active'  => $is_active ? 1 : 0,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $id )
		);
		return self::get_by_id( $id );
	}

	private static function sanitize( array $data ) {
		$title = sanitize_text_field( (string) ( $data['title'] ?? '' ) );
		if ( '' === trim( $title ) ) {
			return new WP_Error( 'pgd_invalid_library', 'Tiêu đề tư liệu không được để trống.', array( 'status' => 400 ) );
		}

		$media_type = sanitize_key( (string) ( $data['mediaType'] ?? $data['media_type'] ?? 'image' ) );
		if ( ! array_key_exists( $media_type, self::MEDIA_TYPES ) ) {
			$media_type = 'image';
		}

		$category = sanitize_key( (string) ( $data['category'] ?? 'landscape' ) );
		if ( ! array_key_exists( $category, self::CATEGORIES ) ) {
			$category = 'landscape';
		}

		$file_url = esc_url_raw( trim( (string) ( $data['fileUrl'] ?? $data['file_url'] ?? '' ) ) );
		if ( '' === $file_url && ! empty( $data['fileUrl'] ) && 0 === strpos( trim( (string) $data['fileUrl'] ), '/' ) ) {
			$file_url = sanitize_text_field( trim( (string) $data['fileUrl'] ) );
		}

		$thumb_url = esc_url_raw( trim( (string) ( $data['thumbnailUrl'] ?? $data['thumbnail_url'] ?? '' ) ) );
		if ( '' === $thumb_url && ! empty( $data['thumbnailUrl'] ) && 0 === strpos( trim( (string) $data['thumbnailUrl'] ), '/' ) ) {
			$thumb_url = sanitize_text_field( trim( (string) $data['thumbnailUrl'] ) );
		}
		if ( '' === $thumb_url && 'image' === $media_type ) {
			$thumb_url = $file_url;
		}

		return array(
			'media_type'     => $media_type,
			'category'       => $category,
			'title'          => $title,
			'description'    => sanitize_textarea_field( (string) ( $data['description'] ?? '' ) ),
			'file_url'       => $file_url,
			'thumbnail_url'  => $thumb_url,
			'attachment_url' => esc_url_raw( trim( (string) ( $data['attachmentUrl'] ?? $data['attachment_url'] ?? '' ) ) ),
			'location_name'  => sanitize_text_field( (string) ( $data['locationName'] ?? $data['location_name'] ?? '' ) ),
			'area_name'      => sanitize_text_field( (string) ( $data['areaName'] ?? $data['area_name'] ?? '' ) ),
			'author_name'    => sanitize_text_field( (string) ( $data['authorName'] ?? $data['author_name'] ?? 'UBND Xã Phú Giáo' ) ),
			'captured_date'  => sanitize_text_field( (string) ( $data['capturedDate'] ?? $data['captured_date'] ?? current_time( 'Y-m-d' ) ) ),
			'sort_order'     => isset( $data['sortOrder'] ) ? intval( $data['sortOrder'] ) : 0,
			'is_active'      => isset( $data['isActive'] ) ? ( $data['isActive'] ? 1 : 0 ) : 1,
		);
	}

	public static function format_row( array $row ) {
		$mt  = (string) ( $row['media_type'] ?? 'image' );
		$cat = (string) ( $row['category'] ?? 'landscape' );

		return array(
			'id'             => (int) $row['id'],
			'mediaType'      => $mt,
			'mediaTypeLabel' => self::MEDIA_TYPES[ $mt ] ?? 'Hình ảnh',
			'category'       => $cat,
			'categoryLabel'  => self::CATEGORIES[ $cat ] ?? 'Cảnh quan & Thiên nhiên',
			'title'          => (string) $row['title'],
			'description'    => (string) ( $row['description'] ?? '' ),
			'fileUrl'        => (string) ( $row['file_url'] ?? '' ),
			'thumbnailUrl'   => (string) ( $row['thumbnail_url'] ?? '' ),
			'attachmentUrl'  => (string) ( $row['attachment_url'] ?? '' ),
			'locationName'   => (string) ( $row['location_name'] ?? '' ),
			'areaName'       => (string) ( $row['area_name'] ?? '' ),
			'authorName'     => (string) ( $row['author_name'] ?? '' ),
			'capturedDate'   => (string) ( $row['captured_date'] ?? '' ),
			'sortOrder'      => (int) ( $row['sort_order'] ?? 0 ),
			'isActive'       => ! empty( $row['is_active'] ),
			'createdAt'      => (string) ( $row['created_at'] ?? '' ),
			'updatedAt'      => (string) ( $row['updated_at'] ?? '' ),
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( self::OPTION_SEEDED ) ) {
			return;
		}
		$table = PGD_DB::library_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( self::OPTION_SEEDED, 1 );
			return;
		}

		$defaults = array(
			array(
				'mediaType'    => 'image',
				'category'     => 'heritage',
				'title'        => 'Toàn cảnh Tượng đài Chiến thắng Phước Thành',
				'description'  => 'Không gian quảng trường Tượng đài Chiến thắng Phước Thành khang trang, địa chỉ đỏ giáo dục truyền thống cách mạng cho thế hệ trẻ địa phương.',
				'fileUrl'      => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1400&q=85',
				'thumbnailUrl' => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=900&q=80',
				'locationName' => 'Quảng trường Trung tâm Xã Phú Giáo',
				'areaName'     => 'Ấp 2',
				'authorName'   => 'Trung tâm VH-TT Xã Phú Giáo',
				'capturedDate' => '2026-11-20',
				'sortOrder'    => 1,
			),
			array(
				'mediaType'    => 'image',
				'category'     => 'landscape',
				'title'        => 'Vẻ đẹp thiên nhiên Suối Rạc & Cánh rừng Tam Lập',
				'description'  => 'Dòng suối tự nhiên mát lành uốn lượn dưới tán rừng xanh mát tại khu vực Tam Lập, điểm đến sinh thái đặc trưng của Phú Giáo.',
				'fileUrl'      => '/images/destinations/suoi-rat-phu-giao.jpg',
				'thumbnailUrl' => '/images/destinations/suoi-rat-phu-giao.jpg',
				'locationName' => 'KDL Sinh thái Suối Rạc',
				'areaName'     => 'Ấp Tam Lập',
				'authorName'   => 'Ban Biên tập Cổng TTĐT',
				'capturedDate' => '2026-11-18',
				'sortOrder'    => 2,
			),
			array(
				'mediaType'    => 'image',
				'category'     => 'life',
				'title'        => 'Mô hình nông nghiệp công nghệ cao dưa lưới xã Phú Giáo',
				'description'  => 'Người dân áp dụng quy trình nhà màng tưới nhỏ giọt tự động, nâng cao giá trị nông sản OCOP và thu nhập bền vững.',
				'fileUrl'      => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1400&q=85',
				'thumbnailUrl' => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=80',
				'locationName' => 'Vùng sản xuất Nông nghiệp CNC',
				'areaName'     => 'Ấp Nước Vàng',
				'authorName'   => 'Hội Nông dân Xã Phú Giáo',
				'capturedDate' => '2026-11-15',
				'sortOrder'    => 3,
			),
			array(
				'mediaType'    => 'image',
				'category'     => 'culture',
				'title'        => 'Ngày hội Đại đoàn kết toàn dân tộc & Văn nghệ quần chúng',
				'description'  => 'Không khí rộn ràng, gắn kết cộng đồng của nhân dân các ấp trong các hoạt động văn hóa, văn nghệ và thể thao quần chúng.',
				'fileUrl'      => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=1400&q=85',
				'thumbnailUrl' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=900&q=80',
				'locationName' => 'Nhà văn hóa Xã Phú Giáo',
				'areaName'     => 'Ấp 1',
				'authorName'   => 'Đoàn Thanh niên Xã Phú Giáo',
				'capturedDate' => '2026-11-10',
				'sortOrder'    => 4,
			),
		);

		foreach ( $defaults as $item ) {
			self::create( $item );
		}
		update_option( self::OPTION_SEEDED, 1 );
	}
}
