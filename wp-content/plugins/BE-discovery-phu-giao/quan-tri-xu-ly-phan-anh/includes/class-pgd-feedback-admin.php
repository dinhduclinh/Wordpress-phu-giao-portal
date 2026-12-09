<?php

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
			'pgd_cap_feedback_view',
			'pgd-feedbacks',
			array( $this, 'render_list_page' ),
			'dashicons-megaphone',
			28
		);
		add_submenu_page( 'pgd-feedbacks', 'Danh sách phản ánh', 'Danh sách phản ánh', 'pgd_cap_feedback_view', 'pgd-feedbacks', array( $this, 'render_list_page' ) );
		add_submenu_page( 'pgd-feedbacks', 'Trả lời phản ánh', 'Trả lời phản ánh', 'pgd_cap_feedback_handle', 'pgd-feedback-reply', array( $this, 'render_reply_page' ) );
		add_submenu_page( 'pgd-feedbacks', 'Thống kê phản ánh', 'Thống kê phản ánh', 'pgd_cap_feedback_view', 'pgd-feedback-stats', array( $this, 'render_stats_page' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'pgd-feedback' ) ) {
			return;
		}
		wp_enqueue_media();
		$css_ver = @filemtime( PGD_FEEDBACK_DIR . 'assets/css/admin-feedback.css' ) ?: PGD_FEEDBACK_VERSION;
		$js_ver  = @filemtime( PGD_FEEDBACK_DIR . 'assets/js/admin-feedback.js' ) ?: PGD_FEEDBACK_VERSION;
		wp_enqueue_style( 'pgd-feedback-admin', PGD_FEEDBACK_URL . 'assets/css/admin-feedback.css', array(), $css_ver );
		wp_enqueue_script( 'pgd-feedback-admin', PGD_FEEDBACK_URL . 'assets/js/admin-feedback.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'pgd-feedback-admin',
			'pgdFeedbackConfig',
			array(
				'restBase'      => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'         => wp_create_nonce( 'wp_rest' ),
				'listUrl'       => esc_url_raw( admin_url( 'admin.php?page=pgd-feedbacks' ) ),
				'replyUrl'      => esc_url_raw( admin_url( 'admin.php?page=pgd-feedback-reply' ) ),
				'hamletLeaders' => PGD_Feedback_Repo::get_hamlet_leaders_list(),
				'canAssign' => current_user_can( 'pgd_cap_feedback_assign' ) || current_user_can( 'manage_options' ),
				'canHandle' => current_user_can( 'pgd_cap_feedback_handle' ) || current_user_can( 'manage_options' ),
			)
		);
	}

	public function render_list_page() {
		$action = sanitize_key( $_GET['action'] ?? 'view' );
		$mode   = 'assign' === $action ? 'assign' : 'view';
		$this->render_mode_page( $mode, 'pgd-feedbacks', 'Danh sách phản ánh' );
	}

	public function render_reply_page() {
		$this->render_mode_page( 'reply', 'pgd-feedback-reply', 'Trả lời phản ánh' );
	}

	private function render_mode_page( $mode, $page_slug, $heading ) {
		$feedback_id = absint( $_GET['feedback_id'] ?? 0 );
		if ( $feedback_id > 0 ) {
			$this->render_detail_page( $feedback_id, $mode, $page_slug );
			return;
		}
		?>
		<div class="wrap" id="pgd-fb-list-root" data-mode="<?php echo esc_attr( $mode ); ?>" data-page-url="<?php echo esc_url( admin_url( 'admin.php?page=' . $page_slug ) ); ?>">
			<h1 class="wp-heading-inline"><?php echo esc_html( $heading ); ?></h1>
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
				<select id="pgd-fb-f-handler">
					<option value="all">Tất cả đối tượng xử lý</option>
					<?php foreach ( PGD_Feedback_Repo::HANDLER_TYPES as $k => $v ) : ?>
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
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( 'reply' === $mode ? 'processing' : 'all' ), $k ); ?>><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="search" id="pgd-fb-f-search" placeholder="Tìm mã PA, tiêu đề, người gửi, địa chỉ..." style="flex:1;min-width:300px;max-width:420px;" />
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="width:100%;">
				<thead>
					<tr>
						<th style="width:5%;text-align:center;">STT</th>
						<th style="width:14%;">Mã / Kênh</th>
						<th style="width:29%;">Tiêu đề &amp; Người gửi</th>
						<th style="width:19%;">Phân loại</th>
						<th style="width:13%;">Kiểm duyệt</th>
						<th style="width:20%;">Phân công &amp; Tiến độ</th>
					</tr>
				</thead>
				<tbody id="pgd-fb-tbody">
					<tr><td colspan="6">Đang tải dữ liệu...</td></tr>
				</tbody>
			</table>
			<div id="pgd-fb-pag" class="tablenav bottom" style="display:none;">
				<div class="tablenav-pages"></div>
				<br class="clear">
			</div>
		</div>
		<?php
	}

	private function render_detail_page( $feedback_id, $mode = 'view', $page_slug = 'pgd-feedbacks' ) {
		$back_url  = admin_url( 'admin.php?page=' . $page_slug );
		$btn_label = 'assign' === $mode ? 'Lưu phân công xử lý' : 'Gửi trả lời phản ánh';
		?>
		<div class="wrap pgd-fb-admin-wrap" id="pgd-fb-detail-page" data-id="<?php echo esc_attr( $feedback_id ); ?>" data-mode="<?php echo esc_attr( $mode ); ?>" data-back-url="<?php echo esc_url( $back_url ); ?>">
			<div class="pgd-fb-page-header">
				<div class="pgd-fb-header-left">
					<a href="<?php echo esc_url( $back_url ); ?>" class="pgd-fb-back-btn">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
						<span>Quay lại danh sách</span>
					</a>
					<h1 class="wp-heading-inline" id="pgd-fb-page-title">Chi tiết phản ánh</h1>
				</div>
				<div class="pgd-fb-header-status">
					<span class="pgd-fb-status-label">Trạng thái:</span>
					<span id="pgd-fb-status-badge" class="pgd-fb-badge pgd-fb-badge-pending">Đang tải...</span>
				</div>
			</div>
			<hr class="wp-header-end">

			<div class="pgd-fb-box pgd-fb-citizen-card">
				<div id="pgd-fb-detail-meta-grid" class="pgd-fb-meta-grid">Đang tải thông tin phản ánh...</div>
				<h2 id="pgd-fb-detail-title" class="pgd-fb-detail-title"></h2>
				<div id="pgd-fb-detail-content" class="pgd-fb-detail-content-full"></div>
				<div id="pgd-fb-detail-att-wrap" style="margin-top:16px;display:none;">
					<strong class="pgd-fb-sub-heading">Ảnh, Video &amp; Tài liệu công dân đính kèm</strong>
					<div id="pgd-fb-detail-att" class="pgd-fb-gallery"></div>
				</div>
			</div>

			<?php if ( 'view' === $mode ) : ?>
			<div class="pgd-fb-section pgd-fb-moderation-card" id="pgd-fb-mod-box">
				<h4><span class="dashicons dashicons-shield"></span> Kiểm duyệt &amp; Tiếp nhận & chuyển đơn</h4>
				<p class="description" style="margin:0 0 10px;">Xem xét nội dung công dân gửi, sau đó chọn <strong>Tiếp nhận</strong> để chuyển sang bước phân công xử lý, hoặc <strong>Từ chối</strong> / <strong>Đánh dấu Spam</strong> nếu không hợp lệ.</p>
				<label for="pgd-fb-mod-handler" style="display:block;margin-bottom:4px;font-weight:600;">Đối tượng tiếp nhận xử lý</label>
				<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px;">
					<select id="pgd-fb-mod-handler" style="width:auto;min-width:220px;">
						<option value="truong_ap">Trưởng ấp</option>
						<option value="chinh_quyen">Chính quyền (UBND Xã)</option>
					</select>
					<button type="button" id="pgd-fb-btn-switch-handler" class="button">Lưu đổi đối tượng</button>
					<span id="pgd-fb-mod-handler-hint" class="description"></span>
				</div>
				<div class="pgd-fb-mod-actions" id="pgd-fb-mod-actions">
					<button type="button" id="pgd-fb-btn-received" class="pgd-fb-action-btn pgd-fb-btn-accept"><span>Tiếp nhận đơn</span></button>
					<button type="button" id="pgd-fb-btn-reject" class="pgd-fb-action-btn pgd-fb-btn-reject">
						<span class="dashicons dashicons-dismiss"></span>
						<span>Từ chối</span>
					</button>
					<button type="button" id="pgd-fb-btn-spam" class="pgd-fb-action-btn pgd-fb-btn-spam">
						<span class="dashicons dashicons-warning"></span>
						<span>Đánh dấu Spam / Không hợp lệ</span>
					</button>
				</div>
			</div>
			<div id="pgd-fb-note-modal" class="pgd-fb-note-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="pgd-fb-note-modal-title">
				<div class="pgd-fb-note-backdrop"></div>
				<div class="pgd-fb-note-dialog">
					<h3 id="pgd-fb-note-modal-title">Lý do từ chối phản ánh</h3>
					<p class="description">Vui lòng ghi rõ lý do để người gửi biết vì sao phản ánh không được tiếp nhận.</p>
					<textarea id="pgd-fb-mod-note-input" rows="4" maxlength="500" placeholder="Nhập lý do từ chối..." required></textarea>
					<div class="pgd-fb-note-actions">
						<button type="button" class="button" id="pgd-fb-note-cancel">Hủy</button>
						<button type="button" class="button button-primary" id="pgd-fb-note-confirm">Xác nhận từ chối</button>
					</div>
				</div>
			</div>
			<div class="pgd-fb-section" id="pgd-fb-readonly-response-box" style="display:none;">
				<h4 id="pgd-fb-ro-heading"><span class="dashicons dashicons-yes-alt"></span> Kết quả trả lời của cơ quan chức năng</h4>
				<div id="pgd-fb-ro-meta" class="description" style="margin-bottom:10px;font-size:13px;color:#475569;"></div>
				<div id="pgd-fb-ro-content" class="pgd-fb-detail-content-full"></div>
				<div id="pgd-fb-ro-ev-wrap" style="margin-top:14px;display:none;">
					<strong class="pgd-fb-sub-heading">Ảnh, Video &amp; Tài liệu minh chứng kèm theo</strong>
					<div id="pgd-fb-ro-ev" class="pgd-fb-gallery"></div>
				</div>
				<div id="pgd-fb-ro-sat" style="margin-top:12px;font-size:13px;color:#065f46;display:none;"></div>
			</div>
			<?php else : ?>
			<form id="pgd-fb-form">
				<input type="hidden" id="pgd-fb-id" value="<?php echo esc_attr( $feedback_id ); ?>" />
				<?php if ( 'assign' === $mode ) : ?>
				<div class="pgd-fb-section">
					<h4><span class="dashicons dashicons-groups"></span> Phân công đơn vị &amp; cán bộ xử lý</h4>
					<div class="pgd-fb-grid" style="margin-top:8px;">
						<div>
							<label for="pgd-fb-handler">Đối tượng xử lý <span style="color:#d63638;">*</span></label>
							<select id="pgd-fb-handler" style="width:100%;">
								<option value="truong_ap">Trưởng ấp</option>
								<option value="chinh_quyen">Chính quyền (UBND Xã)</option>
							</select>
						</div>
						<div>
							<label for="pgd-fb-dept">Bộ phận phụ trách <span style="color:#d63638;">*</span></label>
							<input type="text" id="pgd-fb-dept" required placeholder="VD: Tổ Đô thị, Công an Xã, Địa chính..." />
						</div>
						<div>
							<label for="pgd-fb-staff">Cán bộ xử lý <span style="color:#d63638;">*</span></label>
							<input type="text" id="pgd-fb-staff" required placeholder="Họ tên cán bộ phụ trách..." />
						</div>
						<div>
							<label for="pgd-fb-due">Thời hạn giải quyết</label>
							<input type="date" id="pgd-fb-due" />
						</div>
					</div>
					<p class="description" style="margin-top:12px;">Khi lưu phân công đầy đủ bộ phận và cán bộ xử lý, trạng thái tự động chuyển sang <strong>Đang xử lý</strong>.</p>
				</div>
				<?php else : ?>
				<div class="pgd-fb-section" style="margin-bottom:14px;">
					<h4><span class="dashicons dashicons-businessperson"></span> Thông tin phân công xử lý</h4>
					<div id="pgd-fb-assign-summary" class="description" style="font-size:13px;color:#1e293b;">Đang tải...</div>
					<div style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
						<span class="description">Nếu đơn vị hiện tại không xử lý được, có thể chuyển đối tượng:</span>
						<button type="button" id="pgd-fb-btn-transfer-handler" class="button">Chuyển đối tượng xử lý</button>
					</div>
				</div>
				<div class="pgd-fb-section" style="margin-top:14px;">
					<h4><span class="dashicons dashicons-format-chat"></span> Trả lời phản ánh &amp; Tài liệu minh chứng</h4>
					<textarea id="pgd-fb-response" rows="5" style="width:100%;" placeholder="Nhập kết quả xử lý, nội dung trả lời công dân..."></textarea>
					<div class="pgd-fb-evidence-tools">
						<button type="button" class="button pgd-fb-icon-btn" id="pgd-fb-add-evidence">
							<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
							<span>Thêm ảnh / tài liệu minh chứng</span>
						</button>
						<span class="description">Hỗ trợ ảnh hiện trường, video, văn bản PDF đính kèm kết quả xử lý. Khi gửi trả lời, trạng thái tự động chuyển sang <strong>Đã giải quyết</strong>.</span>
					</div>
					<div id="pgd-fb-evidence-list" class="pgd-fb-gallery" style="margin-top:12px;"></div>
				</div>
				<?php endif; ?>

				<div class="pgd-fb-page-actions">
					<a href="<?php echo esc_url( $back_url ); ?>" class="pgd-fb-back-btn">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
						<span>Quay lại danh sách</span>
					</a>
					<button type="submit" class="pgd-fb-primary-btn">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
						<span><?php echo esc_html( $btn_label ); ?></span>
					</button>
				</div>
			</form>
			<?php endif; ?>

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
