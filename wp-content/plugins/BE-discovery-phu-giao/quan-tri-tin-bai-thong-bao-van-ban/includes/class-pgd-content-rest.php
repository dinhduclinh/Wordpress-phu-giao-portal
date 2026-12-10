<?php

defined( 'ABSPATH' ) || exit;

class PGD_Content_REST {

	public function editor_check() {
		return current_user_can( 'edit_posts' );
	}

	public function approver_check() {
		return current_user_can( 'edit_others_posts' );
	}

	public function admin_check() {
		return current_user_can( 'manage_options' );
	}

	public function register_routes() {
		$ns = PGD_REST_NAMESPACE;

		register_rest_route(
			$ns,
			'/articles',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$include_all = (bool) $r->get_param( 'include_all' ) && $this->editor_check();
						$items       = PGD_Article_Repo::get_all(
							array(
								'content_type'    => $r->get_param( 'content_type' ) ?: 'all',
								'category'        => $r->get_param( 'category' ) ?: 'all',
								'workflow_status' => $r->get_param( 'workflow_status' ) ?: 'all',
								'search'          => $r->get_param( 'search' ) ?: '',
								'slug'            => $r->get_param( 'slug' ) ?: '',
								'only_public'     => ! $include_all,
							)
						);
						return rest_ensure_response( array( 'data' => $items ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Article_Repo::create( (array) $r->get_json_params() );
						if ( is_wp_error( $res ) ) {
							return $res;
						}
						return rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'editor_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/article-categories',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function () {
					return rest_ensure_response( array( 'data' => PGD_Article_Repo::get_categories() ) );
				},
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$ns,
			'/articles/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$item = PGD_Article_Repo::get_by_id( $r['id'] );
						if ( ! $item ) {
							return new WP_Error( 'pgd_not_found', 'Không tìm thấy bài viết.', array( 'status' => 404 ) );
						}
						if ( 'published' !== ( $item['workflowStatus'] ?? '' ) && ! current_user_can( 'edit_posts' ) ) {
							return new WP_Error( 'pgd_forbidden', 'Bạn không có quyền xem bài viết chưa xuất bản.', array( 'status' => 403 ) );
						}
						return rest_ensure_response( array( 'data' => $item ) );
					},
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Article_Repo::update( $r['id'], (array) $r->get_json_params() );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
					},
					'permission_callback' => array( $this, 'editor_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( WP_REST_Request $r ) {
						$res = PGD_Article_Repo::delete( $r['id'] );
						return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'deleted' => true ) );
					},
					'permission_callback' => array( $this, 'editor_check' ),
				),
			)
		);

		register_rest_route(
			$ns,
			'/articles/(?P<id_or_slug>[a-zA-Z0-9_-]+)/view',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$res = PGD_Article_Repo::increment_views( $r['id_or_slug'] );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$ns,
			'/articles/(?P<id>\d+)/workflow',
			array(
				'methods'             => 'PATCH,POST',
				'callback'            => function ( WP_REST_Request $r ) {
					$p   = (array) $r->get_json_params();
					$res = PGD_Article_Repo::transition_workflow(
						$r['id'],
						$p['workflowStatus'] ?? 'pending',
						$p['reviewNote'] ?? ''
					);
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'editor_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/articles/(?P<id>\d+)/schedule',
			array(
				'methods'             => 'PATCH,POST',
				'callback'            => function ( WP_REST_Request $r ) {
					$p   = (array) $r->get_json_params();
					$res = PGD_Article_Repo::update_schedule(
						$r['id'],
						$p['publishAt'] ?? '',
						$p['unpublishAt'] ?? ''
					);
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/article-revisions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$article_id = absint( $r->get_param( 'article_id' ) ?: 0 );
					return rest_ensure_response( array( 'data' => PGD_Article_Repo::get_revisions( $article_id ) ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);

		register_rest_route(
			$ns,
			'/article-revisions/(?P<id>\d+)/restore',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( WP_REST_Request $r ) {
					$res = PGD_Article_Repo::restore_revision( $r['id'] );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'data' => $res ) );
				},
				'permission_callback' => array( $this, 'approver_check' ),
			)
		);
	}
}
