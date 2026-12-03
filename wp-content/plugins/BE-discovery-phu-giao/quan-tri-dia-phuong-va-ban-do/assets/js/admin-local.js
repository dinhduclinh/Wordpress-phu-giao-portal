(function ($) {
	'use strict';

	const { restBase, nonce } = window.pgdLocalConfig || {};
	if (!restBase) return;

	function showNotice(msg, type = 'success') {
		const $n = $('#pgd-local-notice');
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

	function attachRowSearch(tbodySel) {
		const $tbody = $(tbodySel);
		const $table = $tbody.closest('table');
		if (!$table.prev('.pgd-search-nav').length) {
			const $bar = $('<div class="tablenav top pgd-search-nav" style="margin:8px 0;"><p class="search-box" style="float:right;margin:0;"><input type="search" class="pgd-table-search" placeholder="Tìm kiếm trong bảng..." style="width:260px;" /></p><br class="clear"></div>');
			$table.before($bar);
			$bar.on('input search', '.pgd-table-search', function () {
				const q = normText($(this).val().trim());
				$tbody.find('tr').each(function () {
					const txt = normText($(this).text());
					$(this).toggle(!q || txt.includes(q));
				});
			});
		}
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

	/* ── UC 1: Commune Info ── */
	if ($('#pgd-commune-form').length) {
		api('/commune-info').done((res) => {
			const d = res.data || {};
			$('#pgd-ci-history').val(d.history || '');
			$('#pgd-ci-geography').val(d.geography || '');
			$('#pgd-ci-economy').val(d.economy || '');
			$('#pgd-ci-society').val(d.society || '');
		});
		$('#pgd-commune-form').on('submit', function (e) {
			e.preventDefault();
			api('/commune-info', 'POST', {
				history: $('#pgd-ci-history').val(),
				geography: $('#pgd-ci-geography').val(),
				economy: $('#pgd-ci-economy').val(),
				society: $('#pgd-ci-society').val(),
			}).done(() => showNotice('Đã lưu thông tin xã.')).fail(() => showNotice('Lỗi lưu thông tin xã.', 'error'));
		});
	}

	/* ── UC 2: Hamlets ── */
	function approvalPill(status) {
		if (status === 'approved') return '<span class="pgd-status-pill pgd-pill-green">Đã duyệt</span>';
		if (status === 'rejected') return '<span class="pgd-status-pill pgd-pill-red">Đã từ chối</span>';
		if (status === 'pending') return '<span class="pgd-status-pill pgd-pill-amber">Chờ duyệt</span>';
		return `<span class="pgd-status-pill pgd-pill-gray">${esc(status || '-')}</span>`;
	}

	let hamletsCache = [];
	const hamletsPageState = { page: 1 };
	function loadHamlets() {
		api('/hamlets?include_all=1').done((res) => {
			hamletsCache = res.data || [];
			paginateTable('#pgd-hamlets-tbody', hamletsCache, (h, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-hm-edit" data-id="${h.id}">${esc(h.name)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-hm-edit" data-id="${h.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-hm-del" data-id="${h.id}">Xóa</a></span>
						</div>
					</td>
					<td>${h.population}</td>
					<td>${h.households}</td>
					<td>${h.areaKm2}</td>
					<td><code>${h.centerCoords[0]}, ${h.centerCoords[1]}</code></td>
					<td>${approvalPill(h.approvalStatus)}</td>
				</tr>
			`, '<tr><td colspan="7">Chưa có ấp/thôn nào.</td></tr>', hamletsPageState, 10);
		});
	}
	if ($('#pgd-hamlets-tbody').length) {
		loadHamlets();
		$('#pgd-add-hamlet-btn').on('click', (e) => { e.preventDefault(); $('#pgd-hamlet-form')[0].reset(); $('#pgd-hm-id').val(''); $('#pgd-hm-modal-title').text('Thêm ấp/thôn mới'); $('#pgd-hamlet-modal').fadeIn(120); });
		$(document).on('click', '.pgd-hm-close, #pgd-hamlet-modal .pgd-modal-backdrop', () => $('#pgd-hamlet-modal').fadeOut(120));
		$('#pgd-hm-auto-center').on('click', () => {
			try {
				const pts = JSON.parse($('#pgd-hm-polygon').val().trim() || '[]');
				if (!Array.isArray(pts) || pts.length < 3) return showNotice('Ranh giới Polygon chưa hợp lệ.', 'error');
				let area = 0, cx = 0, cy = 0;
				for (let i = 0; i < pts.length; i++) {
					const [x0, y0] = pts[i];
					const [x1, y1] = pts[(i + 1) % pts.length];
					const a = x0 * y1 - x1 * y0;
					area += a;
					cx += (x0 + x1) * a;
					cy += (y0 + y1) * a;
				}
				if (Math.abs(area) > 1e-12) {
					area /= 2;
					$('#pgd-hm-lng').val((cx / (6 * area)).toFixed(6));
					$('#pgd-hm-lat').val((cy / (6 * area)).toFixed(6));
				} else {
					const lngs = pts.map((p) => p[0]), lats = pts.map((p) => p[1]);
					$('#pgd-hm-lng').val(((Math.min(...lngs) + Math.max(...lngs)) / 2).toFixed(6));
					$('#pgd-hm-lat').val(((Math.min(...lats) + Math.max(...lats)) / 2).toFixed(6));
				}
			} catch {
				showNotice('JSON ranh giới không hợp lệ.', 'error');
			}
		});
		$(document).on('click', '.pgd-hm-edit', function (e) {
			e.preventDefault();
			const h = hamletsCache.find((x) => x.id === Number($(this).data('id')));
			if (!h) return;
			$('#pgd-hm-id').val(h.id);
			$('#pgd-hm-modal-title').text(`Chỉnh sửa ${h.name}`);
			$('#pgd-hm-name').val(h.name);
			$('#pgd-hm-status').val(h.status || '');
			$('#pgd-hm-pop').val(h.population);
			$('#pgd-hm-households').val(h.households);
			$('#pgd-hm-area').val(h.areaKm2);
			$('#pgd-hm-lng').val(h.centerCoords[0]);
			$('#pgd-hm-lat').val(h.centerCoords[1]);
			$('#pgd-hm-desc').val(h.description || '');
			$('#pgd-hm-polygon').val(JSON.stringify(h.polygonCoords || []));
			$('#pgd-hamlet-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-hm-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa ấp/thôn này?')) return;
			api(`/hamlets/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa ấp/thôn.'); loadHamlets(); });
		});
		$('#pgd-hamlet-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-hm-id').val();
			api(id ? `/hamlets/${id}` : '/hamlets', id ? 'PUT' : 'POST', {
				name: $('#pgd-hm-name').val().trim(),
				status: $('#pgd-hm-status').val().trim(),
				population: Number($('#pgd-hm-pop').val() || 0),
				households: Number($('#pgd-hm-households').val() || 0),
				areaKm2: Number($('#pgd-hm-area').val() || 0),
				centerLng: Number($('#pgd-hm-lng').val() || 106.793477),
				centerLat: Number($('#pgd-hm-lat').val() || 11.287678),
				description: $('#pgd-hm-desc').val().trim(),
				polygonCoords: $('#pgd-hm-polygon').val().trim() || '[]',
			}).done(() => { $('#pgd-hamlet-modal').fadeOut(120); showNotice('Đã lưu ấp/thôn.'); loadHamlets(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu ấp/thôn.', 'error'));
		});
	}

	/* ── UC 3: Places ── */
	let placesCache = [];
	let placeCat = 'all';
	const placesPageState = { page: 1 };
	function loadPlaces() {
		api(`/places?include_all=1&category=${encodeURIComponent(placeCat)}`).done((res) => {
			placesCache = res.data || [];
			paginateTable('#pgd-places-tbody', placesCache, (p, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-pl-edit" data-id="${p.id}">${esc(p.title)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-pl-edit" data-id="${p.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-pl-del" data-id="${p.id}">Xóa</a></span>
						</div>
					</td>
					<td>${esc(p.categoryLabel)}</td>
					<td>${esc(p.hamletName || '-')}</td>
					<td><code>${p.lng}, ${p.lat}</code></td>
					<td>${approvalPill(p.approvalStatus)}</td>
				</tr>
			`, '<tr><td colspan="6">Chưa có địa điểm nào.</td></tr>', placesPageState, 10);
		});
	}
	if ($('#pgd-places-tbody').length) {
		loadPlaces();
		$('.pgd-place-cat').on('click', function (e) {
			e.preventDefault();
			$('.pgd-place-cat').removeClass('current');
			$(this).addClass('current');
			placeCat = $(this).data('cat');
			placesPageState.page = 1;
			loadPlaces();
		});
		$('#pgd-add-place-btn').on('click', (e) => { e.preventDefault(); $('#pgd-place-form')[0].reset(); $('#pgd-pl-id').val(''); $('#pgd-pl-modal-title').text('Thêm địa điểm mới'); $('#pgd-place-modal').fadeIn(120); });
		$(document).on('click', '.pgd-pl-close, #pgd-place-modal .pgd-modal-backdrop', () => $('#pgd-place-modal').fadeOut(120));
		$('#pgd-pl-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh địa điểm', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-pl-image').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$(document).on('click', '.pgd-pl-edit', function (e) {
			e.preventDefault();
			const p = placesCache.find((x) => x.id === Number($(this).data('id')));
			if (!p) return;
			$('#pgd-pl-id').val(p.id);
			$('#pgd-pl-modal-title').text(`Chỉnh sửa ${p.title}`);
			$('#pgd-pl-title').val(p.title);
			$('#pgd-pl-category').val(p.category);
			$('#pgd-pl-featured').prop('checked', p.isFeatured);
			$('#pgd-pl-address').val(p.address || '');
			$('#pgd-pl-hamlet').val(p.hamletName || '');
			$('#pgd-pl-lng').val(p.lng);
			$('#pgd-pl-lat').val(p.lat);
			$('#pgd-pl-image').val(p.heroImage || '');
			$('#pgd-pl-hours').val(p.openHours || '');
			$('#pgd-pl-phone').val(p.phone || '');
			$('#pgd-pl-desc').val(p.description || '');
			$('#pgd-place-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-pl-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa địa điểm này?')) return;
			api(`/places/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa địa điểm.'); loadPlaces(); });
		});
		$('#pgd-place-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-pl-id').val();
			api(id ? `/places/${id}` : '/places', id ? 'PUT' : 'POST', {
				title: $('#pgd-pl-title').val().trim(),
				category: $('#pgd-pl-category').val(),
				isFeatured: $('#pgd-pl-featured').is(':checked'),
				address: $('#pgd-pl-address').val().trim(),
				hamletName: $('#pgd-pl-hamlet').val().trim(),
				lng: Number($('#pgd-pl-lng').val() || 106.793477),
				lat: Number($('#pgd-pl-lat').val() || 11.287678),
				heroImage: $('#pgd-pl-image').val().trim(),
				openHours: $('#pgd-pl-hours').val().trim(),
				phone: $('#pgd-pl-phone').val().trim(),
				description: $('#pgd-pl-desc').val().trim(),
			}).done(() => { $('#pgd-place-modal').fadeOut(120); showNotice('Đã lưu địa điểm.'); loadPlaces(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu địa điểm.', 'error'));
		});
	}

	/* ── UC 4: Coordinates ── */
	if ($('#pgd-coords-tbody').length) {
		const coordsPageState = { page: 1 };
		api('/places?include_all=1').done((res) => {
			paginateTable('#pgd-coords-tbody', res.data || [], (p, stt) => `
				<tr data-id="${p.id}">
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong>${esc(p.title)}</strong>
						<div class="description">${esc(p.address)}</div>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-save-coord">Lưu tọa độ</a> | </span>
							<span class="view"><a href="https://www.google.com/maps?q=${p.lat},${p.lng}" target="_blank">Xem bản đồ</a></span>
						</div>
					</td>
					<td><input type="text" class="pgd-coord-lng" value="${p.lng}" style="width:140px;" /></td>
					<td><input type="text" class="pgd-coord-lat" value="${p.lat}" style="width:140px;" /></td>
				</tr>
			`, '<tr><td colspan="4">Chưa có địa điểm nào.</td></tr>', coordsPageState, 10);
		});
		$(document).on('click', '.pgd-save-coord', function (e) {
			e.preventDefault();
			const $tr = $(this).closest('tr');
			const id = $tr.data('id');
			api(`/places/${id}/coords`, 'PATCH', {
				lng: Number($tr.find('.pgd-coord-lng').val()),
				lat: Number($tr.find('.pgd-coord-lat').val()),
			}).done(() => showNotice('Đã cập nhật tọa độ.')).fail(() => showNotice('Lỗi cập nhật tọa độ.', 'error'));
		});
	}

	/* ── UC 5: Map Layers ── */
	if ($('#pgd-layers-tbody').length) {
		api('/map-layers').done((res) => {
			const rows = (res.data || []).map((l, idx) => `
				<tr data-key="${esc(l.key)}">
					<td style="text-align:center;"><span class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></span></td>
					<td style="text-align:center;">${idx + 1}</td>
					<td class="title column-title column-primary"><input type="text" class="pgd-layer-label" value="${esc(l.label)}" style="width:100%;" /></td>
					<td><input type="text" class="pgd-layer-desc" value="${esc(l.description || '')}" placeholder="Mô tả ngắn hiển thị dưới tên nhóm..." style="width:100%;" /></td>
					<td><code>${esc(l.key)}</code></td>
					<td><input type="color" class="pgd-layer-color" value="${esc(l.color)}" /></td>
					<td><label><input type="checkbox" class="pgd-layer-vis" ${l.isVisible ? 'checked' : ''} /> Bật</label></td>
				</tr>
			`).join('');
			$('#pgd-layers-tbody').html(rows).sortable({ handle: '.pgd-drag-handle', axis: 'y' });
			attachRowSearch('#pgd-layers-tbody');
		});
		$('#pgd-save-layers-btn').on('click', (e) => {
			e.preventDefault();
			const layers = $('#pgd-layers-tbody tr').map((_, tr) => ({
				key: $(tr).data('key'),
				label: $(tr).find('.pgd-layer-label').val().trim(),
				description: $(tr).find('.pgd-layer-desc').val().trim(),
				color: $(tr).find('.pgd-layer-color').val(),
				isVisible: $(tr).find('.pgd-layer-vis').is(':checked'),
			})).get();
			api('/map-layers', 'POST', { layers })
				.done(() => showNotice('Đã lưu cấu hình lớp bản đồ.'))
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu cấu hình lớp bản đồ.', 'error'));
		});
	}

	/* ── UC 6: Import GeoJSON / CSV (đồng nhất cấu trúc PhuGiaoMasterPlace FE) ── */
	const CSV_HEADER_MAP = {
		'slug': 'slug', 'ma dinh danh': 'slug',
		'ten dia diem': 'title', 'ten': 'title', 'title': 'title',
		'nhom': 'category', 'ma nhom': 'category', 'category': 'category',
		'ten nhom': 'categoryLabel', 'nhan nhom': 'categoryLabel', 'categorylabel': 'categoryLabel',
		'nhan noi bat': 'badgeText', 'badge': 'badgeText', 'badgetext': 'badgeText',
		'dia chi': 'address', 'address': 'address',
		'ma ap': 'hamletId', 'hamletid': 'hamletId',
		'ten ap/thon': 'hamletName', 'ap/thon': 'hamletName', 'ap': 'hamletName', 'thon': 'hamletName', 'hamletname': 'hamletName',
		'kinh do': 'lng', 'lng': 'lng',
		'vi do': 'lat', 'lat': 'lat',
		'anh dai dien': 'heroImage', 'heroimage': 'heroImage', 'image': 'heroImage',
		'danh gia': 'rating', 'rating': 'rating',
		'so luot danh gia': 'reviewsCount', 'reviewscount': 'reviewsCount',
		'gio mo cua': 'openHours', 'openhours': 'openHours',
		'so dien thoai': 'phone', 'phone': 'phone',
		'mo ta': 'description', 'description': 'description',
		'noi bat': 'isFeatured', 'isfeatured': 'isFeatured',
	};
	function normalizeCsvHeader(h) {
		const clean = String(h || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
		return CSV_HEADER_MAP[clean] || h.trim();
	}
	function splitCsvLine(line) {
		const cols = [];
		let cur = '';
		let inQuotes = false;
		for (let i = 0; i < line.length; i++) {
			const ch = line[i];
			if (ch === '"') {
				if (inQuotes && line[i + 1] === '"') { cur += '"'; i++; }
				else { inQuotes = !inQuotes; }
			} else if (ch === ',' && !inQuotes) {
				cols.push(cur.trim());
				cur = '';
			} else {
				cur += ch;
			}
		}
		cols.push(cur.trim());
		return cols;
	}
	function parseCsv(text) {
		const lines = text.replace(/^\uFEFF/, '').trim().split(/\r?\n/);
		if (lines.length < 2) return [];
		const headers = splitCsvLine(lines[0]).map(normalizeCsvHeader);
		return lines.slice(1).filter((l) => l.trim()).map((line) => {
			const cols = splitCsvLine(line);
			const obj = {};
			headers.forEach((h, i) => { obj[h] = cols[i] ?? ''; });
			if (obj.isFeatured !== undefined) {
				const v = String(obj.isFeatured).toLowerCase();
				obj.isFeatured = v === '1' || v === 'true' || v === 'co' || v === 'có';
			}
			return obj;
		});
	}
	function downloadText(filename, content, addBom = false) {
		const payload = addBom ? '\uFEFF' + content : content;
		const blob = new Blob([payload], { type: 'text/plain;charset=utf-8' });
		const a = document.createElement('a');
		a.href = URL.createObjectURL(blob);
		a.download = filename;
		a.click();
	}
	if ($('#pgd-import-form').length) {
		$('#pgd-dl-csv-sample').on('click', () => {
			const header = 'Mã định danh,Tên địa điểm,Mã nhóm,Tên nhóm,Nhãn nổi bật,Địa chỉ,Mã ấp,Tên ấp/thôn,Kinh độ,Vĩ độ,Ảnh đại diện,Đánh giá,Số lượt đánh giá,Giờ mở cửa,Số điện thoại,Mô tả,Nổi bật';
			const row = 'thpt-phuoc-vinh,"Trường THPT Phước Vĩnh",school,"Trường học","Chuẩn Quốc Gia Mức Độ II","Đường Trần Quang Diệu, Ấp 5, Xã Phú Giáo, Thành phố Hồ Chí Minh",ap-5,"Ấp 5",106.793477,11.287678,/images/schools/cong-truong.jpg,4.8,142,"07:00 - 17:30 (Thứ 2 - Thứ 7)","0274 367 2235","Trường THPT Phước Vĩnh đạt chuẩn quốc gia mức độ II.",1';
			downloadText('mau-dia-diem-phu-giao.csv', `${header}\n${row}\n`, true);
		});
		$('#pgd-dl-geojson-sample').on('click', () => {
			downloadText('mau-dia-diem-phu-giao.geojson', JSON.stringify({
				type: 'FeatureCollection',
				features: [{
					type: 'Feature',
					geometry: { type: 'Point', coordinates: [106.793477, 11.287678] },
					properties: {
						slug: 'thpt-phuoc-vinh',
						title: 'Trường THPT Phước Vĩnh',
						category: 'school',
						categoryLabel: 'Trường học',
						badgeText: 'Chuẩn Quốc Gia Mức Độ II',
						address: 'Đường Trần Quang Diệu, Ấp 5, Xã Phú Giáo, Thành phố Hồ Chí Minh',
						hamletId: 'ap-5',
						hamletName: 'Ấp 5',
						heroImage: '/images/schools/cong-truong.jpg',
						rating: 4.8,
						reviewsCount: 142,
						openHours: '07:00 - 17:30 (Thứ 2 - Thứ 7)',
						phone: '0274 367 2235',
						description: 'Trường THPT Phước Vĩnh đạt chuẩn quốc gia mức độ II.',
						isFeatured: true,
					},
				}],
			}, null, 2));
		});
		$('#pgd-import-file').on('change', function () {
			const file = this.files[0];
			if (!file) return;
			const reader = new FileReader();
			reader.onload = (ev) => $('#pgd-import-raw').val(ev.target.result);
			reader.readAsText(file);
		});
		$('#pgd-import-form').on('submit', function (e) {
			e.preventDefault();
			const raw = $('#pgd-import-raw').val().trim();
			if (!raw) return showNotice('Vui lòng chọn file hoặc dán nội dung.', 'error');
			let items = [];
			if (raw.startsWith('{') || raw.startsWith('[')) {
				try {
					const json = JSON.parse(raw);
					const features = json.type === 'FeatureCollection' ? json.features : (Array.isArray(json) ? json : []);
					items = features.map((f) => {
						const props = f.properties || f;
						const coords = f.geometry?.coordinates || props.coords;
						return {
							...props,
							lng: coords?.[0] ?? props.lng,
							lat: coords?.[1] ?? props.lat,
						};
					});
				} catch {
					return showNotice('GeoJSON không hợp lệ.', 'error');
				}
			} else {
				items = parseCsv(raw);
			}
			api('/map-import', 'POST', { items, approvalStatus: $('#pgd-import-status').val() })
				.done((res) => showNotice(`Đã nhập thành công ${res.data?.imported || 0} địa điểm.`))
				.fail(() => showNotice('Lỗi nhập dữ liệu.', 'error'));
		});
	}

	/* ── UC 7: Moderation ── */
	let modStatus = 'pending';
	const modPageState = { page: 1 };
	function loadModeration() {
		api(`/places?include_all=1&approval_status=${encodeURIComponent(modStatus)}`).done((res) => {
			paginateTable('#pgd-mod-tbody', res.data || [], (p, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong>${esc(p.title)}</strong>
						<div class="description">${esc(p.address)}</div>
						${p.approvalStatus === 'pending' ? `
							<div class="row-actions">
								<span class="edit"><a href="#" class="pgd-mod-act" data-id="${p.id}" data-status="approved">Duyệt công khai</a> | </span>
								<span class="trash"><a href="#" class="submitdelete pgd-mod-act" data-id="${p.id}" data-status="rejected">Từ chối</a></span>
							</div>
						` : ''}
					</td>
					<td>${esc(p.categoryLabel)}</td>
					<td><code>${p.lng}, ${p.lat}</code></td>
					<td>${approvalPill(p.approvalStatus)}</td>
				</tr>
			`, '<tr><td colspan="5">Không có dữ liệu trong mục này.</td></tr>', modPageState, 10);
		});
	}
	if ($('#pgd-mod-tbody').length) {
		loadModeration();
		$('.pgd-mod-filter').on('click', function (e) {
			e.preventDefault();
			$('.pgd-mod-filter').removeClass('current');
			$(this).addClass('current');
			modStatus = $(this).data('status');
			modPageState.page = 1;
			loadModeration();
		});
		$(document).on('click', '.pgd-mod-act', function (e) {
			e.preventDefault();
			api(`/places/${$(this).data('id')}/approve`, 'PATCH', { approvalStatus: $(this).data('status') })
				.done(() => { showNotice('Đã cập nhật trạng thái kiểm duyệt.'); loadModeration(); });
		});
	}
})(jQuery);
