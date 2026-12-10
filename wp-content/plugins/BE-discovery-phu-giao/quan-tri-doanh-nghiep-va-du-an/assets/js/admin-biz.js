(function ($) {
	'use strict';

	const { restBase, nonce } = window.pgdBizConfig || {};
	if (!restBase) return;

	function showNotice(msg, type = 'success') {
		const $n = $('#pgd-biz-notice');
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

	function paginateTable(tbodySel, items, renderRow, emptyHtml, state, perPage = 10) {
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

	/* ── UC 1: Businesses ── */
	let bizCache = [];
	function loadIndustriesSelect() {
		return api('/industries?include_all=1').done((res) => {
			const html = (res.data || []).map((i) => `
				<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;">
					<input type="checkbox" class="pgd-bz-ind-cb" value="${i.id}" />
					<span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:${esc(i.color)};"></span>
					<span>${esc(i.name)}</span>
				</label>
			`).join('');
			$('#pgd-bz-industries-box').html(html || '<span class="description">Chưa có ngành nghề nào.</span>');
		});
	}
	function renderIndustryBadges(b) {
		if (Array.isArray(b.industries) && b.industries.length) {
			return b.industries.map((ind) => `<span style="display:inline-flex;align-items:center;padding:3px 10px;margin:2px 4px 2px 0;border-radius:999px;font-size:11px;font-weight:600;color:#fff;background:${esc(ind.color || '#475569')};">${esc(ind.name)}</span>`).join('');
		}
		return esc(b.industryName || '-');
	}
	const bizPageState = { page: 1 };
	function loadBusinesses() {
		api('/businesses?include_all=1').done((res) => {
			bizCache = res.data || [];
			paginateTable('#pgd-biz-tbody', bizCache, (b, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-bz-edit" data-id="${b.id}">${esc(b.name)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-bz-edit" data-id="${b.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-bz-del" data-id="${b.id}">Xóa</a></span>
						</div>
					</td>
					<td>${renderIndustryBadges(b)}</td>
					<td>${esc(b.ownerName || '-')}${b.phone ? `<div class="description">${esc(b.phone)}</div>` : ''}</td>
					<td>${esc(b.hamletName || '-')}</td>
					<td><span class="pgd-status-pill ${b.status === 'active' ? 'pgd-pill-green' : 'pgd-pill-gray'}">${b.status === 'active' ? 'Hoạt động' : 'Tạm ngưng'}</span></td>
				</tr>
			`, '<tr><td colspan="6">Chưa có doanh nghiệp nào.</td></tr>', bizPageState, 10);
		});
	}
	if ($('#pgd-biz-tbody').length) {
		function addProductRow(item = {}) {
			const $row = $(`
				<div class="pgd-bz-prod-row" style="padding:8px 10px;border:1px solid #dcdcde;border-radius:4px;background:#f9fafb;display:flex;flex-direction:column;gap:6px;">
					<div style="display:flex;gap:6px;align-items:center;">
						<input type="text" class="pgd-bz-prod-name" placeholder="Tên sản phẩm / dịch vụ *" style="flex:2;" />
						<input type="text" class="pgd-bz-prod-price" placeholder="Giá tham khảo (tuỳ chọn)" style="flex:1;" />
						<button type="button" class="button button-small pgd-bz-prod-del">&times;</button>
					</div>
					<div style="display:flex;gap:6px;align-items:center;">
						<input type="text" class="pgd-bz-prod-image" placeholder="URL hình ảnh (tuỳ chọn)" style="flex:1;" />
						<button type="button" class="button button-small pgd-bz-prod-upload">Chọn ảnh</button>
					</div>
					<input type="text" class="pgd-bz-prod-desc" placeholder="Mô tả ngắn sản phẩm / dịch vụ" style="width:100%;" />
				</div>
			`);
			$row.find('.pgd-bz-prod-name').val(item.name || '');
			$row.find('.pgd-bz-prod-price').val(item.price || '');
			$row.find('.pgd-bz-prod-image').val(item.image || '');
			$row.find('.pgd-bz-prod-desc').val(item.description || '');
			$('#pgd-bz-products-list').append($row);
		}
		function addGalleryRow(url = '') {
			const $row = $(`
				<div class="pgd-bz-gal-row" style="display:flex;gap:6px;align-items:center;">
					<input type="text" class="pgd-bz-gal-url regular-text" placeholder="URL hình ảnh..." style="flex:1;" />
					<button type="button" class="button button-small pgd-bz-gal-upload">Chọn ảnh</button>
					<button type="button" class="button button-small pgd-bz-gal-del">&times;</button>
				</div>
			`);
			$row.find('.pgd-bz-gal-url').val(url || '');
			$('#pgd-bz-gallery-list').append($row);
		}
		function renderProductsAndGallery(products, gallery) {
			$('#pgd-bz-products-list').empty();
			(Array.isArray(products) ? products : []).forEach((p) => addProductRow(p));
			$('#pgd-bz-gallery-list').empty();
			(Array.isArray(gallery) ? gallery : []).forEach((u) => addGalleryRow(u));
		}
		$('#pgd-bz-add-product').on('click', () => addProductRow());
		$('#pgd-bz-add-gallery').on('click', () => addGalleryRow());
		$(document).on('click', '.pgd-bz-prod-del', function () { $(this).closest('.pgd-bz-prod-row').remove(); });
		$(document).on('click', '.pgd-bz-gal-del', function () { $(this).closest('.pgd-bz-gal-row').remove(); });
		$(document).on('click', '.pgd-bz-prod-upload', function () {
			const $input = $(this).closest('.pgd-bz-prod-row').find('.pgd-bz-prod-image');
			const frame = wp.media({ title: 'Chọn ảnh sản phẩm / dịch vụ', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $input.val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$(document).on('click', '.pgd-bz-gal-upload', function () {
			const $input = $(this).closest('.pgd-bz-gal-row').find('.pgd-bz-gal-url');
			const frame = wp.media({ title: 'Chọn ảnh thư viện', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $input.val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});

		loadIndustriesSelect();
		loadBusinesses();
		$('#pgd-add-biz-btn').on('click', (e) => { e.preventDefault(); $('#pgd-biz-form')[0].reset(); $('.pgd-bz-ind-cb').prop('checked', false); renderProductsAndGallery([], []); $('#pgd-bz-id').val(''); $('#pgd-biz-modal-title').text('Thêm doanh nghiệp'); $('#pgd-biz-modal').fadeIn(120); });
		$(document).on('click', '.pgd-biz-close, #pgd-biz-modal .pgd-modal-backdrop', () => $('#pgd-biz-modal').fadeOut(120));
		$('#pgd-bz-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh doanh nghiệp', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-bz-image').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$(document).on('click', '.pgd-bz-edit', function (e) {
			e.preventDefault();
			const b = bizCache.find((x) => x.id === Number($(this).data('id')));
			if (!b) return;
			$('#pgd-bz-id').val(b.id);
			$('#pgd-biz-modal-title').text(`Chỉnh sửa ${b.name}`);
			$('#pgd-bz-name').val(b.name);
			const ids = Array.isArray(b.industryIds) ? b.industryIds.map(Number) : (b.industryId ? [Number(b.industryId)] : []);
			$('.pgd-bz-ind-cb').each(function () {
				$(this).prop('checked', ids.includes(Number($(this).val())));
			});
			$('#pgd-bz-status').val(b.status || 'active');
			$('#pgd-bz-owner').val(b.ownerName || '');
			$('#pgd-bz-tax').val(b.taxCode || '');
			$('#pgd-bz-phone').val(b.phone || '');
			$('#pgd-bz-email').val(b.email || '');
			$('#pgd-bz-website').val(b.website || '');
			$('#pgd-bz-address').val(b.address || '');
			$('#pgd-bz-hamlet').val(b.hamletName || '');
			$('#pgd-bz-image').val(b.heroImage || '');
			$('#pgd-bz-desc').val(b.description || '');
			renderProductsAndGallery(b.productsServices || [], b.gallery || []);
			$('#pgd-biz-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-bz-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa doanh nghiệp này?')) return;
			api(`/businesses/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa doanh nghiệp.'); loadBusinesses(); });
		});
		$('#pgd-biz-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-bz-id').val();
			const industryIds = $('.pgd-bz-ind-cb:checked').map((_, el) => Number($(el).val())).get();
			api(id ? `/businesses/${id}` : '/businesses', id ? 'PUT' : 'POST', {
				name: $('#pgd-bz-name').val().trim(),
				industryIds,
				status: $('#pgd-bz-status').val(),
				ownerName: $('#pgd-bz-owner').val().trim(),
				taxCode: $('#pgd-bz-tax').val().trim(),
				phone: $('#pgd-bz-phone').val().trim(),
				email: $('#pgd-bz-email').val().trim(),
				website: $('#pgd-bz-website').val().trim(),
				address: $('#pgd-bz-address').val().trim(),
				hamletName: $('#pgd-bz-hamlet').val().trim(),
				heroImage: $('#pgd-bz-image').val().trim(),
				description: $('#pgd-bz-desc').val().trim(),
				productsServices: $('#pgd-bz-products-list .pgd-bz-prod-row').map((_, el) => ({
					name: $(el).find('.pgd-bz-prod-name').val().trim(),
					description: $(el).find('.pgd-bz-prod-desc').val().trim(),
					price: $(el).find('.pgd-bz-prod-price').val().trim(),
					image: $(el).find('.pgd-bz-prod-image').val().trim(),
				})).get().filter((p) => p.name),
				gallery: $('#pgd-bz-gallery-list .pgd-bz-gal-url').map((_, el) => $(el).val().trim()).get().filter(Boolean),
			}).done(() => { $('#pgd-biz-modal').fadeOut(120); showNotice('Đã lưu doanh nghiệp.'); loadBusinesses(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu doanh nghiệp.', 'error'));
		});
	}

	/* ── UC 2: Industries ── */
	let indCache = [];
	const indPageState = { page: 1 };
	function loadIndustries() {
		api('/industries?include_all=1').done((res) => {
			indCache = res.data || [];
			paginateTable('#pgd-ind-tbody', indCache, (i, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-in-edit" data-id="${i.id}">${esc(i.name)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-in-edit" data-id="${i.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-in-del" data-id="${i.id}">Xóa</a></span>
						</div>
					</td>
					<td>${esc(i.description || '-')}</td>
					<td><span style="display:inline-block;width:18px;height:18px;border-radius:3px;background:${esc(i.color)};vertical-align:middle;"></span></td>
					<td><strong>${i.businessCount ?? 0}</strong></td>
					<td>${i.isActive ? 'Hiển thị' : 'Ẩn'}</td>
				</tr>
			`, '<tr><td colspan="6">Chưa có ngành nghề nào.</td></tr>', indPageState, 10);
		});
	}
	if ($('#pgd-ind-tbody').length) {
		loadIndustries();
		$('#pgd-add-ind-btn').on('click', (e) => { e.preventDefault(); $('#pgd-ind-form')[0].reset(); $('#pgd-in-id').val(''); $('#pgd-in-active').prop('checked', true); $('#pgd-ind-modal').fadeIn(120); });
		$(document).on('click', '.pgd-ind-close, #pgd-ind-modal .pgd-modal-backdrop', () => $('#pgd-ind-modal').fadeOut(120));
		$(document).on('click', '.pgd-in-edit', function (e) {
			e.preventDefault();
			const i = indCache.find((x) => x.id === Number($(this).data('id')));
			if (!i) return;
			$('#pgd-in-id').val(i.id);
			$('#pgd-in-name').val(i.name);
			$('#pgd-in-desc').val(i.description || '');
			$('#pgd-in-color').val(i.color || '#059669');
			$('#pgd-in-active').prop('checked', i.isActive);
			$('#pgd-ind-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-in-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa ngành nghề này?')) return;
			api(`/industries/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa ngành nghề.'); loadIndustries(); });
		});
		$('#pgd-ind-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-in-id').val();
			api(id ? `/industries/${id}` : '/industries', id ? 'PUT' : 'POST', {
				name: $('#pgd-in-name').val().trim(),
				description: $('#pgd-in-desc').val().trim(),
				color: $('#pgd-in-color').val(),
				isActive: $('#pgd-in-active').is(':checked'),
			}).done(() => { $('#pgd-ind-modal').fadeOut(120); showNotice('Đã lưu ngành nghề.'); loadIndustries(); });
		});
	}

	/* ── UC 3: Business Locations ── */
	if ($('#pgd-biz-loc-tbody').length) {
		const bizLocPageState = { page: 1 };
		api('/businesses?include_all=1').done((res) => {
			paginateTable('#pgd-biz-loc-tbody', res.data || [], (b, stt) => `
				<tr data-id="${b.id}">
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong>${esc(b.name)}</strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-bl-save">Lưu vị trí</a> | </span>
							<span class="view"><a href="https://www.google.com/maps?q=${b.lat},${b.lng}" target="_blank">Xem bản đồ</a></span>
						</div>
					</td>
					<td><input type="text" class="pgd-bl-addr regular-text" value="${esc(b.address)}" /></td>
					<td><input type="text" class="pgd-bl-lng" value="${b.lng}" style="width:120px;" /></td>
					<td><input type="text" class="pgd-bl-lat" value="${b.lat}" style="width:120px;" /></td>
				</tr>
			`, '<tr><td colspan="5">Chưa có doanh nghiệp nào.</td></tr>', bizLocPageState, 10);
		});
		$(document).on('click', '.pgd-bl-save', function (e) {
			e.preventDefault();
			const $tr = $(this).closest('tr');
			api(`/businesses/${$tr.data('id')}/coords`, 'PATCH', {
				address: $tr.find('.pgd-bl-addr').val().trim(),
				lng: Number($tr.find('.pgd-bl-lng').val()),
				lat: Number($tr.find('.pgd-bl-lat').val()),
			}).done(() => showNotice('Đã cập nhật vị trí doanh nghiệp.')).fail(() => showNotice('Lỗi cập nhật vị trí.', 'error'));
		});
	}

	/* ── UC 4: Projects ── */
	let projCache = [];
	const projPageState = { page: 1 };
	function loadProjects() {
		api('/projects').done((res) => {
			projCache = res.data || [];
			paginateTable('#pgd-proj-tbody', projCache, (p, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-pj-edit" data-id="${p.id}">${esc(p.name)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-pj-edit" data-id="${p.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-pj-del" data-id="${p.id}">Xóa</a></span>
						</div>
					</td>
					<td>${esc(p.contractor || '-')}</td>
					<td>${esc(p.location || '-')}</td>
					<td><strong>${p.progressPercent}%</strong></td>
					<td><span class="pgd-status-pill ${p.status === 'completed' ? 'pgd-pill-green' : (p.status === 'in_progress' ? 'pgd-pill-blue' : 'pgd-pill-amber')}">${esc(p.statusLabel)}</span></td>
				</tr>
			`, '<tr><td colspan="6">Chưa có dự án nào.</td></tr>', projPageState, 10);
		});
	}
	if ($('#pgd-proj-tbody').length) {
		loadProjects();
		$('#pgd-add-proj-btn').on('click', (e) => { e.preventDefault(); $('#pgd-proj-form')[0].reset(); $('#pgd-pj-id').val(''); $('#pgd-proj-modal').fadeIn(120); });
		$(document).on('click', '.pgd-proj-close, #pgd-proj-modal .pgd-modal-backdrop', () => $('#pgd-proj-modal').fadeOut(120));
		$(document).on('click', '.pgd-pj-edit', function (e) {
			e.preventDefault();
			const p = projCache.find((x) => x.id === Number($(this).data('id')));
			if (!p) return;
			$('#pgd-pj-id').val(p.id);
			$('#pgd-pj-name').val(p.name);
			$('#pgd-pj-type').val(p.projectType || '');
			$('#pgd-pj-budget').val(p.budget || '');
			$('#pgd-pj-investor').val(p.investor || '');
			$('#pgd-pj-contractor').val(p.contractor || '');
			$('#pgd-pj-location').val(p.location || '');
			$('#pgd-pj-lng').val(p.lng);
			$('#pgd-pj-lat').val(p.lat);
			$('#pgd-pj-start').val(p.startDate || '');
			$('#pgd-pj-end').val(p.endDate || '');
			$('#pgd-pj-desc').val(p.description || '');
			$('#pgd-proj-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-pj-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa dự án này?')) return;
			api(`/projects/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa dự án.'); loadProjects(); });
		});
		$('#pgd-proj-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-pj-id').val();
			api(id ? `/projects/${id}` : '/projects', id ? 'PUT' : 'POST', {
				name: $('#pgd-pj-name').val().trim(),
				projectType: $('#pgd-pj-type').val().trim(),
				budget: $('#pgd-pj-budget').val().trim(),
				investor: $('#pgd-pj-investor').val().trim(),
				contractor: $('#pgd-pj-contractor').val().trim(),
				location: $('#pgd-pj-location').val().trim(),
				lng: Number($('#pgd-pj-lng').val() || 106.793477),
				lat: Number($('#pgd-pj-lat').val() || 11.287678),
				startDate: $('#pgd-pj-start').val(),
				endDate: $('#pgd-pj-end').val(),
				description: $('#pgd-pj-desc').val().trim(),
			}).done(() => { $('#pgd-proj-modal').fadeOut(120); showNotice('Đã lưu dự án.'); loadProjects(); });
		});
	}

	/* ── UC 5: Project Progress ── */
	let progCache = [];
	const progPageState = { page: 1 };
	function addMilestoneRow(m = {}) {
		$('#pgd-pr-milestones').append(`
			<div class="pgd-repeater-row pgd-ms-row">
				<input type="text" class="pgd-ms-title" placeholder="Tên mốc" value="${esc(m.title || '')}" />
				<input type="date" class="pgd-ms-date" value="${esc(m.date || '')}" style="max-width:140px;" />
				<input type="text" class="pgd-ms-status" placeholder="Trạng thái" value="${esc(m.status || 'Hoàn thành')}" style="max-width:130px;" />
				<button type="button" class="button button-small pgd-remove-row">&times;</button>
			</div>
		`);
	}
	function addProgImgRow(url = '') {
		$('#pgd-pr-images').append(`
			<div class="pgd-repeater-row pgd-img-row">
				<input type="text" class="pgd-img-url" value="${esc(url)}" />
				<button type="button" class="button button-small pgd-remove-row">&times;</button>
			</div>
		`);
	}
	function loadProgress() {
		api('/projects').done((res) => {
			progCache = res.data || [];
			paginateTable('#pgd-prog-tbody', progCache, (p, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-pr-edit" data-id="${p.id}">${esc(p.name)}</a></strong>
						<div class="row-actions"><span class="edit"><a href="#" class="pgd-pr-edit" data-id="${p.id}">Cập nhật tiến độ</a></span></div>
					</td>
					<td><strong>${p.progressPercent}%</strong></td>
					<td><span class="pgd-status-pill ${p.status === 'completed' ? 'pgd-pill-green' : (p.status === 'in_progress' ? 'pgd-pill-blue' : 'pgd-pill-amber')}">${esc(p.statusLabel)}</span></td>
					<td>${(p.milestones || []).length} mốc / ${(p.images || []).length} ảnh</td>
				</tr>
			`, '<tr><td colspan="5">Chưa có dự án nào.</td></tr>', progPageState, 10);
		});
	}
	if ($('#pgd-prog-tbody').length) {
		loadProgress();
		$(document).on('click', '.pgd-prog-close, #pgd-prog-modal .pgd-modal-backdrop', () => $('#pgd-prog-modal').fadeOut(120));
		$(document).on('click', '.pgd-remove-row', function () { $(this).closest('.pgd-repeater-row').remove(); });
		$('#pgd-pr-add-ms').on('click', () => addMilestoneRow());
		$('#pgd-pr-add-img').on('click', () => {
			const frame = wp.media({ title: 'Chọn hình ảnh tiến độ', library: { type: 'image' }, multiple: false });
			frame.on('select', () => addProgImgRow(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$(document).on('click', '.pgd-pr-edit', function (e) {
			e.preventDefault();
			const p = progCache.find((x) => x.id === Number($(this).data('id')));
			if (!p) return;
			$('#pgd-pr-id').val(p.id);
			$('#pgd-prog-modal-title').text(`Tiến độ: ${p.name}`);
			$('#pgd-pr-status').val(p.status);
			$('#pgd-pr-percent').val(p.progressPercent);
			$('#pgd-pr-milestones').empty();
			$('#pgd-pr-images').empty();
			(p.milestones || []).forEach(addMilestoneRow);
			(p.images || []).forEach(addProgImgRow);
			$('#pgd-prog-modal').fadeIn(120);
		});
		$('#pgd-prog-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-pr-id').val();
			const milestones = $('.pgd-ms-row').map((_, el) => ({
				title: $(el).find('.pgd-ms-title').val().trim(),
				date: $(el).find('.pgd-ms-date').val(),
				status: $(el).find('.pgd-ms-status').val().trim(),
			})).get().filter((m) => m.title);
			const images = $('.pgd-img-row').map((_, el) => $(el).find('.pgd-img-url').val().trim()).get().filter(Boolean);
			api(`/projects/${id}/progress`, 'PATCH', {
				status: $('#pgd-pr-status').val(),
				progressPercent: Number($('#pgd-pr-percent').val() || 0),
				milestones,
				images,
			}).done(() => { $('#pgd-prog-modal').fadeOut(120); showNotice('Đã cập nhật tiến độ dự án.'); loadProgress(); });
		});
	}

	/* ── Industrial Parks & Companies ── */
	if ($('#pgd-ip-tbody').length) {
		let ipCache = [];
		let ipcCache = [];
		let selectedParkId = 0;
		const ipPageState = { page: 1 };
		const ipcPageState = { page: 1 };

		function syncParkSelects() {
			const opts = ipCache.map((p) => `<option value="${p.id}">${esc(p.name)}${p.hamlet ? ` (${esc(p.hamlet)})` : ''}</option>`).join('');
			$('#pgd-ipc-park').html(opts || '<option value="">-- Chưa có KCN --</option>');
		}

		function openParkDetail(parkId) {
			const p = ipCache.find((x) => Number(x.id) === Number(parkId));
			if (!p) return;
			selectedParkId = Number(p.id);
			ipcPageState.page = 1;
			$('#pgd-ip-detail-title').text(p.name);
			const metaParts = [];
			if (p.code) metaParts.push(`Mã: ${p.code}`);
			if (p.hamlet) metaParts.push(`Địa bàn: ${p.hamlet}`);
			if (p.areaHa) metaParts.push(`Diện tích: ${p.areaHa} ha`);
			metaParts.push(`Số công ty / lô: ${(p.companies || []).length}`);
			$('#pgd-ip-detail-meta').text(metaParts.join(' • '));
			$('#pgd-ip-list-view').hide();
			$('#pgd-ip-detail-view').show();
			renderCompaniesTable();
		}

		function backToParkList() {
			selectedParkId = 0;
			$('#pgd-ip-detail-view').hide();
			$('#pgd-ip-list-view').show();
		}

		function loadIndustrialParks() {
			api('/industrial-parks?include_all=1').done((res) => {
				ipCache = res.data || [];
				ipcCache = [];
				ipCache.forEach((p) => {
					(p.companies || []).forEach((co) => {
						ipcCache.push(Object.assign({}, co, { parkName: p.name }));
					});
				});
				syncParkSelects();
				paginateTable('#pgd-ip-tbody', ipCache, (p, stt) => `
					<tr>
						<td style="text-align:center;">${stt}</td>
						<td class="title column-title has-row-actions column-primary">
							<strong>
								<span style="display:inline-block;width:11px;height:11px;border-radius:2px;background:${esc(p.color)};margin-right:6px;vertical-align:middle;"></span>
								<a href="#" class="row-title pgd-ip-open" data-id="${p.id}">${esc(p.name)}</a>
							</strong>
							<div class="row-actions">
								<span class="view"><a href="#" class="pgd-ip-open" data-id="${p.id}">Quản lý công ty (${(p.companies || []).length})</a> | </span>
								<span class="edit"><a href="#" class="pgd-ip-edit" data-id="${p.id}">Sửa</a> | </span>
								<span class="trash"><a href="#" class="submitdelete pgd-ip-del" data-id="${p.id}">Xóa</a></span>
							</div>
						</td>
						<td><code>${esc(p.code || '-')}</code></td>
						<td>${esc(p.hamlet || '-')}</td>
						<td>${p.areaHa ? `${p.areaHa} ha` : '-'}</td>
						<td><strong><a href="#" class="pgd-ip-open" data-id="${p.id}">${(p.companies || []).length} lô / công ty</a></strong></td>
						<td><span class="pgd-badge ${p.isActive ? 'pgd-badge-green' : 'pgd-badge-gray'}">${p.isActive ? 'Đang hiển thị' : 'Đang ẩn'}</span></td>
					</tr>
				`, '<tr><td colspan="7">Chưa có Khu công nghiệp nào.</td></tr>', ipPageState);

				if (selectedParkId > 0) {
					if (ipCache.some((x) => Number(x.id) === selectedParkId)) {
						openParkDetail(selectedParkId);
					} else {
						backToParkList();
					}
				}
			});
		}

		function renderCompaniesTable() {
			const list = selectedParkId > 0 ? ipcCache.filter((c) => Number(c.parkId) === selectedParkId) : [];
			paginateTable('#pgd-ipc-tbody', list, (c, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td>
						<span style="display:inline-block;width:11px;height:11px;border-radius:2px;background:${esc(c.color)};margin-right:4px;vertical-align:middle;"></span>
						<strong>${esc(c.lotCode || '-')}</strong>
					</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-ipc-edit" data-id="${c.id}">${esc(c.name)}</a></strong>
						${c.representative ? `<div class="description">${esc(c.representative)}${c.contactPhone ? ' • ' + esc(c.contactPhone) : ''}</div>` : ''}
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-ipc-edit" data-id="${c.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-ipc-del" data-id="${c.id}">Xóa</a></span>
						</div>
					</td>
					<td>${esc(c.industry || '-')}</td>
					<td>${c.areaHa ? `${c.areaHa} ha` : '-'}</td>
					<td><span class="pgd-badge ${c.status === 'operating' ? 'pgd-badge-green' : (c.status === 'constructing' ? 'pgd-badge-amber' : 'pgd-badge-gray')}">${esc(c.statusLabel || c.status)}</span></td>
				</tr>
			`, '<tr><td colspan="6">Chưa có công ty nào trong Khu công nghiệp này.</td></tr>', ipcPageState);
		}

		loadIndustrialParks();

		$(document).on('click', '.pgd-ip-open', function (e) {
			e.preventDefault();
			openParkDetail($(this).data('id'));
		});
		$('#pgd-ip-back-btn').on('click', function (e) {
			e.preventDefault();
			backToParkList();
		});
		$('#pgd-ip-edit-current').on('click', function (e) {
			e.preventDefault();
			if (selectedParkId > 0) {
				$(`.pgd-ip-edit[data-id="${selectedParkId}"]`).first().trigger('click');
			}
		});

		// Modal KCN
		$(document).on('click', '.pgd-ip-close, #pgd-ip-modal .pgd-modal-backdrop', () => $('#pgd-ip-modal').fadeOut(120));
		$('#pgd-add-ip-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-ip-form')[0].reset();
			$('#pgd-ip-id').val('');
			$('#pgd-ip-color').val('#ea580c');
			$('#pgd-ip-active').prop('checked', true);
			$('#pgd-ip-modal-title').text('Thêm mới Khu công nghiệp');
			$('#pgd-ip-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-ip-edit', function (e) {
			e.preventDefault();
			const p = ipCache.find((x) => x.id === Number($(this).data('id')));
			if (!p) return;
			$('#pgd-ip-id').val(p.id);
			$('#pgd-ip-name').val(p.name);
			$('#pgd-ip-code').val(p.code || '');
			$('#pgd-ip-hamlet').val(p.hamlet || '');
			$('#pgd-ip-address').val(p.address || '');
			$('#pgd-ip-area').val(p.areaHa || '');
			$('#pgd-ip-color').val(p.color || '#ea580c');
			$('#pgd-ip-active').prop('checked', !!p.isActive);
			$('#pgd-ip-polygon').val(JSON.stringify(p.polygonCoords || []));
			$('#pgd-ip-desc').val(p.description || '');
			$('#pgd-ip-modal-title').text(`Sửa Khu công nghiệp: ${p.name}`);
			$('#pgd-ip-modal').fadeIn(120);
		});
		$('#pgd-ip-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-ip-id').val();
			const payload = {
				name: $('#pgd-ip-name').val().trim(),
				code: $('#pgd-ip-code').val().trim(),
				hamlet: $('#pgd-ip-hamlet').val().trim(),
				address: $('#pgd-ip-address').val().trim(),
				areaHa: Number($('#pgd-ip-area').val() || 0),
				color: $('#pgd-ip-color').val() || '#ea580c',
				isActive: $('#pgd-ip-active').is(':checked'),
				polygonJson: $('#pgd-ip-polygon').val().trim(),
				description: $('#pgd-ip-desc').val(),
			};
			api(id ? `/industrial-parks/${id}` : '/industrial-parks', id ? 'PUT' : 'POST', payload)
				.done(() => { $('#pgd-ip-modal').fadeOut(120); showNotice(id ? 'Đã cập nhật Khu công nghiệp.' : 'Đã thêm Khu công nghiệp mới.'); loadIndustrialParks(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu Khu công nghiệp.', 'error'));
		});
		$(document).on('click', '.pgd-ip-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa Khu công nghiệp này (bao gồm toàn bộ lô công ty bên trong)?')) return;
			api(`/industrial-parks/${$(this).data('id')}`, 'DELETE')
				.done(() => { showNotice('Đã xóa Khu công nghiệp.'); loadIndustrialParks(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Không thể xóa Khu công nghiệp.', 'error'));
		});

		// Modal Công ty trong KCN
		$(document).on('click', '.pgd-ipc-close, #pgd-ipc-modal .pgd-modal-backdrop', () => $('#pgd-ipc-modal').fadeOut(120));
		$('#pgd-add-ipc-btn').on('click', (e) => {
			e.preventDefault();
			if (!ipCache.length) {
				showNotice('Vui lòng tạo ít nhất 1 Khu công nghiệp trước khi thêm công ty.', 'error');
				return;
			}
			$('#pgd-ipc-form')[0].reset();
			$('#pgd-ipc-id').val('');
			$('#pgd-ipc-park').val(String(selectedParkId > 0 ? selectedParkId : ipCache[0].id));
			$('#pgd-ipc-color').val('#f97316');
			$('#pgd-ipc-status').val('operating');
			$('#pgd-ipc-active').prop('checked', true);
			$('#pgd-ipc-modal-title').text('Thêm công ty trong Khu công nghiệp');
			$('#pgd-ipc-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-ipc-edit', function (e) {
			e.preventDefault();
			const c = ipcCache.find((x) => x.id === Number($(this).data('id')));
			if (!c) return;
			$('#pgd-ipc-id').val(c.id);
			$('#pgd-ipc-park').val(String(c.parkId));
			$('#pgd-ipc-lot').val(c.lotCode || '');
			$('#pgd-ipc-name').val(c.name || '');
			$('#pgd-ipc-industry').val(c.industry || '');
			$('#pgd-ipc-rep').val(c.representative || '');
			$('#pgd-ipc-phone').val(c.contactPhone || '');
			$('#pgd-ipc-area').val(c.areaHa || '');
			$('#pgd-ipc-status').val(c.status || 'operating');
			$('#pgd-ipc-color').val(c.color || '#f97316');
			$('#pgd-ipc-active').prop('checked', !!c.isActive);
			$('#pgd-ipc-polygon').val(JSON.stringify(c.polygonCoords || []));
			$('#pgd-ipc-desc').val(c.description || '');
			$('#pgd-ipc-modal-title').text(`Sửa công ty: ${c.name}`);
			$('#pgd-ipc-modal').fadeIn(120);
		});
		$('#pgd-ipc-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-ipc-id').val();
			const payload = {
				parkId: Number($('#pgd-ipc-park').val() || 0),
				lotCode: $('#pgd-ipc-lot').val().trim(),
				name: $('#pgd-ipc-name').val().trim(),
				industry: $('#pgd-ipc-industry').val().trim(),
				representative: $('#pgd-ipc-rep').val().trim(),
				contactPhone: $('#pgd-ipc-phone').val().trim(),
				areaHa: Number($('#pgd-ipc-area').val() || 0),
				status: $('#pgd-ipc-status').val(),
				color: $('#pgd-ipc-color').val() || '#f97316',
				isActive: $('#pgd-ipc-active').is(':checked'),
				polygonJson: $('#pgd-ipc-polygon').val().trim(),
				description: $('#pgd-ipc-desc').val(),
			};
			api(id ? `/industrial-park-companies/${id}` : '/industrial-park-companies', id ? 'PUT' : 'POST', payload)
				.done(() => { $('#pgd-ipc-modal').fadeOut(120); showNotice(id ? 'Đã cập nhật công ty trong KCN.' : 'Đã thêm công ty trong KCN.'); loadIndustrialParks(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu công ty.', 'error'));
		});
		$(document).on('click', '.pgd-ipc-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa lô công ty này khỏi Khu công nghiệp?')) return;
			api(`/industrial-park-companies/${$(this).data('id')}`, 'DELETE')
				.done(() => { showNotice('Đã xóa công ty khỏi Khu công nghiệp.'); loadIndustrialParks(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Không thể xóa công ty.', 'error'));
		});
	}
})(jQuery);
