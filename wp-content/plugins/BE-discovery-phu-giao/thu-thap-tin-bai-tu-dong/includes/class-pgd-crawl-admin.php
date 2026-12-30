<?php
/**
 * Admin UI for Module 5: Thu thập tin bài tự động (Crawling).
 */

defined( 'ABSPATH' ) || exit;

class PGD_Crawl_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menu() {
		add_menu_page(
			'Thu thập tin tự động',
			'Thu thập tin tự động',
			'edit_others_posts',
			'pgd-crawl-sources',
			array( $this, 'render_page' ),
			'dashicons-download',
			34
		);
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'pgd-crawl-sources' ) ) {
			return;
		}
		wp_enqueue_media();
		$css_ver = @filemtime( PGD_CRAWL_DIR . 'assets/css/admin-crawl.css' ) ?: PGD_CRAWL_VERSION;
		$js_ver  = @filemtime( PGD_CRAWL_DIR . 'assets/js/admin-crawl.js' ) ?: PGD_CRAWL_VERSION;
		wp_enqueue_style( 'pgd-crawl-admin', PGD_CRAWL_URL . 'assets/css/admin-crawl.css', array(), $css_ver );
		wp_enqueue_script( 'pgd-crawl-admin', PGD_CRAWL_URL . 'assets/js/admin-crawl.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'pgd-crawl-admin',
			'pgdCrawlConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	public function render_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Thu thập tin bài tự động (Crawling)</h1>
			<a href="#" class="page-title-action" id="pgd-add-crawl-btn">+ Thêm nguồn tin</a>
			<button type="button" class="page-title-action" id="pgd-crawl-run-all">Chạy tất cả nguồn đang bật</button>
			<hr class="wp-header-end">
			<div id="pgd-crawl-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div style="background:#fff;border:1px solid #c3c4c7;padding:12px 16px;margin:12px 0;border-radius:4px;">
				<label for="pgd-crawl-global-img" style="font-weight:600;display:block;margin-bottom:6px;">Ảnh đại diện mặc định chung (dùng khi bài thu thập từ Facebook/Website không có ảnh):</label>
				<div class="pgd-flex-row">
					<input type="text" id="pgd-crawl-global-img" class="regular-text" style="flex:1;max-width:600px;" placeholder="Chọn hoặc dán URL ảnh mẫu mặc định..." />
					<button type="button" class="button" id="pgd-crawl-global-upload">Chọn ảnh</button>
					<button type="button" class="button button-primary" id="pgd-crawl-global-save">Lưu ảnh mặc định</button>
				</div>
			</div>

			<h2 style="margin-top:16px;">Danh sách nguồn thu thập</h2>
			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:33%;">Tên nguồn / URL</th>
						<th class="manage-column" style="width:13%;">Loại nguồn</th>
						<th class="manage-column" style="width:16%;">Chế độ sau khi lấy</th>
						<th class="manage-column" style="width:14%;">Lịch chạy</th>
						<th class="manage-column" style="width:19%;">Trạng thái / Cảnh báo</th>
					</tr>
				</thead>
				<tbody id="pgd-crawl-sources-tbody"></tbody>
			</table>

			<h2 style="margin-top:24px;">Nhật ký thu thập &amp; Theo dõi lỗi</h2>
			<table class="wp-list-table widefat fixed striped table-view-list" style="width:100%;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column" style="width:14%;">Thời gian</th>
						<th class="manage-column" style="width:22%;">Nguồn</th>
						<th class="manage-column" style="width:10%;">Trạng thái</th>
						<th class="manage-column" style="width:8%;text-align:center;">Lấy được</th>
						<th class="manage-column" style="width:8%;text-align:center;">Thêm mới</th>
						<th class="manage-column" style="width:9%;text-align:center;">Bỏ qua trùng</th>
						<th class="manage-column column-primary" style="width:24%;">Chi tiết / Thông báo lỗi</th>
					</tr>
				</thead>
				<tbody id="pgd-crawl-logs-tbody"></tbody>
			</table>
			<div id="pgd-crawl-logs-pag" class="tablenav bottom" style="display:none;">
				<div class="tablenav-pages"></div>
				<br class="clear">
			</div>

			<div id="pgd-crawl-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog pgd-modal-wide">
					<div class="pgd-modal-header">
						<h2 id="pgd-cr-modal-title">Cấu hình nguồn thu thập</h2>
						<button type="button" class="pgd-modal-close pgd-cr-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-crawl-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-cr-id" />
						<div class="pgd-meta-grid">
							<div class="pgd-meta-field">
								<label for="pgd-cr-name">Tên nguồn *</label>
								<input type="text" id="pgd-cr-name" required placeholder="VD: Thông tin xã Phú Giáo" />
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-cr-type">Loại nguồn *</label>
								<select id="pgd-cr-type">
									<option value="preset_fb_phugiao" data-real-type="facebook_apify">Fanpage Thông tin xã Phú Giáo</option>
									<option value="preset_edu_phugiao" data-real-type="html">Cổng TTĐT Xã Phú Giáo (hcm.edu.vn)</option>
									<option value="facebook_apify">Facebook Fanpage khác (Apify API)</option>
									<option value="rss">Trang báo / RSS Feed (XML)</option>
									<option value="html">Website HTML khác (Selector)</option>
								</select>
							</div>
							<div class="pgd-meta-field pgd-meta-full">
								<label for="pgd-cr-url">URL nguồn / Link Fanpage Facebook *</label>
								<input type="url" id="pgd-cr-url" required placeholder="https://www.facebook.com/profile.php?id=61577838634603 hoặc link RSS/Website" />
							</div>
							<div class="pgd-meta-field pgd-meta-full pgd-cr-apify-row">
								<label for="pgd-cr-token">Apify API Token (dùng cho Facebook Fanpage không có quyền Admin)</label>
								<input type="text" id="pgd-cr-token" placeholder="apify_api_..." />
							</div>
							<div class="pgd-meta-field pgd-cr-selector-row">
								<label for="pgd-cr-item-sel">Selector danh sách link (chỉ Website HTML)</label>
								<input type="text" id="pgd-cr-item-sel" placeholder="VD: .list-news a hoặc //article//a[@href]" />
							</div>
							<div class="pgd-meta-field pgd-cr-selector-row">
								<label for="pgd-cr-content-sel">Selector nội dung chi tiết (tùy chọn RSS/HTML)</label>
								<input type="text" id="pgd-cr-content-sel" placeholder="VD: .fck_detail hoặc //article" />
							</div>
							<div class="pgd-meta-field">
								<label>Loại tin / Chuyên mục mặc định</label>
								<div class="pgd-flex-row">
									<select id="pgd-cr-ctype" style="width:auto;">
										<option value="article">Tin tức</option>
										<option value="event">Sự kiện</option>
									</select>
									<select id="pgd-cr-cat" style="flex:1;">
										<option value="chinh-quyen">Chính quyền</option>
										<option value="kinh-te">Kinh tế</option>
										<option value="van-hoa">Văn hóa</option>
										<option value="xa-hoi" selected>Xã hội</option>
									</select>
								</div>
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-cr-mode">Chế độ sau khi lấy bài</label>
								<select id="pgd-cr-mode">
									<option value="pending">Lấy về chờ duyệt</option>
									<option value="published">Đăng lên luôn không cần duyệt</option>
								</select>
							</div>
							<div class="pgd-meta-field pgd-meta-full">
								<label for="pgd-cr-sched-mode">Lịch thu thập tự động</label>
								<div class="pgd-flex-row" style="flex-wrap:wrap;">
									<select id="pgd-cr-sched-mode" style="width:auto;min-width:290px;">
										<option value="manual">Chạy thủ công</option>
										<option value="every">Lặp theo chu kỳ</option>
										<option value="daily">Hằng ngày vào giờ cố định</option>
										<option value="weekly">Hằng tuần vào thứ &amp; giờ cố định</option>
									</select>
									<span class="pgd-sched-every pgd-flex-row">
										<span>Mỗi</span>
										<input type="number" id="pgd-cr-sched-val" min="1" value="1" style="width:72px;" />
										<select id="pgd-cr-sched-unit" style="width:auto;">
											<option value="minutes">Phút</option>
											<option value="hours" selected>Giờ</option>
											<option value="days">Ngày</option>
											<option value="weeks">Tuần</option>
										</select>
									</span>
									<span class="pgd-sched-weekly pgd-flex-row" style="display:none;">
										<span>vào</span>
										<select id="pgd-cr-sched-wd" style="width:auto;">
											<option value="1">Thứ 2</option>
											<option value="2">Thứ 3</option>
											<option value="3">Thứ 4</option>
											<option value="4">Thứ 5</option>
											<option value="5">Thứ 6</option>
											<option value="6">Thứ 7</option>
											<option value="7">Chủ nhật</option>
										</select>
									</span>
									<span class="pgd-sched-time pgd-flex-row" style="display:none;">
										<span>lúc</span>
										<input type="time" id="pgd-cr-sched-time" value="08:00" style="width:145px;" />
									</span>
								</div>
								<p class="description" id="pgd-cr-sched-preview" style="margin:6px 0 0;font-size:12px;color:#0f766e;"></p>
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-cr-defimg">Ảnh mẫu mặc định riêng</label>
								<div class="pgd-flex-row">
									<input type="text" id="pgd-cr-defimg" style="flex:1;" placeholder="Để trống nếu dùng ảnh mặc định chung" />
									<button type="button" class="button" id="pgd-cr-upload">Chọn ảnh</button>
								</div>
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-cr-from-date">Lấy bài từ ngày (tùy chọn)</label>
								<input type="date" id="pgd-cr-from-date" />
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-cr-max-items">Số bài lấy tối đa / lượt</label>
								<input type="number" id="pgd-cr-max-items" min="0" max="200" value="5" />
								<p class="description" style="margin:4px 0 0;font-size:11px;">Nhập 0 để lấy toàn bộ bài đạt điều kiện (tối đa 100 bài/lượt).</p>
							</div>
							<div class="pgd-meta-field pgd-meta-full">
								<div class="pgd-flex-row" style="gap:18px;">
									<label style="display:inline-flex;align-items:center;gap:6px;margin:0;"><input type="checkbox" id="pgd-cr-autocat" checked /> Tự động phân loại Loại tin</label>
									<label style="display:inline-flex;align-items:center;gap:6px;margin:0;"><input type="checkbox" id="pgd-cr-active" checked /> Kích hoạt nguồn này</label>
								</div>
							</div>
						</div>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-cr-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu nguồn tin</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
