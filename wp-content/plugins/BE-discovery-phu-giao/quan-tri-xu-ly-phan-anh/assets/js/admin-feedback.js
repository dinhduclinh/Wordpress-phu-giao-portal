(function ($) {
	'use strict';

	const { restBase, nonce } = window.pgdFeedbackConfig || {};
	if (!restBase) return;

	function showNotice(msg, type = 'success') {
		const $n = $('#pgd-fb-notice');
		$n.removeClass('notice-success notice-error').addClass(type === 'error' ? 'notice-error' : 'notice-success').find('p').text(msg);
		$n.fadeIn(150);
		setTimeout(() => $n.fadeOut(300), 3200);
	}

	function api(path, method = 'GET', data = null) {
		return $.ajax({
			url: restBase + path,
			method,
			contentType: 'application/json',
			data: data ? JSON.stringify(data) : undefined,
			beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', nonce),
		});
	}

	function esc(s) {
		return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}

	let fbCache = [];
	let evidenceDraft = [];
	const pageState = { page: 1, perPage: 15 };

	function renderEvidenceList() {
		const html = evidenceDraft.map((f, idx) => `
			<li>
				<a href="${esc(f.url)}" target="_blank" rel="noopener">${esc(f.name)}</a>
				<button type="button" class="button-link pgd-fb-ev-del" data-idx="${idx}" style="color:#b32d2e;">Xóa</button>
			</li>
		`).join('');
		$('#pgd-fb-evidence-list').html(html);
	}

	function renderTable() {
		const total = fbCache.length;
		const perPage = pageState.perPage;
		const totalPages = Math.max(1, Math.ceil(total / perPage));
		pageState.page = Math.min(Math.max(1, pageState.page || 1), totalPages);
		const start = (pageState.page - 1) * perPage;
		const slice = fbCache.slice(start, start + perPage);

		const html = slice.length ? slice.map((item, idx) => {
			const modCls = item.moderationStatus === 'verified' ? 'pgd-fb-badge-verified' : (item.moderationStatus === 'spam' ? 'pgd-fb-badge-spam' : 'pgd-fb-badge-pending');
			const prioCls = `pgd-fb-badge-${item.priority || 'normal'}`;
			const overdueHtml = item.isOverdue ? '<span class="pgd-fb-badge pgd-fb-badge-overdue">Quá hạn</span>' : '';
			const satHtml = item.satisfactionRating > 0 ? `<div class="description">Hài lòng: ${item.satisfactionRating}/5 ★</div>` : '';
			return `
			<tr>
				<td style="text-align:center;">${start + idx + 1}</td>
				<td>
					<strong><code>${esc(item.ticketCode)}</code></strong>
					<div class="description">Kênh: ${esc((item.sourceChannel || 'web').toUpperCase())}</div>
					<div class="description">${esc(item.createdAt)}</div>
				</td>
				<td class="title column-title column-primary">
					<strong><a href="#" class="row-title pgd-fb-open" data-id="${item.id}">${esc(item.title)}</a></strong>
					<div class="description">${esc(item.senderName)}${item.senderPhone ? ' • ' + esc(item.senderPhone) : ''}</div>
				</td>
				<td>
					<div>${esc(item.fieldLabel)}</div>
					<div class="description">Địa chỉ: ${esc(item.area || 'Chưa rõ')}</div>
					<span class="pgd-fb-badge ${prioCls}">${esc(item.priorityLabel)}</span>
				</td>
				<td>
					<span class="pgd-fb-badge ${modCls}">${esc(item.moderationLabel)}</span>
					${item.moderationNote ? `<div class="description">${esc(item.moderationNote)}</div>` : ''}
				</td>
				<td>
					<div><strong>${esc(item.processLabel)}</strong>${overdueHtml}</div>
					${item.assignedDepartment ? `<div class="description">${esc(item.assignedDepartment)}</div>` : ''}
					${item.assignedStaff ? `<div class="description">Cán bộ: ${esc(item.assignedStaff)}</div>` : ''}
					${item.dueDate ? `<div class="description">Hạn: ${esc(item.dueDate)}</div>` : ''}
					${satHtml}
				</td>
				<td>
					<div style="display:flex;flex-direction:column;gap:4px;">
						<button type="button" class="button button-primary button-small pgd-fb-open" data-id="${item.id}">Xử lý</button>
						<button type="button" class="button button-small pgd-fb-del" data-id="${item.id}" style="color:#b32d2e;border-color:#b32d2e;">Xóa</button>
					</div>
				</td>
			</tr>`;
		}).join('') : '<tr><td colspan="7">Không có phản ánh nào phù hợp.</td></tr>';

		$('#pgd-fb-tbody').html(html);

		const $pag = $('#pgd-fb-pag');
		if (!total) {
			$pag.hide();
			return;
		}
		const prevDis = pageState.page <= 1 ? 'disabled' : '';
		const nextDis = pageState.page >= totalPages ? 'disabled' : '';
		$pag.show().find('.tablenav-pages').html(`
			<span class="displaying-num">${total} mục</span>
			<span class="pagination-links">
				<button type="button" class="tablenav-pages-navspan button pgd-fb-pg" data-p="1" ${prevDis}>&laquo;</button>
				<button type="button" class="tablenav-pages-navspan button pgd-fb-pg" data-p="${pageState.page - 1}" ${prevDis}>&lsaquo;</button>
				<span class="paging-input"><span class="tablenav-paging-text">Trang ${pageState.page} / <span class="total-pages">${totalPages}</span></span></span>
				<button type="button" class="tablenav-pages-navspan button pgd-fb-pg" data-p="${pageState.page + 1}" ${nextDis}>&rsaquo;</button>
				<button type="button" class="tablenav-pages-navspan button pgd-fb-pg" data-p="${totalPages}" ${nextDis}>&raquo;</button>
			</span>
		`);
	}

	function loadFeedbacks() {
		const params = new URLSearchParams({
			include_all: '1',
			field: $('#pgd-fb-f-field').val() || 'all',
			priority: $('#pgd-fb-f-priority').val() || 'all',
			moderation_status: $('#pgd-fb-f-mod').val() || 'all',
			process_status: $('#pgd-fb-f-proc').val() || 'all',
			search: $('#pgd-fb-f-search').val() || '',
		});
		api('/feedbacks?' + params.toString()).done((res) => {
			fbCache = res.data || [];
			renderTable();
		});
	}

	if ($('#pgd-fb-tbody').length) {
		loadFeedbacks();
		$('#pgd-fb-f-field, #pgd-fb-f-priority, #pgd-fb-f-mod, #pgd-fb-f-proc').on('change', () => { pageState.page = 1; loadFeedbacks(); });
		$('#pgd-fb-f-search').on('input search', () => { pageState.page = 1; loadFeedbacks(); });
		$(document).on('click', '.pgd-fb-pg', function () {
			if ($(this).prop('disabled')) return;
			pageState.page = Number($(this).data('p')) || 1;
			renderTable();
		});
		$(document).on('click', '.pgd-fb-close, #pgd-fb-modal .pgd-fb-backdrop', () => $('#pgd-fb-modal').fadeOut(120));
		$(document).on('click', '.pgd-fb-open', function (e) {
			e.preventDefault();
			const item = fbCache.find((x) => x.id === Number($(this).data('id')));
			if (!item) return;
			$('#pgd-fb-id').val(item.id);
			$('#pgd-fb-modal-title').text(`Xử lý phản ánh ${item.ticketCode}`);
			$('#pgd-fb-detail-meta').text(`Người gửi: ${item.senderName} | SĐT: ${item.senderPhone || '-'} | Email: ${item.senderEmail || '-'} | Kênh: ${item.sourceChannel} | Ngày gửi: ${item.createdAt}`);
			$('#pgd-fb-detail-title').text(item.title);
			$('#pgd-fb-detail-content').html(item.content || '');
			const atts = Array.isArray(item.attachments) ? item.attachments : [];
			$('#pgd-fb-detail-att').html(atts.length ? '<strong>Đính kèm của công dân:</strong> ' + atts.map((a) => `<a href="${esc(a.url)}" target="_blank" rel="noopener" style="margin-right:8px;">${esc(a.name)}</a>`).join('') : '');

			$('#pgd-fb-field').val(item.field || 'other');
			$('#pgd-fb-area').val(item.area || '');
			$('#pgd-fb-priority').val(item.priority || 'normal');
			$('#pgd-fb-mod').val(item.moderationStatus || 'pending');
			$('#pgd-fb-mod-note').val(item.moderationNote || '');
			$('#pgd-fb-dept').val(item.assignedDepartment || '');
			$('#pgd-fb-staff').val(item.assignedStaff || '');
			$('#pgd-fb-due').val(item.dueDate || '');
			$('#pgd-fb-proc').val(item.processStatus || 'new');
			$('#pgd-fb-response').val(item.responseContent || '');
			evidenceDraft = Array.isArray(item.evidenceFiles) ? item.evidenceFiles.slice() : [];
			renderEvidenceList();
			$('#pgd-fb-modal').fadeIn(120);
		});
		$('#pgd-fb-add-evidence').on('click', function () {
			if (!window.wp || !wp.media) return;
			const frame = wp.media({ title: 'Chọn ảnh / tài liệu minh chứng', multiple: true });
			frame.on('select', function () {
				frame.state().get('selection').each((att) => {
					const j = att.toJSON();
					evidenceDraft.push({ name: j.title || j.filename || 'Minh chứng', url: j.url });
				});
				renderEvidenceList();
			});
			frame.open();
		});
		$(document).on('click', '.pgd-fb-ev-del', function () {
			evidenceDraft.splice(Number($(this).data('idx')), 1);
			renderEvidenceList();
		});
		$('#pgd-fb-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-fb-id').val();
			api(`/feedbacks/${id}`, 'PUT', {
				field: $('#pgd-fb-field').val(),
				area: $('#pgd-fb-area').val().trim(),
				priority: $('#pgd-fb-priority').val(),
				moderationStatus: $('#pgd-fb-mod').val(),
				moderationNote: $('#pgd-fb-mod-note').val().trim(),
				assignedDepartment: $('#pgd-fb-dept').val().trim(),
				assignedStaff: $('#pgd-fb-staff').val().trim(),
				dueDate: $('#pgd-fb-due').val(),
				processStatus: $('#pgd-fb-proc').val(),
				responseContent: $('#pgd-fb-response').val().trim(),
				evidenceFiles: evidenceDraft,
			}).done(() => {
				$('#pgd-fb-modal').fadeOut(120);
				showNotice('Đã cập nhật xử lý phản ánh.');
				loadFeedbacks();
			}).fail(() => showNotice('Lỗi lưu thông tin xử lý.', 'error'));
		});
		$(document).on('click', '.pgd-fb-del', function () {
			if (!confirm('Xóa phản ánh này?')) return;
			api(`/feedbacks/${$(this).data('id')}`, 'DELETE').done(() => {
				showNotice('Đã xóa phản ánh.');
				loadFeedbacks();
			});
		});
	}

	if ($('#pgd-fb-stats-root').length) {
		function renderBreakdownTable(title, map) {
			const entries = Object.entries(map || {});
			const rows = entries.length ? entries.map(([k, v]) => `<tr><td>${esc(k)}</td><td style="text-align:right;font-weight:600;">${v}</td></tr>`).join('') : '<tr><td colspan="2">Chưa có dữ liệu</td></tr>';
			return `
				<div class="pgd-fb-section">
					<h4>${esc(title)}</h4>
					<table class="wp-list-table widefat fixed striped">
						<thead><tr><th>Nhóm</th><th style="width:80px;text-align:right;">Số lượng</th></tr></thead>
						<tbody>${rows}</tbody>
					</table>
				</div>`;
		}

		api('/feedback-stats').done((res) => {
			const s = res.data || {};
			$('#pgd-fb-stats-root').html(`
				<div class="pgd-fb-kpis">
					<div class="pgd-fb-kpi"><div class="kpi-label">Tổng số phản ánh</div><div class="kpi-val">${s.total || 0}</div><div class="kpi-sub">Hợp lệ: ${s.validTotal || 0} | Spam: ${s.spamCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Chờ kiểm duyệt</div><div class="kpi-val" style="color:#b45309;">${s.pendingCount || 0}</div><div class="kpi-sub">Đã xác minh: ${s.verifiedCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Đang xử lý</div><div class="kpi-val" style="color:#0369a1;">${s.inProgressCount || 0}</div><div class="kpi-sub">Đã hoàn thành: ${s.resolvedCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Tỷ lệ hoàn thành</div><div class="kpi-val" style="color:#15803d;">${s.completionRate || 0}%</div><div class="kpi-sub">Trên tổng phản ánh hợp lệ</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Phản ánh quá hạn</div><div class="kpi-val" style="color:#b91c1c;">${s.overdueCount || 0}</div><div class="kpi-sub">Cần đôn đốc xử lý ngay</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Mức độ hài lòng</div><div class="kpi-val" style="color:#047857;">${s.satisfactionRate || 0}%</div><div class="kpi-sub">TB ${s.avgSatisfaction || 0}/5 ★ (${s.satisfactionCnt || 0} lượt đánh giá)</div></div>
				</div>
				<div class="pgd-fb-stats-tables">
					${renderBreakdownTable('Phân bổ theo Lĩnh vực', s.byField)}
					${renderBreakdownTable('Phân bổ theo Địa bàn', s.byArea)}
					${renderBreakdownTable('Phân bổ theo Bộ phận phụ trách', s.byDepartment)}
				</div>
			`);
		});
	}
})(jQuery);
