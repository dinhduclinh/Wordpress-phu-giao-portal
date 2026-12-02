<?php
/**
 * REST API endpoints for Module 5: Thu thập tin bài tự động (Crawling).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Crawl_REST {

	public function approver_check() {
		return current_user_can( 'edit_others_posts' );
	}

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		register_rest_route(
			$ns,
			'/crawl-sources',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function () {
						return rest_ensure_response(
							array(
								'data'         => PGD_Crawl_Engine::get_sources(),
								'defaultImage' => get_option( 'pgd_crawl_default_image', '' ),
							)
						);
					},
					'permission_callback' => array( $this, 'approver_check' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Crawl_Engine::create_source( (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'approver_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/crawl-sources/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Crawl_Engine::update_source( $r['id'], (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'approver_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						PGD_Crawl_Engine::delete_source( $r['id'] );
						return rest_ensure_response( array( 'deleted' => true ) );
					},
					'permission_callback' => array( $this, 'approver_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/crawl-sources/(?P<id>\d+)/run',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$res = PGD_Crawl_Engine::run_source( $r['id'] );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/crawl-sources/(?P<id>\d+)/poll',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$res = PGD_Crawl_Engine::poll_apify_source( $r['id'] );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/crawl-run-all',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function () {
					return rest_ensure_response( array( 'data' => PGD_Crawl_Engine::run_all_active() ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/crawl-settings',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$p = (array) $r->get_json_params();
					update_option( 'pgd_crawl_default_image', esc_url_raw( $p['defaultImage'] ?? '' ) );
					return rest_ensure_response( array( 'defaultImage' => get_option( 'pgd_crawl_default_image', '' ) ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/crawl-logs',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$source_id = absint( $r->get_param( 'source_id' ) ?: 0 );
					return rest_ensure_response( array( 'data' => PGD_Crawl_Engine::get_logs( $source_id ) ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);
	}
}
