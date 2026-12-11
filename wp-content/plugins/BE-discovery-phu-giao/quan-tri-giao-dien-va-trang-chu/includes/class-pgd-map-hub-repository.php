<?php
/**
 * Repository for Home Page Interactive Map Hub 360° (Bản đồ số 360°).
 * Stores subtitle, backgroundImage, and left/right cards in wp_options.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Map_Hub_Repository {

	const OPTION_KEY = 'pgd_map_hub_config';

	const ALLOWED_ICONS = array(
		'map',
		'landmark',
		'heart',
		'graduation',
		'building',
		'culture',
		'trees',
		'store',
		'compass',
		'utensils',
		'bed',
		'leaf',
	);

	const ALLOWED_THEMES = array(
		'teal',
		'emerald',
		'red',
		'sky',
		'indigo',
		'rose',
		'amber',
		'purple',
	);

	const ALLOWED_MAP_CATEGORIES = array(
		'commune',
		'admin',
		'medical',
		'school',
		'business',
		'culture',
		'nature',
		'market',
		'ocop',
		'food',
		'stay',
	);

	public static function defaults() {
		return array(
			'subtitle'        => 'Khám phá – Kết nối – Trải nghiệm',
			'backgroundImage' => '/images/hero-phu-giao-nature.jpg',
			'cards'           => array(
				array(
					'id'          => 'hamlet',
					'side'        => 'left',
					'badge'       => 'ĐỊA GIỚI HÀNH CHÍNH',
					'title'       => '17 ấp xã Phú Giáo',
					'icon'        => 'map',
					'colorTheme'  => 'teal',
					'mapCategory' => 'commune',
					'detailHref'  => '/ban-do-so?layer=commune',
					'isActive'    => true,
					'sortOrder'   => 1,
				),
				array(
					'id'          => 'admin',
					'side'        => 'left',
					'badge'       => 'CƠ QUAN HÀNH CHÍNH',
					'title'       => 'Trụ sở cơ quan công quyền',
					'icon'        => 'landmark',
					'colorTheme'  => 'emerald',
					'mapCategory' => 'admin',
					'detailHref'  => '/ban-do-so-tim-kiem?category=admin',
					'isActive'    => true,
					'sortOrder'   => 2,
				),
				array(
					'id'          => 'medical',
					'side'        => 'left',
					'badge'       => 'Y TẾ',
					'title'       => 'Cơ sở y tế & Sức khỏe',
					'icon'        => 'heart',
					'colorTheme'  => 'red',
					'mapCategory' => 'medical',
					'detailHref'  => '/y-te',
					'isActive'    => true,
					'sortOrder'   => 3,
				),
				array(
					'id'          => 'school',
					'side'        => 'left',
					'badge'       => 'GIÁO DỤC',
					'title'       => 'Cơ sở giáo dục',
					'icon'        => 'graduation',
					'colorTheme'  => 'sky',
					'mapCategory' => 'school',
					'detailHref'  => '/truong-hoc',
					'isActive'    => true,
					'sortOrder'   => 4,
				),
				array(
					'id'          => 'business',
					'side'        => 'right',
					'badge'       => 'DOANH NGHIỆP',
					'title'       => 'Doanh nghiệp & Cơ sở KD',
					'icon'        => 'building',
					'colorTheme'  => 'indigo',
					'mapCategory' => 'business',
					'detailHref'  => '/doanh-nghiep',
					'isActive'    => true,
					'sortOrder'   => 5,
				),
				array(
					'id'          => 'culture',
					'side'        => 'right',
					'badge'       => 'VĂN HÓA & DI TÍCH',
					'title'       => 'Di tích & Thiết chế văn hóa',
					'icon'        => 'culture',
					'colorTheme'  => 'rose',
					'mapCategory' => 'culture',
					'detailHref'  => '/ban-do-so-tim-kiem?category=culture',
					'isActive'    => true,
					'sortOrder'   => 6,
				),
				array(
					'id'          => 'nature',
					'side'        => 'right',
					'badge'       => 'CẢNH QUAN',
					'title'       => 'Sinh thái & Môi trường',
					'icon'        => 'trees',
					'colorTheme'  => 'emerald',
					'mapCategory' => 'nature',
					'detailHref'  => '/ban-do-so-tim-kiem?category=nature',
					'isActive'    => true,
					'sortOrder'   => 7,
				),
				array(
					'id'          => 'market',
					'side'        => 'right',
					'badge'       => 'THƯƠNG MẠI',
					'title'       => 'Chợ & Điểm giao thương',
					'icon'        => 'store',
					'colorTheme'  => 'amber',
					'mapCategory' => 'market',
					'detailHref'  => '/ban-do-so-tim-kiem?category=market',
					'isActive'    => true,
					'sortOrder'   => 8,
				),
			),
		);
	}

	private static function sanitize_href( $raw ) {
		$url = trim( (string) $raw );
		if ( '' === $url ) {
			return '/ban-do-so';
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return preg_replace( '/[^a-zA-Z0-9\/_\-\?\=\&\%\#\.\:]/', '', $url );
		}
		return esc_url_raw( $url );
	}

	private static function sanitize_image_url( $raw ) {
		$url = trim( (string) $raw );
		if ( '' === $url ) {
			return '/images/hero-phu-giao-nature.jpg';
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return preg_replace( '/[^a-zA-Z0-9\/_\-\.\?\=\%]/', '', $url );
		}
		return esc_url_raw( $url );
	}

	public static function sanitize_cards( array $cards ) {
		$clean = array();
		$seen  = array();
		$order = 1;

		foreach ( $cards as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$badge = sanitize_text_field( (string) ( $item['badge'] ?? '' ) );
			$title = sanitize_text_field( (string) ( $item['title'] ?? '' ) );
			if ( '' === $badge && '' === $title ) {
				continue;
			}

			$id = sanitize_key( (string) ( $item['id'] ?? '' ) );
			if ( '' === $id ) {
				$id = 'card_' . $order;
			}
			$base_id = $id;
			$suffix  = 2;
			while ( isset( $seen[ $id ] ) ) {
				$id = $base_id . '_' . $suffix++;
			}
			$seen[ $id ] = true;

			$side        = ( 'right' === ( $item['side'] ?? '' ) ) ? 'right' : 'left';
			$icon        = in_array( $item['icon'] ?? '', self::ALLOWED_ICONS, true ) ? $item['icon'] : 'map';
			$color_theme = in_array( $item['colorTheme'] ?? '', self::ALLOWED_THEMES, true ) ? $item['colorTheme'] : 'emerald';
			$raw_cat     = sanitize_key( (string) ( $item['mapCategory'] ?? '' ) );
			$map_cat     = '' !== $raw_cat ? $raw_cat : 'commune';

			$clean[] = array(
				'id'          => $id,
				'side'        => $side,
				'badge'       => '' !== $badge ? $badge : mb_strtoupper( $title, 'UTF-8' ),
				'title'       => '' !== $title ? $title : $badge,
				'icon'        => $icon,
				'colorTheme'  => $color_theme,
				'mapCategory' => $map_cat,
				'detailHref'  => self::sanitize_href( $item['detailHref'] ?? '/ban-do-so' ),
				'isActive'    => filter_var( $item['isActive'] ?? true, FILTER_VALIDATE_BOOLEAN ),
				'sortOrder'   => $order++,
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

		$subtitle = isset( $saved['subtitle'] ) ? sanitize_text_field( (string) $saved['subtitle'] ) : $defaults['subtitle'];
		$bg       = isset( $saved['backgroundImage'] ) ? self::sanitize_image_url( $saved['backgroundImage'] ) : $defaults['backgroundImage'];
		$cards    = ( isset( $saved['cards'] ) && is_array( $saved['cards'] ) && ! empty( $saved['cards'] ) )
			? self::sanitize_cards( $saved['cards'] )
			: $defaults['cards'];

		return array(
			'subtitle'        => $subtitle,
			'backgroundImage' => $bg,
			'cards'           => $cards,
		);
	}

	public static function update( array $data ) {
		$current = self::get();

		$subtitle = array_key_exists( 'subtitle', $data )
			? sanitize_text_field( (string) $data['subtitle'] )
			: $current['subtitle'];

		$bg = array_key_exists( 'backgroundImage', $data )
			? self::sanitize_image_url( $data['backgroundImage'] )
			: $current['backgroundImage'];

		$cards = ( isset( $data['cards'] ) && is_array( $data['cards'] ) )
			? self::sanitize_cards( $data['cards'] )
			: $current['cards'];

		if ( empty( $cards ) ) {
			$cards = self::defaults()['cards'];
		}

		$payload = array(
			'subtitle'        => $subtitle,
			'backgroundImage' => $bg,
			'cards'           => $cards,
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
