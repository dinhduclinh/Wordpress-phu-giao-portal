(function ($) {
	'use strict';

	const { restBase, nonce, listUrl } = window.pgdFeedbackConfig || {};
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

	function isImageUrl(url) {
		return /\.(jpe?g|png|gif|webp)(\?|$)/i.test(String(url || ''));
	}

	function isVideoUrl(url) {
		return /\.(mp4|m4v|mov|webm|avi)(\?|$)/i.test(String(url || ''));
	}

	function renderThumbMedia(f) {
		if (isImageUrl(f.url)) {
			return `<img src="${esc(f.url)}" alt="${esc(f.name)}" />`;
		}
		if (isVideoUrl(f.url)) {
			return '<div class="pgd-fb-thumb-file">&#9654; Video</div>';
		}
		return '<div class="pgd-fb-thumb-file">Tài liệu</div>';
	}

	let fbCache = [];
	const pageState = { page: 1, perPage: 15 };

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
			const detailUrl = `${listUrl}&feedback_id=${item.id}`;
			return `
			<tr>
				<td style="text-align:center;">${start + idx + 1}</td>
				<td>
					<strong><code>${esc(item.ticketCode)}</code></strong>
					<div class="description">Kênh: ${esc((item.sourceChannel || 'web').toUpperCase())}</div>
					<div class="description">${esc(item.createdAt)}</div>
				</td>
				<td class="title column-title column-primary">
					<strong><a href="${esc(detailUrl)}" class="row-title">${esc(item.title)}</a></strong>
					<div class="description">${esc(item.senderName)}${item.senderPhone ? ' • ' + esc(item.senderPhone) : ''}</div>
				</td>
				<td>
					<div>${esc(item.fieldLabel)}</div>
					<div class="description">Địa bàn: ${esc(item.area || 'Chưa rõ')}</div>
					${item.addressDetail ? `<div class="description">${esc(item.addressDetail)}</div>` : ''}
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
						<a href="${esc(detailUrl)}" class="button button-primary button-small" style="text-align:center;">Xử lý</a>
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
			area: $('#pgd-fb-f-area').val() || 'all',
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
		$('#pgd-fb-f-field, #pgd-fb-f-area, #pgd-fb-f-priority, #pgd-fb-f-mod, #pgd-fb-f-proc').on('change', () => { pageState.page = 1; loadFeedbacks(); });
		$('#pgd-fb-f-search').on('input search', () => { pageState.page = 1; loadFeedbacks(); });
		$(document).on('click', '.pgd-fb-pg', function () {
			if ($(this).prop('disabled')) return;
			pageState.page = Number($(this).data('p')) || 1;
			renderTable();
		});
		$(document).on('click', '.pgd-fb-del', function () {
			if (!confirm('Xóa phản ánh này?')) return;
			api(`/feedbacks/${$(this).data('id')}`, 'DELETE').done(() => {
				showNotice('Đã xóa phản ánh.');
				loadFeedbacks();
			});
		});
	}

	if ($('#pgd-fb-detail-page').length) {
		const feedbackId = Number($('#pgd-fb-detail-page').data('id'));
		let evidenceDraft = [];
		let citizenFiles = [];
		let lbList = [];
		let lbIndex = 0;

		function renderLightbox() {
			if (!lbList.length) return;
			const cur = lbList[lbIndex];
			$('#pgd-fb-lb-title').text(cur.name || 'Xem tệp đính kèm');
			$('#pgd-fb-lb-counter').text(`${lbIndex + 1} / ${lbList.length}`);
			$('.pgd-fb-lb-prev').prop('disabled', lbIndex <= 0);
			$('.pgd-fb-lb-next').prop('disabled', lbIndex >= lbList.length - 1);
			if (isImageUrl(cur.url)) {
				$('#pgd-fb-lb-stage').html(`<img src="${esc(cur.url)}" alt="${esc(cur.name)}" />`);
			} else if (isVideoUrl(cur.url)) {
				$('#pgd-fb-lb-stage').html(`<video src="${esc(cur.url)}" controls autoplay style="max-width:100%;max-height:75vh;border-radius:6px;background:#000;"></video>`);
			} else if (/\.pdf(\?|$)/i.test(cur.url || '')) {
				$('#pgd-fb-lb-stage').html(`<iframe src="${esc(cur.url)}" title="${esc(cur.name)}"></iframe>`);
			} else {
				$('#pgd-fb-lb-stage').html(`<div style="color:#f8fafc;text-align:center;"><p>Tài liệu: <strong>${esc(cur.name)}</strong></p><a class="button button-primary" href="${esc(cur.url)}" download>Tải xuống tài liệu</a></div>`);
			}
			$('#pgd-fb-lightbox').fadeIn(100);
		}

		function openLightbox(list, idx) {
			lbList = list || [];
			lbIndex = Math.max(0, Math.min(idx || 0, lbList.length - 1));
			renderLightbox();
		}

		function closeLightbox() {
			$('#pgd-fb-lightbox').fadeOut(100, function () {
				$('#pgd-fb-lb-stage').empty();
			});
		}

		$(document).on('click', '.pgd-fb-lb-close, .pgd-fb-lb-backdrop', closeLightbox);
		$(document).on('click', '.pgd-fb-lb-prev', () => { if (lbIndex > 0) { lbIndex--; renderLightbox(); } });
		$(document).on('click', '.pgd-fb-lb-next', () => { if (lbIndex < lbList.length - 1) { lbIndex++; renderLightbox(); } });
		$(document).on('keydown', (e) => {
			if (!$('#pgd-fb-lightbox').is(':visible')) return;
			if (e.key === 'Escape') closeLightbox();
			if (e.key === 'ArrowLeft' && lbIndex > 0) { lbIndex--; renderLightbox(); }
			if (e.key === 'ArrowRight' && lbIndex < lbList.length - 1) { lbIndex++; renderLightbox(); }
		});

		function renderEvidenceList() {
			const html = evidenceDraft.map((f, idx) => `
				<div class="pgd-fb-thumb-wrap">
					<button type="button" class="pgd-fb-thumb pgd-fb-ev-preview" data-idx="${idx}" style="width:100%;">
						${renderThumbMedia(f)}
						<span class="pgd-fb-thumb-name">${esc(f.name)}</span>
					</button>
					<button type="button" class="pgd-fb-thumb-del pgd-fb-ev-del" data-idx="${idx}" title="Xóa">&times;</button>
				</div>
			`).join('');
			$('#pgd-fb-evidence-list').html(html);
		}

		function syncAssigneeRequired() {
			const needAssignee = $('#pgd-fb-mod').val() !== 'spam';
			$('#pgd-fb-dept, #pgd-fb-staff').prop('required', needAssignee);
		}
		$('#pgd-fb-mod').on('change', syncAssigneeRequired);

		api(`/feedbacks/${feedbackId}`).done((res) => {
			const item = res.data;
			if (!item) return;
			$('#pgd-fb-page-title').text(`Xử lý phản ánh ${item.ticketCode}`);
			$('#pgd-fb-detail-meta').text(`Người gửi: ${item.senderName} | SĐT: ${item.senderPhone || '-'} | Email: ${item.senderEmail || '-'} | Kênh: ${(item.sourceChannel || 'web').toUpperCase()} | Ngày gửi: ${item.createdAt}`);
			$('#pgd-fb-detail-title').text(item.title);
			$('#pgd-fb-detail-content').text(item.content || '');

			citizenFiles = Array.isArray(item.attachments) ? item.attachments : [];
			if (citizenFiles.length) {
				$('#pgd-fb-detail-att-wrap').show();
				$('#pgd-fb-detail-att').html(citizenFiles.map((f, idx) => `
					<button type="button" class="pgd-fb-thumb pgd-fb-att-thumb" data-idx="${idx}">
						${renderThumbMedia(f)}
						<span class="pgd-fb-thumb-name">${esc(f.name)}</span>
					</button>
				`).join(''));
			}

			$('#pgd-fb-field').val(item.field || 'other');
			if (item.area && !$(`#pgd-fb-area option[value="${item.area.replace(/"/g, '\\"')}"]`).length) {
				$('#pgd-fb-area').append(`<option value="${esc(item.area)}">${esc(item.area)}</option>`);
			}
			$('#pgd-fb-area').val(item.area || '');
			$('#pgd-fb-address-detail').val(item.addressDetail || '');
			$('#pgd-fb-priority').val(item.priority || 'normal');
			$('#pgd-fb-mod').val(item.moderationStatus || 'pending');
			$('#pgd-fb-mod-note').val(item.moderationNote || '');
			$('#pgd-fb-dept').val(item.assignedDepartment || '');
			$('#pgd-fb-staff').val(item.assignedStaff || '');
			$('#pgd-fb-due').val(item.dueDate || '');
			$('#pgd-fb-proc').val(item.processStatus || 'new');
			$('#pgd-fb-response').val(item.responseContent || '');
			syncAssigneeRequired();
			evidenceDraft = Array.isArray(item.evidenceFiles) ? item.evidenceFiles.slice() : [];
			renderEvidenceList();
		}).fail(() => showNotice('Không tải được thông tin phản ánh.', 'error'));

		$(document).on('click', '.pgd-fb-att-thumb', function () {
			openLightbox(citizenFiles, Number($(this).data('idx')));
		});
		$(document).on('click', '.pgd-fb-ev-preview', function () {
			openLightbox(evidenceDraft, Number($(this).data('idx')));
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
			const modStatus = $('#pgd-fb-mod').val();
			const dept = $('#pgd-fb-dept').val().trim();
			const staff = $('#pgd-fb-staff').val().trim();
			if (modStatus !== 'spam' && (!dept || !staff)) {
				showNotice('Vui lòng nhập đầy đủ Bộ phận phụ trách và Cán bộ xử lý.', 'error');
				(!dept ? $('#pgd-fb-dept') : $('#pgd-fb-staff')).focus();
				return;
			}
			api(`/feedbacks/${feedbackId}`, 'PUT', {
				field: $('#pgd-fb-field').val(),
				area: $('#pgd-fb-area').val() || '',
				addressDetail: $('#pgd-fb-address-detail').val().trim(),
				priority: $('#pgd-fb-priority').val(),
				moderationStatus: modStatus,
				moderationNote: $('#pgd-fb-mod-note').val().trim(),
				assignedDepartment: dept,
				assignedStaff: staff,
				dueDate: $('#pgd-fb-due').val(),
				processStatus: $('#pgd-fb-proc').val(),
				responseContent: $('#pgd-fb-response').val().trim(),
				evidenceFiles: evidenceDraft,
			}).done(() => {
				showNotice('Đã lưu xử lý phản ánh.');
			}).fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu thông tin xử lý.', 'error'));
		});
	}

	if ($('#pgd-fb-stats-root').length) {
		function renderDetailTable(title, rows) {
			const list = Array.isArray(rows) ? rows : [];
			const body = list.length ? list.map((r) => `
				<tr>
					<td><strong>${esc(r.label)}</strong></td>
					<td style="text-align:center;font-weight:600;">${r.total}</td>
					<td style="text-align:center;color:#15803d;font-weight:600;">${r.resolved}</td>
					<td style="text-align:center;color:#0369a1;">${r.inProgress}</td>
					<td style="text-align:center;color:${r.overdue > 0 ? '#b91c1c;font-weight:700' : '#64748b'};">${r.overdue}</td>
					<td>
						<div style="display:flex;align-items:center;gap:6px;">
							<div class="pgd-fb-bar"><span style="width:${r.completionRate || 0}%;"></span></div>
							<span style="font-size:11px;font-weight:600;min-width:38px;">${r.completionRate || 0}%</span>
						</div>
					</td>
				</tr>
			`).join('') : '<tr><td colspan="6">Chưa có dữ liệu</td></tr>';
			return `
				<div class="pgd-fb-section">
					<h4>${esc(title)}</h4>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th>Nhóm</th>
								<th style="width:55px;text-align:center;">Tổng</th>
								<th style="width:65px;text-align:center;">Đã xong</th>
								<th style="width:65px;text-align:center;">Đang xử lý</th>
								<th style="width:65px;text-align:center;">Quá hạn</th>
								<th style="width:120px;">Hoàn thành</th>
							</tr>
						</thead>
						<tbody>${body}</tbody>
					</table>
				</div>`;
		}

		api('/feedback-stats').done((res) => {
			const s = res.data || {};
			const urgent = Array.isArray(s.urgentList) ? s.urgentList : [];
			const urgentRows = urgent.length ? urgent.map((u) => `
				<tr>
					<td><code>${esc(u.ticketCode)}</code></td>
					<td><strong>${esc(u.title)}</strong></td>
					<td>${esc(u.area || '-')}</td>
					<td>${esc(u.assignedDepartment || 'Chưa phân công')}</td>
					<td>${u.dueDate ? esc(u.dueDate) : '-'}${u.isOverdue ? ' <span class="pgd-fb-badge pgd-fb-badge-overdue">Quá hạn</span>' : ''}</td>
					<td><a href="${esc(listUrl)}&feedback_id=${u.id}" class="button button-primary button-small">Xử lý ngay</a></td>
				</tr>
			`).join('') : '<tr><td colspan="6">Không có phản ánh quá hạn hay khẩn cấp tồn đọng.</td></tr>';

			$('#pgd-fb-stats-root').html(`
				<div class="pgd-fb-kpis">
					<div class="pgd-fb-kpi"><div class="kpi-label">Tổng số phản ánh</div><div class="kpi-val">${s.total || 0}</div><div class="kpi-sub">Hợp lệ: ${s.validTotal || 0} | Spam: ${s.spamCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Chờ kiểm duyệt</div><div class="kpi-val" style="color:#b45309;">${s.pendingCount || 0}</div><div class="kpi-sub">Đã xác minh: ${s.verifiedCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Đang xử lý</div><div class="kpi-val" style="color:#0369a1;">${s.inProgressCount || 0}</div><div class="kpi-sub">Đã hoàn thành: ${s.resolvedCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Tỷ lệ hoàn thành</div><div class="kpi-val" style="color:#15803d;">${s.completionRate || 0}%</div><div class="pgd-fb-bar" style="margin-top:6px;"><span style="width:${s.completionRate || 0}%;"></span></div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Phản ánh quá hạn</div><div class="kpi-val" style="color:#b91c1c;">${s.overdueCount || 0}</div><div class="kpi-sub">Cần đôn đốc xử lý ngay</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Mức độ hài lòng</div><div class="kpi-val" style="color:#047857;">${s.satisfactionRate || 0}%</div><div class="kpi-sub">TB ${s.avgSatisfaction || 0}/5 ★ (${s.satisfactionCnt || 0} lượt đánh giá)</div></div>
				</div>
				<div class="pgd-fb-section" style="margin-bottom:16px;">
					<h4>Phản ánh quá hạn &amp; Ưu tiên cao cần xử lý</h4>
					<table class="wp-list-table widefat fixed striped">
						<thead><tr><th style="width:140px;">Mã PA</th><th>Tiêu đề</th><th style="width:120px;">Địa bàn</th><th style="width:180px;">Bộ phận phụ trách</th><th style="width:160px;">Hạn xử lý</th><th style="width:100px;">Thao tác</th></tr></thead>
						<tbody>${urgentRows}</tbody>
					</table>
				</div>
				<div class="pgd-fb-stats-tables">
					${renderDetailTable('Thống kê theo Lĩnh vực', s.byFieldDetail)}
					${renderDetailTable('Thống kê theo Địa bàn', s.byAreaDetail)}
					${renderDetailTable('Thống kê theo Bộ phận phụ trách', s.byDeptDetail)}
				</div>
			`);
		});
	}
})(jQuery);
