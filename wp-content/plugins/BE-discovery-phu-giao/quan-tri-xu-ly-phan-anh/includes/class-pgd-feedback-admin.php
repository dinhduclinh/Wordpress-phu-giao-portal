<?php

defined( 'ABSPATH' ) || exit;

class PGD_Feedback_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_pgd_export_feedback_excel', array( $this, 'handle_export_excel' ) );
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
		$this->render_mode_page( 'view', 'pgd-feedbacks', 'Danh sách phản ánh' );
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

			<?php $is_hamlet_leader = in_array( 'pgd_hamlet_leader', (array) wp_get_current_user()->roles, true ); ?>
			<div class="pgd-fb-filters">
				<select id="pgd-fb-f-field">
					<option value="all">Tất cả lĩnh vực</option>
					<?php foreach ( PGD_Feedback_Repo::FIELD_LABELS as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( ! $is_hamlet_leader ) : ?>
				<select id="pgd-fb-f-area">
					<option value="all">Tất cả địa bàn</option>
					<?php foreach ( PGD_Feedback_Repo::get_area_options() as $area_opt ) : ?>
						<option value="<?php echo esc_attr( $area_opt ); ?>"><?php echo esc_html( $area_opt ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>
				<select id="pgd-fb-f-priority">
					<option value="all">Tất cả mức ưu tiên</option>
					<?php foreach ( PGD_Feedback_Repo::PRIORITY_LABELS as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( ! $is_hamlet_leader ) : ?>
				<select id="pgd-fb-f-handler">
					<option value="all">Tất cả đối tượng xử lý</option>
					<?php foreach ( PGD_Feedback_Repo::HANDLER_TYPES as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>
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
						<th style="width:20%;">Đơn vị xử lý &amp; Tiến độ</th>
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
		$btn_label = 'Gửi trả lời phản ánh';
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
				<h4><span class="dashicons dashicons-shield"></span> Kiểm duyệt &amp; Tiếp nhận đơn</h4>
				<p class="description" style="margin:0 0 10px;">Xem xét nội dung công dân gửi, chọn đối tượng tiếp nhận (mặc định chuyển trực tiếp cho Trưởng ấp) rồi bấm <strong>Tiếp nhận đơn</strong> để chuyển sang <strong>Đang xử lý</strong>, hoặc <strong>Từ chối</strong> / <strong>Đánh dấu Spam</strong> nếu không hợp lệ.</p>
				<div style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px;">
					<div>
						<label for="pgd-fb-mod-handler" style="display:block;margin-bottom:4px;font-weight:600;">Đối tượng tiếp nhận xử lý</label>
						<select id="pgd-fb-mod-handler" style="width:auto;min-width:220px;">
							<option value="truong_ap">Trưởng ấp</option>
							<option value="chinh_quyen">Chính quyền (UBND Xã)</option>
						</select>
					</div>
					<div>
						<label for="pgd-fb-mod-due" style="display:block;margin-bottom:4px;font-weight:600;">Thời hạn giải quyết</label>
						<input type="date" id="pgd-fb-mod-due" />
					</div>
					<div>
						<label for="pgd-fb-mod-priority" style="display:block;margin-bottom:4px;font-weight:600;">Mức độ ưu tiên</label>
						<select id="pgd-fb-mod-priority" style="width:auto;min-width:140px;">
							<option value="low">Thấp</option>
							<option value="normal">Bình thường</option>
							<option value="high">Cao</option>
							<option value="urgent">Khẩn cấp</option>
						</select>
					</div>
					<span id="pgd-fb-mod-handler-hint" class="description" style="padding-bottom:6px;"></span>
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
				<div class="pgd-fb-section" style="margin-bottom:14px;">
					<h4><span class="dashicons dashicons-businessperson"></span> Thông tin đơn vị xử lý</h4>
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
		$export_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=pgd_export_feedback_excel' ),
			'pgd_export_feedback_excel'
		);
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Thống kê xử lý phản ánh</h1>
			<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action pgd-fb-export-btn">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
				<span>Xuất thống kê</span>
			</a>
			<hr class="wp-header-end">
			<div id="pgd-fb-stats-root" class="pgd-fb-stats-root">Đang tải thống kê...</div>
		</div>
		<?php
	}

	public function handle_export_excel() {
		if ( ! current_user_can( 'pgd_cap_feedback_view' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Bạn không có quyền xuất báo cáo phản ánh.', 403 );
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'pgd_export_feedback_excel' ) ) {
			wp_die( 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.', 403 );
		}

		$user             = wp_get_current_user();
		$is_hamlet_leader = in_array( 'pgd_hamlet_leader', (array) $user->roles, true ) && ! current_user_can( 'manage_options' );
		$can_view_all     = current_user_can( 'pgd_cap_feedback_assign' )
			|| current_user_can( 'manage_options' )
			|| (bool) array_intersect( array( 'pgd_leader', 'pgd_government' ), (array) $user->roles );
		if ( ! $can_view_all && ! $is_hamlet_leader ) {
			wp_die( 'Bạn không có quyền xuất danh sách phản ánh.', 403 );
		}

		$area             = $is_hamlet_leader ? (string) get_user_meta( $user->ID, 'pgd_hamlet_area', true ) : '';
		$handler_type     = $is_hamlet_leader ? 'truong_ap' : '';
		if ( $is_hamlet_leader && '' === trim( $area ) ) {
			wp_die( 'Tài khoản chưa được cấu hình địa bàn để xuất báo cáo.', 403 );
		}
		$data = PGD_Feedback_Repo::get_export_data( $area, $handler_type );
		$filename = 'bao-cao-phan-anh-' . gmdate( 'Ymd-His' ) . '.xls';
		nocache_headers();
		header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo self::build_feedback_excel_xml( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	private static function build_feedback_excel_xml( $data ) {
		$range   = $data['range'];
		$period  = self::format_report_date( $range['from'] ) . ' - ' . self::format_report_date( $range['to'] );
		$summary = $data['summary'];
		$pending = $data['unresolved'];
		$xml     = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml    .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
		$xml    .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
		$xml    .= '<Styles><Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#D9EAD3" ss:Pattern="Solid"/><Alignment ss:WrapText="1" ss:Vertical="Center"/></Style>';
		$xml    .= '<Style ss:ID="Wrap"><Alignment ss:WrapText="1" ss:Vertical="Top"/></Style><Style ss:ID="Percent"><NumberFormat ss:Format="0.00%"/></Style>';
		$xml    .= '<Style ss:ID="Total"><Font ss:Bold="1"/><Interior ss:Color="#F2F2F2" ss:Pattern="Solid"/></Style>';
		$xml    .= '<Style ss:ID="TotalPercent"><Font ss:Bold="1"/><Interior ss:Color="#F2F2F2" ss:Pattern="Solid"/><NumberFormat ss:Format="0.00%"/></Style></Styles>';

		$xml .= '<Worksheet ss:Name="Tổng hợp"><Table ss:ExpandedColumnCount="8" ss:ExpandedRowCount="' . ( count( $summary ) + 2 ) . '">';
		foreach ( array( 40, 145, 210, 135, 125, 110, 100, 115 ) as $width ) {
			$xml .= '<Column ss:Width="' . (int) $width . '"/>';
		}
		$xml .= '<Row>';
		foreach ( array( 'STT', 'Thời gian', 'Đơn vị xử lý', 'Địa bàn', 'Tổng phản ánh', 'Đã xử lý', 'Chưa xử lý', 'Tỷ lệ xử lý' ) as $header ) {
			$xml .= self::spreadsheet_cell( $header, 'String', 'Header' );
		}
		$xml .= '</Row>';
		if ( empty( $summary ) ) {
			$xml .= '<Row>' . self::spreadsheet_cell( 'Không có dữ liệu phản ánh.', 'String', 'Wrap' ) . '</Row>';
		} else {
			$processed_total   = 0;
			$unprocessed_total = 0;
			foreach ( $summary as $index => $row ) {
				$total              = $row['processed'] + $row['unprocessed'];
				$processed_total   += $row['processed'];
				$unprocessed_total += $row['unprocessed'];
				$xml .= '<Row>';
				$xml .= self::spreadsheet_cell( $index + 1, 'Number' );
				$xml .= self::spreadsheet_cell( $period, 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $row['unit'], 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $row['area'], 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $total, 'Number' );
				$xml .= self::spreadsheet_cell( $row['processed'], 'Number' );
				$xml .= self::spreadsheet_cell( $row['unprocessed'], 'Number' );
				$xml .= self::spreadsheet_cell( $row['completionRate'], 'Number', 'Percent' );
				$xml .= '</Row>';
			}
			$total = $processed_total + $unprocessed_total;
			$xml  .= '<Row>';
			$xml  .= self::spreadsheet_cell( '', 'String', 'Total' );
			$xml  .= self::spreadsheet_cell( $period, 'String', 'Total' );
			$xml  .= self::spreadsheet_cell( 'Tổng cộng', 'String', 'Total' );
			$xml  .= self::spreadsheet_cell( '', 'String', 'Total' );
			$xml  .= self::spreadsheet_cell( $total, 'Number', 'Total' );
			$xml  .= self::spreadsheet_cell( $processed_total, 'Number', 'Total' );
			$xml  .= self::spreadsheet_cell( $unprocessed_total, 'Number', 'Total' );
			$xml  .= self::spreadsheet_cell( $total > 0 ? $processed_total / $total : 0, 'Number', 'TotalPercent' );
			$xml  .= '</Row>';
		}
		$xml .= '</Table></Worksheet>';

		$xml .= '<Worksheet ss:Name="Chưa xử lý"><Table ss:ExpandedColumnCount="6" ss:ExpandedRowCount="' . ( count( $pending ) + 1 + ( empty( $pending ) ? 1 : 0 ) ) . '">';
		foreach ( array( 155, 420, 130, 150, 210, 170 ) as $width ) {
			$xml .= '<Column ss:Width="' . (int) $width . '"/>';
		}
		$xml .= '<Row>';
		foreach ( array( 'Tên người phản ánh', 'Nội dung', 'Địa bàn', 'Thời gian', 'Trạng thái', 'Đề nghị tiếp nhận' ) as $header ) {
			$xml .= self::spreadsheet_cell( $header, 'String', 'Header' );
		}
		$xml .= '</Row>';
		if ( empty( $pending ) ) {
			$xml .= '<Row>' . self::spreadsheet_cell( 'Không có phản ánh chưa xử lý.', 'String', 'Wrap' ) . '</Row>';
		} else {
			foreach ( $pending as $row ) {
				$xml .= '<Row>';
				$xml .= self::spreadsheet_cell( $row['senderName'], 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $row['content'], 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $row['area'], 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( self::format_report_datetime( $row['createdAt'] ), 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $row['status'], 'String', 'Wrap' );
				$xml .= self::spreadsheet_cell( $row['requested'], 'String', 'Wrap' );
				$xml .= '</Row>';
			}
		}
		$xml .= '</Table></Worksheet></Workbook>';
		return $xml;
	}

	private static function spreadsheet_cell( $value, $type = 'String', $style = '' ) {
		$style_attr = '' !== $style ? ' ss:StyleID="' . esc_attr( $style ) . '"' : '';
		if ( 'Number' === $type ) {
			$content = is_numeric( $value ) ? (string) $value : '0';
			return '<Cell' . $style_attr . '><Data ss:Type="Number">' . $content . '</Data></Cell>';
		}

		$content = wp_check_invalid_utf8( (string) $value );
		$content = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $content );
		$content = htmlspecialchars( $content, ENT_QUOTES | ENT_XML1, 'UTF-8' );
		return '<Cell' . $style_attr . '><Data ss:Type="String" xml:space="preserve">' . $content . '</Data></Cell>';
	}

	private static function format_report_date( $date ) {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $date, wp_timezone() );
		return $parsed ? $parsed->format( 'd/m/Y' ) : (string) $date;
	}

	private static function format_report_datetime( $datetime ) {
		$parsed = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', (string) $datetime, wp_timezone() );
		return $parsed ? $parsed->format( 'd/m/Y H:i:s' ) : (string) $datetime;
	}
}
