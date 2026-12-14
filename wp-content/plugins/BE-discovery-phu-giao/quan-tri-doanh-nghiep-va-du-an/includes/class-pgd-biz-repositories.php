<?php
/**
 * Repositories for Group 3: Quản trị doanh nghiệp và dự án.
 */

defined( 'ABSPATH' ) || exit;

/* ── UC 2: Quản lý ngành nghề ── */
class PGD_Industry_Repo {

	public static function get_all( $only_active = false ) {
		global $wpdb;
		$table         = PGD_Biz_DB::industries_table();
		$biz_ind_table = PGD_Biz_DB::business_industries_table();
		$where         = $only_active ? 'WHERE is_active = 1' : '';
		$rows          = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY sort_order ASC, id ASC", ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$counts = array();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $biz_ind_table ) ) === $biz_ind_table ) {
			$count_rows = $wpdb->get_results( "SELECT industry_id, COUNT(*) AS cnt FROM {$biz_ind_table} GROUP BY industry_id", ARRAY_A );
			if ( is_array( $count_rows ) ) {
				foreach ( $count_rows as $cr ) {
					$counts[ (int) $cr['industry_id'] ] = (int) $cr['cnt'];
				}
			}
		}
		return array_map(
			function ( $r ) use ( $counts ) {
				$item                  = self::format_row( $r );
				$item['businessCount'] = $counts[ $item['id'] ] ?? 0;
				return $item;
			},
			$rows
		);
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::industries_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$table = PGD_Biz_DB::industries_table();
		$name  = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_industry', 'Tên ngành nghề không được để trống.', array( 'status' => 400 ) );
		}
		$slug = sanitize_title( $data['slug'] ?? $name );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug ) ) ) {
			$slug .= '-' . wp_rand( 100, 999 );
		}
		$sort_order = absint( $data['sortOrder'] ?? 0 );
		if ( ! $sort_order ) {
			$sort_order = (int) $wpdb->get_var( "SELECT MAX(sort_order) FROM {$table}" ) + 1;
		}
		$wpdb->insert(
			$table,
			array(
				'slug'        => $slug,
				'name'        => $name,
				'description' => sanitize_text_field( $data['description'] ?? '' ),
				'color'       => sanitize_hex_color( $data['color'] ?? '#059669' ) ?: '#059669',
				'sort_order'  => $sort_order,
				'is_active'   => filter_var( $data['isActive'] ?? true, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			)
		);
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy ngành nghề.', array( 'status' => 404 ) );
		}
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_industry', 'Tên ngành nghề không được để trống.', array( 'status' => 400 ) );
		}
		$wpdb->update(
			PGD_Biz_DB::industries_table(),
			array(
				'name'        => $name,
				'description' => sanitize_text_field( $data['description'] ?? '' ),
				'color'       => sanitize_hex_color( $data['color'] ?? '#059669' ) ?: '#059669',
				'is_active'   => filter_var( $data['isActive'] ?? true, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0,
			),
			array( 'id' => $id )
		);
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		$wpdb->delete( PGD_Biz_DB::industries_table(), array( 'id' => $id ), array( '%d' ) );
		$wpdb->delete( PGD_Biz_DB::business_industries_table(), array( 'industry_id' => $id ), array( '%d' ) );
		return true;
	}

	private static function format_row( array $row ) {
		return array(
			'id'          => (int) $row['id'],
			'slug'        => $row['slug'],
			'name'        => $row['name'],
			'description' => $row['description'],
			'color'       => $row['color'],
			'sortOrder'   => (int) $row['sort_order'],
			'isActive'    => (bool) $row['is_active'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_industries_seeded' ) ) {
			return;
		}
		$table = PGD_Biz_DB::industries_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_industries_seeded', 1 );
			return;
		}
		$defaults = array(
			array( 'slug' => 'nong-nghiep', 'name' => 'Nông nghiệp', 'color' => '#16a34a', 'description' => 'Trồng trọt, chăn nuôi, cao su, nông nghiệp công nghệ cao' ),
			array( 'slug' => 'thuong-mai', 'name' => 'Thương mại', 'color' => '#0284c7', 'description' => 'Siêu thị, cửa hàng, xăng dầu, vật liệu xây dựng' ),
			array( 'slug' => 'dich-vu', 'name' => 'Dịch vụ', 'color' => '#7c3aed', 'description' => 'Ngân hàng, bưu chính, truyền thông, dịch vụ công ích' ),
			array( 'slug' => 'cong-nghiep', 'name' => 'Công nghiệp', 'color' => '#475569', 'description' => 'Khu/cụm công nghiệp, sản xuất, chế biến, khai khoáng, xây dựng' ),
			array( 'slug' => 'du-lich', 'name' => 'Du lịch', 'color' => '#f97316', 'description' => 'Du lịch sinh thái, nghỉ dưỡng, ẩm thực địa phương' ),
		);
		foreach ( $defaults as $idx => $item ) {
			$item['sortOrder'] = $idx + 1;
			self::create( $item );
		}
		update_option( 'pgd_industries_seeded', 1 );
	}

	public static function sync_uc_industries_v1() {
		global $wpdb;
		if ( get_option( 'pgd_industries_uc_v1' ) ) {
			return;
		}
		$ind_table = PGD_Biz_DB::industries_table();
		$biz_table = PGD_Biz_DB::businesses_table();
		$piv_table = PGD_Biz_DB::business_industries_table();

		$uc_industries = array(
			1 => array( 'slug' => 'nong-nghiep', 'name' => 'Nông nghiệp', 'color' => '#16a34a', 'description' => 'Trồng trọt, chăn nuôi, cao su, nông nghiệp công nghệ cao', 'sort_order' => 1 ),
			2 => array( 'slug' => 'thuong-mai', 'name' => 'Thương mại', 'color' => '#0284c7', 'description' => 'Siêu thị, cửa hàng, xăng dầu, vật liệu xây dựng', 'sort_order' => 2 ),
			3 => array( 'slug' => 'dich-vu', 'name' => 'Dịch vụ', 'color' => '#7c3aed', 'description' => 'Ngân hàng, bưu chính, truyền thông, dịch vụ công ích', 'sort_order' => 3 ),
			4 => array( 'slug' => 'cong-nghiep', 'name' => 'Công nghiệp', 'color' => '#475569', 'description' => 'Khu/cụm công nghiệp, sản xuất, chế biến, khai khoáng, xây dựng', 'sort_order' => 4 ),
			5 => array( 'slug' => 'du-lich', 'name' => 'Du lịch', 'color' => '#f97316', 'description' => 'Du lịch sinh thái, nghỉ dưỡng, ẩm thực địa phương', 'sort_order' => 5 ),
		);

		foreach ( $uc_industries as $id => $row ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$ind_table} WHERE id = %d", $id ) );
			if ( $exists ) {
				$wpdb->update( $ind_table, $row, array( 'id' => $id ) );
			} else {
				$wpdb->insert( $ind_table, array_merge( array( 'id' => $id, 'is_active' => 1 ), $row ) );
			}
		}

		// Phân loại lại toàn bộ doanh nghiệp hiện có vào đúng 5 ngành nghề chuẩn UC
		$businesses = $wpdb->get_results( "SELECT id, name FROM {$biz_table}", ARRAY_A );
		if ( is_array( $businesses ) ) {
			$wpdb->query( "DELETE FROM {$piv_table}" );
			foreach ( $businesses as $b ) {
				$bid   = (int) $b['id'];
				$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $b['name'], 'UTF-8' ) : strtolower( (string) $b['name'] );

				if ( preg_match( '/unifarm|nông nghiệp|cao su|yến sào|vật tư cao su/u', $lower ) ) {
					$ind_id = 1; // Nông nghiệp
				} elseif ( preg_match( '/điện máy|xăng dầu|vật liệu xây dựng|vàng/u', $lower ) ) {
					$ind_id = 2; // Thương mại
				} elseif ( preg_match( '/ngân hàng|agribank|vietcombank|viettel|cấp nước|hút hầm|quảng cáo|sự kiện|media|xí nghiệp ctcc|hội doanh nghiệp/u', $lower ) ) {
					$ind_id = 3; // Dịch vụ
				} elseif ( preg_match( '/du lịch|nghỉ dưỡng|khách sạn|homestay|ẩm thực|nhà hàng/u', $lower ) ) {
					$ind_id = 5; // Du lịch
				} else {
					$ind_id = 4; // Công nghiệp (KCN, CCN, nhà máy, mỏ đá, xây dựng, SX...)
				}

				$ind_name = $uc_industries[ $ind_id ]['name'];
				$wpdb->update(
					$biz_table,
					array(
						'industry_id'   => $ind_id,
						'industry_name' => $ind_name,
					),
					array( 'id' => $bid )
				);
				$wpdb->insert(
					$piv_table,
					array(
						'business_id' => $bid,
						'industry_id' => $ind_id,
					)
				);
			}
		}

		update_option( 'pgd_industries_uc_v1', 1 );
	}
}

