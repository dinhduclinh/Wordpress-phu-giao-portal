<?php

defined( 'ABSPATH' ) || exit;

class PGD_Zalo_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menus() {
		add_menu_page(
			'Tích hợp Zalo OA',
			'Tích hợp Zalo OA',
			'edit_others_posts',
			'pgd-zalo-oa',
			array( $this, 'render_send_page' ),
			'dashicons-format-chat',
			29
		);
		add_submenu_page( 'pgd-zalo-oa', 'Gửi thông báo', 'Gửi thông báo', 'edit_others_posts', 'pgd-zalo-oa', array( $this, 'render_send_page' ) );
		add_submenu_page( 'pgd-zalo-oa', 'Kết nối Zalo OA', 'Kết nối Zalo OA', 'edit_others_posts', 'pgd-zalo-settings', array( $this, 'render_settings_page' ) );
		add_submenu_page( 'pgd-zalo-oa', 'Mẫu thông báo', 'Mẫu thông báo', 'edit_others_posts', 'pgd-zalo-templates', array( $this, 'render_templates_page' ) );
		add_submenu_page( 'pgd-zalo-oa', 'Thông báo phản ánh', 'Thông báo phản ánh', 'edit_others_posts', 'pgd-zalo-feedback', array( $this, 'render_feedback_page' ) );
		add_submenu_page( 'pgd-zalo-oa', 'Lịch sử gửi', 'Lịch sử gửi', 'edit_others_posts', 'pgd-zalo-logs', array( $this, 'render_logs_page' ) );
		add_submenu_page( 'pgd-zalo-oa', 'Thống kê tương tác', 'Thống kê tương tác', 'edit_others_posts', 'pgd-zalo-stats', array( $this, 'render_stats_page' ) );
		add_submenu_page( 'pgd-zalo-oa', 'Đối tượng nhận', 'Đối tượng nhận', 'edit_others_posts', 'pgd-zalo-recipients', array( $this, 'render_recipients_page' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'pgd-zalo' ) ) {
			return;
		}
		$css_ver = @filemtime( PGD_ZALO_DIR . 'assets/css/admin-zalo.css' ) ?: PGD_ZALO_VERSION;
		$js_ver  = @filemtime( PGD_ZALO_DIR . 'assets/js/admin-zalo.js' ) ?: PGD_ZALO_VERSION;
		wp_enqueue_style( 'pgd-zalo-admin', PGD_ZALO_URL . 'assets/css/admin-zalo.css', array(), $css_ver );
		wp_enqueue_script( 'pgd-zalo-admin', PGD_ZALO_URL . 'assets/js/admin-zalo.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'pgd-zalo-admin',
			'pgdZaloConfig',
			array(
				'restBase'    => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'callbackUrl' => esc_url_raw( rest_url( PGD_REST_NAMESPACE . '/zalo/oauth-callback' ) ),
				'webhookUrl'  => esc_url_raw( rest_url( PGD_REST_NAMESPACE . '/zalo/webhook' ) ),
			)
		);
	}

	private function render_shell_start( $page_id, $title ) {
		$settings     = PGD_Zalo_Client::get_settings();
		$is_connected = 'connected' === ( $settings['last_connection_status'] ?? '' ) && ! empty( $settings['access_token'] );
		?>
		<div class="wrap pgd-zalo-wrap" id="<?php echo esc_attr( $page_id ); ?>">
			<h1 class="wp-heading-inline"><?php echo esc_html( $title ); ?></h1>
			<span class="pgd-zalo-badge <?php echo $is_connected ? 'is-success' : 'is-warning'; ?>" style="margin-left:8px;vertical-align:middle;">
				<?php echo $is_connected ? 'Đã kết nối: ' . esc_html( $settings['oa_name'] ?: 'Zalo OA' ) : 'Chưa kết nối OA'; ?>
			</span>
			<hr class="wp-header-end">
			<div id="pgd-zalo-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
		<?php
	}

	private function render_shell_end() {
		echo '</div>';
	}

	public function render_stats_page() {
		$this->render_shell_start( 'pgd-zalo-stats-root', 'Thống kê tương tác Zalo OA' );
		?>
		<div class="pgd-zalo-kpis" id="pgd-zalo-kpis"></div>
		<div class="pgd-zalo-grid-2">
			<div>
				<h2>Thống kê theo nhóm thông báo</h2>
				<table class="wp-list-table widefat fixed striped table-view-list">
					<thead>
						<tr>
							<th>Nhóm thông báo</th>
							<th style="width:110px;">Thành công</th>
							<th style="width:110px;">Thất bại</th>
							<th style="width:90px;">Tỷ lệ</th>
						</tr>
					</thead>
					<tbody id="pgd-zalo-cat-tbody"></tbody>
				</table>
			</div>
			<div>
				<h2>Lưu lượng gửi 7 ngày gần nhất</h2>
				<table class="wp-list-table widefat fixed striped table-view-list">
					<thead>
						<tr>
							<th>Ngày</th>
							<th style="width:110px;">Thành công</th>
							<th style="width:110px;">Thất bại</th>
						</tr>
					</thead>
					<tbody id="pgd-zalo-daily-tbody"></tbody>
				</table>
			</div>
		</div>
		<?php
		$this->render_shell_end();
	}

	public function render_send_page() {
		$this->render_shell_start( 'pgd-zalo-send-root', 'Gửi thông báo Zalo OA' );
		?>
		<div class="pgd-zalo-grid-2" style="margin-top:14px;">
			<div class="pgd-zalo-card">
				<h2>Soạn thông báo gửi đi</h2>
				<table class="form-table">
					<tr>
						<th><label for="send-category">Nhóm thông báo</label></th>
						<td>
							<select id="send-category">
								<option value="admin">Hành chính</option>
								<option value="event">Sự kiện</option>
								<option value="warning">Cảnh báo</option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="send-channel">Hình thức gửi</label></th>
						<td>
							<select id="send-channel">
								<option value="oa_cs">Gửi trực tiếp qua Zalo OA (người đã Quan tâm &amp; có tương tác)</option>
								<option value="oa_broadcast">Gửi bản tin hàng loạt qua Zalo OA (người đã Quan tâm)</option>
								<option value="zns">Gửi qua số điện thoại ZNS (không cần Quan tâm OA)</option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="send-template">Chọn mẫu thông báo</label></th>
						<td><select id="send-template"><option value="0">-- Tự soạn nội dung --</option></select></td>
					</tr>
					<tr>
						<th><label for="send-group">Nhóm đối tượng nhận</label></th>
						<td><select id="send-group"><option value="0">Tất cả đối tượng hợp lệ theo kênh</option><option value="single">Gửi riêng từng người</option></select></td>
					</tr>
					<tr id="send-single-row" style="display:none;">
						<th><label for="rcp-picker-trigger">Gửi riêng 1 người</label></th>
						<td>
							<input type="hidden" id="send-recipient" value="0" />
							<div class="pgd-zalo-rcp-picker" id="pgd-send-rcp-picker">
								<button type="button" id="rcp-picker-trigger" class="pgd-rcp-trigger">
									<span id="rcp-picker-label">-- Chọn người nhận --</span>
									<span class="dashicons dashicons-arrow-down-alt2"></span>
								</button>
								<div id="rcp-picker-panel" class="pgd-rcp-panel" style="display:none;">
									<div class="pgd-rcp-search-wrap">
										<input type="search" id="rcp-picker-search" placeholder="Tìm tên, SĐT, Zalo UID..." autocomplete="off" />
									</div>
									<div id="rcp-picker-list" class="pgd-rcp-list"></div>
								</div>
							</div>
						</td>
					</tr>
					<tr>
						<th><label for="send-content">Nội dung tin nhắn</label></th>
						<td>
							<div class="pgd-zalo-editor-wrap" data-target="send-content">
								<div class="pgd-zalo-var-bar">
									<span>Chèn nhanh:</span>
									<button type="button" class="pgd-var-chip" data-var="[Tên người nhận]">+ Tên người nhận</button>
								</div>
								<?php
								wp_editor(
									'',
									'send-content',
									array(
										'textarea_name' => 'send-content',
										'media_buttons' => false,
										'quicktags'     => false,
										'textarea_rows' => 12,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,bullist,numlist,link,unlink,removeformat,undo,redo',
											'toolbar2' => '',
										),
									)
								);
								?>
							</div>
						</td>
					</tr>
				</table>
				<p><button type="button" id="pgd-zalo-send-btn" class="button button-primary button-large">Gửi thông báo ngay</button></p>
			</div>
			<div class="pgd-zalo-card">
				<h2>Xem trước &amp; Kết quả gửi</h2>
				<div class="pgd-zalo-preview-box">
					<div class="pgd-zalo-preview-oa">UBND Xã Phú Giáo • Zalo OA</div>
					<div id="pgd-zalo-preview-text" class="pgd-zalo-preview-msg">Nhập nội dung hoặc chọn mẫu để xem trước...</div>
				</div>
				<div id="pgd-zalo-send-result" class="pgd-zalo-result-box" style="display:none;"></div>
			</div>
		</div>
		<?php
		$this->render_shell_end();
	}

	public function render_feedback_page() {
		$this->render_shell_start( 'pgd-zalo-feedback-root', 'Thông báo phản ánh qua Zalo' );
		?>
		<div class="pgd-zalo-card" style="margin-top:14px;">
			<h2>Cấu hình tự động gửi khi xử lý phản ánh</h2>
			<div style="display:flex;flex-direction:column;gap:10px;">
				<label><input type="checkbox" id="fb-auto-received" /> Tự động gửi Zalo khi phản ánh chuyển sang <strong>Đã tiếp nhận / Đã duyệt</strong></label>
				<label><input type="checkbox" id="fb-auto-resolved" /> Tự động gửi Zalo khi phản ánh có <strong>Kết quả giải quyết / Từ chối</strong></label>
			</div>
			<p style="margin:12px 0 0;"><button type="button" id="pgd-zalo-save-fb-cfg" class="button button-primary">Lưu cấu hình tự động</button></p>
		</div>

		<div class="pgd-zalo-filters">
			<strong style="margin-right:auto;">Danh sách phản ánh (Gửi thông báo thủ công)</strong>
			<input type="search" id="pgd-zalo-fb-search" placeholder="Tìm mã PA, tiêu đề, người gửi, SĐT..." style="min-width:280px;" />
		</div>
		<table class="wp-list-table widefat fixed striped table-view-list">
			<thead>
				<tr>
					<th style="width:5%;text-align:center;">STT</th>
					<th style="width:15%;">Mã hồ sơ</th>
					<th>Tiêu đề phản ánh</th>
					<th style="width:20%;">Người gửi &amp; SĐT</th>
					<th style="width:15%;">Trạng thái</th>
				</tr>
			</thead>
			<tbody id="pgd-zalo-fb-tbody"><tr><td colspan="5">Đang tải dữ liệu...</td></tr></tbody>
		</table>
		<div id="pgd-zalo-fb-pager" class="tablenav bottom" style="display:none;">
			<div class="tablenav-pages"></div>
			<br class="clear">
		</div>
		<?php
		$this->render_shell_end();
	}

	public function render_templates_page() {
		?>
		<div class="wrap pgd-zalo-wrap" id="pgd-zalo-templates-root">
			<h1 class="wp-heading-inline">Mẫu thông báo Zalo OA</h1>
			<button type="button" id="tpl-add-open-btn" class="page-title-action">Thêm mẫu mới</button>
			<hr class="wp-header-end">
			<div id="pgd-zalo-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="pgd-zalo-filters">
				<select id="tpl-filter-cat">
					<option value="all">Tất cả nhóm</option>
					<option value="admin">Hành chính</option>
					<option value="event">Sự kiện</option>
					<option value="warning">Cảnh báo</option>
					<option value="feedback">Phản ánh</option>
				</select>
				<input type="search" id="tpl-filter-search" placeholder="Tìm tên hoặc mã mẫu..." style="min-width:260px;" />
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th style="width:5%;text-align:center;">STT</th>
						<th style="width:13%;">Mã mẫu</th>
						<th>Tên mẫu &amp; Nội dung</th>
						<th style="width:13%;">Nhóm</th>
						<th style="width:17%;">Kênh</th>
						<th style="width:12%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-zalo-tpl-tbody"><tr><td colspan="6">Đang tải...</td></tr></tbody>
			</table>

			<div id="pgd-zalo-tpl-modal" class="pgd-zalo-modal" style="display:none;">
				<div class="pgd-zalo-modal-box">
					<div class="pgd-zalo-modal-head">
						<h2 id="tpl-form-title">Thêm mẫu thông báo</h2>
						<button type="button" class="pgd-zalo-modal-close">&times;</button>
					</div>
					<div class="pgd-zalo-modal-body">
						<input type="hidden" id="tpl-id" value="0" />
						<div class="pgd-zalo-form-grid">
							<p><label for="tpl-code">Mã mẫu</label><input type="text" id="tpl-code" class="widefat" placeholder="Mã mẫu thông báo" /></p>
							<p><label for="tpl-name">Tên mẫu *</label><input type="text" id="tpl-name" class="widefat" placeholder="Tên mẫu thông báo" /></p>
							<p>
								<label for="tpl-category">Nhóm thông báo</label>
								<select id="tpl-category" class="widefat">
									<option value="admin">Hành chính</option>
									<option value="event">Sự kiện</option>
									<option value="warning">Cảnh báo</option>
									<option value="feedback">Phản ánh</option>
								</select>
							</p>
							<p>
								<label for="tpl-channel">Hình thức gửi</label>
								<select id="tpl-channel" class="widefat">
									<option value="oa_cs">Gửi trực tiếp qua Zalo OA</option>
									<option value="oa_broadcast">Gửi hàng loạt qua Zalo OA</option>
									<option value="zns">Gửi qua số điện thoại ZNS</option>
								</select>
							</p>
							<p><label for="tpl-zalo-id">Mã mẫu ZNS</label><input type="text" id="tpl-zalo-id" class="widefat" placeholder="VD: 285123" /></p>
							<p>
								<label for="tpl-status">Trạng thái</label>
								<select id="tpl-status" class="widefat">
									<option value="active">Đang dùng</option>
									<option value="draft">Nháp</option>
									<option value="inactive">Tạm tắt</option>
								</select>
							</p>
						</div>
						<p>
							<label for="tpl-content">Nội dung mẫu *</label>
							<div class="pgd-zalo-editor-wrap" data-target="tpl-content">
								<div class="pgd-zalo-var-bar">
									<span>Chèn nhanh:</span>
									<button type="button" class="pgd-var-chip" data-var="[Tên người nhận]">+ Tên người nhận</button>
									<button type="button" class="pgd-var-chip" data-var="[Tiêu đề]">+ Tiêu đề</button>
									<button type="button" class="pgd-var-chip" data-var="[Mã hồ sơ]">+ Mã hồ sơ</button>
									<button type="button" class="pgd-var-chip" data-var="[Trạng thái]">+ Trạng thái</button>
									<button type="button" class="pgd-var-chip" data-var="[Kết quả]">+ Kết quả</button>
									<button type="button" class="pgd-var-chip" data-var="[Link tra cứu]">+ Link tra cứu</button>
								</div>
								<?php
								wp_editor(
									'',
									'tpl-content',
									array(
										'textarea_name' => 'tpl-content',
										'media_buttons' => false,
										'quicktags'     => false,
										'textarea_rows' => 8,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,bullist,numlist,link,unlink,removeformat,undo,redo',
											'toolbar2' => '',
										),
									)
								);
								?>
							</div>
						</p>
					</div>
					<div class="pgd-zalo-modal-foot">
						<button type="button" class="button pgd-zalo-modal-close">Hủy</button>
						<button type="button" id="tpl-save-btn" class="button button-primary">Lưu mẫu</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_recipients_page() {
		?>
		<div class="wrap pgd-zalo-wrap" id="pgd-zalo-recipients-root">
			<h1 class="wp-heading-inline">Đối tượng nhận Zalo OA</h1>
			<button type="button" id="rcp-add-open-btn" class="page-title-action">Thêm người nhận</button>
			<button type="button" id="grp-open-btn" class="page-title-action">Quản lý nhóm</button>
			<hr class="wp-header-end">
			<div id="pgd-zalo-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="pgd-zalo-filters">
				<button type="button" id="rcp-sync-btn" class="button button-primary">Đồng bộ Follower OA &amp; SĐT Phản ánh</button>
				<select id="rcp-filter-group"><option value="all">Tất cả nhóm</option></select>
				<select id="rcp-filter-channel">
					<option value="all">Tất cả kênh hợp lệ</option>
					<option value="oa_cs">Hợp lệ OA (Đã Follow)</option>
					<option value="zns">Hợp lệ ZNS (Có SĐT)</option>
				</select>
				<input type="search" id="rcp-filter-search" placeholder="Tìm tên, SĐT, Zalo UID, ấp..." style="flex:1;min-width:220px;" />
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th style="width:5%;text-align:center;">STT</th>
						<th>Người nhận</th>
						<th style="width:20%;">SĐT / Zalo UID</th>
						<th style="width:18%;">Nhóm</th>
						<th style="width:14%;">Điều kiện</th>
						<th style="width:12%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-zalo-rcp-tbody"><tr><td colspan="6">Đang tải...</td></tr></tbody>
			</table>
			<div id="pgd-zalo-rcp-pager" class="tablenav bottom" style="display:none;">
				<div class="tablenav-pages"></div>
				<br class="clear">
			</div>

			<div id="pgd-zalo-rcp-modal" class="pgd-zalo-modal" style="display:none;">
				<div class="pgd-zalo-modal-box">
					<div class="pgd-zalo-modal-head">
						<h2 id="rcp-form-title">Thêm người nhận</h2>
						<button type="button" class="pgd-zalo-modal-close">&times;</button>
					</div>
					<div class="pgd-zalo-modal-body">
						<input type="hidden" id="rcp-id" value="0" />
						<div class="pgd-zalo-form-grid">
							<p><label for="rcp-name">Họ tên *</label><input type="text" id="rcp-name" class="widefat" /></p>
							<p><label for="rcp-phone">Số điện thoại</label><input type="text" id="rcp-phone" class="widefat" placeholder="09xxxxxxxx" /></p>
							<p><label for="rcp-uid">Zalo User ID</label><input type="text" id="rcp-uid" class="widefat" placeholder="UID từ Zalo OA" /></p>
							<p><label for="rcp-group">Nhóm đối tượng</label><select id="rcp-group" class="widefat"></select></p>
						</div>
						<p><label for="rcp-area">Địa bàn / Ấp</label><input type="text" id="rcp-area" class="widefat" placeholder="Ấp 1" /></p>
						<p>
							<label><input type="checkbox" id="rcp-follower" /> Đã Quan tâm OA</label>&nbsp;&nbsp;&nbsp;
							<label><input type="checkbox" id="rcp-zns" checked /> Đồng ý nhận ZNS</label>
						</p>
					</div>
					<div class="pgd-zalo-modal-foot">
						<button type="button" class="button pgd-zalo-modal-close">Hủy</button>
						<button type="button" id="rcp-save-btn" class="button button-primary">Lưu người nhận</button>
					</div>
				</div>
			</div>

			<div id="pgd-zalo-grp-modal" class="pgd-zalo-modal" style="display:none;">
				<div class="pgd-zalo-modal-box">
					<div class="pgd-zalo-modal-head">
						<h2>Nhóm đối tượng nhận</h2>
						<button type="button" class="pgd-zalo-modal-close">&times;</button>
					</div>
					<div class="pgd-zalo-modal-body">
						<div style="display:flex;gap:8px;margin-bottom:12px;">
							<input type="text" id="grp-name" class="regular-text" placeholder="Tên nhóm mới..." style="flex:1;" />
							<button type="button" id="grp-add-btn" class="button button-primary">Thêm nhóm</button>
						</div>
						<table class="wp-list-table widefat fixed striped table-view-list">
							<thead><tr><th>Tên nhóm</th><th style="width:90px;">Số người</th></tr></thead>
							<tbody id="pgd-zalo-grp-tbody"></tbody>
						</table>
					</div>
					<div class="pgd-zalo-modal-foot">
						<button type="button" class="button pgd-zalo-modal-close">Đóng</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_logs_page() {
		$this->render_shell_start( 'pgd-zalo-logs-root', 'Lịch sử gửi Zalo OA' );
		?>
		<div class="pgd-zalo-filters">
			<select id="log-filter-cat">
				<option value="all">Tất cả nhóm</option>
				<option value="admin">Hành chính</option>
				<option value="event">Sự kiện</option>
				<option value="warning">Cảnh báo</option>
				<option value="feedback">Phản ánh</option>
			</select>
			<select id="log-filter-status">
				<option value="all">Tất cả trạng thái</option>
				<option value="sent">Thành công</option>
				<option value="failed">Thất bại</option>
			</select>
			<select id="log-filter-channel">
				<option value="all">Tất cả kênh</option>
				<option value="oa_cs">Zalo OA (Tin tư vấn)</option>
				<option value="oa_broadcast">Zalo OA (Broadcast)</option>
				<option value="zns">Zalo ZNS</option>
			</select>
			<input type="search" id="log-filter-search" placeholder="Tìm tiêu đề, người nhận, SĐT, mã PA, lỗi..." style="flex:1;min-width:260px;" />
		</div>
		<table class="wp-list-table widefat fixed striped table-view-list">
			<thead>
				<tr>
					<th style="width:5%;text-align:center;">STT</th>
					<th style="width:13%;">Thời gian</th>
					<th>Chiến dịch / Nội dung</th>
					<th style="width:16%;">Người nhận</th>
					<th style="width:14%;">Kênh &amp; Nhóm</th>
					<th style="width:11%;">Trạng thái</th>
					<th style="width:19%;">Kết quả / Lỗi</th>
				</tr>
			</thead>
			<tbody id="pgd-zalo-log-tbody"><tr><td colspan="7">Đang tải...</td></tr></tbody>
		</table>
		<div id="pgd-zalo-log-pager" class="tablenav bottom" style="display:none;">
			<div class="tablenav-pages"></div>
			<br class="clear">
		</div>
		<?php
		$this->render_shell_end();
	}

	public function render_settings_page() {
		$this->render_shell_start( 'pgd-zalo-settings-root', 'Kết nối Zalo Official Account' );
		$callback = rest_url( PGD_REST_NAMESPACE . '/zalo/oauth-callback' );
		$webhook  = rest_url( PGD_REST_NAMESPACE . '/zalo/webhook' );
		?>
		<div class="pgd-zalo-grid-2" style="margin-top:14px;">
			<div class="pgd-zalo-card">
				<h2>Thông số kết nối Zalo OA &amp; App</h2>
				<table class="form-table">
					<tr><th><label for="cfg-oa-id">Zalo OA ID</label></th><td><input type="text" id="cfg-oa-id" class="regular-text" placeholder="3486916052383479726" /></td></tr>
					<tr><th><label for="cfg-oa-name">Tên OA hiển thị</label></th><td><input type="text" id="cfg-oa-name" class="regular-text" placeholder="Ủy ban nhân dân xã Phú Giáo" /></td></tr>
					<tr><th><label for="cfg-app-id">Zalo App ID</label></th><td><input type="text" id="cfg-app-id" class="regular-text" placeholder="4270310599160019901" /></td></tr>
					<tr><th><label for="cfg-app-secret">App Secret Key</label></th><td><div style="position:relative;max-width:420px;"><input type="password" id="cfg-app-secret" class="regular-text" style="width:100%;padding-right:34px;box-sizing:border-box;" autocomplete="new-password" /><button type="button" class="pgd-zalo-toggle-secret" data-target="#cfg-app-secret" aria-label="Hiện/ẩn App Secret Key" title="Hiện/ẩn" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);background:transparent;border:0;padding:0;width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center;color:#646970;cursor:pointer;"><span class="dashicons dashicons-visibility" style="font-size:17px;width:17px;height:17px;"></span></button></div></td></tr>
					<tr><th><label for="cfg-oa-secret">OA Secret Key (Webhook)</label></th><td><div style="position:relative;max-width:420px;"><input type="password" id="cfg-oa-secret" class="regular-text" style="width:100%;padding-right:34px;box-sizing:border-box;" autocomplete="new-password" /><button type="button" class="pgd-zalo-toggle-secret" data-target="#cfg-oa-secret" aria-label="Hiện/ẩn OA Secret Key" title="Hiện/ẩn" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);background:transparent;border:0;padding:0;width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center;color:#646970;cursor:pointer;"><span class="dashicons dashicons-visibility" style="font-size:17px;width:17px;height:17px;"></span></button></div></td></tr>
					<tr><th><label for="cfg-access-token">Access Token</label></th><td><div style="position:relative;max-width:420px;"><input type="password" id="cfg-access-token" class="regular-text" style="width:100%;padding-right:34px;box-sizing:border-box;" autocomplete="new-password" /><button type="button" class="pgd-zalo-toggle-secret" data-target="#cfg-access-token" aria-label="Hiện/ẩn Access Token" title="Hiện/ẩn" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);background:transparent;border:0;padding:0;width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center;color:#646970;cursor:pointer;"><span class="dashicons dashicons-visibility" style="font-size:17px;width:17px;height:17px;"></span></button></div></td></tr>
					<tr><th><label for="cfg-refresh-token">Refresh Token</label></th><td><div style="position:relative;max-width:420px;"><input type="password" id="cfg-refresh-token" class="regular-text" style="width:100%;padding-right:34px;box-sizing:border-box;" autocomplete="new-password" /><button type="button" class="pgd-zalo-toggle-secret" data-target="#cfg-refresh-token" aria-label="Hiện/ẩn Refresh Token" title="Hiện/ẩn" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);background:transparent;border:0;padding:0;width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center;color:#646970;cursor:pointer;"><span class="dashicons dashicons-visibility" style="font-size:17px;width:17px;height:17px;"></span></button></div></td></tr>
				</table>
				<p class="pgd-zalo-btn-row">
					<button type="button" id="cfg-save-btn" class="button button-primary">Lưu cấu hình</button>
					<button type="button" id="cfg-test-btn" class="button">Kiểm tra kết nối</button>
					<button type="button" id="cfg-refresh-btn" class="button">Làm mới Token</button>
				</p>
			</div>

			<div class="pgd-zalo-card">
				<h2>Trạng thái &amp; Đường dẫn cấu hình</h2>
				<div id="cfg-status-box" class="pgd-zalo-status-box">Đang tải trạng thái...</div>
				<p style="margin-top:14px;"><strong>Đường dẫn nhận sự kiện tự động (Webhook):</strong><br/><code><?php echo esc_html( $webhook ); ?></code></p>
				<ol class="pgd-zalo-guide">
					<li>Liên kết ứng dụng với Zalo OA của xã trên trang quản trị Zalo Developers.</li>
					<li>Khai báo đường dẫn nhận sự kiện ở trên (khi chạy trên tên miền HTTPS công khai) để tự động cập nhật người quan tâm.</li>
					<li>Điền đầy đủ <strong>Zalo OA ID</strong>, <strong>Zalo App ID</strong>, <strong>App Secret Key</strong>, <strong>Access Token</strong>, <strong>Refresh Token</strong> rồi bấm <strong>Lưu cấu hình</strong> và <strong>Kiểm tra kết nối</strong>.</li>
				</ol>
			</div>
		</div>
		<?php
		$this->render_shell_end();
	}
}
