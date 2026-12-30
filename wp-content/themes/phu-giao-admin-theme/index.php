<?php
/**
 * Minimal headless fallback template.
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
	<style>
		body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f6f9; color: #181d27; display: grid; min-height: 100vh; place-items: center; }
		.card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px 36px; max-width: 440px; text-align: center; box-shadow: 0 4px 20px rgba(7, 59, 99, 0.08); }
		h1 { margin: 0 0 8px; font-size: 20px; color: #073b63; }
		p { margin: 0 0 20px; font-size: 14px; color: #535862; line-height: 1.5; }
		a.btn { display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 18px; border-radius: 6px; background: #0068b5; color: #fff; font-weight: 500; font-size: 14px; text-decoration: none; }
		a.btn:hover { background: #005596; }
	</style>
</head>
<body>
	<div class="card">
		<h1><?php bloginfo( 'name' ); ?></h1>
		<p>Trang quản trị nội dung (WordPress Headless CMS) sử dụng <strong>Phú Giáo Admin Theme</strong>.</p>
		<a class="btn" href="<?php echo esc_url( admin_url() ); ?>">Vào trang quản trị</a>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
