<?php
/**
 * WordPress Admin UI for Phần 9: Báo cáo và thống kê.
 * Tách thành các submenu riêng biệt theo đúng chuẩn giao diện WordPress Admin.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Report_Admin {

	const MENU_SLUG          = 'pgd-reports';
	const SLUG_ARTICLES      = 'pgd-reports-articles';
	const SLUG_QUALITY       = 'pgd-reports-quality';
	const SLUG_EXPORT        = 'pgd-reports-export';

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
			array( __CLASS__, 'render_traffic_page' ),
			'dashicons-chart-bar',
			30
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Thống kê truy cập',
			'Thống kê truy cập',
			'edit_posts',
			self::MENU_SLUG,
			array( __CLASS__, 'render_traffic_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Thống kê tin bài',
			'Thống kê tin bài',
			'edit_posts',
			self::SLUG_ARTICLES,
			array( __CLASS__, 'render_articles_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Chất lượng dữ liệu',
			'Chất lượng dữ liệu',
			'edit_posts',
			self::SLUG_QUALITY,
			array( __CLASS__, 'render_quality_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Xuất báo cáo',
			'Xuất báo cáo',
			'edit_posts',
			self::SLUG_EXPORT,
			array( __CLASS__, 'render_export_page' )
		);
	}

	private static function get_current_section() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::SLUG_ARTICLES === $page ) {
			return 'articles';
		}
		if ( self::SLUG_QUALITY === $page ) {
			return 'quality';
		}
		if ( self::SLUG_EXPORT === $page ) {
			return 'export';
		}
		return 'traffic';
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
			'pgd-report-chartjs',
			PGD_REPORT_URL . 'assets/js/chart.umd.min.js',
			array(),
			'4.4.7',
			true
		);

		wp_enqueue_script(
			'pgd-report-admin',
			PGD_REPORT_URL . 'assets/js/admin-report.js',
			array( 'jquery', 'pgd-report-chartjs' ),
			PGD_REPORT_VERSION,
			true
		);

		$range = PGD_Report_Repo::normalize_range();
		wp_localize_script(
			'pgd-report-admin',
			'pgdReportConfig',
			array(
				'section'     => self::get_current_section(),
				'restUrl'     => esc_url_raw( rest_url( 'phu-giao/v1/reports/overview' ) ),
				'exportUrl'   => esc_url_raw( admin_url( 'admin-post.php' ) ),
				'exportNonce' => wp_create_nonce( 'pgd_export_report' ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'defaultFrom' => $range['from'],
				'defaultTo'   => $range['to'],
			)
		);
	}

	private static function render_date_toolbar( $show_presets = true ) {
		$range = PGD_Report_Repo::normalize_range();
		?>
		<div class="tablenav top pgd-rp-toolbar">
			<div class="alignleft actions pgd-rp-actions">
				<?php if ( $show_presets ) : ?>
					<button type="button" class="button pgd-rp-preset" data-days="7">7 ngày</button>
					<button type="button" class="button pgd-rp-preset is-active" data-days="30">30 ngày</button>
					<button type="button" class="button pgd-rp-preset" data-days="90">90 ngày</button>
					<button type="button" class="button pgd-rp-preset" data-days="month">Tháng này</button>
					<span class="pgd-rp-sep"></span>
				<?php endif; ?>
				<label for="pgd-rp-from">Từ ngày:</label>
				<input type="date" id="pgd-rp-from" value="<?php echo esc_attr( $range['from'] ); ?>" />
				<label for="pgd-rp-to">Đến ngày:</label>
				<input type="date" id="pgd-rp-to" value="<?php echo esc_attr( $range['to'] ); ?>" />
				<button type="button" id="pgd-rp-apply" class="button button-primary">Lọc dữ liệu</button>
			</div>
			<br class="clear" />
		</div>
		<div id="pgd-rp-loading" class="notice notice-info inline pgd-rp-loading" style="display:none;">
			<p>Đang tổng hợp số liệu từ cơ sở dữ liệu...</p>
		</div>
		<?php
	}

	/**
	 * Trang 1: Thống kê truy cập
	 */
	public static function render_traffic_page() {
		?>
		<div class="wrap pgd-rp-wrap" data-pgd-section="traffic">
			<h1 class="wp-heading-inline">Thống kê truy cập</h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG_EXPORT ) ); ?>" class="page-title-action">Xuất báo cáo</a>
			<hr class="wp-header-end">

			<?php self::render_date_toolbar( true ); ?>

			<div class="pgd-rp-kpis" id="pgd-rp-traffic-kpis"></div>

			<div class="postbox pgd-rp-box">
				<div class="postbox-header">
					<h2 class="hndle">Xu hướng lượt truy cập &amp; phiên duy nhất theo ngày</h2>
				</div>
				<div class="inside">
					<div class="pgd-rp-canvas-wrap pgd-rp-canvas-lg">
						<canvas id="pgd-chart-traffic-daily"></canvas>
						<div class="pgd-rp-empty-chart" id="pgd-empty-traffic-daily" style="display:none;">Chưa có dữ liệu truy cập trong khoảng thời gian này.</div>
					</div>
				</div>
			</div>

			<div class="pgd-rp-two-col">
				<div class="postbox pgd-rp-box">
					<div class="postbox-header">
						<h2 class="hndle">Tỷ trọng truy cập theo trang / nhóm nội dung</h2>
					</div>
					<div class="inside">
						<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
							<canvas id="pgd-chart-traffic-pages"></canvas>
							<div class="pgd-rp-empty-chart" id="pgd-empty-traffic-pages" style="display:none;">Chưa ghi nhận lượt truy cập trang trong kỳ.</div>
						</div>
					</div>
				</div>

				<div class="postbox pgd-rp-box">
					<div class="postbox-header">
						<h2 class="hndle">Top bài viết được quan tâm (lượt xem)</h2>
					</div>
					<div class="inside">
						<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
							<canvas id="pgd-chart-traffic-top-articles"></canvas>
							<div class="pgd-rp-empty-chart" id="pgd-empty-traffic-top-articles" style="display:none;">Chưa có bài viết nào được xuất bản.</div>
						</div>
					</div>
				</div>
			</div>

			<div class="pgd-rp-two-col">
				<div class="pgd-rp-table-block">
					<h2 class="title">Bài viết được quan tâm nhiều nhất</h2>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:45px;">STT</th>
								<th>Tiêu đề bài viết</th>
								<th style="width:120px;">Chuyên mục</th>
								<th style="width:85px;">Lượt xem</th>
							</tr>
						</thead>
						<tbody id="pgd-rp-top-articles"></tbody>
					</table>
					<div class="tablenav bottom pgd-rp-pager" id="pgd-pager-top-articles"></div>
				</div>

				<div class="pgd-rp-table-block">
					<h2 class="title">Trang / Nội dung truy cập nhiều trong kỳ</h2>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:45px;">STT</th>
								<th>Trang / Nội dung</th>
								<th style="width:90px;">Lượt xem</th>
								<th style="width:80px;">Phiên</th>
							</tr>
						</thead>
						<tbody id="pgd-rp-top-pages"></tbody>
					</table>
					<div class="tablenav bottom pgd-rp-pager" id="pgd-pager-top-pages"></div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Trang 2: Thống kê tin bài
	 */
	public static function render_articles_page() {
		?>
		<div class="wrap pgd-rp-wrap" data-pgd-section="articles">
			<h1 class="wp-heading-inline">Thống kê tin bài</h1>
			<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="page-title-action">Danh sách bài viết</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG_EXPORT ) ); ?>" class="page-title-action">Xuất báo cáo</a>
			<hr class="wp-header-end">

			<?php self::render_date_toolbar( true ); ?>

			<div class="pgd-rp-kpis" id="pgd-rp-article-kpis"></div>

			<div class="pgd-rp-two-col">
				<div class="postbox pgd-rp-box">
					<div class="postbox-header">
						<h2 class="hndle">Cơ cấu trạng thái tin bài</h2>
					</div>
					<div class="inside">
						<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
							<canvas id="pgd-chart-article-status"></canvas>
							<div class="pgd-rp-empty-chart" id="pgd-empty-article-status" style="display:none;">Chưa có dữ liệu tin bài.</div>
						</div>
					</div>
				</div>

				<div class="postbox pgd-rp-box">
					<div class="postbox-header">
						<h2 class="hndle">Tin bài theo chuyên mục (Đã đăng vs Chờ duyệt)</h2>
					</div>
					<div class="inside">
						<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
							<canvas id="pgd-chart-article-category"></canvas>
							<div class="pgd-rp-empty-chart" id="pgd-empty-article-category" style="display:none;">Chưa có dữ liệu chuyên mục.</div>
						</div>
					</div>
				</div>
			</div>

			<div class="postbox pgd-rp-box">
				<div class="postbox-header">
					<h2 class="hndle">Hiệu suất biên tập theo tác giả</h2>
				</div>
				<div class="inside">
					<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
						<canvas id="pgd-chart-article-author"></canvas>
						<div class="pgd-rp-empty-chart" id="pgd-empty-article-author" style="display:none;">Chưa có dữ liệu tác giả.</div>
					</div>
				</div>
			</div>

			<div class="pgd-rp-two-col">
				<div class="pgd-rp-table-block">
					<h2 class="title">Thống kê theo chuyên mục</h2>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th>Chuyên mục</th>
								<th style="width:85px;">Đã đăng</th>
								<th style="width:90px;">Chờ duyệt</th>
								<th style="width:95px;">Lượt xem</th>
							</tr>
						</thead>
						<tbody id="pgd-rp-cat-rows"></tbody>
					</table>
					<div class="tablenav bottom pgd-rp-pager" id="pgd-pager-cat-rows"></div>
				</div>

				<div class="pgd-rp-table-block">
					<h2 class="title">Thống kê theo tác giả / biên tập viên</h2>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th>Tác giả</th>
								<th style="width:85px;">Đã đăng</th>
								<th style="width:90px;">Chờ duyệt</th>
								<th style="width:95px;">Lượt xem</th>
							</tr>
						</thead>
						<tbody id="pgd-rp-author-rows"></tbody>
					</table>
					<div class="tablenav bottom pgd-rp-pager" id="pgd-pager-author-rows"></div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Trang 3: Chất lượng dữ liệu
	 */
	public static function render_quality_page() {
		?>
		<div class="wrap pgd-rp-wrap" data-pgd-section="quality">
			<h1 class="wp-heading-inline">Chất lượng dữ liệu</h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG_EXPORT ) ); ?>" class="page-title-action">Xuất báo cáo</a>
			<hr class="wp-header-end">

			<div id="pgd-rp-loading" class="notice notice-info inline pgd-rp-loading" style="display:none;">
				<p>Đang rà soát chất lượng dữ liệu trên toàn hệ thống...</p>
			</div>

			<div class="pgd-rp-kpis" id="pgd-rp-quality-kpis"></div>

			<div class="pgd-rp-two-col">
				<div class="postbox pgd-rp-box">
					<div class="postbox-header">
						<h2 class="hndle">Phân bổ loại cảnh báo chất lượng dữ liệu</h2>
					</div>
					<div class="inside">
						<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
							<canvas id="pgd-chart-quality-type"></canvas>
							<div class="pgd-rp-empty-chart" id="pgd-empty-quality-type" style="display:none;">Không có cảnh báo chất lượng dữ liệu.</div>
						</div>
					</div>
				</div>

				<div class="postbox pgd-rp-box">
					<div class="postbox-header">
						<h2 class="hndle">Số mục cần rà soát theo phân hệ</h2>
					</div>
					<div class="inside">
						<div class="pgd-rp-canvas-wrap pgd-rp-canvas-md">
							<canvas id="pgd-chart-quality-module"></canvas>
							<div class="pgd-rp-empty-chart" id="pgd-empty-quality-module" style="display:none;">Tất cả phân hệ dữ liệu đều đạt chuẩn.</div>
						</div>
					</div>
				</div>
			</div>

			<ul class="subsubsub pgd-rp-subsubsub">
				<li><a href="#" class="current" data-qfilter="all">Tất cả <span class="count" id="pgd-q-count-all">(0)</span></a> |</li>
				<li><a href="#" data-qfilter="missing">Thiếu thông tin <span class="count" id="pgd-q-count-missing">(0)</span></a> |</li>
				<li><a href="#" data-qfilter="unverified">Chưa xác minh <span class="count" id="pgd-q-count-unverified">(0)</span></a> |</li>
				<li><a href="#" data-qfilter="stale">Chưa cập nhật / Quá hạn <span class="count" id="pgd-q-count-stale">(0)</span></a></li>
			</ul>
			<br class="clear" />

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:45px;">STT</th>
						<th style="width:140px;">Loại cảnh báo</th>
						<th style="width:135px;">Phân hệ</th>
						<th>Đối tượng / Tiêu đề</th>
						<th>Chi tiết vấn đề</th>
						<th style="width:95px;">Xử lý</th>
					</tr>
				</thead>
				<tbody id="pgd-rp-quality-rows">
					<tr><td colspan="6">Đang tải danh sách rà soát...</td></tr>
				</tbody>
			</table>
			<div class="tablenav bottom pgd-rp-pager" id="pgd-pager-quality-rows"></div>
		</div>
		<?php
	}

	/**
	 * Trang 4: Xuất báo cáo
	 */
	public static function render_export_page() {
		$range = PGD_Report_Repo::normalize_range();
		?>
		<div class="wrap pgd-rp-wrap" data-pgd-section="export">
			<h1 class="wp-heading-inline">Xuất báo cáo</h1>
			<hr class="wp-header-end">

			<div class="card pgd-rp-export-card">
				<h2 class="title" style="margin-top:0;">Kết xuất báo cáo Excel &amp; PDF theo mẫu hành chính</h2>
				<p class="description">Chọn nội dung báo cáo và khoảng thời gian để tải file Excel (.xls) hoặc mở mẫu in/lưu PDF chuẩn văn bản hành chính.</p>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="pgd-rp-exp-type">Loại báo cáo</label></th>
							<td>
								<select id="pgd-rp-exp-type" class="regular-text" style="width:100%;max-width:460px;">
									<option value="summary">Báo cáo tổng hợp (Truy cập + Tin bài + Chất lượng dữ liệu)</option>
									<option value="traffic">Báo cáo thống kê truy cập &amp; nội dung quan tâm</option>
									<option value="articles">Báo cáo thống kê tin bài</option>
									<option value="data_quality">Báo cáo rà soát chất lượng dữ liệu</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-rp-from">Khoảng thời gian</label></th>
							<td>
								<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
									<input type="date" id="pgd-rp-from" value="<?php echo esc_attr( $range['from'] ); ?>" />
									<span>đến</span>
									<input type="date" id="pgd-rp-to" value="<?php echo esc_attr( $range['to'] ); ?>" />
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-rp-exp-unit">Cơ quan / Đơn vị lập báo cáo</label></th>
							<td>
								<input type="text" id="pgd-rp-exp-unit" class="regular-text" style="width:100%;max-width:460px;" value="UBND Xã Phú Giáo" />
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit" style="display:flex;gap:10px;align-items:center;margin-top:8px;padding-top:0;">
					<button type="button" id="pgd-rp-btn-excel" class="button button-primary">Xuất file Excel (.xls)</button>
					<button type="button" id="pgd-rp-btn-pdf" class="button">Xuất / In PDF theo mẫu</button>
				</p>
			</div>
		</div>
		<?php
	}
}
