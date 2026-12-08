<?php
/**
 * REST API endpoints for Báo cáo và thống kê.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Report_REST {

	const NAMESPACE_V1 = 'phu-giao/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/analytics/track',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'track_visit' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/reports/overview',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_overview' ),
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	public static function track_visit( WP_REST_Request $req ) {
		$data = $req->get_json_params();
		if ( ! is_array( $data ) ) {
			$data = $req->get_params();
		}

		$id = PGD_Report_Repo::record_visit( $data );
		return new WP_REST_Response(
			array(
				'data' => array(
					'recorded' => $id > 0,
					'id'       => $id,
				),
			),
			200
		);
	}

	public static function get_overview( WP_REST_Request $req ) {
		$from = sanitize_text_field( (string) $req->get_param( 'from' ) );
		$to   = sanitize_text_field( (string) $req->get_param( 'to' ) );

		return new WP_REST_Response(
			array(
				'data' => PGD_Report_Repo::get_overview( $from, $to ),
			),
			200
		);
	}
}
