<?php
/**
 * Repository for Overview Stats (UC 3: Thông tin tổng quan).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Overview_Repository {

	const OPTION_KEY = 'pgd_overview_settings';

	public static function defaults() {
		return array(
			'population'    => '38.812 người',
			'households'    => '13.290 hộ',
			'hamletsCount'  => '17 ấp',
			'area'          => '130,8 km²',
			'indicators'    => array(),
			'overviewStats' => null,
		);
	}

	private static function build_legacy_overview_stats( array $merged ) {
		$rows = array();
		if ( '' !== trim( (string) ( $merged['population'] ?? '' ) ) ) {
			$rows[] = array( 'label' => 'Dân số', 'value' => (string) $merged['population'] );
		}
		if ( '' !== trim( (string) ( $merged['households'] ?? '' ) ) ) {
			$rows[] = array( 'label' => 'Số hộ dân', 'value' => (string) $merged['households'] );
		}
		if ( '' !== trim( (string) ( $merged['hamletsCount'] ?? '' ) ) ) {
			$rows[] = array( 'label' => 'Số ấp / khu phố', 'value' => (string) $merged['hamletsCount'] );
		}
		if ( '' !== trim( (string) ( $merged['area'] ?? '' ) ) ) {
			$rows[] = array( 'label' => 'Diện tích', 'value' => (string) $merged['area'] );
		}
		if ( is_array( $merged['indicators'] ?? null ) ) {
			foreach ( $merged['indicators'] as $ind ) {
				if ( is_array( $ind ) && ( '' !== trim( (string) ( $ind['label'] ?? '' ) ) || '' !== trim( (string) ( $ind['value'] ?? '' ) ) ) ) {
					$rows[] = array(
						'label' => (string) ( $ind['label'] ?? '' ),
						'value' => (string) ( $ind['value'] ?? '' ),
					);
				}
			}
		}
		return $rows;
	}

	public static function get() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$merged = wp_parse_args( $saved, self::defaults() );
		if ( ! is_array( $merged['indicators'] ) ) {
			$merged['indicators'] = array();
		}

		if ( ! is_array( $merged['overviewStats'] ) ) {
			$merged['overviewStats'] = self::build_legacy_overview_stats( $merged );
		}

		// Load dynamic stats for all banners so overview & destination banners are managed uniformly here.
		$banners           = PGD_Banner_Repository::get_all( array( 'position' => 'all' ) );
		$overview_banner   = null;
		$destination_stats = array();
		foreach ( $banners as $banner ) {
			$btype = $banner['type'] ?? '';
			if ( 'overview' === $btype && null === $overview_banner ) {
				$overview_banner = array(
					'id'   => (int) $banner['id'],
					'name' => $banner['name'] ?: 'XÃ PHÚ GIÁO',
				);
			} elseif ( 'destination' === $btype ) {
				$destination_stats[] = array(
					'id'    => (int) $banner['id'],
					'name'  => $banner['name'],
					'stats' => is_array( $banner['stats'] ) ? $banner['stats'] : array(),
				);
			}
		}
		$merged['overviewBanner']   = $overview_banner ?: array( 'id' => 0, 'name' => 'Banner Tổng quan' );
		$merged['destinationStats'] = $destination_stats;

		return $merged;
	}

	public static function update( array $data ) {
		global $wpdb;
		$current = self::get();

		if ( isset( $data['overviewStats'] ) && is_array( $data['overviewStats'] ) ) {
			$overview_stats = self::sanitize_stat_rows( $data['overviewStats'] );

			// Keep legacy fields synced when matching labels exist (used by Giới thiệu page).
			$population    = $current['population'];
			$households    = $current['households'];
			$hamlets_count = $current['hamletsCount'];
			$area          = $current['area'];
			foreach ( $overview_stats as $row ) {
				$lbl = mb_strtolower( $row['label'], 'UTF-8' );
				if ( false !== mb_strpos( $lbl, 'dân số', 0, 'UTF-8' ) ) {
					$population = $row['value'];
				} elseif ( false !== mb_strpos( $lbl, 'hộ dân', 0, 'UTF-8' ) || false !== mb_strpos( $lbl, 'hộ gia đình', 0, 'UTF-8' ) ) {
					$households = $row['value'];
				} elseif ( false !== mb_strpos( $lbl, 'ấp', 0, 'UTF-8' ) || false !== mb_strpos( $lbl, 'khu phố', 0, 'UTF-8' ) ) {
					$hamlets_count = $row['value'];
				} elseif ( false !== mb_strpos( $lbl, 'diện tích', 0, 'UTF-8' ) ) {
					$area = $row['value'];
				}
			}

			$payload = array(
				'population'    => $population,
				'households'    => $households,
				'hamletsCount'  => $hamlets_count,
				'area'          => $area,
				'indicators'    => array(),
				'overviewStats' => $overview_stats,
			);

			// Also sync stats_json on overview banner(s) in wp_pgd_banners.
			$banners_table = PGD_DB::banners_table();
			$wpdb->update(
				$banners_table,
				array( 'stats_json' => wp_json_encode( $overview_stats, JSON_UNESCAPED_UNICODE ) ),
				array( 'slide_type' => 'overview' ),
				array( '%s' ),
				array( '%s' )
			);
		} else {
			$indicators_raw = $data['indicators'] ?? $current['indicators'];
			$indicators     = self::sanitize_stat_rows( $indicators_raw );

			$payload = array(
				'population'   => sanitize_text_field( $data['population'] ?? $current['population'] ),
				'households'   => sanitize_text_field( $data['households'] ?? $current['households'] ),
				'hamletsCount' => sanitize_text_field( $data['hamletsCount'] ?? $data['hamlets_count'] ?? $current['hamletsCount'] ),
				'area'         => sanitize_text_field( $data['area'] ?? $current['area'] ),
				'indicators'   => $indicators,
			);
			$payload['overviewStats'] = self::build_legacy_overview_stats( $payload );
		}

		update_option( self::OPTION_KEY, $payload );

		// Update dynamic stats for destination banners if provided.
		if ( isset( $data['destinationStats'] ) && is_array( $data['destinationStats'] ) ) {
			$banners_table = PGD_DB::banners_table();
			foreach ( $data['destinationStats'] as $dest ) {
				if ( ! is_array( $dest ) || empty( $dest['id'] ) ) {
					continue;
				}
				$banner_id = absint( $dest['id'] );
				$stats     = self::sanitize_stat_rows( $dest['stats'] ?? array() );
				$wpdb->update(
					$banners_table,
					array( 'stats_json' => wp_json_encode( $stats, JSON_UNESCAPED_UNICODE ) ),
					array( 'id' => $banner_id ),
					array( '%s' ),
					array( '%d' )
				);
			}
		}

		return self::get();
	}

	private static function sanitize_stat_rows( $rows ) {
		$clean = array();
		if ( ! is_array( $rows ) ) {
			return $clean;
		}
		foreach ( $rows as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$label = sanitize_text_field( $item['label'] ?? '' );
			$value = sanitize_text_field( $item['value'] ?? '' );
			if ( '' !== $label || '' !== $value ) {
				$clean[] = array(
					'label' => $label,
					'value' => $value,
				);
			}
		}
		return $clean;
	}
}
