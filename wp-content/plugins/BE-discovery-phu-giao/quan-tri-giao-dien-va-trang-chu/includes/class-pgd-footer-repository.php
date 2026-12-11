<?php
/**
 * Repository for Footer Configuration (Quản lý Chân trang).
 * Stores administrative info, background image, and copyright text in wp_options.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Footer_Repository {

	const OPTION_KEY = 'pgd_footer_config';

	public static function defaults() {
		return array(
			'adminHeading'    => 'Thông Tin Hành Chính',
			'managingAgency'  => 'Ủy ban nhân dân Xã Phú Giáo',
			'responsibleUnit' => 'Phòng Văn hóa - Xã hội Xã Phú Giáo',
			'address'         => 'Khu phố 2, Xã Phú Giáo, TP. Hồ Chí Minh',
			'phone'           => '0274.3672.222',
			'website'         => 'phugiao.tphcm.gov.vn',
			'backgroundImage' => '/images/hero-phu-giao-sunrise-field.jpg',
			'copyrightText'   => '© ' . gmdate( 'Y' ) . ' Xã Phú Giáo · Cổng Thông Tin Số.',
			'linkColumns'     => array(
				array(
					'title' => 'Giới Thiệu',
					'links' => array(
						array( 'label' => 'Về chúng tôi', 'href' => '/gioi-thieu/ve-chung-toi' ),
						array( 'label' => 'Cơ cấu tổ chức', 'href' => '/gioi-thieu/co-cau-to-chuc' ),
						array( 'label' => 'Ban lãnh đạo', 'href' => '/gioi-thieu/ban-lanh-dao' ),
						array( 'label' => 'Bản đồ số', 'href' => '/ban-do-so' ),
						array( 'label' => 'Doanh nghiệp', 'href' => '/doanh-nghiep' ),
					),
				),
				array(
					'title' => 'Tin Tức & Hoạt Động',
					'links' => array(
						array( 'label' => 'Khoảnh khắc Phú Giáo', 'href' => '/hinh-anh-dia-phu-giao' ),
						array( 'label' => 'Tin tức chung', 'href' => '/tin-tuc/tin-tuc-chung' ),
						array( 'label' => 'Thông báo hành chính', 'href' => '/tin-tuc/thong-bao' ),
						array( 'label' => 'Tổ chức sự kiện', 'href' => '/tin-tuc/to-chuc-su-kien' ),
					),
				),
			),
			'blocks'          => array(
				array(
					'id'        => 'brand',
					'type'      => 'brand',
					'title'     => 'Thương hiệu & Giới thiệu',
					'isVisible' => true,
					'links'     => array(),
				),
				array(
					'id'        => 'links_intro',
					'type'      => 'links',
					'title'     => 'Giới Thiệu',
					'isVisible' => true,
					'links'     => array(
						array( 'label' => 'Về chúng tôi', 'href' => '/gioi-thieu/ve-chung-toi' ),
						array( 'label' => 'Cơ cấu tổ chức', 'href' => '/gioi-thieu/co-cau-to-chuc' ),
						array( 'label' => 'Ban lãnh đạo', 'href' => '/gioi-thieu/ban-lanh-dao' ),
						array( 'label' => 'Bản đồ số', 'href' => '/ban-do-so' ),
						array( 'label' => 'Doanh nghiệp', 'href' => '/doanh-nghiep' ),
					),
				),
				array(
					'id'        => 'links_news',
					'type'      => 'links',
					'title'     => 'Tin Tức & Hoạt Động',
					'isVisible' => true,
					'links'     => array(
						array( 'label' => 'Khoảnh khắc Phú Giáo', 'href' => '/hinh-anh-dia-phu-giao' ),
						array( 'label' => 'Tin tức chung', 'href' => '/tin-tuc/tin-tuc-chung' ),
						array( 'label' => 'Thông báo hành chính', 'href' => '/tin-tuc/thong-bao' ),
						array( 'label' => 'Tổ chức sự kiện', 'href' => '/tin-tuc/to-chuc-su-kien' ),
					),
				),
				array(
					'id'        => 'admin_info',
					'type'      => 'admin_info',
					'title'     => 'Thông Tin Hành Chính',
					'isVisible' => true,
					'links'     => array(),
				),
			),
		);
	}

	private static function sanitize_image_url( $raw ) {
		$url = trim( (string) $raw );
		if ( '' === $url ) {
			return '/images/hero-phu-giao-sunrise-field.jpg';
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return preg_replace( '/[^a-zA-Z0-9\/_\-\.\?\=\%]/', '', $url );
		}
		return esc_url_raw( $url );
	}

	private static function sanitize_href( $raw ) {
		$url = trim( (string) $raw );
		if ( '' === $url ) {
			return '/';
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return preg_replace( '/[^a-zA-Z0-9\/_\-\?\=\&\%\#\.\:]/', '', $url );
		}
		return esc_url_raw( $url );
	}

	private static function sanitize_link_columns( $raw_cols ) {
		if ( ! is_array( $raw_cols ) ) {
			return array();
		}
		$clean = array();
		foreach ( $raw_cols as $col ) {
			if ( ! is_array( $col ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) ( $col['title'] ?? '' ) );
			$links = array();
			if ( isset( $col['links'] ) && is_array( $col['links'] ) ) {
				foreach ( $col['links'] as $lnk ) {
					if ( ! is_array( $lnk ) ) {
						continue;
					}
					$lbl = sanitize_text_field( (string) ( $lnk['label'] ?? '' ) );
					if ( '' === $lbl ) {
						continue;
					}
					$links[] = array(
						'label' => $lbl,
						'href'  => self::sanitize_href( $lnk['href'] ?? '/' ),
					);
				}
			}
			if ( '' === $title && empty( $links ) ) {
				continue;
			}
			$clean[] = array(
				'title' => '' !== $title ? $title : 'Liên kết',
				'links' => $links,
			);
		}
		return $clean;
	}

	private static function sanitize_blocks( $raw_blocks ) {
		if ( ! is_array( $raw_blocks ) ) {
			return array();
		}
		$clean = array();
		$idx   = 1;
		foreach ( $raw_blocks as $b ) {
			if ( ! is_array( $b ) ) {
				continue;
			}
			$type  = in_array( $b['type'] ?? '', array( 'brand', 'links', 'admin_info' ), true ) ? $b['type'] : 'links';
			$id    = sanitize_key( (string) ( $b['id'] ?? '' ) );
			if ( '' === $id ) {
				$id = 'block_' . $idx;
			}
			$idx++;
			$title = sanitize_text_field( (string) ( $b['title'] ?? '' ) );
			$links = array();
			if ( 'links' === $type && isset( $b['links'] ) && is_array( $b['links'] ) ) {
				foreach ( $b['links'] as $lnk ) {
					if ( ! is_array( $lnk ) ) {
						continue;
					}
					$lbl = sanitize_text_field( (string) ( $lnk['label'] ?? '' ) );
					if ( '' === $lbl ) {
						continue;
					}
					$links[] = array(
						'label' => $lbl,
						'href'  => self::sanitize_href( $lnk['href'] ?? '/' ),
					);
				}
			}
			$clean[] = array(
				'id'        => $id,
				'type'      => $type,
				'title'     => '' !== $title ? $title : ( 'brand' === $type ? 'Thương hiệu & Giới thiệu' : ( 'admin_info' === $type ? 'Thông Tin Hành Chính' : 'Liên kết' ) ),
				'isVisible' => filter_var( $b['isVisible'] ?? true, FILTER_VALIDATE_BOOLEAN ),
				'links'     => $links,
			);
		}
		return $clean;
	}

	public static function get() {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION_KEY, null );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$link_cols = array_key_exists( 'linkColumns', $saved )
			? self::sanitize_link_columns( $saved['linkColumns'] )
			: $defaults['linkColumns'];

		$blocks = ( array_key_exists( 'blocks', $saved ) && is_array( $saved['blocks'] ) )
			? self::sanitize_blocks( $saved['blocks'] )
			: $defaults['blocks'];

		return array(
			'adminHeading'    => sanitize_text_field( (string) ( $saved['adminHeading'] ?? $defaults['adminHeading'] ) ),
			'managingAgency'  => sanitize_text_field( (string) ( $saved['managingAgency'] ?? $defaults['managingAgency'] ) ),
			'responsibleUnit' => sanitize_text_field( (string) ( $saved['responsibleUnit'] ?? $defaults['responsibleUnit'] ) ),
			'address'         => sanitize_text_field( (string) ( $saved['address'] ?? $defaults['address'] ) ),
			'phone'           => sanitize_text_field( (string) ( $saved['phone'] ?? $defaults['phone'] ) ),
			'website'         => sanitize_text_field( (string) ( $saved['website'] ?? $defaults['website'] ) ),
			'backgroundImage' => self::sanitize_image_url( $saved['backgroundImage'] ?? $defaults['backgroundImage'] ),
			'copyrightText'   => sanitize_text_field( (string) ( $saved['copyrightText'] ?? $defaults['copyrightText'] ) ),
			'linkColumns'     => $link_cols,
			'blocks'          => $blocks,
		);
	}

	public static function update( array $data ) {
		$current = self::get();
		$blocks  = array_key_exists( 'blocks', $data )
			? self::sanitize_blocks( $data['blocks'] )
			: $current['blocks'];

		$link_cols = array_key_exists( 'linkColumns', $data )
			? self::sanitize_link_columns( $data['linkColumns'] )
			: $current['linkColumns'];

		if ( array_key_exists( 'blocks', $data ) && ! array_key_exists( 'linkColumns', $data ) ) {
			$link_cols = array();
			foreach ( $blocks as $b ) {
				if ( 'links' === $b['type'] && ! empty( $b['isVisible'] ) ) {
					$link_cols[] = array(
						'title' => $b['title'],
						'links' => $b['links'],
					);
				}
			}
		}

		$payload = array(
			'adminHeading'    => array_key_exists( 'adminHeading', $data ) ? sanitize_text_field( (string) $data['adminHeading'] ) : $current['adminHeading'],
			'managingAgency'  => array_key_exists( 'managingAgency', $data ) ? sanitize_text_field( (string) $data['managingAgency'] ) : $current['managingAgency'],
			'responsibleUnit' => array_key_exists( 'responsibleUnit', $data ) ? sanitize_text_field( (string) $data['responsibleUnit'] ) : $current['responsibleUnit'],
			'address'         => array_key_exists( 'address', $data ) ? sanitize_text_field( (string) $data['address'] ) : $current['address'],
			'phone'           => array_key_exists( 'phone', $data ) ? sanitize_text_field( (string) $data['phone'] ) : $current['phone'],
			'website'         => array_key_exists( 'website', $data ) ? sanitize_text_field( (string) $data['website'] ) : $current['website'],
			'backgroundImage' => array_key_exists( 'backgroundImage', $data ) ? self::sanitize_image_url( $data['backgroundImage'] ) : $current['backgroundImage'],
			'copyrightText'   => array_key_exists( 'copyrightText', $data ) ? sanitize_text_field( (string) $data['copyrightText'] ) : $current['copyrightText'],
			'linkColumns'     => $link_cols,
			'blocks'          => $blocks,
		);

		update_option( self::OPTION_KEY, $payload );
		return self::get();
	}

	public static function reset_defaults() {
		$defaults = self::defaults();
		update_option( self::OPTION_KEY, $defaults );
		return $defaults;
	}
}
