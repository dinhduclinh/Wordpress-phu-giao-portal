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
		$slugs = array( 'pgd-commune-info', 'pgd-hamlets', 'pgd-places', 'pgd-coordinates', 'pgd-map-layers', 'pgd-map-import', 'pgd-moderation' );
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

		if ( false !== strpos( $hook, 'pgd-places' ) ) {
			wp_enqueue_media();
		}
		if ( false !== strpos( $hook, 'pgd-map-layers' ) ) {
			wp_enqueue_script( 'jquery-ui-sortable' );
		}

		wp_enqueue_script( 'pgd-admin-local', PGD_LOCAL_URL . 'assets/js/admin-local.js', array( 'jquery' ), PGD_LOCAL_VERSION, true );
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
			<h1 class="wp-heading-inline">Quản lý ấp/thôn</h1>
			<a href="#" class="page-title-action" id="pgd-add-hamlet-btn">Thêm ấp/thôn</a>
			<hr class="wp-header-end">
			<div id="pgd-local-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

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

			<div id="pgd-hamlet-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-hm-modal-title">Thông tin ấp/thôn</h2>
						<button type="button" class="pgd-modal-close pgd-hm-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-hamlet-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-hm-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-hm-name">Tên ấp/thôn *</label></th><td><input type="text" id="pgd-hm-name" class="regular-text" required /></td></tr>
								<tr><th><label for="pgd-hm-status">Danh hiệu / Ghi chú</label></th><td><input type="text" id="pgd-hm-status" class="regular-text" /></td></tr>
								<tr>
									<th><label for="pgd-hm-pop">Dân số / Số hộ / Diện tích</label></th>
									<td>
										<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
											<input type="number" id="pgd-hm-pop" placeholder="Dân số" style="width:120px;" />
											<input type="number" id="pgd-hm-households" placeholder="Số hộ" style="width:120px;" />
											<input type="number" step="0.01" id="pgd-hm-area" placeholder="Diện tích km²" style="width:120px;" />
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
								<tr><th><label for="pgd-hm-desc">Thông tin địa bàn</label></th><td><textarea id="pgd-hm-desc" class="large-text" rows="3"></textarea></td></tr>
								<tr><th><label for="pgd-hm-polygon">Ranh giới (JSON tọa độ)</label></th><td><textarea id="pgd-hm-polygon" class="large-text code" rows="3" placeholder="[[106.82, 11.37], ...]"></textarea></td></tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-hm-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu ấp/thôn</button>
						</div>
					</form>
				</div>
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
				<div class="pgd-modal-dialog">
					<div class="pgd-modal-header">
						<h2 id="pgd-pl-modal-title">Thông tin địa điểm</h2>
						<button type="button" class="pgd-modal-close pgd-pl-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-place-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-pl-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr><th><label for="pgd-pl-title">Tên địa điểm *</label></th><td><input type="text" id="pgd-pl-title" class="regular-text" required /></td></tr>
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
								<tr><th><label for="pgd-pl-address">Địa chỉ</label></th><td><input type="text" id="pgd-pl-address" class="large-text" /></td></tr>
								<tr><th><label for="pgd-pl-hamlet">Thuộc Ấp/Thôn</label></th><td><input type="text" id="pgd-pl-hamlet" class="regular-text" placeholder="VD: Ấp 5" /></td></tr>
								<tr>
									<th><label for="pgd-pl-lng">Tọa độ (Lng, Lat)</label></th>
									<td>
										<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
											<input type="text" id="pgd-pl-lng" placeholder="106.793477" style="width:160px;" />
											<input type="text" id="pgd-pl-lat" placeholder="11.287678" style="width:160px;" />
										</div>
									</td>
								</tr>
								<tr>
									<th><label for="pgd-pl-image">Ảnh đại diện</label></th>
									<td>
										<input type="text" id="pgd-pl-image" class="regular-text" />
										<button type="button" class="button" id="pgd-pl-upload">Chọn ảnh</button>
									</td>
								</tr>
								<tr><th><label for="pgd-pl-hours">Giờ mở cửa / SĐT</label></th><td><div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;"><input type="text" id="pgd-pl-hours" placeholder="07:00 - 17:30" /><input type="text" id="pgd-pl-phone" placeholder="Số điện thoại" /></div></td></tr>
								<tr><th><label for="pgd-pl-desc">Mô tả</label></th><td><textarea id="pgd-pl-desc" class="large-text" rows="3"></textarea></td></tr>
							</tbody>
						</table>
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
}
