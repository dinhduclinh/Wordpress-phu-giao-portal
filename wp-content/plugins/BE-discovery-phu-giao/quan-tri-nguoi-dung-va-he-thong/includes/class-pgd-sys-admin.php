<?php

defined( 'ABSPATH' ) || exit;

class PGD_Sys_Admin {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_menu', array( $this, 'hide_default_users_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'login_init', array( $this, 'redirect_wp_login' ) );
	}

	public function redirect_wp_login() {
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : 'login';
		if ( in_array( $action, array( 'logout', 'lostpassword', 'rp', 'resetpass' ), true ) ) {
			return;
		}
		wp_redirect( '/dang-nhap' );
		exit;
	}

	public function hide_default_users_menu() {
		remove_menu_page( 'users.php' );
	}

	public function register_menus() {
		add_menu_page(
			'Quản trị người dùng và hệ thống',
			'Quản trị hệ thống',
			'pgd_cap_system_manage',
			'pgd-system-users',
			array( $this, 'render_users_page' ),
			'dashicons-shield-alt',
			30
		);
		add_submenu_page( 'pgd-system-users', 'Quản lý tài khoản', 'Quản lý tài khoản', 'pgd_cap_system_manage', 'pgd-system-users', array( $this, 'render_users_page' ) );
		add_submenu_page( 'pgd-system-users', 'Phân quyền chức năng', 'Phân quyền chức năng', 'pgd_cap_system_manage', 'pgd-system-roles', array( $this, 'render_roles_page' ) );
		add_submenu_page( 'pgd-system-users', 'Phân quyền dữ liệu', 'Phân quyền dữ liệu', 'pgd_cap_system_manage', 'pgd-system-scope', array( $this, 'render_scope_page' ) );
		add_submenu_page( 'pgd-system-users', 'Cấu hình hệ thống', 'Cấu hình hệ thống', 'pgd_cap_system_manage', 'pgd-system-settings', array( $this, 'render_settings_page' ) );
		add_submenu_page( 'pgd-system-users', 'Nhật ký thao tác', 'Nhật ký thao tác', 'pgd_cap_system_manage', 'pgd-system-audit', array( $this, 'render_audit_page' ) );
		add_submenu_page( 'pgd-system-users', 'Sao lưu dữ liệu', 'Sao lưu dữ liệu', 'pgd_cap_system_manage', 'pgd-system-backup', array( $this, 'render_backup_page' ) );
		add_submenu_page( 'pgd-system-users', 'Bảo mật hệ thống', 'Bảo mật', 'pgd_cap_system_manage', 'pgd-system-security', array( $this, 'render_security_page' ) );
	}

	public function enqueue_assets( $hook ) {
		$toast_css_ver = @filemtime( PGD_SYS_DIR . 'assets/css/global-toast.css' ) ?: PGD_SYS_VERSION;
		$toast_js_ver  = @filemtime( PGD_SYS_DIR . 'assets/js/global-toast.js' ) ?: PGD_SYS_VERSION;
		wp_enqueue_style( 'pgd-global-toast', PGD_SYS_URL . 'assets/css/global-toast.css', array(), $toast_css_ver );
		wp_enqueue_script( 'pgd-global-toast', PGD_SYS_URL . 'assets/js/global-toast.js', array( 'jquery' ), $toast_js_ver, true );

		if ( false === strpos( $hook, 'pgd-system' ) ) {
			return;
		}
		wp_enqueue_media();
		$css_ver = @filemtime( PGD_SYS_DIR . 'assets/css/admin-sys.css' ) ?: PGD_SYS_VERSION;
		$js_ver  = @filemtime( PGD_SYS_DIR . 'assets/js/admin-sys.js' ) ?: PGD_SYS_VERSION;
		wp_enqueue_style( 'pgd-sys-admin', PGD_SYS_URL . 'assets/css/admin-sys.css', array(), $css_ver );
		wp_enqueue_script( 'pgd-sys-admin', PGD_SYS_URL . 'assets/js/admin-sys.js', array( 'jquery' ), $js_ver, true );
		wp_localize_script(
			'pgd-sys-admin',
			'pgdSysConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	private function shell_start( $id, $title, $desc = '' ) {
		?>
		<div class="wrap pgd-sys-wrap" id="<?php echo esc_attr( $id ); ?>">
			<h1 class="wp-heading-inline"><?php echo esc_html( $title ); ?></h1>
			<hr class="wp-header-end">
			<div id="pgd-sys-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
		<?php
	}

	private function shell_end() {
		echo '</div>';
	}

	public function render_users_page() {
		?>
		<div class="wrap pgd-sys-wrap" id="pgd-sys-users-root">
			<h1 class="wp-heading-inline">Quản lý tài khoản cán bộ</h1>
			<button type="button" id="usr-add-open-btn" class="page-title-action">Thêm tài khoản mới</button>
			<hr class="wp-header-end">
			<div id="pgd-sys-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<div class="pgd-sys-filters">
				<select id="usr-filter-role">
					<option value="all">Tất cả vai trò</option>
					<?php foreach ( PGD_Sys_Repo::ROLE_DEFINITIONS as $slug => $def ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $def['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="usr-filter-status">
					<option value="all">Tất cả trạng thái</option>
					<option value="active">Đang hoạt động</option>
					<option value="locked">Đã khóa</option>
				</select>
				<input type="search" id="usr-filter-search" placeholder="Tìm tên đăng nhập, họ tên, email..." style="flex:1;min-width:260px;max-width:400px;" />
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th style="width:5%;text-align:center;">STT</th>
						<th>Cán bộ &amp; Tài khoản</th>
						<th style="width:24%;">Bộ phận / Liên hệ</th>
						<th style="width:18%;">Vai trò</th>
						<th style="width:14%;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-sys-usr-tbody"><tr><td colspan="5">Đang tải dữ liệu...</td></tr></tbody>
			</table>
			<div id="pgd-sys-usr-pager" class="tablenav bottom" style="display:none;">
				<div class="tablenav-pages"></div>
				<br class="clear">
			</div>

			<div id="pgd-sys-usr-modal" class="pgd-sys-modal" style="display:none;">
				<div class="pgd-sys-modal-box">
					<div class="pgd-sys-modal-head">
						<h2 id="usr-form-title">Thêm tài khoản cán bộ</h2>
						<button type="button" class="pgd-sys-modal-close" aria-label="Đóng">&times;</button>
					</div>
					<div class="pgd-sys-modal-body">
						<div id="usr-modal-err" class="notice notice-error" style="display:none;margin:0 0 12px;"><p></p></div>
						<input type="hidden" id="usr-id" value="0" />
						<div class="pgd-sys-form-grid">
							<p><label for="usr-username">Tên đăng nhập *</label><input type="text" id="usr-username" class="widefat" placeholder="Nhập tên đăng nhập..." /></p>
							<p><label for="usr-name">Họ và tên *</label><input type="text" id="usr-name" class="widefat" placeholder="Nhập họ và tên..." /></p>
							<p><label for="usr-email">Email *</label><input type="email" id="usr-email" class="widefat" placeholder="canbo@phugiao.gov.vn" /></p>
							<p><label for="usr-phone">Số điện thoại</label><input type="text" id="usr-phone" class="widefat" placeholder="Nhập số điện thoại..." /></p>
							<p><label for="usr-dept">Bộ phận / Phòng ban</label><input type="text" id="usr-dept" class="widefat" placeholder="vd: Văn phòng UBND ..." /></p>
							<p>
								<label for="usr-hamlet-area">Ấp phụ trách (bắt buộc với Trưởng ấp)</label>
								<select id="usr-hamlet-area" class="widefat">
									<option value="">Chọn ấp phụ trách</option>
									<?php foreach ( PGD_Feedback_Repo::get_area_options() as $area_option ) : ?>
										<?php if ( 'Khu vực khác' !== $area_option ) : ?>
											<option value="<?php echo esc_attr( $area_option ); ?>"><?php echo esc_html( $area_option ); ?></option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
							</p>
                            <p><label for="usr-pos">Chức vụ</label><input type="text" id="usr-pos" class="widefat" placeholder="Chuyên viên" /></p>
							<p>
								<label for="usr-role">Vai trò chức năng</label>
								<select id="usr-role" class="widefat">
									<?php foreach ( PGD_Sys_Repo::ROLE_DEFINITIONS as $slug => $def ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $def['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<p>
								<label for="usr-status">Trạng thái</label>
								<select id="usr-status" class="widefat">
									<option value="active">Đang hoạt động</option>
									<option value="locked">Khóa tài khoản</option>
								</select>
							</p>
						</div>
						<div id="usr-pw-section" class="pgd-sys-form-grid">
							<p><label for="usr-password">Mật khẩu *</label><input type="password" id="usr-password" class="widefat" autocomplete="new-password" placeholder="Nhập mật khẩu..." /></p>
							<p><label for="usr-password-confirm">Nhập lại mật khẩu *</label><input type="password" id="usr-password-confirm" class="widefat" autocomplete="new-password" placeholder="Nhập lại mật khẩu..." /></p>
						</div>
					</div>
					<div class="pgd-sys-modal-foot">
						<button type="button" class="button pgd-sys-modal-close">Hủy</button>
						<button type="button" id="usr-save-btn" class="button button-primary">Lưu tài khoản</button>
					</div>
				</div>
			</div>

			<div id="pgd-sys-pw-modal" class="pgd-sys-modal" style="display:none;">
				<div class="pgd-sys-modal-box" style="max-width:460px;">
					<div class="pgd-sys-modal-head">
						<h2 id="pw-form-title">Đổi mật khẩu</h2>
						<button type="button" class="pgd-sys-modal-close" aria-label="Đóng">&times;</button>
					</div>
					<div class="pgd-sys-modal-body">
						<div id="pw-modal-err" class="notice notice-error" style="display:none;margin:0 0 12px;"><p></p></div>
						<input type="hidden" id="pw-user-id" value="0" />
						<p><label for="pw-new">Mật khẩu mới *</label><input type="password" id="pw-new" class="widefat" autocomplete="new-password" placeholder="Nhập mật khẩu mới..." /></p>
						<p><label for="pw-confirm">Nhập lại mật khẩu mới *</label><input type="password" id="pw-confirm" class="widefat" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới..." /></p>
					</div>
					<div class="pgd-sys-modal-foot">
						<button type="button" class="button pgd-sys-modal-close">Hủy</button>
						<button type="button" id="pw-save-btn" class="button button-primary">Cập nhật mật khẩu</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_roles_page() {
		$this->shell_start( 'pgd-sys-roles-root', 'Phân quyền chức năng', 'Cấu hình quyền thao tác chi tiết cho 7 vai trò, gồm Cán bộ tiếp nhận, Trưởng ấp và Chính quyền.' );
		?>
		<table class="wp-list-table widefat fixed striped table-view-list" id="pgd-sys-roles-table" style="margin-top:14px;">
			<thead><tr id="pgd-sys-roles-head"><th>Chức năng hệ thống</th></tr></thead>
			<tbody id="pgd-sys-roles-tbody"></tbody>
		</table>
		<p style="margin-top:14px;"><button type="button" id="roles-save-btn" class="button button-primary button-large">Lưu ma trận phân quyền</button></p>
		<?php
		$this->shell_end();
	}

	public function render_scope_page() {
		$this->shell_start( 'pgd-sys-scope-root', 'Phân quyền dữ liệu', 'Giới hạn phạm vi dữ liệu theo lĩnh vực phản ánh và chuyên mục mà từng cán bộ được xem và xử lý.' );
		?>
		<div class="pgd-sys-grid-2">
			<div class="pgd-sys-card">
				<h2>Chọn cán bộ cần phân quyền dữ liệu</h2>
				<p>
					<select id="scope-user-select" class="widefat"></select>
				</p>
				<p>
					<label><input type="checkbox" id="scope-all-access" /> <strong>Toàn quyền xem tất cả dữ liệu</strong></label>
				</p>
				<div id="scope-detail-boxes">
					<h3>Lĩnh vực phản ánh phụ trách</h3>
					<div class="pgd-sys-check-grid">
						<?php foreach ( PGD_Sys_Repo::DATA_SCOPE_FIELDS as $k => $v ) : ?>
							<label><input type="checkbox" class="scope-field-cb" value="<?php echo esc_attr( $k ); ?>" /> <?php echo esc_html( $v ); ?></label>
						<?php endforeach; ?>
					</div>

					<h3>Chuyên mục tin bài / văn bản phụ trách</h3>
					<div class="pgd-sys-check-grid">
						<?php foreach ( PGD_Sys_Repo::DATA_SCOPE_CATEGORIES as $k => $v ) : ?>
							<label><input type="checkbox" class="scope-cat-cb" value="<?php echo esc_attr( $k ); ?>" /> <?php echo esc_html( $v ); ?></label>
						<?php endforeach; ?>
					</div>

				</div>
				<p style="margin-top:14px;"><button type="button" id="scope-save-btn" class="button button-primary">Lưu phân quyền dữ liệu</button></p>
			</div>

			<div class="pgd-sys-card">
				<h2>Tổng quan phạm vi dữ liệu cán bộ</h2>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th>Cán bộ</th>
							<th style="width:110px;">Vai trò</th>
							<th>Phạm vi dữ liệu</th>
						</tr>
					</thead>
					<tbody id="scope-summary-tbody"></tbody>
				</table>
			</div>
		</div>
		<?php
		$this->shell_end();
	}

	public function render_settings_page() {
		$this->shell_start( 'pgd-sys-settings-root', 'Cấu hình hệ thống', 'Logo, tên xã, thông tin liên hệ, email công vụ và cấu hình tìm kiếm.' );
		?>
		<div class="pgd-sys-grid-2">
			<div class="pgd-sys-card">
				<h2>Thông tin đơn vị &amp; Liên hệ</h2>
				<table class="form-table">
					<tr><th><label for="cfg-site-name">Tên Cổng thông tin</label></th><td><input type="text" id="cfg-site-name" class="regular-text" /></td></tr>
					<tr><th><label for="cfg-commune-name">Tên đơn vị / Xã</label></th><td><input type="text" id="cfg-commune-name" class="regular-text" /></td></tr>
					<tr><th><label for="cfg-frontend-url">Địa chỉ Website cổng thông tin</label></th><td><input type="url" id="cfg-frontend-url" class="regular-text" placeholder="https://phugiao.gov.vn" /></td></tr>
					<tr><th><label for="cfg-slogan">Khẩu hiệu</label></th><td><input type="text" id="cfg-slogan" class="regular-text" /></td></tr>
					<tr>
						<th><label for="cfg-logo-url">Logo đơn vị</label></th>
						<td>
							<div style="display:flex;gap:8px;align-items:center;">
								<input type="text" id="cfg-logo-url" class="regular-text" />
								<button type="button" class="button pgd-pick-media" data-target="#cfg-logo-url">Chọn ảnh</button>
							</div>
						</td>
					</tr>
					<tr><th><label for="cfg-address">Địa chỉ trụ sở</label></th><td><input type="text" id="cfg-address" class="large-text" /></td></tr>
					<tr><th><label for="cfg-hotline">Đường dây nóng / SĐT</label></th><td><input type="text" id="cfg-hotline" class="regular-text" /></td></tr>
					<tr><th><label for="cfg-email">Email công vụ</label></th><td><input type="email" id="cfg-email" class="regular-text" /></td></tr>
					<tr><th><label for="cfg-hours">Giờ làm việc</label></th><td><input type="text" id="cfg-hours" class="large-text" /></td></tr>
				</table>
			</div>

			<div class="pgd-sys-card">
				<h2>Cấu hình SEO &amp; Chia sẻ mạng xã hội</h2>
				<table class="form-table">
					<tr><th><label for="cfg-seo-title">Tiêu đề trang mặc định</label></th><td><input type="text" id="cfg-seo-title" class="large-text" /></td></tr>
					<tr><th><label for="cfg-seo-desc">Mô tả tìm kiếm</label></th><td><textarea id="cfg-seo-desc" rows="4" class="large-text"></textarea></td></tr>
					<tr><th><label for="cfg-seo-kw">Từ khóa tìm kiếm</label></th><td><input type="text" id="cfg-seo-kw" class="large-text" /></td></tr>
					<tr>
						<th><label for="cfg-og-img">Ảnh chia sẻ mạng xã hội</label></th>
						<td>
							<div style="display:flex;gap:8px;align-items:center;">
								<input type="text" id="cfg-og-img" class="regular-text" />
								<button type="button" class="button pgd-pick-media" data-target="#cfg-og-img">Chọn ảnh</button>
							</div>
						</td>
					</tr>
				</table>
				<p><button type="button" id="cfg-sys-save-btn" class="button button-primary button-large">Lưu cấu hình hệ thống</button></p>
			</div>
		</div>
		<?php
		$this->shell_end();
	}

	public function render_audit_page() {
		$this->shell_start( 'pgd-sys-audit-root', 'Nhật ký thao tác hệ thống', 'Theo dõi lịch sử đăng nhập, tạo, cập nhật, xóa, duyệt, xuất bản, sao lưu và thay đổi cấu hình.' );
		?>
		<div class="pgd-sys-filters">
			<select id="aud-filter-action">
				<option value="all">Tất cả hành động</option>
				<option value="login">Đăng nhập</option>
				<option value="login_failed">Đăng nhập thất bại</option>
				<option value="create">Tạo mới</option>
				<option value="update">Cập nhật</option>
				<option value="delete">Xóa</option>
				<option value="approve">Duyệt</option>
				<option value="publish">Xuất bản</option>
				<option value="lock">Khóa/Mở khóa</option>
				<option value="backup">Sao lưu</option>
				<option value="restore">Phục hồi</option>
				<option value="config">Cấu hình</option>
			</select>
			<select id="aud-filter-module">
				<option value="all">Tất cả phân hệ</option>
				<option value="auth">Đăng nhập</option>
				<option value="users">Tài khoản</option>
				<option value="roles">Phân quyền</option>
				<option value="data_scope">Phân quyền dữ liệu</option>
				<option value="content">Tin bài / Văn bản</option>
				<option value="feedback">Phản ánh kiến nghị</option>
				<option value="settings">Cấu hình hệ thống</option>
				<option value="backup">Sao lưu / Phục hồi</option>
				<option value="security">Bảo mật</option>
			</select>
			<input type="search" id="aud-filter-search" placeholder="Tìm tài khoản, tiêu đề, chi tiết, IP..." style="flex:1;min-width:260px;" />
		</div>
		<table class="wp-list-table widefat fixed striped table-view-list">
			<thead>
				<tr>
					<th style="width:5%;text-align:center;">STT</th>
					<th style="width:14%;">Thời gian</th>
					<th style="width:13%;">Người thực hiện</th>
					<th style="width:11%;">Hành động</th>
					<th style="width:12%;">Phân hệ</th>
					<th>Đối tượng &amp; Chi tiết</th>
					<th style="width:12%;">Địa chỉ IP</th>
				</tr>
			</thead>
			<tbody id="pgd-sys-aud-tbody"><tr><td colspan="7">Đang tải dữ liệu...</td></tr></tbody>
		</table>
		<div id="pgd-sys-aud-pager" class="tablenav bottom" style="display:none;">
			<div class="tablenav-pages"></div>
			<br class="clear">
		</div>
		<?php
		$this->shell_end();
	}

	public function render_backup_page() {
		$this->shell_start( 'pgd-sys-backup-root', 'Sao lưu & Phục hồi dữ liệu', 'Sao lưu toàn bộ bảng dữ liệu cổng thông tin xã, tải file lưu trữ và phục hồi khi cần.' );
		?>
		<div class="pgd-sys-filters">
			<input type="text" id="bak-note" class="regular-text" placeholder="Nhập ghi chú bản sao lưu..." style="min-width:320px;" />
			<button type="button" id="bak-create-btn" class="button button-primary">Tạo bản sao lưu ngay</button>
		</div>
		<table class="wp-list-table widefat fixed striped table-view-list">
			<thead>
				<tr>
					<th style="width:5%;text-align:center;">STT</th>
					<th>Tên file sao lưu</th>
					<th style="width:12%;">Dung lượng</th>
					<th style="width:16%;">Số bảng / Bản ghi</th>
					<th style="width:14%;">Người tạo</th>
					<th style="width:16%;">Thời gian</th>
				</tr>
			</thead>
			<tbody id="pgd-sys-bak-tbody"><tr><td colspan="6">Đang tải dữ liệu...</td></tr></tbody>
		</table>
		<?php
		$this->shell_end();
	}

	public function render_security_page() {
		$this->shell_start( 'pgd-sys-security-root', 'Bảo mật hệ thống & Dữ liệu cá nhân', 'Kiểm soát truy cập, chống dò mật khẩu, chính sách mật khẩu và bảo vệ dữ liệu cá nhân.' );
		?>
		<div class="pgd-sys-grid-2">
			<div class="pgd-sys-card">
				<h2>Chính sách bảo mật &amp; Xác thực</h2>
				<table class="form-table">
					<tr><th><label for="sec-max-attempts">Số lần đăng nhập sai tối đa</label></th><td><input type="number" id="sec-max-attempts" min="3" max="20" class="small-text" /> lần</td></tr>
					<tr><th><label for="sec-lock-mins">Thời gian tạm khóa khi sai quá số lần</label></th><td><input type="number" id="sec-lock-mins" min="1" max="1440" class="small-text" /> phút</td></tr>
					<tr><th><label for="sec-min-pw">Độ dài mật khẩu tối thiểu</label></th><td><input type="number" id="sec-min-pw" min="6" max="32" class="small-text" /> ký tự</td></tr>
					<tr><th>Mật khẩu mạnh</th><td><label><input type="checkbox" id="sec-strong-pw" /> Yêu cầu có ít nhất 1 chữ hoa và 1 chữ số</label></td></tr>
					<tr><th>Bảo vệ dữ liệu cá nhân</th><td><label><input type="checkbox" id="sec-mask-pii" /> Bật chế độ che SĐT/Email công dân với tài khoản không có quyền xử lý</label></td></tr>
					<tr><th>Kiểm soát truy cập</th><td><label><input type="checkbox" id="sec-rest-auth" /> Yêu cầu xác thực tài khoản cho mọi thao tác quản trị</label></td></tr>
				</table>
				<p class="pgd-sys-btn-row">
					<button type="button" id="sec-save-btn" class="button button-primary">Lưu chính sách bảo mật</button>
					<button type="button" id="sec-destroy-sessions-btn" class="button">Đăng xuất các phiên thiết bị khác</button>
				</p>
			</div>

			<div class="pgd-sys-card">
				<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
					<h2 style="margin:0;">Tài khoản / IP đang bị tạm khóa</h2>
					<button type="button" id="sec-clear-lockouts-btn" class="button">Mở khóa tất cả</button>
				</div>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th>Tài khoản thử đăng nhập</th><th>Địa chỉ IP</th><th style="width:90px;">Số lần sai</th></tr></thead>
					<tbody id="pgd-sys-lockouts-tbody"></tbody>
				</table>
			</div>
		</div>
		<?php
		$this->shell_end();
	}
}
