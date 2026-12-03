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
			)
		);
	}

	public function render_list_page() {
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
				<input type="search" id="pgd-fb-f-search" placeholder="Tìm mã PA, tiêu đề, người gửi, địa bàn..." style="min-width:250px;" />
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

			<div id="pgd-fb-modal" class="pgd-fb-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-fb-backdrop"></div>
				<div class="pgd-fb-dialog">
					<div class="pgd-fb-modal-header">
						<h2 id="pgd-fb-modal-title">Xử lý phản ánh</h2>
						<button type="button" class="pgd-fb-close">&times;</button>
					</div>
					<form id="pgd-fb-form" class="pgd-fb-modal-body">
						<input type="hidden" id="pgd-fb-id" />
						<div class="pgd-fb-box">
							<div id="pgd-fb-detail-meta" class="pgd-fb-detail-meta"></div>
							<h3 id="pgd-fb-detail-title" style="margin:6px 0;"></h3>
							<div id="pgd-fb-detail-content" class="pgd-fb-detail-content"></div>
							<div id="pgd-fb-detail-att" style="margin-top:8px;"></div>
						</div>

						<div class="pgd-fb-grid">
							<div class="pgd-fb-section">
								<h4>1. Phân loại &amp; Kiểm duyệt</h4>
								<label>Lĩnh vực</label>
								<select id="pgd-fb-field">
									<?php foreach ( PGD_Feedback_Repo::FIELD_LABELS as $k => $v ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
									<?php endforeach; ?>
								</select>
								<label>Địa bàn (Ấp / Khu phố)</label>
								<input type="text" id="pgd-fb-area" placeholder="VD: Khu phố 2, Ấp 3..." />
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
								<label>Bộ phận phụ trách</label>
								<input type="text" id="pgd-fb-dept" placeholder="VD: Tổ Đô thị, Công an Xã, Địa chính..." />
								<label>Cán bộ xử lý</label>
								<input type="text" id="pgd-fb-staff" placeholder="Họ tên cán bộ phụ trách..." />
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

						<div class="pgd-fb-section" style="margin-top:12px;">
							<h4>3. Trả lời phản ánh &amp; Tài liệu minh chứng</h4>
							<textarea id="pgd-fb-response" rows="4" style="width:100%;" placeholder="Nhập kết quả xử lý, nội dung trả lời công dân..."></textarea>
							<div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
								<button type="button" class="button" id="pgd-fb-add-evidence">+ Thêm ảnh / tài liệu minh chứng</button>
								<span class="description">Hỗ trợ ảnh hiện trường, văn bản PDF đính kèm kết quả xử lý.</span>
							</div>
							<ul id="pgd-fb-evidence-list" class="pgd-fb-evidence-list"></ul>
						</div>

						<div class="pgd-fb-modal-footer">
							<button type="button" class="button pgd-fb-close">Đóng</button>
							<button type="submit" class="button button-primary">Lưu xử lý phản ánh</button>
						</div>
					</form>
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
