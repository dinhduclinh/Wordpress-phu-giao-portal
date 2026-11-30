<?php
/**
 * Repository for Overview Stats (UC 3: Thông tin tổng quan).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Overview_Repository {

	const OPTION_KEY = 'pgd_overview_settings';

	public static function defaults() {
		return array(
			'population'   => '38.812 người',
			'households'   => '13.290 hộ',
			'hamletsCount' => '17 ấp',
			'area'         => '130,8 km²',
			'indicators'   => array(),
		);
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

		// Load dynamic stats for all destination banners so they are managed centrally here.
		$banners           = PGD_Banner_Repository::get_all( array( 'position' => 'all' ) );
		$destination_stats = array();
		foreach ( $banners as $banner ) {
			if ( 'destination' === ( $banner['type'] ?? '' ) ) {
				$destination_stats[] = array(
					'id'    => (int) $banner['id'],
					'name'  => $banner['name'],
					'stats' => is_array( $banner['stats'] ) ? $banner['stats'] : array(),
				);
			}
		}
		$merged['destinationStats'] = $destination_stats;

		return $merged;
	}

	public static function update( array $data ) {
		global $wpdb;
		$current = self::get();

		$indicators_raw = $data['indicators'] ?? $current['indicators'];
		$indicators     = self::sanitize_stat_rows( $indicators_raw );

		$payload = array(
			'population'   => sanitize_text_field( $data['population'] ?? $current['population'] ),
			'households'   => sanitize_text_field( $data['households'] ?? $current['households'] ),
			'hamletsCount' => sanitize_text_field( $data['hamletsCount'] ?? $data['hamlets_count'] ?? $current['hamletsCount'] ),
			'area'         => sanitize_text_field( $data['area'] ?? $current['area'] ),
			'indicators'   => $indicators,
		);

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
