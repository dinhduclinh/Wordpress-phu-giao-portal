(function ($) {
	'use strict';

	const { restBase, nonce, canApprove } = window.pgdContentConfig || {};
	if (!restBase) return;

	function showNotice(msg, type = 'success') {
		const $n = $('#pgd-content-notice');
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

	function setEditorContent(id, html) {
		const val = html || '';
		$('#' + id).val(val);
		if (window.tinymce && tinymce.get(id)) {
			tinymce.get(id).setContent(val);
		}
	}

	function getEditorContent(id) {
		if (window.tinymce && tinymce.get(id)) {
			return tinymce.get(id).getContent();
		}
		return $('#' + id).val() || '';
	}

	function normText(s) {
		return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
	}

	function toSlug(s) {
		return normText(s).replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
	}

	function matchItemQuery(item, qNorm) {
		if (!qNorm) return true;
		return Object.values(item).some((v) => {
			if (v === null || v === undefined || typeof v === 'object') return false;
			return normText(v).includes(qNorm);
		});
	}

	function paginateTable(tbodySel, items, renderRow, emptyHtml, state, perPage = 20) {
		const $tbody = $(tbodySel);
		const $table = $tbody.closest('table');
		let $searchNav = $table.prev('.pgd-search-nav');
		if (!$searchNav.length) {
			$searchNav = $('<div class="tablenav top pgd-search-nav" style="margin:8px 0;"><p class="search-box" style="float:right;margin:0;"><input type="search" class="pgd-table-search" placeholder="Tìm kiếm trong bảng..." style="width:260px;" /></p><br class="clear"></div>');
			$table.before($searchNav);
		}
		state.items = items;
		$searchNav.off('input search', '.pgd-table-search').on('input search', '.pgd-table-search', function () {
			state.query = $(this).val() || '';
			state.page = 1;
			paginateTable(tbodySel, state.items, renderRow, emptyHtml, state, perPage);
		});

		const qNorm = normText((state.query || '').trim());
		const filtered = qNorm ? items.filter((it) => matchItemQuery(it, qNorm)) : items;
		const total = filtered.length;
		const totalPages = Math.max(1, Math.ceil(total / perPage));
		state.page = Math.min(Math.max(1, state.page || 1), totalPages);
		const start = (state.page - 1) * perPage;
		const slice = filtered.slice(start, start + perPage);
		$tbody.html(slice.length ? slice.map((item, idx) => renderRow(item, start + idx + 1)).join('') : emptyHtml);

		let $nav = $table.next('.pgd-tablenav-pag');
		if (!$nav.length) {
			$nav = $('<div class="tablenav bottom pgd-tablenav-pag"><div class="tablenav-pages"></div><br class="clear"></div>');
			$table.after($nav);
		}
		const prevDis = state.page <= 1 ? 'disabled' : '';
		const nextDis = state.page >= totalPages ? 'disabled' : '';
		$nav.find('.tablenav-pages').html(`
			<span class="displaying-num">${total} mục</span>
			<span class="pagination-links">
				<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="1" ${prevDis}>&laquo;</button>
				<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="${state.page - 1}" ${prevDis}>&lsaquo;</button>
				<span class="paging-input"><span class="tablenav-paging-text">Trang ${state.page} / <span class="total-pages">${totalPages}</span></span></span>
				<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="${state.page + 1}" ${nextDis}>&rsaquo;</button>
				<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="${totalPages}" ${nextDis}>&raquo;</button>
			</span>
		`);
		$nav.off('click', '.pgd-pg-btn').on('click', '.pgd-pg-btn', function () {
			const next = Number($(this).data('p'));
			if (!next || next === state.page) return;
			state.page = next;
			paginateTable(tbodySel, state.items, renderRow, emptyHtml, state, perPage);
		});
	}

	/* ── UC 1: Biên tập tin bài & văn bản ── */
	let articlesCache = [];
	let artTypeFilter = 'all';
	const artPageState = { page: 1 };
	function toggleEventFields() {
		const isEvent = $('#pgd-ar-type').val() === 'event';
		$('.pgd-event-fields').toggle(isEvent);
	}
	function typeLabel(t) {
		if (t === 'event') return 'Sự kiện';
		if (t === 'notice') return 'Thông báo';
		return 'Tin tức';
	}
	function openPreviewModal(item) {
		if (!item) return;
		const catText = item.contentType === 'event' ? (item.eventStatusLabel || 'Sự kiện') : (item.categoryLabel || 'Tin tức');
		$('#pgd-pv-breadcrumb').html(`Trang chủ &rsaquo; Tin tức &amp; Sự kiện &rsaquo; <strong style="color:#065f46;">${esc(catText)}</strong>`);
		$('#pgd-pv-title').text(item.title || '');
		const metaParts = [
			item.author,
			item.publishedAt,
			`${item.views || 0} lượt xem`,
		].filter(Boolean);
		$('#pgd-pv-meta').text(metaParts.join('  •  '));
		$('#pgd-pv-content').html(item.content || '<em>Chưa có nội dung chi tiết.</em>');
		if (item.source || item.sourceUrl) {
			const linkHtml = item.sourceUrl ? ` — <a href="${esc(item.sourceUrl)}" target="_blank" rel="noopener noreferrer" style="color:#047857;font-weight:600;">Xem bài viết gốc &rarr;</a>` : '';
			$('#pgd-pv-source').html(`<strong>Nguồn:</strong> ${esc(item.source || 'Tổng hợp')}${linkHtml}`).show();
		} else {
			$('#pgd-pv-source').hide();
		}
		$('#pgd-preview-modal').fadeIn(120);
	}
	$(document).on('click', '.pgd-pv-close, #pgd-preview-modal .pgd-modal-backdrop', () => $('#pgd-preview-modal').fadeOut(120));
	$(document).on('keydown', (e) => {
		if (e.key === 'Escape') {
			$('.pgd-editor-block.pgd-editor-fullscreen').removeClass('pgd-editor-fullscreen');
		}
	});
	function loadArticles() {
		api(`/articles?include_all=1&content_type=${encodeURIComponent(artTypeFilter)}`).done((res) => {
			articlesCache = (res.data || []).filter((x) => x.contentType !== 'notice');
			paginateTable('#pgd-articles-tbody', articlesCache, (a) => {
				const locked = !canApprove && (a.workflowStatus === 'approved' || a.workflowStatus === 'published');
				const canDel = canApprove || a.workflowStatus === 'draft' || a.workflowStatus === 'rejected';
				return `
				<tr>
					<td class="title column-title has-row-actions column-primary">
						<strong>${locked ? esc(a.title) : `<a href="#" class="row-title pgd-ar-edit" data-id="${a.id}">${esc(a.title)}</a>`}</strong>
						${a.docNumber ? `<div class="description">Số hiệu: ${esc(a.docNumber)}</div>` : ''}
						${a.contentType === 'event' && a.eventStartDate ? `<div class="description">${esc(a.eventStartDate)} · ${esc(a.eventLocation)}</div>` : ''}
						${a.reviewNote ? `<div class="description" style="color:#b32d2e;">Lý do từ chối: ${esc(a.reviewNote)}</div>` : ''}
						<div class="row-actions">
							<span><a href="#" class="pgd-ar-preview" data-id="${a.id}">Xem trước</a> | </span>
							${locked ? '<span style="color:#646970;">Đã khóa chỉnh sửa</span>' : `<span class="edit"><a href="#" class="pgd-ar-edit" data-id="${a.id}">Sửa</a>${canDel ? ' | ' : ''}</span>`}
							${canDel ? `<span class="trash"><a href="#" class="submitdelete pgd-ar-del" data-id="${a.id}">Xóa</a></span>` : ''}
						</div>
					</td>
					<td>${esc(typeLabel(a.contentType))} · ${esc(a.contentType === 'event' ? a.eventStatusLabel : a.categoryLabel)}</td>
					<td>${esc(a.author)}</td>
					<td>${esc(a.statusLabel)}</td>
					<td>${esc(a.createdAt || '-')}</td>
					<td>v${a.versionNumber}</td>
				</tr>`;
			}, '<tr><td colspan="6">Chưa có tin bài hoặc sự kiện nào.</td></tr>', artPageState, 20);
		}).fail((x) => {
			$('#pgd-articles-tbody').html(`<tr><td colspan="6" style="color:#b32d2e;">Không tải được dữ liệu (${esc(x.responseJSON?.message || x.statusText || 'Lỗi kết nối')}).</td></tr>`);
		});
	}
	if ($('#pgd-articles-tbody').length) {
		loadArticles();
		$('.pgd-art-filter').on('click', function (e) {
			e.preventDefault();
			$('.pgd-art-filter').removeClass('current');
			$(this).addClass('current');
			artTypeFilter = $(this).data('type');
			artPageState.page = 1;
			loadArticles();
		});
		let arSlugManual = false;
		$('#pgd-ar-slug').on('input', function () { arSlugManual = $(this).val().trim() !== ''; });
		$('#pgd-ar-title').on('input', function () {
			if (!arSlugManual) {
				$('#pgd-ar-slug').val(toSlug($(this).val()));
			}
		});
		$('#pgd-ar-type').on('change', toggleEventFields);
		$('#pgd-add-art-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-article-form')[0].reset();
			$('#pgd-ar-id').val('');
			$('#pgd-ar-slug').val('');
			arSlugManual = false;
			toggleEventFields();
			setEditorContent('pgd-ar-content', '');
			$('#pgd-art-modal-title').text('Soạn tin tức / sự kiện mới');
			$('#pgd-article-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-art-close, #pgd-article-modal .pgd-modal-backdrop', () => $('#pgd-article-modal').fadeOut(120));
		$('#pgd-ar-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh đại diện', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-ar-image').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$(document).on('click', '.pgd-ar-preview', function (e) {
			e.preventDefault();
			openPreviewModal(articlesCache.find((x) => x.id === Number($(this).data('id'))));
		});
		$(document).on('click', '.pgd-ar-edit', function (e) {
			e.preventDefault();
			const a = articlesCache.find((x) => x.id === Number($(this).data('id')));
			if (!a) return;
			$('#pgd-ar-id').val(a.id);
			$('#pgd-art-modal-title').text(`Chỉnh sửa: ${a.title}`);
			$('#pgd-ar-title').val(a.title);
			$('#pgd-ar-slug').val(a.slug || '');
			arSlugManual = false;
			$('#pgd-ar-type').val(a.contentType || 'article');
			$('#pgd-ar-category').val(a.category || 'digital');
			$('#pgd-ar-docnum').val(a.docNumber || '');
			$('#pgd-ar-author').val(a.author || '');
			$('#pgd-ar-status').val(a.workflowStatus || 'draft');
			$('#pgd-ar-featured').prop('checked', a.isFeatured);
			$('#pgd-ar-image').val(a.image || '');
			$('#pgd-ar-ev-start').val(a.eventStartDate || '');
			$('#pgd-ar-ev-end').val(a.eventEndDate || '');
			$('#pgd-ar-ev-time').val(a.eventTime || '');
			$('#pgd-ar-ev-loc').val(a.eventLocation || '');
			$('#pgd-ar-ev-status').val(a.eventStatus || 'upcoming');
			toggleEventFields();
			setEditorContent('pgd-ar-content', a.content || '');
			$('#pgd-article-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-ar-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa bài viết này?')) return;
			api(`/articles/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa bài viết.'); loadArticles(); });
		});
		$('#pgd-article-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-ar-id').val();
			const image = $('#pgd-ar-image').val().trim();
			if (!image) {
				showNotice('Vui lòng chọn ảnh đại diện.', 'error');
				$('#pgd-ar-image').focus();
				return;
			}
			api(id ? `/articles/${id}` : '/articles', id ? 'PUT' : 'POST', {
				title: $('#pgd-ar-title').val().trim(),
				slug: $('#pgd-ar-slug').val().trim(),
				contentType: $('#pgd-ar-type').val(),
				category: $('#pgd-ar-category').val(),
				docNumber: $('#pgd-ar-docnum').val().trim(),
				author: $('#pgd-ar-author').val().trim(),
				workflowStatus: $('#pgd-ar-status').val(),
				isFeatured: $('#pgd-ar-featured').is(':checked'),
				image,
				eventStartDate: $('#pgd-ar-ev-start').val().trim(),
				eventEndDate: $('#pgd-ar-ev-end').val().trim(),
				eventTime: $('#pgd-ar-ev-time').val().trim(),
				eventLocation: $('#pgd-ar-ev-loc').val().trim(),
				eventStatus: $('#pgd-ar-ev-status').val(),
				content: getEditorContent('pgd-ar-content'),
			}).done(() => { $('#pgd-article-modal').fadeOut(120); showNotice('Đã lưu tin bài.'); loadArticles(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu tin bài.', 'error'));
		});
	}

	/* ── UC 2: Quản lý thông báo ── */
	let noticesCache = [];
	const noticesPageState = { page: 1 };
	function loadNotices() {
		api('/articles?include_all=1&content_type=notice').done((res) => {
			noticesCache = res.data || [];
			paginateTable('#pgd-notices-tbody', noticesCache, (n, stt) => {
				const locked = !canApprove && (n.workflowStatus === 'approved' || n.workflowStatus === 'published');
				const canDel = canApprove || n.workflowStatus === 'draft' || n.workflowStatus === 'rejected';
				return `
				<tr>
					<td>${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong>${locked ? esc(n.title) : `<a href="#" class="row-title pgd-nt-edit" data-id="${n.id}">${esc(n.title)}</a>`}</strong>
						${n.reviewNote ? `<div class="description" style="color:#b32d2e;">Lý do từ chối: ${esc(n.reviewNote)}</div>` : ''}
						<div class="row-actions">
							<span><a href="#" class="pgd-nt-preview" data-id="${n.id}">Xem trước</a> | </span>
							${locked ? '<span style="color:#646970;">Đã khóa chỉnh sửa</span>' : `<span class="edit"><a href="#" class="pgd-nt-edit" data-id="${n.id}">Sửa</a>${canDel ? ' | ' : ''}</span>`}
							${canDel ? `<span class="trash"><a href="#" class="submitdelete pgd-nt-del" data-id="${n.id}">Xóa</a></span>` : ''}
						</div>
					</td>
					<td>${n.priority === 'urgent' ? '<span class="pgd-badge-urgent">Tin khẩn</span>' : '<span class="pgd-badge-normal">Hành chính</span>'}</td>
					<td>${esc(n.docNumber || '-')}</td>
					<td>${esc(n.author)}</td>
					<td>${esc(n.statusLabel)}</td>
				</tr>`;
			}, '<tr><td colspan="6">Chưa có thông báo nào.</td></tr>', noticesPageState, 20);
		});
	}
	if ($('#pgd-notices-tbody').length) {
		loadNotices();
		let ntSlugManual = false;
		$('#pgd-nt-slug').on('input', function () { ntSlugManual = $(this).val().trim() !== ''; });
		$('#pgd-nt-title').on('input', function () {
			if (!ntSlugManual) {
				$('#pgd-nt-slug').val(toSlug($(this).val()));
			}
		});
		$('#pgd-add-notice-btn').on('click', (e) => { e.preventDefault(); $('#pgd-notice-form')[0].reset(); $('#pgd-nt-id').val(''); $('#pgd-nt-slug').val(''); ntSlugManual = false; setEditorContent('pgd-nt-content', ''); $('#pgd-notice-modal').fadeIn(120); });
		$(document).on('click', '.pgd-nt-close, #pgd-notice-modal .pgd-modal-backdrop', () => $('#pgd-notice-modal').fadeOut(120));
		$(document).on('click', '.pgd-nt-preview', function (e) {
			e.preventDefault();
			openPreviewModal(noticesCache.find((x) => x.id === Number($(this).data('id'))));
		});
		$(document).on('click', '.pgd-nt-edit', function (e) {
			e.preventDefault();
			const n = noticesCache.find((x) => x.id === Number($(this).data('id')));
			if (!n) return;
			$('#pgd-nt-id').val(n.id);
			$('#pgd-nt-title').val(n.title);
			$('#pgd-nt-slug').val(n.slug || '');
			ntSlugManual = false;
			$('#pgd-nt-priority').val(n.priority || 'normal');
			$('#pgd-nt-docnum').val(n.docNumber || '');
			$('#pgd-nt-status').val(n.workflowStatus || 'draft');
			$('#pgd-nt-author').val(n.author || '');
			$('#pgd-nt-summary').val(n.summary || '');
			setEditorContent('pgd-nt-content', n.content || '');
			$('#pgd-notice-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-nt-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa thông báo này?')) return;
			api(`/articles/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa thông báo.'); loadNotices(); });
		});
		$('#pgd-notice-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-nt-id').val();
			api(id ? `/articles/${id}` : '/articles', id ? 'PUT' : 'POST', {
				title: $('#pgd-nt-title').val().trim(),
				slug: $('#pgd-nt-slug').val().trim(),
				contentType: 'notice',
				category: 'admin',
				priority: $('#pgd-nt-priority').val(),
				docNumber: $('#pgd-nt-docnum').val().trim(),
				workflowStatus: $('#pgd-nt-status').val(),
				author: $('#pgd-nt-author').val().trim(),
				summary: $('#pgd-nt-summary').val().trim(),
				content: getEditorContent('pgd-nt-content'),
			}).done(() => { $('#pgd-notice-modal').fadeOut(120); showNotice('Đã lưu thông báo.'); loadNotices(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu thông báo.', 'error'));
		});
	}

	/* ── UC 3: Quy trình kiểm duyệt ── */
	let wfStatus = 'all';
	let wfCache = [];
	const wfPageState = { page: 1 };
	function wfActions(a) {
		const btns = [`<button type="button" class="button button-small pgd-wf-preview" data-id="${a.id}">Xem trước</button>`];
		if (a.workflowStatus === 'draft' || a.workflowStatus === 'rejected') {
			btns.push(`<button type="button" class="button button-small pgd-wf-btn" data-id="${a.id}" data-status="pending">Gửi duyệt</button>`);
		}
		if (canApprove && a.workflowStatus === 'pending') {
			btns.push(`<button type="button" class="button button-primary button-small pgd-wf-btn" data-id="${a.id}" data-status="approved">Phê duyệt</button>`);
			btns.push(`<button type="button" class="button button-small pgd-wf-btn" data-id="${a.id}" data-status="rejected" style="color:#b32d2e;border-color:#b32d2e;">Từ chối</button>`);
		}
		if (canApprove && a.workflowStatus === 'approved') {
			btns.push(`<button type="button" class="button button-primary button-small pgd-wf-btn" data-id="${a.id}" data-status="published">Xuất bản</button>`);
		}
		return `<div class="pgd-flex-row">${btns.join('')}</div>`;
	}
	function loadWorkflow() {
		api(`/articles?include_all=1&workflow_status=${encodeURIComponent(wfStatus)}`).done((res) => {
			wfCache = res.data || [];
			paginateTable('#pgd-wf-tbody', wfCache, (a, stt) => `
				<tr>
					<td>${stt}</td>
					<td class="title column-title column-primary">
						<strong><a href="#" class="row-title pgd-wf-preview" data-id="${a.id}">${esc(a.title)}</a></strong>
						<div class="description">${esc(a.author)}</div>
						${a.reviewNote ? `<div class="description" style="color:#b32d2e;">Lý do từ chối: ${esc(a.reviewNote)}</div>` : ''}
					</td>
					<td>${esc(typeLabel(a.contentType))}</td>
					<td><strong>${esc(a.statusLabel)}</strong></td>
					<td>${wfActions(a)}</td>
				</tr>
			`, '<tr><td colspan="5">Không có dữ liệu.</td></tr>', wfPageState, 20);
		});
	}
	if ($('#pgd-wf-tbody').length) {
		loadWorkflow();
		$(document).on('click', '.pgd-wf-preview', function (e) {
			e.preventDefault();
			openPreviewModal(wfCache.find((x) => x.id === Number($(this).data('id'))));
		});
		$('.pgd-wf-filter').on('click', function (e) {
			e.preventDefault();
			$('.pgd-wf-filter').removeClass('current');
			$(this).addClass('current');
			wfStatus = $(this).data('status');
			wfPageState.page = 1;
			loadWorkflow();
		});
		$(document).on('click', '.pgd-wf-btn', function () {
			const nextStatus = $(this).data('status');
			const payload = { workflowStatus: nextStatus };
			if (nextStatus === 'rejected') {
				const note = window.prompt('Nhập lý do từ chối bài viết:');
				if (note === null) return;
				if (!note.trim()) {
					showNotice('Vui lòng nhập lý do từ chối.', 'error');
					return;
				}
				payload.reviewNote = note.trim();
			}
			api(`/articles/${$(this).data('id')}/workflow`, 'PATCH', payload)
				.done(() => { showNotice('Đã chuyển bước quy trình.'); loadWorkflow(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi chuyển trạng thái.', 'error'));
		});
	}

	/* ── UC 4: Lập lịch xuất bản ── */
	const schedPageState = { page: 1 };
	function loadSchedule() {
		api('/articles?include_all=1').done((res) => {
			paginateTable('#pgd-sched-tbody', res.data || [], (a, stt) => `
				<tr data-id="${a.id}">
					<td>${stt}</td>
					<td class="title column-title column-primary"><strong>${esc(a.title)}</strong></td>
					<td>${esc(a.statusLabel)}</td>
					<td><input type="datetime-local" class="pgd-sch-pub" value="${esc(a.publishAt || '')}" /></td>
					<td><input type="datetime-local" class="pgd-sch-unpub" value="${esc(a.unpublishAt || '')}" /></td>
					<td><button type="button" class="button button-primary button-small pgd-sch-save">Lưu lịch</button></td>
				</tr>
			`, '<tr><td colspan="6">Chưa có bài viết nào.</td></tr>', schedPageState, 20);
		});
	}
	if ($('#pgd-sched-tbody').length) {
		loadSchedule();
		$(document).on('click', '.pgd-sch-save', function () {
			const $tr = $(this).closest('tr');
			api(`/articles/${$tr.data('id')}/schedule`, 'PATCH', {
				publishAt: $tr.find('.pgd-sch-pub').val(),
				unpublishAt: $tr.find('.pgd-sch-unpub').val(),
			}).done(() => showNotice('Đã lưu lịch xuất bản.')).fail(() => showNotice('Lỗi lưu lịch.', 'error'));
		});
	}

	/* ── UC 5: Lịch sử chỉnh sửa ── */
	let revCache = [];
	const revPageState = { page: 1 };
	function loadRevisions() {
		api('/article-revisions').done((res) => {
			revCache = res.data || [];
			paginateTable('#pgd-rev-tbody', revCache, (r, stt) => `
				<tr>
					<td>${stt}</td>
					<td><code>v${r.versionNumber}</code></td>
					<td class="title column-title column-primary"><strong>${esc(r.titleSnapshot)}</strong></td>
					<td>${esc(r.actionLabel)}</td>
					<td>${esc(r.editorName)}</td>
					<td>${esc(r.createdAt)}</td>
					<td>
						<div class="pgd-flex-row">
							<button type="button" class="button button-small pgd-rv-view" data-id="${r.id}">Xem</button>
							<button type="button" class="button button-small pgd-rv-restore" data-id="${r.id}">Khôi phục</button>
						</div>
					</td>
				</tr>
			`, '<tr><td colspan="7">Chưa có lịch sử chỉnh sửa nào.</td></tr>', revPageState, 20);
		});
	}
	if ($('#pgd-rev-tbody').length) {
		loadRevisions();
		$(document).on('click', '.pgd-rv-close, #pgd-rev-modal .pgd-modal-backdrop', () => $('#pgd-rev-modal').fadeOut(120));
		$(document).on('click', '.pgd-rv-view', function () {
			const r = revCache.find((x) => x.id === Number($(this).data('id')));
			if (!r) return;
			$('#pgd-rv-modal-title').text(`Phiên bản v${r.versionNumber} — ${r.actionLabel}`);
			$('#pgd-rv-title').text(r.titleSnapshot);
			$('#pgd-rv-summary').text(r.summarySnapshot || '-');
			$('#pgd-rv-content').html(r.contentSnapshot || '<em>Không có nội dung</em>');
			$('#pgd-rev-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-rv-restore', function () {
			if (!confirm('Khôi phục bài viết về phiên bản này?')) return;
			api(`/article-revisions/${$(this).data('id')}/restore`, 'POST')
				.done(() => { showNotice('Đã khôi phục phiên bản thành công.'); loadRevisions(); })
				.fail(() => showNotice('Lỗi khôi phục phiên bản.', 'error'));
		});
	}
})(jQuery);
