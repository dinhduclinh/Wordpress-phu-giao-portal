(function ($) {
	'use strict';

	const cfg = window.pgdSysConfig || {};

	function api(path, method, data) {
		return $.ajax({
			url: cfg.restBase + path,
			method: method || 'GET',
			contentType: 'application/json',
			data: data ? JSON.stringify(data) : undefined,
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', cfg.nonce);
			},
		});
	}

	function esc(s) {
		return $('<div>').text(s == null ? '' : String(s)).html();
	}

	function showNotice(msg, type) {
		if (!msg) return;
		let $wrap = $('#pgd-toast-wrap');
		if (!$wrap.length) {
			$wrap = $('<div id="pgd-toast-wrap" class="pgd-toast-wrap"></div>').appendTo('body');
		}
		const $t = $('<div class="pgd-toast ' + (type === 'error' ? 'is-error' : '') + '"><span></span><button type="button" class="pgd-toast-close" aria-label="Đóng">&times;</button></div>');
		$t.find('span').text(msg);
		$t.find('.pgd-toast-close').on('click', function () {
			$t.fadeOut(150, function () { $t.remove(); });
		});
		$wrap.append($t);
		setTimeout(function () {
			$t.fadeOut(200, function () { $t.remove(); });
		}, 3500);
	}

	function errMsg(xhr, fallback) {
		return (xhr && xhr.responseJSON && xhr.responseJSON.message) || fallback || 'Có lỗi xảy ra.';
	}

	function renderPager($el, page, totalPages, total, onPage) {
		if (!total) {
			$el.hide();
			return;
		}
		const prevDis = page <= 1 ? 'disabled' : '';
		const nextDis = page >= totalPages ? 'disabled' : '';
		$el.show().find('.tablenav-pages').html(
			'<span class="displaying-num">' + total + ' mục</span>' +
			'<span class="pagination-links">' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="1" ' + prevDis + '>&laquo;</button> ' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="' + (page - 1) + '" ' + prevDis + '>&lsaquo;</button> ' +
				'<span class="paging-input"><span class="tablenav-paging-text">Trang ' + page + ' / <span class="total-pages">' + totalPages + '</span></span></span> ' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="' + (page + 1) + '" ' + nextDis + '>&rsaquo;</button> ' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="' + totalPages + '" ' + nextDis + '>&raquo;</button>' +
			'</span>'
		);
		$el.off('click', '.pgd-pg-btn').on('click', '.pgd-pg-btn', function () {
			if ($(this).prop('disabled')) return;
			const target = parseInt($(this).data('p'), 10);
			if (target && target !== page) onPage(target);
		});
	}

	/* -------------------------------------------------------------------------
	 * 8.1 QUẢN LÝ TÀI KHOẢN
	 * ---------------------------------------------------------------------- */
	function initUsers() {
		if (!$('#pgd-sys-users-root').length) return;
		let page = 1;
		let items = [];

		function loadUsers(p) {
			page = p || 1;
			const role = $('#usr-filter-role').val();
			const status = $('#usr-filter-status').val();
			const q = encodeURIComponent($('#usr-filter-search').val() || '');
			api('/system/users?page=' + page + '&per_page=10&role=' + role + '&status=' + status + '&search=' + q).done(function (res) {
				const d = res.data || {};
				items = d.items || [];
				const rows = items.map(function (u, idx) {
					const locked = u.status === 'locked';
					const stt = ((d.page || 1) - 1) * (d.perPage || 10) + idx + 1;
					const isHamletLeader = u.role === 'pgd_hamlet_leader' && !!u.hamletArea;
					const posText = u.position
						? (isHamletLeader && u.position.toLowerCase().indexOf(u.hamletArea.toLowerCase()) === -1 ? u.position + ' - ' + u.hamletArea : u.position)
						: (isHamletLeader ? 'Trưởng ấp - ' + u.hamletArea : '');
					const unitCell = isHamletLeader
						? esc(posText) + (u.phone ? '<br><small>' + esc(u.phone) + '</small>' : '')
						: esc(u.department || '—') + (posText ? '<br><small>' + esc(posText) + '</small>' : '') + (u.phone ? '<br><small>' + esc(u.phone) + '</small>' : '');
					return '<tr>' +
						'<td style="text-align:center;">' + stt + '</td>' +
						'<td><strong>' + esc(u.displayName) + '</strong>' +
						'<br><small>' + esc(u.email) + '</small>' +
						'<div class="row-actions">' +
						'<span><a href="#" class="usr-edit" data-id="' + u.id + '">Sửa</a> | </span>' +
						'<span><a href="#" class="usr-pw" data-id="' + u.id + '">Đổi mật khẩu</a> | </span>' +
						'<span><a href="#" class="usr-lock" data-id="' + u.id + '">' + (locked ? 'Mở khóa' : 'Khóa tài khoản') + '</a></span>' +
						'</div></td>' +
						'<td>' + unitCell + '</td>' +
						'<td><span class="pgd-sys-badge is-info">' + esc(u.roleLabel) + '</span></td>' +
						'<td><span class="pgd-sys-badge ' + (locked ? 'is-danger' : 'is-success') + '">' + (locked ? 'Đã khóa' : 'Hoạt động') + '</span></td>' +
						'</tr>';
				});
				$('#pgd-sys-usr-tbody').html(rows.join('') || '<tr><td colspan="5">Không tìm thấy tài khoản nào.</td></tr>');
				renderPager($('#pgd-sys-usr-pager'), d.page || 1, d.totalPages || 1, d.total || 0, loadUsers);
			});
		}

		function showModalErr(msg) {
			if (!msg) {
				$('#usr-modal-err').hide().find('p').text('');
				return;
			}
			$('#usr-modal-err').show().find('p').text(msg);
		}

		function resetForm() {
			showModalErr('');
			$('#usr-id').val(0);
			$('#usr-username').val('').prop('disabled', false);
			$('#usr-name, #usr-email, #usr-phone, #usr-dept, #usr-hamlet-area, #usr-pos, #usr-password, #usr-password-confirm').val('');
			$('#usr-role').val('pgd_editor');
			$('#usr-hamlet-area').val('').prop('required', false).closest('p').hide();
			$('#usr-status').val('active');
			$('#usr-pw-section').show();
			$('#usr-form-title').text('Thêm tài khoản cán bộ');
		}

		function syncHamletAreaField() {
			const isHamletLeader = $('#usr-role').val() === 'pgd_hamlet_leader';
			$('#usr-hamlet-area').prop('required', isHamletLeader).closest('p').toggle(isHamletLeader);
			$('#usr-dept').closest('p').toggle(!isHamletLeader);
			if (isHamletLeader) {
				$('#usr-dept').val('');
			}
		}

		function openModal() {
			$('#pgd-sys-usr-modal').fadeIn(120);
		}

		function closeModal() {
			$('#pgd-sys-usr-modal').fadeOut(120);
		}

		$('#usr-add-open-btn').on('click', function () {
			resetForm();
			openModal();
		});
		$('#usr-role').on('change', syncHamletAreaField);

		$('#pgd-sys-usr-modal, #pgd-sys-pw-modal').on('click', '.pgd-sys-modal-close', function () {
			$(this).closest('.pgd-sys-modal').fadeOut(120);
		}).on('click', function (e) {
			if (e.target === this) $(this).fadeOut(120);
		});

		$('#pgd-sys-usr-tbody').on('click', '.usr-edit', function (e) {
			e.preventDefault();
			const u = items.find(function (x) { return x.id === $(e.currentTarget).data('id'); });
			if (!u) return;
			showModalErr('');
			$('#usr-id').val(u.id);
			$('#usr-username').val(u.username).prop('disabled', true);
			$('#usr-name').val(u.displayName);
			$('#usr-email').val(u.email);
			$('#usr-phone').val(u.phone);
			$('#usr-dept').val(u.department);
			$('#usr-hamlet-area').val(u.hamletArea || '');
			$('#usr-pos').val(u.position);
			$('#usr-role').val(u.role === 'administrator' ? 'pgd_admin' : u.role);
			syncHamletAreaField();
			$('#usr-status').val(u.status);
			$('#usr-password, #usr-password-confirm').val('');
			$('#usr-pw-section').hide();
			$('#usr-form-title').text('Sửa tài khoản: ' + u.displayName);
			openModal();
		}).on('click', '.usr-pw', function (e) {
			e.preventDefault();
			const u = items.find(function (x) { return x.id === $(e.currentTarget).data('id'); });
			if (!u) return;
			$('#pw-modal-err').hide().find('p').text('');
			$('#pw-user-id').val(u.id);
			$('#pw-new, #pw-confirm').val('');
			$('#pw-form-title').text('Đổi mật khẩu: ' + u.displayName);
			$('#pgd-sys-pw-modal').fadeIn(120);
		}).on('click', '.usr-lock', function (e) {
			e.preventDefault();
			api('/system/users/' + $(this).data('id') + '/toggle-lock', 'POST').done(function (res) {
				const st = res.data && res.data.status === 'locked' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.';
				showNotice(st);
				loadUsers(page);
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});

		$('#usr-save-btn').on('click', function () {
			showModalErr('');
			const id = parseInt($('#usr-id').val(), 10) || 0;
			const payload = {
				username: $('#usr-username').val(),
				displayName: $('#usr-name').val(),
				email: $('#usr-email').val(),
				phone: $('#usr-phone').val(),
				department: $('#usr-dept').val(),
				hamletArea: $('#usr-hamlet-area').val(),
				position: $('#usr-pos').val(),
				role: $('#usr-role').val(),
				status: $('#usr-status').val(),
			};
			if (payload.role === 'pgd_hamlet_leader' && !payload.hamletArea) {
				showModalErr('Vui lòng chọn ấp phụ trách cho tài khoản Trưởng ấp.');
				$('#usr-hamlet-area').trigger('focus');
				return;
			}

			if (id === 0) {
				const password = $('#usr-password').val();
				const passwordConfirm = $('#usr-password-confirm').val();
				if (!password) {
					showModalErr('Vui lòng nhập mật khẩu cho tài khoản mới.');
					$('#usr-password').trigger('focus');
					return;
				}
				if (password !== passwordConfirm) {
					showModalErr('Mật khẩu nhập lại không khớp.');
					$('#usr-password-confirm').trigger('focus');
					return;
				}
				payload.password = password;
				payload.passwordConfirm = passwordConfirm;
			}

			api(id > 0 ? '/system/users/' + id : '/system/users', id > 0 ? 'PUT' : 'POST', payload).done(function () {
				closeModal();
				showNotice('Đã lưu tài khoản cán bộ.');
				resetForm();
				loadUsers(id > 0 ? page : 1);
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});

		$('#pw-save-btn').on('click', function () {
			const uid = parseInt($('#pw-user-id').val(), 10) || 0;
			const password = $('#pw-new').val();
			const passwordConfirm = $('#pw-confirm').val();
			if (!password) {
				showNotice('Vui lòng nhập mật khẩu mới.', 'error');
				$('#pw-new').trigger('focus');
				return;
			}
			if (password !== passwordConfirm) {
				showNotice('Mật khẩu nhập lại không khớp.', 'error');
				$('#pw-confirm').trigger('focus');
				return;
			}
			api('/system/users/' + uid + '/password', 'POST', {
				password: password,
				passwordConfirm: passwordConfirm,
			}).done(function () {
				$('#pgd-sys-pw-modal').fadeOut(120);
				showNotice('Đã cập nhật mật khẩu thành công.');
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});

		$('#usr-filter-role, #usr-filter-status').on('change', function () { loadUsers(1); });
		$('#usr-filter-search').on('input', function () { loadUsers(1); });
		loadUsers(1);
	}

	/* -------------------------------------------------------------------------
	 * 8.2 PHÂN QUYỀN CHỨC NĂNG
	 * ---------------------------------------------------------------------- */
	function initRoles() {
		if (!$('#pgd-sys-roles-root').length) return;
		let matrix = null;

		api('/system/roles').done(function (res) {
			matrix = res.data || {};
			const roles = matrix.roles || [];
			const caps = matrix.capabilities || {};

			const headCols = ['<th>Chức năng hệ thống</th>'];
			roles.forEach(function (r) {
				headCols.push('<th style="text-align:center;">' + esc(r.label) + '</th>');
			});
			$('#pgd-sys-roles-head').html(headCols.join(''));

			const bodyRows = Object.keys(caps).map(function (capKey) {
				const tds = ['<td><strong>' + esc(caps[capKey]) + '</strong></td>'];
				roles.forEach(function (r) {
					const checked = r.caps && r.caps[capKey] ? 'checked' : '';
					tds.push('<td style="text-align:center;"><input type="checkbox" class="role-cap-cb" data-role="' + esc(r.slug) + '" data-cap="' + esc(capKey) + '" ' + checked + ' /></td>');
				});
				return '<tr>' + tds.join('') + '</tr>';
			});
			$('#pgd-sys-roles-tbody').html(bodyRows.join(''));
		});

		$('#roles-save-btn').on('click', function () {
			if (!matrix || !matrix.roles) return;
			const reqs = matrix.roles.map(function (r) {
				const caps = {};
				$('.role-cap-cb[data-role="' + r.slug + '"]').each(function () {
					caps[$(this).data('cap')] = $(this).is(':checked');
				});
				return api('/system/roles/' + r.slug, 'POST', { caps: caps });
			});
			$.when.apply($, reqs).done(function () {
				showNotice('Đã lưu ma trận phân quyền cho cả 5 vai trò.');
			}).fail(function () {
				showNotice('Có lỗi khi lưu phân quyền.', 'error');
			});
		});
	}

	/* -------------------------------------------------------------------------
	 * 8.3 PHÂN QUYỀN DỮ LIỆU
	 * ---------------------------------------------------------------------- */
	function initScope() {
		if (!$('#pgd-sys-scope-root').length) return;
		let users = [];

		const FIELD_LABELS = {
			infrastructure: 'Hạ tầng - Giao thông',
			environment: 'Môi trường - Đô thị',
			security: 'An ninh trật tự',
			admin: 'Hành chính công',
			education_health: 'Giáo dục - Y tế',
			other: 'Lĩnh vực khác',
		};
		const CAT_LABELS = {
			'tin-tuc': 'Tin tức - Sự kiện',
			'thong-bao': 'Thông báo',
			'van-ban': 'Văn bản chỉ đạo',
			'du-lich': 'Khám phá & Du lịch',
		};

		function renderSummary() {
			const rows = users.map(function (u) {
				const sc = u.dataScope || { allAccess: true };
				let desc = '<span class="pgd-sys-badge is-success">Toàn bộ dữ liệu</span>';
				if (!sc.allAccess) {
					const parts = [];
					if (sc.fields && sc.fields.length) parts.push('Lĩnh vực: ' + sc.fields.map(function (k) { return FIELD_LABELS[k] || k; }).join(', '));
					if (sc.categories && sc.categories.length) parts.push('Chuyên mục: ' + sc.categories.map(function (k) { return CAT_LABELS[k] || k; }).join(', '));
					desc = parts.length ? esc(parts.join(' | ')) : '<span class="pgd-sys-badge is-warning">Chưa gán phạm vi</span>';
				}
				return '<tr><td><strong>' + esc(u.displayName) + '</strong><br><small>' + esc(u.department || '') + '</small></td>' +
					'<td><span class="pgd-sys-badge is-info">' + esc(u.roleLabel) + '</span></td>' +
					'<td>' + desc + '</td></tr>';
			});
			$('#scope-summary-tbody').html(rows.join(''));
		}

		function populateForm(uid) {
			const u = users.find(function (x) { return x.id === uid; });
			if (!u) return;
			const sc = u.dataScope || { allAccess: true, fields: [], categories: [] };
			$('#scope-all-access').prop('checked', !!sc.allAccess).trigger('change');
			$('.scope-field-cb').each(function () {
				$(this).prop('checked', (sc.fields || []).indexOf($(this).val()) !== -1);
			});
			$('.scope-cat-cb').each(function () {
				$(this).prop('checked', (sc.categories || []).indexOf($(this).val()) !== -1);
			});
		}

		function loadUsers() {
			api('/system/users?per_page=100').done(function (res) {
				users = (res.data && res.data.items) || [];
				const opts = users.map(function (u) {
					return '<option value="' + u.id + '">' + esc(u.displayName) + ' (' + esc(u.roleLabel) + ')</option>';
				});
				$('#scope-user-select').html(opts.join(''));
				renderSummary();
				if (users.length) populateForm(users[0].id);
			});
		}

		$('#scope-all-access').on('change', function () {
			$('#scope-detail-boxes').css('opacity', $(this).is(':checked') ? 0.45 : 1);
		});

		$('#scope-user-select').on('change', function () {
			populateForm(parseInt($(this).val(), 10));
		});

		$('#scope-save-btn').on('click', function () {
			const uid = parseInt($('#scope-user-select').val(), 10);
			if (!uid) return;
			const fields = $('.scope-field-cb:checked').map(function () { return $(this).val(); }).get();
			const categories = $('.scope-cat-cb:checked').map(function () { return $(this).val(); }).get();
			api('/system/users/' + uid + '/scope', 'POST', {
				allAccess: $('#scope-all-access').is(':checked'),
				fields: fields,
				categories: categories,
			}).done(function () {
				showNotice('Đã lưu phân quyền dữ liệu cho cán bộ.');
				loadUsers();
			});
		});

		loadUsers();
	}

	/* -------------------------------------------------------------------------
	 * 8.4 CẤU HÌNH HỆ THỐNG
	 * ---------------------------------------------------------------------- */
	function initSettings() {
		if (!$('#pgd-sys-settings-root').length) return;

		api('/system/settings').done(function (res) {
			const s = res.data || {};
			$('#cfg-site-name').val(s.site_name || '');
			$('#cfg-commune-name').val(s.commune_name || '');
			$('#cfg-frontend-url').val(s.frontend_url || '');
			$('#cfg-slogan').val(s.slogan || '');
			$('#cfg-logo-url').val(s.logo_url || '');
			$('#cfg-address').val(s.address || '');
			$('#cfg-hotline').val(s.hotline || '');
			$('#cfg-email').val(s.contact_email || '');
			$('#cfg-hours').val(s.working_hours || '');
			$('#cfg-seo-title').val(s.seo_title || '');
			$('#cfg-seo-desc').val(s.seo_description || '');
			$('#cfg-seo-kw').val(s.seo_keywords || '');
			$('#cfg-og-img').val(s.og_image || '');
		});

		$('.pgd-pick-media').on('click', function () {
			const target = $(this).data('target');
			const frame = wp.media({ title: 'Chọn hình ảnh', multiple: false, library: { type: 'image' } });
			frame.on('select', function () {
				const att = frame.state().get('selection').first().toJSON();
				$(target).val(att.url || '');
			});
			frame.open();
		});

		$('#cfg-sys-save-btn').on('click', function () {
			api('/system/settings', 'POST', {
				site_name: $('#cfg-site-name').val(),
				commune_name: $('#cfg-commune-name').val(),
				frontend_url: $('#cfg-frontend-url').val(),
				slogan: $('#cfg-slogan').val(),
				logo_url: $('#cfg-logo-url').val(),
				address: $('#cfg-address').val(),
				hotline: $('#cfg-hotline').val(),
				contact_email: $('#cfg-email').val(),
				working_hours: $('#cfg-hours').val(),
				seo_title: $('#cfg-seo-title').val(),
				seo_description: $('#cfg-seo-desc').val(),
				seo_keywords: $('#cfg-seo-kw').val(),
				og_image: $('#cfg-og-img').val(),
			}).done(function () {
				showNotice('Đã lưu cấu hình hệ thống & SEO.');
			});
		});
	}

	/* -------------------------------------------------------------------------
	 * 8.5 NHẬT KÝ THAO TÁC
	 * ---------------------------------------------------------------------- */
	function initAudit() {
		if (!$('#pgd-sys-audit-root').length) return;
		let page = 1;
		const ACTION_LABELS = {
			login: 'Đăng nhập',
			login_failed: 'Đăng nhập lỗi',
			create: 'Tạo mới',
			update: 'Cập nhật',
			delete: 'Xóa',
			approve: 'Duyệt',
			publish: 'Xuất bản',
			lock: 'Khóa/Mở khóa',
			backup: 'Sao lưu',
			restore: 'Phục hồi',
			config: 'Cấu hình',
		};
		const MODULE_LABELS = {
			auth: 'Xác thực',
			users: 'Tài khoản',
			roles: 'Phân quyền',
			data_scope: 'Phạm vi dữ liệu',
			content: 'Tin bài / Văn bản',
			feedback: 'Phản ánh kiến nghị',
			settings: 'Cấu hình hệ thống',
			backup: 'Sao lưu dữ liệu',
			security: 'Bảo mật',
		};
		const ROLE_LABELS = {
			administrator: 'Quản trị',
			subscriber: 'Người dân',
			pgd_admin: 'Quản trị',
			pgd_editor: 'Biên tập',
			pgd_moderator: 'Kiểm duyệt',
			pgd_handler: 'Cán bộ tiếp nhận',
			pgd_leader: 'Lãnh đạo',
			pgd_hamlet_leader: 'Trưởng ấp',
			pgd_government: 'Chính quyền',
		};

		function loadLogs(p) {
			page = p || 1;
			const act = $('#aud-filter-action').val();
			const mod = $('#aud-filter-module').val();
			const q = encodeURIComponent($('#aud-filter-search').val() || '');
			api('/system/audit-logs?page=' + page + '&per_page=10&action_type=' + act + '&module=' + mod + '&search=' + q).done(function (res) {
				const d = res.data || {};
				const items = d.items || [];
				const rows = items.map(function (l, idx) {
					const cls = l.actionType === 'delete' || l.actionType === 'login_failed' ? 'is-danger' : (l.actionType === 'publish' || l.actionType === 'approve' ? 'is-success' : 'is-info');
					const stt = ((d.page || 1) - 1) * (d.perPage || 10) + idx + 1;
					const actLabel = ACTION_LABELS[l.actionType] || l.actionType;
					const modLabel = MODULE_LABELS[l.module] || l.module;
					const roleLabel = ROLE_LABELS[l.userRole] || l.userRole;
					return '<tr>' +
						'<td style="text-align:center;">' + stt + '</td>' +
						'<td>' + esc(l.createdAt) + '</td>' +
						'<td><strong>' + esc(l.username) + '</strong>' + (roleLabel ? '<br><small>' + esc(roleLabel) + '</small>' : '') + '</td>' +
						'<td><span class="pgd-sys-badge ' + cls + '">' + esc(actLabel) + '</span></td>' +
						'<td>' + esc(modLabel) + '</td>' +
						'<td><strong>' + esc(l.objectTitle || ('#' + l.objectId)) + '</strong><br><small>' + esc(l.detail || '') + '</small></td>' +
						'<td><code>' + esc(l.ipAddress || '—') + '</code></td>' +
						'</tr>';
				});
				$('#pgd-sys-aud-tbody').html(rows.join('') || '<tr><td colspan="7">Chưa có nhật ký thao tác nào.</td></tr>');
				renderPager($('#pgd-sys-aud-pager'), d.page || 1, d.totalPages || 1, d.total || 0, loadLogs);
			});
		}

		$('#aud-filter-action, #aud-filter-module').on('change', function () { loadLogs(1); });
		$('#aud-filter-search').on('input', function () { loadLogs(1); });
		loadLogs(1);
	}

	/* -------------------------------------------------------------------------
	 * 8.6 SAO LƯU & PHỤC HỒI DỮ LIỆU
	 * ---------------------------------------------------------------------- */
	function initBackup() {
		if (!$('#pgd-sys-backup-root').length) return;

		function loadBackups() {
			api('/system/backups').done(function (res) {
				const items = res.data || [];
				const rows = items.map(function (b, idx) {
					const kb = Math.max(1, Math.round((b.fileSize || 0) / 1024));
					const dlUrl = cfg.restBase + '/system/backups/' + b.id + '/download?_wpnonce=' + encodeURIComponent(cfg.nonce);
					return '<tr>' +
						'<td style="text-align:center;">' + (idx + 1) + '</td>' +
						'<td><strong>' + esc(b.fileName) + '</strong>' + (b.note ? '<br><small>' + esc(b.note) + '</small>' : '') +
						'<div class="row-actions">' +
						'<span><a href="' + dlUrl + '">Tải về</a> | </span>' +
						'<span><a href="#" class="bak-restore" data-id="' + b.id + '">Phục hồi</a> | </span>' +
						'<span class="delete"><a href="#" class="bak-del" data-id="' + b.id + '">Xóa</a></span>' +
						'</div></td>' +
						'<td>' + kb + ' KB</td>' +
						'<td>' + b.tablesCount + ' bảng / ' + b.rowsCount + ' dòng</td>' +
						'<td>' + esc(b.createdBy) + '</td>' +
						'<td>' + esc(b.createdAt) + '</td>' +
						'</tr>';
				});
				$('#pgd-sys-bak-tbody').html(rows.join('') || '<tr><td colspan="6">Chưa có bản sao lưu nào.</td></tr>');
			});
		}

		$('#bak-create-btn').on('click', function () {
			const $b = $(this).prop('disabled', true).text('Đang sao lưu...');
			api('/system/backups', 'POST', { note: $('#bak-note').val() }).done(function (res) {
				const d = res.data || {};
				$('#bak-note').val('');
				showNotice('Đã tạo bản sao lưu ' + (d.fileName || '') + ' (' + (d.tablesCount || 0) + ' bảng, ' + (d.rowsCount || 0) + ' dòng).');
				loadBackups();
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			}).always(function () {
				$b.prop('disabled', false).text('Tạo bản sao lưu ngay');
			});
		});

		$('#pgd-sys-bak-tbody').on('click', '.bak-restore', function (e) {
			e.preventDefault();
			if (!confirm('Phục hồi dữ liệu từ bản sao lưu này? Dữ liệu các bảng cổng thông tin hiện tại sẽ được khôi phục về thời điểm sao lưu.')) return;
			api('/system/backups/' + $(this).data('id') + '/restore', 'POST').done(function (res) {
				const d = res.data || {};
				showNotice('Đã phục hồi ' + (d.restoredTables || 0) + ' bảng (' + (d.restoredRows || 0) + ' bản ghi).');
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		}).on('click', '.bak-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa bản sao lưu này?')) return;
			api('/system/backups/' + $(this).data('id'), 'DELETE').done(function () {
				showNotice('Đã xóa bản sao lưu.');
				loadBackups();
			});
		});

		loadBackups();
	}

	/* -------------------------------------------------------------------------
	 * 8.7 BẢO MẬT
	 * ---------------------------------------------------------------------- */
	function initSecurity() {
		if (!$('#pgd-sys-security-root').length) return;

		function loadSecurity() {
			api('/system/security').done(function (res) {
				const d = res.data || {};
				const p = d.policy || {};
				$('#sec-max-attempts').val(p.max_login_attempts || 5);
				$('#sec-lock-mins').val(p.lockout_minutes || 15);
				$('#sec-min-pw').val(p.min_password_len || 8);
				$('#sec-strong-pw').prop('checked', !!p.require_strong_pw);
				$('#sec-special-pw').prop('checked', !!p.require_special_pw);
				$('#sec-mask-pii').prop('checked', !!p.mask_citizen_pii);
				$('#sec-rest-auth').prop('checked', !!p.force_rest_auth);

				const lockRows = (d.lockouts || []).map(function (l) {
					return '<tr><td><strong>' + esc(l.username) + '</strong></td><td><code>' + esc(l.ip) + '</code></td><td><span class="pgd-sys-badge is-danger">' + l.attempts + '</span></td></tr>';
				});
				$('#pgd-sys-lockouts-tbody').html(lockRows.join('') || '<tr><td colspan="3">Không có IP/tài khoản nào đang bị khóa.</td></tr>');
			});
		}

		$('#sec-save-btn').on('click', function () {
			api('/system/security', 'POST', {
				max_login_attempts: parseInt($('#sec-max-attempts').val(), 10) || 5,
				lockout_minutes: parseInt($('#sec-lock-mins').val(), 10) || 15,
				min_password_len: parseInt($('#sec-min-pw').val(), 10) || 8,
				require_strong_pw: $('#sec-strong-pw').is(':checked') ? 1 : 0,
				require_special_pw: $('#sec-special-pw').is(':checked') ? 1 : 0,
				mask_citizen_pii: $('#sec-mask-pii').is(':checked') ? 1 : 0,
				force_rest_auth: $('#sec-rest-auth').is(':checked') ? 1 : 0,
			}).done(function () {
				showNotice('Đã lưu chính sách bảo mật.');
			});
		});

		$('#sec-clear-lockouts-btn').on('click', function () {
			api('/system/security/clear-lockouts', 'POST').done(function () {
				showNotice('Đã mở khóa toàn bộ IP/tài khoản.');
				loadSecurity();
			});
		});

		$('#sec-destroy-sessions-btn').on('click', function () {
			api('/system/security/destroy-sessions', 'POST').done(function () {
				showNotice('Đã đăng xuất toàn bộ phiên đăng nhập trên thiết bị khác.');
			});
		});

		loadSecurity();
	}

	$(function () {
		initUsers();
		initRoles();
		initScope();
		initSettings();
		initAudit();
		initBackup();
		initSecurity();
	});
})(jQuery);
