<?php
/**
 * Phú Giáo Admin Theme bootstrap.
 */

defined( 'ABSPATH' ) || exit;

define( 'PGD_ADMIN_THEME_VERSION', '1.0.0' );
define( 'PGD_ADMIN_THEME_DIR', get_template_directory() );
define( 'PGD_ADMIN_THEME_URL', get_template_directory_uri() );

require_once PGD_ADMIN_THEME_DIR . '/includes/class-pgd-admin-theme.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
	}
);

if ( is_admin() && class_exists( 'PGD_Admin_Theme' ) ) {
	PGD_Admin_Theme::init();
}
