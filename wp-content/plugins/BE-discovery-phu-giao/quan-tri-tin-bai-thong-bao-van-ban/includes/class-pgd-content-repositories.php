<?php

defined( 'ABSPATH' ) || exit;

class PGD_Article_Repo {

	const CATEGORY_LABELS = array(
		'chinh-quyen' => 'Chính quyền',
		'kinh-te'     => 'Kinh tế',
		'van-hoa'     => 'Văn hóa',
		'xa-hoi'      => 'Xã hội',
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

	public static function ensure_default_categories() {
		if ( '1' === get_option( 'pgd_wp_cats_seeded', '' ) ) {
			return;
		}
		foreach ( self::CATEGORY_LABELS as $slug => $name ) {
			if ( ! term_exists( $slug, 'category' ) ) {
				wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
			}
		}
		update_option( 'pgd_wp_cats_seeded', '1' );
	}

	public static function sync_uc_categories_v1() {
		if ( '1' === get_option( 'pgd_uc_news_cats_v3', '' ) ) {
			return;
		}
		$new_term_ids = array();
		foreach ( self::CATEGORY_LABELS as $slug => $name ) {
			$term = get_term_by( 'slug', $slug, 'category' );
			if ( ! $term ) {
				$res = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
				if ( ! is_wp_error( $res ) ) {
					$new_term_ids[ $slug ] = (int) $res['term_id'];
				}
			} else {
				wp_update_term( $term->term_id, 'category', array( 'name' => $name ) );
				$new_term_ids[ $slug ] = (int) $term->term_id;
			}
		}

		$old_to_new = array(
			'admin'       => 'chinh-quyen',
			'agriculture' => 'kinh-te',
			'digital'     => 'kinh-te',
			'culture'     => 'van-hoa',
			'rural'       => 'xa-hoi',
		);

		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ( $posts as $post_id ) {
			$terms      = wp_get_post_terms( $post_id, 'category' );
			$target_ids = array();
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					if ( isset( $old_to_new[ $t->slug ] ) && isset( $new_term_ids[ $old_to_new[ $t->slug ] ] ) ) {
						$target_ids[] = $new_term_ids[ $old_to_new[ $t->slug ] ];
					} elseif ( isset( $new_term_ids[ $t->slug ] ) ) {
						$target_ids[] = $new_term_ids[ $t->slug ];
					}
				}
			}
			if ( empty( $target_ids ) ) {
				$post_obj = get_post( $post_id );
				$norm     = mb_strtolower( remove_accents( (string) ( $post_obj ? $post_obj->post_title . ' ' . $post_obj->post_excerpt : '' ) ), 'UTF-8' );
				if ( preg_match( '/quoc phong|quan dan|ubnd|hdnd|chinh quyen|an ninh|phap luat|hanh chinh|tiep cong dan/', $norm ) && isset( $new_term_ids['chinh-quyen'] ) ) {
					$target_ids[] = $new_term_ids['chinh-quyen'];
				} elseif ( preg_match( '/kinh te|ocop|nong nghiep|thuong mai|doanh nghiep|tuyen duong/', $norm ) && isset( $new_term_ids['kinh-te'] ) ) {
					$target_ids[] = $new_term_ids['kinh-te'];
				} elseif ( preg_match( '/van hoa|du lich|le hoi|di tich|the thao|am thuc/', $norm ) && isset( $new_term_ids['van-hoa'] ) ) {
					$target_ids[] = $new_term_ids['van-hoa'];
				} elseif ( isset( $new_term_ids['xa-hoi'] ) ) {
					$target_ids[] = $new_term_ids['xa-hoi'];
				}
			}
			if ( ! empty( $target_ids ) ) {
				wp_set_post_terms( $post_id, array_values( array_unique( $target_ids ) ), 'category', false );
			}
		}

		foreach ( array_keys( $old_to_new ) as $old_slug ) {
			$old_term = get_term_by( 'slug', $old_slug, 'category' );
			if ( $old_term ) {
				wp_delete_term( $old_term->term_id, 'category' );
			}
		}

