<?php
/**
 * Module 5: Thu thập tin bài tự động (Crawling) - Engine, Scheduler & Logs.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Crawl_Engine {

	const CRON_HOOK        = 'pgd_crawl_module_cron';
	const CRON_POLL_HOOK   = 'pgd_crawl_apify_poll_cron';
	const APIFY_RUN_TTL    = DAY_IN_SECONDS;
	const MAX_NEW_PER_RUN  = 5;
	const FETCH_POOL_LIMIT = 20;

	const INTERVAL_SECONDS = array(
		'manual' => 0,
		'15min'  => 900,
		'30min'  => 1800,
		'hourly' => 3600,
		'6hours' => 21600,
		'daily'  => 86400,
	);

	const UNIT_SECONDS = array(
		'minutes' => 60,
		'hours'   => 3600,
		'days'    => 86400,
		'weeks'   => 604800,
	);

	const CATEGORY_KEYS = array( 'chinh-quyen', 'kinh-te', 'van-hoa', 'xa-hoi' );

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_cron_intervals' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_due_sources' ) );
		add_action( self::CRON_POLL_HOOK, array( __CLASS__, 'poll_apify_source' ) );
		self::seed_default_sources();
		self::ensure_cron_scheduled();
	}

	public static function register_cron_intervals( $schedules ) {
		$schedules['pgd_5min'] = array(
			'interval' => 300,
			'display'  => 'Mỗi 5 phút (Phú Giáo Crawler)',
		);
		return $schedules;
	}

	public static function ensure_cron_scheduled() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'pgd_5min', self::CRON_HOOK );
		}
	}

	private static function schedule_apify_poll( $source_id ) {
		$args = array( absint( $source_id ) );
		if ( ! wp_next_scheduled( self::CRON_POLL_HOOK, $args ) ) {
			wp_schedule_single_event( time() + 60, self::CRON_POLL_HOOK, $args );
		}
	}

	public static function seed_default_sources() {
		// Nguồn mặc định được chọn trực tiếp từ form "+ Thêm nguồn tin" nếu chưa có trong DB.
	}

	public static function get_sources() {
		global $wpdb;
		$table = PGD_Crawl_DB::sources_table();
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC", ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_source' ), $rows ) : array();
	}

	public static function get_source( $id ) {
		global $wpdb;
		$table = PGD_Crawl_DB::sources_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_source( $row ) : null;
	}

	public static function create_source( array $data ) {
		global $wpdb;
		$clean = self::sanitize_source( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$cfg                  = json_decode( (string) $clean['schedule_config'], true ) ?: array();
		$clean['next_run_at'] = self::calc_next_run( $clean['schedule_interval'], $cfg );
		$wpdb->insert( PGD_Crawl_DB::sources_table(), $clean );
		return self::get_source( (int) $wpdb->insert_id );
	}

	public static function update_source( $id, array $data ) {
		global $wpdb;
		$id      = absint( $id );
		$current = self::get_source( $id );
		if ( ! $current ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy nguồn thu thập.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize_source( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$cfg                  = json_decode( (string) $clean['schedule_config'], true ) ?: array();
		$clean['next_run_at'] = self::calc_next_run( $clean['schedule_interval'], $cfg );
		$wpdb->update( PGD_Crawl_DB::sources_table(), $clean, array( 'id' => $id ) );
		return self::get_source( $id );
	}

	public static function delete_source( $id ) {
		global $wpdb;
		$id = absint( $id );
		$wpdb->delete( PGD_Crawl_DB::sources_table(), array( 'id' => $id ), array( '%d' ) );
		$wpdb->delete( PGD_Crawl_DB::logs_table(), array( 'source_id' => $id ), array( '%d' ) );
		return true;
	}

	public static function get_logs( $source_id = 0, $limit = 100 ) {
		global $wpdb;
		$table = PGD_Crawl_DB::logs_table();
		$limit = max( 1, min( 500, absint( $limit ) ) );
		if ( $source_id > 0 ) {
			$sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE source_id = %d ORDER BY id DESC LIMIT %d", absint( $source_id ), $limit );
		} else {
			$sql = $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}
		return array_map(
			function ( $r ) {
				return array(
					'id'            => (int) $r['id'],
					'sourceId'      => (int) $r['source_id'],
					'sourceName'    => (string) $r['source_name'],
					'status'        => (string) $r['status'],
					'fetchedCount'  => (int) $r['fetched_count'],
					'insertedCount' => (int) $r['inserted_count'],
					'skippedCount'  => (int) $r['skipped_count'],
					'errorMessage'  => (string) ( $r['error_message'] ?? '' ),
					'createdAt'     => (string) $r['created_at'],
				);
			},
			$rows
		);
	}

	public static function run_due_sources() {
		$now     = self::now_mysql();
		$sources = self::get_sources();
		foreach ( $sources as $src ) {
			if ( ! $src['isActive'] || 'manual' === $src['scheduleInterval'] ) {
				continue;
			}
			if ( empty( $src['nextRunAt'] ) || $src['nextRunAt'] <= $now ) {
				self::run_source( $src['id'] );
			}
		}
	}

	public static function run_all_active() {
		$results = array();
		foreach ( self::get_sources() as $src ) {
			if ( $src['isActive'] ) {
				$results[] = self::run_source( $src['id'] );
			}
		}
		return $results;
	}

	public static function run_source( $source_id ) {
		if ( ! class_exists( 'PGD_Article_Repo' ) ) {
			return new WP_Error( 'pgd_missing_dep', 'Vui lòng kích hoạt plugin "Quản trị tin bài, thông báo, văn bản" để lưu bài viết thu thập.', array( 'status' => 500 ) );
		}

		$src = self::get_source( $source_id );
		if ( ! $src ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy nguồn thu thập.', array( 'status' => 404 ) );
		}

		if ( 'facebook_apify' === $src['sourceType'] ) {
			return self::start_apify_run( $src );
		}

		$items = self::fetch_items_for_source( $src );
		if ( is_wp_error( $items ) ) {
			return self::record_error( $src, $items->get_error_message() );
		}

		return self::import_items( $src, $items );
	}

	public static function poll_apify_source( $source_id ) {
		$src = self::get_source( $source_id );
		if ( ! $src ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy nguồn thu thập.', array( 'status' => 404 ) );
		}
		$pending = get_transient( 'pgd_apify_run_' . $src['id'] );
		if ( ! is_array( $pending ) || empty( $pending['runId'] ) ) {
			return array(
				'sourceId'   => $src['id'],
				'sourceName' => $src['name'],
				'status'     => 'idle',
			);
		}

		$run_url = add_query_arg(
			array( 'token' => $src['apiToken'] ),
			'https://api.apify.com/v2/actor-runs/' . rawurlencode( $pending['runId'] )
		);
		$resp = wp_remote_get( $run_url, array( 'timeout' => 30 ) );
		if ( is_wp_error( $resp ) ) {
			self::schedule_apify_poll( $src['id'] );
			return array(
				'sourceId'   => $src['id'],
				'sourceName' => $src['name'],
				'status'     => 'running',
			);
		}

		$body       = json_decode( wp_remote_retrieve_body( $resp ), true );
		$run_data   = $body['data'] ?? array();
		$run_status = strtoupper( (string) ( $run_data['status'] ?? '' ) );
		if ( in_array( $run_status, array( 'READY', 'RUNNING' ), true ) ) {
			self::schedule_apify_poll( $src['id'] );
			return array(
				'sourceId'   => $src['id'],
				'sourceName' => $src['name'],
				'status'     => 'running',
			);
		}

		if ( 'SUCCEEDED' !== $run_status ) {
			delete_transient( 'pgd_apify_run_' . $src['id'] );
			return self::record_error( $src, 'Apify kết thúc với trạng thái: ' . ( $run_status ?: 'UNKNOWN' ) );
		}

		$dataset_id = $run_data['defaultDatasetId'] ?? $pending['datasetId'] ?? '';
		$max_new    = self::get_max_items( $src );
		$items_url  = add_query_arg(
			array(
				'token' => $src['apiToken'],
				'clean' => 'true',
				'limit' => $max_new,
			),
			'https://api.apify.com/v2/datasets/' . rawurlencode( $dataset_id ) . '/items'
		);
		$items_resp = wp_remote_get( $items_url, array( 'timeout' => 90 ) );
		if ( is_wp_error( $items_resp ) ) {
			$items_resp = wp_remote_get( $items_url, array( 'timeout' => 90 ) );
		}
		if ( is_wp_error( $items_resp ) ) {
			return self::record_error( $src, $items_resp->get_error_message() );
		}
		$posts = json_decode( wp_remote_retrieve_body( $items_resp ), true );
		if ( ! is_array( $posts ) ) {
			return self::record_error( $src, 'Không đọc được dữ liệu dataset từ Apify.' );
		}

		$items = self::map_apify_posts( $src, $posts );
		$result = self::import_items( $src, $items );
		if ( ! empty( $result['status'] ) && 'success' === $result['status'] ) {
			delete_transient( 'pgd_apify_run_' . $src['id'] );
		}
		return $result;
	}

	private static function format_user_error( $err_msg ) {
		$raw = trim( (string) $err_msg );
		if ( '' === $raw ) {
			return 'Đã xảy ra lỗi không xác định khi thu thập tin.';
		}
		if ( false !== stripos( $raw, 'cURL error 28' ) || false !== stripos( $raw, 'timed out' ) || false !== stripos( $raw, 'timeout' ) ) {
			if ( false !== stripos( $raw, 'SSL' ) ) {
				return 'Kết nối bảo mật (SSL) tới máy chủ nguồn bị quá thời gian chờ. Vui lòng thử lại sau ít phút.';
			}
			return 'Kết nối tới nguồn tin bị quá thời gian chờ do mạng chậm hoặc máy chủ phản hồi lâu. Vui lòng thử lại sau.';
		}
		if ( false !== stripos( $raw, 'cURL error 6' ) || false !== stripos( $raw, 'Could not resolve host' ) ) {
			return 'Không tìm thấy địa chỉ máy chủ nguồn tin. Vui lòng kiểm tra lại đường dẫn URL hoặc kết nối mạng.';
		}
		if ( false !== stripos( $raw, 'cURL error 7' ) || false !== stripos( $raw, 'Failed to connect' ) ) {
			return 'Không thể kết nối tới máy chủ nguồn tin. Máy chủ có thể đang bảo trì hoặc tạm thời gián đoạn.';
		}
		if ( false !== stripos( $raw, 'cURL error 35' ) || false !== stripos( $raw, 'cURL error 60' ) || false !== stripos( $raw, 'SSL certificate' ) ) {
			return 'Lỗi chứng chỉ bảo mật (SSL) khi kết nối tới nguồn tin.';
		}
		if ( false !== stripos( $raw, 'cURL error' ) ) {
			return 'Lỗi kết nối mạng khi lấy dữ liệu từ nguồn tin. Vui lòng thử lại sau.';
		}
		if ( false !== stripos( $raw, 'Apify kết thúc với trạng thái:' ) ) {
			return 'Quá trình lấy bài viết Facebook trên Apify không thành công. Vui lòng thử lại sau.';
		}
		if ( false !== stripos( $raw, 'HTTP 401' ) || false !== stripos( $raw, 'HTTP 403' ) || false !== stripos( $raw, 'Invalid token' ) ) {
			return 'Mã Apify API Token không hợp lệ hoặc đã hết quyền truy cập.';
		}
		if ( false !== stripos( $raw, 'credit' ) || false !== stripos( $raw, 'usage' ) || false !== stripos( $raw, 'exceeded' ) ) {
			return 'Tài khoản Apify đã hết hạn mức sử dụng trong tháng.';
		}
		return $raw;
	}

	private static function record_error( array $src, $err_msg ) {
		global $wpdb;
		$err_msg  = self::format_user_error( $err_msg );
		$now      = self::now_mysql();
		$next     = self::calc_next_run( $src['scheduleInterval'], $src['scheduleConfig'] ?? array() );
		$failures = (int) $src['consecutiveFailures'] + 1;
		$wpdb->update(
			PGD_Crawl_DB::sources_table(),
			array(
				'last_run_at'          => $now,
				'next_run_at'          => $next,
				'last_status'          => 'error',
				'last_error'           => $err_msg,
				'consecutive_failures' => $failures,
			),
			array( 'id' => $src['id'] )
		);
		self::insert_log( $src['id'], $src['name'], 'error', 0, 0, 0, $err_msg );
		return array(
			'sourceId'      => $src['id'],
			'sourceName'    => $src['name'],
			'status'        => 'error',
			'fetchedCount'  => 0,
			'insertedCount' => 0,
			'skippedCount'  => 0,
			'errorMessage'  => $err_msg,
		);
	}

	private static function import_items( array $src, array $items ) {
		global $wpdb;
		$now      = self::now_mysql();
		$next     = self::calc_next_run( $src['scheduleInterval'], $src['scheduleConfig'] ?? array() );
		$fetched       = count( $items );
		$inserted      = 0;
		$skipped       = 0;
		$create_errors = array();

		$from_ts  = self::get_from_timestamp( $src );
		$max_new  = self::get_max_items( $src );

		foreach ( $items as $item ) {
			if ( $from_ts > 0 && ! empty( $item['publishedTs'] ) && (int) $item['publishedTs'] < $from_ts ) {
				++$skipped;
				continue;
			}
			$title      = trim( (string) ( $item['title'] ?? '' ) );
			$source_url = trim( (string) ( $item['sourceUrl'] ?? '' ) );
			if ( '' === $title ) {
				++$skipped;
				continue;
			}
			if ( PGD_Article_Repo::is_duplicate_source( $source_url, $title ) ) {
				++$skipped;
				continue;
			}

			$downloaded_imgs = array();
			$raw_imgs        = ! empty( $item['images'] ) && is_array( $item['images'] ) ? $item['images'] : ( ! empty( $item['image'] ) ? array( $item['image'] ) : array() );
			foreach ( $raw_imgs as $r_img ) {
				$local_img = self::download_image_to_media( $r_img, $title );
				if ( '' !== $local_img ) {
					$downloaded_imgs[] = $local_img;
				}
			}
			$downloaded_imgs = array_values( array_unique( $downloaded_imgs ) );
			$image_url = ! empty( $downloaded_imgs ) ? $downloaded_imgs[0] : self::resolve_article_image( '', $title, $src );
			$content   = (string) ( $item['content'] ?? '' );
			$item_src_url = (string) ( $item['sourceUrl'] ?? '' );
			$is_video_post = (bool) preg_match( '/(facebook\.com\/(reel\/|watch\/|[^\/]+\/videos\/)|fb\.watch\/|youtube\.com\/(watch|shorts|embed)|youtu\.be\/)/i', $item_src_url );
			if ( ! $is_video_post && ! empty( $downloaded_imgs ) && false === stripos( $content, '<img' ) ) {
				foreach ( $downloaded_imgs as $d_img ) {
					$content .= "\n<p><img class=\"aligncenter\" src=\"" . esc_url( $d_img ) . '" alt="' . esc_attr( $title ) . '" /></p>';
				}
			}

			$content_type = $src['autoCategorize']
				? self::suggest_content_type( $title, $item['summary'] ?? '', $src['defaultContentType'] )
				: $src['defaultContentType'];
			$category     = 'notice' === $content_type
				? 'chinh-quyen'
				: ( $src['autoCategorize']
					? self::suggest_category( $title . ' ' . ( $item['summary'] ?? '' ), $src['defaultCategory'] )
					: ( in_array( $src['defaultCategory'], self::CATEGORY_KEYS, true ) ? $src['defaultCategory'] : 'xa-hoi' ) );
			$priority     = 'notice' === $content_type
				? self::detect_notice_priority( $title . ' ' . ( $item['summary'] ?? '' ) )
				: 'normal';

			$article_payload = array(
				'title'            => $title,
				'contentType'      => $content_type,
				'priority'         => $priority,
				'category'         => $category,
				'summary'          => $item['summary'] ?? '',
				'content'          => $content,
				'image'            => $image_url,
				'source'           => $src['name'],
				'sourceUrl'        => $source_url,
				'crawlSourceId'    => $src['id'],
				'publishedAtLabel' => $item['publishedAtLabel'] ?? current_time( 'd/m/Y' ),
				'author'           => $src['name'],
				'workflowStatus'   => 'published' === $src['publishMode'] ? 'published' : 'pending',
			);
			if ( 'event' === $content_type ) {
				$article_payload['eventStartDate'] = self::extract_event_date( $title . ' ' . ( $item['summary'] ?? '' ), $article_payload['publishedAtLabel'] );
			}

			$created = PGD_Article_Repo::create( $article_payload, true, true );

			if ( ! is_wp_error( $created ) && ! empty( $created['id'] ) ) {
				$expected_hash = '' !== $source_url ? hash( 'sha256', $source_url ) : '';
				$saved_hash    = '' !== $expected_hash ? (string) get_post_meta( $created['id'], '_pgd_source_hash', true ) : '';
				if ( '' !== $expected_hash && ! hash_equals( $expected_hash, $saved_hash ) ) {
					++$skipped;
					$create_errors[] = 'WordPress không lưu được thông tin nguồn của bài viết.';
					continue;
				}
				++$inserted;
				if ( $inserted >= $max_new ) {
					break;
				}
			} else {
				++$skipped;
				if ( is_wp_error( $created ) ) {
					$create_errors[] = sanitize_text_field( $created->get_error_message() );
				} else {
					$create_errors[] = 'WordPress không xác nhận được bài viết đã lưu.';
				}
			}
		}

		$create_errors = array_values( array_unique( array_filter( $create_errors ) ) );
		$error_message = implode( '; ', array_slice( $create_errors, 0, 3 ) );
		$has_errors    = ! empty( $create_errors );
		$wpdb->update(
			PGD_Crawl_DB::sources_table(),
			array(
				'last_run_at'          => $now,
				'next_run_at'          => $next,
				'last_status'          => $has_errors ? 'error' : 'success',
				'last_error'           => $error_message,
				'consecutive_failures' => $has_errors ? ( (int) $src['consecutiveFailures'] + 1 ) : 0,
			),
			array( 'id' => $src['id'] )
		);
		self::insert_log( $src['id'], $src['name'], $has_errors ? 'error' : 'success', $fetched, $inserted, $skipped, $error_message );

		return array(
			'sourceId'      => $src['id'],
			'sourceName'    => $src['name'],
			'status'        => $has_errors ? 'error' : 'success',
			'fetchedCount'  => $fetched,
			'insertedCount' => $inserted,
			'skippedCount'  => $skipped,
			'errorMessage'  => $error_message,
		);
	}

	private static function fetch_items_for_source( array $src ) {
		if ( 'html' === $src['sourceType'] ) {
			return self::fetch_html_source( $src );
		}
		return self::fetch_rss_source( $src );
	}

	private static function start_apify_run( array $src ) {
		if ( '' === trim( $src['apiToken'] ) ) {
			return self::record_error( $src, 'Chưa cấu hình Apify API Token cho nguồn Facebook.' );
		}
		$endpoint = add_query_arg(
			array( 'token' => $src['apiToken'] ),
			'https://api.apify.com/v2/acts/apify~facebook-posts-scraper/runs'
		);
		$from_date  = trim( (string) ( $src['crawlFromDate'] ?? '' ) );
		$max_new    = self::get_max_items( $src );
		$apify_body = array(
			'startUrls'    => array( array( 'url' => $src['sourceUrl'] ) ),
			'resultsLimit' => $max_new,
		);
		if ( '' !== $from_date ) {
			$apify_body['onlyPostsNewerThan'] = $from_date;
		}
		$post_args = array(
			'timeout' => 60,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $apify_body ),
		);
		$resp = wp_remote_post( $endpoint, $post_args );
		if ( is_wp_error( $resp ) ) {
			$resp = wp_remote_post( $endpoint, $post_args );
		}
		if ( is_wp_error( $resp ) ) {
			return self::record_error( $src, $resp->get_error_message() );
		}
		$code = wp_remote_retrieve_response_code( $resp );
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		$data = $body['data'] ?? array();
		if ( $code < 200 || $code >= 300 || empty( $data['id'] ) ) {
			$msg = is_array( $body ) && ! empty( $body['error']['message'] ) ? $body['error']['message'] : 'Apify trả về mã lỗi HTTP ' . $code;
			return self::record_error( $src, $msg );
		}

		$run_state = array(
			'runId'     => $data['id'],
			'datasetId' => $data['defaultDatasetId'] ?? '',
		);
		$run_key = 'pgd_apify_run_' . $src['id'];
		set_transient( $run_key, $run_state, self::APIFY_RUN_TTL );
		$stored_state = get_transient( $run_key );
		if ( ! is_array( $stored_state ) || $data['id'] !== ( $stored_state['runId'] ?? '' ) ) {
			$result          = self::record_error( $src, 'Apify đã khởi chạy nhưng WordPress không lưu được trạng thái theo dõi. Mã tiến trình: ' . $data['id'] );
			$result['runId'] = $data['id'];
			return $result;
		}
		self::schedule_apify_poll( $src['id'] );

		return array(
			'sourceId'   => $src['id'],
			'sourceName' => $src['name'],
			'status'     => 'running',
			'runId'      => $data['id'],
		);
	}

	private static function map_apify_posts( array $src, array $body ) {

		$items = array();
		foreach ( $body as $post ) {
			if ( ! is_array( $post ) ) {
				continue;
			}
			$text  = trim( (string) ( $post['text'] ?? $post['message'] ?? '' ) );
			$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ) ) );
			$title = ! empty( $lines ) ? wp_html_excerpt( $lines[0], 480, '...' ) : ( 'Bài viết từ ' . $src['name'] );

			$imgs    = self::extract_apify_images( $post );
			$ts      = ! empty( $post['time'] ) ? strtotime( $post['time'] ) : ( ! empty( $post['timestamp'] ) ? (int) $post['timestamp'] : time() );
			$items[] = array(
				'title'            => $title,
				'summary'          => wp_html_excerpt( wp_strip_all_tags( $text ), 220, '...' ),
				'content'          => wpautop( esc_html( $text ) ),
				'image'            => esc_url_raw( $imgs[0] ?? '' ),
				'images'           => $imgs,
				'sourceUrl'        => esc_url_raw( $post['url'] ?? $post['postUrl'] ?? $post['facebookUrl'] ?? $src['sourceUrl'] ),
				'publishedTs'      => $ts,
				'publishedAtLabel' => wp_date( 'd/m/Y', $ts ),
			);
		}
		return $items;
	}

	private static function extract_apify_images( array $post ) {
		$candidates = array(
			$post['topImage'] ?? '',
			$post['thumbnailUrl'] ?? '',
			$post['image'] ?? '',
		);
		foreach ( array( 'images', 'photos' ) as $k ) {
			if ( ! empty( $post[ $k ] ) && is_array( $post[ $k ] ) ) {
				foreach ( $post[ $k ] as $u ) {
					$candidates[] = $u;
				}
			}
		}
		if ( ! empty( $post['media'] ) && is_array( $post['media'] ) ) {
			foreach ( $post['media'] as $m ) {
				if ( ! is_array( $m ) ) {
					continue;
				}
				$candidates[] = $m['photo_image']['uri'] ?? '';
				$candidates[] = $m['image']['uri'] ?? '';
				$candidates[] = $m['viewer_image']['uri'] ?? '';
				$candidates[] = $m['thumbnail'] ?? '';
				$candidates[] = $m['src'] ?? '';
				if ( ! empty( $m['url'] ) && preg_match( '/\.(jpe?g|png|webp|gif)(\?|$)/i', (string) $m['url'] ) ) {
					$candidates[] = $m['url'];
				}
			}
		}
		if ( ! empty( $post['attachments'] ) && is_array( $post['attachments'] ) ) {
			foreach ( $post['attachments'] as $att ) {
				if ( ! is_array( $att ) ) {
					continue;
				}
				$candidates[] = $att['image'] ?? '';
				$candidates[] = $att['thumbnail'] ?? '';
				$candidates[] = $att['media']['image']['src'] ?? '';
			}
		}
		$valid = array();
		foreach ( $candidates as $url ) {
			if ( is_string( $url ) && '' !== trim( $url ) && 0 === strpos( trim( $url ), 'http' ) ) {
				$valid[] = esc_url_raw( trim( $url ) );
			}
		}
		return array_slice( array_values( array_unique( $valid ) ), 0, 6 );
	}

	private static function fetch_rss_source( array $src ) {
		$resp = wp_remote_get( $src['sourceUrl'], array( 'timeout' => 30 ) );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}
		$code = wp_remote_retrieve_response_code( $resp );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'pgd_http_error', 'Nguồn RSS trả về mã lỗi HTTP ' . $code );
		}

		$xml_str = wp_remote_retrieve_body( $resp );
		libxml_use_internal_errors( true );
		$xml = simplexml_load_string( $xml_str, 'SimpleXMLElement', LIBXML_NOCDATA );
		libxml_clear_errors();
		if ( ! $xml ) {
			return new WP_Error( 'pgd_rss_parse', 'Không thể phân tích cú pháp XML/RSS từ nguồn này.' );
		}

		$raw_items = array();
		if ( isset( $xml->channel->item ) ) {
			foreach ( $xml->channel->item as $it ) {
				$raw_items[] = $it;
			}
		} elseif ( isset( $xml->entry ) ) {
			foreach ( $xml->entry as $it ) {
				$raw_items[] = $it;
			}
		}

		$from_ts    = self::get_from_timestamp( $src );
		$max_new    = self::get_max_items( $src );
		$pool_limit = max( self::FETCH_POOL_LIMIT, min( 200, $max_new * 2 ) );
		$pool       = $from_ts > 0 ? $raw_items : array_slice( $raw_items, 0, $pool_limit );
		$items   = array();
		foreach ( $pool as $it ) {
			$pub_raw = (string) ( $it->pubDate ?? $it->updated ?? $it->published ?? '' );
			$ts      = $pub_raw ? strtotime( $pub_raw ) : time();
			if ( $from_ts > 0 && $ts && $ts < $from_ts ) {
				continue;
			}
			$ns_content = $it->children( 'http://purl.org/rss/1.0/modules/content/' );
			$ns_media   = $it->children( 'http://search.yahoo.com/mrss/' );

			$title   = trim( (string) ( $it->title ?? '' ) );
			$link    = trim( (string) ( $it->link['href'] ?? $it->link ?? '' ) );
			$desc    = (string) ( $it->description ?? $it->summary ?? '' );
			$encoded = (string) ( $ns_content->encoded ?? $it->content ?? '' );
			$html    = '' !== trim( $encoded ) ? $encoded : $desc;

			$img = '';
			if ( isset( $it->enclosure['url'] ) ) {
				$img = (string) $it->enclosure['url'];
			} elseif ( isset( $ns_media->content['url'] ) ) {
				$img = (string) $ns_media->content['url'];
			} elseif ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m ) ) {
				$img = $m[1];
			}

			if ( '' !== trim( $src['contentSelector'] ) && '' !== $link ) {
				$detail = self::extract_html_detail( $link, $src['contentSelector'] );
				if ( ! empty( $detail['content'] ) ) {
					$html = $detail['content'];
				}
				if ( '' === $img && ! empty( $detail['image'] ) ) {
					$img = $detail['image'];
				}
			}

			$items[] = array(
				'title'            => wp_strip_all_tags( $title ),
				'summary'          => wp_html_excerpt( wp_strip_all_tags( $desc ?: $html ), 220, '...' ),
				'content'          => self::clean_crawled_html( $html ),
				'image'            => esc_url_raw( $img ),
				'sourceUrl'        => esc_url_raw( $link ),
				'publishedTs'      => $ts ?: time(),
				'publishedAtLabel' => wp_date( 'd/m/Y', $ts ?: time() ),
			);
		}
		return $items;
	}

	private static function fetch_html_source( array $src ) {
		$from_ts   = self::get_from_timestamp( $src );
		$max_new   = self::get_max_items( $src );
		$max_links = max( 12, min( 200, $max_new * 2 ) );
		$max_pages = ( $from_ts > 0 || $max_links > 20 ) ? 5 : 1;

		$all_links    = array();
		$visited_urls = array();
		$page_url     = $src['sourceUrl'];

		for ( $p = 0; $p < $max_pages && '' !== $page_url; $p++ ) {
			if ( isset( $visited_urls[ $page_url ] ) ) {
				break;
			}
			$visited_urls[ $page_url ] = true;

			$resp = wp_remote_get( $page_url, array( 'timeout' => 30 ) );
			if ( is_wp_error( $resp ) ) {
				if ( 0 === $p ) {
					return $resp;
				}
				break;
			}
			$code = wp_remote_retrieve_response_code( $resp );
			if ( $code < 200 || $code >= 300 ) {
				if ( 0 === $p ) {
					return new WP_Error( 'pgd_http_error', 'Website trả về mã lỗi HTTP ' . $code );
				}
				break;
			}

			$html       = wp_remote_retrieve_body( $resp );
			$page_links = self::extract_links_from_html( $html, $page_url, $src['itemSelector'] );
			$all_links  = array_values( array_unique( array_merge( $all_links, $page_links ) ) );
			if ( count( $all_links ) >= $max_links || $from_ts <= 0 ) {
				break;
			}
			$page_url = self::extract_next_page_url( $html, $page_url );
		}

		if ( empty( $all_links ) ) {
			return new WP_Error( 'pgd_no_links', 'Không tìm thấy liên kết bài viết nào theo selector đã cấu hình.' );
		}

		$items = array();
		foreach ( array_slice( $all_links, 0, $max_links ) as $link ) {
			$detail = self::extract_html_detail( $link, $src['contentSelector'] );
			if ( empty( $detail['title'] ) ) {
				continue;
			}
			$pub_ts = (int) ( $detail['publishedTs'] ?? 0 );
			if ( $from_ts > 0 && $pub_ts > 0 && $pub_ts < $from_ts ) {
				continue;
			}
			$items[] = array(
				'title'            => $detail['title'],
				'summary'          => wp_html_excerpt( wp_strip_all_tags( $detail['content'] ), 220, '...' ),
				'content'          => $detail['content'],
				'image'            => $detail['image'],
				'sourceUrl'        => $link,
				'publishedTs'      => $pub_ts ?: time(),
				'publishedAtLabel' => $detail['publishedAtLabel'] ?? current_time( 'd/m/Y' ),
			);
		}
		return $items;
	}

	private static function extract_links_from_html( $html, $base_url, $selector ) {
		$dom = new DOMDocument();
		@$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		$xpath     = new DOMXPath( $dom );
		$query     = self::selector_to_xpath( $selector, "//a[contains(@href,'/ctfull/')] | //article//a[@href] | //h2//a[@href] | //h3//a[@href]" );
		$nodes     = @$xpath->query( $query );
		$parts     = wp_parse_url( $base_url );
		$base_host = strtolower( (string) ( $parts['host'] ?? '' ) );
		$root      = ( $parts['scheme'] ?? 'https' ) . '://' . $base_host;
		$links     = array();
		if ( $nodes ) {
			foreach ( $nodes as $node ) {
				if ( ! ( $node instanceof DOMElement ) ) {
					continue;
				}
				$href = trim( $node->getAttribute( 'href' ) );
				if ( ! $href || 0 === strpos( $href, '#' ) || 0 === stripos( $href, 'javascript:' ) || 0 === stripos( $href, 'mailto:' ) ) {
					continue;
				}
				if ( 0 !== strpos( $href, 'http' ) ) {
					$href = $root . '/' . ltrim( $href, '/' );
				}
				$link_host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
				if ( '' === trim( (string) $selector ) ) {
					if ( '' !== $base_host && $link_host !== $base_host ) {
						continue;
					}
					if ( false !== strpos( $href, '/van-ban/' ) ) {
						continue;
					}
				}
				$links[] = esc_url_raw( $href );
			}
		}
		return array_values( array_unique( array_filter( $links ) ) );
	}

	private static function extract_html_detail( $url, $content_selector = '' ) {
		$resp = wp_remote_get( $url, array( 'timeout' => 25 ) );
		if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) >= 400 ) {
			return array();
		}
		$html  = wp_remote_retrieve_body( $resp );
		$parts = wp_parse_url( $url );
		$root  = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' );

		$dom = new DOMDocument();
		@$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		$xpath = new DOMXPath( $dom );

		$title = '';
		foreach ( array( '//*[contains(@class,"title_news")]//h1', '//*[contains(@class,"title_news")]//h2', '//*[contains(@class,"title-detail")]', '//article//h1', '//main//h1', '//h1', '//title' ) as $tq ) {
			$tn = @$xpath->query( $tq )->item( 0 );
			if ( $tn && '' !== trim( $tn->textContent ) ) {
				$title = trim( $tn->textContent );
				break;
			}
		}

		$og_img = $xpath->query( '//meta[@property="og:image"]/@content' )->item( 0 );
		$image  = $og_img ? trim( $og_img->nodeValue ) : '';

		$content_node = null;
		if ( '' !== trim( (string) $content_selector ) ) {
			$content_node = @$xpath->query( self::selector_to_xpath( $content_selector, '//article' ) )->item( 0 );
		} else {
			foreach ( array( '//*[contains(@class,"qicontentdetail")]', '//*[contains(@class,"fck_detail")]', '//*[contains(@class,"detail-content")]', '//*[contains(@class,"entry-content")]', '//article', '//div[contains(@class,"content")]', '//main' ) as $cq ) {
				$cn = @$xpath->query( $cq )->item( 0 );
				if ( $cn ) {
					$content_node = $cn;
					break;
				}
			}
		}

		$content_html = '';
		if ( $content_node ) {
			$junk_nodes = @$xpath->query( './/script | .//style | .//button | .//form | .//nav | .//*[contains(@class,"action_bar") or contains(@class,"congcu") or contains(@class,"share") or contains(@class,"breadcrumb") or contains(@class,"related") or contains(@class,"comment")]', $content_node );
			if ( $junk_nodes ) {
				foreach ( $junk_nodes as $jn ) {
					if ( $jn->parentNode ) {
						$jn->parentNode->removeChild( $jn );
					}
				}
			}
			foreach ( $content_node->childNodes as $child ) {
				$content_html .= $dom->saveHTML( $child );
			}
		}
		if ( '' !== $content_html ) {
			$content_html = preg_replace_callback(
				'/(<(?:img|video|source)[^>]+(?:src|poster)=["\'])(\/[^"\']+)(["\'])/i',
				function ( $m ) use ( $root ) {
					return $m[1] . $root . $m[2] . $m[3];
				},
				$content_html
			);
		}
		if ( ( '' === $image || false !== stripos( $image, 'logohcm.png' ) ) && preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content_html, $m ) ) {
			$image = $m[1];
		}
		if ( '' !== $image && 0 === strpos( $image, '/' ) ) {
			$image = $root . $image;
		}
		$clean_content = self::clean_crawled_html( $content_html );
		$plain_len     = mb_strlen( trim( wp_strip_all_tags( $clean_content ) ), 'UTF-8' );
		if ( $plain_len < 40 && false === stripos( $clean_content, '<video' ) ) {
			return array();
		}
		$pub_ts = self::extract_html_publish_ts( $xpath );
		return array(
			'title'            => wp_strip_all_tags( $title ),
			'image'            => esc_url_raw( $image ),
			'content'          => $clean_content,
			'publishedTs'      => $pub_ts,
			'publishedAtLabel' => $pub_ts ? wp_date( 'd/m/Y', $pub_ts ) : current_time( 'd/m/Y' ),
		);
	}

	private static function get_max_items( array $src ) {
		$raw = isset( $src['maxItems'] ) ? (int) $src['maxItems'] : self::MAX_NEW_PER_RUN;
		if ( $raw <= 0 ) {
			return 100;
		}
		return min( 200, $raw );
	}

	private static function get_from_timestamp( array $src ) {
		$d = trim( (string) ( $src['crawlFromDate'] ?? '' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
			return 0;
		}
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $d . ' 00:00:00', wp_timezone() );
		return $dt ? $dt->getTimestamp() : 0;
	}

	private static function extract_html_publish_ts( DOMXPath $xpath ) {
		$meta_queries = array(
			'//meta[@property="article:published_time"]/@content',
			'//meta[@name="pubdate"]/@content',
			'//meta[@name="publishdate"]/@content',
			'//time/@datetime',
		);
		foreach ( $meta_queries as $mq ) {
			$node = @$xpath->query( $mq )->item( 0 );
			if ( $node && '' !== trim( $node->nodeValue ) ) {
				$ts = strtotime( trim( $node->nodeValue ) );
				if ( $ts ) {
					return $ts;
				}
			}
		}
		$text_queries = array(
			'//*[contains(@class,"date") or contains(@class,"time") or contains(@class,"ngay") or contains(@class,"meta")]',
			'//*[contains(@class,"title_news")]',
			'//time',
		);
		foreach ( $text_queries as $tq ) {
			$nodes = @$xpath->query( $tq );
			if ( ! $nodes ) {
				continue;
			}
			foreach ( $nodes as $n ) {
				if ( preg_match( '/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](20\d{2})\b/', $n->textContent, $m ) ) {
					$dt = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', sprintf( '%04d-%02d-%02d 00:00:00', (int) $m[3], (int) $m[2], (int) $m[1] ), wp_timezone() );
					if ( $dt ) {
						return $dt->getTimestamp();
					}
				}
			}
		}
		return 0;
	}

	private static function extract_next_page_url( $html, $current_url ) {
		$dom = new DOMDocument();
		@$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		$xpath = new DOMXPath( $dom );
		$node  = @$xpath->query( '//a[@rel="next" or contains(@class,"next") or normalize-space(.)="»" or normalize-space(.)="›" or contains(translate(normalize-space(.), "TRANGSAU", "trangsau"), "trang sau") or contains(translate(normalize-space(.), "TIẾP", "tiếp"), "tiếp")]' )->item( 0 );
		if ( ! ( $node instanceof DOMElement ) ) {
			return '';
		}
		$href = trim( $node->getAttribute( 'href' ) );
		if ( '' === $href || '#' === $href || 0 === stripos( $href, 'javascript:' ) ) {
			return '';
		}
		if ( 0 !== strpos( $href, 'http' ) ) {
			$parts = wp_parse_url( $current_url );
			$root  = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' );
			$href  = $root . '/' . ltrim( $href, '/' );
		}
		return esc_url_raw( $href );
	}

	private static function selector_to_xpath( $selector, $fallback ) {
		$sel = trim( (string) $selector );
		if ( '' === $sel ) {
			return $fallback;
		}
		if ( 0 === strpos( $sel, '//' ) ) {
			return $sel;
		}
		if ( 0 === strpos( $sel, '.' ) ) {
			$cls = substr( $sel, 1 );
			return "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]";
		}
		if ( 0 === strpos( $sel, '#' ) ) {
			$id = substr( $sel, 1 );
			return "//*[@id='{$id}']";
		}
		return '//' . preg_replace( '/[^a-zA-Z0-9_-]/', '', $sel );
	}

	private static function clean_crawled_html( $html ) {
		$html = preg_replace( '/<(script|style|iframe|noscript)\b[^>]*>.*?<\/\1>/is', '', (string) $html );
		$html = preg_replace( '/<\/?(section|figure)\b[^>]*>/i', '', $html );
		$html = preg_replace( '/\s+(style|class|id|data-[a-z0-9-]+)=("[^"]*"|\'[^\']*\')/i', '', $html );
		$allowed           = wp_kses_allowed_html( 'post' );
		$allowed['video']  = array( 'controls' => true, 'poster' => true, 'src' => true, 'width' => true, 'height' => true, 'preload' => true, 'style' => true );
		$allowed['source'] = array( 'src' => true, 'type' => true );
		return wp_kses( trim( $html ), $allowed );
	}

	private static function resolve_article_image( $remote_url, $title, array $src ) {
		$remote_url = trim( (string) $remote_url );
		if ( '' !== $remote_url ) {
			$imported = self::download_image_to_media( $remote_url, $title );
			if ( '' !== $imported ) {
				return esc_url_raw( $imported );
			}
		}
		$fallback = trim( (string) ( $src['defaultImage'] ?? '' ) );
		if ( '' === $fallback ) {
			$fallback = trim( (string) get_option( 'pgd_crawl_default_image', '' ) );
		}
		if ( '' === $fallback ) {
			$fallback = self::get_first_media_image();
		}
		return esc_url_raw( $fallback );
	}

	private static function find_existing_media_by_meta( $meta_key, $meta_value ) {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => $meta_key,
				'meta_value'     => $meta_value,
			)
		);
		if ( ! empty( $existing ) ) {
			$url = wp_get_attachment_url( $existing[0] );
			if ( $url ) {
				return (string) $url;
			}
		}
		return '';
	}

	private static function download_image_to_media( $remote_url, $title ) {
		$remote_url = trim( (string) $remote_url );
		if ( '' === $remote_url ) {
			return '';
		}
		$url_hash = md5( $remote_url );
		$by_url   = self::find_existing_media_by_meta( '_pgd_img_url_hash', $url_hash );
		if ( '' !== $by_url ) {
			return $by_url;
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$resp = wp_remote_get(
			$remote_url,
			array(
				'timeout'    => 25,
				'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
			)
		);
		if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) >= 400 ) {
			return '';
		}
		$body = wp_remote_retrieve_body( $resp );
		if ( '' === $body ) {
			return '';
		}
		$file_hash = md5( $body );
		$by_file   = self::find_existing_media_by_meta( '_pgd_img_file_hash', $file_hash );
		if ( '' !== $by_file ) {
			return $by_file;
		}
		$ctype = strtolower( (string) wp_remote_retrieve_header( $resp, 'content-type' ) );
		$ext   = 'jpg';
		if ( false !== strpos( $ctype, 'png' ) ) {
			$ext = 'png';
		} elseif ( false !== strpos( $ctype, 'webp' ) ) {
			$ext = 'webp';
		} elseif ( false !== strpos( $ctype, 'gif' ) ) {
			$ext = 'gif';
		}

		$tmp = wp_tempnam( 'pgd-crawl.' . $ext );
		if ( ! $tmp ) {
			return '';
		}
		$tmp_ext = $tmp . '.' . $ext;
		@rename( $tmp, $tmp_ext );
		file_put_contents( $tmp_ext, $body );

		$file_array = array(
			'name'     => sanitize_title( wp_html_excerpt( $title, 40, '' ) ?: 'crawl-image' ) . '-' . wp_rand( 100, 999 ) . '.' . $ext,
			'tmp_name' => $tmp_ext,
		);
		$att_id = media_handle_sideload( $file_array, 0, $title );
		@unlink( $tmp_ext );
		if ( is_wp_error( $att_id ) ) {
			return '';
		}
		update_post_meta( $att_id, '_pgd_img_url_hash', $url_hash );
		update_post_meta( $att_id, '_pgd_img_file_hash', $file_hash );
		return (string) wp_get_attachment_url( $att_id );
	}

	private static function get_first_media_image() {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'posts_per_page' => 1,
				'post_status'    => 'inherit',
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $existing ) ) {
			$url = wp_get_attachment_url( $existing[0] );
			if ( $url ) {
				return $url;
			}
		}
		return '';
	}

	private static function suggest_content_type( $title, $summary, $default_type ) {
		$norm_title = mb_strtolower( remove_accents( (string) $title ), 'UTF-8' );
		$norm_body  = mb_strtolower( remove_accents( (string) $summary ), 'UTF-8' );

		$notice_kw = array( 'thong bao', 'thu moi', 'cong van', 'ke hoach', 'quyet dinh', 'lich tiep cong dan', 'lich nghi', 'tam ngung', 'tuyen sinh', 'tuyen dung', 'canh bao', 'hoa toc', 'tin khan' );
		$event_kw  = array( 'ngay hoi', 'le hoi', 'hoi thi', 'hoi thao', 'giai viet da', 'giai dua', 'le khai mac', 'le ky niem', 'phien cho', 'trien lam', 'chuong trinh nghe thuat', 'to chuc ngay', 'hoi cho' );

		$notice_score = 0;
		foreach ( $notice_kw as $kw ) {
			if ( false !== strpos( $norm_title, $kw ) ) {
				$notice_score += 2;
			} elseif ( false !== strpos( $norm_body, $kw ) ) {
				++$notice_score;
			}
		}

		$event_score = 0;
		foreach ( $event_kw as $kw ) {
			if ( false !== strpos( $norm_title, $kw ) ) {
				$event_score += 2;
			} elseif ( false !== strpos( $norm_body, $kw ) ) {
				++$event_score;
			}
		}

		if ( $notice_score >= 2 && $notice_score >= $event_score ) {
			return 'notice';
		}
		if ( $event_score >= 2 ) {
			return 'event';
		}
		return $default_type;
	}

	private static function detect_notice_priority( $text ) {
		$norm = mb_strtolower( remove_accents( (string) $text ), 'UTF-8' );
		foreach ( array( 'khan', 'hoa toc', 'canh bao', 'bao lu', 'ngap lut', 'dich benh', 'mat dien', 'cup dien' ) as $kw ) {
			if ( false !== strpos( $norm, $kw ) ) {
				return 'urgent';
			}
		}
		return 'normal';
	}

	private static function extract_event_date( $text, $fallback ) {
		if ( preg_match( '/\b(\d{1,2}\/\d{1,2}\/\d{4})\b/', (string) $text, $m ) ) {
			return $m[1];
		}
		return $fallback;
	}

	private static function suggest_category( $text, $default_cat ) {
		$norm = mb_strtolower( remove_accents( (string) $text ), 'UTF-8' );
		$map  = array(
			'chinh-quyen' => array( 'thong bao', 'ubnd', 'hdnd', 'nghi quyet', 'ke hoach', 'cong van', 'quyet dinh', 'hanh chinh', 'nghi tet', 'nghi le', 'an ninh', 'trat tu', 'ma tuy', 'phap luat', 'bo may', 'chinh tri', 'chinh quyen', 'vi tri viec lam', 'giai phong mat bang', 'tiep cong dan', 'tro giup phap ly', 'quoc phong', 'quan dan', 'kh-ubnd', 'ccds-ttgd' ),
			'kinh-te'     => array( 'nong nghiep', 'ocop', 'dua luoi', 'vuon', 'cay trong', 'chan nuoi', 'cao su', 'nong san', 'to yen', 'kinh te', 'chuyen doi so', 'cong nghe', '4.0', 'tuyen duong', 'tao luc', 'ha tang', 'vietqr', 'thuong mai', 'khong tien mat', 'doanh nghiep', 'dau tu' ),
			'van-hoa'     => array( 'van hoa', 'du lich', 'le hoi', 'di tich', 'the thao', 'lich su', 'chua', 'dinh', 'thien vien', 'am thuc', 'dac san', 'hoa xuan', 'viet da', 'mung dang', 'mung xuan', 'thong tin co so', 'van nghe' ),
			'xa-hoi'      => array( 'xa hoi', 'nong thon moi', 'doi song', 'ho ngheo', 'an sinh', 'y te', 'giao duc', 'khuyen hoc', 'truong', 'mam non', 'thcs', 'thpt', 'giao vien', 'phau thuat', 'tet nhan ai', 'hoc tap', 'doan ket', 'cong dong' ),
		);
		$best_cat   = in_array( $default_cat, self::CATEGORY_KEYS, true ) ? $default_cat : 'xa-hoi';
		$best_score = 0;
		foreach ( $map as $cat => $keywords ) {
			$score = 0;
			foreach ( $keywords as $kw ) {
				if ( false !== strpos( $norm, $kw ) ) {
					++$score;
				}
			}
			if ( $score > $best_score ) {
				$best_score = $score;
				$best_cat   = $cat;
			}
		}
		if ( 0 === $best_score ) {
			return 'xa-hoi';
		}
		return $best_cat;
	}

	private static function insert_log( $source_id, $source_name, $status, $fetched, $inserted, $skipped, $error_msg = '' ) {
		global $wpdb;
		$wpdb->insert(
			PGD_Crawl_DB::logs_table(),
			array(
				'source_id'      => absint( $source_id ),
				'source_name'    => sanitize_text_field( $source_name ),
				'status'         => sanitize_key( $status ),
				'fetched_count'  => absint( $fetched ),
				'inserted_count' => absint( $inserted ),
				'skipped_count'  => absint( $skipped ),
				'error_message'  => sanitize_textarea_field( $error_msg ),
				'created_at'     => self::now_mysql(),
			)
		);
	}

	private static function parse_schedule_config( $interval, $raw_cfg = null ) {
		$cfg = is_array( $raw_cfg ) ? $raw_cfg : ( is_string( $raw_cfg ) ? json_decode( $raw_cfg, true ) : array() );
		if ( ! is_array( $cfg ) ) {
			$cfg = array();
		}
		if ( empty( $cfg['mode'] ) ) {
			if ( 'manual' === $interval ) {
				$cfg['mode'] = 'manual';
			} elseif ( '15min' === $interval ) {
				$cfg = array( 'mode' => 'every', 'value' => 15, 'unit' => 'minutes' );
			} elseif ( '30min' === $interval ) {
				$cfg = array( 'mode' => 'every', 'value' => 30, 'unit' => 'minutes' );
			} elseif ( '6hours' === $interval ) {
				$cfg = array( 'mode' => 'every', 'value' => 6, 'unit' => 'hours' );
			} elseif ( 'daily' === $interval ) {
				$cfg = array( 'mode' => 'every', 'value' => 1, 'unit' => 'days' );
			} else {
				$cfg = array( 'mode' => 'every', 'value' => 1, 'unit' => 'hours' );
			}
		}
		$mode = in_array( $cfg['mode'] ?? '', array( 'manual', 'every', 'daily', 'weekly' ), true ) ? $cfg['mode'] : 'every';
		$unit = in_array( $cfg['unit'] ?? '', array_keys( self::UNIT_SECONDS ), true ) ? $cfg['unit'] : 'hours';
		$time = preg_match( '/^\d{2}:\d{2}$/', (string) ( $cfg['time'] ?? '' ) ) ? $cfg['time'] : '08:00';
		return array(
			'mode'    => $mode,
			'value'   => max( 1, absint( $cfg['value'] ?? 1 ) ),
			'unit'    => $unit,
			'time'    => $time,
			'weekday' => min( 7, max( 1, absint( $cfg['weekday'] ?? 1 ) ) ),
		);
	}

	private static function format_schedule_label( array $cfg ) {
		$days = array( 1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật' );
		if ( 'manual' === $cfg['mode'] ) {
			return 'Thủ công';
		}
		if ( 'daily' === $cfg['mode'] ) {
			return 'Hằng ngày lúc ' . $cfg['time'];
		}
		if ( 'weekly' === $cfg['mode'] ) {
			return ( $days[ $cfg['weekday'] ] ?? 'Thứ 2' ) . ' hằng tuần lúc ' . $cfg['time'];
		}
		if ( 'days' === $cfg['unit'] ) {
			return 'Mỗi ' . $cfg['value'] . ' ngày lúc ' . $cfg['time'];
		}
		if ( 'weeks' === $cfg['unit'] ) {
			return 'Mỗi ' . $cfg['value'] . ' tuần vào ' . ( $days[ $cfg['weekday'] ] ?? 'Thứ 2' ) . ' lúc ' . $cfg['time'];
		}
		$units = array( 'minutes' => 'phút', 'hours' => 'giờ', 'days' => 'ngày', 'weeks' => 'tuần' );
		return 'Mỗi ' . $cfg['value'] . ' ' . ( $units[ $cfg['unit'] ] ?? 'giờ' );
	}

	private static function get_site_tz() {
		$tz_str = (string) get_option( 'timezone_string', '' );
		$offset = (float) get_option( 'gmt_offset', 0 );
		if ( '' === $tz_str && 0.0 === $offset ) {
			return new DateTimeZone( 'Asia/Ho_Chi_Minh' );
		}
		return wp_timezone();
	}

	private static function now_mysql() {
		return ( new DateTimeImmutable( 'now', self::get_site_tz() ) )->format( 'Y-m-d H:i:s' );
	}

	private static function calc_next_run( $interval, $raw_cfg = null ) {
		$cfg = self::parse_schedule_config( $interval, $raw_cfg );
		if ( 'manual' === $cfg['mode'] ) {
			return '';
		}
		$now = new DateTimeImmutable( 'now', self::get_site_tz() );
		if ( 'every' === $cfg['mode'] && in_array( $cfg['unit'], array( 'minutes', 'hours' ), true ) ) {
			$sec = max( 60, (int) $cfg['value'] * ( self::UNIT_SECONDS[ $cfg['unit'] ] ?? 3600 ) );
			return $now->modify( '+' . $sec . ' seconds' )->format( 'Y-m-d H:i:s' );
		}
		list( $hh, $mm ) = array_map( 'intval', explode( ':', $cfg['time'] ) );
		$target          = $now->setTime( $hh, $mm, 0 );
		if ( 'daily' === $cfg['mode'] ) {
			if ( $target <= $now ) {
				$target = $target->modify( '+1 day' );
			}
			return $target->format( 'Y-m-d H:i:s' );
		}
		if ( 'every' === $cfg['mode'] && 'days' === $cfg['unit'] ) {
			$step_days = max( 1, (int) $cfg['value'] );
			if ( $target <= $now ) {
				$target = $target->modify( '+' . $step_days . ' days' );
			}
			return $target->format( 'Y-m-d H:i:s' );
		}
		// weekly or every N weeks: ISO weekday 1 (Mon) .. 7 (Sun)
		$step_weeks = ( 'every' === $cfg['mode'] && 'weeks' === $cfg['unit'] ) ? max( 1, (int) $cfg['value'] ) : 1;
		$curr_wd    = (int) $now->format( 'N' );
		$diff       = ( (int) $cfg['weekday'] - $curr_wd + 7 ) % 7;
		if ( $diff > 0 ) {
			$target = $target->modify( '+' . $diff . ' days' );
		}
		if ( $target <= $now ) {
			$target = $target->modify( '+' . ( $step_weeks * 7 ) . ' days' );
		}
		return $target->format( 'Y-m-d H:i:s' );
	}

	private static function sanitize_source( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		$url  = esc_url_raw( $data['sourceUrl'] ?? '' );
		if ( '' === $name || '' === $url ) {
			return new WP_Error( 'pgd_invalid_source', 'Tên nguồn và URL nguồn không được để trống.', array( 'status' => 400 ) );
		}
		$type = sanitize_key( $data['sourceType'] ?? 'rss' );
		if ( ! in_array( $type, array( 'rss', 'html', 'facebook_apify' ), true ) ) {
			$type = 'rss';
		}
		$content_type = sanitize_key( $data['defaultContentType'] ?? 'article' );
		if ( ! in_array( $content_type, array( 'article', 'event' ), true ) ) {
			$content_type = 'article';
		}
		$cat = sanitize_key( $data['defaultCategory'] ?? 'xa-hoi' );
		if ( ! in_array( $cat, self::CATEGORY_KEYS, true ) ) {
			$cat = 'xa-hoi';
		}
		$mode = sanitize_key( $data['publishMode'] ?? 'pending' );
		if ( ! in_array( $mode, array( 'pending', 'published' ), true ) ) {
			$mode = 'pending';
		}
		$raw_interval = sanitize_key( $data['scheduleInterval'] ?? 'every' );
		$cfg          = self::parse_schedule_config( $raw_interval, $data['scheduleConfig'] ?? null );
		$from_date    = trim( sanitize_text_field( $data['crawlFromDate'] ?? '' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from_date ) ) {
			$from_date = '';
		}
		$max_items = isset( $data['maxItems'] ) ? max( 0, min( 200, (int) $data['maxItems'] ) ) : self::MAX_NEW_PER_RUN;
		return array(
			'name'                 => $name,
			'source_type'          => $type,
			'source_url'           => $url,
			'api_token'            => sanitize_text_field( $data['apiToken'] ?? '' ),
			'item_selector'        => sanitize_text_field( $data['itemSelector'] ?? '' ),
			'content_selector'     => sanitize_text_field( $data['contentSelector'] ?? '' ),
			'default_content_type' => $content_type,
			'default_category'     => $cat,
			'auto_categorize'      => ! empty( $data['autoCategorize'] ) ? 1 : 0,
			'publish_mode'         => $mode,
			'default_image'        => esc_url_raw( $data['defaultImage'] ?? '' ),
			'schedule_interval'    => $cfg['mode'],
			'schedule_config'      => wp_json_encode( $cfg ),
			'crawl_from_date'      => $from_date,
			'max_items'            => $max_items,
			'is_active'            => ! empty( $data['isActive'] ) ? 1 : 0,
		);
	}

	private static function format_source( array $row ) {
		$cfg = self::parse_schedule_config( $row['schedule_interval'] ?? 'every', $row['schedule_config'] ?? null );
		return array(
			'id'                  => (int) $row['id'],
			'name'                => $row['name'],
			'sourceType'          => $row['source_type'],
			'sourceUrl'           => $row['source_url'],
			'apiToken'            => $row['api_token'],
			'itemSelector'        => $row['item_selector'],
			'contentSelector'     => $row['content_selector'],
			'defaultContentType'  => $row['default_content_type'],
			'defaultCategory'     => $row['default_category'],
			'autoCategorize'      => (bool) $row['auto_categorize'],
			'publishMode'         => $row['publish_mode'],
			'defaultImage'        => $row['default_image'],
			'scheduleInterval'    => $cfg['mode'],
			'scheduleConfig'      => $cfg,
			'scheduleLabel'       => self::format_schedule_label( $cfg ),
			'crawlFromDate'       => (string) ( $row['crawl_from_date'] ?? '' ),
			'maxItems'            => isset( $row['max_items'] ) ? (int) $row['max_items'] : self::MAX_NEW_PER_RUN,
			'isActive'            => (bool) $row['is_active'],
			'lastRunAt'           => (string) ( $row['last_run_at'] ?? '' ),
			'nextRunAt'           => (string) ( $row['next_run_at'] ?? '' ),
			'lastStatus'          => (string) ( $row['last_status'] ?? 'idle' ),
			'lastError'           => (string) ( $row['last_error'] ?? '' ),
			'consecutiveFailures' => (int) ( $row['consecutive_failures'] ?? 0 ),
		);
	}
}
