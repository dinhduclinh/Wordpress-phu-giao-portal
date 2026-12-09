<?php
/**
 * Repository for External Links & Portals (UC 6: Quản lý liên kết).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Link_Repository {

	const ALLOWED_GROUPS = array( 'portal', 'website', 'social' );

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_DB::links_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['group'] ) && 'all' !== $args['group'] ) {
			$where[]  = 'group_key = %s';
			$params[] = sanitize_key( $args['group'] );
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

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_DB::links_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	private static function ensure_sub_links_column() {
		if ( get_option( 'pgd_links_sub_links_col' ) ) {
			return;
		}
		global $wpdb;
		$table = PGD_DB::links_table();
		$prev  = $wpdb->suppress_errors( true );
		try {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN sub_links text DEFAULT NULL" );
		} catch ( \Throwable $e ) {
			// Column may already exist.
		}
		$wpdb->suppress_errors( $prev );
		update_option( 'pgd_links_sub_links_col', 1 );
	}

	public static function create( array $data ) {
		global $wpdb;
		self::ensure_sub_links_column();
		$table = PGD_DB::links_table();
		$clean = self::sanitize_payload( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		if ( empty( $clean['sort_order'] ) ) {
			$clean['sort_order'] = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" ) + 1;
		}
		$wpdb->insert( $table, $clean );
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		self::ensure_sub_links_column();
		$table = PGD_DB::links_table();
		$id    = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', __( 'Không tìm thấy liên kết.', 'be-discovery-phu-giao' ), array( 'status' => 404 ) );
		}
		$clean = self::sanitize_payload( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$wpdb->update( $table, $clean, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( PGD_DB::links_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		return true;
	}

	public static function reorder( array $ids ) {
		global $wpdb;
		$table = PGD_DB::links_table();
		$order = 1;
		foreach ( $ids as $raw_id ) {
			$id = absint( $raw_id );
			if ( $id > 0 ) {
				$wpdb->update( $table, array( 'sort_order' => $order++ ), array( 'id' => $id ) );
			}
		}
		return self::get_all();
	}

	private static function sanitize_payload( array $data ) {
		$title = sanitize_text_field( $data['title'] ?? '' );
		$url   = esc_url_raw( $data['url'] ?? '' );
		$raw_subs   = $data['subLinks'] ?? $data['sub_links'] ?? array();
		$clean_subs = array();
		if ( is_string( $raw_subs ) ) {
			$decoded  = json_decode( $raw_subs, true );
			$raw_subs = is_array( $decoded ) ? $decoded : array();
		}
		if ( is_array( $raw_subs ) ) {
			foreach ( $raw_subs as $sub ) {
				if ( ! is_array( $sub ) ) {
					continue;
				}
				$st = sanitize_text_field( $sub['title'] ?? '' );
				$su = esc_url_raw( $sub['url'] ?? '' );
				$si = sanitize_key( $sub['icon'] ?? 'website' );
				if ( '' !== $st && '' !== $su ) {
					$clean_subs[] = array(
						'title' => $st,
						'url'   => $su,
						'icon'  => $si ?: 'website',
					);
				}
			}
		}
		if ( '' === $title || ( '' === $url && empty( $clean_subs ) ) ) {
			return new WP_Error( 'pgd_invalid_link', __( 'Tên và URL liên kết (hoặc ít nhất 1 đường dẫn con) không được để trống.', 'be-discovery-phu-giao' ), array( 'status' => 400 ) );
		}
		$group = sanitize_key( $data['group'] ?? $data['groupKey'] ?? 'portal' );
		if ( ! in_array( $group, self::ALLOWED_GROUPS, true ) ) {
			$group = 'portal';
		}
		return array(
			'group_key'   => $group,
			'title'       => $title,
			'url'         => $url,
			'icon'        => sanitize_key( $data['icon'] ?? 'landmark' ),
			'description' => sanitize_text_field( $data['description'] ?? '' ),
			'sort_order'  => absint( $data['sortOrder'] ?? 0 ),
			'is_active'   => filter_var( $data['isActive'] ?? true, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			'sub_links'   => ! empty( $clean_subs ) ? wp_json_encode( $clean_subs ) : '',
		);
	}

	private static function format_row( array $row ) {
		$subs = array();
		if ( ! empty( $row['sub_links'] ) ) {
			$decoded = json_decode( (string) $row['sub_links'], true );
			if ( is_array( $decoded ) ) {
				$subs = $decoded;
			}
		}
		return array(
			'id'          => (int) $row['id'],
			'group'       => $row['group_key'],
			'title'       => $row['title'],
			'url'         => $row['url'],
			'icon'        => $row['icon'],
			'description' => $row['description'],
			'sortOrder'   => (int) $row['sort_order'],
			'isActive'    => (bool) $row['is_active'],
			'subLinks'    => $subs,
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_links_seeded' ) ) {
			return;
		}
		$table = PGD_DB::links_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_links_seeded', 1 );
			return;
		}
		$defaults = array(
			array( 'group' => 'portal', 'title' => 'Dịch Vụ Công Quốc Gia', 'url' => 'https://vpcp.dichvucong.gov.vn/', 'icon' => 'landmark', 'description' => 'Mở Cổng Dịch vụ công Quốc gia trong tab mới', 'sortOrder' => 1 ),
			array( 'group' => 'portal', 'title' => 'Phản Ánh Kiến Nghị', 'url' => 'https://ttpvhcc.hanoi.gov.vn/', 'icon' => 'message', 'description' => 'Mở Trang phản ánh kiến nghị Hành chính công trong tab mới', 'sortOrder' => 2 ),
			array( 'group' => 'portal', 'title' => 'Giải Quyết TTHC', 'url' => 'https://dichvucong.hanoi.gov.vn/', 'icon' => 'folder', 'description' => 'Mở Hệ thống Thông tin giải quyết TTHC trong tab mới', 'sortOrder' => 3 ),
		);
		foreach ( $defaults as $item ) {
			self::create( $item );
		}
		update_option( 'pgd_links_seeded', 1 );
	}
}