		update_option( 'pgd_uc_news_cats_v3', '1' );
	}

	public static function migrate_legacy_articles_to_wp_posts() {
		global $wpdb;
		if ( '1' === get_option( 'pgd_articles_migrated_to_wp_posts', '' ) ) {
			return;
		}
		self::ensure_default_categories();
		$table = PGD_Content_DB::articles_table();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			update_option( 'pgd_articles_migrated_to_wp_posts', '1' );
			return;
		}
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id ASC", ARRAY_A );
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$exists = get_posts(
					array(
						'post_type'      => 'post',
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'meta_key'       => '_pgd_legacy_id',
						'meta_value'     => (int) $row['id'],
					)
				);
				if ( ! empty( $exists ) ) {
					continue;
				}
				$post_status = 'draft';
				if ( 'published' === $row['workflow_status'] ) {
					$post_status = 'publish';
				} elseif ( 'pending' === $row['workflow_status'] ) {
					$post_status = 'pending';
				}
				$post_id = wp_insert_post(
					array(
						'post_type'    => 'post',
						'post_title'   => $row['title'],
						'post_name'    => $row['slug'],
						'post_content' => (string) ( $row['content'] ?? '' ),
						'post_excerpt' => (string) ( $row['summary'] ?? '' ),
						'post_status'  => $post_status,
						'post_date'    => $row['created_at'] ?: current_time( 'mysql' ),
					),
					true
				);
				if ( is_wp_error( $post_id ) || ! $post_id ) {
					continue;
				}
				update_post_meta( $post_id, '_pgd_legacy_id', (int) $row['id'] );
				self::save_post_meta(
					$post_id,
					array(
						'contentType'      => $row['content_type'],
						'priority'         => $row['priority'],
						'docNumber'        => $row['doc_number'],
						'image'            => $row['hero_image'],
						'source'           => $row['source_name'],
						'sourceUrl'        => $row['source_url'] ?? '',
						'sourceHash'       => $row['source_hash'] ?? '',
						'crawlSourceId'    => $row['crawl_source_id'] ?? 0,
						'publishedAtLabel' => $row['published_at_label'],
						'eventStartDate'   => $row['event_start_date'],
						'eventEndDate'     => $row['event_end_date'],
						'eventTime'        => $row['event_time'],
						'eventLocation'    => $row['event_location'],
						'eventStatus'      => $row['event_status'],
						'author'           => $row['author_name'],
						'views'            => (int) $row['views'],
						'isFeatured'       => ! empty( $row['is_featured'] ),
						'workflowStatus'   => $row['workflow_status'],
						'reviewNote'       => $row['review_note'],
					)
				);
				self::assign_category_by_slug( $post_id, $row['category'] );
			}
		}
		update_option( 'pgd_articles_migrated_to_wp_posts', '1' );
	}

	public static function get_all( array $args = array() ) {
		self::ensure_default_categories();
		$q_args = array(
			'post_type'      => 'post',
			'posts_per_page' => 200,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'post_status'    => ! empty( $args['only_public'] ) ? array( 'publish' ) : array( 'publish', 'pending', 'draft', 'future', 'private' ),
		);

		if ( ! empty( $args['category'] ) && 'all' !== $args['category'] ) {
			$q_args['category_name'] = sanitize_title( $args['category'] );
		}
		if ( ! empty( $args['slug'] ) ) {
			$raw_slug = trim( (string) $args['slug'] );
			if ( ctype_digit( $raw_slug ) && get_post( absint( $raw_slug ) ) ) {
				$q_args['p'] = absint( $raw_slug );
			} else {
				$q_args['name'] = sanitize_title( rawurldecode( $raw_slug ) );
			}
		}
		if ( ! empty( $args['search'] ) ) {
			$q_args['s'] = sanitize_text_field( $args['search'] );
		}
		if ( ! empty( $args['content_type'] ) && 'all' !== $args['content_type'] ) {
			$ctype = sanitize_key( $args['content_type'] );
			if ( 'article' === $ctype ) {
				$q_args['meta_query'] = array(
					'relation' => 'OR',
					array(
						'key'   => '_pgd_content_type',
						'value' => 'article',
					),
					array(
						'key'     => '_pgd_content_type',
						'compare' => 'NOT EXISTS',
					),
				);
			} else {
				$q_args['meta_query'] = array(
					array(
						'key'   => '_pgd_content_type',
						'value' => $ctype,
					),
				);
			}
		}

		$posts = get_posts( $q_args );
		$items = is_array( $posts ) ? array_map( array( __CLASS__, 'format_post' ), $posts ) : array();

		if ( ! empty( $args['only_public'] ) ) {
			$now   = current_time( 'Y-m-d\TH:i' );
			$items = array_values(
				array_filter(
					$items,
					function ( $it ) use ( $now ) {
						if ( ! empty( $it['unpublishAt'] ) && $it['unpublishAt'] <= $now ) {
							return false;
						}
						return true;
					}
				)
			);
		}

		if ( ! empty( $args['workflow_status'] ) && 'all' !== $args['workflow_status'] ) {
			$wf    = sanitize_key( $args['workflow_status'] );
			$items = array_values(
				array_filter(
					$items,
					function ( $it ) use ( $wf ) {
						return $it['workflowStatus'] === $wf;
					}
				)
			);
		}

		usort(
			$items,
			function ( $a, $b ) {
				$a_feat = ( 'notice' !== $a['contentType'] ) && $a['isFeatured'];
				$b_feat = ( 'notice' !== $b['contentType'] ) && $b['isFeatured'];
				if ( $a_feat !== $b_feat ) {
					return $a_feat ? -1 : 1;
				}
				$cmp = ( (int) ( $b['postDateTs'] ?? 0 ) ) <=> ( (int) ( $a['postDateTs'] ?? 0 ) );
				return 0 !== $cmp ? $cmp : ( $b['id'] <=> $a['id'] );
			}
		);
		return $items;
	}

	public static function get_categories() {
		self::ensure_default_categories();
		$public_articles = self::get_all(
			array(
				'content_type' => 'article',
				'only_public'  => true,
			)
		);

		$counts = array();
		$labels_from_posts = array();
		foreach ( $public_articles as $art ) {
			$slug = (string) ( $art['category'] ?? '' );
			if ( '' === $slug ) {
				continue;
			}
			$counts[ $slug ] = ( $counts[ $slug ] ?? 0 ) + 1;
			if ( ! empty( $art['categoryLabel'] ) ) {
				$labels_from_posts[ $slug ] = (string) $art['categoryLabel'];
			}
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			)
		);

		$ignored_when_empty = array( 'uncategorized', 'khong-phan-loai', 'chua-phan-loai', 'admin' );
		$by_slug            = array();

		if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$slug  = (string) $term->slug;
				$count = (int) ( $counts[ $slug ] ?? 0 );
				if ( in_array( $slug, $ignored_when_empty, true ) && 0 === $count ) {
					continue;
				}
				$by_slug[ $slug ] = array(
					'id'    => $slug,
					'slug'  => $slug,
					'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
					'count' => $count,
				);
			}
		}

		foreach ( $counts as $slug => $count ) {
			if ( ! isset( $by_slug[ $slug ] ) ) {
				$by_slug[ $slug ] = array(
					'id'    => $slug,
					'slug'  => $slug,
					'label' => $labels_from_posts[ $slug ] ?? ( self::CATEGORY_LABELS[ $slug ] ?? $slug ),
					'count' => (int) $count,
				);
			}
		}

		$ordered = array();
		foreach ( array_keys( self::CATEGORY_LABELS ) as $pref_slug ) {
			if ( isset( $by_slug[ $pref_slug ] ) ) {
				$ordered[] = $by_slug[ $pref_slug ];
				unset( $by_slug[ $pref_slug ] );
			}
		}
		foreach ( $by_slug as $item ) {
			$ordered[] = $item;
		}

		return $ordered;
	}

	public static function get_by_id( $id ) {
		$post = get_post( absint( $id ) );
		return ( $post && 'post' === $post->post_type ) ? self::format_post( $post ) : null;
	}

	public static function get_by_slug( $slug ) {
		$posts = get_posts(
			array(
				'name'           => sanitize_title( $slug ),
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 1,
			)
		);
		return ! empty( $posts ) ? self::format_post( $posts[0] ) : null;
	}

	public static function increment_views( $id_or_slug ) {
		$post = is_numeric( $id_or_slug ) ? get_post( absint( $id_or_slug ) ) : null;
		if ( ! $post ) {
			$posts = get_posts(
				array(
					'name'           => sanitize_title( (string) $id_or_slug ),
					'post_type'      => 'post',
					'post_status'    => 'any',
					'posts_per_page' => 1,
				)
			);
			$post  = $posts[0] ?? null;
		}
		if ( ! $post || 'post' !== $post->post_type ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}

		$id           = (int) $post->ID;
		$current_view = (int) get_post_meta( $id, '_pgd_views', true );
		$ip           = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );
		$ua           = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
		$lock_key     = 'pgd_view_' . $id . '_' . md5( $ip . '|' . $ua );

		if ( get_transient( $lock_key ) ) {
			return array(
				'id'      => $id,
				'views'   => $current_view,
				'counted' => false,
			);
		}

		$new_views = $current_view + 1;
		update_post_meta( $id, '_pgd_views', $new_views );
		set_transient( $lock_key, 1, 30 );
		return array(
			'id'      => $id,
			'views'   => $new_views,
			'counted' => true,
		);
	}

	public static function is_duplicate_source( $source_url, $title ) {
		$url = esc_url_raw( trim( (string) $source_url ) );
		if ( '' !== $url ) {
			$hash  = hash( 'sha256', $url );
			$found = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_query'     => array(
						'relation' => 'OR',
						array( 'key' => '_pgd_source_hash', 'value' => $hash ),
						array( 'key' => '_pgd_source_url', 'value' => $url ),
					),
				)
			);
			if ( ! empty( $found ) ) {
				return true;
			}
		}

		$norm_title = self::normalize_title( $title );
		if ( '' !== $norm_title ) {
			$recent = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'any',
					'posts_per_page' => 250,
					'orderby'        => 'ID',
					'order'          => 'DESC',
				)
			);
			foreach ( $recent as $p ) {
				if ( self::normalize_title( $p->post_title ) === $norm_title ) {
					return true;
				}
			}
		}
		return false;
	}

	private static function normalize_title( $title ) {
		$text = mb_strtolower( trim( (string) $title ), 'UTF-8' );
		$text = remove_accents( $text );
		return preg_replace( '/[^a-z0-9]+/', ' ', $text );
	}

	public static function create( array $data, $log_revision = true, $bypass_cap = false ) {
		self::ensure_default_categories();
		$title = sanitize_text_field( $data['title'] ?? '' );
		if ( '' === $title ) {
			return new WP_Error( 'pgd_invalid_article', 'Tiêu đề không được để trống.', array( 'status' => 400 ) );
		}
		$status = sanitize_key( $data['workflowStatus'] ?? 'draft' );
		if ( ! $bypass_cap && ! current_user_can( 'edit_others_posts' ) && ! in_array( $status, array( 'draft', 'pending' ), true ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn chỉ có quyền lưu nháp hoặc gửi duyệt.', array( 'status' => 403 ) );
		}

		$post_status = 'draft';
		if ( 'published' === $status ) {
			$post_status = 'publish';
		} elseif ( 'pending' === $status ) {
			$post_status = 'pending';
		}

		$safe_content = self::sanitize_html_content( $data['content'] ?? '' );
		$post_id      = wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_title'   => $title,
				'post_name'    => sanitize_title( $data['slug'] ?? $title ),
				'post_content' => $safe_content,
				'post_excerpt' => sanitize_textarea_field( $data['summary'] ?? $title ),
				'post_status'  => $post_status,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		self::save_post_meta( $post_id, $data );
		self::assign_category_by_slug( $post_id, sanitize_key( $data['category'] ?? 'digital' ) );
		return self::get_by_id( $post_id );
	}

	public static function update( $id, array $data ) {
		$id   = absint( $id );
		$post = get_post( $id );
		if ( ! $post || 'post' !== $post->post_type ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}
		$title = sanitize_text_field( $data['title'] ?? $post->post_title );
		if ( '' === $title ) {
			return new WP_Error( 'pgd_invalid_article', 'Tiêu đề không được để trống.', array( 'status' => 400 ) );
		}
		$status      = sanitize_key( $data['workflowStatus'] ?? 'draft' );
		$post_status = 'published' === $status ? 'publish' : ( 'pending' === $status ? 'pending' : 'draft' );

		wp_update_post(
			array(
				'ID'           => $id,
				'post_title'   => $title,
				'post_content' => self::sanitize_html_content( $data['content'] ?? $post->post_content ),
				'post_excerpt' => sanitize_textarea_field( $data['summary'] ?? $title ),
				'post_status'  => $post_status,
			)
		);
		self::save_post_meta( $id, $data );
		if ( ! empty( $data['category'] ) ) {
			self::assign_category_by_slug( $id, sanitize_key( $data['category'] ) );
		}
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		wp_trash_post( absint( $id ) );
		return true;
	}

	public static function transition_workflow( $id, $next_status, $note = '' ) {
		$id   = absint( $id );
		$post = get_post( $id );
		if ( ! $post || 'post' !== $post->post_type ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}
		$current     = self::format_post( $post );
		$curr_status = $current['workflowStatus'];
		$transitions = array(
			'draft'     => array( 'pending' ),
			'rejected'  => array( 'pending' ),
			'pending'   => array( 'approved', 'rejected' ),
			'approved'  => array( 'published', 'rejected' ),
			'published' => array(),
		);
		if ( ! in_array( $next_status, $transitions[ $curr_status ] ?? array(), true ) ) {
			return new WP_Error( 'pgd_invalid_transition', 'Không thể chuyển trạng thái theo bước này.', array( 'status' => 400 ) );
		}
		if ( 'pending' === $next_status && ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền gửi duyệt.', array( 'status' => 403 ) );
		}
		if ( 'pending' !== $next_status && ! current_user_can( 'edit_others_posts' ) ) {
			return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền phê duyệt, từ chối hoặc xuất bản.', array( 'status' => 403 ) );
		}
		$clean_note = sanitize_text_field( $note );
		if ( 'rejected' === $next_status && '' === trim( $clean_note ) ) {
			return new WP_Error( 'pgd_missing_note', 'Vui lòng nhập lý do từ chối.', array( 'status' => 400 ) );
		}

		$post_status = 'published' === $next_status ? 'publish' : ( 'pending' === $next_status ? 'pending' : 'draft' );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $post_status,
			)
		);
		update_post_meta( $id, '_pgd_workflow_status', $next_status );
		update_post_meta( $id, '_pgd_review_note', 'pending' === $next_status ? '' : $clean_note );
		return self::get_by_id( $id );
	}

	public static function update_schedule( $id, $publish_at, $unpublish_at ) {
		$id   = absint( $id );
		$post = get_post( $id );
		if ( ! $post || 'post' !== $post->post_type ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
		}
		$pub   = sanitize_text_field( $publish_at );
		$unpub = sanitize_text_field( $unpublish_at );
		update_post_meta( $id, '_pgd_publish_at', $pub );
		update_post_meta( $id, '_pgd_unpublish_at', $unpub );

		if ( '' !== $pub ) {
			try {
				$tz        = wp_timezone();
				$target_dt = new DateTimeImmutable( str_replace( 'T', ' ', $pub ), $tz );
				$now_dt    = current_datetime();
				$is_future = $target_dt->getTimestamp() > $now_dt->getTimestamp();

				$mysql_local = $target_dt->format( 'Y-m-d H:i:s' );
				$mysql_gmt   = $target_dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );

				wp_update_post(
					array(
						'ID'            => $id,
						'post_date'     => $mysql_local,
						'post_date_gmt' => $mysql_gmt,
						'edit_date'     => true,
						'post_status'   => $is_future ? 'future' : 'publish',
					)
				);

				update_post_meta( $id, '_pgd_workflow_status', $is_future ? 'approved' : 'published' );
			} catch ( Exception $e ) {
				return new WP_Error( 'pgd_invalid_date', 'Định dạng ngày giờ xuất bản không hợp lệ.', array( 'status' => 400 ) );
			}
		}
		return self::get_by_id( $id );
	}

	public static function get_revisions( $article_id = 0 ) {
		$args = array(
			'post_type'      => 'revision',
			'post_status'    => 'inherit',
			'posts_per_page' => 500,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $article_id > 0 ) {
			$args['post_parent'] = absint( $article_id );
		}
		$revs = get_posts( $args );
		$ver_counter = array();
		$ver_map     = array();
		foreach ( array_reverse( $revs ) as $r ) {
			$pid = (int) $r->post_parent;
			if ( ! isset( $ver_counter[ $pid ] ) ) {
				$ver_counter[ $pid ] = 0;
			}
			$ver_map[ (int) $r->ID ] = ++$ver_counter[ $pid ];
		}
		$out  = array();
		foreach ( $revs as $r ) {
			$parent = get_post( (int) $r->post_parent );
			if ( ! $parent || 'post' !== $parent->post_type ) {
				continue;
			}
			$user = get_userdata( (int) $r->post_author );
			$out[] = array(
				'id'              => (int) $r->ID,
				'articleId'       => (int) $parent->ID,
				'versionNumber'   => $ver_map[ (int) $r->ID ] ?? 1,
				'actionLabel'     => wp_is_post_autosave( $r ) ? 'Tự động lưu' : 'Lưu chỉnh sửa',
				'editorName'      => $user ? $user->display_name : 'admin',
				'titleSnapshot'   => $r->post_title,
				'summarySnapshot' => $r->post_excerpt,
				'contentSnapshot' => $r->post_content,
				'workflowStatus'  => $parent->post_status,
				'createdAt'       => $r->post_date,
			);
		}
		return $out;
	}

	public static function restore_revision( $revision_id ) {
		$restored_id = wp_restore_post_revision( absint( $revision_id ) );
		if ( ! $restored_id ) {
			return new WP_Error( 'pgd_restore_failed', 'Không thể khôi phục phiên bản này.', array( 'status' => 400 ) );
		}
		return self::get_by_id( $restored_id );
	}

	public static function seed_defaults_if_empty() {
		self::ensure_default_categories();
		self::migrate_legacy_articles_to_wp_posts();
	}

	private static function sanitize_html_content( $raw ) {
		$allow_styles = function ( $styles ) {
			return array_unique( array_merge( $styles, array( 'font-family', 'font-size', 'text-align', 'text-indent', 'line-height', 'color', 'background-color', 'margin-left', 'padding-left' ) ) );
		};
		add_filter( 'safe_style_css', $allow_styles );
		$allowed_html           = wp_kses_allowed_html( 'post' );
		$allowed_html['video']  = array( 'controls' => true, 'poster' => true, 'src' => true, 'width' => true, 'height' => true, 'preload' => true, 'style' => true );
		$allowed_html['source'] = array( 'src' => true, 'type' => true );
		$clean                  = wp_kses( (string) $raw, $allowed_html );
		remove_filter( 'safe_style_css', $allow_styles );
		return $clean;
	}

	private static function save_post_meta( $post_id, array $data ) {
		$type = sanitize_key( $data['contentType'] ?? 'article' );
		if ( ! in_array( $type, array( 'article', 'event', 'notice', 'document' ), true ) ) {
			$type = 'article';
		}
		$priority = sanitize_key( $data['priority'] ?? 'normal' );
		if ( ! in_array( $priority, array( 'normal', 'urgent' ), true ) ) {
			$priority = 'normal';
		}
		$ev_status = sanitize_key( $data['eventStatus'] ?? 'upcoming' );
		if ( ! isset( self::EVENT_STATUS_LABELS[ $ev_status ] ) ) {
			$ev_status = 'upcoming';
		}

		update_post_meta( $post_id, '_pgd_content_type', $type );
		update_post_meta( $post_id, '_pgd_priority', $priority );
		update_post_meta( $post_id, '_pgd_doc_number', sanitize_text_field( $data['docNumber'] ?? '' ) );
		if ( array_key_exists( 'source', $data ) ) {
			update_post_meta( $post_id, '_pgd_source_name', sanitize_text_field( $data['source'] ?? '' ) );
		}
		if ( array_key_exists( 'sourceUrl', $data ) || array_key_exists( 'sourceHash', $data ) ) {
			$src_url = array_key_exists( 'sourceUrl', $data ) ? esc_url_raw( $data['sourceUrl'] ?? '' ) : (string) get_post_meta( $post_id, '_pgd_source_url', true );
			update_post_meta( $post_id, '_pgd_source_url', $src_url );
			update_post_meta( $post_id, '_pgd_source_hash', $src_url ? hash( 'sha256', $src_url ) : sanitize_text_field( $data['sourceHash'] ?? '' ) );
		}
		if ( array_key_exists( 'crawlSourceId', $data ) ) {
			update_post_meta( $post_id, '_pgd_crawl_source_id', absint( $data['crawlSourceId'] ?? 0 ) );
		}
		update_post_meta( $post_id, '_pgd_published_at_label', sanitize_text_field( $data['publishedAtLabel'] ?? '' ) );
		update_post_meta( $post_id, '_pgd_event_start_date', sanitize_text_field( $data['eventStartDate'] ?? '' ) );
		update_post_meta( $post_id, '_pgd_event_end_date', sanitize_text_field( $data['eventEndDate'] ?? '' ) );
		update_post_meta( $post_id, '_pgd_event_time', sanitize_text_field( $data['eventTime'] ?? '' ) );
		update_post_meta( $post_id, '_pgd_event_location', sanitize_text_field( $data['eventLocation'] ?? '' ) );
		update_post_meta( $post_id, '_pgd_event_status', $ev_status );
		if ( isset( $data['author'] ) ) {
			update_post_meta( $post_id, '_pgd_author_name', sanitize_text_field( $data['author'] ) );
		}
		if ( isset( $data['views'] ) ) {
			update_post_meta( $post_id, '_pgd_views', absint( $data['views'] ) );
		}
		update_post_meta( $post_id, '_pgd_is_featured', ! empty( $data['isFeatured'] ) ? '1' : '0' );
		if ( isset( $data['workflowStatus'] ) ) {
			update_post_meta( $post_id, '_pgd_workflow_status', sanitize_key( $data['workflowStatus'] ) );
		}
		if ( isset( $data['reviewNote'] ) ) {
			update_post_meta( $post_id, '_pgd_review_note', sanitize_text_field( $data['reviewNote'] ) );
		}

		$img_url = esc_url_raw( $data['image'] ?? $data['heroImage'] ?? '' );
		if ( '' !== $img_url ) {
			update_post_meta( $post_id, '_pgd_hero_image', $img_url );
			$att_id = attachment_url_to_postid( $img_url );
			if ( $att_id ) {
				set_post_thumbnail( $post_id, $att_id );
			}
		}
	}

	private static function assign_category_by_slug( $post_id, $slug ) {
		if ( '' === $slug ) {
			return;
		}
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term && isset( self::CATEGORY_LABELS[ $slug ] ) ) {
			$res = wp_insert_term( self::CATEGORY_LABELS[ $slug ], 'category', array( 'slug' => $slug ) );
			if ( ! is_wp_error( $res ) && ! empty( $res['term_id'] ) ) {
				wp_set_post_categories( $post_id, array( (int) $res['term_id'] ), false );
			}
		} elseif ( $term ) {
			wp_set_post_categories( $post_id, array( (int) $term->term_id ), false );
		}
	}

	private static function format_post( WP_Post $post ) {
		$id     = (int) $post->ID;
		$ctype  = get_post_meta( $id, '_pgd_content_type', true ) ?: 'article';
		$cats   = get_the_category( $id );
		$cat    = ! empty( $cats ) ? $cats[0]->slug : '';
		$cat_lb = html_entity_decode( ! empty( $cats ) ? $cats[0]->name : ( self::CATEGORY_LABELS[ $cat ] ?? '' ), ENT_QUOTES, 'UTF-8' );

		$thumb_url = get_the_post_thumbnail_url( $id, 'full' ) ?: (string) get_post_meta( $id, '_pgd_hero_image', true );
		$author    = (string) get_post_meta( $id, '_pgd_author_name', true );
		if ( '' === $author ) {
			$u      = get_userdata( (int) $post->post_author );
			$author = $u ? $u->display_name : 'Cổng Thông Tin Điện Tử Xã Phú Giáo';
		}

		$ev_status = get_post_meta( $id, '_pgd_event_status', true ) ?: 'upcoming';
		$wf_status = 'publish' === $post->post_status ? 'published' : ( 'pending' === $post->post_status ? 'pending' : ( get_post_meta( $id, '_pgd_workflow_status', true ) ?: 'draft' ) );
		$pub_label = (string) get_post_meta( $id, '_pgd_published_at_label', true );
		$revs      = wp_get_post_revisions( $id );

		return array(
			'id'               => $id,
			'slug'             => $post->post_name,
			'title'            => $post->post_title,
			'contentType'      => $ctype,
			'priority'         => get_post_meta( $id, '_pgd_priority', true ) ?: 'normal',
			'docNumber'        => (string) get_post_meta( $id, '_pgd_doc_number', true ),
			'category'         => $cat,
			'categoryLabel'    => $cat_lb,
			'summary'          => $post->post_excerpt ?: $post->post_title,
			'content'          => $post->post_content,
			'image'            => $thumb_url,
			'attachments'      => array(),
			'tags'             => wp_get_post_tags( $id, array( 'fields' => 'names' ) ) ?: array(),
			'readTime'         => '',
			'source'           => (string) get_post_meta( $id, '_pgd_source_name', true ),
			'sourceUrl'        => (string) get_post_meta( $id, '_pgd_source_url', true ),
			'crawlSourceId'    => (int) get_post_meta( $id, '_pgd_crawl_source_id', true ),
			'eventStartDate'   => (string) get_post_meta( $id, '_pgd_event_start_date', true ),
			'eventEndDate'     => (string) get_post_meta( $id, '_pgd_event_end_date', true ),
			'eventTime'        => (string) get_post_meta( $id, '_pgd_event_time', true ),
			'eventLocation'    => (string) get_post_meta( $id, '_pgd_event_location', true ),
			'eventStatus'      => $ev_status,
			'eventStatusLabel' => self::EVENT_STATUS_LABELS[ $ev_status ] ?? 'Sắp diễn ra',
			'author'           => $author,
			'views'            => (int) get_post_meta( $id, '_pgd_views', true ),
			'isFeatured'       => '1' === get_post_meta( $id, '_pgd_is_featured', true ),
			'workflowStatus'   => $wf_status,
			'statusLabel'      => self::STATUS_LABELS[ $wf_status ] ?? $wf_status,
			'reviewNote'       => (string) get_post_meta( $id, '_pgd_review_note', true ),
			'publishAt'        => (string) get_post_meta( $id, '_pgd_publish_at', true ),
			'unpublishAt'      => (string) get_post_meta( $id, '_pgd_unpublish_at', true ),
			'publishedAt'      => '' !== $pub_label ? $pub_label : get_the_date( 'd/m/Y', $post ),
			'postDateTs'       => (int) get_post_timestamp( $post ),
			'versionNumber'    => is_array( $revs ) ? count( $revs ) + 1 : 1,
			'createdAt'        => $post->post_date,
			'updatedAt'        => $post->post_modified,
		);
	}
}
