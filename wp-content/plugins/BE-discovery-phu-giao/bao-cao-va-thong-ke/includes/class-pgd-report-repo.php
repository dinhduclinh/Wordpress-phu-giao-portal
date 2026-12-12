<?php
/**
 * Repository aggregating real-time analytics, article stats, and data quality audits.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Report_Repo {

	/**
	 * Check if a custom table exists safely (compatible with both MySQL & PostgreSQL).
	 */
	private static function table_exists( $table_name ) {
		global $wpdb;
		$prev = $wpdb->suppress_errors( true );
		$wpdb->last_error = '';
		$wpdb->get_var( "SELECT 1 FROM {$table_name} LIMIT 1" );
		$has_error = ! empty( $wpdb->last_error );
		$wpdb->suppress_errors( $prev );
		return ! $has_error;
	}

	/**
	 * Normalize date range (defaults to last 30 days).
	 */
	public static function normalize_range( $from = '', $to = '' ) {
		$today = current_time( 'Y-m-d' );
		$to_dt = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $to ) ? $to : $today;
		$from_default = gmdate( 'Y-m-d', strtotime( $to_dt . ' -29 days' ) );
		$from_dt = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $from ) ? $from : $from_default;
		if ( $from_dt > $to_dt ) {
			$tmp     = $from_dt;
			$from_dt = $to_dt;
			$to_dt   = $tmp;
		}
		return array(
			'from' => $from_dt,
			'to'   => $to_dt,
		);
	}

	private static function clean_page_title( $title, $path = '' ) {
		$norm_path = '/' . trim( (string) $path, '/' );
		$fixed_map = array(
			'/'                         => 'Trang chủ',
			'/ban-do-so'                => 'Bản đồ số',
			'/ban-do-so-tim-kiem'       => 'Bản đồ số & Tìm kiếm',
			'/doanh-nghiep'             => 'Doanh nghiệp',
			'/phan-anh'                 => 'Phản ánh kiến nghị',
			'/tin-tuc'                  => 'Tin tức',
			'/tin-tuc/tin-tuc-chung'    => 'Tin tức',
			'/tin-tuc/thong-bao'        => 'Thông báo hành chính',
			'/tin-tuc/to-chuc-su-kien'  => 'Sự kiện',
			'/gioi-thieu'               => 'Giới thiệu',
			'/gioi-thieu/ve-chung-toi'  => 'Về chúng tôi',
			'/gioi-thieu/co-cau-to-chuc'=> 'Cơ cấu tổ chức',
			'/gioi-thieu/ban-lanh-dao'  => 'Ban lãnh đạo',
			'/hinh-anh-dia-phuong'      => 'Hình ảnh địa phương',
			'/y-te'                     => 'Cơ sở y tế',
			'/truong-hoc'               => 'Cơ sở giáo dục',
		);
		if ( '' !== $path && isset( $fixed_map[ $norm_path ] ) ) {
			return $fixed_map[ $norm_path ];
		}

		$t = (string) $title;
		$t = preg_replace( '/\s*[-–—|]\s*(Phú Giáo Discovery|GIS Smart Map(\s*4\.0)?|Xã Phú Giáo)\s*$/iu', '', $t );
		$t = preg_replace( '/\s*(Phú Giáo Discovery|GIS Smart Map(\s*4\.0)?)\s*/iu', ' ', $t );
		return trim( preg_replace( '/\s{2,}/', ' ', $t ), " -–—|" );
	}

	/**
	 * Record a real page/content visit from the frontend.
	 */
	public static function record_visit( $data ) {
		global $wpdb;

		$table        = PGD_Report_DB::table_visit_logs();
		$visit_date   = current_time( 'Y-m-d' );
		$page_path    = sanitize_text_field( (string) ( $data['path'] ?? '/' ) );
		$page_path    = '/' . trim( substr( $page_path, 0, 250 ), '/' );
		$content_type = sanitize_key( (string) ( $data['contentType'] ?? 'page' ) );
		if ( ! in_array( $content_type, array( 'page', 'article', 'place', 'business', 'project', 'feedback', 'notice', 'document' ), true ) ) {
			$content_type = 'page';
		}
		$object_id    = absint( $data['objectId'] ?? 0 );
		$object_title = self::clean_page_title( sanitize_text_field( substr( (string) ( $data['title'] ?? '' ), 0, 250 ) ), $page_path );
		$session_raw  = sanitize_text_field( (string) ( $data['sessionId'] ?? '' ) );

		if ( '' === $session_raw ) {
			$ip          = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
			$ua          = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			$session_raw = $ip . '|' . $ua . '|' . $visit_date;
		}
		$session_hash = hash( 'sha256', $session_raw );

		$wpdb->insert(
			$table,
			array(
				'visit_date'   => $visit_date,
				'page_path'    => $page_path,
				'content_type' => $content_type,
				'object_id'    => $object_id,
				'object_title' => $object_title,
				'session_hash' => $session_hash,
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * 1. Thống kê truy cập (Lượt truy cập, nội dung được quan tâm).
	 */
	public static function get_traffic_stats( $from, $to ) {
		global $wpdb;
		$table = PGD_Report_DB::table_visit_logs();

		$total_visits    = 0;
		$unique_visitors = 0;
		$daily           = array();
		$top_pages       = array();

		if ( self::table_exists( $table ) ) {
			$summary = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT COUNT(*) AS total_visits, COUNT(DISTINCT session_hash) AS unique_visitors
					 FROM {$table}
					 WHERE visit_date BETWEEN %s AND %s",
					$from,
					$to
				),
				ARRAY_A
			);
			$total_visits    = (int) ( $summary['total_visits'] ?? 0 );
			$unique_visitors = (int) ( $summary['unique_visitors'] ?? 0 );

			$daily_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT visit_date, COUNT(*) AS visits, COUNT(DISTINCT session_hash) AS visitors
					 FROM {$table}
					 WHERE visit_date BETWEEN %s AND %s
					 GROUP BY visit_date
					 ORDER BY visit_date ASC",
					$from,
					$to
				),
				ARRAY_A
			);
			foreach ( $daily_rows as $r ) {
				$daily[] = array(
					'date'     => $r['visit_date'],
					'visits'   => (int) $r['visits'],
					'visitors' => (int) $r['visitors'],
				);
			}

			$page_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT page_path,
							MAX(NULLIF(object_title, '')) AS title,
							MAX(content_type) AS content_type,
							COUNT(*) AS visits,
							COUNT(DISTINCT session_hash) AS visitors
					 FROM {$table}
					 WHERE visit_date BETWEEN %s AND %s
					 GROUP BY page_path
					 ORDER BY COUNT(*) DESC
					 LIMIT 200",
					$from,
					$to
				),
				ARRAY_A
			);
			foreach ( (array) $page_rows as $r ) {
				$clean_title = self::clean_page_title( $r['title'] ?: $r['page_path'], $r['page_path'] );
				$top_pages[] = array(
					'path'        => $r['page_path'],
					'title'       => '' !== $clean_title ? $clean_title : $r['page_path'],
					'contentType' => $r['content_type'],
					'visits'      => (int) $r['visits'],
					'visitors'    => (int) $r['visitors'],
				);
			}
			usort(
				$top_pages,
				function ( $a, $b ) {
					if ( $b['visits'] !== $a['visits'] ) {
						return $b['visits'] <=> $a['visits'];
					}
					return $b['visitors'] <=> $a['visitors'];
				}
			);
			$top_pages = array_slice( $top_pages, 0, 100 );
		}

		// Top bài viết được quan tâm nhiều nhất theo lượt xem (_pgd_views) — tương thích cả MySQL & PostgreSQL.
		$top_articles        = array();
		$total_article_views = 0;
		$article_rows        = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_date, pm.meta_value AS raw_views
			 FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} pm ON (pm.post_id = p.ID AND pm.meta_key = '_pgd_views')
			 WHERE p.post_type = 'post' AND p.post_status = 'publish'",
			ARRAY_A
		);
		$normalized_articles = array();
		foreach ( (array) $article_rows as $ar ) {
			$views                = max( 0, (int) $ar['raw_views'] );
			$total_article_views += $views;
			$normalized_articles[] = array(
				'ID'         => (int) $ar['ID'],
				'post_title' => $ar['post_title'],
				'post_date'  => $ar['post_date'],
				'views'      => $views,
			);
		}
		usort(
			$normalized_articles,
			function ( $a, $b ) {
				if ( $b['views'] !== $a['views'] ) {
					return $b['views'] <=> $a['views'];
				}
				return strcmp( (string) $b['post_date'], (string) $a['post_date'] );
			}
		);
		foreach ( array_slice( $normalized_articles, 0, 100 ) as $ar ) {
			$cats           = wp_get_post_categories( (int) $ar['ID'], array( 'fields' => 'names' ) );
			$top_articles[] = array(
				'id'       => (int) $ar['ID'],
				'title'    => $ar['post_title'],
				'category' => ! empty( $cats ) ? implode( ', ', $cats ) : 'Chưa phân loại',
				'views'    => (int) $ar['views'],
				'date'     => mysql2date( 'd/m/Y', $ar['post_date'] ),
				'editUrl'  => admin_url( 'post.php?post=' . (int) $ar['ID'] . '&action=edit' ),
			);
		}

		$days_count = max( 1, (int) floor( ( strtotime( $to ) - strtotime( $from ) ) / 86400 ) + 1 );

		return array(
			'totalVisits'       => $total_visits,
			'uniqueVisitors'    => $unique_visitors,
			'avgDailyVisits'    => round( $total_visits / $days_count, 1 ),
			'totalArticleViews' => $total_article_views,
			'daily'             => $daily,
			'topPages'          => $top_pages,
			'topArticles'       => $top_articles,
		);
	}

	/**
	 * 2. Thống kê tin bài (Số đăng, chờ duyệt, nháp, theo chuyên mục & tác giả).
	 */
	public static function get_article_stats( $from, $to ) {
		global $wpdb;

		// Đếm theo trạng thái (tương thích cả MySQL & PostgreSQL).
		$status_rows = $wpdb->get_results(
			"SELECT post_status, COUNT(*) AS cnt
			 FROM {$wpdb->posts}
			 WHERE post_type = 'post'
			 GROUP BY post_status",
			ARRAY_A
		);
		$status_map = array();
		foreach ( (array) $status_rows as $sr ) {
			$status_map[ $sr['post_status'] ] = (int) $sr['cnt'];
		}
		$published = $status_map['publish'] ?? 0;
		$pending   = $status_map['pending'] ?? 0;
		$draft     = $status_map['draft'] ?? 0;
		$future    = $status_map['future'] ?? 0;
		$trash     = $status_map['trash'] ?? 0;

		$from_dt         = $from . ' 00:00:00';
		$to_dt           = $to . ' 23:59:59';
		$range_published = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts}
				 WHERE post_type = 'post' AND post_status = 'publish'
				   AND post_date BETWEEN %s AND %s",
				$from_dt,
				$to_dt
			)
		);
		$range_pending = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts}
				 WHERE post_type = 'post' AND post_status = 'pending'
				   AND post_date BETWEEN %s AND %s",
				$from_dt,
				$to_dt
			)
		);

		// Theo chuyên mục.
		$by_category = array();
		$terms       = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_pub = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(DISTINCT p.ID)
						 FROM {$wpdb->posts} p
						 INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
						 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
						 WHERE p.post_type = 'post' AND p.post_status = 'publish'
						   AND tt.taxonomy = 'category' AND tt.term_id = %d",
						$term->term_id
					)
				);
				$cat_pend = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(DISTINCT p.ID)
						 FROM {$wpdb->posts} p
						 INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
						 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
						 WHERE p.post_type = 'post' AND p.post_status = 'pending'
						   AND tt.taxonomy = 'category' AND tt.term_id = %d",
						$term->term_id
					)
				);
				$cat_view_rows = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT pm.meta_value
						 FROM {$wpdb->posts} p
						 INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
						 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
						 INNER JOIN {$wpdb->postmeta} pm ON (pm.post_id = p.ID AND pm.meta_key = '_pgd_views')
						 WHERE p.post_type = 'post' AND p.post_status = 'publish'
						   AND tt.taxonomy = 'category' AND tt.term_id = %d",
						$term->term_id
					)
				);
				$cat_views = 0;
				foreach ( (array) $cat_view_rows as $v ) {
					$cat_views += max( 0, (int) $v );
				}
				if ( $cat_pub > 0 || $cat_pend > 0 ) {
					$by_category[] = array(
						'id'        => (int) $term->term_id,
						'name'      => $term->name,
						'published' => $cat_pub,
						'pending'   => $cat_pend,
						'views'     => $cat_views,
					);
				}
			}
		}

		usort(
			$by_category,
			function ( $a, $b ) {
				if ( $b['published'] !== $a['published'] ) {
					return $b['published'] <=> $a['published'];
				}
				return $b['views'] <=> $a['views'];
			}
		);

		// Theo tác giả (tổng hợp bằng PHP để tương thích tuyệt đối MySQL & PostgreSQL).
		$post_author_rows = $wpdb->get_results(
			"SELECT p.post_author, p.post_status, pm.meta_value AS raw_views
			 FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} pm ON (pm.post_id = p.ID AND pm.meta_key = '_pgd_views')
			 WHERE p.post_type = 'post' AND p.post_status IN ('publish', 'pending', 'draft')",
			ARRAY_A
		);
		$author_map = array();
		foreach ( (array) $post_author_rows as $pr ) {
			$uid = (int) $pr['post_author'];
			if ( ! isset( $author_map[ $uid ] ) ) {
				$u                  = $uid > 0 ? get_userdata( $uid ) : false;
				$author_map[ $uid ] = array(
					'id'        => $uid,
					'name'      => $u ? $u->display_name : ( 0 === $uid ? 'Thu thập tự động' : 'User #' . $uid ),
					'published' => 0,
					'pending'   => 0,
					'views'     => 0,
				);
			}
			if ( 'publish' === $pr['post_status'] ) {
				$author_map[ $uid ]['published']++;
				$author_map[ $uid ]['views'] += max( 0, (int) $pr['raw_views'] );
			} elseif ( 'pending' === $pr['post_status'] ) {
				$author_map[ $uid ]['pending']++;
			}
		}
		$by_author = array_values( $author_map );
		usort(
			$by_author,
			function ( $a, $b ) {
				if ( $b['published'] !== $a['published'] ) {
					return $b['published'] <=> $a['published'];
				}
				return $b['pending'] <=> $a['pending'];
			}
		);
		$by_author = array_slice( $by_author, 0, 100 );

		return array(
			'summary'        => array(
				'published'      => $published,
				'pending'        => $pending,
				'draft'          => $draft,
				'future'         => $future,
				'trash'          => $trash,
				'totalActive'    => $published + $pending + $draft + $future,
				'rangePublished' => $range_published,
				'rangePending'   => $range_pending,
			),
			'byCategory'     => $by_category,
			'byAuthor'       => $by_author,
		);
	}

	/**
	 * 3. Chất lượng dữ liệu (Thiếu thông tin, chưa xác minh, chưa cập nhật).
	 */
	public static function get_data_quality_stats() {
		global $wpdb;

		$missing_items    = array();
		$unverified_items = array();
		$stale_items      = array();

		// A. Tin bài thiếu ảnh đại diện hoặc thiếu mô tả ngắn.
		$post_missing = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_excerpt, pm.meta_value AS thumb_id
			 FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} pm ON (pm.post_id = p.ID AND pm.meta_key = '_thumbnail_id')
			 WHERE p.post_type = 'post' AND p.post_status = 'publish'
			   AND (pm.meta_value IS NULL OR pm.meta_value = '' OR TRIM(p.post_excerpt) = '')
			 ORDER BY p.post_date DESC
			 LIMIT 100",
			ARRAY_A
		);
		foreach ( $post_missing as $r ) {
			$reasons = array();
			if ( empty( $r['thumb_id'] ) ) {
				$reasons[] = 'Thiếu ảnh đại diện';
			}
			if ( '' === trim( (string) $r['post_excerpt'] ) ) {
				$reasons[] = 'Thiếu tóm tắt';
			}
			$missing_items[] = array(
				'module'  => 'Tin bài',
				'title'   => $r['post_title'],
				'issue'   => implode( ', ', $reasons ),
				'editUrl' => admin_url( 'post.php?post=' . (int) $r['ID'] . '&action=edit' ),
			);
		}

		// B. Tin bài chờ duyệt (chưa xác minh).
		$post_pending = $wpdb->get_results(
			"SELECT ID, post_title, post_date FROM {$wpdb->posts}
			 WHERE post_type = 'post' AND post_status = 'pending'
			 ORDER BY post_date DESC LIMIT 20",
			ARRAY_A
		);
		foreach ( $post_pending as $r ) {
			$unverified_items[] = array(
				'module'  => 'Tin bài',
				'title'   => $r['post_title'],
				'issue'   => 'Chờ kiểm duyệt xuất bản',
				'editUrl' => admin_url( 'post.php?post=' . (int) $r['ID'] . '&action=edit' ),
			);
		}

		// C. Địa điểm (wp_pgd_places).
		$places_table = $wpdb->prefix . 'pgd_places';
		if ( self::table_exists( $places_table ) ) {
			$places_missing = $wpdb->get_results(
				"SELECT id, title, lat, lng FROM {$places_table}
				 WHERE lat = 0 OR lng = 0
				 ORDER BY id DESC LIMIT 20",
				ARRAY_A
			);
			foreach ( (array) $places_missing as $r ) {
				$missing_items[] = array(
					'module'  => 'Địa điểm',
					'title'   => $r['title'],
					'issue'   => 'Chưa có tọa độ bản đồ (lat/lng)',
					'editUrl' => admin_url( 'admin.php?page=pgd-places' ),
				);
			}

			$places_pending = $wpdb->get_results(
				"SELECT id, title FROM {$places_table}
				 WHERE approval_status = 'pending'
				 ORDER BY id DESC LIMIT 20",
				ARRAY_A
			);
			foreach ( (array) $places_pending as $r ) {
				$unverified_items[] = array(
					'module'  => 'Địa điểm',
					'title'   => $r['title'],
					'issue'   => 'Chưa xác minh / Chờ duyệt bản đồ',
					'editUrl' => admin_url( 'admin.php?page=pgd-places' ),
				);
			}

			$cutoff_180   = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 180 * 86400 );
			$places_stale = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, title, updated_at FROM {$places_table}
					 WHERE updated_at < %s
					 ORDER BY updated_at ASC LIMIT 15",
					$cutoff_180
				),
				ARRAY_A
			);
			foreach ( (array) $places_stale as $r ) {
				$stale_items[] = array(
					'module'  => 'Địa điểm',
					'title'   => $r['title'],
					'issue'   => 'Chưa rà soát cập nhật từ ' . mysql2date( 'd/m/Y', $r['updated_at'] ),
					'editUrl' => admin_url( 'admin.php?page=pgd-places' ),
				);
			}
		}

		// D. Ấp / Thôn (wp_pgd_hamlets).
		$hamlets_table = $wpdb->prefix . 'pgd_hamlets';
		if ( self::table_exists( $hamlets_table ) ) {
			$hamlets_pending = $wpdb->get_results(
				"SELECT id, name FROM {$hamlets_table}
				 WHERE approval_status = 'pending'
				 ORDER BY id DESC LIMIT 20",
				ARRAY_A
			);
			foreach ( $hamlets_pending as $r ) {
				$unverified_items[] = array(
					'module'  => 'Ấp / Thôn',
					'title'   => $r['name'],
					'issue'   => 'Chưa phê duyệt thông tin ấp/thôn',
					'editUrl' => admin_url( 'admin.php?page=pgd-hamlets' ),
				);
			}
		}

		// E. Doanh nghiệp (wp_pgd_businesses).
		$biz_table = $wpdb->prefix . 'pgd_businesses';
		if ( self::table_exists( $biz_table ) ) {
			$biz_missing = $wpdb->get_results(
				"SELECT id, name, tax_code, lat, lng FROM {$biz_table}
				 WHERE TRIM(tax_code) = '' OR lat = 0 OR lng = 0
				 ORDER BY id DESC LIMIT 20",
				ARRAY_A
			);
			foreach ( $biz_missing as $r ) {
				$reasons = array();
				if ( '' === trim( (string) $r['tax_code'] ) ) {
					$reasons[] = 'Thiếu mã số thuế';
				}
				if ( 0.0 === (float) $r['lat'] || 0.0 === (float) $r['lng'] ) {
					$reasons[] = 'Thiếu tọa độ';
				}
				$missing_items[] = array(
					'module'  => 'Doanh nghiệp',
					'title'   => $r['name'],
					'issue'   => implode( ', ', $reasons ),
					'editUrl' => admin_url( 'admin.php?page=pgd-businesses' ),
				);
			}
		}

		// F. Công trình / Dự án (wp_pgd_projects).
		$proj_table = $wpdb->prefix . 'pgd_projects';
		if ( self::table_exists( $proj_table ) ) {
			$proj_missing = $wpdb->get_results(
				"SELECT id, name, investor, lat, lng FROM {$proj_table}
				 WHERE TRIM(investor) = '' OR lat = 0 OR lng = 0
				 ORDER BY id DESC LIMIT 20",
				ARRAY_A
			);
			foreach ( $proj_missing as $r ) {
				$reasons = array();
				if ( '' === trim( (string) $r['investor'] ) ) {
					$reasons[] = 'Thiếu chủ đầu tư';
				}
				if ( 0.0 === (float) $r['lat'] || 0.0 === (float) $r['lng'] ) {
					$reasons[] = 'Thiếu tọa độ';
				}
				$missing_items[] = array(
					'module'  => 'Công trình / Dự án',
					'title'   => $r['name'],
					'issue'   => implode( ', ', $reasons ),
					'editUrl' => admin_url( 'admin.php?page=pgd-projects' ),
				);
			}

			$cutoff_90  = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 90 * 86400 );
			$proj_stale = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, name, updated_at FROM {$proj_table}
					 WHERE updated_at < %s
					 ORDER BY updated_at ASC LIMIT 15",
					$cutoff_90
				),
				ARRAY_A
			);
			foreach ( $proj_stale as $r ) {
				$stale_items[] = array(
					'module'  => 'Công trình / Dự án',
					'title'   => $r['name'],
					'issue'   => 'Quá 90 ngày chưa cập nhật tiến độ (' . mysql2date( 'd/m/Y', $r['updated_at'] ) . ')',
					'editUrl' => admin_url( 'admin.php?page=pgd-projects' ),
				);
			}
		}

		// G. Phản ánh người dân (wp_pgd_feedbacks).
		$fb_table = $wpdb->prefix . 'pgd_feedbacks';
		if ( self::table_exists( $fb_table ) ) {
			$fb_pending = $wpdb->get_results(
				"SELECT id, ticket_code, title FROM {$fb_table}
				 WHERE moderation_status = 'pending'
				 ORDER BY id DESC LIMIT 20",
				ARRAY_A
			);
			foreach ( $fb_pending as $r ) {
				$unverified_items[] = array(
					'module'  => 'Phản ánh',
					'title'   => '[' . $r['ticket_code'] . '] ' . $r['title'],
					'issue'   => 'Chưa xác minh / tiếp nhận xử lý',
					'editUrl' => admin_url( 'admin.php?page=pgd-feedbacks&mode=view&id=' . (int) $r['id'] ),
				);
			}

			$today      = current_time( 'Y-m-d' );
			$fb_overdue = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, ticket_code, title, due_date FROM {$fb_table}
					 WHERE moderation_status = 'verified'
					   AND process_status IN ('submitted', 'processing')
					   AND due_date != '' AND due_date < %s
					 ORDER BY due_date ASC LIMIT 20",
					$today
				),
				ARRAY_A
			);
			foreach ( $fb_overdue as $r ) {
				$stale_items[] = array(
					'module'  => 'Phản ánh',
					'title'   => '[' . $r['ticket_code'] . '] ' . $r['title'],
					'issue'   => 'Quá hạn xử lý (hạn ' . $r['due_date'] . ')',
					'editUrl' => admin_url( 'admin.php?page=pgd-feedbacks&mode=reply&id=' . (int) $r['id'] ),
				);
			}
		}

		return array(
			'summary' => array(
				'missingCount'    => count( $missing_items ),
				'unverifiedCount' => count( $unverified_items ),
				'staleCount'      => count( $stale_items ),
				'totalIssues'     => count( $missing_items ) + count( $unverified_items ) + count( $stale_items ),
			),
			'missing'    => $missing_items,
			'unverified' => $unverified_items,
			'stale'      => $stale_items,
		);
	}

	/**
	 * Full overview bundle for admin UI & export.
	 */
	public static function get_overview( $from = '', $to = '' ) {
		$range = self::normalize_range( $from, $to );
		return array(
			'range'       => $range,
			'generatedAt' => current_time( 'd/m/Y H:i' ),
			'traffic'     => self::get_traffic_stats( $range['from'], $range['to'] ),
			'articles'    => self::get_article_stats( $range['from'], $range['to'] ),
			'dataQuality' => self::get_data_quality_stats(),
		);
	}
}
