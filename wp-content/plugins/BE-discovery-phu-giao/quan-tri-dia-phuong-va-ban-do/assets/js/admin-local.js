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
			$('#pgd-ci-address').val(d.address || '');
			$('#pgd-ci-phone').val(d.phone || '');
			$('#pgd-ci-email').val(d.email || '');
			$('#pgd-ci-hours').val(d.workingHours || '');
			$('#pgd-ci-portal-url').val(d.portalUrl || '');
			if (Array.isArray(d.centerCoords) && d.centerCoords.length === 2) {
				$('#pgd-ci-center-lng').val(d.centerCoords[0]);
				$('#pgd-ci-center-lat').val(d.centerCoords[1]);
			}
		});
		$('#pgd-commune-form').on('submit', function (e) {
			e.preventDefault();
			api('/commune-info', 'POST', {
				history: $('#pgd-ci-history').val(),
				geography: $('#pgd-ci-geography').val(),
				economy: $('#pgd-ci-economy').val(),
				society: $('#pgd-ci-society').val(),
				address: $('#pgd-ci-address').val(),
				phone: $('#pgd-ci-phone').val(),
				email: $('#pgd-ci-email').val(),
				workingHours: $('#pgd-ci-hours').val(),
				portalUrl: $('#pgd-ci-portal-url').val(),
				centerLng: $('#pgd-ci-center-lng').val(),
				centerLat: $('#pgd-ci-center-lat').val(),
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

	function renderOfficialRow(item = {}) {
		return `
			<tr class="pgd-hm-official-row">
				<td><input type="text" class="regular-text pgd-hm-off-role" style="width:100%;" value="${esc(item.role || '')}" placeholder="VD: Bí thư / Trưởng ấp" /></td>
				<td><input type="text" class="regular-text pgd-hm-off-name" style="width:100%;" value="${esc(item.name || '')}" placeholder="VD: Ông Nguyễn Văn A" /></td>
				<td style="text-align:center;"><button type="button" class="button button-link-delete pgd-hm-row-remove">Xóa</button></td>
			</tr>
		`;
	}

	function renderFacilityRow(item = {}) {
		const icon = item.icon || 'home';
		const opts = [
			['home', 'Nhà văn hóa'],
			['pin', 'Trụ sở / Địa điểm'],
			['users', 'Điểm SHCĐ'],
			['monument', 'Di tích'],
			['festival', 'Lễ hội truyền thống'],
			['mask', 'Văn hóa khác'],
		].map(([val, lbl]) => `<option value="${val}" ${icon === val ? 'selected' : ''}>${lbl}</option>`).join('');
		return `
			<tr class="pgd-hm-facility-row">
				<td><select class="pgd-hm-fac-icon" style="width:100%;">${opts}</select></td>
				<td><input type="text" class="regular-text pgd-hm-fac-label" style="width:100%;" value="${esc(item.label || '')}" placeholder="VD: Nhà văn hóa" /></td>
				<td><input type="text" class="regular-text pgd-hm-fac-value" style="width:100%;" value="${esc(item.value || '')}" placeholder="VD: 01 (Nhà văn hóa ấp)" /></td>
				<td style="text-align:center;"><button type="button" class="button button-link-delete pgd-hm-row-remove">Xóa</button></td>
			</tr>
		`;
	}

	function updateHamletAreaHaHint() {
		const km2 = Number($('#pgd-hm-area').val() || 0);
		$('#pgd-hm-area-ha').text(km2 > 0 ? `(= ${Math.round(km2 * 100).toLocaleString('vi-VN')} ha)` : '');
	}

	function updateHamletCoverPreview() {
		const url = $('#pgd-hm-cover-image').val().trim();
		if (url) {
			$('#pgd-hm-cover-preview').html(`<img src="${esc(url)}" style="max-height:140px;border-radius:4px;border:1px solid #dcdcde;object-fit:cover;" />`);
			$('#pgd-hm-cover-clear').show();
		} else {
			$('#pgd-hm-cover-preview').empty();
			$('#pgd-hm-cover-clear').hide();
		}
	}

	function openHamletDetailPage(hamlet) {
		$('#pgd-hamlet-form')[0].reset();
		if (hamlet) {
			$('#pgd-hm-id').val(hamlet.id);
			$('#pgd-hm-detail-title').text(`Thông tin chi tiết: ${hamlet.name}`);
			$('#pgd-hm-name').val(hamlet.name);
			$('#pgd-hm-status').val(hamlet.status || '');
			$('#pgd-hm-pop').val(hamlet.population);
			$('#pgd-hm-households').val(hamlet.households);
			$('#pgd-hm-area').val(hamlet.areaKm2);
			$('#pgd-hm-lng').val(hamlet.centerCoords[0]);
			$('#pgd-hm-lat').val(hamlet.centerCoords[1]);
			$('#pgd-hm-cover-image').val(hamlet.coverImage || '');
			$('#pgd-hm-gallery-urls').val(Array.isArray(hamlet.galleryImages) ? hamlet.galleryImages.join('\n') : '');
			$('#pgd-hm-desc').val(hamlet.description || '');
			$('#pgd-hm-polygon').val(JSON.stringify(hamlet.polygonCoords || []));

			const officials = Array.isArray(hamlet.officials) ? hamlet.officials : [];
			$('#pgd-hm-officials-tbody').html(
				officials.length ? officials.map(renderOfficialRow).join('') : renderOfficialRow({ role: 'Bí thư', name: '' })
			);

			const facilities = Array.isArray(hamlet.facilities) ? hamlet.facilities : [];
			const defaultFacilities = [
				{ icon: 'home', label: 'Nhà văn hóa', value: '' },
				{ icon: 'pin', label: 'Trụ sở ấp', value: '' },
				{ icon: 'users', label: 'Điểm SHCĐ', value: '' },
				{ icon: 'monument', label: 'Di tích', value: '' },
				{ icon: 'festival', label: 'Lễ hội truyền thống', value: '' },
			];
			$('#pgd-hm-facilities-tbody').html(
				(facilities.length ? facilities : defaultFacilities).map(renderFacilityRow).join('')
			);
		} else {
			$('#pgd-hm-id').val('');
			$('#pgd-hm-detail-title').text('Thêm ấp/thôn mới');
			$('#pgd-hm-officials-tbody').html(renderOfficialRow({ role: 'Bí thư', name: '' }));
			$('#pgd-hm-facilities-tbody').html([
				{ icon: 'home', label: 'Nhà văn hóa', value: '' },
				{ icon: 'pin', label: 'Trụ sở ấp', value: '' },
				{ icon: 'users', label: 'Điểm SHCĐ', value: '' },
				{ icon: 'monument', label: 'Di tích', value: '' },
				{ icon: 'festival', label: 'Lễ hội truyền thống', value: '' },
			].map(renderFacilityRow).join(''));
		}
		updateHamletAreaHaHint();
		updateHamletCoverPreview();
		$('#pgd-hm-list-view').hide();
		$('#pgd-hm-detail-view').show();
		window.scrollTo({ top: 0, behavior: 'smooth' });
	}

	function backToHamletsList() {
		$('#pgd-hm-detail-view').hide();
		$('#pgd-hm-list-view').show();
		if (window.history && window.history.replaceState) {
			const url = new URL(window.location.href);
			url.searchParams.delete('hamlet_id');
			window.history.replaceState({}, '', url.toString());
		}
	}

	function loadHamlets() {
		api('/hamlets?include_all=1').done((res) => {
			hamletsCache = res.data || [];
			paginateTable('#pgd-hamlets-tbody', hamletsCache, (h, stt) => `
				<tr>
					<td style="text-align:center;">${stt}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-hm-edit" data-id="${h.id}">${esc(h.name)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-hm-edit" data-id="${h.id}">Chi tiết &amp; Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-hm-del" data-id="${h.id}">Xóa</a></span>
						</div>
					</td>
					<td>${Number(h.population || 0).toLocaleString('vi-VN')}</td>
					<td>${Number(h.households || 0).toLocaleString('vi-VN')}</td>
					<td>${h.areaKm2}</td>
					<td><code>${h.centerCoords[0]}, ${h.centerCoords[1]}</code></td>
					<td>${approvalPill(h.approvalStatus)}</td>
				</tr>
			`, '<tr><td colspan="7">Chưa có ấp/thôn nào.</td></tr>', hamletsPageState, 20);

			const urlParams = new URLSearchParams(window.location.search);
			const targetId = Number(urlParams.get('hamlet_id') || 0);
			if (targetId > 0) {
				const found = hamletsCache.find((x) => x.id === targetId);
				if (found) openHamletDetailPage(found);
			}
		});
	}
	if ($('#pgd-hamlets-tbody').length) {
		loadHamlets();
		$('#pgd-add-hamlet-btn').on('click', (e) => { e.preventDefault(); openHamletDetailPage(null); });
		$('#pgd-hm-back-btn, #pgd-hm-cancel-btn').on('click', (e) => { e.preventDefault(); backToHamletsList(); });
		$('#pgd-hm-area').on('input', updateHamletAreaHaHint);
		$('#pgd-hm-cover-image').on('input', updateHamletCoverPreview);
		$('#pgd-hm-cover-clear').on('click', () => { $('#pgd-hm-cover-image').val(''); updateHamletCoverPreview(); });
		$('#pgd-hm-cover-btn').on('click', (e) => {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) return showNotice('Trình chọn Media chưa sẵn sàng.', 'error');
			const frame = wp.media({ title: 'Chọn ảnh bìa ấp/thôn', button: { text: 'Chọn ảnh này' }, multiple: false });
			frame.on('select', () => {
				const att = frame.state().get('selection').first().toJSON();
				if (att && att.url) {
					$('#pgd-hm-cover-image').val(att.url);
					updateHamletCoverPreview();
				}
			});
			frame.open();
		});
		$('#pgd-hm-gallery-btn').on('click', (e) => {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) return showNotice('Trình chọn Media chưa sẵn sàng.', 'error');
			const frame = wp.media({ title: 'Thêm ảnh vào thư viện ấp/thôn', button: { text: 'Thêm ảnh' }, multiple: true });
			frame.on('select', () => {
				const urls = frame.state().get('selection').toArray().map((m) => m.toJSON().url).filter(Boolean);
				const current = $('#pgd-hm-gallery-urls').val().trim();
				const merged = [...(current ? current.split(/\r?\n/).map((s) => s.trim()).filter(Boolean) : []), ...urls];
				$('#pgd-hm-gallery-urls').val(Array.from(new Set(merged)).join('\n'));
			});
			frame.open();
		});
		$('#pgd-hm-add-official').on('click', () => $('#pgd-hm-officials-tbody').append(renderOfficialRow()));
		$('#pgd-hm-add-facility').on('click', () => $('#pgd-hm-facilities-tbody').append(renderFacilityRow()));
		$(document).on('click', '.pgd-hm-row-remove', function () { $(this).closest('tr').remove(); });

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
			const id = Number($(this).data('id'));
			const h = hamletsCache.find((x) => x.id === id);
			if (!h) return;
			if (window.history && window.history.replaceState) {
				const url = new URL(window.location.href);
				url.searchParams.set('hamlet_id', String(id));
				window.history.replaceState({}, '', url.toString());
			}
			openHamletDetailPage(h);
		});
		$(document).on('click', '.pgd-hm-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa ấp/thôn này?')) return;
			api(`/hamlets/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa ấp/thôn.'); loadHamlets(); });
		});
		$('#pgd-hamlet-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-hm-id').val();
			const officials = [];
			$('#pgd-hm-officials-tbody .pgd-hm-official-row').each(function () {
				const role = $(this).find('.pgd-hm-off-role').val().trim();
				const name = $(this).find('.pgd-hm-off-name').val().trim();
				if (role || name) officials.push({ role, name });
			});
			const facilities = [];
			$('#pgd-hm-facilities-tbody .pgd-hm-facility-row').each(function () {
				const icon = $(this).find('.pgd-hm-fac-icon').val();
				const label = $(this).find('.pgd-hm-fac-label').val().trim();
				const value = $(this).find('.pgd-hm-fac-value').val().trim();
				if (label || value) facilities.push({ icon, label, value });
			});

			api(id ? `/hamlets/${id}` : '/hamlets', id ? 'PUT' : 'POST', {
				name: $('#pgd-hm-name').val().trim(),
				status: $('#pgd-hm-status').val().trim(),
				population: Number($('#pgd-hm-pop').val() || 0),
				households: Number($('#pgd-hm-households').val() || 0),
				areaKm2: Number($('#pgd-hm-area').val() || 0),
				centerLng: Number($('#pgd-hm-lng').val() || 106.793477),
				centerLat: Number($('#pgd-hm-lat').val() || 11.287678),
				coverImage: $('#pgd-hm-cover-image').val().trim(),
				galleryImages: $('#pgd-hm-gallery-urls').val().split(/\r?\n/).map((s) => s.trim()).filter(Boolean),
				description: $('#pgd-hm-desc').val().trim(),
				polygonCoords: $('#pgd-hm-polygon').val().trim() || '[]',
				officials,
				facilities,
			}).done(() => {
				backToHamletsList();
				showNotice('Đã lưu thông tin chi tiết ấp/thôn.');
				loadHamlets();
			}).fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu ấp/thôn.', 'error'));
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
		let placeGallery = [];

		function switchPlaceTab(tabName) {
			$('#pgd-pl-tabs .pgd-modal-tab').removeClass('is-active').filter(`[data-tab="${tabName}"]`).addClass('is-active');
			$('.pgd-pl-tab-pane').hide().filter(`[data-pane="${tabName}"]`).show();
		}

		function syncCategoryTabs() {
			const cat = $('#pgd-pl-category').val();
			$('#pgd-pl-tab-btn-medical').toggle(cat === 'medical');
			$('#pgd-pl-tab-btn-school').toggle(cat === 'school');
			const activeTab = $('#pgd-pl-tabs .pgd-modal-tab.is-active').data('tab');
			if ((activeTab === 'medical' && cat !== 'medical') || (activeTab === 'school' && cat !== 'school')) {
				switchPlaceTab('general');
			}
		}

		function renderPlaceHeroPreview(url) {
			const src = leaderImgUrl(url);
			if (!src) {
				$('#pgd-pl-hero-preview').html('');
				return;
			}
			$('#pgd-pl-hero-preview').html(
				`<div class="pgd-gallery-item" style="width:140px;height:94px;">
					<img src="${esc(src)}" alt="" />
					<button type="button" class="pgd-gallery-remove" id="pgd-pl-hero-clear" title="Gỡ ảnh đại diện">&times;</button>
				</div>`
			);
		}

		function renderPlaceGallery() {
			const html = placeGallery.map((url, idx) => `
				<div class="pgd-gallery-item">
					<img src="${esc(leaderImgUrl(url))}" alt="" />
					<button type="button" class="pgd-gallery-remove pgd-pl-gal-del" data-idx="${idx}" title="Xóa ảnh">&times;</button>
				</div>
			`).join('');
			$('#pgd-pl-gallery-grid').html(html);
		}

		function updateGmapLink() {
			const lng = $('#pgd-pl-lng').val().trim();
			const lat = $('#pgd-pl-lat').val().trim();
			$('#pgd-pl-gmap-link').attr('href', lng && lat ? `https://www.google.com/maps?q=${lat},${lng}` : '#');
		}

		function renderRepeater($list, items, mode, p1 = 'Tên mục', p2 = 'Mô tả / Quy mô') {
			const rows = (Array.isArray(items) ? items : []).map((it) => {
				const v1 = typeof it === 'string' ? it : (it.name || it.label || '');
				const v2 = typeof it === 'string' ? '' : (it.description || it.capacity || '');
				return buildRepeaterRow(mode, v1, v2, p1, p2);
			});
			$list.html(rows.join(''));
		}

		function buildRepeaterRow(mode, v1 = '', v2 = '', p1 = 'Tên mục', p2 = 'Mô tả / Quy mô') {
			if (mode === 'single') {
				return `<div class="pgd-repeater-row">
					<input type="text" class="pgd-rep-v1" value="${esc(v1)}" placeholder="${esc(p1)}" />
					<button type="button" class="button pgd-repeater-del" title="Xóa dòng">&times;</button>
				</div>`;
			}
			return `<div class="pgd-repeater-row">
				<input type="text" class="pgd-rep-v1" value="${esc(v1)}" placeholder="${esc(p1)}" style="flex:1.1;" />
				<input type="text" class="pgd-rep-v2" value="${esc(v2)}" placeholder="${esc(p2)}" style="flex:1.4;" />
				<button type="button" class="button pgd-repeater-del" title="Xóa dòng">&times;</button>
			</div>`;
		}

		function readRepeater($list, mode) {
			const out = [];
			$list.find('.pgd-repeater-row').each(function () {
				const v1 = ($(this).find('.pgd-rep-v1').val() || '').trim();
				const v2 = ($(this).find('.pgd-rep-v2').val() || '').trim();
				if (!v1) return;
				if (mode === 'single') out.push(v1);
				else out.push({ v1, v2 });
			});
			return out;
		}

		function setCustomEditor(html) {
			const val = html || '';
			$('#pgd_pl_custom_html').val(val);
			if (window.tinymce && tinymce.get('pgd_pl_custom_html')) {
				tinymce.get('pgd_pl_custom_html').setContent(val);
			}
		}

		function getCustomEditor() {
			if (window.tinymce && tinymce.get('pgd_pl_custom_html') && !tinymce.get('pgd_pl_custom_html').isHidden()) {
				return tinymce.get('pgd_pl_custom_html').getContent();
			}
			return $('#pgd_pl_custom_html').val() || '';
		}

		loadPlaces();

		$(document).on('click', '.pgd-rep-add', function () {
			const $btn = $(this);
			const $list = $($btn.data('target'));
			$list.append(buildRepeaterRow($btn.data('mode'), '', '', $btn.data('p1'), $btn.data('p2')));
		});
		$(document).on('click', '.pgd-repeater-del', function () {
			$(this).closest('.pgd-repeater-row').remove();
		});

		$('#pgd-pl-tabs').on('click', '.pgd-modal-tab', function () {
			switchPlaceTab($(this).data('tab'));
		});
		$('#pgd-pl-category').on('change', syncCategoryTabs);
		$('#pgd-pl-lng, #pgd-pl-lat').on('input', updateGmapLink);
		$('#pgd-pl-image').on('input', function () { renderPlaceHeroPreview($(this).val().trim()); });
		$('#pgd-pl-hero-preview').on('click', '#pgd-pl-hero-clear', function () {
			$('#pgd-pl-image').val('');
			renderPlaceHeroPreview('');
		});
		$('#pgd-pl-gallery-grid').on('click', '.pgd-pl-gal-del', function () {
			const idx = Number($(this).data('idx'));
			placeGallery.splice(idx, 1);
			renderPlaceGallery();
		});

		$('.pgd-place-cat').on('click', function (e) {
			e.preventDefault();
			$('.pgd-place-cat').removeClass('current');
			$(this).addClass('current');
			placeCat = $(this).data('cat');
			placesPageState.page = 1;
			loadPlaces();
		});
		$('#pgd-add-place-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-place-form')[0].reset();
			$('#pgd-pl-id').val('');
			$('#pgd-pl-modal-title').text('Thêm địa điểm mới');
			placeGallery = [];
			renderPlaceHeroPreview('');
			renderPlaceGallery();
			renderRepeater($('#pgd-pl-highlights-list'), [], 'single');
			renderRepeater($('#pgd-med-caps-list'), [], 'single');
			renderRepeater($('#pgd-med-services-list'), [], 'pair');
			renderRepeater($('#pgd-med-facilities-list'), [], 'pair');
			renderRepeater($('#pgd-sch-facilities-list'), [], 'pair');
			setCustomEditor('');
			if (placeCat !== 'all') $('#pgd-pl-category').val(placeCat);
			syncCategoryTabs();
			switchPlaceTab('general');
			updateGmapLink();
			$('#pgd-place-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-pl-close, #pgd-place-modal .pgd-modal-backdrop', () => $('#pgd-place-modal').fadeOut(120));
		$('#pgd-pl-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh đại diện địa điểm', library: { type: 'image' }, multiple: false });
			frame.on('select', () => {
				const url = frame.state().get('selection').first().toJSON().url;
				$('#pgd-pl-image').val(url);
				renderPlaceHeroPreview(url);
			});
			frame.open();
		});
		$('#pgd-pl-gallery-add').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh cho thư viện', library: { type: 'image' }, multiple: true });
			frame.on('select', () => {
				frame.state().get('selection').each((att) => {
					const u = att.toJSON().url;
					if (u && !placeGallery.includes(u)) placeGallery.push(u);
				});
				renderPlaceGallery();
			});
			frame.open();
		});
		$(document).on('click', '.pgd-pl-edit', function (e) {
			e.preventDefault();
			const p = placesCache.find((x) => x.id === Number($(this).data('id')));
			if (!p) return;
			const d = p.details || {};
			const md = d.medicalData || {};
			const sd = d.schoolData || {};

			$('#pgd-pl-id').val(p.id);
			$('#pgd-pl-modal-title').text(`Chỉnh sửa: ${p.title}`);
			$('#pgd-pl-title').val(p.title);
			$('#pgd-pl-category').val(p.category);
			$('#pgd-pl-featured').prop('checked', p.isFeatured);
			$('#pgd-pl-badge').val(p.badgeText || '');
			$('#pgd-pl-address').val(p.address || '');
			$('#pgd-pl-hamlet').val(p.hamletName || '');
			$('#pgd-pl-lng').val(p.lng);
			$('#pgd-pl-lat').val(p.lat);
			$('#pgd-pl-image').val(p.heroImage || '');
			$('#pgd-pl-hours').val(p.openHours || '');
			$('#pgd-pl-phone').val(p.phone || '');
			renderRepeater($('#pgd-pl-highlights-list'), p.highlights || [], 'single', 'VD: Không gian sạch sẽ, thoáng mát');

			placeGallery = Array.isArray(p.galleryImages) ? [...p.galleryImages] : [];
			renderPlaceHeroPreview(p.heroImage || '');
			renderPlaceGallery();
			setCustomEditor(p.description || d.customContent || '');

			// Medical tab
			$('#pgd-med-standard').val(md.standardBadge || '');
			$('#pgd-med-services-count').val(md.approvedServicesCount || '');
			$('#pgd-med-parent').val(md.parentUnit || '');
			$('#pgd-med-area').val(md.area || '');
			$('#pgd-med-staff').val(md.staffCount || '');
			$('#pgd-med-pic-name').val(md.personInCharge?.name || '');
			$('#pgd-med-pic-title').val(md.personInCharge?.title || '');
			$('#pgd-med-pic-phone').val(md.personInCharge?.phone || '');
			$('#pgd-med-summary').val(md.summaryText || '');
			renderRepeater($('#pgd-med-caps-list'), (md.capabilities || []).map((c) => typeof c === 'string' ? c : c.label).filter(Boolean), 'single', 'VD: Tư vấn sử dụng thuốc an toàn');
			renderRepeater($('#pgd-med-services-list'), d.medicalServices || [], 'pair', 'Tên dịch vụ', 'Mô tả ngắn');
			renderRepeater($('#pgd-med-facilities-list'), d.facilities || [], 'pair', 'Tên hạng mục', 'Quy mô / Mô tả');

			// School tab
			$('#pgd-sch-rank').val(sd.standardRank || '');
			$('#pgd-sch-type').val(sd.schoolTypeNote || '');
			$('#pgd-sch-classes').val(sd.totalClasses || '');
			$('#pgd-sch-students').val(sd.totalStudents || '');
			$('#pgd-sch-staff').val(sd.totalStaff || '');
			$('#pgd-sch-area').val(sd.totalArea || '');
			$('#pgd-sch-pic-name').val(sd.principal?.name || '');
			$('#pgd-sch-pic-title').val(sd.principal?.title || '');
			$('#pgd-sch-pic-phone').val(sd.principal?.phone || '');
			renderRepeater($('#pgd-sch-facilities-list'), d.facilities || [], 'pair', 'Tên hạng mục', 'Quy mô / Mô tả');

			syncCategoryTabs();
			switchPlaceTab('general');
			updateGmapLink();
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
			const cat = $('#pgd-pl-category').val();
			const $hmOpt = $('#pgd-pl-hamlet option:selected');
			const hamletName = $('#pgd-pl-hamlet').val() || '';
			const hamletSlug = $hmOpt.data('slug') || '';
			const highlights = readRepeater($('#pgd-pl-highlights-list'), 'single');
			const richDesc = getCustomEditor().trim();

			const details = {};
			if (cat === 'medical') {
				const caps = readRepeater($('#pgd-med-caps-list'), 'single').map((label) => ({
					label,
					bgClass: 'bg-[#087443]',
					textClass: 'text-white',
				}));
				details.medicalData = {
					standardBadge: $('#pgd-med-standard').val().trim(),
					insuranceBadge: '',
					summaryText: $('#pgd-med-summary').val().trim(),
					capabilities: caps,
					parentUnit: $('#pgd-med-parent').val().trim(),
					area: $('#pgd-med-area').val().trim(),
					staffCount: $('#pgd-med-staff').val().trim(),
					approvedServicesCount: $('#pgd-med-services-count').val().trim(),
					personInCharge: {
						name: $('#pgd-med-pic-name').val().trim(),
						title: $('#pgd-med-pic-title').val().trim(),
						phone: $('#pgd-med-pic-phone').val().trim(),
					},
				};
				details.medicalServices = readRepeater($('#pgd-med-services-list'), 'pair').map((x) => ({ name: x.v1, description: x.v2 }));
				details.facilities = readRepeater($('#pgd-med-facilities-list'), 'pair').map((x) => ({ name: x.v1, capacity: x.v2 }));
			} else if (cat === 'school') {
				details.schoolData = {
					standardRank: $('#pgd-sch-rank').val().trim(),
					schoolTypeNote: $('#pgd-sch-type').val().trim(),
					totalClasses: $('#pgd-sch-classes').val().trim(),
					totalStudents: $('#pgd-sch-students').val().trim(),
					totalStaff: $('#pgd-sch-staff').val().trim(),
					totalArea: $('#pgd-sch-area').val().trim(),
					branches: [],
					principal: {
						name: $('#pgd-sch-pic-name').val().trim(),
						title: $('#pgd-sch-pic-title').val().trim(),
						phone: $('#pgd-sch-pic-phone').val().trim(),
					},
				};
				details.facilities = readRepeater($('#pgd-sch-facilities-list'), 'pair').map((x) => ({ name: x.v1, capacity: x.v2 }));
			}

			api(id ? `/places/${id}` : '/places', id ? 'PUT' : 'POST', {
				title: $('#pgd-pl-title').val().trim(),
				category: cat,
				badgeText: $('#pgd-pl-badge').val().trim(),
				isFeatured: $('#pgd-pl-featured').is(':checked'),
				address: $('#pgd-pl-address').val().trim(),
				hamletId: hamletSlug,
				hamletName,
				lng: Number($('#pgd-pl-lng').val() || 106.793477),
				lat: Number($('#pgd-pl-lat').val() || 11.287678),
				heroImage: $('#pgd-pl-image').val().trim(),
				galleryImages: placeGallery,
				openHours: $('#pgd-pl-hours').val().trim(),
				phone: $('#pgd-pl-phone').val().trim(),
				description: richDesc,
				highlights,
				details,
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
					<td>
						<div style="display:flex;align-items:center;gap:6px;">
							<input type="hidden" class="pgd-layer-icon" value="${esc(l.iconUrl || '')}" />
							<span class="pgd-layer-icon-preview">${l.iconUrl ? `<img src="${esc(l.iconUrl)}" style="width:28px;height:28px;object-fit:contain;border-radius:4px;border:1px solid #dcdcde;background:#fff;" />` : '—'}</span>
							<button type="button" class="button button-small pgd-layer-icon-btn">Chọn</button>
							<button type="button" class="button button-small pgd-layer-icon-clear" style="${l.iconUrl ? '' : 'display:none;'}">Xóa</button>
						</div>
					</td>
					<td><label><input type="checkbox" class="pgd-layer-vis" ${l.isVisible ? 'checked' : ''} /> Bật</label></td>
				</tr>
			`).join('');
			$('#pgd-layers-tbody').html(rows).sortable({ handle: '.pgd-drag-handle', axis: 'y' });
			attachRowSearch('#pgd-layers-tbody');
		});
		$('#pgd-layers-tbody').on('click', '.pgd-layer-icon-btn', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) return showNotice('Trình chọn Media chưa sẵn sàng.', 'error');
			const $td = $(this).closest('td');
			const frame = wp.media({ title: 'Chọn icon lớp bản đồ', button: { text: 'Chọn icon này' }, multiple: false });
			frame.on('select', () => {
				const att = frame.state().get('selection').first().toJSON();
				if (att && att.url) {
					$td.find('.pgd-layer-icon').val(att.url);
					$td.find('.pgd-layer-icon-preview').html(`<img src="${esc(att.url)}" style="width:28px;height:28px;object-fit:contain;border-radius:4px;border:1px solid #dcdcde;background:#fff;" />`);
					$td.find('.pgd-layer-icon-clear').show();
				}
			});
			frame.open();
		});
		$('#pgd-layers-tbody').on('click', '.pgd-layer-icon-clear', function (e) {
			e.preventDefault();
			const $td = $(this).closest('td');
			$td.find('.pgd-layer-icon').val('');
			$td.find('.pgd-layer-icon-preview').text('—');
			$(this).hide();
		});
		$('#pgd-save-layers-btn').on('click', (e) => {
			e.preventDefault();
			const layers = $('#pgd-layers-tbody tr').map((_, tr) => ({
				key: $(tr).data('key'),
				label: $(tr).find('.pgd-layer-label').val().trim(),
				description: $(tr).find('.pgd-layer-desc').val().trim(),
				color: $(tr).find('.pgd-layer-color').val(),
				iconUrl: $(tr).find('.pgd-layer-icon').val().trim(),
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

	/* ── UC 8: Ban lãnh đạo xã ── */
	const GROUP_LABELS = {
		dang: 'Khối Đảng ủy',
		ubnd: 'Khối UBND',
		mttq: 'Khối MTTQ & Đoàn thể',
		su_nghiep: 'Đơn vị sự nghiệp',
		llvt: 'Lực lượng vũ trang',
		hdnd: 'Hội đồng nhân dân',
	};
	const SECTION_LABELS = {
		hero: 'Người đứng đầu khối',
		thuong_truc: 'Thường trực khối',
		co_quan_giup_viec: 'Cơ quan giúp việc Đảng ủy',
		llvt_van_phong: 'LLVT & Văn phòng HĐND-UBND',
		don_vi_truc_thuoc: 'Phòng CM & Đơn vị trực thuộc',
		pho_chu_tich: 'Ban Thường trực MTTQ & Đoàn thể',
	};
	let leaderGroupFilter = 'all';
	let leaderListCache = [];
	const leaderPageState = { page: 1, items: [], query: '' };

	function leaderImgUrl(url) {
		if (!url) return '';
		if (url.startsWith('/images/')) {
			return 'http://localhost:3000' + url;
		}
		return url;
	}

	function loadLeaders() {
		api(`/leaders?include_all=1&group=${encodeURIComponent(leaderGroupFilter)}`).done((res) => {
			leaderListCache = res.data || [];
			paginateTable('#pgd-leaders-tbody', leaderListCache, (l) => {
				const imgSrc = leaderImgUrl(l.avatar);
				const thumb = imgSrc ? `<img src="${esc(imgSrc)}" alt="" style="width:40px;height:50px;object-fit:cover;border-radius:3px;border:1px solid #ddd;" />` : '—';
				const statusHtml = l.isActive
					? '<span class="pgd-status-pill pgd-pill-green">Hiển thị</span>'
					: '<span class="pgd-status-pill pgd-pill-red">Đang ẩn</span>';
				return `
				<tr>
					<td style="text-align:center;"><strong>${l.sortOrder}</strong></td>
					<td>${thumb}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-edit-leader" data-dbid="${l.dbId}">${esc(l.name)}</a></strong>
						<div class="description">${esc(l.primaryRole)}${l.department ? ' • ' + esc(l.department) : ''}</div>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-edit-leader" data-dbid="${l.dbId}">Chỉnh sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-del-leader" data-dbid="${l.dbId}">Xóa</a></span>
						</div>
					</td>
					<td>
						<div><strong>${esc(GROUP_LABELS[l.group] || l.group)}</strong></div>
						<div class="description">${esc(SECTION_LABELS[l.displaySection] || l.displaySection || '')}</div>
					</td>
					<td>
						<div>${l.phone ? 'SĐT: ' + esc(l.phone) : '—'}</div>
						<div class="description">${esc(l.email || '')}</div>
					</td>
					<td>${statusHtml}</td>
				</tr>`;
			}, '<tr><td colspan="6">Chưa có cán bộ lãnh đạo nào.</td></tr>', leaderPageState, 15);
		});
	}

	function setLeaderAvatarPreview(url) {
		const imgSrc = leaderImgUrl(url);
		if (!imgSrc) {
			$('#pgd-ld-avatar-preview').html('');
			return;
		}
		$('#pgd-ld-avatar-preview').html(
			`<div style="position:relative;display:inline-block;margin-top:4px;">
				<img src="${esc(imgSrc)}" style="max-height:96px;border-radius:4px;border:1px solid #ddd;display:block;" />
				<button type="button" id="pgd-ld-remove-avatar" title="Gỡ ảnh hiện tại" aria-label="Gỡ ảnh hiện tại" style="position:absolute;top:-8px;right:-8px;width:22px;height:22px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;color:#dc2626;font-size:15px;font-weight:700;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 1px 4px rgba(0,0,0,0.18);">&times;</button>
			</div>`
		);
	}

	if ($('#pgd-leaders-tbody').length) {
		loadLeaders();

		$('#pgd-ld-avatar-preview').on('click', '#pgd-ld-remove-avatar', function (e) {
			e.preventDefault();
			$('#pgd-ld-avatar').val('');
			setLeaderAvatarPreview('');
		});

		$('#pgd-ld-avatar').on('input', function () {
			setLeaderAvatarPreview($(this).val().trim());
		});

		$('#pgd-leader-modal').on('click', '.pgd-modal-close, .pgd-modal-backdrop', function (e) {
			e.preventDefault();
			$('#pgd-leader-modal').fadeOut(150);
		});

		$('.pgd-leader-filter').on('click', function (e) {
			e.preventDefault();
			$('.pgd-leader-filter').removeClass('current');
			$(this).addClass('current');
			leaderGroupFilter = $(this).data('group');
			leaderPageState.page = 1;
			loadLeaders();
		});

		$('#pgd-add-leader-btn').on('click', function (e) {
			e.preventDefault();
			$('#pgd-leader-modal-title').text('Thêm cán bộ lãnh đạo');
			$('#pgd-leader-form')[0].reset();
			$('#pgd-ld-dbid').val('');
			$('#pgd-ld-active').prop('checked', true);
			setLeaderAvatarPreview('');
			$('#pgd-leader-modal').fadeIn(150);
		});

		$(document).on('click', '.pgd-edit-leader', function (e) {
			e.preventDefault();
			const dbId = Number($(this).data('dbid'));
			const l = leaderListCache.find((x) => Number(x.dbId) === dbId);
			if (!l) return;
			$('#pgd-leader-modal-title').text('Chỉnh sửa: ' + l.name);
			$('#pgd-ld-dbid').val(l.dbId);
			$('#pgd-ld-name').val(l.name || '');
			$('#pgd-ld-order').val(l.sortOrder ?? 0);
			$('#pgd-ld-primary-role').val(l.primaryRole || '');
			$('#pgd-ld-party-role').val(l.partyRole || '');
			$('#pgd-ld-group').val(l.group || 'ubnd');
			$('#pgd-ld-section').val(l.displaySection || 'don_vi_truc_thuoc');
			$('#pgd-ld-dept').val(l.department || '');
			$('#pgd-ld-phone').val(l.phone || '');
			$('#pgd-ld-email').val(l.email || '');
			$('#pgd-ld-room').val(l.room || '');
			$('#pgd-ld-avatar').val(l.avatar || '');
			setLeaderAvatarPreview(l.avatar || '');
			$('#pgd-ld-bio').val(l.bio || '');
			$('#pgd-ld-active').prop('checked', l.isActive !== false);
			$('#pgd-leader-modal').fadeIn(150);
		});

		$('#pgd-ld-upload-btn').on('click', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) return;
			const frame = wp.media({ title: 'Chọn ảnh chân dung cán bộ', multiple: false, library: { type: 'image' } });
			frame.on('select', function () {
				const att = frame.state().get('selection').first().toJSON();
				$('#pgd-ld-avatar').val(att.url);
				setLeaderAvatarPreview(att.url);
			});
			frame.open();
		});

		$('#pgd-leader-form').on('submit', function (e) {
			e.preventDefault();
			const dbId = $('#pgd-ld-dbid').val();
			const payload = {
				name: $('#pgd-ld-name').val().trim(),
				sortOrder: Number($('#pgd-ld-order').val() || 0),
				primaryRole: $('#pgd-ld-primary-role').val().trim(),
				partyRole: $('#pgd-ld-party-role').val().trim(),
				group: $('#pgd-ld-group').val(),
				displaySection: $('#pgd-ld-section').val(),
				department: $('#pgd-ld-dept').val().trim(),
				phone: $('#pgd-ld-phone').val().trim(),
				email: $('#pgd-ld-email').val().trim(),
				room: $('#pgd-ld-room').val().trim(),
				avatar: $('#pgd-ld-avatar').val().trim(),
				bio: $('#pgd-ld-bio').val().trim(),
				isActive: $('#pgd-ld-active').is(':checked'),
			};
			const req = dbId ? api(`/leaders/${dbId}`, 'PUT', payload) : api('/leaders', 'POST', payload);
			req.done(() => {
				$('#pgd-leader-modal').fadeOut(150);
				showNotice(dbId ? 'Đã cập nhật thông tin cán bộ.' : 'Đã thêm cán bộ lãnh đạo mới.');
				loadLeaders();
			}).fail((xhr) => {
				showNotice(xhr.responseJSON?.message || 'Không thể lưu thông tin.', 'error');
			});
		});

		$(document).on('click', '.pgd-del-leader', function (e) {
			e.preventDefault();
			if (!confirm('Xóa cán bộ lãnh đạo này khỏi danh sách?')) return;
			const dbId = $(this).data('dbid');
			api(`/leaders/${dbId}`, 'DELETE').done(() => {
				showNotice('Đã xóa cán bộ lãnh đạo.');
				loadLeaders();
			});
		});
	}
})(jQuery);
