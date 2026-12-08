<?php
/**
 * WordPress Admin UI for Phần 9: Báo cáo và thống kê.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Report_Admin {

	const MENU_SLUG = 'pgd-reports';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function register_menu() {
		add_menu_page(
			'Báo cáo và thống kê',
			'Báo cáo & Thống kê',
			'edit_posts',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-chart-bar',
			30
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'pgd-report-admin',
			PGD_REPORT_URL . 'assets/css/admin-report.css',
			array(),
			PGD_REPORT_VERSION
		);

		wp_enqueue_script(
			'pgd-report-admin',
			PGD_REPORT_URL . 'assets/js/admin-report.js',
			array( 'jquery' ),
			PGD_REPORT_VERSION,
			true
		);

		$range = PGD_Report_Repo::normalize_range();
		wp_localize_script(
			'pgd-report-admin',
			'pgdReportConfig',
			array(
				'restUrl'     => esc_url_raw( rest_url( 'phu-giao/v1/reports/overview' ) ),
				'exportUrl'   => esc_url_raw( admin_url( 'admin-post.php' ) ),
				'exportNonce' => wp_create_nonce( 'pgd_export_report' ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'defaultFrom' => $range['from'],
				'defaultTo'   => $range['to'],
			)
		);
	}

	public static function render_page() {
		$range = PGD_Report_Repo::normalize_range();
		?>
		<div class="wrap pgd-rp-wrap">
			<div class="pgd-rp-header">
				<div>
					<h1>Báo cáo và thống kê</h1>
					<p class="description">Theo dõi lượt truy cập thực tế, hiệu suất xuất bản tin bài, rà soát chất lượng dữ liệu và xuất báo cáo theo mẫu.</p>
				</div>
				<div class="pgd-rp-range">
					<label>Từ ngày <input type="date" id="pgd-rp-from" value="<?php echo esc_attr( $range['from'] ); ?>" /></label>
					<label>Đến ngày <input type="date" id="pgd-rp-to" value="<?php echo esc_attr( $range['to'] ); ?>" /></label>
					<button type="button" id="pgd-rp-apply" class="button button-primary">Cập nhật số liệu</button>
				</div>
			</div>

			<div class="pgd-rp-tabs" role="tablist">
				<button type="button" class="pgd-rp-tab is-active" data-tab="traffic">
					<span class="dashicons dashicons-visibility"></span> Thống kê truy cập
				</button>
				<button type="button" class="pgd-rp-tab" data-tab="articles">
					<span class="dashicons dashicons-admin-post"></span> Thống kê tin bài
				</button>
				<button type="button" class="pgd-rp-tab" data-tab="quality">
					<span class="dashicons dashicons-shield-alt"></span> Chất lượng dữ liệu
				</button>
				<button type="button" class="pgd-rp-tab" data-tab="export">
					<span class="dashicons dashicons-media-spreadsheet"></span> Xuất báo cáo
				</button>
			</div>

			<div id="pgd-rp-loading" class="pgd-rp-loading" style="display:none;">Đang tổng hợp số liệu từ cơ sở dữ liệu...</div>

			<!-- TAB 1: Thống kê truy cập -->
			<section class="pgd-rp-panel is-active" data-panel="traffic">
				<div class="pgd-rp-kpis" id="pgd-rp-traffic-kpis"></div>

				<div class="pgd-rp-card">
					<h3>Biểu đồ lượt truy cập theo ngày</h3>
					<div id="pgd-rp-traffic-chart" class="pgd-rp-chart"></div>
				</div>

				<div class="pgd-rp-two-col">
					<div class="pgd-rp-card">
						<h3>Bài viết được quan tâm nhiều nhất</h3>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th style="width:42px;">STT</th>
									<th>Tiêu đề bài viết</th>
									<th style="width:120px;">Chuyên mục</th>
									<th style="width:85px;">Lượt xem</th>
								</tr>
							</thead>
							<tbody id="pgd-rp-top-articles"></tbody>
						</table>
					</div>

					<div class="pgd-rp-card">
						<h3>Trang / Nội dung truy cập nhiều trong kỳ</h3>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th style="width:42px;">STT</th>
									<th>Trang / Nội dung</th>
									<th style="width:90px;">Lượt xem</th>
									<th style="width:85px;">Phiên</th>
								</tr>
							</thead>
							<tbody id="pgd-rp-top-pages"></tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- TAB 2: Thống kê tin bài -->
			<section class="pgd-rp-panel" data-panel="articles">
				<div class="pgd-rp-kpis" id="pgd-rp-article-kpis"></div>

				<div class="pgd-rp-two-col">
					<div class="pgd-rp-card">
						<h3>Thống kê theo chuyên mục</h3>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th>Chuyên mục</th>
									<th style="width:90px;">Đã đăng</th>
									<th style="width:90px;">Chờ duyệt</th>
									<th style="width:95px;">Lượt xem</th>
								</tr>
							</thead>
							<tbody id="pgd-rp-cat-rows"></tbody>
						</table>
					</div>

					<div class="pgd-rp-card">
						<h3>Thống kê theo tác giả / biên tập viên</h3>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th>Tác giả</th>
									<th style="width:90px;">Đã đăng</th>
									<th style="width:90px;">Chờ duyệt</th>
									<th style="width:95px;">Lượt xem</th>
								</tr>
							</thead>
							<tbody id="pgd-rp-author-rows"></tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- TAB 3: Chất lượng dữ liệu -->
			<section class="pgd-rp-panel" data-panel="quality">
				<div class="pgd-rp-kpis" id="pgd-rp-quality-kpis"></div>

				<div class="pgd-rp-card">
					<div class="pgd-rp-card-head">
						<h3>Danh sách mục cần rà soát chất lượng</h3>
						<div class="pgd-rp-q-filters">
							<button type="button" class="button is-active" data-qfilter="all">Tất cả</button>
							<button type="button" class="button" data-qfilter="missing">Thiếu thông tin</button>
							<button type="button" class="button" data-qfilter="unverified">Chưa xác minh</button>
							<button type="button" class="button" data-qfilter="stale">Chưa cập nhật / Quá hạn</button>
						</div>
					</div>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:45px;">STT</th>
								<th style="width:140px;">Loại cảnh báo</th>
								<th style="width:130px;">Phân hệ</th>
								<th>Đối tượng / Tiêu đề</th>
								<th>Chi tiết vấn đề</th>
								<th style="width:95px;">Xử lý</th>
							</tr>
						</thead>
						<tbody id="pgd-rp-quality-rows"></tbody>
					</table>
				</div>
			</section>

			<!-- TAB 4: Xuất báo cáo -->
			<section class="pgd-rp-panel" data-panel="export">
				<div class="pgd-rp-card pgd-rp-export-box">
					<h3>Xuất báo cáo Excel &amp; PDF theo mẫu hành chính</h3>
					<p class="description">Chọn nội dung báo cáo và khoảng thời gian để kết xuất file Excel (.xls) hoặc mở mẫu in/lưu PDF chuẩn văn bản hành chính.</p>

					<div class="pgd-rp-export-grid">
						<div>
							<label for="pgd-rp-exp-type">Loại báo cáo</label>
							<select id="pgd-rp-exp-type">
								<option value="summary">Báo cáo tổng hợp (Truy cập + Tin bài + Chất lượng dữ liệu)</option>
								<option value="traffic">Báo cáo thống kê truy cập &amp; nội dung quan tâm</option>
								<option value="articles">Báo cáo thống kê tin bài</option>
								<option value="data_quality">Báo cáo rà soát chất lượng dữ liệu</option>
							</select>
						</div>
						<div>
							<label for="pgd-rp-exp-unit">Cơ quan / Đơn vị lập báo cáo</label>
							<input type="text" id="pgd-rp-exp-unit" value="UBND Xã Phú Giáo" />
						</div>
					</div>

					<div class="pgd-rp-export-actions">
						<button type="button" id="pgd-rp-btn-excel" class="pgd-rp-btn pgd-rp-btn-excel">
							<span class="dashicons dashicons-media-spreadsheet"></span> Xuất file Excel (.xls)
						</button>
						<button type="button" id="pgd-rp-btn-pdf" class="pgd-rp-btn pgd-rp-btn-pdf">
							<span class="dashicons dashicons-pdf"></span> Xuất / In PDF theo mẫu
						</button>
					</div>
				</div>
			</section>
		</div>
		<?php
	}
}
