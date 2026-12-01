(function ($) {
	'use strict';

	const { restBase, nonce } = window.pgdContentConfig || {};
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

	function normText(s) {
		return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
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
		$tbody.html(slice.length ? slice.map(renderRow).join('') : emptyHtml);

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
	function addAttachmentRow(url = '', name = '') {
		$('#pgd-ar-attachments').append(`
			<div class="pgd-att-row">
				<input type="text" class="pgd-att-name" placeholder="Tên tệp" value="${esc(name)}" style="max-width:200px;" />
				<input type="text" class="pgd-att-url" placeholder="URL tệp đính kèm" value="${esc(url)}" />
				<button type="button" class="button button-small pgd-att-del">&times;</button>
			</div>
		`);
	}
	function loadArticles() {
		api(`/articles?include_all=1&content_type=${encodeURIComponent(artTypeFilter)}`).done((res) => {
			articlesCache = (res.data || []).filter((x) => x.contentType !== 'notice');
			paginateTable('#pgd-articles-tbody', articlesCache, (a) => `
				<tr>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-ar-edit" data-id="${a.id}">${esc(a.title)}</a></strong>
						${a.docNumber ? `<div class="description">Số hiệu: ${esc(a.docNumber)}</div>` : ''}
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-ar-edit" data-id="${a.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-ar-del" data-id="${a.id}">Xóa</a></span>
						</div>
					</td>
					<td>${esc(a.contentType === 'document' ? 'Văn bản' : 'Tin bài')} · ${esc(a.categoryLabel)}</td>
					<td>${esc(a.author)}</td>
					<td>${esc(a.statusLabel)}</td>
					<td>v${a.versionNumber}</td>
				</tr>
			`, '<tr><td colspan="5">Chưa có tin bài hoặc văn bản nào.</td></tr>', artPageState, 20);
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
		$('#pgd-add-art-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-article-form')[0].reset();
			$('#pgd-ar-id').val('');
			$('#pgd-ar-attachments').empty();
			$('#pgd-art-modal-title').text('Soạn tin bài / văn bản mới');
			$('#pgd-article-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-art-close, #pgd-article-modal .pgd-modal-backdrop', () => $('#pgd-article-modal').fadeOut(120));
		$(document).on('click', '.pgd-att-del', function () { $(this).closest('.pgd-att-row').remove(); });
		$('#pgd-ar-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh đại diện', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-ar-image').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$('#pgd-ar-insert-media').on('click', () => {
			const frame = wp.media({ title: 'Chèn ảnh/video vào nội dung', multiple: false });
			frame.on('select', () => {
				const att = frame.state().get('selection').first().toJSON();
				const tag = att.type === 'video' ? `<video controls src="${att.url}" style="max-width:100%;"></video>` : `<img src="${att.url}" alt="${esc(att.title)}" />`;
				$('#pgd-ar-content').val($('#pgd-ar-content').val() + '\n' + tag);
			});
			frame.open();
		});
		$('#pgd-ar-add-att').on('click', () => {
			const frame = wp.media({ title: 'Chọn tệp đính kèm', multiple: false });
			frame.on('select', () => {
				const att = frame.state().get('selection').first().toJSON();
				addAttachmentRow(att.url, att.title || att.filename);
			});
			frame.open();
		});
		$('.pgd-fmt-btn').on('click', function () {
			const tag = $(this).data('tag');
			const el = $('#pgd-ar-content')[0];
			const start = el.selectionStart, end = el.selectionEnd;
			const val = $(el).val();
			const sel = val.slice(start, end) || 'Nội dung';
			$(el).val(val.slice(0, start) + `<${tag}>${sel}</${tag}>` + val.slice(end));
		});
		$(document).on('click', '.pgd-ar-edit', function (e) {
			e.preventDefault();
			const a = articlesCache.find((x) => x.id === Number($(this).data('id')));
			if (!a) return;
			$('#pgd-ar-id').val(a.id);
			$('#pgd-art-modal-title').text(`Chỉnh sửa: ${a.title}`);
			$('#pgd-ar-title').val(a.title);
			$('#pgd-ar-type').val(a.contentType || 'article');
			$('#pgd-ar-category').val(a.category || 'digital');
			$('#pgd-ar-docnum').val(a.docNumber || '');
			$('#pgd-ar-author').val(a.author || '');
			$('#pgd-ar-status').val(a.workflowStatus || 'draft');
			$('#pgd-ar-featured').prop('checked', a.isFeatured);
			$('#pgd-ar-image').val(a.image || '');
			$('#pgd-ar-summary').val(a.summary || '');
			$('#pgd-ar-content').val(a.content || '');
			$('#pgd-ar-attachments').empty();
			(a.attachments || []).forEach((att) => addAttachmentRow(att.url, att.name));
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
			const attachments = $('.pgd-att-row').map((_, r) => ({
				name: $(r).find('.pgd-att-name').val().trim(),
				url: $(r).find('.pgd-att-url').val().trim(),
			})).get().filter((x) => x.url);
			api(id ? `/articles/${id}` : '/articles', id ? 'PUT' : 'POST', {
				title: $('#pgd-ar-title').val().trim(),
				contentType: $('#pgd-ar-type').val(),
				category: $('#pgd-ar-category').val(),
				docNumber: $('#pgd-ar-docnum').val().trim(),
				author: $('#pgd-ar-author').val().trim(),
				workflowStatus: $('#pgd-ar-status').val(),
				isFeatured: $('#pgd-ar-featured').is(':checked'),
				image: $('#pgd-ar-image').val().trim(),
				summary: $('#pgd-ar-summary').val().trim(),
				content: $('#pgd-ar-content').val(),
				attachments,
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
			paginateTable('#pgd-notices-tbody', noticesCache, (n) => `
				<tr>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-nt-edit" data-id="${n.id}">${esc(n.title)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-nt-edit" data-id="${n.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-nt-del" data-id="${n.id}">Xóa</a></span>
						</div>
					</td>
					<td>${n.priority === 'urgent' ? '<span class="pgd-badge-urgent">Tin khẩn</span>' : '<span class="pgd-badge-normal">Hành chính</span>'}</td>
					<td>${esc(n.docNumber || '-')}</td>
					<td>${esc(n.author)}</td>
					<td>${esc(n.statusLabel)}</td>
				</tr>
			`, '<tr><td colspan="5">Chưa có thông báo nào.</td></tr>', noticesPageState, 20);
		});
	}
	if ($('#pgd-notices-tbody').length) {
		loadNotices();
		$('#pgd-add-notice-btn').on('click', (e) => { e.preventDefault(); $('#pgd-notice-form')[0].reset(); $('#pgd-nt-id').val(''); $('#pgd-notice-modal').fadeIn(120); });
		$(document).on('click', '.pgd-nt-close, #pgd-notice-modal .pgd-modal-backdrop', () => $('#pgd-notice-modal').fadeOut(120));
		$(document).on('click', '.pgd-nt-edit', function (e) {
			e.preventDefault();
			const n = noticesCache.find((x) => x.id === Number($(this).data('id')));
			if (!n) return;
			$('#pgd-nt-id').val(n.id);
			$('#pgd-nt-title').val(n.title);
			$('#pgd-nt-priority').val(n.priority || 'normal');
			$('#pgd-nt-docnum').val(n.docNumber || '');
			$('#pgd-nt-status').val(n.workflowStatus || 'draft');
			$('#pgd-nt-author').val(n.author || '');
			$('#pgd-nt-summary').val(n.summary || '');
			$('#pgd-nt-content').val(n.content || '');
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
				contentType: 'notice',
				category: 'admin',
				priority: $('#pgd-nt-priority').val(),
				docNumber: $('#pgd-nt-docnum').val().trim(),
				workflowStatus: $('#pgd-nt-status').val(),
				author: $('#pgd-nt-author').val().trim(),
				summary: $('#pgd-nt-summary').val().trim(),
				content: $('#pgd-nt-content').val(),
			}).done(() => { $('#pgd-notice-modal').fadeOut(120); showNotice('Đã lưu thông báo.'); loadNotices(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu thông báo.', 'error'));
		});
	}

	/* ── UC 3: Quy trình kiểm duyệt ── */
	let wfStatus = 'all';
	const wfPageState = { page: 1 };
	function wfActions(a) {
		const btns = [];
		if (a.workflowStatus === 'draft' || a.workflowStatus === 'rejected') {
			btns.push(`<button type="button" class="button button-small pgd-wf-btn" data-id="${a.id}" data-status="pending">Gửi duyệt</button>`);
		}
		if (a.workflowStatus === 'pending') {
			btns.push(`<button type="button" class="button button-primary button-small pgd-wf-btn" data-id="${a.id}" data-status="approved">Phê duyệt</button>`);
			btns.push(`<button type="button" class="button button-small pgd-wf-btn" data-id="${a.id}" data-status="rejected" style="color:#b32d2e;border-color:#b32d2e;">Từ chối</button>`);
		}
		if (a.workflowStatus === 'approved') {
			btns.push(`<button type="button" class="button button-primary button-small pgd-wf-btn" data-id="${a.id}" data-status="published">Xuất bản</button>`);
		}
		return btns.length ? `<div class="pgd-flex-row">${btns.join('')}</div>` : '<span style="color:#646970;">Đã hoàn tất</span>';
	}
	function loadWorkflow() {
		api(`/articles?include_all=1&workflow_status=${encodeURIComponent(wfStatus)}`).done((res) => {
			paginateTable('#pgd-wf-tbody', res.data || [], (a) => `
				<tr>
					<td class="title column-title column-primary"><strong>${esc(a.title)}</strong><div class="description">${esc(a.author)}</div></td>
					<td>${a.contentType === 'notice' ? 'Thông báo' : (a.contentType === 'document' ? 'Văn bản' : 'Tin bài')}</td>
					<td><strong>${esc(a.statusLabel)}</strong></td>
					<td>${wfActions(a)}</td>
				</tr>
			`, '<tr><td colspan="4">Không có dữ liệu.</td></tr>', wfPageState, 20);
		});
	}
	if ($('#pgd-wf-tbody').length) {
		loadWorkflow();
		$('.pgd-wf-filter').on('click', function (e) {
			e.preventDefault();
			$('.pgd-wf-filter').removeClass('current');
			$(this).addClass('current');
			wfStatus = $(this).data('status');
			wfPageState.page = 1;
			loadWorkflow();
		});
		$(document).on('click', '.pgd-wf-btn', function () {
			api(`/articles/${$(this).data('id')}/workflow`, 'PATCH', { workflowStatus: $(this).data('status') })
				.done(() => { showNotice('Đã chuyển bước quy trình.'); loadWorkflow(); })
				.fail(() => showNotice('Lỗi chuyển trạng thái.', 'error'));
		});
	}

	/* ── UC 4: Lập lịch xuất bản ── */
	const schedPageState = { page: 1 };
	function loadSchedule() {
		api('/articles?include_all=1').done((res) => {
			paginateTable('#pgd-sched-tbody', res.data || [], (a) => `
				<tr data-id="${a.id}">
					<td class="title column-title column-primary"><strong>${esc(a.title)}</strong></td>
					<td>${esc(a.statusLabel)}</td>
					<td><input type="datetime-local" class="pgd-sch-pub" value="${esc(a.publishAt || '')}" /></td>
					<td><input type="datetime-local" class="pgd-sch-unpub" value="${esc(a.unpublishAt || '')}" /></td>
					<td><button type="button" class="button button-primary button-small pgd-sch-save">Lưu lịch</button></td>
				</tr>
			`, '<tr><td colspan="5">Chưa có bài viết nào.</td></tr>', schedPageState, 20);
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
			paginateTable('#pgd-rev-tbody', revCache, (r) => `
				<tr>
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
			`, '<tr><td colspan="6">Chưa có lịch sử chỉnh sửa nào.</td></tr>', revPageState, 20);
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