/* ── UC 1 & 3: Quản lý doanh nghiệp & Vị trí doanh nghiệp ── */
class PGD_Business_Repo {

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table         = PGD_Biz_DB::businesses_table();
		$biz_ind_table = PGD_Biz_DB::business_industries_table();
		$where         = array( '1=1' );
		$params        = array();

		if ( ! empty( $args['slug'] ) ) {
			$where[]  = 'b.slug = %s';
			$params[] = sanitize_title( (string) $args['slug'] );
		}
		if ( ! empty( $args['industry_id'] ) ) {
			$ind_id   = absint( $args['industry_id'] );
			$where[]  = "(b.industry_id = %d OR EXISTS (SELECT 1 FROM {$biz_ind_table} bi WHERE bi.business_id = b.id AND bi.industry_id = %d))";
			$params[] = $ind_id;
			$params[] = $ind_id;
		}
		if ( ! empty( $args['only_active'] ) ) {
			$where[] = "b.status = 'active'";
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(b.name LIKE %s OR b.owner_name LIKE %s OR b.address LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "SELECT b.* FROM {$table} b WHERE " . implode( ' AND ', $where ) . ' ORDER BY b.id DESC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? self::format_rows_with_industries( $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::businesses_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$list = self::format_rows_with_industries( array( $row ) );
		return $list[0] ?? null;
	}

	public static function get_by_slug( $slug, $only_active = true ) {
		global $wpdb;
		$slug = sanitize_title( (string) $slug );
		if ( '' === $slug ) {
			return null;
		}
		$table = PGD_Biz_DB::businesses_table();
		$sql   = "SELECT * FROM {$table} WHERE slug = %s";
		if ( $only_active ) {
			$sql .= " AND status = 'active'";
		}
		$sql .= ' LIMIT 1';
		$row  = $wpdb->get_row( $wpdb->prepare( $sql, $slug ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$list = self::format_rows_with_industries( array( $row ) );
		return $list[0] ?? null;
	}

	private static function extract_industry_ids( array $data ) {
		if ( isset( $data['industryIds'] ) && is_array( $data['industryIds'] ) ) {
			return array_values( array_unique( array_filter( array_map( 'absint', $data['industryIds'] ) ) ) );
		}
		$single = absint( $data['industryId'] ?? 0 );
		return $single > 0 ? array( $single ) : array();
	}

	private static function sync_business_industries( $business_id, array $industry_ids ) {
		global $wpdb;
		$business_id   = absint( $business_id );
		$biz_ind_table = PGD_Biz_DB::business_industries_table();
		$ind_table     = PGD_Biz_DB::industries_table();
		$biz_table     = PGD_Biz_DB::businesses_table();

		$wpdb->delete( $biz_ind_table, array( 'business_id' => $business_id ), array( '%d' ) );
		foreach ( $industry_ids as $iid ) {
			if ( $iid > 0 ) {
				$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$biz_ind_table} (business_id, industry_id) VALUES (%d, %d)", $business_id, $iid ) );
			}
		}

		if ( ! empty( $industry_ids ) ) {
			$placeholders = implode( ',', array_fill( 0, count( $industry_ids ), '%d' ) );
			$names        = $wpdb->get_col( $wpdb->prepare( "SELECT name FROM {$ind_table} WHERE id IN ({$placeholders}) ORDER BY sort_order ASC, id ASC", $industry_ids ) );
			$wpdb->update(
				$biz_table,
				array(
					'industry_id'   => (int) $industry_ids[0],
					'industry_name' => is_array( $names ) ? implode( ', ', $names ) : '',
				),
				array( 'id' => $business_id )
			);
		}
	}

	private static function format_rows_with_industries( array $rows ) {
		global $wpdb;
		if ( empty( $rows ) ) {
			return array();
		}
		$biz_ids       = array_map( function ( $r ) { return (int) $r['id']; }, $rows );
		$biz_ind_table = PGD_Biz_DB::business_industries_table();
		$ind_table     = PGD_Biz_DB::industries_table();
		$by_biz        = array();

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $biz_ind_table ) ) === $biz_ind_table ) {
			$placeholders = implode( ',', array_fill( 0, count( $biz_ids ), '%d' ) );
			$links        = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT bi.business_id, i.id, i.slug, i.name, i.color
					 FROM {$biz_ind_table} bi
					 INNER JOIN {$ind_table} i ON i.id = bi.industry_id
					 WHERE bi.business_id IN ({$placeholders})
					 ORDER BY i.sort_order ASC, i.id ASC",
					$biz_ids
				),
				ARRAY_A
			);
			if ( is_array( $links ) ) {
				foreach ( $links as $l ) {
					$bid = (int) $l['business_id'];
					if ( ! isset( $by_biz[ $bid ] ) ) {
						$by_biz[ $bid ] = array();
					}
					$by_biz[ $bid ][] = array(
						'id'    => (int) $l['id'],
						'slug'  => $l['slug'],
						'name'  => $l['name'],
						'color' => $l['color'],
					);
				}
			}
		}

		$ind_map = array();
		$ind_rows = $wpdb->get_results( "SELECT id, slug, name, color FROM {$ind_table}", ARRAY_A );
		if ( is_array( $ind_rows ) ) {
			foreach ( $ind_rows as $ir ) {
				$ind_map[ (int) $ir['id'] ] = array(
					'id'    => (int) $ir['id'],
					'slug'  => $ir['slug'],
					'name'  => $ir['name'],
					'color' => $ir['color'],
				);
			}
		}

		return array_map(
			function ( $row ) use ( $by_biz, $ind_map ) {
				$item       = self::format_row( $row );
				$industries = $by_biz[ $item['id'] ] ?? array();
				if ( ! empty( $industries ) ) {
					$item['industries']   = $industries;
					$item['industryIds']  = array_map( function ( $x ) { return $x['id']; }, $industries );
					$item['industryId']   = $item['industryIds'][0];
					$item['industryName'] = implode( ', ', array_map( function ( $x ) { return $x['name']; }, $industries ) );
				} else {
					$iid = (int) $item['industryId'];
					if ( $iid > 0 && isset( $ind_map[ $iid ] ) ) {
						$item['industries']   = array( $ind_map[ $iid ] );
						$item['industryIds']  = array( $iid );
						$item['industryName'] = $ind_map[ $iid ]['name'];
					} else {
						$item['industries']  = array();
						$item['industryIds'] = $iid > 0 ? array( $iid ) : array();
					}
				}
				return $item;
			},
			$rows
		);
	}

	public static function create( array $data ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$table = PGD_Biz_DB::businesses_table();
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $clean['slug'] ) ) ) {
			$clean['slug'] .= '-' . wp_rand( 100, 999 );
		}
		$wpdb->insert( $table, $clean );
		$new_id       = (int) $wpdb->insert_id;
		$industry_ids = self::extract_industry_ids( $data );
		if ( $new_id > 0 && ! empty( $industry_ids ) ) {
			self::sync_business_industries( $new_id, $industry_ids );
		}
		$created = self::get_by_id( $new_id );
		if ( $created ) {
			self::sync_to_places( $created );
		}
		return $created;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy doanh nghiệp.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		unset( $clean['slug'] );
		if ( ! array_key_exists( 'productsServices', $data ) ) {
			unset( $clean['products_services_json'] );
		}
		if ( ! array_key_exists( 'gallery', $data ) ) {
			unset( $clean['gallery_json'] );
		}
		$wpdb->update( PGD_Biz_DB::businesses_table(), $clean, array( 'id' => $id ) );
		if ( isset( $data['industryIds'] ) || isset( $data['industryId'] ) ) {
			self::sync_business_industries( $id, self::extract_industry_ids( $data ) );
		}
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::sync_to_places( $updated );
		}
		return $updated;
	}

	public static function update_location( $id, $lng, $lat, $address = null ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy doanh nghiệp.', array( 'status' => 404 ) );
		}
		$update = array(
			'lng' => (float) $lng,
			'lat' => (float) $lat,
		);
		if ( null !== $address ) {
			$update['address'] = sanitize_text_field( $address );
		}
		$wpdb->update( PGD_Biz_DB::businesses_table(), $update, array( 'id' => $id ) );
		$updated = self::get_by_id( $id );
		if ( $updated ) {
			self::sync_to_places( $updated );
		}
		return $updated;
	}

	public static function delete( $id ) {
		global $wpdb;
		$id  = absint( $id );
		$cur = self::get_by_id( $id );
		$wpdb->delete( PGD_Biz_DB::businesses_table(), array( 'id' => $id ), array( '%d' ) );
		$wpdb->delete( PGD_Biz_DB::business_industries_table(), array( 'business_id' => $id ), array( '%d' ) );
		if ( $cur && ! empty( $cur['slug'] ) ) {
			$places_table = $wpdb->prefix . 'pgd_places';
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $places_table ) ) === $places_table ) {
				$wpdb->delete( $places_table, array( 'slug' => $cur['slug'], 'category' => 'business' ) );
			}
		}
		return true;
	}

	private static function sync_to_places( array $biz ) {
		global $wpdb;
		$places_table = $wpdb->prefix . 'pgd_places';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $places_table ) ) !== $places_table ) {
			return;
		}
		$payload = array(
			'slug'            => $biz['slug'],
			'title'           => $biz['name'],
			'category'        => 'business',
			'category_label'  => $biz['industryName'] ?: 'Doanh nghiệp & KCN',
			'address'         => $biz['address'] ?? '',
			'hamlet_name'     => $biz['hamletName'] ?? '',
			'lng'             => (float) $biz['lng'],
			'lat'             => (float) $biz['lat'],
			'hero_image'      => $biz['heroImage'] ?? '',
			'phone'           => $biz['phone'] ?? '',
			'description'     => $biz['description'] ?? '',
			'approval_status' => ( 'active' === ( $biz['status'] ?? 'active' ) ) ? 'approved' : 'pending',
		);
		$existing_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$places_table} WHERE slug = %s", $biz['slug'] ) );
		if ( $existing_id ) {
			$wpdb->update( $places_table, $payload, array( 'id' => (int) $existing_id ) );
		} else {
			$wpdb->insert( $places_table, $payload );
		}
	}

	private static function sanitize( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_biz', 'Tên doanh nghiệp không được để trống.', array( 'status' => 400 ) );
		}
		$industry_id   = absint( $data['industryId'] ?? 0 );
		$industry_name = sanitize_text_field( $data['industryName'] ?? '' );
		if ( $industry_id > 0 && '' === $industry_name ) {
			$ind = PGD_Industry_Repo::get_by_id( $industry_id );
			if ( $ind ) {
				$industry_name = $ind['name'];
			}
		}
		$status = sanitize_key( $data['status'] ?? 'active' );
		if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
			$status = 'active';
		}

		$products_services = array();
		if ( is_array( $data['productsServices'] ?? null ) ) {
			foreach ( $data['productsServices'] as $ps ) {
				if ( ! is_array( $ps ) ) {
					continue;
				}
				$p_name = sanitize_text_field( $ps['name'] ?? '' );
				if ( '' === $p_name ) {
					continue;
				}
				$entry   = array(
					'name'        => $p_name,
					'description' => sanitize_textarea_field( $ps['description'] ?? '' ),
				);
				$p_price = sanitize_text_field( $ps['price'] ?? '' );
				if ( '' !== $p_price ) {
					$entry['price'] = $p_price;
				}
				$p_img = esc_url_raw( $ps['image'] ?? '' );
				if ( '' !== $p_img ) {
					$entry['image'] = $p_img;
				}
				$products_services[] = $entry;
			}
		}

		$gallery = array();
		if ( is_array( $data['gallery'] ?? null ) ) {
			foreach ( $data['gallery'] as $img ) {
				$url = esc_url_raw( (string) $img );
				if ( '' !== $url ) {
					$gallery[] = $url;
				}
			}
		}

		return array(
			'slug'                   => sanitize_title( $data['slug'] ?? $name ),
			'name'                   => $name,
			'industry_id'            => $industry_id,
			'industry_name'          => $industry_name,
			'owner_name'             => sanitize_text_field( $data['ownerName'] ?? '' ),
			'tax_code'               => sanitize_text_field( $data['taxCode'] ?? '' ),
			'phone'                  => sanitize_text_field( $data['phone'] ?? '' ),
			'email'                  => sanitize_email( $data['email'] ?? '' ),
			'website'                => esc_url_raw( $data['website'] ?? '' ),
			'address'                => sanitize_text_field( $data['address'] ?? '' ),
			'hamlet_name'            => sanitize_text_field( $data['hamletName'] ?? '' ),
			'lng'                    => (float) ( $data['lng'] ?? $data['coords'][0] ?? 106.793477 ),
			'lat'                    => (float) ( $data['lat'] ?? $data['coords'][1] ?? 11.287678 ),
			'hero_image'             => esc_url_raw( $data['heroImage'] ?? '' ),
			'description'            => sanitize_textarea_field( $data['description'] ?? '' ),
			'products_services_json' => wp_json_encode( $products_services, JSON_UNESCAPED_UNICODE ),
			'gallery_json'           => wp_json_encode( $gallery ),
			'status'                 => $status,
		);
	}

	private static function format_row( array $row ) {
		$raw_ps            = json_decode( (string) ( $row['products_services_json'] ?? '[]' ), true );
		$products_services = array();
		if ( is_array( $raw_ps ) ) {
			foreach ( $raw_ps as $ps ) {
				if ( is_array( $ps ) && ! empty( $ps['name'] ) ) {
					$entry = array(
						'name'        => (string) $ps['name'],
						'description' => (string) ( $ps['description'] ?? '' ),
					);
					if ( ! empty( $ps['price'] ) ) {
						$entry['price'] = (string) $ps['price'];
					}
					if ( ! empty( $ps['image'] ) ) {
						$entry['image'] = (string) $ps['image'];
					}
					$products_services[] = $entry;
				}
			}
		}

		$raw_gal = json_decode( (string) ( $row['gallery_json'] ?? '[]' ), true );
		$gallery = is_array( $raw_gal ) ? array_values( array_filter( $raw_gal, 'is_string' ) ) : array();

		return array(
			'id'               => (int) $row['id'],
			'slug'             => $row['slug'],
			'name'             => $row['name'],
			'industryId'       => (int) $row['industry_id'],
			'industryName'     => $row['industry_name'],
			'ownerName'        => $row['owner_name'],
			'taxCode'          => $row['tax_code'],
			'phone'            => $row['phone'],
			'email'            => $row['email'],
			'website'          => $row['website'],
			'address'          => $row['address'],
			'hamletName'       => $row['hamlet_name'],
			'coords'           => array( (float) $row['lng'], (float) $row['lat'] ),
			'lng'              => (float) $row['lng'],
			'lat'              => (float) $row['lat'],
			'heroImage'        => $row['hero_image'],
			'description'      => (string) ( $row['description'] ?? '' ),
			'productsServices' => $products_services,
			'gallery'          => $gallery,
			'status'           => $row['status'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_businesses_seeded_v4' ) ) {
			return;
		}
		$table     = PGD_Biz_DB::businesses_table();
		$json_file = PGD_BIZ_DIR . 'assets/data/phu-giao-businesses.json';
		if ( file_exists( $json_file ) ) {
			$items = json_decode( (string) file_get_contents( $json_file ), true );
			if ( is_array( $items ) && ! empty( $items ) ) {
				$valid_slugs = array();
				foreach ( $items as $item ) {
					$s = sanitize_title( $item['slug'] ?? ( $item['name'] ?? '' ) );
					if ( '' !== $s ) {
						$valid_slugs[] = $s;
					}
				}
				if ( ! empty( $valid_slugs ) ) {
					$placeholders = implode( ',', array_fill( 0, count( $valid_slugs ), '%s' ) );
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE slug NOT IN ({$placeholders})", $valid_slugs ) );
				}
				$existing_slugs = $wpdb->get_col( "SELECT slug FROM {$table}" );
				$existing_map   = is_array( $existing_slugs ) ? array_flip( $existing_slugs ) : array();
				foreach ( $items as $item ) {
					$slug = sanitize_title( $item['slug'] ?? ( $item['name'] ?? '' ) );
					if ( '' === $slug || isset( $existing_map[ $slug ] ) ) {
						continue;
					}
					self::create( $item );
					$existing_map[ $slug ] = true;
				}
				update_option( 'pgd_businesses_seeded_v4', 1 );
				update_option( 'pgd_businesses_seeded_v3', 1 );
				update_option( 'pgd_businesses_seeded_v2', 1 );
				update_option( 'pgd_businesses_seeded', 1 );
				return;
			}
		}

		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_businesses_seeded_v4', 1 );
			return;
		}
		$defaults = array(
			array( 'slug' => 'unifarm-phu-giao', 'name' => 'Khu Nông Nghiệp Công Nghệ Cao Unifarm', 'industryName' => 'Nông nghiệp công nghệ cao', 'address' => 'Vùng chuyên canh liên ấp Tây Bắc, Xã Phú Giáo', 'hamletName' => 'Ấp Bình An', 'lng' => 106.823554, 'lat' => 11.355042, 'description' => 'Mô hình nông nghiệp 4.0 xuất khẩu chuối, dưa lưới chuẩn quốc tế.' ),
			array( 'slug' => 'cao-su-phuoc-hoa', 'name' => 'Công Ty Cổ Phần Cao Su Phước Hòa', 'industryName' => 'Công nghiệp & Chế biến', 'address' => 'Ấp 1, Xã Phú Giáo', 'hamletName' => 'Ấp 1', 'lng' => 106.786000, 'lat' => 11.293900, 'description' => 'Doanh nghiệp chế biến mủ cao su truyền thống hàng đầu khu vực.' ),
			array( 'slug' => 'agribank-phu-giao', 'name' => 'Agribank Chi Nhánh Xã Phú Giáo', 'industryName' => 'Thương mại & Dịch vụ', 'address' => 'Số 01 Đường Độc Lập, Ấp 2, Xã Phú Giáo', 'hamletName' => 'Ấp 2', 'lng' => 106.802000, 'lat' => 11.294000, 'description' => 'Ngân hàng nông nghiệp và phát triển nông thôn phục vụ người dân địa phương.' ),
		);
		foreach ( $defaults as $item ) {
			self::create( $item );
		}
		update_option( 'pgd_businesses_seeded_v2', 1 );
		update_option( 'pgd_businesses_seeded', 1 );
	}
}

