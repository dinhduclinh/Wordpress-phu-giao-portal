<?php
/**
 * Native WP Admin UI for Group 2: Quản trị địa phương và bản đồ.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Local_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menus() {
		$parent = 'pgd-commune-info';

		add_menu_page(
			'Quản trị địa phương và bản đồ',
			'Quản trị địa phương và bản đồ',
			'manage_options',
			$parent,
			array( $this, 'render_commune_info_page' ),
			'dashicons-location-alt',
			27
		);

		$submenus = array(
			array( $parent, 'Quản lý thông tin xã', 'render_commune_info_page' ),
			array( 'pgd-leaders', 'Quản lý ban lãnh đạo', 'render_leaders_page' ),
			array( 'pgd-hamlets', 'Quản lý ấp/thôn', 'render_hamlets_page' ),
			array( 'pgd-places', 'Quản lý địa điểm', 'render_places_page' ),
			array( 'pgd-coordinates', 'Quản lý tọa độ', 'render_coordinates_page' ),
			array( 'pgd-map-layers', 'Quản lý lớp bản đồ', 'render_map_layers_page' ),
			array( 'pgd-map-import', 'Nhập dữ liệu bản đồ', 'render_map_import_page' ),
			array( 'pgd-moderation', 'Kiểm duyệt dữ liệu', 'render_moderation_page' ),
		);

		foreach ( $submenus as $sub ) {
			add_submenu_page( $parent, $sub[1], $sub[1], 'manage_options', $sub[0], array( $this, $sub[2] ) );
		}
	}

	public function enqueue_assets( $hook ) {
		$slugs = array( 'pgd-commune-info', 'pgd-leaders', 'pgd-hamlets', 'pgd-places', 'pgd-coordinates', 'pgd-map-layers', 'pgd-map-import', 'pgd-moderation' );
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

		$css_ver = @filemtime( PGD_LOCAL_DIR . 'assets/css/admin-local.css' ) ?: PGD_LOCAL_VERSION;
		wp_enqueue_style( 'pgd-admin-local', PGD_LOCAL_URL . 'assets/css/admin-local.css', array(), $css_ver );

		if ( false !== strpos( $hook, 'pgd-places' ) || false !== strpos( $hook, 'pgd-leaders' ) || false !== strpos( $hook, 'pgd-hamlets' ) ) {
			wp_enqueue_media();
		}
		if ( false !== strpos( $hook, 'pgd-map-layers' ) ) {
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_media();
		}

		$js_ver = @filemtime( PGD_LOCAL_DIR . 'assets/js/admin-local.js' ) ?: PGD_LOCAL_VERSION;
		wp_enqueue_script( 'pgd-admin-local', PGD_LOCAL_URL . 'assets/js/admin-local.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'pgd-admin-local',
			'pgdLocalConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/* ── UC 1: Quản lý thông tin xã ── */
	public function render_commune_info_page() {
		?>
		<div class="wrap">
			<h1>Quản lý thông tin xã</h1>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<form id="pgd-commune-form">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="pgd-ci-history">Lịch sử</label></th>
							<td><textarea id="pgd-ci-history" class="large-text" rows="4"></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-geography">Địa lý</label></th>
							<td><textarea id="pgd-ci-geography" class="large-text" rows="4"></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-economy">Kinh tế</label></th>
							<td><textarea id="pgd-ci-economy" class="large-text" rows="4"></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-society">Xã hội</label></th>
							<td><textarea id="pgd-ci-society" class="large-text" rows="4"></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-address">Địa chỉ trụ sở</label></th>
							<td><input type="text" id="pgd-ci-address" class="large-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-phone">Điện thoại &amp; Email</label></th>
							<td>
								<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
									<input type="text" id="pgd-ci-phone" class="regular-text" placeholder="Số điện thoại" />
									<input type="email" id="pgd-ci-email" class="regular-text" placeholder="Email liên hệ" />
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-hours">Giờ làm việc &amp; Cổng TTĐT</label></th>
							<td>
								<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
									<input type="text" id="pgd-ci-hours" class="regular-text" placeholder="VD: 07:30 - 17:00 (Thứ 2 - Thứ 6)" />
									<input type="url" id="pgd-ci-portal-url" class="regular-text" placeholder="https://..." />
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-ci-center-lng">Tọa độ trụ sở hành chính</label></th>
							<td>
								<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
									<input type="text" id="pgd-ci-center-lng" placeholder="Kinh độ (Lng)" style="width:160px;" />
									<input type="text" id="pgd-ci-center-lat" placeholder="Vĩ độ (Lat)" style="width:160px;" />
								</div>
							</td>
						</tr>
					</tbody>
				</table>
				<p class="submit"><button type="submit" class="button button-primary">Lưu thông tin xã</button></p>
			</form>
		</div>
		<?php
	}

	/* ── UC 2: Quản lý ấp/thôn ── */
	public function render_hamlets_page() {
		?>
		<div class="wrap">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div id="pgd-hm-list-view">
				<h1 class="wp-heading-inline">Quản lý ấp/thôn</h1>
				<a href="#" class="page-title-action" id="pgd-add-hamlet-btn">Thêm ấp/thôn</a>
				<hr class="wp-header-end">

				<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
					<thead>
						<tr>
							<th class="manage-column" style="width:5%;text-align:center;">STT</th>
							<th class="manage-column column-primary" style="width:25%;">Tên ấp/thôn</th>
							<th class="manage-column" style="width:12%;">Dân số</th>
							<th class="manage-column" style="width:12%;">Số hộ</th>
							<th class="manage-column" style="width:14%;">Diện tích (km²)</th>
							<th class="manage-column" style="width:20%;">Tọa độ tâm (Lng, Lat)</th>
							<th class="manage-column" style="width:12%;">Trạng thái</th>
						</tr>
					</thead>
					<tbody id="pgd-hamlets-tbody"></tbody>
				</table>
			</div>

			<div id="pgd-hm-detail-view" style="display:none;">
				<div style="margin-bottom:10px;">
					<a href="#" class="button" id="pgd-hm-back-btn">&larr; Quay lại danh sách ấp/thôn</a>
				</div>
				<h1 class="wp-heading-inline" id="pgd-hm-detail-title">Thông tin chi tiết ấp/thôn</h1>
				<hr class="wp-header-end">

				<form id="pgd-hamlet-form" style="margin-top:14px;">
					<input type="hidden" id="pgd-hm-id" />

					<div class="postbox" style="padding:16px 20px;margin-bottom:16px;">
						<h2 style="margin-top:0;padding-bottom:8px;border-bottom:1px solid #dcdcde;">1. Thông tin cơ bản &amp; Quy mô ấp</h2>
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th><label for="pgd-hm-name">Tên ấp/thôn *</label></th>
									<td><input type="text" id="pgd-hm-name" class="regular-text" required /></td>
								</tr>
								<tr>
									<th><label for="pgd-hm-status">Danh hiệu / Ghi chú</label></th>
									<td><input type="text" id="pgd-hm-status" class="regular-text" placeholder="VD: Ấp văn hóa tiêu biểu" /></td>
								</tr>
								<tr>
									<th><label for="pgd-hm-pop">Dân số / Số hộ / Diện tích</label></th>
									<td>
										<div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
											<label>Dân số (người): <input type="number" id="pgd-hm-pop" style="width:120px;" /></label>
											<label>Số hộ: <input type="number" id="pgd-hm-households" style="width:110px;" /></label>
											<label>Diện tích (km²): <input type="number" step="0.01" id="pgd-hm-area" style="width:110px;" /></label>
											<span id="pgd-hm-area-ha" class="description"></span>
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-hm-lng">Tọa độ tâm</label></th>
									<td>
										<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
											<input type="text" id="pgd-hm-lng" placeholder="Kinh độ (Lng)" style="width:160px;" />
											<input type="text" id="pgd-hm-lat" placeholder="Vĩ độ (Lat)" style="width:160px;" />
											<button type="button" class="button" id="pgd-hm-auto-center">Tự tính tâm từ Polygon</button>
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-hm-cover-image">Ảnh bìa trang chi tiết</label></th>
									<td>
										<div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
											<input type="url" id="pgd-hm-cover-image" class="regular-text" placeholder="https://... hoặc chọn từ Thư viện Media" />
											<button type="button" class="button" id="pgd-hm-cover-btn">Chọn ảnh bìa</button>
											<button type="button" class="button" id="pgd-hm-cover-clear" style="display:none;">Xóa ảnh</button>
										</div>
										<div id="pgd-hm-cover-preview" style="margin-top:8px;"></div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-hm-gallery-urls">Thư viện ảnh (mỗi dòng 1 URL)</label></th>
									<td>
										<div style="margin-bottom:6px;">
											<button type="button" class="button" id="pgd-hm-gallery-btn">+ Thêm ảnh từ Thư viện Media</button>
										</div>
										<textarea id="pgd-hm-gallery-urls" class="large-text code" rows="2" placeholder="https://..."></textarea>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-hm-desc">Thông tin địa bàn</label></th>
									<td><textarea id="pgd-hm-desc" class="large-text" rows="3"></textarea></td>
								</tr>
								<tr>
									<th><label for="pgd-hm-polygon">Ranh giới (JSON tọa độ)</label></th>
									<td><textarea id="pgd-hm-polygon" class="large-text code" rows="3" placeholder="[[106.82, 11.37], ...]"></textarea></td>
								</tr>
							</tbody>
						</table>
					</div>

					<div class="postbox" style="padding:16px 20px;margin-bottom:16px;">
						<div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid #dcdcde;margin-bottom:12px;">
							<h2 style="margin:0;">2. Nhân sự cấp ủy &amp; cán bộ chủ chốt ấp</h2>
							<button type="button" class="button" id="pgd-hm-add-official">+ Thêm nhân sự</button>
						</div>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th style="width:36%;">Chức vụ</th>
									<th style="width:52%;">Họ và tên</th>
									<th style="width:12%;text-align:center;">Thao tác</th>
								</tr>
							</thead>
							<tbody id="pgd-hm-officials-tbody"></tbody>
						</table>
					</div>

					<div class="postbox" style="padding:16px 20px;margin-bottom:16px;">
						<div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid #dcdcde;margin-bottom:12px;">
							<h2 style="margin:0;">3. Thông tin cơ sở vật chất &amp; văn hóa</h2>
							<button type="button" class="button" id="pgd-hm-add-facility">+ Thêm hạng mục</button>
						</div>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th style="width:18%;">Biểu tượng</th>
									<th style="width:24%;">Hạng mục</th>
									<th style="width:46%;">Thông tin chi tiết</th>
									<th style="width:12%;text-align:center;">Thao tác</th>
								</tr>
							</thead>
							<tbody id="pgd-hm-facilities-tbody"></tbody>
						</table>
					</div>

					<p class="submit" style="display:flex;gap:10px;">
						<button type="submit" class="button button-primary button-large">Lưu thông tin ấp/thôn</button>
						<button type="button" class="button button-large" id="pgd-hm-cancel-btn">Quay lại</button>
					</p>
				</form>
			</div>
		</div>
		<?php
	}

	/* ── UC 3: Quản lý địa điểm ── */
	public function render_places_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý địa điểm</h1>
			<a href="#" class="page-title-action" id="pgd-add-place-btn">Thêm địa điểm</a>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-place-cat current" data-cat="all">Tất cả</a> |</li>
				<?php foreach ( PGD_Place_Repo::CATEGORY_LABELS as $k => $label ) : ?>
					<li><a href="#" class="pgd-place-cat" data-cat="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></a> |</li>
				<?php endforeach; ?>
			</ul>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:31%;">Tên địa điểm</th>
						<th class="manage-column" style="width:18%;">Nhóm</th>
						<th class="manage-column" style="width:15%;">Ấp/Thôn</th>
						<th class="manage-column" style="width:19%;">Tọa độ (Lng, Lat)</th>
						<th class="manage-column" style="width:12%;">Kiểm duyệt</th>
					</tr>
				</thead>
				<tbody id="pgd-places-tbody"></tbody>
			</table>

			<div id="pgd-place-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="width:min(1180px, 94vw);max-width:1180px;">
					<div class="pgd-modal-header">
						<h2 id="pgd-pl-modal-title">Thông tin địa điểm</h2>
						<button type="button" class="pgd-modal-close pgd-pl-close" aria-label="Đóng">&times;</button>
					</div>
					<div class="pgd-modal-tabs" id="pgd-pl-tabs">
						<button type="button" class="pgd-modal-tab is-active" data-tab="general">Thông tin chung</button>
						<button type="button" class="pgd-modal-tab" data-tab="media">Hình ảnh</button>
						<button type="button" class="pgd-modal-tab" data-tab="design">Mô tả giới thiệu</button>
						<button type="button" class="pgd-modal-tab" data-tab="medical" id="pgd-pl-tab-btn-medical" style="display:none;">Chi tiết Y tế</button>
						<button type="button" class="pgd-modal-tab" data-tab="school" id="pgd-pl-tab-btn-school" style="display:none;">Chi tiết Trường học</button>
					</div>
					<form id="pgd-place-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-pl-id" />

						<div class="pgd-pl-tab-pane" data-pane="general">
							<table class="form-table" role="presentation">
								<tbody>
									<tr><th><label for="pgd-pl-title">Tên địa điểm *</label></th><td><input type="text" id="pgd-pl-title" class="large-text" required /></td></tr>
									<tr>
										<th><label for="pgd-pl-category">Phân loại</label></th>
										<td>
											<select id="pgd-pl-category">
												<?php foreach ( PGD_Place_Repo::CATEGORY_LABELS as $k => $label ) : ?>
													<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
												<?php endforeach; ?>
											</select>
											<label style="margin-left:12px;"><input type="checkbox" id="pgd-pl-featured" /> Nổi bật</label>
										</td>
									</tr>
									<tr><th><label for="pgd-pl-badge">Nhãn phân loại</label></th><td><input type="text" id="pgd-pl-badge" class="regular-text" placeholder="VD: Cơ sở hành nghề Dược tư nhân / Trường chuẩn Quốc gia" /></td></tr>
									<tr><th><label for="pgd-pl-address">Địa chỉ</label></th><td><input type="text" id="pgd-pl-address" class="large-text" /></td></tr>
									<tr>
										<th><label for="pgd-pl-hamlet">Thuộc Ấp/Thôn</label></th>
										<td>
											<select id="pgd-pl-hamlet" style="min-width:220px;">
												<option value="">-- Chọn Ấp/Thôn --</option>
												<?php foreach ( PGD_Hamlet_Repo::get_all() as $hm ) : ?>
													<option value="<?php echo esc_attr( $hm['name'] ); ?>" data-slug="<?php echo esc_attr( $hm['slug'] ); ?>"><?php echo esc_html( $hm['name'] ); ?></option>
												<?php endforeach; ?>
											</select>
										</td>
									</tr>
									<tr>
										<th><label for="pgd-pl-lng">Tọa độ (Lng, Lat)</label></th>
										<td>
											<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
												<input type="text" id="pgd-pl-lng" placeholder="106.793477" style="width:160px;" />
												<input type="text" id="pgd-pl-lat" placeholder="11.287678" style="width:160px;" />
												<a href="#" id="pgd-pl-gmap-link" target="_blank" class="button">Xem trên Google Maps</a>
											</div>
										</td>
									</tr>
									<tr>
										<th><label for="pgd-pl-hours">Giờ hoạt động &amp; SĐT</label></th>
										<td>
											<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
												<input type="text" id="pgd-pl-hours" placeholder="VD: Trong giờ hành chính" style="width:220px;" />
												<input type="text" id="pgd-pl-phone" placeholder="Số điện thoại" style="width:180px;" />
											</div>
										</td>
									</tr>
									<tr>
										<th><label>Đặc điểm nổi bật</label></th>
										<td>
											<div id="pgd-pl-highlights-list" class="pgd-repeater-list"></div>
											<button type="button" class="button pgd-rep-add" data-target="#pgd-pl-highlights-list" data-mode="single" data-p1="VD: Không gian sạch sẽ, thoáng mát">+ Thêm đặc điểm</button>
										</td>
									</tr>
								</tbody>
							</table>
						</div>

						<div class="pgd-pl-tab-pane" data-pane="design" style="display:none;">
							<?php
							wp_editor(
								'',
								'pgd_pl_custom_html',
								array(
									'textarea_rows' => 12,
									'media_buttons' => true,
									'teeny'         => false,
								)
							);
							?>
						</div>

						<div class="pgd-pl-tab-pane" data-pane="media" style="display:none;">
							<table class="form-table" role="presentation">
								<tbody>
									<tr>
										<th><label for="pgd-pl-image">Ảnh đại diện</label></th>
										<td>
											<input type="text" id="pgd-pl-image" class="regular-text" />
											<button type="button" class="button" id="pgd-pl-upload">Chọn ảnh</button>
											<div id="pgd-pl-hero-preview" style="margin-top:8px;"></div>
										</td>
									</tr>
									<tr>
										<th><label>Thư viện hình ảnh</label></th>
										<td>
											<button type="button" class="button" id="pgd-pl-gallery-add">Thêm ảnh vào thư viện</button>
											<div id="pgd-pl-gallery-grid" class="pgd-gallery-grid"></div>
										</td>
									</tr>
								</tbody>
							</table>
						</div>

						<div class="pgd-pl-tab-pane" data-pane="medical" style="display:none;">
							<table class="form-table" role="presentation">
								<tbody>
									<tr><th><label for="pgd-med-standard">Phân hạng / Chuẩn cơ sở</label></th><td><input type="text" id="pgd-med-standard" class="regular-text" placeholder="VD: Nhà thuốc đạt chuẩn GPP / Cơ sở Y tế Đạt Chuẩn" /></td></tr>
									<tr><th><label for="pgd-med-services-count">Kỹ thuật / Phạm vi chuyên môn</label></th><td><input type="text" id="pgd-med-services-count" class="regular-text" placeholder="VD: Bán lẻ thuốc theo đơn & không đơn / Khám chữa bệnh BHYT" /></td></tr>
									<tr><th><label for="pgd-med-parent">Đơn vị chủ quản</label></th><td><input type="text" id="pgd-med-parent" class="regular-text" placeholder="VD: Cơ sở tư nhân / Sở Y tế" /></td></tr>
									<tr>
										<th><label for="pgd-med-area">Quy mô cơ sở</label></th>
										<td>
											<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
												<input type="text" id="pgd-med-area" placeholder="Diện tích (VD: 120 m²)" style="width:200px;" />
												<input type="text" id="pgd-med-staff" placeholder="Đội ngũ nhân sự (VD: 2 dược sĩ)" style="width:240px;" />
											</div>
										</td>
									</tr>
									<tr>
										<th><label for="pgd-med-pic-name">Người phụ trách</label></th>
										<td>
											<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
												<input type="text" id="pgd-med-pic-name" placeholder="Họ tên (tùy chọn)" style="width:180px;" />
												<input type="text" id="pgd-med-pic-title" placeholder="Chức danh" style="width:160px;" />
												<input type="text" id="pgd-med-pic-phone" placeholder="SĐT liên hệ" style="width:140px;" />
											</div>
										</td>
									</tr>
									<tr><th><label for="pgd-med-summary">Tóm tắt năng lực y tế</label></th><td><textarea id="pgd-med-summary" class="large-text" rows="2"></textarea></td></tr>
									<tr>
										<th><label>Năng lực nổi bật (thẻ xanh)</label></th>
										<td>
											<div id="pgd-med-caps-list" class="pgd-repeater-list"></div>
											<button type="button" class="button pgd-rep-add" data-target="#pgd-med-caps-list" data-mode="single" data-p1="VD: Tư vấn sử dụng thuốc an toàn">+ Thêm thẻ năng lực</button>
										</td>
									</tr>
									<tr>
										<th><label>Dịch vụ y tế</label></th>
										<td>
											<div id="pgd-med-services-list" class="pgd-repeater-list"></div>
											<button type="button" class="button pgd-rep-add" data-target="#pgd-med-services-list" data-mode="pair" data-p1="Tên dịch vụ" data-p2="Mô tả ngắn">+ Thêm dịch vụ</button>
										</td>
									</tr>
									<tr>
										<th><label>Cơ sở vật chất</label></th>
										<td>
											<div id="pgd-med-facilities-list" class="pgd-repeater-list"></div>
											<button type="button" class="button pgd-rep-add" data-target="#pgd-med-facilities-list" data-mode="pair" data-p1="Tên hạng mục" data-p2="Quy mô / Mô tả">+ Thêm hạng mục</button>
										</td>
									</tr>
								</tbody>
							</table>
						</div>

						<div class="pgd-pl-tab-pane" data-pane="school" style="display:none;">
							<table class="form-table" role="presentation">
								<tbody>
									<tr><th><label for="pgd-sch-rank">Chuẩn / Xếp hạng trường</label></th><td><input type="text" id="pgd-sch-rank" class="regular-text" placeholder="VD: Trường chuẩn Quốc gia mức độ 1" /></td></tr>
									<tr><th><label for="pgd-sch-type">Loại hình / Ghi chú</label></th><td><input type="text" id="pgd-sch-type" class="regular-text" placeholder="VD: Trường công lập trực thuộc Sở GD&ĐT" /></td></tr>
									<tr>
										<th><label for="pgd-sch-classes">Quy mô đào tạo</label></th>
										<td>
											<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
												<input type="text" id="pgd-sch-classes" placeholder="Số lớp (VD: 24 lớp)" style="width:140px;" />
												<input type="text" id="pgd-sch-students" placeholder="Số học sinh (VD: 950 HS)" style="width:160px;" />
												<input type="text" id="pgd-sch-staff" placeholder="Giáo viên/CB (VD: 58)" style="width:160px;" />
												<input type="text" id="pgd-sch-area" placeholder="Diện tích (VD: 8.500 m²)" style="width:160px;" />
											</div>
										</td>
									</tr>
									<tr>
										<th><label for="pgd-sch-pic-name">Ban Giám hiệu</label></th>
										<td>
											<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
												<input type="text" id="pgd-sch-pic-name" placeholder="Họ tên Hiệu trưởng" style="width:180px;" />
												<input type="text" id="pgd-sch-pic-title" placeholder="Chức vụ" style="width:160px;" />
												<input type="text" id="pgd-sch-pic-phone" placeholder="SĐT liên hệ" style="width:140px;" />
											</div>
										</td>
									</tr>
									<tr>
										<th><label>Cơ sở vật chất</label></th>
										<td>
											<div id="pgd-sch-facilities-list" class="pgd-repeater-list"></div>
											<button type="button" class="button pgd-rep-add" data-target="#pgd-sch-facilities-list" data-mode="pair" data-p1="Tên hạng mục (VD: Phòng học)" data-p2="Quy mô / Mô tả (VD: 24 phòng)">+ Thêm hạng mục</button>
										</td>
									</tr>
								</tbody>
							</table>
						</div>

						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-pl-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu địa điểm</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/* ── UC 4: Quản lý tọa độ ── */
	public function render_coordinates_page() {
		?>
		<div class="wrap">
			<h1>Quản lý tọa độ</h1>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<p class="description">Cập nhật trực tiếp kinh độ (Lng), vĩ độ (Lat) của các địa điểm hoặc mở Google Maps để lấy tọa độ chính xác.</p>
			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:45%;">Địa điểm</th>
						<th class="manage-column" style="width:25%;">Kinh độ (Lng)</th>
						<th class="manage-column" style="width:25%;">Vĩ độ (Lat)</th>
					</tr>
				</thead>
				<tbody id="pgd-coords-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	/* ── UC 5: Quản lý lớp bản đồ ── */
	public function render_map_layers_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý lớp bản đồ</h1>
			<a href="#" class="page-title-action" id="pgd-save-layers-btn">Lưu lớp bản đồ</a>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<table class="wp-list-table widefat fixed striped table-view-list pgd-drag-table" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:40px;text-align:center;" title="Kéo để sắp xếp"></th>
						<th class="manage-column" style="width:52px;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:240px;">Tên nhóm địa điểm</th>
						<th class="manage-column">Mô tả ngắn</th>
						<th class="manage-column" style="width:110px;">Mã lớp</th>
						<th class="manage-column" style="width:90px;">Màu sắc</th>
						<th class="manage-column" style="width:190px;">Icon bản đồ</th>
						<th class="manage-column" style="width:90px;">Hiển thị</th>
					</tr>
				</thead>
				<tbody id="pgd-layers-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	/* ── UC 6: Nhập dữ liệu bản đồ ── */
	public function render_map_import_page() {
		?>
		<div class="wrap">
			<h1>Nhập dữ liệu bản đồ</h1>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="tablenav top">
				<div class="alignleft actions">
					<button type="button" class="button" id="pgd-dl-csv-sample">Tải file CSV mẫu</button>
					<button type="button" class="button" id="pgd-dl-geojson-sample" style="margin-left:6px;">Tải file GeoJSON mẫu</button>
				</div>
				<br class="clear">
			</div>

			<form id="pgd-import-form">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="pgd-import-file">Chọn tệp (.geojson / .json / .csv)</label></th>
							<td><input type="file" id="pgd-import-file" accept=".geojson,.json,.csv" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-import-raw">Hoặc dán nội dung GeoJSON / CSV</label></th>
							<td><textarea id="pgd-import-raw" class="large-text code" rows="8" placeholder="Ví dụ nhập dữ liệu từ Excel / CSV (mỗi dòng 1 địa điểm):&#10;Mã định danh,Tên địa điểm,Mã nhóm,Tên nhóm,Nhãn nổi bật,Địa chỉ,Mã ấp,Tên ấp/thôn,Kinh độ,Vĩ độ,Ảnh đại diện,Đánh giá,Số lượt đánh giá,Giờ mở cửa,Số điện thoại,Mô tả,Nổi bật&#10;thpt-phuoc-vinh,&quot;Trường THPT Phước Vĩnh&quot;,school,&quot;Trường học&quot;,&quot;Chuẩn Quốc Gia Mức Độ II&quot;,&quot;Đường Trần Quang Diệu, Ấp 5, Xã Phú Giáo&quot;,ap-5,&quot;Ấp 5&quot;,106.793477,11.287678,/images/schools/cong-truong.jpg,4.8,142,&quot;07:00 - 17:30&quot;,&quot;0274 367 2235&quot;,&quot;Mô tả cơ sở&quot;,1&#10;&#10;Hoặc dán nội dung tệp bản đồ GeoJSON / JSON tại đây..."></textarea></td>
						</tr>
						<tr>
							<th scope="row">Trạng thái sau khi nhập</th>
							<td>
								<select id="pgd-import-status">
									<option value="pending">Chờ kiểm duyệt</option>
									<option value="approved">Công khai ngay</option>
								</select>
							</td>
						</tr>
					</tbody>
				</table>
				<p class="submit"><button type="submit" class="button button-primary">Nhập dữ liệu bản đồ</button></p>
			</form>
		</div>
		<?php
	}

	/* ── UC 7: Kiểm duyệt dữ liệu ── */
	public function render_moderation_page() {
		?>
		<div class="wrap">
			<h1>Kiểm duyệt dữ liệu trước công khai</h1>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-mod-filter current" data-status="pending">Chờ duyệt</a> |</li>
				<li><a href="#" class="pgd-mod-filter" data-status="approved">Đã duyệt</a> |</li>
				<li><a href="#" class="pgd-mod-filter" data-status="rejected">Từ chối</a> |</li>
				<li><a href="#" class="pgd-mod-filter" data-status="all">Tất cả</a></li>
			</ul>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:39%;">Địa điểm</th>
						<th class="manage-column" style="width:20%;">Nhóm</th>
						<th class="manage-column" style="width:22%;">Tọa độ (Lng, Lat)</th>
						<th class="manage-column" style="width:14%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-mod-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	/* ── UC 8: Quản lý Ban lãnh đạo xã ── */
	public function render_leaders_page() {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý ban lãnh đạo xã Phú Giáo</h1>
			<a href="#" id="pgd-add-leader-btn" class="page-title-action">Thêm cán bộ lãnh đạo</a>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-leader-filter current" data-group="all">Tất cả</a> |</li>
				<li><a href="#" class="pgd-leader-filter" data-group="dang">Khối Đảng ủy</a> |</li>
				<li><a href="#" class="pgd-leader-filter" data-group="ubnd">Khối UBND</a> |</li>
				<li><a href="#" class="pgd-leader-filter" data-group="mttq">Khối MTTQ &amp; Đoàn thể</a> |</li>
				<li><a href="#" class="pgd-leader-filter" data-group="su_nghiep">Đơn vị sự nghiệp</a></li>
			</ul>

			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:6%;text-align:center;">Thứ tự</th>
						<th class="manage-column" style="width:7%;">Ảnh</th>
						<th class="manage-column column-primary" style="width:31%;">Họ tên &amp; Chức vụ</th>
						<th class="manage-column" style="width:22%;">Khối / Mục hiển thị</th>
						<th class="manage-column" style="width:22%;">Liên hệ</th>
						<th class="manage-column" style="width:12%;">Hiển thị</th>
					</tr>
				</thead>
				<tbody id="pgd-leaders-tbody"></tbody>
			</table>

			<div id="pgd-leader-modal" class="pgd-modal" style="display:none;">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="width:min(1040px, 94vw);max-width:1040px;">
					<div class="pgd-modal-header">
						<h2 id="pgd-leader-modal-title">Thêm cán bộ lãnh đạo</h2>
						<button type="button" class="pgd-modal-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-leader-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-ld-dbid" value="" />
						<table class="form-table">
							<tr>
								<th><label for="pgd-ld-name">Họ và tên *</label></th>
								<td><input type="text" id="pgd-ld-name" class="regular-text" required /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-order">Thứ tự sắp xếp</label></th>
								<td><input type="number" id="pgd-ld-order" class="small-text" value="1" min="0" /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-primary-role">Chức vụ chính *</label></th>
								<td><input type="text" id="pgd-ld-primary-role" class="regular-text" placeholder="VD: Chủ tịch UBND xã" required /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-party-role">Chức vụ Đảng (nếu có)</label></th>
								<td><input type="text" id="pgd-ld-party-role" class="regular-text" placeholder="VD: Phó Bí thư Đảng ủy" /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-group">Khối cơ quan</label></th>
								<td>
									<select id="pgd-ld-group">
										<option value="dang">Khối Đảng ủy</option>
										<option value="ubnd" selected>Khối Ủy ban nhân dân</option>
										<option value="mttq">Khối MTTQ &amp; Đoàn thể</option>
										<option value="su_nghiep">Đơn vị sự nghiệp</option>
										<option value="llvt">Lực lượng vũ trang</option>
										<option value="hdnd">Hội đồng nhân dân</option>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="pgd-ld-section">Vị trí hiển thị trên trang</label></th>
								<td>
									<select id="pgd-ld-section">
										<option value="hero">Người đứng đầu khối (Thẻ nổi bật trên cùng)</option>
										<option value="thuong_truc">Thường trực (Phó Bí thư / Phó Chủ tịch)</option>
										<option value="co_quan_giup_viec">Cơ quan tham mưu, giúp việc Đảng ủy</option>
										<option value="llvt_van_phong">Lực lượng vũ trang &amp; Văn phòng HĐND - UBND</option>
										<option value="don_vi_truc_thuoc">Phòng chuyên môn &amp; Đơn vị trực thuộc</option>
										<option value="pho_chu_tich">Ban Thường trực MTTQ &amp; Thủ trưởng đoàn thể</option>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="pgd-ld-dept">Đơn vị / Phòng ban</label></th>
								<td><input type="text" id="pgd-ld-dept" class="regular-text" /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-phone">Số điện thoại công vụ</label></th>
								<td><input type="text" id="pgd-ld-phone" class="regular-text" placeholder="0274 376 ..." /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-email">Email</label></th>
								<td><input type="email" id="pgd-ld-email" class="regular-text" /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-room">Phòng làm việc</label></th>
								<td><input type="text" id="pgd-ld-room" class="regular-text" /></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-avatar">Ảnh chân dung</label></th>
								<td>
									<input type="text" id="pgd-ld-avatar" class="regular-text" placeholder="/images/leaders/... hoặc URL ảnh" />
									<button type="button" class="button" id="pgd-ld-upload-btn">Chọn ảnh từ Thư viện</button>
									<div id="pgd-ld-avatar-preview" style="margin-top:8px;"></div>
								</td>
							</tr>
							<tr>
								<th><label for="pgd-ld-bio">Giới thiệu / Tiểu sử ngắn</label></th>
								<td><textarea id="pgd-ld-bio" class="large-text" rows="3"></textarea></td>
							</tr>
							<tr>
								<th><label for="pgd-ld-active">Trạng thái</label></th>
								<td><label><input type="checkbox" id="pgd-ld-active" checked /> Hiển thị ngoài trang Ban lãnh đạo</label></td>
							</tr>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-modal-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu thông tin</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
