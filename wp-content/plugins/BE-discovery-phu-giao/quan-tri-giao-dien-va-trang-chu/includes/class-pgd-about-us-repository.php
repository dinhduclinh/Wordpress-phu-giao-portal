<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PGD_About_Us_Repository {
	const OPTION_KEY = 'pgd_about_us_config';

	public static function defaults() {
		return array(
			'sectionOrder'    => array( 'hero', 'intro', 'stats', 'milestones', 'institutions' ),
			'heroTitle'       => 'VỀ CHÚNG TÔI',
			'heroDescription' => 'Mục tiêu của chúng tôi là kiến tạo hệ thống hành chính công vụ phục vụ hiện đại, phát triển xã Phú Giáo trở thành trung tâm nông nghiệp công nghệ cao, đô thị sinh thái xanh bên dòng Sông Bé kiên cường, vì cuộc sống ấm no của nhân dân 17 ấp.',
			'heroImage'       => '/images/hero-phu-giao-sunrise-field.jpg',
			'introTitle'      => 'KHÁI QUÁT VỀ XÃ PHÚ GIÁO',
			'introParagraphs' => array(
				'Xã Phú Giáo là vùng đất giàu truyền thống cách mạng nằm ở cửa ngõ giao thương phía đông bắc của Thành phố Hồ Chí Minh. Được thiên nhiên ưu đãi với dải đất đỏ bazan màu mỡ và lưu vực dòng Sông Bé hiền hòa uốn lượn, Phú Giáo sở hữu tổng diện tích tự nhiên 130,8 km² với quy mô dân số 38.812 người phân bổ tại 17 ấp dân cư cơ sở.',
				'Trải qua các thời kỳ xây dựng và bảo vệ Tổ quốc, nhân dân xã Phú Giáo đã đồng lòng hàn gắn vết thương chiến tranh vùng đệm Chiến khu D lịch sử, vươn lên trở thành địa bàn điển hình về xây dựng nông thôn mới nâng cao. Hệ thống hạ tầng giao thông kết nối liên ấp được bê tông hóa và nhựa hóa 100%, tạo thế liên hoàn thuận lợi cho giao thương hàng hóa, phát triển kinh tế vườn đồi, cây ăn trái đặc sản và nông nghiệp công nghệ cao.',
				'Bên cạnh thế mạnh sản xuất, xã Phú Giáo còn lưu giữ những di tích văn hóa lịch sử thiêng liêng như Tượng đài Chiến thắng Phước Thành, Dinh Tỉnh Trưởng Phước Thành, Đình Thần Phước Vĩnh, chùa Bửu Lâm Cổ Tự và các giá trị sinh thái ven sông. Chính quyền xã đang tập trung đẩy mạnh chuyển đổi số toàn diện, nâng cao chất lượng phục vụ nhân dân và thu hút nguồn lực kiến tạo đô thị nông nghiệp sinh thái hiện đại, đáng sống.',
			),
			'introImage'      => '/images/phu-giao-landscape-crop.jpg',
			'statsTitle'      => 'SỐ LIỆU THỐNG KÊ CƠ BẢN VỀ XÃ PHÚ GIÁO',
			'populationValue' => '38.812',
			'populationUnit'  => 'người',
			'populationBadge' => '17 ấp dân cư',
			'areaValue'       => '130,8',
			'areaUnit'        => 'km²',
			'areaBadge'       => 'Đất đỏ bazan',
			'milestones'      => array(
				array(
					'year'        => '1975',
					'shortYear'   => '1975',
					'image'       => '/images/hero-phu-giao-sunrise.jpg',
					'description' => 'Tiếp quản vùng đất giàu truyền thống cách mạng thuộc vành đai Chiến khu D kiên cường với Chiến thắng Phước Thành lịch sử. Khẩn trương khai hoang phục hóa đất đai, ổn định đời sống nhân dân sau ngày giải phóng miền Nam, thống nhất đất nước; đặt nền móng thành lập các nông trường cao su tiểu điền đầu tiên tại địa phương.',
				),
				array(
					'year'        => '1999',
					'shortYear'   => '1999',
					'image'       => '/images/hero-rolling-hills.jpg',
					'description' => 'Tái lập và phân định địa giới hành chính xã Phú Giáo theo Nghị định của Chính phủ. Kiện toàn bộ máy chính quyền cơ sở, củng cố vững chắc tổ chức cơ sở Đảng và hình thành mạng lưới 17 ấp dân cư truyền thống đoàn kết; đầu tư xây dựng các công trình dân sinh thiết yếu phục vụ đời sống nhân dân.',
				),
				array(
					'year'        => '2015 — 2020',
					'shortYear'   => '2015',
					'image'       => '/images/hero-phu-giao-nature.jpg',
					'description' => 'Hoàn thành thắng lợi Chương trình Mục tiêu Quốc gia về xây dựng Nông thôn mới. Kiên cố hóa và bê tông hóa 100% các trục đường giao thông liên ấp kết nối đường ĐT741; chuyển dịch mạnh mẽ cơ cấu kinh tế từ cao su truyền thống sang mô hình kinh tế vườn đồi, trang trại ứng dụng tiến bộ khoa học kỹ thuật.',
				),
				array(
					'year'        => '2021 — 2025',
					'shortYear'   => '2021',
					'image'       => '/images/phu-giao-landscape-crop.jpg',
					'description' => 'Hoàn thành toàn diện các tiêu chí Xã Nông thôn mới nâng cao kiểu mẫu của Thành phố Hồ Chí Minh. Đưa Trung tâm Phục vụ Hành chính công đi vào vận hành hiệu quả với 100% thủ tục giải quyết theo cơ chế một cửa liên thông; triển khai đồng bộ cơ sở dữ liệu dân cư quốc gia VNeID phục vụ đời sống nhân dân.',
				),
				array(
					'year'        => '2026 — 2030',
					'shortYear'   => '2026',
					'image'       => '/images/hero-phu-giao-sunrise-field.jpg',
					'description' => 'Quy hoạch phát triển bền vững theo Nghị quyết Đại hội Đảng bộ xã nhiệm kỳ 2025 — 2030, lấy nông nghiệp công nghệ cao và kinh tế tuần hoàn làm trọng tâm. Đẩy mạnh chuyển đổi số toàn diện trong quản lý địa chính, đất đai và kết nối dữ liệu dân cư 17 ấp trên nền tảng bản đồ số GIS, gắn kết du lịch sinh thái nông nghiệp ven lưu vực dòng Sông Bé.',
				),
			),
		);
	}

	public static function get() {
		$saved    = get_option( self::OPTION_KEY, array() );
		$defaults = self::defaults();
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return $defaults;
		}
		$merged = array_merge( $defaults, $saved );
		if ( empty( $merged['introParagraphs'] ) || ! is_array( $merged['introParagraphs'] ) ) {
			$merged['introParagraphs'] = $defaults['introParagraphs'];
		}
		if ( empty( $merged['milestones'] ) || ! is_array( $merged['milestones'] ) ) {
			$merged['milestones'] = $defaults['milestones'];
		}
		return $merged;
	}

	public static function update( array $data ) {
		$defaults = self::defaults();
		$paragraphs = array();
		if ( isset( $data['introParagraphs'] ) && is_array( $data['introParagraphs'] ) ) {
			foreach ( $data['introParagraphs'] as $p ) {
				$clean = sanitize_textarea_field( (string) $p );
				if ( '' !== trim( $clean ) ) {
					$paragraphs[] = $clean;
				}
			}
		}
		if ( empty( $paragraphs ) ) {
			$paragraphs = $defaults['introParagraphs'];
		}

		$milestones = array();
		if ( isset( $data['milestones'] ) && is_array( $data['milestones'] ) ) {
			foreach ( $data['milestones'] as $m ) {
				if ( ! is_array( $m ) ) {
					continue;
				}
				$year  = sanitize_text_field( (string) ( $m['year'] ?? '' ) );
				$short = sanitize_text_field( (string) ( $m['shortYear'] ?? $year ) );
				$img   = sanitize_text_field( (string) ( $m['image'] ?? '' ) );
				$desc  = sanitize_textarea_field( (string) ( $m['description'] ?? '' ) );
				if ( '' !== $year || '' !== $desc ) {
					$milestones[] = array(
						'year'        => $year,
						'shortYear'   => $short,
						'image'       => $img,
						'description' => $desc,
					);
				}
			}
		}
		if ( empty( $milestones ) ) {
			$milestones = $defaults['milestones'];
		}

		$allowed_sections = array( 'hero', 'intro', 'stats', 'milestones', 'institutions' );
		$section_order    = array();
		if ( isset( $data['sectionOrder'] ) && is_array( $data['sectionOrder'] ) ) {
			foreach ( $data['sectionOrder'] as $sec ) {
				$sec = sanitize_key( (string) $sec );
				if ( in_array( $sec, $allowed_sections, true ) && ! in_array( $sec, $section_order, true ) ) {
					$section_order[] = $sec;
				}
			}
		}
		foreach ( $allowed_sections as $sec ) {
			if ( ! in_array( $sec, $section_order, true ) ) {
				$section_order[] = $sec;
			}
		}

		$clean_data = array(
			'sectionOrder'    => $section_order,
			'heroTitle'       => sanitize_text_field( (string) ( $data['heroTitle'] ?? $defaults['heroTitle'] ) ),
			'heroDescription' => sanitize_textarea_field( (string) ( $data['heroDescription'] ?? $defaults['heroDescription'] ) ),
			'heroImage'       => sanitize_text_field( (string) ( $data['heroImage'] ?? $defaults['heroImage'] ) ),
			'introTitle'      => sanitize_text_field( (string) ( $data['introTitle'] ?? $defaults['introTitle'] ) ),
			'introParagraphs' => $paragraphs,
			'introImage'      => sanitize_text_field( (string) ( $data['introImage'] ?? $defaults['introImage'] ) ),
			'statsTitle'      => sanitize_text_field( (string) ( $data['statsTitle'] ?? $defaults['statsTitle'] ) ),
			'populationValue' => sanitize_text_field( (string) ( $data['populationValue'] ?? $defaults['populationValue'] ) ),
			'populationUnit'  => sanitize_text_field( (string) ( $data['populationUnit'] ?? $defaults['populationUnit'] ) ),
			'populationBadge' => sanitize_text_field( (string) ( $data['populationBadge'] ?? $defaults['populationBadge'] ) ),
			'areaValue'       => sanitize_text_field( (string) ( $data['areaValue'] ?? $defaults['areaValue'] ) ),
			'areaUnit'        => sanitize_text_field( (string) ( $data['areaUnit'] ?? $defaults['areaUnit'] ) ),
			'areaBadge'       => sanitize_text_field( (string) ( $data['areaBadge'] ?? $defaults['areaBadge'] ) ),
			'milestones'      => $milestones,
		);

		update_option( self::OPTION_KEY, $clean_data, false );
		return $clean_data;
	}

	public static function reset_defaults() {
		$defaults = self::defaults();
		update_option( self::OPTION_KEY, $defaults, false );
		return $defaults;
	}
}
