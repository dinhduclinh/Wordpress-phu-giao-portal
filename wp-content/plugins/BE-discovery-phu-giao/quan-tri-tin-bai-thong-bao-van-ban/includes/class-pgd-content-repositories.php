<?php
/**
 * Repositories for Group 4: Quản trị tin bài, thông báo, văn bản.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Article_Repo {

	const CATEGORY_LABELS = array(
		'digital'     => 'Chuyển đổi số & Tuyến đường 4.0',
		'agriculture' => 'Nông nghiệp công nghệ cao & OCOP',
		'rural'       => 'Nông thôn mới & Đời sống',
		'culture'     => 'Văn hóa & Du lịch sinh thái',
		'admin'       => 'Thông báo hành chính',
	);

	const STATUS_LABELS = array(
		'draft'     => 'Soạn thảo',
		'pending'   => 'Chờ duyệt',
		'approved'  => 'Đã phê duyệt',
		'published' => 'Đã xuất bản',
		'rejected'  => 'Từ chối',
	);

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Content_DB::articles_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['content_type'] ) && 'all' !== $args['content_type'] ) {
			$where[]  = 'content_type = %s';
			$params[] = sanitize_key( $args['content_type'] );
		}
		if ( ! empty( $args['category'] ) && 'all' !== $args['category'] ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_key( $args['category'] );
		}
		if ( ! empty( $args['workflow_status'] ) && 'all' !== $args['workflow_status'] ) {
			$where[]  = 'workflow_status = %s';
			$params[] = sanitize_key( $args['workflow_status'] );
		}
		if ( ! empty( $args['only_public'] ) ) {
			$now     = current_time( 'Y-m-d\TH:i' );
			$where[] = "(workflow_status = 'published' OR (workflow_status = 'approved' AND publish_at <> '' AND publish_at <= %s))";
			$params[] = $now;
			$where[] = "(unpublish_at = '' OR unpublish_at > %s)";
			$params[] = $now;
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(title LIKE %s OR summary LIKE %s OR doc_number LIKE %s OR author_name LIKE %s)';
			$params[] = $like;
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
		$table = PGD_Content_DB::articles_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function get_by_slug( $slug ) {
		global $wpdb;
		$table = PGD_Content_DB::articles_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s", sanitize_title( $slug ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data, $log_revision = true ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$table = PGD_Content_DB::articles_table();
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $clean['slug'] ) ) ) {
			$clean['slug'] .= '-' . wp_rand( 100, 999 );
		}
		$clean['version_number'] = 1;
		$wpdb->insert( $table, $clean );
		$created = self::get_by_id( (int) $wpdb->insert_id );
		if ( $created && $log_revision ) {
			self::log_revision( $created, 'Tạo mới' );
		}
		return $created;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_by_id( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy tin bài / thông báo.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		unset( $clean['slug'] );
		$clean['version_number'] = (int) $current['versionNumber'] + 1;
		$wpdb->update( PGD_Content_DB::articles_table(), $clean, array( 'id' => $id ) );
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::log_revision( $updated, 'Cập nhật nội dung' );
		}
		return $updated;
	}

	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		$wpdb->delete( PGD_Content_DB::articles_table(), array( 'id' => $id ), array( '%d' ) );
		$wpdb->delete( PGD_Content_DB::revisions_table(), array( 'article_id' => $id ), array( '%d' ) );
		return true;
	}

	public static function transition_workflow( $id, $next_status, $note = '' ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_by_id( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}
		$allowed     = array_keys( self::STATUS_LABELS );
		$next_status = in_array( $next_status, $allowed, true ) ? $next_status : 'pending';
		$next_ver    = (int) $current['versionNumber'] + 1;
		$wpdb->update(
			PGD_Content_DB::articles_table(),
			array(
				'workflow_status' => $next_status,
				'review_note'     => sanitize_text_field( $note ),
				'version_number'  => $next_ver,
			),
			array( 'id' => $id )
		);
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			$label = 'Chuyển trạng thái: ' . ( self::STATUS_LABELS[ $next_status ] ?? $next_status );
			self::log_revision( $updated, $label );
		}
		return $updated;
	}

	public static function update_schedule( $id, $publish_at, $unpublish_at ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_by_id( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}
		$wpdb->update(
			PGD_Content_DB::articles_table(),
			array(
				'publish_at'     => sanitize_text_field( $publish_at ),
				'unpublish_at'   => sanitize_text_field( $unpublish_at ),
				'version_number' => (int) $current['versionNumber'] + 1,
			),
			array( 'id' => $id )
		);
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::log_revision( $updated, 'Cập nhật lịch xuất bản' );
		}
		return $updated;
	}

	public static function get_revisions( $article_id = 0 ) {
		global $wpdb;
		$rev_table = PGD_Content_DB::revisions_table();
		$art_table = PGD_Content_DB::articles_table();
		if ( $article_id > 0 ) {
			$sql = $wpdb->prepare(
				"SELECT r.*, a.content_type FROM {$rev_table} r LEFT JOIN {$art_table} a ON a.id = r.article_id WHERE r.article_id = %d ORDER BY r.id DESC",
				absint( $article_id )
			);
		} else {
			$sql = "SELECT r.*, a.content_type FROM {$rev_table} r LEFT JOIN {$art_table} a ON a.id = r.article_id ORDER BY r.id DESC LIMIT 500";
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}
		return array_map(
			function ( $r ) {
				return array(
					'id'             => (int) $r['id'],
					'articleId'      => (int) $r['article_id'],
					'versionNumber'  => (int) $r['version_number'],
					'actionLabel'    => $r['action_label'],
					'editorName'     => $r['editor_name'],
					'titleSnapshot'  => $r['title_snapshot'],
					'summarySnapshot'=> (string) ( $r['summary_snapshot'] ?? '' ),
					'contentSnapshot'=> (string) ( $r['content_snapshot'] ?? '' ),
					'workflowStatus' => $r['workflow_status'],
					'contentType'    => $r['content_type'] ?? 'article',
					'createdAt'      => $r['created_at'],
				);
			},
			$rows
		);
	}

	public static function restore_revision( $revision_id ) {
		global $wpdb;
		$rev_table = PGD_Content_DB::revisions_table();
		$rev       = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$rev_table} WHERE id = %d", absint( $revision_id ) ), ARRAY_A );
		if ( ! $rev ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy phiên bản.', array( 'status' => 404 ) );
		}
		$article_id = (int) $rev['article_id'];
		$current    = self::get_by_id( $article_id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Bài viết gốc không còn tồn tại.', array( 'status' => 404 ) );
		}
		$wpdb->update(
			PGD_Content_DB::articles_table(),
			array(
				'title'          => $rev['title_snapshot'],
				'summary'        => $rev['summary_snapshot'],
				'content'        => $rev['content_snapshot'],
				'version_number' => (int) $current['versionNumber'] + 1,
			),
			array( 'id' => $article_id )
		);
		$restored = self::get_by_id( $article_id );
		if ( $restored ) {
			self::log_revision( $restored, 'Khôi phục từ phiên bản v' . (int) $rev['version_number'] );
		}
		return $restored;
	}

	private static function log_revision( array $article, $action_label ) {
		global $wpdb;
		$user        = wp_get_current_user();
		$editor_name = ( $user && $user->exists() ) ? $user->display_name : 'Hệ thống';
		$wpdb->insert(
			PGD_Content_DB::revisions_table(),
			array(
				'article_id'       => (int) $article['id'],
				'version_number'   => (int) $article['versionNumber'],
				'action_label'     => sanitize_text_field( $action_label ),
				'editor_name'      => sanitize_text_field( $editor_name ),
				'title_snapshot'   => $article['title'],
				'summary_snapshot' => $article['summary'],
				'content_snapshot' => $article['content'],
				'workflow_status'  => $article['workflowStatus'],
			)
		);
	}

	private static function sanitize( array $data ) {
		$title = sanitize_text_field( $data['title'] ?? '' );
		if ( '' === $title ) {
			return new WP_Error( 'pgd_invalid_article', 'Tiêu đề không được để trống.', array( 'status' => 400 ) );
		}
		$type = sanitize_key( $data['contentType'] ?? 'article' );
		if ( ! in_array( $type, array( 'article', 'notice', 'document' ), true ) ) {
			$type = 'article';
		}
		$priority = sanitize_key( $data['priority'] ?? 'normal' );
		if ( ! in_array( $priority, array( 'normal', 'urgent' ), true ) ) {
			$priority = 'normal';
		}
		$cat = sanitize_key( $data['category'] ?? 'digital' );
		if ( ! isset( self::CATEGORY_LABELS[ $cat ] ) ) {
			$cat = 'digital';
		}
		$status = sanitize_key( $data['workflowStatus'] ?? 'draft' );
		if ( ! isset( self::STATUS_LABELS[ $status ] ) ) {
			$status = 'draft';
		}

		$attachments = $data['attachments'] ?? array();
		if ( is_string( $attachments ) ) {
			$decoded     = json_decode( $attachments, true );
			$attachments = is_array( $decoded ) ? $decoded : array();
		}

		return array(
			'slug'             => sanitize_title( $data['slug'] ?? $title ),
			'title'            => $title,
			'content_type'     => $type,
			'priority'         => $priority,
			'doc_number'       => sanitize_text_field( $data['docNumber'] ?? '' ),
			'category'         => $cat,
			'category_label'   => sanitize_text_field( $data['categoryLabel'] ?? self::CATEGORY_LABELS[ $cat ] ),
			'summary'          => sanitize_textarea_field( $data['summary'] ?? '' ),
			'content'          => wp_kses_post( $data['content'] ?? '' ),
			'hero_image'       => esc_url_raw( $data['image'] ?? $data['heroImage'] ?? '' ),
			'attachments_json' => wp_json_encode( $attachments, JSON_UNESCAPED_UNICODE ),
			'author_name'      => sanitize_text_field( $data['author'] ?? 'Cổng Thông Tin Điện Tử Xã Phú Giáo' ),
			'views'            => absint( $data['views'] ?? 0 ),
			'is_featured'      => ! empty( $data['isFeatured'] ) ? 1 : 0,
			'workflow_status'  => $status,
			'review_note'      => sanitize_text_field( $data['reviewNote'] ?? '' ),
			'publish_at'       => sanitize_text_field( $data['publishAt'] ?? '' ),
			'unpublish_at'     => sanitize_text_field( $data['unpublishAt'] ?? '' ),
		);
	}

	private static function format_row( array $row ) {
		return array(
			'id'             => (int) $row['id'],
			'slug'           => $row['slug'],
			'title'          => $row['title'],
			'contentType'    => $row['content_type'],
			'priority'       => $row['priority'],
			'docNumber'      => $row['doc_number'],
			'category'       => $row['category'],
			'categoryLabel'  => $row['category_label'] ?: ( self::CATEGORY_LABELS[ $row['category'] ] ?? '' ),
			'summary'        => (string) ( $row['summary'] ?? '' ),
			'content'        => (string) ( $row['content'] ?? '' ),
			'image'          => $row['hero_image'],
			'attachments'    => json_decode( (string) ( $row['attachments_json'] ?? '[]' ), true ) ?: array(),
			'author'         => $row['author_name'],
			'views'          => (int) $row['views'],
			'isFeatured'     => (bool) $row['is_featured'],
			'workflowStatus' => $row['workflow_status'],
			'statusLabel'    => self::STATUS_LABELS[ $row['workflow_status'] ] ?? $row['workflow_status'],
			'reviewNote'     => $row['review_note'],
			'publishAt'      => $row['publish_at'],
			'unpublishAt'    => $row['unpublish_at'],
			'publishedAt'    => $row['publish_at'] ? gmdate( 'd/m/Y', strtotime( $row['publish_at'] ) ) : gmdate( 'd/m/Y', strtotime( $row['created_at'] ) ),
			'versionNumber'  => (int) $row['version_number'],
			'createdAt'      => $row['created_at'],
			'updatedAt'      => $row['updated_at'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_articles_seeded_v1' ) ) {
			return;
		}
		$table = PGD_Content_DB::articles_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_articles_seeded_v1', 1 );
			return;
		}

		$json_file = PGD_CONTENT_DIR . 'assets/data/phu-giao-articles.json';
		if ( file_exists( $json_file ) ) {
			$items = json_decode( (string) file_get_contents( $json_file ), true );
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					$item['workflowStatus'] = 'published';
					self::create( $item, true );
				}
			}
		}

		$notices = array(
			array(
				'slug'           => 'thong-bao-lich-tiep-cong-dan-thang-12',
				'title'          => 'Thông báo lịch tiếp công dân định kỳ của UBND Xã Phú Giáo',
				'contentType'    => 'notice',
				'priority'       => 'normal',
				'docNumber'      => '124/TB-UBND',
				'category'       => 'admin',
				'categoryLabel'  => 'Thông báo hành chính',
				'summary'        => 'UBND Xã Phú Giáo thông báo lịch tiếp công dân định kỳ vào thứ 3 và thứ 5 hàng tuần tại Bộ phận Một cửa.',
				'content'        => '<p>UBND Xã Phú Giáo thông báo lịch tiếp công dân định kỳ vào thứ 3 và thứ 5 hàng tuần (Sáng: 07h30 - 11h30, Chiều: 13h30 - 17h00) tại Bộ phận Tiếp nhận và Trả kết quả.</p>',
				'author'         => 'Văn phòng UBND Xã Phú Giáo',
				'workflowStatus' => 'published',
				'isFeatured'     => true,
			),
			array(
				'slug'           => 'tin-khan-phong-chong-mua-bao-song-be',
				'title'          => 'Tin khẩn: Chủ động phòng chống mưa lớn, dông lốc khu vực ven Sông Bé',
				'contentType'    => 'notice',
				'priority'       => 'urgent',
				'docNumber'      => '09/CD-BCH',
				'category'       => 'admin',
				'categoryLabel'  => 'Thông báo hành chính',
				'summary'        => 'Ban Chỉ huy PCTT&TKCN đề nghị các ấp ven Sông Bé kiểm tra, chằng chống nhà cửa và theo dõi mực nước.',
				'content'        => '<p>Đề nghị Ban điều hành 17 ấp và người dân sinh sống khu vực ven Sông Bé chủ động khơi thông cống rãnh, gia cố mái tôn và cập nhật thông tin cảnh báo thời tiết thường xuyên.</p>',
				'author'         => 'Ban Chỉ huy PCTT&TKCN Xã Phú Giáo',
				'workflowStatus' => 'published',
				'isFeatured'     => true,
			),
		);
		foreach ( $notices as $n ) {
			self::create( $n, true );
		}
		update_option( 'pgd_articles_seeded_v1', 1 );
	}
}
