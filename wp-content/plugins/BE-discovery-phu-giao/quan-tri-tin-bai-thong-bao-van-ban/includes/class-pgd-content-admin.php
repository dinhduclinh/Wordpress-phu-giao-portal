<?php
/**
 * Admin UI for Group 4: Quản trị tin bài, thông báo, văn bản.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Content_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'mce_external_plugins', array( $this, 'register_tinymce_plugin' ) );
	}

	public function register_tinymce_plugin( $plugins ) {
		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( in_array( $page, array( 'pgd-articles', 'pgd-notices' ), true ) ) {
			$plugins['pgd_media'] = PGD_CONTENT_URL . 'assets/js/tinymce-pgd-media.js';
		}
		return $plugins;
	}

	public function register_menu() {
		$edit_cap    = 'edit_posts';
		$approve_cap = 'edit_others_posts';
		add_menu_page(
			'Quản trị tin bài & văn bản',
			'Quản trị tin bài & văn bản',
			$edit_cap,
			'pgd-articles',
			array( $this, 'render_articles_page' ),
			'dashicons-media-document',
			33
		);
		add_submenu_page( 'pgd-articles', 'Biên tập tin bài & văn bản', 'Biên tập tin bài', $edit_cap, 'pgd-articles', array( $this, 'render_articles_page' ) );
		add_submenu_page( 'pgd-articles', 'Quản lý thông báo', 'Quản lý thông báo', $edit_cap, 'pgd-notices', array( $this, 'render_notices_page' ) );
		add_submenu_page( 'pgd-articles', 'Quy trình kiểm duyệt', 'Quy trình kiểm duyệt', $edit_cap, 'pgd-article-workflow', array( $this, 'render_workflow_page' ) );
		add_submenu_page( 'pgd-articles', 'Lập lịch xuất bản', 'Lập lịch xuất bản', $approve_cap, 'pgd-article-schedule', array( $this, 'render_schedule_page' ) );
		add_submenu_page( 'pgd-articles', 'Lịch sử chỉnh sửa', 'Lịch sử chỉnh sửa', $approve_cap, 'pgd-article-revisions', array( $this, 'render_revisions_page' ) );
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'pgd-article' ) && false === strpos( $hook, 'pgd-notice' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_editor();
		wp_enqueue_style( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/css/admin-content.css', array(), PGD_CONTENT_VERSION );
		wp_enqueue_script( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/js/admin-content.js', array( 'jquery' ), PGD_CONTENT_VERSION, true );
		wp_localize_script(
			'pgd-content-admin',
			'pgdContentConfig',
			array(
				'restBase'   => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'      => wp_create_nonce( 'wp_rest' ),
				'canEdit'    => current_user_can( 'edit_posts' ),
				'canApprove' => current_user_can( 'edit_others_posts' ),
			)
		);
	}

	/* ── UC 1: Biên tập tin bài & văn bản ── */
	public function render_articles_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Biên tập tin tức &amp; sự kiện</h1>
			<a href="#" class="page-title-action" id="pgd-add-art-btn">Soạn tin tức / sự kiện mới</a>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-art-filter current" data-type="all">Tất cả</a> |</li>
				<li><a href="#" class="pgd-art-filter" data-type="article">Tin tức</a> |</li>
				<li><a href="#" class="pgd-art-filter" data-type="event">Sự kiện</a></li>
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
						<div class="pgd-meta-grid">
							<div class="pgd-meta-field pgd-meta-full">
								<label for="pgd-ar-title">Tiêu đề *</label>
								<input type="text" id="pgd-ar-title" required />
							</div>
							<div class="pgd-meta-field pgd-meta-full">
								<label for="pgd-ar-slug">Đường dẫn</label>
								<div class="pgd-flex-row">
									<span style="color:#646970;font-size:12px;">/tin-tuc/</span>
									<input type="text" id="pgd-ar-slug" placeholder="tu-dong-tao-tu-tieu-de" style="flex:1;" />
								</div>
							</div>
							<div class="pgd-meta-field">
								<label>Loại / Chuyên mục / Số hiệu</label>
								<div class="pgd-flex-row">
									<select id="pgd-ar-type" style="width:auto;">
										<option value="article">Tin tức</option>
										<option value="event">Sự kiện</option>
									</select>
									<select id="pgd-ar-category" style="flex:1;">
										<option value="digital">Chuyển đổi số &amp; Tuyến đường 4.0</option>
										<option value="agriculture">Nông nghiệp CNC &amp; OCOP</option>
										<option value="rural">Nông thôn mới &amp; Đời sống</option>
										<option value="culture">Văn hóa &amp; Du lịch sinh thái</option>
										<option value="admin">Văn bản / Hành chính</option>
									</select>
									<input type="text" id="pgd-ar-docnum" placeholder="Số hiệu VB" style="width:130px;" />
								</div>
							</div>
							<div class="pgd-meta-field">
								<label>Tác giả / Trạng thái</label>
								<div class="pgd-flex-row">
									<input type="text" id="pgd-ar-author" value="Cổng Thông Tin Điện Tử Xã Phú Giáo" style="flex:1;" />
									<select id="pgd-ar-status" style="width:auto;">
										<option value="draft">Soạn thảo</option>
										<option value="pending">Gửi duyệt</option>
										<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
											<option value="approved">Đã phê duyệt</option>
											<option value="published">Xuất bản ngay</option>
										<?php endif; ?>
									</select>
									<label style="display:inline-flex;align-items:center;gap:4px;margin:0;white-space:nowrap;"><input type="checkbox" id="pgd-ar-featured" /> Nổi bật</label>
								</div>
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-ar-image">Ảnh đại diện *</label>
								<div class="pgd-flex-row">
									<input type="text" id="pgd-ar-image" style="flex:1;" required placeholder="Chọn hoặc dán URL ảnh đại diện..." />
									<button type="button" class="button" id="pgd-ar-upload">Chọn ảnh</button>
								</div>
							</div>
							<div class="pgd-meta-field">
								<label for="pgd-ar-summary">Tóm tắt ngắn</label>
								<input type="text" id="pgd-ar-summary" placeholder="Tóm tắt nội dung hiển thị ở danh sách..." />
							</div>
							<div class="pgd-meta-field pgd-meta-full pgd-event-fields" style="display:none;background:#f6f7f7;padding:8px 10px;border:1px solid #dcdcde;border-radius:4px;">
								<label>Thông tin sự kiện (Ngày / Giờ / Địa điểm / Trạng thái)</label>
								<div class="pgd-flex-row">
									<input type="text" id="pgd-ar-ev-start" placeholder="Ngày bắt đầu (VD: 18/09/2026)" style="width:180px;" />
									<input type="text" id="pgd-ar-ev-end" placeholder="Ngày kết thúc (tùy chọn)" style="width:170px;" />
									<input type="text" id="pgd-ar-ev-time" placeholder="Giờ (VD: 07:30 - 21:30)" style="width:170px;" />
									<input type="text" id="pgd-ar-ev-loc" placeholder="Địa điểm tổ chức" style="flex:1;" />
									<select id="pgd-ar-ev-status" style="width:auto;">
										<option value="upcoming">Sắp diễn ra</option>
										<option value="ongoing">Đang diễn ra</option>
										<option value="ended">Đã diễn ra</option>
									</select>
								</div>
							</div>
						</div>
						<div class="pgd-editor-block">
							<label for="pgd-ar-content">Nội dung chi tiết bài đăng</label>
							<?php
							wp_editor(
								'',
								'pgd-ar-content',
								array(
									'textarea_name' => 'pgd-ar-content',
									'textarea_rows' => 22,
									'editor_height' => 440,
									'media_buttons' => false,
									'quicktags'     => false,
									'teeny'         => false,
									'tinymce'       => array(
										'wordpress_adv_hidden'         => false,
										'paste_webkit_styles'          => 'none',
										'paste_remove_styles_if_webkit' => true,
										'content_style'                => "body, p, li, td, th, div { font-family: 'Times New Roman', Times, serif; font-size: 16px; }",
										'toolbar1'             => 'formatselect,fontselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor',
										'toolbar2'             => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,styleselect,blockquote,link,unlink,pgd_media,hr,removeformat,undo,redo',
										'font_formats'         => 'Times New Roman=times new roman,times,serif;Arial=arial,helvetica,sans-serif;Tahoma=tahoma,arial,helvetica,sans-serif;Verdana=verdana,geneva,sans-serif;Georgia=georgia,palatino,serif;Roboto=Roboto,sans-serif;Inter=Inter,sans-serif;Courier New=courier new,courier,monospace;',
										'fontsize_formats'     => '11px 12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px 36px 48px',
										'style_formats'        => json_encode(
											array(
												array( 'title' => 'Thụt đầu dòng đoạn (2em)', 'selector' => 'p', 'styles' => array( 'text-indent' => '2em' ) ),
												array( 'title' => 'Bỏ thụt đầu dòng', 'selector' => 'p', 'styles' => array( 'text-indent' => '0' ) ),
												array( 'title' => 'Giãn dòng 1.5', 'selector' => 'p,li', 'styles' => array( 'line-height' => '1.5' ) ),
												array( 'title' => 'Giãn dòng 1.8', 'selector' => 'p,li', 'styles' => array( 'line-height' => '1.8' ) ),
											)
										),
									),
								)
							);
							?>
						</div>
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
				<div class="pgd-modal-dialog pgd-modal-wide">
					<div class="pgd-modal-header">
						<h2 id="pgd-nt-modal-title">Thông báo hành chính / Tin khẩn</h2>
						<button type="button" class="pgd-modal-close pgd-nt-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-notice-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-nt-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-nt-title">Tiêu đề *</label></th><td><input type="text" id="pgd-nt-title" class="regular-text" style="width:100%;" required /></td></tr>
								<tr><th><label for="pgd-nt-slug">Đường dẫn</label></th><td><input type="text" id="pgd-nt-slug" class="regular-text" style="width:100%;" placeholder="tu-dong-tao-tu-tieu-de" /></td></tr>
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
												<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
													<option value="approved">Đã phê duyệt</option>
													<option value="published">Xuất bản ngay</option>
												<?php endif; ?>
											</select>
										</div>
									</td>
								</tr>
								<tr><th><label for="pgd-nt-author">Đơn vị ban hành</label></th><td><input type="text" id="pgd-nt-author" class="regular-text" value="Văn phòng UBND Xã Phú Giáo" /></td></tr>
								<tr><th><label for="pgd-nt-summary">Nội dung tóm tắt</label></th><td><textarea id="pgd-nt-summary" class="large-text" rows="2"></textarea></td></tr>
							</tbody>
						</table>
						<div class="pgd-editor-block">
							<label for="pgd-nt-content">Nội dung chi tiết thông báo</label>
							<?php
							wp_editor(
								'',
								'pgd-nt-content',
								array(
									'textarea_name' => 'pgd-nt-content',
									'textarea_rows' => 12,
									'media_buttons' => false,
									'quicktags'     => false,
									'teeny'         => false,
									'tinymce'       => array(
										'wordpress_adv_hidden'         => false,
										'paste_webkit_styles'          => 'none',
										'paste_remove_styles_if_webkit' => true,
										'content_style'                => "body, p, li, td, th, div { font-family: 'Times New Roman', Times, serif; font-size: 16px; }",
										'toolbar1'             => 'formatselect,fontselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor',
										'toolbar2'         => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,styleselect,blockquote,link,unlink,pgd_media,hr,removeformat,undo,redo',
										'font_formats'     => 'Times New Roman=times new roman,times,serif;Arial=arial,helvetica,sans-serif;Tahoma=tahoma,arial,helvetica,sans-serif;Verdana=verdana,geneva,sans-serif;Georgia=georgia,palatino,serif;Roboto=Roboto,sans-serif;Inter=Inter,sans-serif;Courier New=courier new,courier,monospace;',
										'fontsize_formats' => '11px 12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px 36px 48px',
										'style_formats'    => json_encode(
											array(
												array( 'title' => 'Thụt đầu dòng đoạn (2em)', 'selector' => 'p', 'styles' => array( 'text-indent' => '2em' ) ),
												array( 'title' => 'Bỏ thụt đầu dòng', 'selector' => 'p', 'styles' => array( 'text-indent' => '0' ) ),
												array( 'title' => 'Giãn dòng 1.5', 'selector' => 'p,li', 'styles' => array( 'line-height' => '1.5' ) ),
												array( 'title' => 'Giãn dòng 1.8', 'selector' => 'p,li', 'styles' => array( 'line-height' => '1.8' ) ),
											)
										),
									),
								)
							);
							?>
						</div>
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
