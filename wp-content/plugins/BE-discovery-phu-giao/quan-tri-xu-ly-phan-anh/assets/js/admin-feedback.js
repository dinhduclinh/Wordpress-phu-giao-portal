(function ($) {
	'use strict';

	const { restBase, nonce, listUrl, replyUrl, hamletLeaders = [] } = window.pgdFeedbackConfig || {};
	if (!restBase) return;

	function findHamletLeader(area) {
		const norm = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\u0111/g, 'd').replace(/\s+/g, ' ').trim();
		const target = norm(area);
		return hamletLeaders.find((h) => norm(h.area) === target) || null;
	}

	let toastTimer = null;
	function showNotice(msg, type = 'success') {
		let $toast = $('#pgd-fb-toast');
		if (!$toast.length) {
			$toast = $('<div id="pgd-fb-toast" role="status" aria-live="polite"></div>').appendTo('body');
		}
		const isErr = type === 'error';
		$toast
			.stop(true, true)
			.css({
				position: 'fixed',
				top: '44px',
				right: '20px',
				zIndex: 99999,
				maxWidth: '380px',
				padding: '12px 16px',
				borderRadius: '8px',
				border: isErr ? '1px solid #fecaca' : '1px solid #a7f3d0',
				background: isErr ? '#fef2f2' : '#ecfdf5',
				color: isErr ? '#991b1b' : '#065f46',
				boxShadow: '0 10px 25px rgba(15, 23, 42, 0.14)',
				display: 'flex',
				alignItems: 'flex-start',
				gap: '10px',
				fontSize: '13px',
				fontWeight: 500,
				lineHeight: 1.45,
			})
			.html(`
				<span style="flex:1;">${esc(msg)}</span>
				<button type="button" id="pgd-fb-toast-close" style="background:none;border:none;cursor:pointer;color:inherit;font-size:16px;line-height:1;padding:0;">&times;</button>
			`)
			.fadeIn(140);
		$toast.off('click', '#pgd-fb-toast-close').on('click', '#pgd-fb-toast-close', () => $toast.fadeOut(150));
		if (toastTimer) clearTimeout(toastTimer);
		toastTimer = setTimeout(() => $toast.fadeOut(250), 4200);
	}

	try {
		const savedToast = sessionStorage.getItem('pgd_fb_toast');
		if (savedToast) {
			sessionStorage.removeItem('pgd_fb_toast');
			const parsed = JSON.parse(savedToast);
			if (parsed && parsed.msg) {
				showNotice(parsed.msg, parsed.type || 'success');
			}
		}
	} catch (e) {
		// ignore storage error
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
	const pageState = { page: 1, perPage: 10 };
	const listMode = $('#pgd-fb-list-root').data('mode') || 'all';
	const listPageUrl = $('#pgd-fb-list-root').data('page-url') || listUrl;
	const canAssign = !!(window.pgdFeedbackConfig && window.pgdFeedbackConfig.canAssign);
	const canHandle = !!(window.pgdFeedbackConfig && window.pgdFeedbackConfig.canHandle);

	const ICONS = {
		eye: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
		assign: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/></svg>',
		reply: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
		close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
	};

	function renderTable() {
		const total = fbCache.length;
		const perPage = pageState.perPage;
		const totalPages = Math.max(1, Math.ceil(total / perPage));
		pageState.page = Math.min(Math.max(1, pageState.page || 1), totalPages);
		const start = (pageState.page - 1) * perPage;
		const slice = fbCache.slice(start, start + perPage);

		const html = slice.length ? slice.map((item, idx) => {
			const modClsMap = {
				verified: 'pgd-fb-badge-verified',
				rejected: 'pgd-fb-badge-rejected',
				spam: 'pgd-fb-badge-spam',
				pending: 'pgd-fb-badge-pending',
			};
			const modCls = modClsMap[item.moderationStatus] || 'pgd-fb-badge-pending';
			const prioCls = `pgd-fb-badge-${item.priority || 'normal'}`;
			const overdueHtml = item.isOverdue ? '<span class="pgd-fb-badge pgd-fb-badge-overdue">Quá hạn</span>' : '';
			const satHtml = item.satisfactionRating > 0 ? `<div class="description">Hài lòng: ${item.satisfactionRating}/5 ★</div>` : '';

			let rowActionHtml = '';
			let titleUrl = `${listPageUrl}&feedback_id=${item.id}&action=view`;
			if (listMode === 'reply') {
				titleUrl = `${listPageUrl}&feedback_id=${item.id}`;
				rowActionHtml = `<span class="edit"><a href="${esc(titleUrl)}">Trả lời</a></span>`;
			} else if (item.processStatus === 'closed') {
				rowActionHtml = `<span class="view"><a href="${esc(titleUrl)}">Xem</a></span>`;
			} else if (item.moderationStatus === 'pending') {
				rowActionHtml = canAssign ? `<span class="view"><a href="${esc(titleUrl)}">Tiếp nhận</a></span>` : `<span class="view"><a href="${esc(titleUrl)}">Xem</a></span>`;
			} else if (canHandle && item.processStatus === 'processing') {
				const replyPageUrl = `${replyUrl || listUrl}&feedback_id=${item.id}`;
				rowActionHtml = `<span class="edit"><a href="${esc(replyPageUrl)}">Trả lời</a></span>`;
			} else if (item.processStatus === 'resolved' || item.moderationStatus === 'rejected' || item.moderationStatus === 'spam') {
				rowActionHtml = canHandle ? `<span class="trash"><a href="#" class="pgd-fb-close-btn" data-id="${item.id}">Đóng</a></span>` : `<span class="view"><a href="${esc(titleUrl)}">Xem</a></span>`;
			} else if (item.moderationStatus === 'verified') {
				titleUrl = `${listPageUrl}&feedback_id=${item.id}&action=assign`;
				rowActionHtml = canAssign ? `<span class="edit"><a href="${esc(titleUrl)}">Phân công</a></span>` : `<span class="view"><a href="${esc(listPageUrl)}&feedback_id=${item.id}&action=view">Xem</a></span>`;
			} else {
				rowActionHtml = `<span class="view"><a href="${esc(titleUrl)}">Xem</a></span>`;
			}

			return `
			<tr>
				<td style="text-align:center;">${start + idx + 1}</td>
				<td>
					<strong><code>${esc(item.ticketCode)}</code></strong>
					<div class="description">Kênh: ${esc((item.sourceChannel || 'web').toUpperCase())}</div>
					<div class="description">${esc(item.createdAt)}</div>
				</td>
				<td class="title column-title has-row-actions column-primary">
					<strong><a href="${esc(titleUrl)}" class="row-title">${esc(item.title)}</a></strong>
					<div class="description">${esc(item.senderName)}${item.senderPhone ? ' • ' + esc(item.senderPhone) : ''}</div>
					<div class="row-actions">${rowActionHtml}</div>
				</td>
				<td>
					<div>${esc(item.fieldLabel)}</div>
					<div class="description">Đối tượng: <strong>${esc(item.handlerTypeLabel || 'Chính quyền')}</strong></div>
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
			</tr>`;
		}).join('') : '<tr><td colspan="6">Không có phản ánh nào phù hợp.</td></tr>';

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
			handler_type: $('#pgd-fb-f-handler').val() || 'all',
			moderation_status: $('#pgd-fb-f-mod').val() || 'all',
			process_status: $('#pgd-fb-f-proc').val() || 'all',
			search: $('#pgd-fb-f-search').val() || '',
		});
		api('/feedbacks?' + params.toString()).done((res) => {
			fbCache = res.data || [];
			renderTable();
        }).fail((xhr) => {
            $("#pgd-fb-tbody").html('<tr><td colspan="6">Unable to load feedback data. Reload the page and try again.</td></tr>');
            $("#pgd-fb-pag").hide();
        });
	}

	if ($('#pgd-fb-tbody').length) {
		loadFeedbacks();
		$('#pgd-fb-f-field, #pgd-fb-f-area, #pgd-fb-f-priority, #pgd-fb-f-handler, #pgd-fb-f-mod, #pgd-fb-f-proc').on('change', () => { pageState.page = 1; loadFeedbacks(); });
		$('#pgd-fb-f-search').on('input search', () => { pageState.page = 1; loadFeedbacks(); });
		$(document).on('click', '.pgd-fb-pg', function () {
			if ($(this).prop('disabled')) return;
			pageState.page = Number($(this).data('p')) || 1;
			renderTable();
		});
		$(document).on('click', '.pgd-fb-close-btn', function (e) {
			e.preventDefault();
			if (!confirm('Đóng hồ sơ phản ánh này?')) return;
			api(`/feedbacks/${$(this).data('id')}`, 'PUT', { closeTicket: true }).done(() => {
				showNotice('Đã đóng hồ sơ phản ánh.');
				loadFeedbacks();
			}).fail((x) => showNotice(x.responseJSON?.message || 'Không thể đóng hồ sơ.', 'error'));
		});
	}

	if ($('#pgd-fb-detail-page').length) {
		const feedbackId = Number($('#pgd-fb-detail-page').data('id'));
		const detailMode = $('#pgd-fb-detail-page').data('mode') || 'all';
		const canAssign = !!(window.pgdFeedbackConfig && window.pgdFeedbackConfig.canAssign);
		const canHandle = !!(window.pgdFeedbackConfig && window.pgdFeedbackConfig.canHandle);
		let evidenceDraft = [];
		let citizenFiles = [];
		let lbList = [];
		let lbIndex = 0;

		function updateStatusBadge(item) {
			const clsMap = {
				resolved: 'pgd-fb-badge-verified',
				processing: 'pgd-fb-badge-normal',
				received: 'pgd-fb-badge-high',
				submitted: 'pgd-fb-badge-pending',
				rejected: 'pgd-fb-badge-rejected',
				closed: 'pgd-fb-badge-closed',
			};
			const cls = clsMap[item.processStatus] || 'pgd-fb-badge-pending';
			$('#pgd-fb-status-badge')
				.attr('class', `pgd-fb-badge ${cls}`)
				.text(item.processLabel || 'Đã gửi');
		}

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

		api(`/feedbacks/${feedbackId}`).done((res) => {
			const item = res.data;
			if (!item) return;
			const modePrefix = detailMode === 'assign' ? 'Phân công xử lý' : (detailMode === 'reply' ? 'Trả lời phản ánh' : 'Chi tiết phản ánh');
			$('#pgd-fb-page-title').text(`${modePrefix} ${item.ticketCode}`);
			updateStatusBadge(item);

			const metaCells = [
				['Người gửi', item.senderName || '-'],
				['Số điện thoại', item.senderPhone || '-'],
				['Email', item.senderEmail || '-'],
				['Kênh tiếp nhận', (item.sourceChannel || 'web').toUpperCase()],
				['Thời gian gửi', item.createdAt || '-'],
				['Lĩnh vực', item.fieldLabel || '-'],
				['Đối tượng xử lý', item.handlerTypeLabel || 'Chính quyền'],
				['Địa bàn', item.area || 'Chưa rõ'],
				['Địa chỉ chi tiết', item.addressDetail || '-'],
				['Mức độ ưu tiên', item.priorityLabel || 'Bình thường'],
				['Người dân đề nghị', item.requestedHandlerTypeLabel || 'Chính quyền'],
			];
			$('#pgd-fb-detail-meta-grid').html(metaCells.map(([k, v]) => `
				<div class="pgd-fb-meta-item">
					<span class="pgd-fb-meta-label">${esc(k)}</span>
					<span class="pgd-fb-meta-val">${esc(v)}</span>
				</div>
			`).join(''));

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

			let currentItem = item;
			const assignedHandler = ['truong_ap', 'chinh_quyen'].includes(item.handlerType) ? item.handlerType : (item.requestedHandlerType || 'chinh_quyen');
			$('#pgd-fb-mod-handler').val(assignedHandler);
			$('#pgd-fb-handler').val(assignedHandler);

			function updateHandlerHint(ht) {
				if (ht === 'truong_ap') {
					const ld = findHamletLeader(item.area);
					$('#pgd-fb-mod-handler-hint').text(ld ? `Sẽ chuyển cho: ${ld.name} (Trưởng ${ld.area}${ld.phone ? ` - ${ld.phone}` : ''})` : `Ấp ${item.area || 'này'} chưa có tài khoản Trưởng ấp được gán. Hãy tạo hoặc gán đúng ấp cho tài khoản trước khi chuyển đơn.`);
				} else {
					$('#pgd-fb-mod-handler-hint').text('Sẽ chuyển về UBND Xã Phú Giáo xử lý');
				}
			}
			updateHandlerHint(assignedHandler);
			$('#pgd-fb-mod-handler').off('change').on('change', function () {
				updateHandlerHint($(this).val());
			});
			$('#pgd-fb-btn-switch-handler').off('click').on('click', function () {
				const nextHt = $('#pgd-fb-mod-handler').val();
				api(`/feedbacks/${feedbackId}`, 'PUT', { handlerType: nextHt }).done((r) => {
					currentItem = r.data || currentItem;
					showNotice(`Đã chuyển đối tượng xử lý sang: ${currentItem.handlerTypeLabel}.`);
				}).fail((x) => showNotice(x.responseJSON?.message || 'Không thể đổi đối tượng.', 'error'));
			});

			$('#pgd-fb-handler').off('change').on('change', function () {
				const ht = $(this).val();
				if (ht === 'truong_ap') {
					const ld = findHamletLeader(item.area);
					$('#pgd-fb-dept').val(ld ? `Ban điều hành ${ld.area}` : '');
					$('#pgd-fb-staff').val(ld ? `${ld.name} (Trưởng ${ld.area}${ld.phone ? ` - ${ld.phone}` : ''})` : '');
				} else {
					$('#pgd-fb-dept').val('UBND Xã Phú Giáo');
					$('#pgd-fb-staff').val('');
				}
			});

			if ($('#pgd-fb-btn-transfer-handler').length) {
				if (!canAssign) { $('#pgd-fb-btn-transfer-handler').hide(); }
				const nextLabel = (item.handlerType === 'truong_ap') ? 'Chuyển sang Chính quyền (UBND Xã)' : 'Chuyển về Trưởng ấp';
				const nextVal = (item.handlerType === 'truong_ap') ? 'chinh_quyen' : 'truong_ap';
				$('#pgd-fb-btn-transfer-handler').text(nextLabel).off('click').on('click', function () {
					if (!confirm(`Xác nhận ${nextLabel.toLowerCase()}?`)) return;
					api(`/feedbacks/${feedbackId}`, 'PUT', { handlerType: nextVal }).done(() => {
						showNotice(`Đã ${nextLabel.toLowerCase()}.`);
						window.location.reload();
					}).fail((x) => showNotice(x.responseJSON?.message || 'Không thể chuyển đối tượng.', 'error'));
				});
			}
			evidenceDraft = Array.isArray(item.evidenceFiles) ? item.evidenceFiles.slice() : [];
			if (!canAssign) { $('#pgd-fb-mod-box').hide(); }
			if (!canHandle) {
				$('#pgd-fb-form').find('textarea, input, select, button').prop('disabled', true);
				$('#pgd-fb-form').find('.pgd-fb-page-actions').hide();
				$('#pgd-fb-form').find('#pgd-fb-response').closest('.pgd-fb-section').hide();
			}
			if (detailMode === 'view') {
				const isModerated = item.moderationStatus !== 'pending' || item.processStatus === 'closed';
				if (isModerated) {
					$('#pgd-fb-mod-box').hide();
				}
				if (item.responseContent) {
					$('#pgd-fb-ro-heading').html('<span class="dashicons dashicons-yes-alt"></span> Kết quả trả lời của cơ quan chức năng');
					$('#pgd-fb-ro-meta').html(
						`<strong>Đơn vị xử lý:</strong> ${esc(item.assignedDepartment || '-')} &nbsp;|&nbsp; ` +
						`<strong>Cán bộ:</strong> ${esc(item.assignedStaff || '-')} &nbsp;|&nbsp; ` +
						`<strong>Thời gian trả lời:</strong> ${esc(item.respondedAt || '-')}`
					);
					$('#pgd-fb-ro-content').text(item.responseContent);
					if (evidenceDraft.length) {
						$('#pgd-fb-ro-ev-wrap').show();
						$('#pgd-fb-ro-ev').html(evidenceDraft.map((f, idx) => `
							<button type="button" class="pgd-fb-thumb pgd-fb-ev-preview" data-idx="${idx}">
								${renderThumbMedia(f)}
								<span class="pgd-fb-thumb-name">${esc(f.name)}</span>
							</button>
						`).join(''));
					}
					if (item.satisfactionRating > 0) {
						$('#pgd-fb-ro-sat').html(
							`<strong>Đánh giá hài lòng của công dân:</strong> ${item.satisfactionRating}/5 ★` +
							(item.satisfactionNote ? ` — "${esc(item.satisfactionNote)}"` : '')
						).show();
					}
					$('#pgd-fb-readonly-response-box').show();
				} else if (isModerated && (item.moderationStatus === 'rejected' || item.moderationStatus === 'spam')) {
					$('#pgd-fb-ro-heading').html('<span class="dashicons dashicons-dismiss" style="color:#b91c1c;"></span> Thông tin từ chối / Đánh dấu Spam');
					$('#pgd-fb-ro-meta').text(`Trạng thái kiểm duyệt: ${item.moderationLabel}`);
					$('#pgd-fb-ro-content').text(item.moderationNote || 'Không có ghi chú.');
					$('#pgd-fb-readonly-response-box').show();
				}
			}
			$('#pgd-fb-dept').val(item.assignedDepartment || '');
			$('#pgd-fb-staff').val(item.assignedStaff || '');
			$('#pgd-fb-due').val(item.dueDate || '');
			$('#pgd-fb-response').val(item.responseContent || '');
			if ($('#pgd-fb-assign-summary').length) {
				$('#pgd-fb-assign-summary').html(
					`<strong>Đơn vị xử lý:</strong> ${esc(item.assignedDepartment || 'Chưa phân công')} &nbsp;|&nbsp; ` +
					`<strong>Cán bộ phụ trách:</strong> ${esc(item.assignedStaff || 'Chưa phân công')} &nbsp;|&nbsp; ` +
					`<strong>Hạn xử lý:</strong> ${esc(item.dueDate || '-')}`
				);
			}
			renderEvidenceList();
		}).fail(() => showNotice('Không tải được thông tin phản ánh.', 'error'));

		function submitModeration(status, okMsg) {
			const note = $('#pgd-fb-mod-note-input').val().trim();
			if (!note) {
				showNotice('Vui lòng nhập lý do trước khi xác nhận.', 'error');
				$('#pgd-fb-mod-note-input').trigger('focus');
				return;
			}
			const backUrl = $('#pgd-fb-detail-page').data('back-url') || listUrl;
			$('#pgd-fb-note-confirm').prop('disabled', true);
			api(`/feedbacks/${feedbackId}`, 'PUT', {
				moderationStatus: status,
				moderationNote: note,
			}).done(() => {
				$('#pgd-fb-note-modal').hide();
				try {
					sessionStorage.setItem('pgd_fb_toast', JSON.stringify({ msg: okMsg, type: 'success' }));
				} catch (err) {
					// ignore storage error
				}
				window.location.href = backUrl;
			}).fail((x) => showNotice(x.responseJSON?.message || 'Lỗi cập nhật kiểm duyệt.', 'error')).always(() => {
				$('#pgd-fb-note-confirm').prop('disabled', false);
			});
		}

		function openModerationNoteModal(status) {
			const isReject = status === 'rejected';
			$('#pgd-fb-note-modal-title').text(isReject ? 'Lý do từ chối phản ánh' : 'Lý do đánh dấu spam / không hợp lệ');
			$('#pgd-fb-mod-note-input').attr('placeholder', isReject ? 'Nhập lý do từ chối...' : 'Nhập lý do đánh dấu spam / không hợp lệ...').val('');
			$('#pgd-fb-note-confirm').text(isReject ? 'Xác nhận từ chối' : 'Xác nhận đánh dấu spam').data('status', status);
			$('#pgd-fb-note-modal').css('display', 'flex');
			$('#pgd-fb-mod-note-input').trigger('focus');
		}

		function closeModerationNoteModal() {
			$('#pgd-fb-note-modal').hide();
		}
		$('#pgd-fb-note-cancel').on('click', closeModerationNoteModal);
		$('#pgd-fb-note-modal .pgd-fb-note-backdrop').on('click', closeModerationNoteModal);
		$('#pgd-fb-note-confirm').on('click', function () {
			const status = $(this).data('status');
			const message = status === 'rejected' ? 'Đã từ chối phản ánh.' : 'Đã đánh dấu Spam / Không hợp lệ.';
			submitModeration(status, message);
		});
		$(document).on('keydown.pgdFbNote', (event) => {
			if (event.key === 'Escape' && $('#pgd-fb-note-modal').is(':visible')) closeModerationNoteModal();
		});

		$('#pgd-fb-btn-received').on('click', () => api('/feedbacks/received', 'POST', { id: feedbackId }).done(() => {
			showNotice('Đã tiếp nhận phản ánh.');
			window.location.reload();
		}).fail((x) => showNotice(x.responseJSON?.message || 'Không thể tiếp nhận phản ánh.', 'error')));
		$('#pgd-fb-btn-reject, #pgd-fb-btn-spam').prop('disabled', !canAssign);
		$('#pgd-fb-btn-reject').on('click', () => openModerationNoteModal('rejected'));
		$('#pgd-fb-btn-spam').on('click', () => openModerationNoteModal('spam'));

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
			let payload = {};
			if (detailMode === 'reply') {
				const respText = $('#pgd-fb-response').val().trim();
				if (!respText) {
					showNotice('Vui lòng nhập nội dung trả lời phản ánh.', 'error');
					$('#pgd-fb-response').focus();
					return;
				}
				payload = {
					responseContent: respText,
					evidenceFiles: evidenceDraft,
				};
			} else {
				const dept = $('#pgd-fb-dept').val().trim();
				const staff = $('#pgd-fb-staff').val().trim();
				if (!dept || !staff) {
					showNotice('Vui lòng nhập đầy đủ Bộ phận phụ trách và Cán bộ xử lý.', 'error');
					(!dept ? $('#pgd-fb-dept') : $('#pgd-fb-staff')).focus();
					return;
				}
				payload = {
					handlerType: $('#pgd-fb-handler').val() || 'chinh_quyen',
					assignedDepartment: dept,
					assignedStaff: staff,
					dueDate: $('#pgd-fb-due').val(),
				};
			}
			const backUrl = $('#pgd-fb-detail-page').data('back-url') || listUrl;
			api(`/feedbacks/${feedbackId}`, 'PUT', payload).done(() => {
				const okMsg = detailMode === 'assign'
					? 'Đã lưu phân công xử lý (Đang xử lý).'
					: (detailMode === 'reply' ? 'Đã gửi trả lời phản ánh (Đã giải quyết).' : 'Đã lưu xử lý phản ánh.');
				try {
					sessionStorage.setItem('pgd_fb_toast', JSON.stringify({ msg: okMsg, type: 'success' }));
				} catch (err) {
					// ignore storage error
				}
				window.location.href = backUrl;
			}).fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu thông tin xử lý.', 'error'));
		});
	}

	if ($('#pgd-fb-stats-root').length) {
		function renderDetailTable(title, rows) {
			const list = Array.isArray(rows) ? rows : [];
			const body = list.length ? list.map((r, idx) => `
				<tr>
					<td style="text-align:center;">${idx + 1}</td>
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
			`).join('') : '<tr><td colspan="7">Chưa có dữ liệu</td></tr>';
			return `
				<div class="pgd-fb-section">
					<h4>${esc(title)}</h4>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:46px;text-align:center;">STT</th>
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
			const urgentRows = urgent.length ? urgent.map((u, idx) => `
				<tr>
					<td style="text-align:center;">${idx + 1}</td>
					<td><code>${esc(u.ticketCode)}</code></td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="${esc(listUrl)}&feedback_id=${u.id}" class="row-title">${esc(u.title)}</a></strong>
						<div class="row-actions"><span class="edit"><a href="${esc(listUrl)}&feedback_id=${u.id}">Xử lý ngay</a></span></div>
					</td>
					<td>${esc(u.area || '-')}</td>
					<td>${esc(u.assignedDepartment || 'Chưa phân công')}</td>
					<td>${u.dueDate ? esc(u.dueDate) : '-'}${u.isOverdue ? ' <span class="pgd-fb-badge pgd-fb-badge-overdue">Quá hạn</span>' : ''}</td>
				</tr>
			`).join('') : '<tr><td colspan="6">Không có phản ánh quá hạn hay khẩn cấp tồn đọng.</td></tr>';

			$('#pgd-fb-stats-root').html(`
				<div class="pgd-fb-kpis">
					<div class="pgd-fb-kpi"><div class="kpi-label">Tổng số phản ánh</div><div class="kpi-val">${s.total || 0}</div><div class="kpi-sub">Hợp lệ: ${s.validTotal || 0} | Spam: ${s.spamCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Chờ kiểm duyệt</div><div class="kpi-val" style="color:#b45309;">${s.pendingCount || 0}</div><div class="kpi-sub">Đã xác minh: ${s.verifiedCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Đang xử lý</div><div class="kpi-val" style="color:#0369a1;">${s.inProgressCount || 0}</div><div class="kpi-sub">Đã hoàn thành: ${s.resolvedCount || 0}</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Tỷ lệ hoàn thành</div><div class="kpi-val" style="color:#15803d;">${s.completionRate || 0}%</div><div class="kpi-bar pgd-fb-bar" style="margin-top:6px;"><span style="width:${s.completionRate || 0}%;"></span></div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Phản ánh quá hạn</div><div class="kpi-val" style="color:#b91c1c;">${s.overdueCount || 0}</div><div class="kpi-sub">Cần đôn đốc xử lý ngay</div></div>
					<div class="pgd-fb-kpi"><div class="kpi-label">Mức độ hài lòng</div><div class="kpi-val" style="color:#047857;">${s.satisfactionRate || 0}%</div><div class="kpi-sub">TB ${s.avgSatisfaction || 0}/5 ★ (${s.satisfactionCnt || 0} lượt đánh giá)</div></div>
				</div>
				<div class="pgd-fb-section" style="margin-bottom:16px;">
					<h4>Phản ánh quá hạn &amp; Ưu tiên cao cần xử lý</h4>
					<table class="wp-list-table widefat fixed striped">
						<thead><tr><th style="width:46px;text-align:center;">STT</th><th style="width:140px;">Mã PA</th><th>Tiêu đề</th><th style="width:120px;">Địa bàn</th><th style="width:180px;">Bộ phận phụ trách</th><th style="width:160px;">Hạn xử lý</th></tr></thead>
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
