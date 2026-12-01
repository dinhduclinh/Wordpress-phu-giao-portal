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

	const EVENT_STATUS_LABELS = array(
		'ongoing'  => 'Đang diễn ra',
		'upcoming' => 'Sắp diễn ra',
		'ended'    => 'Đã diễn ra',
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
		if ( ! current_user_can( 'edit_others_posts' ) && ! in_array( $clean['workflow_status'], array( 'draft', 'pending' ), true ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn chỉ có quyền lưu nháp hoặc gửi duyệt.', array( 'status' => 403 ) );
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
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			if ( in_array( $current['workflowStatus'], array( 'approved', 'published' ), true ) ) {
				return new WP_Error( 'pgd_forbidden', 'Bài viết đã duyệt hoặc đã xuất bản, bạn không có quyền chỉnh sửa.', array( 'status' => 403 ) );
			}
			if ( ! in_array( $clean['workflow_status'], array( 'draft', 'pending' ), true ) ) {
				return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền tự phê duyệt hoặc xuất bản.', array( 'status' => 403 ) );
			}
		}
		$table = PGD_Content_DB::articles_table();
		if ( '' === $clean['slug'] ) {
			unset( $clean['slug'] );
		} elseif ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s AND id <> %d", $clean['slug'], $id ) ) ) {
			$clean['slug'] .= '-' . wp_rand( 100, 999 );
		}
		$clean['version_number'] = (int) $current['versionNumber'] + 1;
		$wpdb->update( $table, $clean, array( 'id' => $id ) );
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::log_revision( $updated, 'Cập nhật nội dung' );
		}
		return $updated;
	}

	public static function delete( $id ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_by_id( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy tin bài / thông báo.', array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_others_posts' ) && ! in_array( $current['workflowStatus'], array( 'draft', 'rejected' ), true ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn chỉ có quyền xóa bài nháp hoặc bài bị từ chối.', array( 'status' => 403 ) );
		}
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
		$next_status = in_array( $next_status, $allowed, true ) ? $next_status : '';
		if ( '' === $next_status ) {
			return new WP_Error( 'pgd_invalid_status', 'Trạng thái không hợp lệ.', array( 'status' => 400 ) );
		}

		$transitions = array(
			'draft'     => array( 'pending' ),
			'rejected'  => array( 'pending' ),
			'pending'   => array( 'approved', 'rejected' ),
			'approved'  => array( 'published', 'rejected' ),
			'published' => array(),
		);
		$curr_status = $current['workflowStatus'];
		if ( ! in_array( $next_status, $transitions[ $curr_status ] ?? array(), true ) ) {
			return new WP_Error( 'pgd_invalid_transition', 'Không thể chuyển trạng thái theo bước này.', array( 'status' => 400 ) );
		}

		if ( 'pending' === $next_status ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền gửi duyệt.', array( 'status' => 403 ) );
			}
		} elseif ( ! current_user_can( 'edit_others_posts' ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền phê duyệt, từ chối hoặc xuất bản.', array( 'status' => 403 ) );
		}

		$clean_note = sanitize_text_field( $note );
		if ( 'rejected' === $next_status && '' === trim( $clean_note ) ) {
			return new WP_Error( 'pgd_missing_note', 'Vui lòng nhập lý do từ chối.', array( 'status' => 400 ) );
		}

		$next_ver = (int) $current['versionNumber'] + 1;
		$wpdb->update(
			PGD_Content_DB::articles_table(),
			array(
				'workflow_status' => $next_status,
				'review_note'     => 'pending' === $next_status ? '' : $clean_note,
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
		if ( ! in_array( $type, array( 'article', 'event', 'notice', 'document' ), true ) ) {
			$type = 'article';
		}
		$hero_image = esc_url_raw( $data['image'] ?? $data['heroImage'] ?? '' );
		if ( in_array( $type, array( 'article', 'event' ), true ) && '' === $hero_image ) {
			return new WP_Error( 'pgd_invalid_article', 'Ảnh đại diện không được để trống.', array( 'status' => 400 ) );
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

		$allow_styles = function ( $styles ) {
			return array_unique( array_merge( $styles, array( 'font-family', 'font-size', 'text-align', 'text-indent', 'line-height', 'color', 'background-color', 'margin-left', 'padding-left' ) ) );
		};
		add_filter( 'safe_style_css', $allow_styles );
		$safe_content = wp_kses_post( $data['content'] ?? '' );
		remove_filter( 'safe_style_css', $allow_styles );

		$tags = $data['tags'] ?? array();
		if ( is_string( $tags ) ) {
			$decoded_tags = json_decode( $tags, true );
			$tags         = is_array( $decoded_tags ) ? $decoded_tags : array_filter( array_map( 'trim', explode( ',', $tags ) ) );
		}

		$ev_status = sanitize_key( $data['eventStatus'] ?? 'upcoming' );
		if ( ! isset( self::EVENT_STATUS_LABELS[ $ev_status ] ) ) {
			$ev_status = 'upcoming';
		}

		return array(
			'slug'               => sanitize_title( $data['slug'] ?? $title ),
			'title'              => $title,
			'content_type'       => $type,
			'priority'           => $priority,
			'doc_number'         => sanitize_text_field( $data['docNumber'] ?? '' ),
			'category'           => $cat,
			'category_label'     => sanitize_text_field( $data['categoryLabel'] ?? self::CATEGORY_LABELS[ $cat ] ),
			'summary'            => sanitize_textarea_field( $data['summary'] ?? '' ),
			'content'            => $safe_content,
			'hero_image'         => esc_url_raw( $data['image'] ?? $data['heroImage'] ?? '' ),
			'attachments_json'   => wp_json_encode( $attachments, JSON_UNESCAPED_UNICODE ),
			'tags_json'          => wp_json_encode( is_array( $tags ) ? array_values( $tags ) : array(), JSON_UNESCAPED_UNICODE ),
			'read_time'          => sanitize_text_field( $data['readTime'] ?? '' ),
			'source_name'        => sanitize_text_field( $data['source'] ?? '' ),
			'published_at_label' => sanitize_text_field( $data['publishedAtLabel'] ?? '' ),
			'event_start_date'   => sanitize_text_field( $data['eventStartDate'] ?? '' ),
			'event_end_date'     => sanitize_text_field( $data['eventEndDate'] ?? '' ),
			'event_time'         => sanitize_text_field( $data['eventTime'] ?? '' ),
			'event_location'     => sanitize_text_field( $data['eventLocation'] ?? '' ),
			'event_status'       => $ev_status,
			'event_status_label' => sanitize_text_field( $data['eventStatusLabel'] ?? self::EVENT_STATUS_LABELS[ $ev_status ] ),
			'author_name'        => sanitize_text_field( $data['author'] ?? 'Cổng Thông Tin Điện Tử Xã Phú Giáo' ),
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
			'tags'           => json_decode( (string) ( $row['tags_json'] ?? '[]' ), true ) ?: array(),
			'readTime'         => (string) ( $row['read_time'] ?? '' ),
			'source'           => (string) ( $row['source_name'] ?? '' ),
			'eventStartDate'   => (string) ( $row['event_start_date'] ?? '' ),
			'eventEndDate'     => (string) ( $row['event_end_date'] ?? '' ),
			'eventTime'        => (string) ( $row['event_time'] ?? '' ),
			'eventLocation'    => (string) ( $row['event_location'] ?? '' ),
			'eventStatus'      => (string) ( $row['event_status'] ?? 'upcoming' ),
			'eventStatusLabel' => (string) ( $row['event_status_label'] ?: ( self::EVENT_STATUS_LABELS[ $row['event_status'] ?? 'upcoming' ] ?? 'Sắp diễn ra' ) ),
			'author'           => $row['author_name'],
			'views'          => (int) $row['views'],
			'isFeatured'     => (bool) $row['is_featured'],
			'workflowStatus' => $row['workflow_status'],
			'statusLabel'    => self::STATUS_LABELS[ $row['workflow_status'] ] ?? $row['workflow_status'],
			'reviewNote'     => $row['review_note'],
			'publishAt'      => $row['publish_at'],
			'unpublishAt'    => $row['unpublish_at'],
			'publishedAt'    => ! empty( $row['published_at_label'] ) ? $row['published_at_label'] : ( $row['publish_at'] ? gmdate( 'd/m/Y', strtotime( $row['publish_at'] ) ) : gmdate( 'd/m/Y', strtotime( $row['created_at'] ) ) ),
			'versionNumber'  => (int) $row['version_number'],
			'createdAt'      => $row['created_at'],
			'updatedAt'      => $row['updated_at'],
		);
	}

	private static function upload_seed_images_to_media() {
		$img_dir = PGD_CONTENT_DIR . 'assets/images/';
		if ( ! is_dir( $img_dir ) ) {
			return array();
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$map   = array();
		$files = glob( $img_dir . '*' );
		if ( ! is_array( $files ) ) {
			return $map;
		}
		foreach ( $files as $file_path ) {
			if ( ! is_file( $file_path ) ) {
				continue;
			}
			$base     = basename( $file_path );
			$rel_path = '/images/' . str_replace( '__', '/', $base );
			$existing = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'meta_key'       => '_pgd_seed_source',
					'meta_value'     => $rel_path,
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( ! empty( $existing ) ) {
				$url = wp_get_attachment_url( $existing[0] );
				if ( $url ) {
					$map[ $rel_path ] = $url;
					continue;
				}
			}

			$upload = wp_upload_bits( $base, null, file_get_contents( $file_path ) );
			if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
				continue;
			}
			$filetype   = wp_check_filetype( $base, null );
			$attach_id  = wp_insert_attachment(
				array(
					'guid'           => $upload['url'],
					'post_mime_type' => $filetype['type'] ?: 'image/jpeg',
					'post_title'     => preg_replace( '/\.[^.]+$/', '', $base ),
					'post_content'   => '',
					'post_status'    => 'inherit',
				),
				$upload['file']
			);
			if ( ! is_wp_error( $attach_id ) && $attach_id ) {
				$meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
				wp_update_attachment_metadata( $attach_id, $meta );
				update_post_meta( $attach_id, '_pgd_seed_source', $rel_path );
				$map[ $rel_path ] = $upload['url'];
			}
		}
		return $map;
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_articles_seeded_v5' ) ) {
			return;
		}
		$table     = PGD_Content_DB::articles_table();
		$rev_table = PGD_Content_DB::revisions_table();
		$img_map   = self::upload_seed_images_to_media();

		$seed_files = array(
			PGD_CONTENT_DIR . 'assets/data/phu-giao-articles.json',
			PGD_CONTENT_DIR . 'assets/data/phu-giao-events.json',
		);
		$all_items = array();
		foreach ( $seed_files as $f ) {
			if ( file_exists( $f ) ) {
				$decoded = json_decode( (string) file_get_contents( $f ), true );
				if ( is_array( $decoded ) ) {
					$all_items = array_merge( $all_items, $decoded );
				}
			}
		}

		if ( ! empty( $all_items ) ) {
			$valid_slugs = array();
			foreach ( $all_items as $it ) {
				$s = sanitize_title( $it['slug'] ?? ( $it['title'] ?? '' ) );
				if ( '' !== $s ) {
					$valid_slugs[] = $s;
				}
			}
			$sample_notice_slug = 'thong-bao-lich-tiep-cong-dan-ubnd-xa-phu-giao';
			$valid_slugs[]      = $sample_notice_slug;
			if ( ! empty( $valid_slugs ) ) {
				$placeholders = implode( ',', array_fill( 0, count( $valid_slugs ), '%s' ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE slug NOT IN ({$placeholders})", $valid_slugs ) );
				$wpdb->query( "DELETE FROM {$rev_table} WHERE article_id NOT IN (SELECT id FROM {$table})" );
			}

			foreach ( $all_items as $item ) {
				$slug = sanitize_title( $item['slug'] ?? ( $item['title'] ?? '' ) );
				if ( ! empty( $item['image'] ) && isset( $img_map[ $item['image'] ] ) ) {
					$item['image'] = $img_map[ $item['image'] ];
				}
				if ( ! empty( $item['content'] ) && ! empty( $img_map ) ) {
					$item['content'] = str_replace( array_keys( $img_map ), array_values( $img_map ), $item['content'] );
				}
				$existing_id            = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) );
				$item['workflowStatus'] = 'published';
				if ( $existing_id ) {
					$clean = self::sanitize( $item );
					if ( ! is_wp_error( $clean ) ) {
						unset( $clean['slug'] );
						$wpdb->update( $table, $clean, array( 'id' => (int) $existing_id ) );
					}
				} else {
					self::create( $item, true );
				}
			}

			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $sample_notice_slug ) ) ) {
				self::create(
					array(
						'slug'           => $sample_notice_slug,
						'title'          => 'Thông báo lịch tiếp công dân định kỳ của UBND Xã Phú Giáo',
						'contentType'    => 'notice',
						'priority'       => 'urgent',
						'docNumber'      => '124/TB-UBND',
						'category'       => 'admin',
						'categoryLabel'  => 'Thông báo hành chính',
						'summary'        => 'UBND Xã Phú Giáo thông báo lịch tiếp công dân định kỳ vào Thứ 3 và Thứ 5 hàng tuần tại Bộ phận Một cửa.',
						'content'        => '<p>UBND Xã Phú Giáo trân trọng thông báo lịch tiếp công dân định kỳ hàng tuần (Thứ 3 và Thứ 5: Sáng 07h30 - 11h30, Chiều 13h30 - 17h00) tại Bộ phận Tiếp nhận và Trả kết quả, Trung tâm Hành chính Xã Phú Giáo.</p>',
						'author'         => 'Văn phòng UBND Xã Phú Giáo',
						'workflowStatus' => 'published',
						'isFeatured'     => true,
					),
					true
				);
			}
		}

		update_option( 'pgd_articles_seeded_v5', 1 );
		update_option( 'pgd_articles_seeded_v4', 1 );
		update_option( 'pgd_articles_seeded_v3', 1 );
		update_option( 'pgd_articles_seeded_v2', 1 );
		update_option( 'pgd_articles_seeded_v1', 1 );
	}
}
