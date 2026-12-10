<?php
/**
 * Native WP Admin UI (with popup modals) for Group 3: Quản trị doanh nghiệp và dự án.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Biz_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menus() {
		$parent = 'pgd-businesses';

		add_menu_page(
			'Quản trị doanh nghiệp và dự án',
			'Quản trị doanh nghiệp và dự án',
			'manage_options',
			$parent,
			array( $this, 'render_businesses_page' ),
			'dashicons-building',
			28
		);

		$submenus = array(
			array( $parent, 'Quản lý doanh nghiệp', 'render_businesses_page' ),
			array( 'pgd-industrial-parks', 'Quản lý Khu công nghiệp', 'render_industrial_parks_page' ),
			array( 'pgd-industries', 'Quản lý ngành nghề', 'render_industries_page' ),
			array( 'pgd-business-locations', 'Vị trí doanh nghiệp', 'render_business_locations_page' ),
			array( 'pgd-projects', 'Quản lý công trình, dự án', 'render_projects_page' ),
			array( 'pgd-project-progress', 'Cập nhật tiến độ', 'render_project_progress_page' ),
		);

		foreach ( $submenus as $sub ) {
			add_submenu_page( $parent, $sub[1], $sub[1], 'manage_options', $sub[0], array( $this, $sub[2] ) );
		}
	}

	public function enqueue_assets( $hook ) {
		$slugs = array( 'pgd-businesses', 'pgd-industrial-parks', 'pgd-industries', 'pgd-business-locations', 'pgd-projects', 'pgd-project-progress' );
		$match = false;
		foreach ( $slugs as $slug ) {
			if ( false !== strpos( $hook, $slug ) ) {
				$match = true;
				break;
			}
		}
		if ( ! $match ) {
			return;
		}

		$css_ver = @filemtime( PGD_BIZ_DIR . 'assets/css/admin-biz.css' ) ?: PGD_BIZ_VERSION;
		wp_enqueue_style( 'pgd-admin-biz', PGD_BIZ_URL . 'assets/css/admin-biz.css', array(), $css_ver );

		if ( false !== strpos( $hook, 'pgd-businesses' ) || false !== strpos( $hook, 'pgd-project-progress' ) ) {
			wp_enqueue_media();
		}

		$js_ver = @filemtime( PGD_BIZ_DIR . 'assets/js/admin-biz.js' ) ?: PGD_BIZ_VERSION;
		wp_enqueue_script( 'pgd-admin-biz', PGD_BIZ_URL . 'assets/js/admin-biz.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'pgd-admin-biz',
			'pgdBizConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	public function render_businesses_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý doanh nghiệp</h1>
			<a href="#" class="page-title-action" id="pgd-add-biz-btn">Thêm doanh nghiệp</a>
			<hr class="wp-header-end">
			<div id="pgd-biz-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:31%;">Tên doanh nghiệp</th>
						<th class="manage-column" style="width:24%;">Ngành nghề</th>
						<th class="manage-column" style="width:16%;">Đại diện / SĐT</th>
						<th class="manage-column" style="width:13%;">Ấp/Thôn</th>
						<th class="manage-column" style="width:11%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-biz-tbody"></tbody>
			</table>

			<div id="pgd-biz-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-biz-modal-title">Hồ sơ doanh nghiệp</h2>
						<button type="button" class="pgd-modal-close pgd-biz-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-biz-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-bz-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-bz-name">Tên doanh nghiệp *</label></th><td><input type="text" id="pgd-bz-name" class="regular-text" required /></td></tr>
								<tr>
									<th><label>Ngành nghề phụ trách</label></th>
									<td>
										<div id="pgd-bz-industries-box" style="display:flex;flex-wrap:wrap;gap:8px 14px;padding:8px 10px;border:1px solid #dcdcde;border-radius:4px;background:#fff;max-height:130px;overflow-y:auto;"></div>
										<p class="description">Chọn một hoặc nhiều ngành nghề mà doanh nghiệp phụ trách (cấu hình trong mục Ngành nghề).</p>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-bz-status">Trạng thái</label></th>
									<td>
										<select id="pgd-bz-status">
											<option value="active">Hoạt động</option>
											<option value="inactive">Tạm ngưng</option>
										</select>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-bz-owner">Người đại diện / MST</label></th>
									<td><div class="pgd-flex-row"><input type="text" id="pgd-bz-owner" placeholder="Người đại diện" /><input type="text" id="pgd-bz-tax" placeholder="Mã số thuế" /></div></td>
								</tr>
								<tr>
									<th><label for="pgd-bz-phone">Điện thoại / Email</label></th>
									<td><div class="pgd-flex-row"><input type="text" id="pgd-bz-phone" placeholder="Số điện thoại" /><input type="email" id="pgd-bz-email" placeholder="Email" /></div></td>
								</tr>
								<tr><th><label for="pgd-bz-website">Website</label></th><td><input type="text" id="pgd-bz-website" class="regular-text" placeholder="https://..." /></td></tr>
								<tr><th><label for="pgd-bz-address">Địa chỉ / Ấp</label></th><td><div class="pgd-flex-row"><input type="text" id="pgd-bz-address" class="regular-text" placeholder="Địa chỉ" /><input type="text" id="pgd-bz-hamlet" placeholder="Ấp/Thôn" /></div></td></tr>
								<tr>
									<th><label for="pgd-bz-image">Ảnh đại diện</label></th>
									<td><input type="text" id="pgd-bz-image" class="regular-text" /> <button type="button" class="button" id="pgd-bz-upload">Chọn ảnh</button></td>
								</tr>
								<tr><th><label for="pgd-bz-desc">Giới thiệu</label></th><td><textarea id="pgd-bz-desc" class="large-text" rows="3"></textarea></td></tr>
								<tr>
									<th><label>Sản phẩm / Dịch vụ tiêu biểu</label></th>
									<td>
										<div id="pgd-bz-products-list" style="display:flex;flex-direction:column;gap:8px;margin-bottom:8px;"></div>
										<button type="button" class="button" id="pgd-bz-add-product">+ Thêm sản phẩm / dịch vụ</button>
									</td>
								</tr>
								<tr>
									<th><label>Thư viện hình ảnh</label></th>
									<td>
										<div id="pgd-bz-gallery-list" style="display:flex;flex-direction:column;gap:8px;margin-bottom:8px;"></div>
										<button type="button" class="button" id="pgd-bz-add-gallery">+ Thêm ảnh</button>
									</td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-biz-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu doanh nghiệp</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_industries_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý ngành nghề</h1>
			<a href="#" class="page-title-action" id="pgd-add-ind-btn">Thêm ngành nghề</a>
			<hr class="wp-header-end">
			<div id="pgd-biz-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:24%;">Tên ngành nghề</th>
						<th class="manage-column" style="width:37%;">Mô tả lĩnh vực</th>
						<th class="manage-column" style="width:10%;">Màu sắc</th>
						<th class="manage-column" style="width:13%;">Số doanh nghiệp</th>
						<th class="manage-column" style="width:11%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-ind-tbody"></tbody>
			</table>

			<div id="pgd-ind-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-ind-modal-title">Ngành nghề kinh doanh</h2>
						<button type="button" class="pgd-modal-close pgd-ind-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-ind-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-in-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-in-name">Tên ngành nghề *</label></th><td><input type="text" id="pgd-in-name" class="regular-text" required /></td></tr>
								<tr><th><label for="pgd-in-desc">Mô tả</label></th><td><input type="text" id="pgd-in-desc" class="large-text" /></td></tr>
								<tr><th><label for="pgd-in-color">Màu hiển thị</label></th><td><input type="color" id="pgd-in-color" value="#059669" /></td></tr>
								<tr><th>Trạng thái</th><td><label><input type="checkbox" id="pgd-in-active" checked /> Kích hoạt</label></td></tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-ind-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu ngành nghề</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_business_locations_page() {
		?>
		<div class="wrap">
			<h1>Vị trí doanh nghiệp trên bản đồ</h1>
			<hr class="wp-header-end">
			<div id="pgd-biz-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:28%;">Doanh nghiệp</th>
						<th class="manage-column" style="width:37%;">Địa chỉ</th>
						<th class="manage-column" style="width:15%;">Kinh độ (Lng)</th>
						<th class="manage-column" style="width:15%;">Vĩ độ (Lat)</th>
					</tr>
				</thead>
				<tbody id="pgd-biz-loc-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	public function render_projects_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý công trình, dự án</h1>
			<a href="#" class="page-title-action" id="pgd-add-proj-btn">Thêm dự án</a>
			<hr class="wp-header-end">
			<div id="pgd-biz-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:33%;">Tên công trình / dự án</th>
						<th class="manage-column" style="width:20%;">Đơn vị thực hiện</th>
						<th class="manage-column" style="width:18%;">Vị trí</th>
						<th class="manage-column" style="width:10%;">Tiến độ</th>
						<th class="manage-column" style="width:14%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-proj-tbody"></tbody>
			</table>

			<div id="pgd-proj-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-proj-modal-title">Hồ sơ công trình, dự án</h2>
						<button type="button" class="pgd-modal-close pgd-proj-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-proj-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-pj-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-pj-name">Tên công trình / dự án *</label></th><td><input type="text" id="pgd-pj-name" class="regular-text" required /></td></tr>
								<tr><th><label for="pgd-pj-type">Loại dự án / Tổng mức</label></th><td><div class="pgd-flex-row"><input type="text" id="pgd-pj-type" placeholder="Hạ tầng giao thông" /><input type="text" id="pgd-pj-budget" placeholder="Tổng vốn đầu tư" /></div></td></tr>
								<tr><th><label for="pgd-pj-investor">Chủ đầu tư / Đơn vị thực hiện</label></th><td><div class="pgd-flex-row"><input type="text" id="pgd-pj-investor" placeholder="Chủ đầu tư" /><input type="text" id="pgd-pj-contractor" placeholder="Đơn vị thực hiện" /></div></td></tr>
								<tr><th><label for="pgd-pj-location">Vị trí / Tọa độ</label></th><td><div class="pgd-flex-row"><input type="text" id="pgd-pj-location" class="regular-text" placeholder="Địa điểm thực hiện" /><input type="text" id="pgd-pj-lng" placeholder="Lng" style="width:110px;" /><input type="text" id="pgd-pj-lat" placeholder="Lat" style="width:110px;" /></div></td></tr>
								<tr><th><label for="pgd-pj-start">Thời gian (Bắt đầu - Dự kiến HT)</label></th><td><div class="pgd-flex-row"><input type="date" id="pgd-pj-start" /><input type="date" id="pgd-pj-end" /></div></td></tr>
								<tr><th><label for="pgd-pj-desc">Mô tả hồ sơ</label></th><td><textarea id="pgd-pj-desc" class="large-text" rows="3"></textarea></td></tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-proj-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu dự án</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
	
	public function render_project_progress_page() {
		?>
		<div class="wrap">
			<h1>Cập nhật tiến độ công trình, dự án</h1>
			<hr class="wp-header-end">
			<div id="pgd-biz-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:45%;">Công trình / Dự án</th>
						<th class="manage-column" style="width:15%;">Tiến độ (%)</th>
						<th class="manage-column" style="width:18%;">Trạng thái</th>
						<th class="manage-column" style="width:17%;">Số mốc / Ảnh</th>
					</tr>
				</thead>
				<tbody id="pgd-prog-tbody"></tbody>
			</table>

			<div id="pgd-prog-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-prog-modal-title">Cập nhật tiến độ</h2>
						<button type="button" class="pgd-modal-close pgd-prog-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-prog-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-pr-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th><label for="pgd-pr-status">Trạng thái &amp; Tiến độ (%)</label></th>
									<td>
										<div class="pgd-flex-row">
											<select id="pgd-pr-status">
												<option value="planning">Chuẩn bị đầu tư</option>
												<option value="in_progress">Đang thi công</option>
												<option value="completed">Hoàn thành</option>
												<option value="paused">Tạm dừng</option>
											</select>
											<input type="number" id="pgd-pr-percent" min="0" max="100" style="width:100px;" /> %
										</div>
									</td>
								</tr>
								<tr>
									<th>Các mốc tiến độ</th>
									<td>
										<div id="pgd-pr-milestones" class="pgd-repeater-list"></div>
										<button type="button" class="button button-small" id="pgd-pr-add-ms" style="margin-top:6px;">+ Thêm mốc</button>
									</td>
								</tr>
								<tr>
									<th>Hình ảnh tiến độ</th>
									<td>
										<div id="pgd-pr-images" class="pgd-repeater-list"></div>
										<button type="button" class="button button-small" id="pgd-pr-add-img" style="margin-top:6px;">+ Chọn ảnh từ Media</button>
									</td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-prog-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu tiến độ</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_industrial_parks_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý Khu công nghiệp</h1>
			<a href="#" class="page-title-action" id="pgd-add-ip-btn">Thêm Khu công nghiệp</a>
			<hr class="wp-header-end">
			<div id="pgd-biz-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<h2 style="margin-top:16px;">1. Danh sách Khu công nghiệp</h2>
			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:8px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:28%;">Tên Khu công nghiệp</th>
						<th class="manage-column" style="width:12%;">Mã KCN</th>
						<th class="manage-column" style="width:15%;">Ấp / Địa bàn</th>
						<th class="manage-column" style="width:12%;">Diện tích</th>
						<th class="manage-column" style="width:14%;">Số công ty / lô</th>
						<th class="manage-column" style="width:14%;">Hiển thị</th>
					</tr>
				</thead>
				<tbody id="pgd-ip-tbody"></tbody>
			</table>

			<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:28px;">
				<h2 style="margin:0;">2. Công ty / Phân lô trong Khu công nghiệp</h2>
				<div style="display:flex;align-items:center;gap:8px;">
					<label for="pgd-ipc-filter-park" style="font-weight:600;">Lọc theo KCN:</label>
					<select id="pgd-ipc-filter-park" style="min-width:220px;">
						<option value="0">Tất cả Khu công nghiệp</option>
					</select>
					<a href="#" class="button button-primary" id="pgd-add-ipc-btn">+ Thêm công ty trong KCN</a>
				</div>
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:10px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column" style="width:10%;">Mã lô</th>
						<th class="manage-column column-primary" style="width:27%;">Tên công ty</th>
						<th class="manage-column" style="width:18%;">Khu công nghiệp</th>
						<th class="manage-column" style="width:16%;">Ngành nghề</th>
						<th class="manage-column" style="width:10%;">Diện tích</th>
						<th class="manage-column" style="width:14%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-ipc-tbody"></tbody>
			</table>

			<!-- Modal Khu công nghiệp -->
			<div id="pgd-ip-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:720px;">
					<div class="pgd-modal-header">
						<h2 id="pgd-ip-modal-title">Thêm mới Khu công nghiệp</h2>
						<button type="button" class="pgd-modal-close pgd-ip-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-ip-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-ip-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-ip-name">Tên Khu công nghiệp *</label></th><td><input type="text" id="pgd-ip-name" class="regular-text" required placeholder="VD: Khu công nghiệp Tam Lập" /></td></tr>
								<tr>
									<th><label for="pgd-ip-code">Mã KCN &amp; Ấp/Địa bàn</label></th>
									<td>
										<div class="pgd-flex-row">
											<input type="text" id="pgd-ip-code" placeholder="Mã: KCN-TL01" style="width:140px;" />
											<input type="text" id="pgd-ip-hamlet" placeholder="VD: Ấp Tam Lập" style="flex:1;" />
										</div>
									</td>
								</tr>
								<tr><th><label for="pgd-ip-address">Địa chỉ</label></th><td><input type="text" id="pgd-ip-address" class="regular-text" placeholder="Ấp Tam Lập, Xã Phú Giáo" /></td></tr>
								<tr>
									<th><label for="pgd-ip-area">Diện tích (ha) &amp; Màu viền</label></th>
									<td>
										<div class="pgd-flex-row">
											<input type="number" step="0.01" id="pgd-ip-area" style="width:130px;" placeholder="120" />
											<input type="color" id="pgd-ip-color" value="#ea580c" style="width:48px;height:32px;padding:2px;" />
											<label style="display:inline-flex;align-items:center;gap:6px;margin-left:10px;">
												<input type="checkbox" id="pgd-ip-active" checked /> Hiển thị trên bản đồ
											</label>
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-ip-polygon">Chuỗi tọa độ ranh giới *</label></th>
									<td>
										<textarea id="pgd-ip-polygon" rows="5" class="large-text code" required placeholder="[[106.892, 11.298], [106.924, 11.298], [106.924, 11.320], [106.892, 11.320], [106.892, 11.298]]"></textarea>
										<p class="description">Nhập mảng JSON <code>[[kinh_do, vi_do], ...]</code>, GeoJSON Polygon, hoặc mỗi dòng một cặp <code>kinh_do, vi_do</code>. Hệ thống tự động đóng vòng và tính tọa độ tâm.</p>
									</td>
								</tr>
								<tr><th><label for="pgd-ip-desc">Mô tả</label></th><td><textarea id="pgd-ip-desc" rows="3" class="large-text"></textarea></td></tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-ip-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu Khu công nghiệp</button>
						</div>
					</form>
				</div>
			</div>

			<!-- Modal Công ty trong Khu công nghiệp -->
			<div id="pgd-ipc-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:720px;">
					<div class="pgd-modal-header">
						<h2 id="pgd-ipc-modal-title">Thêm công ty trong Khu công nghiệp</h2>
						<button type="button" class="pgd-modal-close pgd-ipc-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-ipc-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-ipc-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th><label for="pgd-ipc-park">Thuộc Khu công nghiệp *</label></th>
									<td><select id="pgd-ipc-park" required style="min-width:260px;"></select></td>
								</tr>
								<tr>
									<th><label for="pgd-ipc-lot">Mã lô &amp; Tên công ty *</label></th>
									<td>
										<div class="pgd-flex-row">
											<input type="text" id="pgd-ipc-lot" placeholder="VD: Lô A1" style="width:110px;" />
											<input type="text" id="pgd-ipc-name" required placeholder="Tên công ty / nhà máy..." style="flex:1;" />
										</div>
									</td>
								</tr>
								<tr><th><label for="pgd-ipc-industry">Ngành nghề sản xuất</label></th><td><input type="text" id="pgd-ipc-industry" class="regular-text" placeholder="VD: Chế biến gỗ, Cơ khí chính xác..." /></td></tr>
								<tr>
									<th><label for="pgd-ipc-rep">Đại diện &amp; SĐT liên hệ</label></th>
									<td>
										<div class="pgd-flex-row">
											<input type="text" id="pgd-ipc-rep" placeholder="Họ tên người đại diện" style="flex:1;" />
											<input type="text" id="pgd-ipc-phone" placeholder="Số điện thoại" style="width:170px;" />
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-ipc-area">Diện tích (ha), Trạng thái &amp; Màu lô</label></th>
									<td>
										<div class="pgd-flex-row">
											<input type="number" step="0.01" id="pgd-ipc-area" style="width:100px;" placeholder="25" />
											<select id="pgd-ipc-status">
												<option value="operating">Đang hoạt động</option>
												<option value="constructing">Đang xây dựng</option>
												<option value="available">Đất trống / Kêu gọi đầu tư</option>
											</select>
											<input type="color" id="pgd-ipc-color" value="#f97316" style="width:48px;height:32px;padding:2px;" />
											<label style="display:inline-flex;align-items:center;gap:6px;">
												<input type="checkbox" id="pgd-ipc-active" checked /> Hiển thị
											</label>
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-ipc-polygon">Chuỗi tọa độ lô công ty *</label></th>
									<td>
										<textarea id="pgd-ipc-polygon" rows="5" class="large-text code" required placeholder="[[106.892, 11.309], [106.908, 11.309], [106.908, 11.320], [106.892, 11.320], [106.892, 11.309]]"></textarea>
										<p class="description">Nhập mảng JSON <code>[[kinh_do, vi_do], ...]</code>, GeoJSON Polygon, hoặc mỗi dòng <code>kinh_do, vi_do</code> để vẽ miếng lô công ty trên bản đồ.</p>
									</td>
								</tr>
								<tr><th><label for="pgd-ipc-desc">Mô tả</label></th><td><textarea id="pgd-ipc-desc" rows="3" class="large-text"></textarea></td></tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-ipc-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu công ty</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
