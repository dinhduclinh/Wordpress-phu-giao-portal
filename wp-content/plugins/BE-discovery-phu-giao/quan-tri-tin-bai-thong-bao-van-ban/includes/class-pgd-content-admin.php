<?php
/**
 * Admin UI for Group 4: Quản trị tin bài, thông báo, văn bản.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Content_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menu() {
		$cap = 'manage_options';
		add_menu_page(
			'Quản trị tin bài & văn bản',
			'Quản trị tin bài & văn bản',
			$cap,
			'pgd-articles',
			array( $this, 'render_articles_page' ),
			'dashicons-media-document',
			33
		);
		add_submenu_page( 'pgd-articles', 'Biên tập tin bài & văn bản', 'Biên tập tin bài', $cap, 'pgd-articles', array( $this, 'render_articles_page' ) );
		add_submenu_page( 'pgd-articles', 'Quản lý thông báo', 'Quản lý thông báo', $cap, 'pgd-notices', array( $this, 'render_notices_page' ) );
		add_submenu_page( 'pgd-articles', 'Quy trình kiểm duyệt', 'Quy trình kiểm duyệt', $cap, 'pgd-article-workflow', array( $this, 'render_workflow_page' ) );
		add_submenu_page( 'pgd-articles', 'Lập lịch xuất bản', 'Lập lịch xuất bản', $cap, 'pgd-article-schedule', array( $this, 'render_schedule_page' ) );
		add_submenu_page( 'pgd-articles', 'Lịch sử chỉnh sửa', 'Lịch sử chỉnh sửa', $cap, 'pgd-article-revisions', array( $this, 'render_revisions_page' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'pgd-article' ) && false === strpos( $hook, 'pgd-notice' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/css/admin-content.css', array(), PGD_CONTENT_VERSION );
		wp_enqueue_script( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/js/admin-content.js', array( 'jquery' ), PGD_CONTENT_VERSION, true );
		wp_localize_script(
			'pgd-content-admin',
			'pgdContentConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/* ── UC 1: Biên tập tin bài & văn bản ── */
	public function render_articles_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Biên tập tin bài &amp; văn bản</h1>
			<a href="#" class="page-title-action" id="pgd-add-art-btn">Soạn tin bài / văn bản mới</a>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-art-filter current" data-type="all">Tất cả</a> |</li>
				<li><a href="#" class="pgd-art-filter" data-type="article">Tin bài</a> |</li>
				<li><a href="#" class="pgd-art-filter" data-type="document">Văn bản</a></li>
			</ul>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column column-primary">Tiêu đề</th>
						<th class="manage-column" style="width:180px;">Chuyên mục / Loại</th>
						<th class="manage-column" style="width:150px;">Tác giả</th>
						<th class="manage-column" style="width:120px;">Trạng thái</th>
						<th class="manage-column" style="width:110px;">Phiên bản</th>
					</tr>
				</thead>
				<tbody id="pgd-articles-tbody"></tbody>
			</table>

			<div id="pgd-article-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog pgd-modal-wide">
					<div class="pgd-modal-header">
						<h2 id="pgd-art-modal-title">Biên tập tin bài</h2>
						<button type="button" class="pgd-modal-close pgd-art-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-article-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-ar-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-ar-title">Tiêu đề *</label></th><td><input type="text" id="pgd-ar-title" class="regular-text" style="width:100%;" required /></td></tr>
								<tr>
									<th><label for="pgd-ar-type">Loại / Chuyên mục</label></th>
									<td>
										<div class="pgd-flex-row">
											<select id="pgd-ar-type">
												<option value="article">Tin bài</option>
												<option value="document">Văn bản</option>
											</select>
											<select id="pgd-ar-category">
												<option value="digital">Chuyển đổi số &amp; Tuyến đường 4.0</option>
												<option value="agriculture">Nông nghiệp CNC &amp; OCOP</option>
												<option value="rural">Nông thôn mới &amp; Đời sống</option>
												<option value="culture">Văn hóa &amp; Du lịch sinh thái</option>
												<option value="admin">Văn bản / Hành chính</option>
											</select>
											<input type="text" id="pgd-ar-docnum" placeholder="Số hiệu văn bản (nếu có)" style="width:190px;" />
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-ar-author">Tác giả / Trạng thái</label></th>
									<td>
										<div class="pgd-flex-row">
											<input type="text" id="pgd-ar-author" value="Cổng Thông Tin Điện Tử Xã Phú Giáo" style="width:260px;" />
											<select id="pgd-ar-status">
												<option value="draft">Soạn thảo (Bản nháp)</option>
												<option value="pending">Gửi duyệt</option>
												<option value="approved">Đã phê duyệt</option>
												<option value="published">Xuất bản ngay</option>
											</select>
											<label><input type="checkbox" id="pgd-ar-featured" /> Tin nổi bật</label>
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-ar-image">Ảnh đại diện</label></th>
									<td><input type="text" id="pgd-ar-image" class="regular-text" /> <button type="button" class="button" id="pgd-ar-upload">Chọn ảnh</button></td>
								</tr>
								<tr><th><label for="pgd-ar-summary">Tóm tắt</label></th><td><textarea id="pgd-ar-summary" class="large-text" rows="2"></textarea></td></tr>
								<tr>
									<th><label for="pgd-ar-content">Nội dung chi tiết (HTML)</label></th>
									<td>
										<div style="margin-bottom:6px;display:flex;gap:6px;flex-wrap:wrap;">
											<button type="button" class="button button-small pgd-fmt-btn" data-tag="h2">H2</button>
											<button type="button" class="button button-small pgd-fmt-btn" data-tag="b">In đậm</button>
											<button type="button" class="button button-small pgd-fmt-btn" data-tag="i">In nghiêng</button>
											<button type="button" class="button button-small pgd-fmt-btn" data-tag="p">Đoạn văn</button>
											<button type="button" class="button button-small" id="pgd-ar-insert-media">Chèn ảnh / video vào bài</button>
										</div>
										<textarea id="pgd-ar-content" class="large-text code" rows="7"></textarea>
									</td>
								</tr>
								<tr>
									<th>Đính kèm đa phương tiện</th>
									<td>
										<div id="pgd-ar-attachments"></div>
										<button type="button" class="button button-small" id="pgd-ar-add-att">+ Chọn tệp đính kèm (PDF, Word, Ảnh, Video)</button>
									</td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-art-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu tin bài</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/* ── UC 2: Quản lý thông báo ── */
	public function render_notices_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý thông báo</h1>
			<a href="#" class="page-title-action" id="pgd-add-notice-btn">Tạo thông báo mới</a>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column column-primary">Tiêu đề thông báo</th>
						<th class="manage-column" style="width:140px;">Mức độ</th>
						<th class="manage-column" style="width:130px;">Số hiệu</th>
						<th class="manage-column" style="width:160px;">Đơn vị ban hành</th>
						<th class="manage-column" style="width:120px;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-notices-tbody"></tbody>
			</table>

			<div id="pgd-notice-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-nt-modal-title">Thông báo hành chính / Tin khẩn</h2>
						<button type="button" class="pgd-modal-close pgd-nt-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-notice-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-nt-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-nt-title">Tiêu đề *</label></th><td><input type="text" id="pgd-nt-title" class="regular-text" style="width:100%;" required /></td></tr>
								<tr>
									<th><label for="pgd-nt-priority">Mức độ / Số hiệu</label></th>
									<td>
										<div class="pgd-flex-row">
											<select id="pgd-nt-priority">
												<option value="normal">Thông báo hành chính</option>
												<option value="urgent">Tin khẩn</option>
											</select>
											<input type="text" id="pgd-nt-docnum" placeholder="Số hiệu (VD: 124/TB-UBND)" />
											<select id="pgd-nt-status">
												<option value="draft">Soạn thảo</option>
												<option value="pending">Gửi duyệt</option>
												<option value="published">Xuất bản ngay</option>
											</select>
										</div>
									</td>
								</tr>
								<tr><th><label for="pgd-nt-author">Đơn vị ban hành</label></th><td><input type="text" id="pgd-nt-author" class="regular-text" value="Văn phòng UBND Xã Phú Giáo" /></td></tr>
								<tr><th><label for="pgd-nt-summary">Nội dung tóm tắt</label></th><td><textarea id="pgd-nt-summary" class="large-text" rows="2"></textarea></td></tr>
								<tr><th><label for="pgd-nt-content">Nội dung chi tiết</label></th><td><textarea id="pgd-nt-content" class="large-text" rows="5"></textarea></td></tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-nt-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu thông báo</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/* ── UC 3: Quy trình kiểm duyệt ── */
	public function render_workflow_page() {
		?>
		<div class="wrap">
			<h1>Quy trình kiểm duyệt (Soạn thảo &rarr; Gửi duyệt &rarr; Phê duyệt &rarr; Xuất bản)</h1>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-wf-filter current" data-status="all">Tất cả</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="draft">Soạn thảo</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="pending">Chờ duyệt</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="approved">Đã phê duyệt</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="published">Đã xuất bản</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="rejected">Từ chối</a></li>
			</ul>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column column-primary">Tiêu đề</th>
						<th class="manage-column" style="width:120px;">Loại</th>
						<th class="manage-column" style="width:130px;">Trạng thái</th>
						<th class="manage-column" style="width:260px;">Chuyển bước quy trình</th>
					</tr>
				</thead>
				<tbody id="pgd-wf-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	/* ── UC 4: Lập lịch xuất bản ── */
	public function render_schedule_page() {
		?>
		<div class="wrap">
			<h1>Lập lịch xuất bản (Hẹn ngày đăng &amp; ngày ngừng hiển thị)</h1>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column column-primary">Tin bài / Thông báo</th>
						<th class="manage-column" style="width:120px;">Trạng thái</th>
						<th class="manage-column" style="width:210px;">Ngày giờ đăng</th>
						<th class="manage-column" style="width:210px;">Ngày giờ ngừng hiển thị</th>
						<th class="manage-column" style="width:120px;">Thao tác</th>
					</tr>
				</thead>
				<tbody id="pgd-sched-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	/* ── UC 5: Lịch sử chỉnh sửa ── */
	public function render_revisions_page() {
		?>
		<div class="wrap">
			<h1>Lịch sử chỉnh sửa &amp; Phiên bản</h1>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:80px;">Phiên bản</th>
						<th class="manage-column column-primary">Tiêu đề tại thời điểm lưu</th>
						<th class="manage-column" style="width:200px;">Hành động</th>
						<th class="manage-column" style="width:140px;">Người thực hiện</th>
						<th class="manage-column" style="width:160px;">Thời gian</th>
						<th class="manage-column" style="width:170px;">Thao tác</th>
					</tr>
				</thead>
				<tbody id="pgd-rev-tbody"></tbody>
			</table>

			<div id="pgd-rev-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-rv-modal-title">Chi tiết phiên bản</h2>
						<button type="button" class="pgd-modal-close pgd-rv-close" aria-label="Đóng">&times;</button>
					</div>
					<div class="pgd-modal-body">
						<p><strong>Tiêu đề:</strong> <span id="pgd-rv-title"></span></p>
						<p><strong>Tóm tắt:</strong> <span id="pgd-rv-summary"></span></p>
						<div style="border:1px solid #dcdcde;padding:12px;border-radius:4px;background:#f9f9f9;max-height:300px;overflow:auto;" id="pgd-rv-content"></div>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-rv-close">Đóng</button>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
