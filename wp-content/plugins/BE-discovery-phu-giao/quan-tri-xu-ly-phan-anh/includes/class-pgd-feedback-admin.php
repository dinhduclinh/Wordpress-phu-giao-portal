<?php
/**
 * Admin UI for Group 6: Quản lý xử lý phản ánh.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Feedback_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menus() {
		add_menu_page(
			'Quản lý xử lý phản ánh',
			'Quản lý xử lý phản ánh',
			'edit_others_posts',
			'pgd-feedbacks',
			array( $this, 'render_list_page' ),
			'dashicons-megaphone',
			28
		);
		add_submenu_page( 'pgd-feedbacks', 'Danh sách phản ánh', 'Danh sách phản ánh', 'edit_others_posts', 'pgd-feedbacks', array( $this, 'render_list_page' ) );
		add_submenu_page( 'pgd-feedbacks', 'Thống kê phản ánh', 'Thống kê phản ánh', 'edit_others_posts', 'pgd-feedback-stats', array( $this, 'render_stats_page' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'pgd-feedback' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'pgd-feedback-admin', PGD_FEEDBACK_URL . 'assets/css/admin-feedback.css', array(), PGD_FEEDBACK_VERSION );
		wp_enqueue_script( 'pgd-feedback-admin', PGD_FEEDBACK_URL . 'assets/js/admin-feedback.js', array( 'jquery' ), PGD_FEEDBACK_VERSION, true );
		wp_localize_script(
			'pgd-feedback-admin',
			'pgdFeedbackConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'listUrl'  => esc_url_raw( admin_url( 'admin.php?page=pgd-feedbacks' ) ),
			)
		);
	}

	public function render_list_page() {
		$feedback_id = absint( $_GET['feedback_id'] ?? 0 );
		if ( $feedback_id > 0 ) {
			$this->render_detail_page( $feedback_id );
			return;
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý xử lý phản ánh</h1>
			<hr class="wp-header-end">
			<div id="pgd-fb-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="pgd-fb-filters">
				<select id="pgd-fb-f-field">
					<option value="all">Tất cả lĩnh vực</option>
					<?php foreach ( PGD_Feedback_Repo::FIELD_LABELS as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="pgd-fb-f-area">
					<option value="all">Tất cả địa bàn</option>
					<?php foreach ( PGD_Feedback_Repo::get_area_options() as $area_opt ) : ?>
						<option value="<?php echo esc_attr( $area_opt ); ?>"><?php echo esc_html( $area_opt ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="pgd-fb-f-priority">
					<option value="all">Tất cả mức ưu tiên</option>
					<?php foreach ( PGD_Feedback_Repo::PRIORITY_LABELS as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="pgd-fb-f-mod">
					<option value="all">Tất cả kiểm duyệt</option>
					<?php foreach ( PGD_Feedback_Repo::MODERATION_LABELS as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="pgd-fb-f-proc">
					<option value="all">Tất cả tiến độ</option>
					<?php foreach ( PGD_Feedback_Repo::PROCESS_LABELS as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="search" id="pgd-fb-f-search" placeholder="Tìm mã PA, tiêu đề, người gửi, địa chỉ..." style="flex:1;min-width:300px;max-width:420px;" />
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="width:100%;">
				<thead>
					<tr>
						<th style="width:4%;text-align:center;">STT</th>
						<th style="width:13%;">Mã / Kênh</th>
						<th style="width:25%;">Tiêu đề &amp; Người gửi</th>
						<th style="width:17%;">Phân loại</th>
						<th style="width:12%;">Kiểm duyệt</th>
						<th style="width:18%;">Phân công &amp; Tiến độ</th>
						<th style="width:11%;">Thao tác</th>
					</tr>
				</thead>
				<tbody id="pgd-fb-tbody">
					<tr><td colspan="7">Đang tải dữ liệu...</td></tr>
				</tbody>
			</table>
			<div id="pgd-fb-pag" class="tablenav bottom" style="display:none;">
				<div class="tablenav-pages"></div>
				<br class="clear">
			</div>
		</div>
		<?php
	}

	private function render_detail_page( $feedback_id ) {
		$back_url = admin_url( 'admin.php?page=pgd-feedbacks' );
		?>
		<div class="wrap" id="pgd-fb-detail-page" data-id="<?php echo esc_attr( $feedback_id ); ?>">
			<div class="pgd-fb-page-header">
				<div>
					<a href="<?php echo esc_url( $back_url ); ?>" class="button">&larr; Quay lại danh sách</a>
					<h1 class="wp-heading-inline" id="pgd-fb-page-title" style="margin-left:10px;vertical-align:middle;">Chi tiết &amp; Xử lý phản ánh</h1>
				</div>
			</div>
			<hr class="wp-header-end">
			<div id="pgd-fb-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="pgd-fb-box">
				<div id="pgd-fb-detail-meta" class="pgd-fb-detail-meta">Đang tải thông tin phản ánh...</div>
				<h2 id="pgd-fb-detail-title" style="margin:8px 0 6px;font-size:18px;"></h2>
				<div id="pgd-fb-detail-content" class="pgd-fb-detail-content-full"></div>
				<div id="pgd-fb-detail-att-wrap" style="margin-top:14px;display:none;">
					<strong style="display:block;margin-bottom:8px;">Ảnh &amp; Tài liệu công dân đính kèm:</strong>
					<div id="pgd-fb-detail-att" class="pgd-fb-gallery"></div>
				</div>
			</div>

			<form id="pgd-fb-form">
				<input type="hidden" id="pgd-fb-id" value="<?php echo esc_attr( $feedback_id ); ?>" />
				<div class="pgd-fb-grid">
					<div class="pgd-fb-section">
						<h4>1. Phân loại &amp; Kiểm duyệt</h4>
						<label>Lĩnh vực</label>
						<select id="pgd-fb-field">
							<?php foreach ( PGD_Feedback_Repo::FIELD_LABELS as $k => $v ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select>
						<label>Địa bàn</label>
						<select id="pgd-fb-area">
							<option value="">-- Chọn ấp / khu vực --</option>
							<?php foreach ( PGD_Feedback_Repo::get_area_options() as $area_opt ) : ?>
								<option value="<?php echo esc_attr( $area_opt ); ?>"><?php echo esc_html( $area_opt ); ?></option>
							<?php endforeach; ?>
						</select>
						<label>Địa chỉ chi tiết</label>
						<input type="text" id="pgd-fb-address-detail" placeholder="Số nhà, tên đường, điểm mốc cụ thể..." />
						<label>Mức độ ưu tiên</label>
						<select id="pgd-fb-priority">
							<?php foreach ( PGD_Feedback_Repo::PRIORITY_LABELS as $k => $v ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select>
						<label>Trạng thái kiểm duyệt</label>
						<select id="pgd-fb-mod">
							<?php foreach ( PGD_Feedback_Repo::MODERATION_LABELS as $k => $v ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select>
						<label>Ghi chú kiểm duyệt / Lý do spam</label>
						<input type="text" id="pgd-fb-mod-note" placeholder="Ghi chú xác minh hoặc lý do đánh dấu spam..." />
					</div>

					<div class="pgd-fb-section">
						<h4>2. Phân công &amp; Theo dõi tiến độ</h4>
						<label>Bộ phận phụ trách <span style="color:#d63638;">*</span></label>
						<input type="text" id="pgd-fb-dept" required placeholder="VD: Tổ Đô thị, Công an Xã, Địa chính..." />
						<label>Cán bộ xử lý <span style="color:#d63638;">*</span></label>
						<input type="text" id="pgd-fb-staff" required placeholder="Họ tên cán bộ phụ trách..." />
						<label>Thời hạn giải quyết</label>
						<input type="date" id="pgd-fb-due" />
						<label>Trạng thái tiến độ</label>
						<select id="pgd-fb-proc">
							<?php foreach ( PGD_Feedback_Repo::PROCESS_LABELS as $k => $v ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="pgd-fb-section" style="margin-top:14px;">
					<h4>3. Trả lời phản ánh &amp; Tài liệu minh chứng</h4>
					<textarea id="pgd-fb-response" rows="5" style="width:100%;" placeholder="Nhập kết quả xử lý, nội dung trả lời công dân..."></textarea>
					<div style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
						<button type="button" class="button" id="pgd-fb-add-evidence">+ Thêm ảnh / tài liệu minh chứng</button>
						<span class="description">Hỗ trợ ảnh hiện trường, văn bản PDF đính kèm kết quả xử lý.</span>
					</div>
					<div id="pgd-fb-evidence-list" class="pgd-fb-gallery" style="margin-top:12px;"></div>
				</div>

				<div class="pgd-fb-page-actions">
					<a href="<?php echo esc_url( $back_url ); ?>" class="button button-large">&larr; Quay lại danh sách</a>
					<button type="submit" class="button button-primary button-large">Lưu xử lý phản ánh</button>
				</div>
			</form>

			<div id="pgd-fb-lightbox" class="pgd-fb-lightbox" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-fb-lb-backdrop"></div>
				<div class="pgd-fb-lb-dialog">
					<div class="pgd-fb-lb-header">
						<span id="pgd-fb-lb-title"></span>
						<div style="display:flex;align-items:center;gap:12px;">
							<span id="pgd-fb-lb-counter" style="font-size:12px;color:#cbd5e1;"></span>
							<button type="button" class="pgd-fb-lb-close" aria-label="Đóng">&times;</button>
						</div>
					</div>
					<div class="pgd-fb-lb-body">
						<button type="button" class="pgd-fb-lb-nav pgd-fb-lb-prev" aria-label="Ảnh trước">&lsaquo;</button>
						<div id="pgd-fb-lb-stage" class="pgd-fb-lb-stage"></div>
						<button type="button" class="pgd-fb-lb-nav pgd-fb-lb-next" aria-label="Ảnh tiếp">&rsaquo;</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_stats_page() {
		?>
		<div class="wrap">
			<h1>Thống kê xử lý phản ánh</h1>
			<hr class="wp-header-end">
			<div id="pgd-fb-stats-root" class="pgd-fb-stats-root">Đang tải thống kê...</div>
		</div>
		<?php
	}
}
