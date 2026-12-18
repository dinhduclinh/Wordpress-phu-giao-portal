<?php
/**
 * WordPress Admin UI (Native WP List Table & Form Table) for Quản trị giao diện và trang chủ.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Admin {

	/**
	 * Register top-level menu "Quản trị giao diện và trang chủ" and submenus.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menus() {
		add_menu_page(
			__( 'Quản trị giao diện và trang chủ', 'be-discovery-phu-giao' ),
			__( 'Quản trị giao diện và trang chủ', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-banners',
			array( $this, 'render_banners_page' ),
			'dashicons-admin-appearance',
			26
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Quản lý Banner', 'be-discovery-phu-giao' ),
			__( 'Quản lý Banner', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-banners',
			array( $this, 'render_banners_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Quản lý Slogan', 'be-discovery-phu-giao' ),
			__( 'Quản lý Slogan', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-slogan',
			array( $this, 'render_slogan_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Thông tin tổng quan', 'be-discovery-phu-giao' ),
			__( 'Thông tin tổng quan', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-overview',
			array( $this, 'render_overview_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Khối nội dung trang chủ', 'be-discovery-phu-giao' ),
			__( 'Khối nội dung trang chủ', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-home-sections',
			array( $this, 'render_home_sections_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Bản đồ số 360°', 'be-discovery-phu-giao' ),
			__( 'Bản đồ số 360°', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-map-hub',
			array( $this, 'render_map_hub_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Thông tin nổi bật', 'be-discovery-phu-giao' ),
			__( 'Thông tin nổi bật', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-highlights',
			array( $this, 'render_highlights_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Quản lý Liên kết', 'be-discovery-phu-giao' ),
			__( 'Quản lý Liên kết', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-links',
			array( $this, 'render_links_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Quản lý hình ảnh địa phương', 'be-discovery-phu-giao' ),
			__( 'Quản lý hình ảnh địa phương', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-library',
			array( $this, 'render_library_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Quản lý Chân trang', 'be-discovery-phu-giao' ),
			__( 'Quản lý Chân trang', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-footer',
			array( $this, 'render_footer_page' )
		);

		add_submenu_page(
			'pgd-banners',
			__( 'Trang Về chúng tôi', 'be-discovery-phu-giao' ),
			__( 'Trang Về chúng tôi', 'be-discovery-phu-giao' ),
			'pgd_cap_ui_manage',
			'pgd-about-us',
			array( $this, 'render_about_us_page' )
		);
	}

	public function enqueue_assets( $hook ) {
		$is_banners       = false !== strpos( $hook, 'pgd-banners' );
		$is_slogan        = false !== strpos( $hook, 'pgd-slogan' );
		$is_overview      = false !== strpos( $hook, 'pgd-overview' );
		$is_home_sections = false !== strpos( $hook, 'pgd-home-sections' );
		$is_map_hub       = false !== strpos( $hook, 'pgd-map-hub' );
		$is_footer        = false !== strpos( $hook, 'pgd-footer' );
		$is_highlights    = false !== strpos( $hook, 'pgd-highlights' );
		$is_links         = false !== strpos( $hook, 'pgd-links' );
		$is_library       = false !== strpos( $hook, 'pgd-library' );
		$is_about_us      = false !== strpos( $hook, 'pgd-about-us' );
		$is_ui_module     = $is_overview || $is_home_sections || $is_map_hub || $is_footer || $is_highlights || $is_links;

		if ( ! $is_banners && ! $is_slogan && ! $is_ui_module && ! $is_library && ! $is_about_us ) {
			return;
		}
		if ( $is_about_us ) {
			wp_enqueue_media();
			wp_enqueue_script( 'jquery-ui-sortable' );
		}

		$css_ver = @filemtime( PGD_BANNER_DIR . 'assets/css/admin-banner.css' ) ?: PGD_BANNER_VERSION;
		wp_enqueue_style(
			'pgd-admin-banner',
			PGD_BANNER_URL . 'assets/css/admin-banner.css',
			array(),
			$css_ver
		);

		if ( $is_banners ) {
			wp_enqueue_media();
			wp_enqueue_script( 'jquery-ui-sortable' );

			wp_enqueue_script(
				'pgd-admin-banner',
				PGD_BANNER_URL . 'assets/js/admin-banner.js',
				array( 'jquery', 'jquery-ui-sortable' ),
				PGD_BANNER_VERSION,
				true
			);

			wp_localize_script(
				'pgd-admin-banner',
				'pgdBannerConfig',
				array(
					'restUrl' => esc_url_raw( rest_url( PGD_REST_NAMESPACE . '/banners' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		if ( $is_slogan ) {
			wp_enqueue_script(
				'pgd-admin-slogan',
				PGD_BANNER_URL . 'assets/js/admin-slogan.js',
				array( 'jquery' ),
				PGD_BANNER_VERSION,
				true
			);

			wp_localize_script(
				'pgd-admin-slogan',
				'pgdSloganConfig',
				array(
					'restUrl' => esc_url_raw( rest_url( PGD_REST_NAMESPACE . '/slogan' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		if ( $is_ui_module ) {
			if ( $is_highlights || $is_map_hub || $is_footer ) {
				wp_enqueue_media();
			}
			if ( $is_home_sections || $is_map_hub || $is_footer || $is_highlights || $is_links ) {
				wp_enqueue_script( 'jquery-ui-sortable' );
			}

			$ui_js_ver = @filemtime( PGD_BANNER_DIR . 'assets/js/admin-ui-modules.js' ) ?: PGD_BANNER_VERSION;
			wp_enqueue_script(
				'pgd-admin-ui-modules',
				PGD_BANNER_URL . 'assets/js/admin-ui-modules.js',
				array( 'jquery' ),
				$ui_js_ver,
				true
			);

			wp_localize_script(
				'pgd-admin-ui-modules',
				'pgdUiConfig',
				array(
					'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
					'adminUrl' => esc_url_raw( admin_url() ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
				)
			);
		}

		if ( $is_library ) {
			wp_enqueue_media();
			$js_ver = @filemtime( PGD_BANNER_DIR . 'assets/js/admin-library.js' ) ?: PGD_BANNER_VERSION;
			wp_enqueue_script(
				'pgd-admin-library',
				PGD_BANNER_URL . 'assets/js/admin-library.js',
				array( 'jquery' ),
				$js_ver,
				true
			);
			wp_localize_script(
				'pgd-admin-library',
				'pgdLibraryConfig',
				array(
					'restUrl' => esc_url_raw( rest_url( PGD_REST_NAMESPACE . '/library' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
				)
			);
		}
	}

	/**
	 * UC 1: Quản lý Banner (Native WP List Table UI).
	 */
	public function render_banners_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Quản lý Banner', 'be-discovery-phu-giao' ); ?></h1>
			<a href="#" class="page-title-action" id="pgd-add-banner-btn"><?php esc_html_e( 'Thêm Banner mới', 'be-discovery-phu-giao' ); ?></a>
			<hr class="wp-header-end">

			<div id="pgd-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub">
				<li><a href="#" class="pgd-filter-btn current" data-position="all">Tất cả</a> |</li>
				<li><a href="#" class="pgd-filter-btn" data-position="hero_home">Hero Trang chủ</a></li>
			</ul>

			<div class="tablenav top">
				<div class="alignleft actions">
					<span class="description"><?php esc_html_e( 'Kéo thả cột Thứ tự để sắp xếp vị trí hiển thị (tự động lưu).', 'be-discovery-phu-giao' ); ?></span>
				</div>
				<br class="clear">
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list pgd-banner-table">
				<thead>
					<tr>
						<th scope="col" class="manage-column" style="width:3%;text-align:center;" title="Kéo để sắp xếp"></th>
						<th scope="col" class="manage-column" style="width:4%;text-align:center;">STT</th>
						<th scope="col" class="manage-column" style="width:11%;">Media</th>
						<th scope="col" class="manage-column column-primary" style="width:38%;">Tiêu đề &amp; Nhãn</th>
						<th scope="col" class="manage-column" style="width:15%;">Vị trí</th>
						<th scope="col" class="manage-column" style="width:17%;">Thời gian hiển thị</th>
						<th scope="col" class="manage-column" style="width:12%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-banner-tbody">
					<tr><td colspan="7">Đang tải danh sách banner...</td></tr>
				</tbody>
			</table>
		</div>

		<!-- Modal Thêm / Sửa Banner -->
		<div id="pgd-banner-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
			<div class="pgd-modal-backdrop"></div>
			<div class="pgd-modal-dialog">
				<div class="pgd-modal-header">
					<h2 id="pgd-modal-title">Thêm Banner mới</h2>
					<button type="button" class="pgd-modal-close" aria-label="Đóng">&times;</button>
				</div>
				<form id="pgd-banner-form" class="pgd-modal-body">
					<input type="hidden" id="pgd-field-id" value="" />
					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="pgd-field-position">Vị trí hiển thị</label></th>
								<td>
									<select id="pgd-field-position">
										<option value="hero_home">Hero Trang chủ</option>
									</select>
									<select id="pgd-field-type" style="margin-left:8px;">
										<option value="overview">Tổng quan</option>
										<option value="destination">Điểm đến</option>
									</select>
									<label style="margin-left:12px;">
										<input type="checkbox" id="pgd-field-active" checked /> Kích hoạt hiển thị
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-name">Tiêu đề chính <span class="required">*</span></label></th>
								<td><input type="text" id="pgd-field-name" class="regular-text" required placeholder="VD: XÃ PHÚ GIÁO" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-timeline-label">Nhãn thanh Timeline</label></th>
								<td><input type="text" id="pgd-field-timeline-label" class="regular-text" placeholder="VD: TỔNG QUAN XÃ" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-sub-name">Tiêu đề phụ</label></th>
								<td><input type="text" id="pgd-field-sub-name" class="regular-text" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-badge-text">Nhãn Badge</label></th>
								<td><input type="text" id="pgd-field-badge-text" class="regular-text" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-slogan">Khẩu hiệu</label></th>
								<td><input type="text" id="pgd-field-slogan" class="large-text" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-description">Mô tả ngắn</label></th>
								<td><textarea id="pgd-field-description" class="large-text" rows="3"></textarea></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-media-type">Media</label></th>
								<td>
									<select id="pgd-field-media-type" style="margin-bottom:8px;">
										<option value="image">Ảnh</option>
										<option value="video">Video</option>
									</select>
									<div class="pgd-media-input">
										<input type="text" id="pgd-field-image" class="regular-text" placeholder="URL Ảnh / Poster" />
										<button type="button" class="button pgd-upload-btn" data-target="pgd-field-image" data-type="image">Chọn ảnh</button>
									</div>
									<div id="pgd-video-row" class="pgd-media-input" style="display:none; margin-top:8px;">
										<input type="text" id="pgd-field-video" class="regular-text" placeholder="URL Video" />
										<button type="button" class="button pgd-upload-btn" data-target="pgd-field-video" data-type="video">Chọn video</button>
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-start-at">Thời gian hiển thị</label></th>
								<td>
									<input type="datetime-local" id="pgd-field-start-at" />
									<span> &rarr; </span>
									<input type="datetime-local" id="pgd-field-end-at" />
									<p class="description">Để trống nếu muốn hiển thị liên tục.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-field-cta-text">Nút &amp; Liên kết CTA</label></th>
								<td>
									<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
										<input type="text" id="pgd-field-cta-text" placeholder="Tên nút CTA" />
										<input type="text" id="pgd-field-cta-link" class="regular-text" placeholder="/diem-den-du-lich" />
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row">Điểm nhấn</th>
								<td>
									<div id="pgd-highlights-list" class="pgd-repeater-list"></div>
									<button type="button" class="button button-small" id="pgd-add-highlight" style="margin-top:6px;">+ Thêm điểm nhấn</button>
								</td>
							</tr>
						</tbody>
					</table>
					<div class="pgd-modal-footer">
						<button type="button" class="button pgd-modal-cancel">Hủy</button>
						<button type="submit" class="button button-primary" id="pgd-save-banner-btn">Lưu Banner</button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * UC 2: Quản lý Slogan (Native WP Form Table UI).
	 */
	public function render_slogan_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Quản lý Slogan', 'be-discovery-phu-giao' ); ?></h1>
			<hr class="wp-header-end">
			<div id="pgd-slogan-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<form id="pgd-slogan-form">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="pgd-slogan-commune-name">Tên xã / địa bàn <span class="required">*</span></label></th>
							<td><input type="text" id="pgd-slogan-commune-name" class="regular-text" required placeholder="VD: Xã Phú Giáo" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-slogan-brand-title">Tên thương hiệu</label></th>
							<td>
								<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
									<input type="text" id="pgd-slogan-brand-title" class="regular-text" placeholder="VD: Phú Giáo" />
									<input type="text" id="pgd-slogan-brand-accent" placeholder="Chữ nhấn (VD: Discovery)" />
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-slogan-text">Khẩu hiệu chính <span class="required">*</span></label></th>
							<td><input type="text" id="pgd-slogan-text" class="large-text" required placeholder="VD: Khám phá vùng đất xanh" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-slogan-hero">Khẩu hiệu phụ / Giới thiệu ngắn</label></th>
							<td><input type="text" id="pgd-slogan-hero" class="large-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pgd-slogan-intro">Lời giới thiệu</label></th>
							<td><textarea id="pgd-slogan-intro" class="large-text" rows="5"></textarea></td>
						</tr>
					</tbody>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary" id="pgd-save-slogan-btn">Lưu cấu hình</button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * UC 3: Thông tin tổng quan (Native WP Form Table UI).
	 */
	public function render_overview_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Thông tin tổng quan', 'be-discovery-phu-giao' ); ?></h1>
			<hr class="wp-header-end">
			<div id="pgd-ui-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<form id="pgd-overview-form">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">Chỉ số Banner Tổng quan</th>
							<td>
								<div id="pgd-ov-main-stats" style="max-width:680px;"></div>
							</td>
						</tr>
						<tr>
							<th scope="row">Chỉ số theo Banner Điểm đến</th>
							<td>
								<div id="pgd-ov-dest-stats" style="max-width:680px;"></div>
							</td>
						</tr>
					</tbody>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary">Lưu thông tin tổng quan</button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * UC 4: Khối nội dung trang chủ (Native WP List Table UI).
	 */
	public function render_home_sections_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Khối nội dung trang chủ', 'be-discovery-phu-giao' ); ?></h1>
			<a href="#" class="page-title-action" id="pgd-save-sections-btn"><?php esc_html_e( 'Lưu cấu hình trang chủ', 'be-discovery-phu-giao' ); ?></a>
			<hr class="wp-header-end">

			<div id="pgd-ui-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="tablenav top">
				<div class="alignleft actions">
					<span class="description"><?php esc_html_e( 'Bật/tắt và kéo thả các dòng để sắp xếp thứ tự hiển thị trên trang chủ.', 'be-discovery-phu-giao' ); ?></span>
				</div>
				<br class="clear">
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list pgd-banner-table">
				<thead>
					<tr>
						<th scope="col" class="manage-column" style="width:3%;text-align:center;" title="Kéo để sắp xếp"></th>
						<th scope="col" class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th scope="col" class="manage-column column-primary" style="width:42%;">Tên khối nội dung</th>
						<th scope="col" class="manage-column" style="width:28%;">Mã định danh</th>
						<th scope="col" class="manage-column" style="width:22%;">Hiển thị</th>
					</tr>
				</thead>
				<tbody id="pgd-home-sections-tbody"></tbody>
			</table>

			<div id="pgd-section-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:560px;width:calc(100% - 32px);">
					<div class="pgd-modal-header">
						<h2 id="pgd-section-modal-title">Sửa khối nội dung trang chủ</h2>
						<button type="button" class="pgd-modal-close pgd-sec-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-section-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-sec-key" value="" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row">Mã định danh</th>
									<td><code id="pgd-sec-key-code"></code></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-sec-label">Tên khối nội dung <span class="required">*</span></label></th>
									<td><input type="text" id="pgd-sec-label" class="regular-text" required style="width:100%;" /></td>
								</tr>
								<tr>
									<th scope="row">Hiển thị</th>
									<td><label><input type="checkbox" id="pgd-sec-vis" /> Hiển thị trên trang chủ</label></td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-sec-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu thay đổi</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * UC I.1.4: Quản lý Thông tin nổi bật (Chỉ tiêu, Thành tựu, Hoạt động tiêu biểu).
	 */
	public function render_highlights_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Thông tin nổi bật', 'be-discovery-phu-giao' ); ?></h1>
			<a href="#" class="page-title-action" id="pgd-add-hl-btn"><?php esc_html_e( 'Thêm thông tin nổi bật', 'be-discovery-phu-giao' ); ?></a>
			<hr class="wp-header-end">

			<div id="pgd-ui-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<ul class="subsubsub" id="pgd-hl-filter-tabs">
				<li><a href="#" class="current" data-category="all">Tất cả</a> |</li>
				<li><a href="#" data-category="chi_tieu">Chỉ tiêu phát triển</a> |</li>
				<li><a href="#" data-category="thanh_tuu">Thành tựu nổi bật</a> |</li>
				<li><a href="#" data-category="hoat_dong">Hoạt động tiêu biểu</a></li>
			</ul>

			<table class="wp-list-table widefat fixed striped table-view-list pgd-banner-table" style="margin-top:12px;">
				<thead>
					<tr>
						<th scope="col" class="manage-column" style="width:3%;text-align:center;" title="Kéo để sắp xếp"></th>
						<th scope="col" class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th scope="col" class="manage-column" style="width:16%;">Phân loại</th>
						<th scope="col" class="manage-column column-primary" style="width:36%;">Tiêu đề &amp; Mô tả</th>
						<th scope="col" class="manage-column" style="width:18%;">Giá trị / Số liệu</th>
						<th scope="col" class="manage-column" style="width:10%;">Hình ảnh</th>
						<th scope="col" class="manage-column" style="width:12%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-highlights-tbody">
					<tr><td colspan="7">Đang tải thông tin nổi bật...</td></tr>
				</tbody>
			</table>

			<div id="pgd-hl-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:780px;width:calc(100% - 32px);">
					<div class="pgd-modal-header">
						<h2 id="pgd-hl-modal-title">Thêm thông tin nổi bật</h2>
						<button type="button" class="pgd-modal-close pgd-hl-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-hl-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-hl-id" value="" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row"><label for="pgd-hl-category">Phân loại <span class="required">*</span></label></th>
									<td>
										<select id="pgd-hl-category">
											<option value="chi_tieu">Chỉ tiêu phát triển</option>
											<option value="thanh_tuu">Thành tựu nổi bật</option>
											<option value="hoat_dong">Hoạt động tiêu biểu</option>
										</select>
										<label style="margin-left:14px;">
											<input type="checkbox" id="pgd-hl-active" checked /> Hiển thị trên trang chủ
										</label>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-hl-title">Tiêu đề <span class="required">*</span></label></th>
									<td><input type="text" id="pgd-hl-title" class="regular-text" required placeholder="VD: Tỷ lệ hộ sử dụng nước sạch" /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-hl-metric">Giá trị / Số liệu (tuỳ chọn)</label></th>
									<td><input type="text" id="pgd-hl-metric" class="regular-text" placeholder="VD: 98.5% hoặc Giải Nhất cấp tỉnh" /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-hl-desc">Mô tả chi tiết</label></th>
									<td><textarea id="pgd-hl-desc" class="large-text" rows="3"></textarea></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-hl-image">Hình ảnh minh hoạ</label></th>
									<td>
										<input type="text" id="pgd-hl-image" class="regular-text" placeholder="URL hình ảnh..." />
										<button type="button" class="button" id="pgd-hl-upload">Chọn ảnh</button>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-hl-link">Liên kết chi tiết (tuỳ chọn)</label></th>
									<td><input type="text" id="pgd-hl-link" class="regular-text" placeholder="/tin-tuc/... hoặc https://..." /></td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-hl-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu thông tin nổi bật</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * UC 6: Quản lý Liên kết (Native WP List Table UI).
	 */
	public function render_links_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Quản lý Liên kết', 'be-discovery-phu-giao' ); ?></h1>
			<a href="#" class="page-title-action" id="pgd-add-link-btn"><?php esc_html_e( 'Thêm Liên kết', 'be-discovery-phu-giao' ); ?></a>
			<hr class="wp-header-end">

			<div id="pgd-ui-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<table class="wp-list-table widefat fixed striped table-view-list pgd-banner-table" style="margin-top:12px;">
				<thead>
					<tr>
						<th scope="col" class="manage-column" style="width:3%;text-align:center;" title="Kéo để sắp xếp"></th>
						<th scope="col" class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th scope="col" class="manage-column column-primary" style="width:28%;">Tiêu đề</th>
						<th scope="col" class="manage-column" style="width:36%;">URL</th>
						<th scope="col" class="manage-column" style="width:15%;">Nhóm</th>
						<th scope="col" class="manage-column" style="width:13%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-links-tbody"></tbody>
			</table>

			<div id="pgd-link-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:860px;width:calc(100% - 32px);">
					<div class="pgd-modal-header">
						<h2 id="pgd-link-form-title">Thêm / Sửa Liên kết</h2>
						<button type="button" class="pgd-modal-close pgd-link-close" aria-label="Đóng">&times;</button>
					</div>
					<form id="pgd-link-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-link-id" />
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row"><label for="pgd-link-title">Tên website / cổng <span class="required">*</span></label></th>
									<td><input type="text" id="pgd-link-title" class="regular-text" required /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-link-group">Nhóm</label></th>
									<td>
										<select id="pgd-link-group">
											<option value="portal">Cổng thông tin</option>
											<option value="website">Website liên kết</option>
											<option value="social">Mạng xã hội</option>
										</select>
									</td>
								</tr>
								<tr id="pgd-link-url-row">
									<th scope="row"><label for="pgd-link-url">URL <span class="required">*</span></label></th>
									<td><input type="text" id="pgd-link-url" class="regular-text" required placeholder="https://..." /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-link-icon">Biểu tượng</label></th>
									<td>
										<select id="pgd-link-icon">
											<option value="landmark">Dịch vụ công</option>
											<option value="message">Phản ánh kiến nghị</option>
											<option value="folder">Giải quyết TTHC</option>
											<option value="globe">Website</option>
											<option value="facebook">Facebook</option>
											<option value="instagram">Instagram</option>
											<option value="youtube">YouTube</option>
											<option value="tiktok">TikTok</option>
											<option value="zalo">Zalo</option>
											<option value="twitter">X / Twitter</option>
											<option value="linkedin">LinkedIn</option>
											<option value="telegram">Telegram</option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-link-desc">Mô tả</label></th>
									<td><input type="text" id="pgd-link-desc" class="large-text" /></td>
								</tr>
								<tr>
									<th scope="row">Đường dẫn con (tùy chọn)</th>
									<td>
										<div id="pgd-link-sublinks-list" style="display:flex;flex-direction:column;gap:8px;margin-bottom:8px;"></div>
										<button type="button" id="pgd-add-sublink" class="button">+ Thêm đường dẫn con</button>
									</td>
								</tr>
								<tr>
									<th scope="row">Trạng thái</th>
									<td><label><input type="checkbox" id="pgd-link-active" checked /> Kích hoạt</label></td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-link-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu Liên kết</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * UC II.1.7: Quản lý Thư viện (Ảnh, video, tài liệu, tệp đính kèm) -> FE UC I.1.8 Hình ảnh địa phương.
	 */
	public function render_library_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý hình ảnh địa phương</h1>
			<a href="#" id="pgd-lib-add-btn" class="page-title-action">Thêm tư liệu mới</a>
			<hr class="wp-header-end">
			<p class="description">Quản lý ảnh, video, tài liệu và tệp đính kèm về văn hóa, đời sống, cảnh quan xã Phú Giáo hiển thị tại mục <strong>Hình ảnh địa phương</strong> trên Cổng thông tin.</p>

			<ul class="subsubsub" id="pgd-lib-type-tabs">
				<li><a href="#" class="current" data-type="all">Tất cả <span class="count">(0)</span></a> |</li>
				<li><a href="#" data-type="image">Hình ảnh <span class="count">(0)</span></a> |</li>
				<li><a href="#" data-type="video">Video <span class="count">(0)</span></a> |</li>
				<li><a href="#" data-type="document">Tài liệu / Tệp đính kèm <span class="count">(0)</span></a></li>
			</ul>

			<div class="tablenav top" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:10px 0;">
				<select id="pgd-lib-filter-cat">
					<option value="all">Tất cả chủ đề</option>
					<option value="landscape">Cảnh quan &amp; Thiên nhiên</option>
					<option value="culture">Văn hóa &amp; Lễ hội</option>
					<option value="life">Đời sống nhân dân</option>
					<option value="heritage">Di tích &amp; Lịch sử</option>
					<option value="document">Tài liệu &amp; Ấn phẩm</option>
				</select>
				<input type="search" id="pgd-lib-search" placeholder="Tìm tiêu đề, địa điểm, địa bàn..." style="min-width:240px;" />
				<button type="button" id="pgd-lib-btn-filter" class="button">Lọc</button>
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th style="width:90px;">Xem trước</th>
						<th>Tiêu đề &amp; Mô tả</th>
						<th style="width:120px;">Loại</th>
						<th style="width:160px;">Chủ đề</th>
						<th style="width:150px;">Địa bàn / Địa điểm</th>
						<th style="width:100px;">Ngày</th>
						<th style="width:90px;">Hiển thị</th>
					</tr>
				</thead>
				<tbody id="pgd-lib-tbody">
					<tr><td colspan="7">Đang tải dữ liệu thư viện...</td></tr>
				</tbody>
			</table>

			<div id="pgd-lib-modal" class="pgd-modal" style="display:none;">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:780px;width:calc(100% - 32px);">
					<div class="pgd-modal-header">
						<h2 id="pgd-lib-modal-title">Thêm tư liệu thư viện</h2>
						<button type="button" class="pgd-modal-close">&times;</button>
					</div>
					<form id="pgd-lib-form" style="padding:8px 24px 20px;max-height:calc(90vh - 64px);overflow-y:auto;">
						<input type="hidden" id="pgd-lib-id" value="" />
						<table class="form-table">
							<tbody>
								<tr>
									<th scope="row"><label for="pgd-lib-type">Loại tư liệu</label></th>
									<td>
										<select id="pgd-lib-type">
											<option value="image">Hình ảnh</option>
											<option value="video">Video</option>
											<option value="document">Tài liệu / Tệp đính kèm</option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-category">Chủ đề</label></th>
									<td>
										<select id="pgd-lib-category">
											<option value="landscape">Cảnh quan &amp; Thiên nhiên</option>
											<option value="culture">Văn hóa &amp; Lễ hội</option>
											<option value="life">Đời sống nhân dân</option>
											<option value="heritage">Di tích &amp; Lịch sử</option>
											<option value="document">Tài liệu &amp; Ấn phẩm</option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-title">Tiêu đề *</label></th>
									<td><input type="text" id="pgd-lib-title" class="large-text" required /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-desc">Mô tả nội dung</label></th>
									<td><textarea id="pgd-lib-desc" class="large-text" rows="3"></textarea></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-file-url">URL Tệp chính (Ảnh / Video / PDF)</label></th>
									<td>
										<div style="display:flex;gap:8px;align-items:center;">
											<input type="text" id="pgd-lib-file-url" class="large-text" style="flex:1;min-width:0;" placeholder="https://... hoặc chọn từ Media" />
											<button type="button" class="button pgd-lib-pick" style="min-width:110px;text-align:center;flex-shrink:0;" data-target="#pgd-lib-file-url">Chọn Media</button>
										</div>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-thumb-url">Ảnh đại diện (nếu là Video/Tài liệu)</label></th>
									<td>
										<div style="display:flex;gap:8px;align-items:center;">
											<input type="text" id="pgd-lib-thumb-url" class="large-text" style="flex:1;min-width:0;" placeholder="Tự lấy từ ảnh nếu để trống" />
											<button type="button" class="button pgd-lib-pick" style="min-width:110px;text-align:center;flex-shrink:0;" data-target="#pgd-lib-thumb-url">Chọn Ảnh</button>
										</div>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-attach-url">Tệp đính kèm bổ sung</label></th>
									<td>
										<div style="display:flex;gap:8px;align-items:center;">
											<input type="text" id="pgd-lib-attach-url" class="large-text" style="flex:1;min-width:0;" placeholder="Tài liệu PDF/Word/ZIP đính kèm (nếu có)" />
											<button type="button" class="button pgd-lib-pick" style="min-width:110px;text-align:center;flex-shrink:0;" data-target="#pgd-lib-attach-url">Chọn Tệp</button>
										</div>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-location">Địa điểm</label></th>
									<td><input type="text" id="pgd-lib-location" class="regular-text" placeholder="VD: Quảng trường Phước Thành" /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-area">Địa bàn (Ấp/Thôn)</label></th>
									<td><input type="text" id="pgd-lib-area" class="regular-text" placeholder="VD: Ấp 1, Ấp Tam Lập..." /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-author">Tác giả / Nguồn</label></th>
									<td><input type="text" id="pgd-lib-author" class="regular-text" value="UBND Xã Phú Giáo" /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-date">Ngày ghi nhận</label></th>
									<td><input type="date" id="pgd-lib-date" /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-lib-order">Thứ tự hiển thị</label></th>
									<td><input type="number" id="pgd-lib-order" value="0" style="width:90px;" /></td>
								</tr>
								<tr>
									<th scope="row">Đường dẫn con (tùy chọn)</th>
									<td>
										<div id="pgd-link-sublinks-list" style="display:flex;flex-direction:column;gap:8px;margin-bottom:8px;"></div>
										<button type="button" id="pgd-add-sublink" class="button">+ Thêm đường dẫn con</button>
									</td>
								</tr>
								<tr>
									<th scope="row">Trạng thái</th>
									<td><label><input type="checkbox" id="pgd-lib-active" checked /> Công khai trên Cổng thông tin</label></td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-modal-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu tư liệu</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_map_hub_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap pgd-wrap">
			<h1 class="wp-heading-inline">Quản lý khối Bản đồ số 360°</h1>
			<a href="#" id="pgd-mh-add-btn" class="page-title-action">+ Thêm thẻ mới</a>
			<hr class="wp-header-end">

			<div id="pgd-ui-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="card" style="max-width:100%;margin-bottom:20px;padding:16px 20px;">
				<h2 style="margin-top:0;">1. Ảnh nền &amp; Phụ đề khối Bản đồ số 360°</h2>
				<p class="description" style="margin-top:0;">Tiêu đề chính (<code>Bản đồ số 360°</code>) quản lý tại mục <strong>Khối nội dung trang chủ</strong>. Tại đây bạn chỉnh sửa dòng phụ đề và ảnh nền hiển thị phía sau bản đồ.</p>
				<form id="pgd-mh-general-form">
					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="pgd-mh-subtitle">Dòng phụ đề</label></th>
								<td>
									<input type="text" id="pgd-mh-subtitle" class="regular-text" style="width:100%;max-width:520px;" placeholder="Khám phá – Kết nối – Trải nghiệm" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-mh-bg">Ảnh nền khối</label></th>
								<td>
									<div style="display:flex;gap:8px;align-items:center;max-width:680px;">
										<input type="text" id="pgd-mh-bg" class="regular-text" style="flex:1;min-width:0;" placeholder="/images/hero-phu-giao-nature.jpg hoặc chọn từ Media" />
										<button type="button" id="pgd-mh-bg-upload" class="button">Chọn ảnh từ Media</button>
									</div>
									<div id="pgd-mh-bg-preview" style="margin-top:10px;display:none;">
										<img src="" alt="Preview nền" style="max-width:340px;max-height:130px;object-fit:cover;border-radius:6px;border:1px solid #dcdcde;" />
									</div>
								</td>
							</tr>
						</tbody>
					</table>
					<p class="submit" style="margin-top:8px;padding-top:0;">
						<button type="submit" class="button button-primary">Lưu ảnh nền &amp; phụ đề</button>
					</p>
				</form>
			</div>

			<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
				<h2 style="margin:0;">2. Danh sách các thẻ danh mục hai bên (kéo thả để đổi thứ tự)</h2>
				<div style="display:flex;gap:8px;">
					<button type="button" id="pgd-mh-save-order" class="button button-primary">Lưu thứ tự thẻ</button>
					<button type="button" id="pgd-mh-reset-btn" class="button">Khôi phục mặc định 8 thẻ</button>
				</div>
			</div>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:44px;">Kéo</th>
						<th style="width:90px;">Vị trí cột</th>
						<th style="width:240px;">Nhãn &amp; Tiêu đề thẻ</th>
						<th style="width:150px;">Lớp bản đồ</th>
						<th>Đường dẫn (Link)</th>
						<th style="width:95px;">Màu sắc</th>
						<th style="width:90px;">Hiển thị</th>
						<th style="width:120px;">Thao tác</th>
					</tr>
				</thead>
				<tbody id="pgd-mh-tbody">
					<tr><td colspan="8">Đang tải danh sách thẻ...</td></tr>
				</tbody>
			</table>

			<div id="pgd-mh-modal" class="pgd-modal" style="display:none;">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog" style="max-width:640px;">
					<div class="pgd-modal-header">
						<h2 id="pgd-mh-modal-title">Thêm thẻ danh mục</h2>
						<button type="button" class="pgd-mh-close">&times;</button>
					</div>
					<form id="pgd-mh-card-form" class="pgd-modal-body">
						<input type="hidden" id="pgd-mh-card-index" value="-1" />
						<input type="hidden" id="pgd-mh-card-id" value="" />
						<table class="form-table">
							<tbody>
								<tr>
									<th scope="row"><label for="pgd-mh-card-badge">Nhãn trên (chữ hoa) *</label></th>
									<td><input type="text" id="pgd-mh-card-badge" class="large-text" placeholder="VD: ĐỊA GIỚI HÀNH CHÍNH, Y TẾ..." required /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-mh-card-title">Tiêu đề thẻ *</label></th>
									<td><input type="text" id="pgd-mh-card-title" class="large-text" placeholder="VD: 17 ấp xã Phú Giáo, Cơ sở y tế & Sức khỏe..." required /></td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-mh-card-side">Vị trí hiển thị</label></th>
									<td>
										<select id="pgd-mh-card-side">
											<option value="left">Cột bên trái bản đồ</option>
											<option value="right">Cột bên phải bản đồ</option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-mh-card-layer">Lớp điểm hiển thị trên bản đồ</label></th>
									<td>
										<select id="pgd-mh-card-layer">
											<option value="">Đang tải lớp bản đồ...</option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-mh-card-icon">Biểu tượng (Icon)</label></th>
									<td>
										<select id="pgd-mh-card-icon">
											<option value="map">Bản đồ (Map)</option>
											<option value="landmark">Cơ quan / Di tích (Landmark)</option>
											<option value="heart">Y tế (HeartPulse)</option>
											<option value="graduation">Giáo dục (GraduationCap)</option>
											<option value="building">Doanh nghiệp (Building2)</option>
											<option value="culture">Văn hóa (Landmark)</option>
											<option value="trees">Cảnh quan / Cây xanh (Trees)</option>
											<option value="store">Chợ / Thương mại (Store)</option>
											<option value="compass">Khám phá (Compass)</option>
											<option value="utensils">Ẩm thực (Utensils)</option>
											<option value="bed">Lưu trú (Bed)</option>
											<option value="leaf">Nông sản / OCOP (Leaf)</option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-mh-card-theme">Màu sắc chủ đạo</label></th>
									<td>
										<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
											<input type="color" id="pgd-mh-card-theme" value="#059669" style="width:46px;height:36px;padding:2px;border:1px solid #8c8f94;border-radius:4px;cursor:pointer;background:#fff;" />
											<code id="pgd-mh-card-theme-hex">#059669</code>
										</div>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="pgd-mh-card-href">Đường dẫn khi bấm vào (Link) *</label></th>
									<td>
										<input type="text" id="pgd-mh-card-href" class="large-text" placeholder="Nhập đường dẫn" required />
									</td>
								</tr>
								<tr>
									<th scope="row">Trạng thái</th>
									<td><label><input type="checkbox" id="pgd-mh-card-active" checked /> Hiển thị thẻ này trên trang chủ</label></td>
								</tr>
							</tbody>
						</table>
						<div class="pgd-modal-footer">
							<button type="button" class="button pgd-mh-close">Hủy</button>
							<button type="submit" class="button button-primary">Lưu thẻ</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_footer_page() {
		if ( ! current_user_can( 'pgd_cap_ui_manage' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'be-discovery-phu-giao' ) );
		}
		?>
		<div class="wrap pgd-wrap">
			<div id="pgd-ft-list-view">
				<h1 class="wp-heading-inline">Quản lý Chân trang</h1>
				<a href="#" id="pgd-ft-add-col" class="page-title-action">+ Thêm khối cột mới</a>
				<hr class="wp-header-end">

				<div id="pgd-ui-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

				<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin:12px 0 10px;">
					<p class="description" style="margin:0;">Click vào tên khối để vào trang chi tiết chỉnh sửa. Kéo thả để đổi thứ tự các khối.</p>
					<div style="display:flex;gap:8px;">
						<button type="button" id="pgd-ft-save-list" class="button button-primary">Lưu thứ tự &amp; hiển thị</button>
						<button type="button" id="pgd-ft-reset" class="button">Khôi phục mặc định</button>
					</div>
				</div>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th style="width:44px;">Kéo</th>
							<th style="width:52px;">STT</th>
							<th>Tiêu đề</th>
							<th style="width:160px;">Loại khối</th>
							<th style="width:240px;">Nội dung tóm tắt</th>
							<th style="width:95px;">Hiển thị</th>
						</tr>
					</thead>
					<tbody id="pgd-ft-tbody">
						<tr><td colspan="6">Đang tải danh sách khối chân trang...</td></tr>
					</tbody>
				</table>

				<form id="pgd-footer-bg-form" class="card" style="max-width:920px;padding:16px 20px;margin-top:20px;">
					<h2 style="margin-top:0;">Ảnh nền &amp; Dòng bản quyền chân trang</h2>
					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="pgd-ft-bg">Ảnh nền chân trang</label></th>
								<td>
									<div style="display:flex;gap:8px;align-items:center;max-width:620px;">
										<input type="text" id="pgd-ft-bg" class="regular-text" style="flex:1;min-width:0;" placeholder="/images/hero-phu-giao-sunrise-field.jpg" />
										<button type="button" id="pgd-ft-bg-upload" class="button">Chọn ảnh từ Media</button>
									</div>
									<div id="pgd-ft-bg-preview" style="margin-top:10px;display:none;">
										<img src="" alt="Preview nền chân trang" style="max-width:340px;max-height:120px;object-fit:cover;border-radius:6px;border:1px solid #dcdcde;" />
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-ft-copyright">Dòng bản quyền dưới cùng</label></th>
								<td><input type="text" id="pgd-ft-copyright" class="regular-text" style="width:100%;max-width:520px;" placeholder="© 2026 Xã Phú Giáo · Cổng Thông Tin Số." /></td>
							</tr>
						</tbody>
					</table>
					<p class="submit" style="margin-top:6px;padding-top:0;">
						<button type="submit" class="button button-primary">Lưu ảnh nền &amp; bản quyền</button>
					</p>
				</form>
			</div>

			<div id="pgd-ft-detail-view" style="display:none;">
				<h1 class="wp-heading-inline" id="pgd-ft-detail-heading">Chi tiết khối chân trang</h1>
				<a href="#" id="pgd-ft-back-list" class="page-title-action">&larr; Quay lại danh sách khối</a>
				<hr class="wp-header-end">

				<form id="pgd-ft-detail-form" class="card" style="max-width:860px;padding:18px 22px;margin-top:14px;">
					<input type="hidden" id="pgd-ft-detail-idx" value="-1" />
					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="pgd-ft-detail-title">Tiêu đề khối *</label></th>
								<td><input type="text" id="pgd-ft-detail-title" class="regular-text" style="width:100%;max-width:460px;" required /></td>
							</tr>
							<tr>
								<th scope="row">Trạng thái</th>
								<td><label><input type="checkbox" id="pgd-ft-detail-vis" checked /> Hiển thị khối này ở chân trang</label></td>
							</tr>
						</tbody>
						<tbody id="pgd-ft-detail-admin-fields" style="display:none;">
							<tr>
								<th scope="row"><label for="pgd-ft-agency">Cơ quan chủ quản</label></th>
								<td><input type="text" id="pgd-ft-agency" class="regular-text" style="width:100%;max-width:460px;" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-ft-unit">Chịu trách nhiệm chính</label></th>
								<td><input type="text" id="pgd-ft-unit" class="regular-text" style="width:100%;max-width:460px;" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-ft-address">Địa chỉ</label></th>
								<td><input type="text" id="pgd-ft-address" class="regular-text" style="width:100%;max-width:520px;" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-ft-phone">Điện thoại</label></th>
								<td><input type="text" id="pgd-ft-phone" class="regular-text" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="pgd-ft-website">Website</label></th>
								<td><input type="text" id="pgd-ft-website" class="regular-text" /></td>
							</tr>
						</tbody>
						<tbody id="pgd-ft-detail-links-fields" style="display:none;">
							<tr>
								<th scope="row">Danh sách đường dẫn</th>
								<td>
									<div id="pgd-ft-detail-links-list" style="display:flex;flex-direction:column;gap:8px;margin-bottom:10px;"></div>
									<button type="button" id="pgd-ft-detail-add-link" class="button">+ Thêm đường dẫn</button>
								</td>
							</tr>
						</tbody>
					</table>
					<p class="submit" style="display:flex;gap:10px;align-items:center;">
						<button type="submit" class="button button-primary">Lưu thay đổi</button>
						<button type="button" id="pgd-ft-detail-cancel" class="button">Hủy</button>
					</p>
				</form>
			</div>
		</div>
		<?php
	}

	public function render_about_us_page() {
		$data = PGD_About_Us_Repository::get();
		$rest_base = esc_url_raw( rest_url( 'phu-giao/v1' ) );
		$nonce     = wp_create_nonce( 'wp_rest' );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý trang Về chúng tôi</h1>
			<hr class="wp-header-end">
			<div id="pgd-about-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<form id="pgd-about-form" style="margin-top:14px;">
				<div id="pgd-ab-sections-wrap">
				<div class="postbox pgd-ab-section-box" data-section-key="hero" style="padding:16px 20px;margin-bottom:16px;">
					<h2 style="margin-top:0;padding-bottom:8px;border-bottom:1px solid #dcdcde;display:flex;align-items:center;gap:8px;">
						<span class="dashicons dashicons-menu pgd-ab-drag-handle" style="color:#64748b;cursor:grab;" title="Kéo để đổi vị trí khối"></span>
						<span><span class="pgd-ab-sec-num">1.</span> Banner giới thiệu</span>
					</h2>
					<table class="form-table" role="presentation">
						<tbody>
							<tr><th><label for="pgd-ab-hero-title">Tiêu đề chính</label></th><td><input type="text" id="pgd-ab-hero-title" class="regular-text" value="<?php echo esc_attr( $data['heroTitle'] ); ?>" /></td></tr>
							<tr><th><label for="pgd-ab-hero-desc">Mô tả ngắn</label></th><td><textarea id="pgd-ab-hero-desc" class="large-text" rows="3"><?php echo esc_textarea( $data['heroDescription'] ); ?></textarea></td></tr>
							<tr>
								<th><label for="pgd-ab-hero-img">Ảnh nền Banner</label></th>
								<td>
									<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
										<input type="text" id="pgd-ab-hero-img" class="regular-text" value="<?php echo esc_attr( $data['heroImage'] ); ?>" />
										<button type="button" class="button pgd-ab-pick-media" data-target="#pgd-ab-hero-img">Chọn ảnh</button>
									</div>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="postbox pgd-ab-section-box" data-section-key="intro" style="padding:16px 20px;margin-bottom:16px;">
					<h2 style="margin-top:0;padding-bottom:8px;border-bottom:1px solid #dcdcde;display:flex;align-items:center;gap:8px;">
						<span class="dashicons dashicons-menu pgd-ab-drag-handle" style="color:#64748b;cursor:grab;" title="Kéo để đổi vị trí khối"></span>
						<span><span class="pgd-ab-sec-num">2.</span> Khái quát về xã Phú Giáo</span>
					</h2>
					<table class="form-table" role="presentation">
						<tbody>
							<tr><th><label for="pgd-ab-intro-title">Tiêu đề mục</label></th><td><input type="text" id="pgd-ab-intro-title" class="regular-text" value="<?php echo esc_attr( $data['introTitle'] ); ?>" /></td></tr>
							<tr>
								<th><label for="pgd-ab-intro-img">Ảnh minh họa bên phải</label></th>
								<td>
									<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
										<input type="text" id="pgd-ab-intro-img" class="regular-text" value="<?php echo esc_attr( $data['introImage'] ); ?>" />
										<button type="button" class="button pgd-ab-pick-media" data-target="#pgd-ab-intro-img">Chọn ảnh</button>
									</div>
								</td>
							</tr>
							<tr>
								<th><label for="pgd-ab-intro-p1">Đoạn văn 1</label></th>
								<td><textarea id="pgd-ab-intro-p1" class="large-text" rows="3"><?php echo esc_textarea( $data['introParagraphs'][0] ?? '' ); ?></textarea></td>
							</tr>
							<tr>
								<th><label for="pgd-ab-intro-p2">Đoạn văn 2</label></th>
								<td><textarea id="pgd-ab-intro-p2" class="large-text" rows="3"><?php echo esc_textarea( $data['introParagraphs'][1] ?? '' ); ?></textarea></td>
							</tr>
							<tr>
								<th><label for="pgd-ab-intro-p3">Đoạn văn 3</label></th>
								<td><textarea id="pgd-ab-intro-p3" class="large-text" rows="3"><?php echo esc_textarea( $data['introParagraphs'][2] ?? '' ); ?></textarea></td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="postbox pgd-ab-section-box" data-section-key="stats" style="padding:16px 20px;margin-bottom:16px;">
					<h2 style="margin-top:0;padding-bottom:8px;border-bottom:1px solid #dcdcde;display:flex;align-items:center;gap:8px;">
						<span class="dashicons dashicons-menu pgd-ab-drag-handle" style="color:#64748b;cursor:grab;" title="Kéo để đổi vị trí khối"></span>
						<span><span class="pgd-ab-sec-num">3.</span> Số liệu thống kê cơ bản</span>
					</h2>
					<table class="form-table" role="presentation">
						<tbody>
							<tr><th><label for="pgd-ab-stats-title">Tiêu đề mục</label></th><td><input type="text" id="pgd-ab-stats-title" class="regular-text" value="<?php echo esc_attr( $data['statsTitle'] ); ?>" /></td></tr>
							<tr>
								<th>Dân số toàn xã</th>
								<td>
									<input type="text" id="pgd-ab-pop-val" value="<?php echo esc_attr( $data['populationValue'] ); ?>" style="width:120px;" placeholder="38.812" />
									<input type="text" id="pgd-ab-pop-unit" value="<?php echo esc_attr( $data['populationUnit'] ); ?>" style="width:100px;" placeholder="người" />
									<input type="text" id="pgd-ab-pop-badge" value="<?php echo esc_attr( $data['populationBadge'] ); ?>" style="width:160px;" placeholder="17 ấp dân cư" />
								</td>
							</tr>
							<tr>
								<th>Diện tích tự nhiên</th>
								<td>
									<input type="text" id="pgd-ab-area-val" value="<?php echo esc_attr( $data['areaValue'] ); ?>" style="width:120px;" placeholder="130,8" />
									<input type="text" id="pgd-ab-area-unit" value="<?php echo esc_attr( $data['areaUnit'] ); ?>" style="width:100px;" placeholder="km²" />
									<input type="text" id="pgd-ab-area-badge" value="<?php echo esc_attr( $data['areaBadge'] ); ?>" style="width:160px;" placeholder="Đất đỏ bazan" />
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="postbox pgd-ab-section-box" data-section-key="milestones" style="padding:16px 20px;margin-bottom:16px;">
					<div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid #dcdcde;margin-bottom:12px;">
						<h2 style="margin:0;display:flex;align-items:center;gap:8px;">
							<span class="dashicons dashicons-menu pgd-ab-drag-handle" style="color:#64748b;cursor:grab;" title="Kéo để đổi vị trí khối"></span>
							<span><span class="pgd-ab-sec-num">4.</span> Chặng đường phát triển</span>
						</h2>
						<button type="button" class="button" id="pgd-ab-add-milestone">+ Thêm mốc thời gian</button>
					</div>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:14%;">Giai đoạn</th>
								<th style="width:10%;">Năm ngắn</th>
								<th style="width:26%;">Ảnh minh họa</th>
								<th style="width:42%;">Nội dung mô tả</th>
								<th style="width:8%;text-align:center;">Xóa</th>
							</tr>
						</thead>
						<tbody id="pgd-ab-milestones-tbody">
							<?php foreach ( $data['milestones'] as $m ) : ?>
								<tr class="pgd-ab-ms-row">
									<td><input type="text" class="pgd-ab-ms-year" style="width:100%;" value="<?php echo esc_attr( $m['year'] ?? '' ); ?>" /></td>
									<td><input type="text" class="pgd-ab-ms-short" style="width:100%;" value="<?php echo esc_attr( $m['shortYear'] ?? '' ); ?>" /></td>
									<td><input type="text" class="pgd-ab-ms-img" style="width:100%;" value="<?php echo esc_attr( $m['image'] ?? '' ); ?>" /></td>
									<td><textarea class="pgd-ab-ms-desc" rows="2" style="width:100%;"><?php echo esc_textarea( $m['description'] ?? '' ); ?></textarea></td>
									<td style="text-align:center;"><button type="button" class="button button-link-delete pgd-ab-ms-del">Xóa</button></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				</div>

				<p class="submit" style="display:flex;gap:10px;">
					<button type="submit" class="button button-primary button-large">Lưu trang Về chúng tôi</button>
					<button type="button" id="pgd-ab-reset" class="button button-large">Khôi phục mặc định</button>
				</p>
			</form>
		</div>
		<script>
		jQuery(function($){
			const restBase = <?php echo wp_json_encode( $rest_base ); ?>;
			const nonce = <?php echo wp_json_encode( $nonce ); ?>;
			const savedOrder = <?php echo wp_json_encode( $data['sectionOrder'] ?? array( 'hero', 'intro', 'stats', 'milestones' ) ); ?>;
			const $wrap = $('#pgd-ab-sections-wrap');
			function refreshSectionNumbers() {
				$wrap.find('.pgd-ab-section-box').each(function(idx){
					$(this).find('.pgd-ab-sec-num').text((idx + 1) + '.');
				});
			}
			if (Array.isArray(savedOrder)) {
				savedOrder.forEach((k) => {
					const $el = $wrap.find('.pgd-ab-section-box[data-section-key="' + k + '"]');
					if ($el.length) $wrap.append($el);
				});
			}
			refreshSectionNumbers();
			function showMsg(msg, err) {
				const $n = $('#pgd-about-notice');
				$n.removeClass('notice-success notice-error').addClass(err ? 'notice-error' : 'notice-success').find('p').text(msg);
				$n.show();
				window.scrollTo({ top: 0, behavior: 'smooth' });
			}
			$(document).on('click', '.pgd-ab-pick-media', function(e){
				e.preventDefault();
				const target = $(this).data('target');
				const frame = wp.media({ title: 'Chọn hình ảnh', button: { text: 'Chọn ảnh' }, multiple: false });
				frame.on('select', () => {
					const att = frame.state().get('selection').first().toJSON();
					if (att && att.url) $(target).val(att.url);
				});
				frame.open();
			});
			$('#pgd-ab-add-milestone').on('click', () => {
				$('#pgd-ab-milestones-tbody').append('<tr class="pgd-ab-ms-row"><td><input type="text" class="pgd-ab-ms-year" style="width:100%;" /></td><td><input type="text" class="pgd-ab-ms-short" style="width:100%;" /></td><td><input type="text" class="pgd-ab-ms-img" style="width:100%;" /></td><td><textarea class="pgd-ab-ms-desc" rows="2" style="width:100%;"></textarea></td><td style="text-align:center;"><button type="button" class="button button-link-delete pgd-ab-ms-del">Xóa</button></td></tr>');
			});
			$(document).on('click', '.pgd-ab-ms-del', function(){ $(this).closest('tr').remove(); });
			if ($.fn.sortable) {
				$('#pgd-ab-sections-wrap').sortable({ axis: 'y', handle: '.pgd-ab-drag-handle', cursor: 'grabbing', opacity: 0.9, update: refreshSectionNumbers });
			}
			$('#pgd-about-form').on('submit', function(e){
				e.preventDefault();
				const sectionOrder = [];
				$('#pgd-ab-sections-wrap .pgd-ab-section-box').each(function(){ sectionOrder.push($(this).data('section-key')); });
				const milestones = [];
				$('#pgd-ab-milestones-tbody .pgd-ab-ms-row').each(function(){
					milestones.push({
						year: $(this).find('.pgd-ab-ms-year').val().trim(),
						shortYear: $(this).find('.pgd-ab-ms-short').val().trim(),
						image: $(this).find('.pgd-ab-ms-img').val().trim(),
						description: $(this).find('.pgd-ab-ms-desc').val().trim(),
					});
				});
				const payload = {
					sectionOrder,
					heroTitle: $('#pgd-ab-hero-title').val().trim(),
					heroDescription: $('#pgd-ab-hero-desc').val().trim(),
					heroImage: $('#pgd-ab-hero-img').val().trim(),
					introTitle: $('#pgd-ab-intro-title').val().trim(),
					introImage: $('#pgd-ab-intro-img').val().trim(),
					introParagraphs: [$('#pgd-ab-intro-p1').val().trim(), $('#pgd-ab-intro-p2').val().trim(), $('#pgd-ab-intro-p3').val().trim()].filter(Boolean),
					statsTitle: $('#pgd-ab-stats-title').val().trim(),
					populationValue: $('#pgd-ab-pop-val').val().trim(),
					populationUnit: $('#pgd-ab-pop-unit').val().trim(),
					populationBadge: $('#pgd-ab-pop-badge').val().trim(),
					areaValue: $('#pgd-ab-area-val').val().trim(),
					areaUnit: $('#pgd-ab-area-unit').val().trim(),
					areaBadge: $('#pgd-ab-area-badge').val().trim(),
					milestones,
				};
				$.ajax({ url: restBase + '/about-us', method: 'PUT', contentType: 'application/json', headers: { 'X-WP-Nonce': nonce }, data: JSON.stringify(payload) })
					.done(() => showMsg('Đã lưu trang Về chúng tôi.'))
					.fail(() => showMsg('Lỗi khi lưu dữ liệu.', true));
			});
			$('#pgd-ab-reset').on('click', () => {
				if (!confirm('Khôi phục toàn bộ nội dung mặc định?')) return;
				$.ajax({ url: restBase + '/about-us/reset', method: 'POST', headers: { 'X-WP-Nonce': nonce } })
					.done(() => location.reload())
					.fail(() => showMsg('Lỗi khôi phục.', true));
			});
		});
		</script>
		<?php
	}
}
