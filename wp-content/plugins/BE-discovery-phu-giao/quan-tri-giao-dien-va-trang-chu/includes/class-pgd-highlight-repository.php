<?php
/**
 * Repository for Home Highlights (UC I.1.4: Thông tin nổi bật — chỉ tiêu, thành tựu, hoạt động tiêu biểu).
 *
 * NOTE: Do NOT seed fake content; when empty, FE hides the highlights block gracefully.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Highlight_Repository {

	const ALLOWED_CATEGORIES = array( 'chi_tieu', 'thanh_tuu', 'hoat_dong' );

	const CATEGORY_LABELS = array(
		'chi_tieu'  => 'Chỉ tiêu phát triển',
		'thanh_tuu' => 'Thành tựu nổi bật',
		'hoat_dong' => 'Hoạt động tiêu biểu',
	);

	/**
	 * Fetch all highlight items with optional category and active filtering.
	 */
	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_DB::highlights_table();
		$where  = array( '1=1' );
		$params = array();

		$category = $args['category'] ?? ( $args['type'] ?? 'all' );
		if ( ! empty( $category ) && 'all' !== $category ) {
			$where[]  = 'category = %s';
			$params[] = sanitize_key( $category );
		}

		if ( ! empty( $args['only_active'] ) ) {
			$where[] = 'is_active = 1';
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY sort_order ASC, id ASC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	/**
	 * Fetch a single highlight item by ID.
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return null;
		}
		$table = PGD_DB::highlights_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	/**
	 * Create a new highlight item.
	 */
	public static function create( array $data ) {
		global $wpdb;
		$table = PGD_DB::highlights_table();
		$clean = self::sanitize_payload( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		if ( empty( $data['sortOrder'] ) && empty( $data['sort_order'] ) ) {
			$clean['sort_order'] = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" ) + 1;
		}

		$inserted = $wpdb->insert( $table, $clean );
		if ( false === $inserted ) {
			return new WP_Error( 'pgd_db_insert_error', __( 'Không thể tạo mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 500 ) );
		}

		return self::get_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * Update an existing highlight item.
	 */
	public static function update( $id, array $data ) {
		global $wpdb;
		$table = PGD_DB::highlights_table();
		$id    = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}

		$clean = self::sanitize_payload( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$clean['updated_at'] = current_time( 'mysql' );

		$updated = $wpdb->update( $table, $clean, array( 'id' => $id ) );
		if ( false === $updated ) {
			return new WP_Error( 'pgd_db_update_error', __( 'Không thể cập nhật thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 500 ) );
		}

		return self::get_by_id( $id );
	}

	/**
	 * Delete a highlight item by ID.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}
		$deleted = $wpdb->delete( PGD_DB::highlights_table(), array( 'id' => $id ), array( '%d' ) );
		if ( false === $deleted ) {
			return new WP_Error( 'pgd_db_delete_error', __( 'Không thể xóa mục thông tin nổi bật.', 'be-discovery-phu-giao' ), array( 'status' => 500 ) );
		}
		return true;
	}

	/**
	 * Reorder highlight items by an ordered array of IDs.
	 */
	public static function reorder( array $ids ) {
		global $wpdb;
		$table = PGD_DB::highlights_table();
		$order = 1;
		foreach ( $ids as $raw_id ) {
			$id = absint( $raw_id );
			if ( $id > 0 ) {
				$wpdb->update(
					$table,
					array( 'sort_order' => $order++ ),
					array( 'id' => $id ),
					array( '%d' ),
					array( '%d' )
				);
			}
		}
		return self::get_all();
	}

	/**
	 * Sanitize URL or internal relative path.
	 */
	private static function sanitize_url_or_path( $raw ) {
		$val = trim( (string) $raw );
		if ( '' === $val ) {
			return '';
		}
		if ( 0 === strpos( $val, '/' ) || 0 === strpos( $val, '#' ) ) {
			return sanitize_text_field( $val );
		}
		return esc_url_raw( $val );
	}

	/**
	 * Validate & sanitize create/update payload.
	 */
	private static function sanitize_payload( array $data ) {
		$title = sanitize_text_field( $data['title'] ?? '' );
		if ( '' === $title ) {
			return new WP_Error( 'pgd_invalid_title', __( 'Tiêu đề thông tin nổi bật không được để trống.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}

		$category = sanitize_key( $data['category'] ?? $data['type'] ?? 'chi_tieu' );
		if ( ! in_array( $category, self::ALLOWED_CATEGORIES, true ) ) {
			$category = 'chi_tieu';
		}

		$is_active_val = $data['isActive'] ?? $data['is_active'] ?? true;
		$is_active     = filter_var( $is_active_val, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0;

		return array(
			'category'     => $category,
			'title'        => $title,
			'metric_value' => sanitize_text_field( $data['metricValue'] ?? $data['metric_value'] ?? '' ),
			'description'  => sanitize_textarea_field( $data['description'] ?? '' ),
			'image_url'    => self::sanitize_url_or_path( $data['imageUrl'] ?? $data['image_url'] ?? '' ),
			'link_url'     => self::sanitize_url_or_path( $data['linkUrl'] ?? $data['link_url'] ?? '' ),
			'sort_order'   => absint( $data['sortOrder'] ?? $data['sort_order'] ?? 0 ),
			'is_active'    => $is_active,
		);
	}

	/**
	 * Format DB row into FE-compatible HighlightItem.
	 */
	public static function format_row( array $row ) {
		$cat = $row['category'] ?? 'chi_tieu';
		return array(
			'id'            => (int) $row['id'],
			'slug'          => sanitize_title( (string) ( $row['title'] ?? $row['id'] ) ),
			'category'      => $cat,
			'type'          => $cat,
			'categoryLabel' => self::CATEGORY_LABELS[ $cat ] ?? 'Thông tin nổi bật',
			'title'         => (string) $row['title'],
			'metricValue'   => (string) ( $row['metric_value'] ?? '' ),
			'description'   => (string) ( $row['description'] ?? '' ),
			'imageUrl'      => (string) ( $row['image_url'] ?? '' ),
			'linkUrl'       => (string) ( $row['link_url'] ?? '' ),
			'sortOrder'     => (int) $row['sort_order'],
			'isActive'      => (bool) $row['is_active'],
			'createdAt'     => $row['created_at'] ?? null,
			'updatedAt'     => $row['updated_at'] ?? null,
		);
	}
}
