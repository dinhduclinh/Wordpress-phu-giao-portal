<?php
/**
 * PGD Modern Admin Theme (Figma SWANTECH-CORE-SYSTEM).
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'PGD_Admin_Theme' ) ) {

class PGD_Admin_Theme {

	const ALLOWED_PER_PAGE_OPTIONS = array(
		'edit_post_per_page',
		'edit_page_per_page',
		'upload_per_page',
		'edit_comments_per_page',
		'users_per_page',
		'edit_category_per_page',
		'edit_post_tag_per_page',
	);

	public static function init() {
		add_filter( 'admin_body_class', array( __CLASS__, 'add_body_class' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 100 );
		add_action( 'admin_head', array( __CLASS__, 'print_critical_vars' ), 5 );
		add_action( 'wp_ajax_pgd_set_screen_per_page', array( __CLASS__, 'ajax_set_screen_per_page' ) );
	}

	public static function ajax_set_screen_per_page() {
		check_ajax_referer( 'pgd_set_per_page', 'nonce' );
		if ( ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		$option = isset( $_POST['option'] ) ? sanitize_key( wp_unslash( $_POST['option'] ) ) : 'edit_post_per_page';
		if ( ! in_array( $option, self::ALLOWED_PER_PAGE_OPTIONS, true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid option' ), 400 );
		}
		$per_page = isset( $_POST['per_page'] ) ? (int) $_POST['per_page'] : 20;
		if ( ! in_array( $per_page, array( 10, 20, 50, 100 ), true ) ) {
			$per_page = 20;
		}
		update_user_meta( get_current_user_id(), $option, $per_page );
		wp_send_json_success( array( 'option' => $option, 'perPage' => $per_page ) );
	}

	public static function add_body_class( $classes ) {
		return $classes . ' pgd-figma-admin';
	}

	public static function print_critical_vars() {
		?>
		<style id="pgd-admin-theme-critical">
			html.wp-toolbar {
				padding-top: 64px !important;
			}
			body.pgd-figma-admin {
				background: #f4f6f9 !important;
			}
			body.pgd-figma-admin #adminmenuback,
			body.pgd-figma-admin #adminmenuwrap,
			body.pgd-figma-admin #adminmenu {
				width: 268px !important;
				background: #073b63 !important;
			}
			body.pgd-figma-admin.folded #adminmenuback,
			body.pgd-figma-admin.folded #adminmenuwrap,
			body.pgd-figma-admin.folded #adminmenu {
				width: 56px !important;
			}
			body.pgd-figma-admin #adminmenuback {
				top: 0 !important;
			}
			body.pgd-figma-admin #adminmenuwrap {
				position: fixed !important;
				top: 0 !important;
				bottom: 0 !important;
				padding-top: 64px !important;
				box-sizing: border-box !important;
			}
			body.pgd-figma-admin #wpadminbar {
				height: 64px !important;
				left: 268px !important;
				width: calc(100% - 268px) !important;
				background: #073b63 !important;
				box-sizing: border-box !important;
			}
			body.pgd-figma-admin.folded #wpadminbar {
				left: 56px !important;
				width: calc(100% - 56px) !important;
			}
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-wp-logo,
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-site-name,
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-updates,
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-customize,
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-command-palette,
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-search,
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-menu-toggle {
				display: none !important;
			}
			body.pgd-figma-admin #wpadminbar #wp-admin-bar-root-default:not(:has(#pgd-tb-search-item)) {
				padding-left: 272px !important;
				box-sizing: border-box !important;
			}
			body.pgd-figma-admin #wpcontent,
			body.pgd-figma-admin #wpfooter {
				margin-left: 268px !important;
			}
			body.pgd-figma-admin.folded #wpcontent,
			body.pgd-figma-admin.folded #wpfooter {
				margin-left: 56px !important;
			}
			body.pgd-figma-admin:not(.folded) #adminmenu li.wp-has-submenu > ul.wp-submenu {
				position: static !important;
				width: auto !important;
				background: transparent !important;
				box-shadow: none !important;
				border: none !important;
				border-left: 1.5px solid rgba(255, 255, 255, 0.16) !important;
				margin: 4px 0 8px 24px !important;
				padding: 2px 0 2px 14px !important;
			}
			body.pgd-figma-admin:not(.folded) #adminmenu li.wp-has-submenu > ul.wp-submenu {
				display: none;
			}
			body.pgd-figma-admin:not(.folded) #adminmenu li.wp-has-submenu.wp-has-current-submenu > ul.wp-submenu {
				display: block;
			}
			body.pgd-figma-admin.edit-php .tablenav.top .tablenav-pages,
			body.pgd-figma-admin.upload-php .tablenav.top .tablenav-pages,
			body.pgd-figma-admin.edit-comments-php .tablenav.top .tablenav-pages,
			body.pgd-figma-admin.edit-tags-php .tablenav.top .tablenav-pages,
			body.pgd-figma-admin.users-php .tablenav.top .tablenav-pages,
			body.pgd-figma-admin.plugins-php .tablenav.top .tablenav-pages {
				display: none !important;
			}
			@keyframes pgdSafetyReveal {
				to { opacity: 1; }
			}
			body.pgd-figma-admin:not(.pgd-ui-ready) #wpbody-content > .wrap {
				opacity: 0;
				animation: pgdSafetyReveal 0.01s linear 0.45s forwards;
			}
			body.pgd-figma-admin.pgd-ui-ready #wpbody-content > .wrap {
				opacity: 1;
				transition: opacity 0.12s ease;
			}
			@media screen and (max-width: 960px) {
				body.pgd-figma-admin #adminmenuback,
				body.pgd-figma-admin #adminmenuwrap,
				body.pgd-figma-admin #adminmenu {
					width: 56px !important;
				}
				body.pgd-figma-admin #wpadminbar {
					left: 56px !important;
					width: calc(100% - 56px) !important;
				}
				body.pgd-figma-admin #wpcontent,
				body.pgd-figma-admin #wpfooter {
					margin-left: 56px !important;
				}
				body.pgd-figma-admin #wpadminbar #wp-admin-bar-root-default:not(:has(#pgd-tb-search-item)) {
					padding-left: 192px !important;
				}
			}
			@media screen and (max-width: 782px) {
				html.wp-toolbar {
					padding-top: 52px !important;
				}
				body.pgd-figma-admin #adminmenuwrap {
					padding-top: 0 !important;
				}
				body.pgd-figma-admin #wpadminbar {
					left: 0 !important;
					width: 100% !important;
					height: 52px !important;
				}
				body.pgd-figma-admin #wpadminbar #wp-admin-bar-menu-toggle {
					display: flex !important;
				}
				body.pgd-figma-admin #wpadminbar #wp-admin-bar-root-default:not(:has(#pgd-tb-search-item)) {
					padding-left: 152px !important;
				}
				body.pgd-figma-admin #wpcontent,
				body.pgd-figma-admin #wpfooter {
					margin-left: 0 !important;
				}
			}
		</style>
		<?php
	}

	public static function enqueue_assets() {
		$css_path = PGD_ADMIN_THEME_DIR . '/assets/css/pgd-admin-theme.css';
		$js_path  = PGD_ADMIN_THEME_DIR . '/assets/js/pgd-admin-theme.js';
		$css_ver  = @filemtime( $css_path ) ?: PGD_ADMIN_THEME_VERSION;
		$js_ver   = @filemtime( $js_path ) ?: PGD_ADMIN_THEME_VERSION;

		wp_enqueue_style(
			'pgd-admin-theme-roboto',
			'https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap',
			array(),
			null
		);
		wp_enqueue_style( 'pgd-admin-theme', PGD_ADMIN_THEME_URL . '/assets/css/pgd-admin-theme.css', array(), $css_ver );
		wp_enqueue_script( 'pgd-admin-theme', PGD_ADMIN_THEME_URL . '/assets/js/pgd-admin-theme.js', array( 'jquery' ), $js_ver, true );

		$settings = class_exists( 'PGD_Sys_Repo' ) ? PGD_Sys_Repo::get_system_settings() : array();
		$counts   = wp_count_comments();
		$pending  = is_object( $counts ) ? (int) ( $counts->moderated ?? 0 ) : 0;

		$screen          = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$per_page_option = 'edit_post_per_page';
		$default_pp      = 10;
		if ( $screen ) {
			if ( 'upload' === $screen->base ) {
				$per_page_option = 'upload_per_page';
				$default_pp      = 20;
			} elseif ( 'edit-comments' === $screen->base ) {
				$per_page_option = 'edit_comments_per_page';
				$default_pp      = 20;
			} elseif ( 'users' === $screen->base ) {
				$per_page_option = 'users_per_page';
				$default_pp      = 20;
			} elseif ( 'edit' === $screen->base && 'page' === $screen->post_type ) {
				$per_page_option = 'edit_page_per_page';
				$default_pp      = 20;
			} elseif ( 'edit-tags' === $screen->base && 'category' === $screen->taxonomy ) {
				$per_page_option = 'edit_category_per_page';
				$default_pp      = 20;
			} elseif ( 'edit-tags' === $screen->base && 'post_tag' === $screen->taxonomy ) {
				$per_page_option = 'edit_post_tag_per_page';
				$default_pp      = 20;
			} elseif ( 'plugins' === $screen->base ) {
				$per_page_option = '';
				$default_pp      = 999;
			}
		}

		$per_page = $per_page_option ? (int) get_user_option( $per_page_option ) : 0;
		if ( ! $per_page ) {
			$per_page = $default_pp;
		}
		global $wp_query;
		$total_posts = ( is_object( $wp_query ) && isset( $wp_query->found_posts ) ) ? (int) $wp_query->found_posts : 0;
		$paged       = max( 1, (int) ( $_GET['paged'] ?? 1 ) );

		wp_localize_script(
			'pgd-admin-theme',
			'pgdAdminThemeConfig',
			array(
				'logoUrl'           => esc_url( (string) ( ! empty( $settings['logo_url'] ) ? $settings['logo_url'] : get_site_icon_url( 96 ) ) ),
				'brandTitle'        => 'Phú Giáo Admin',
				'brandSub'          => 'Ủy ban nhân dân xã Phú Giáo',
				'homeUrl'           => esc_url( admin_url( 'index.php' ) ),
				'searchUrl'         => esc_url( admin_url( 'edit.php' ) ),
				'revisionsUrl'      => esc_url( admin_url( 'edit.php?page=pgd-article-revisions' ) ),
				'ajaxUrl'           => esc_url( admin_url( 'admin-ajax.php' ) ),
				'perPageNonce'      => wp_create_nonce( 'pgd_set_per_page' ),
				'perPageOption'     => $per_page_option,
				'perPage'           => $per_page,
				'totalPosts'        => $total_posts,
				'paged'             => $paged,
				'searchPlaceholder' => 'Tìm kiếm ...',
				'pendingComments'   => $pending,
				'currentSearch'     => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			)
		);
	}
}

}