/* ── UC 4 & 5: Quản lý công trình, dự án & Cập nhật tiến độ ── */
class PGD_Project_Repo {

	const STATUS_LABELS = array(
		'planning'    => 'Chuẩn bị đầu tư',
		'in_progress' => 'Đang thi công',
		'completed'   => 'Hoàn thành',
		'paused'      => 'Tạm dừng',
	);

	public static function get_all( array $args = array() ) {
		global $wpdb;
		$table  = PGD_Biz_DB::projects_table();
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC';
		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'format_row' ), $rows ) : array();
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = PGD_Biz_DB::projects_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? self::format_row( $row ) : null;
	}

	public static function create( array $data ) {
		global $wpdb;
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$table = PGD_Biz_DB::projects_table();
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $clean['slug'] ) ) ) {
			$clean['slug'] .= '-' . wp_rand( 100, 999 );
		}
		$wpdb->insert( $table, $clean );
		return self::get_by_id( (int) $wpdb->insert_id );
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy công trình/dự án.', array( 'status' => 404 ) );
		}
		$clean = self::sanitize( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		unset( $clean['slug'] );
		if ( ! array_key_exists( 'milestones', $data ) ) {
			unset( $clean['milestones_json'] );
		}
		if ( ! array_key_exists( 'images', $data ) ) {
			unset( $clean['images_json'] );
		}
		$wpdb->update( PGD_Biz_DB::projects_table(), $clean, array( 'id' => $id ) );
		return self::get_by_id( $id );
	}

	public static function update_progress( $id, array $data ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! self::get_by_id( $id ) ) {
			return new WP_Error( 'pgd_not_found', 'Không tìm thấy công trình/dự án.', array( 'status' => 404 ) );
		}
		$status = sanitize_key( $data['status'] ?? 'in_progress' );
		if ( ! isset( self::STATUS_LABELS[ $status ] ) ) {
			$status = 'in_progress';
		}
		$percent = max( 0, min( 100, (int) ( $data['progressPercent'] ?? 0 ) ) );

		$milestones = array();
		if ( is_array( $data['milestones'] ?? null ) ) {
			foreach ( $data['milestones'] as $m ) {
				if ( ! is_array( $m ) ) {
					continue;
				}
				$title = sanitize_text_field( $m['title'] ?? '' );
				if ( '' !== $title ) {
					$milestones[] = array(
						'title'  => $title,
						'date'   => sanitize_text_field( $m['date'] ?? '' ),
						'status' => sanitize_text_field( $m['status'] ?? 'Hoàn thành' ),
					);
				}
			}
		}

		$images = array();
		if ( is_array( $data['images'] ?? null ) ) {
			foreach ( $data['images'] as $img ) {
				$url = esc_url_raw( (string) $img );
				if ( '' !== $url ) {
					$images[] = $url;
				}
			}
		}

		$wpdb->update(
			PGD_Biz_DB::projects_table(),
			array(
				'status'           => $status,
				'progress_percent' => $percent,
				'milestones_json'  => wp_json_encode( $milestones, JSON_UNESCAPED_UNICODE ),
				'images_json'      => wp_json_encode( $images ),
			),
			array( 'id' => $id )
		);
		return self::get_by_id( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( PGD_Biz_DB::projects_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		return true;
	}

	private static function sanitize( array $data ) {
		$name = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'pgd_invalid_project', 'Tên công trình/dự án không được để trống.', array( 'status' => 400 ) );
		}
		$status = sanitize_key( $data['status'] ?? 'in_progress' );
		if ( ! isset( self::STATUS_LABELS[ $status ] ) ) {
			$status = 'in_progress';
		}

		return array(
			'slug'             => sanitize_title( $data['slug'] ?? $name ),
			'name'             => $name,
			'project_type'     => sanitize_text_field( $data['projectType'] ?? 'Hạ tầng giao thông' ),
			'investor'         => sanitize_text_field( $data['investor'] ?? '' ),
			'contractor'       => sanitize_text_field( $data['contractor'] ?? '' ),
			'location'         => sanitize_text_field( $data['location'] ?? '' ),
			'lng'              => (float) ( $data['lng'] ?? $data['coords'][0] ?? 106.793477 ),
			'lat'              => (float) ( $data['lat'] ?? $data['coords'][1] ?? 11.287678 ),
			'budget'           => sanitize_text_field( $data['budget'] ?? '' ),
			'start_date'       => sanitize_text_field( $data['startDate'] ?? '' ),
			'end_date'         => sanitize_text_field( $data['endDate'] ?? '' ),
			'progress_percent' => max( 0, min( 100, (int) ( $data['progressPercent'] ?? 0 ) ) ),
			'status'           => $status,
			'description'      => sanitize_textarea_field( $data['description'] ?? '' ),
			'milestones_json'  => wp_json_encode( is_array( $data['milestones'] ?? null ) ? $data['milestones'] : array(), JSON_UNESCAPED_UNICODE ),
			'images_json'      => wp_json_encode( is_array( $data['images'] ?? null ) ? $data['images'] : array() ),
		);
	}

	private static function format_row( array $row ) {
		$status = $row['status'];
		return array(
			'id'              => (int) $row['id'],
			'slug'            => $row['slug'],
			'name'            => $row['name'],
			'projectType'     => $row['project_type'],
			'investor'        => $row['investor'],
			'contractor'      => $row['contractor'],
			'location'        => $row['location'],
			'coords'          => array( (float) $row['lng'], (float) $row['lat'] ),
			'lng'             => (float) $row['lng'],
			'lat'             => (float) $row['lat'],
			'budget'          => $row['budget'],
			'startDate'       => $row['start_date'],
			'endDate'         => $row['end_date'],
			'progressPercent' => (int) $row['progress_percent'],
			'status'          => $status,
			'statusLabel'     => self::STATUS_LABELS[ $status ] ?? $status,
			'description'     => (string) ( $row['description'] ?? '' ),
			'milestones'      => json_decode( (string) ( $row['milestones_json'] ?? '[]' ), true ) ?: array(),
			'images'          => json_decode( (string) ( $row['images_json'] ?? '[]' ), true ) ?: array(),
			'updatedAt'       => $row['updated_at'],
		);
	}

	public static function seed_defaults_if_empty() {
		global $wpdb;
		if ( get_option( 'pgd_projects_seeded' ) ) {
			return;
		}
		$table = PGD_Biz_DB::projects_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
			update_option( 'pgd_projects_seeded', 1 );
			return;
		}
		self::create(
			array(
				'slug'            => 'cum-cong-nghiep-tam-lap',
				'name'            => 'Cụm Công nghiệp Tam Lập 1 & 2',
				'projectType'     => 'Hạ tầng công nghiệp',
				'investor'        => 'UBND Xã Phú Giáo & Đối tác hạ tầng',
				'contractor'      => 'Công ty Xây dựng Hạ tầng Miền Đông',
				'location'        => 'Ấp Tam Lập, Xã Phú Giáo',
				'lng'             => 106.879000,
				'lat'             => 11.288000,
				'budget'          => '450 tỷ VNĐ',
				'startDate'       => '2025-03-01',
				'endDate'         => '2027-06-30',
				'progressPercent' => 65,
				'status'          => 'in_progress',
				'description'     => 'Xây dựng hạ tầng kỹ thuật đồng bộ thu hút doanh nghiệp chế biến nông sản và công nghiệp sạch.',
				'milestones'      => array(
					array( 'title' => 'Giải phóng mặt bằng & san lấp', 'date' => '2025-09-15', 'status' => 'Hoàn thành' ),
					array( 'title' => 'Thi công đường trục chính & điện nước', 'date' => '2026-08-30', 'status' => 'Đang thực hiện' ),
				),
			)
		);
		self::create(
			array(
				'slug'            => 'tuyen-duong-so-4-0-phuoc-vinh',
				'name'            => 'Tuyến đường 4.0 & Số hóa hộ kinh doanh',
				'projectType'     => 'Chuyển đổi số',
				'investor'        => 'UBND Xã Phú Giáo',
				'contractor'      => 'Trung tâm Chuyển đổi số Phú Giáo',
				'location'        => 'Trung tâm Ấp 5 - Ấp 2, Xã Phú Giáo',
				'lng'             => 106.798888,
				'lat'             => 11.304895,
				'budget'          => '12 tỷ VNĐ',
				'startDate'       => '2026-01-01',
				'endDate'         => '2026-12-31',
				'progressPercent' => 90,
				'status'          => 'in_progress',
				'description'     => 'Số hóa toàn bộ cơ sở kinh doanh, thanh toán không tiền mặt và bản đồ GIS tuyến đường trung tâm.',
				'milestones'      => array(
					array( 'title' => 'Khảo sát & gắn mã QR hộ kinh doanh', 'date' => '2026-05-20', 'status' => 'Hoàn thành' ),
				),
			)
		);
		update_option( 'pgd_projects_seeded', 1 );
	}
}
