<?php
/**
 * Repository for Banner CRUD, scheduling, sorting, and API formatting.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Banner_Repository {

	const ALLOWED_POSITIONS   = array( 'hero_home', 'market' );
	const ALLOWED_SLIDE_TYPES = array( 'overview', 'destination' );
	const ALLOWED_MEDIA_TYPES = array( 'image', 'video' );

	/**
	 * List banners with optional position and active/schedule filtering.
	 */
	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table = PGD_DB::banners_table();

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['position'] ) && 'all' !== $args['position'] ) {
			$where[]  = 'position = %s';
			$params[] = sanitize_key( $args['position'] );
		}

		if ( ! empty( $args['only_visible'] ) ) {
			$now      = current_time( 'mysql' );
			$where[]  = 'is_active = 1';
			$where[]  = '(start_at IS NULL OR start_at <= %s)';
			$params[] = $now;
			$where[]  = '(end_at IS NULL OR end_at >= %s)';
			$params[] = $now;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY sort_order ASC, id ASC';

		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( __CLASS__, 'format_for_api' ), $rows );
	}

	/**
	 * Fetch a single banner by ID.
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_DB::banners_table();
		$id    = absint( $id );
		if ( ! $id ) {
			return null;
		}

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);

		return $row ? self::format_for_api( $row ) : null;
	}

	/**
	 * Create a new banner record.
	 */
	public static function create( array $data ) {
		global $wpdb;
		$table = PGD_DB::banners_table();

		$prepared = self::sanitize_payload( $data );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}

		if ( empty( $data['sort_order'] ) && ! isset( $data['sortOrder'] ) ) {
			$max_order              = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" );
			$prepared['sort_order'] = $max_order + 1;
		}

		$inserted = $wpdb->insert( $table, $prepared );
		if ( false === $inserted ) {
			return new WP_Error( 'pgd_db_insert_error', __( 'Không thể tạo banner mới.', 'be-discovery-phu-giao' ), array( 'status' => 500 ) );
		}

		return self::get_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * Update an existing banner record.
	 */
	public static function update( $id, array $data ) {
		global $wpdb;
		$table = PGD_DB::banners_table();
		$id    = absint( $id );

		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy banner.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}

		$prepared = self::sanitize_payload( $data );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}

		if ( ! array_key_exists( 'stats', $data ) ) {
			unset( $prepared['stats_json'] );
		}

		$updated = $wpdb->update( $table, $prepared, array( 'id' => $id ) );
		if ( false === $updated ) {
			return new WP_Error( 'pgd_db_update_error', __( 'Không thể cập nhật banner.', 'be-discovery-phu-giao' ), array( 'status' => 500 ) );
		}

		return self::get_by_id( $id );
	}

	/**
	 * Delete a banner by ID.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$table = PGD_DB::banners_table();
		$id    = absint( $id );

		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy banner.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}

		$deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
		if ( false === $deleted ) {
			return new WP_Error( 'pgd_db_delete_error', __( 'Không thể xóa banner.', 'be-discovery-phu-giao' ), array( 'status' => 500 ) );
		}

		return true;
	}

	/**
	 * Update sort_order for an ordered list of banner IDs.
	 */
	public static function reorder( array $ordered_ids ) {
		global $wpdb;
		$table = PGD_DB::banners_table();

		$order = 1;
		foreach ( $ordered_ids as $raw_id ) {
			$id = absint( $raw_id );
			if ( $id > 0 ) {
				$wpdb->update(
					$table,
					array( 'sort_order' => $order ),
					array( 'id' => $id ),
					array( '%d' ),
					array( '%d' )
				);
				$order++;
			}
		}

		return self::get_all();
	}

	/**
	 * Toggle active state of a banner.
	 */
	public static function toggle_active( $id, $is_active ) {
		global $wpdb;
		$table = PGD_DB::banners_table();
		$id    = absint( $id );

		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy banner.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}

		$wpdb->update(
			$table,
			array( 'is_active' => $is_active ? 1 : 0 ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);

		return self::get_by_id( $id );
	}

	/**
	 * Sanitize and validate incoming create/update payload (supports both snake_case and camelCase).
	 */
	private static function sanitize_payload( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_name', __( 'Tên/tiêu đề banner không được để trống.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}

		$position = sanitize_key( $data['position'] ?? 'hero_home' );
		if ( ! in_array( $position, self::ALLOWED_POSITIONS, true ) ) {
			$position = 'hero_home';
		}

		$slide_type = sanitize_key( $data['slideType'] ?? $data['slide_type'] ?? $data['type'] ?? 'overview' );
		if ( ! in_array( $slide_type, self::ALLOWED_SLIDE_TYPES, true ) ) {
			$slide_type = 'overview';
		}

		$media_type = sanitize_key( $data['mediaType'] ?? $data['media_type'] ?? 'image' );
		if ( ! in_array( $media_type, self::ALLOWED_MEDIA_TYPES, true ) ) {
			$media_type = 'image';
		}

		$image_url = esc_url_raw( $data['image'] ?? $data['imageUrl'] ?? $data['image_url'] ?? '' );
		$video_url = esc_url_raw( $data['videoUrl'] ?? $data['video_url'] ?? '' );

		if ( 'image' === $media_type && '' === $image_url ) {
			return new WP_Error( 'pgd_missing_image', __( 'Vui lòng chọn ảnh cho banner.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}
		if ( 'video' === $media_type && '' === $video_url ) {
			return new WP_Error( 'pgd_missing_video', __( 'Vui lòng chọn hoặc nhập URL video cho banner.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}

		$start_at = self::normalize_datetime( $data['startAt'] ?? $data['start_at'] ?? null );
		$end_at   = self::normalize_datetime( $data['endAt'] ?? $data['end_at'] ?? null );

		if ( $start_at && $end_at && strtotime( $end_at ) < strtotime( $start_at ) ) {
			return new WP_Error( 'pgd_invalid_schedule', __( 'Thời gian kết thúc phải lớn hơn hoặc bằng thời gian bắt đầu.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}

		$stats_raw = $data['stats'] ?? array();
		$stats     = array();
		if ( is_array( $stats_raw ) ) {
			foreach ( $stats_raw as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$label = sanitize_text_field( $item['label'] ?? '' );
				$value = sanitize_text_field( $item['value'] ?? '' );
				if ( '' !== $label || '' !== $value ) {
					$stats[] = array(
						'label' => $label,
						'value' => $value,
					);
				}
			}
		}

		$highlights_raw = $data['highlights'] ?? array();
		$highlights     = array();
		if ( is_array( $highlights_raw ) ) {
			foreach ( $highlights_raw as $hl ) {
				$text = sanitize_text_field( (string) $hl );
				if ( '' !== $text ) {
					$highlights[] = $text;
				}
			}
		}

		$is_active_val = $data['isActive'] ?? $data['is_active'] ?? true;
		$is_active     = filter_var( $is_active_val, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0;

		return array(
			'position'        => $position,
			'slide_type'      => $slide_type,
			'name'            => $name,
			'timeline_label'  => sanitize_text_field( $data['timelineLabel'] ?? $data['timeline_label'] ?? '' ),
			'sub_name'        => sanitize_text_field( $data['subName'] ?? $data['sub_name'] ?? '' ),
			'slogan'          => sanitize_text_field( $data['slogan'] ?? '' ),
			'badge_text'      => sanitize_text_field( $data['badgeText'] ?? $data['badge_text'] ?? '' ),
			'description'     => sanitize_textarea_field( $data['description'] ?? '' ),
			'media_type'      => $media_type,
			'image_url'       => $image_url,
			'video_url'       => $video_url,
			'cta_text'        => sanitize_text_field( $data['ctaText'] ?? $data['cta_text'] ?? '' ),
			'cta_link'        => esc_url_raw( $data['ctaLink'] ?? $data['cta_link'] ?? '' ),
			'stats_json'      => wp_json_encode( $stats, JSON_UNESCAPED_UNICODE ),
			'highlights_json' => wp_json_encode( $highlights, JSON_UNESCAPED_UNICODE ),
			'sort_order'      => absint( $data['sortOrder'] ?? $data['sort_order'] ?? 0 ),
			'start_at'        => $start_at,
			'end_at'          => $end_at,
			'is_active'       => $is_active,
		);
	}

	/**
	 * Convert HTML5 datetime-local or ISO string to MySQL datetime or NULL.
	 */
	private static function normalize_datetime( $value ) {
		if ( empty( $value ) || ! is_string( $value ) ) {
			return null;
		}
		$value = trim( str_replace( 'T', ' ', $value ) );
		$ts    = strtotime( $value );
		if ( false === $ts ) {
			return null;
		}
		return gmdate( 'Y-m-d H:i:s', $ts );
	}

	/**
	 * Compute human-readable schedule status for Admin UI.
	 */
	private static function compute_schedule_status( array $row ) {
		if ( empty( $row['is_active'] ) ) {
			return 'inactive';
		}

		$now = current_time( 'timestamp' );
		if ( ! empty( $row['start_at'] ) && strtotime( $row['start_at'] ) > $now ) {
			return 'scheduled';
		}
		if ( ! empty( $row['end_at'] ) && strtotime( $row['end_at'] ) < $now ) {
			return 'expired';
		}
		return 'active';
	}

	/**
	 * Format DB row into FE-compatible HeroSlideItem + banner metadata.
	 */
	public static function format_for_api( array $row ) {
		$stats      = json_decode( (string) ( $row['stats_json'] ?? '[]' ), true );
		$highlights = json_decode( (string) ( $row['highlights_json'] ?? '[]' ), true );

		return array(
			'id'             => (int) $row['id'],
			'position'       => $row['position'],
			'type'           => $row['slide_type'],
			'name'           => $row['name'],
			'timelineLabel'  => $row['timeline_label'],
			'subName'        => $row['sub_name'],
			'slogan'         => $row['slogan'],
			'badgeText'      => $row['badge_text'],
			'description'    => (string) ( $row['description'] ?? '' ),
			'mediaType'      => $row['media_type'],
			'image'          => $row['image_url'],
			'videoUrl'       => $row['video_url'],
			'ctaText'        => $row['cta_text'],
			'ctaLink'        => $row['cta_link'],
			'stats'          => is_array( $stats ) ? $stats : array(),
			'highlights'     => is_array( $highlights ) ? $highlights : array(),
			'sortOrder'      => (int) $row['sort_order'],
			'startAt'        => $row['start_at'],
			'endAt'          => $row['end_at'],
			'isActive'       => (bool) $row['is_active'],
			'scheduleStatus' => self::compute_schedule_status( $row ),
			'createdAt'      => $row['created_at'],
			'updatedAt'      => $row['updated_at'],
		);
	}

	/**
	 * Seed initial banners matching FE mockHamlets if table is empty.
	 */
	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_banners_seeded' ) ) {
			return;
		}

		$table = PGD_DB::banners_table();
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $count > 0 ) {
			update_option( 'pgd_banners_seeded', 1 );
			return;
		}

		$defaults = array(
			array(
				'position'      => 'hero_home',
				'slideType'     => 'overview',
				'name'          => 'XÃ PHÚ GIÁO',
				'timelineLabel' => 'TỔNG QUAN XÃ',
				'subName'       => 'Đô thị sinh thái phía Bắc',
				'slogan'        => 'Vùng đất trù phú bên dòng Sông Bé hiền hòa và hào hùng',
				'badgeText'     => 'TỔNG QUAN ĐỊA BÀN XÃ PHÚ GIÁO',
				'description'   => 'Khám phá vẻ đẹp thiên nhiên, con người và bề dày lịch sử cách mạng của xã Phú Giáo – nơi hội tụ truyền thống văn hóa kiên cường, nông nghiệp công nghệ cao và hạ tầng giao thông kết nối liên vùng hiện đại.',
				'mediaType'     => 'image',
				'image'         => '/images/hero-phu-giao-nature.jpg',
				'stats'         => array(
					array( 'label' => 'Dân số', 'value' => '38.812 người' ),
					array( 'label' => 'Số hộ dân', 'value' => '13.290 hộ' ),
					array( 'label' => 'Số ấp/khu phố', 'value' => '17 ấp' ),
					array( 'label' => 'Diện tích', 'value' => '130,8 km²' ),
				),
				'highlights'    => array( 'Sông Bé trù phú', 'Nông nghiệp sinh thái', 'Các ấp văn hóa' ),
				'sortOrder'     => 1,
				'isActive'      => true,
			),
			array(
				'position'      => 'hero_home',
				'slideType'     => 'destination',
				'name'          => 'TƯỢNG ĐÀI CHIẾN THẮNG PHƯỚC THÀNH',
				'timelineLabel' => 'TƯỢNG ĐÀI CHIẾN THẮNG',
				'subName'       => 'Di tích Lịch sử Cấp Quốc gia',
				'slogan'        => 'Khắc ghi mốc son chói lọi giải phóng Phước Thành ngày 18/9/1961',
				'badgeText'     => 'DI TÍCH LỊCH SỬ CẤP QUỐC GIA',
				'description'   => 'Tượng đài Chiến thắng Phước Thành sừng sững tại quảng trường trung tâm, biểu trưng cho tinh thần quả cảm và ý chí kiên cường của quân dân giải phóng trong trận đánh lịch sử ngày 18/9/1961.',
				'mediaType'     => 'image',
				'image'         => '/images/destinations/tuong-dai-chien-thang-phuoc-thanh.jpg',
				'stats'         => array(
					array( 'label' => 'Năm chiến thắng', 'value' => 'Năm 1961' ),
					array( 'label' => 'Xếp hạng', 'value' => 'Cấp Quốc gia' ),
					array( 'label' => 'Vé tham quan', 'value' => 'Miễn phí' ),
					array( 'label' => 'Đánh giá', 'value' => '4.9 ★' ),
				),
				'highlights'    => array( 'Tượng đài điêu khắc oai nghiêm', 'Quảng trường hoa viên rộng lớn', 'Điểm về nguồn truyền thống' ),
				'sortOrder'     => 2,
				'isActive'      => true,
			),
			array(
				'position'      => 'hero_home',
				'slideType'     => 'destination',
				'name'          => 'DINH TỈNH TRƯỞNG PHƯỚC THÀNH',
				'timelineLabel' => 'DINH TỈNH TRƯỞNG',
				'subName'       => 'Chứng tích mốc son 1961',
				'slogan'        => 'Dấu ấn trận tập kích oanh liệt giải phóng tỉnh lỵ Phước Thành ngày 18/9/1961',
				'badgeText'     => 'DI TÍCH LỊCH SỬ CẤP TỈNH',
				'description'   => 'Di tích lịch sử cấp Tỉnh ghi dấu cơ quan đầu não kiên cố bị lực lượng vũ trang giải phóng tiến công làm chủ hoàn toàn trong đêm 18/9/1961.',
				'mediaType'     => 'image',
				'image'         => '/images/destinations/dinh-tinh-truong-phuoc-thanh.jpg',
				'stats'         => array(
					array( 'label' => 'Địa bàn', 'value' => 'Ấp 5' ),
					array( 'label' => 'Sự kiện', 'value' => '18/09/1961' ),
					array( 'label' => 'Vé tham quan', 'value' => 'Tự do' ),
					array( 'label' => 'Đánh giá', 'value' => '4.8 ★' ),
				),
				'highlights'    => array( 'Dinh thự lịch sử', 'Địa chỉ đỏ về nguồn', 'Khuôn viên xanh mát' ),
				'sortOrder'     => 3,
				'isActive'      => true,
			),
			array(
				'position'      => 'hero_home',
				'slideType'     => 'destination',
				'name'          => 'TRÚC LÂM THANH NGUYÊN',
				'timelineLabel' => 'TRÚC LÂM THANH NGUYÊN',
				'subName'       => 'Thiền viện giữa rừng cao su',
				'slogan'        => 'Chốn thiền môn thanh tịnh, nơi tâm hồn tìm về sự an nhiên giữa đại ngàn',
				'badgeText'     => 'DANH THẮNG PHẬT GIÁO TRÚC LÂM',
				'description'   => 'Tọa lạc tại Ấp Tam Lập, Xã Phú Giáo, thiền viện uy nghiêm mang đậm kiến trúc thiền phái Trúc Lâm Yên Tử, hài hòa giữa không gian bạt ngàn của rừng cao su.',
				'mediaType'     => 'image',
				'image'         => '/images/destinations/thien-vien-truc-lam-thanh-nguyen.jpg',
				'stats'         => array(
					array( 'label' => 'Địa hạt', 'value' => 'Ấp Tam Lập' ),
					array( 'label' => 'Vé chiêm bái', 'value' => 'Tự do' ),
					array( 'label' => 'Giờ mở cửa', 'value' => '05:30 - 19:30' ),
					array( 'label' => 'Đánh giá', 'value' => '4.9 ★' ),
				),
				'highlights'    => array( 'Chánh điện tôn nghiêm', 'Rừng thiền an lạc', 'Khóa tu cuối tuần' ),
				'sortOrder'     => 4,
				'isActive'      => true,
			),
			array(
				'position'      => 'hero_home',
				'slideType'     => 'destination',
				'name'          => 'KDL SUỐI RẠC & SUỐI RĂM',
				'timelineLabel' => 'KDL SUỐI RẠC TÀ LÁCH',
				'subName'       => 'Ốc đảo dã ngoại tắm suối',
				'slogan'        => 'Trải nghiệm dòng suối đá tự nhiên trong lành giữa thiên nhiên tươi đẹp',
				'badgeText'     => 'DU LỊCH SINH THÁI TỰ NHIÊN',
				'description'   => 'Khu du lịch sinh thái Suối Rạc (Tà Lách) và Suối Răm tại Ấp Tân Thịnh, Xã Phú Giáo đưa du khách về với dòng suối đá tự nhiên trong vắt róc rách len lỏi qua ghềnh đá, không khí mát lành lý tưởng cho dã ngoại cuối tuần.',
				'mediaType'     => 'image',
				'image'         => '/images/destinations/suoi-rat-phu-giao.jpg',
				'stats'         => array(
					array( 'label' => 'Địa bàn', 'value' => 'Ấp Tân Thịnh' ),
					array( 'label' => 'Hoạt động', 'value' => 'Tắm suối & Picnic' ),
					array( 'label' => 'Thời gian', 'value' => 'Mở cửa cả ngày' ),
					array( 'label' => 'Đánh giá', 'value' => '4.8 ★' ),
				),
				'highlights'    => array( 'Suối đá tự nhiên', 'Cắm trại dã ngoại', 'Cảnh quan hoang sơ' ),
				'sortOrder'     => 5,
				'isActive'      => true,
			),
		);

		foreach ( $defaults as $item ) {
			self::create( $item );
		}

		update_option( 'pgd_banners_seeded', 1 );
	}
}
