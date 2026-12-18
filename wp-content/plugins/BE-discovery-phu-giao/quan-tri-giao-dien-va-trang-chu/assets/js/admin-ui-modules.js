(function ($) {
	'use strict';

	const { restBase, adminUrl = '', nonce } = window.pgdUiConfig || {};
	if (!restBase) return;

	function showNotice(msg, type = 'success') {
		const $n = $('#pgd-ui-notice');
		$n.removeClass('notice-success notice-error')
			.addClass(type === 'error' ? 'notice-error' : 'notice-success')
			.find('p')
			.text(msg);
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

	function attachRowSearch(tbodySel) {
		const $tbody = $(tbodySel);
		const $table = $tbody.closest('table');
		if (!$table.prev('.pgd-search-nav').length) {
			const $bar = $('<div class="tablenav top pgd-search-nav" style="margin:8px 0;"><p class="search-box" style="float:right;margin:0;"><input type="search" class="pgd-table-search" placeholder="Tìm kiếm trong bảng..." style="width:260px;" /></p><br class="clear"></div>');
			$table.before($bar);
			$bar.on('input search', '.pgd-table-search', function () {
				const q = normText($(this).val().trim());
				$tbody.find('tr').each(function () {
					$(this).toggle(!q || normText($(this).text()).includes(q));
				});
			});
		}
	}

	/* ── UC 3: Overview ── */
	function addIndicatorRow(label = '', value = '', $target = $('#pgd-ov-indicators')) {
		$target.append(`
			<div class="pgd-repeater-row pgd-ov-row">
				<input type="text" class="pgd-ov-ind-label" placeholder="Tên chỉ tiêu" value="${esc(label)}" />
				<input type="text" class="pgd-ov-ind-val" placeholder="Giá trị" value="${esc(value)}" />
				<button type="button" class="button button-small pgd-remove-row">&times;</button>
			</div>
		`);
	}

	function renderStatsBox(title, stats, boxClass, dataId = '') {
		const idAttr = dataId !== '' ? ` data-id="${dataId}"` : '';
		const $box = $(`
			<div class="${boxClass}"${idAttr} style="border:1px solid #c3c4c7; padding:10px 12px; margin-bottom:10px; background:#fff;">
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
					<strong>${esc(title)}</strong>
					<button type="button" class="button button-small pgd-stat-box-add">+ Thêm chỉ số</button>
				</div>
				<div class="pgd-repeater-list pgd-stat-box-rows"></div>
			</div>
		`);
		const $rows = $box.find('.pgd-stat-box-rows');
		(stats || []).forEach((s) => addIndicatorRow(s.label, s.value, $rows));
		return $box;
	}

	if ($('#pgd-overview-form').length) {
		api('/overview').done((res) => {
			const d = res.data || {};
			const ovName = (d.overviewBanner && d.overviewBanner.name) || 'XÃ PHÚ GIÁO';
			const ovStats = Array.isArray(d.overviewStats)
				? d.overviewStats
				: [
					{ label: 'Dân số', value: d.population || '' },
					{ label: 'Số hộ dân', value: d.households || '' },
					{ label: 'Số ấp / khu phố', value: d.hamletsCount || '' },
					{ label: 'Diện tích', value: d.area || '' },
					...(d.indicators || []),
				].filter((x) => x.label || x.value);

			const $mainContainer = $('#pgd-ov-main-stats').empty();
			$mainContainer.append(renderStatsBox(ovName, ovStats, 'pgd-ov-main-box'));

			const $destContainer = $('#pgd-ov-dest-stats').empty();
			const destList = d.destinationStats || [];
			if (!destList.length) {
				$destContainer.html('<p class="description">Chưa có banner điểm đến nào.</p>');
			} else {
				destList.forEach((dest) =>
					$destContainer.append(renderStatsBox(dest.name, dest.stats || [], 'pgd-dest-stat-box', dest.id))
				);
			}
		});
		$(document).on('click', '.pgd-stat-box-add', function () {
			const $rows = $(this).closest('.pgd-ov-main-box, .pgd-dest-stat-box').find('.pgd-stat-box-rows');
			addIndicatorRow('', '', $rows);
		});
		$(document).on('click', '.pgd-remove-row', function () {
			$(this).closest('.pgd-repeater-row').remove();
		});
		$('#pgd-overview-form').on('submit', function (e) {
			e.preventDefault();
			const overviewStats = $('.pgd-ov-main-box .pgd-ov-row').map((_, el) => ({
				label: $(el).find('.pgd-ov-ind-label').val().trim(),
				value: $(el).find('.pgd-ov-ind-val').val().trim(),
			})).get().filter((x) => x.label || x.value);

			const destinationStats = $('.pgd-dest-stat-box').map((_, box) => ({
				id: Number($(box).data('id')),
				stats: $(box).find('.pgd-ov-row').map((__, el) => ({
					label: $(el).find('.pgd-ov-ind-label').val().trim(),
					value: $(el).find('.pgd-ov-ind-val').val().trim(),
				})).get().filter((x) => x.label || x.value),
			})).get();

			api('/overview', 'POST', {
				overviewStats,
				destinationStats,
			})
				.done(() => showNotice('Đã lưu thông tin tổng quan & chỉ số các điểm đến.'))
				.fail(() => showNotice('Lỗi khi lưu thông tin tổng quan.', 'error'));
		});
	}

	/* ── UC 4: Home Sections ── */
	const HOME_SECTION_MANAGE_PATHS = {
		hero: 'admin.php?page=pgd-banners',
		news_ticker: 'edit.php?page=pgd-article-notices',
		map_hub: 'admin.php?page=pgd-map-hub',
		highlights: 'admin.php?page=pgd-highlights',
		digital_portals: 'admin.php?page=pgd-links',
		arcgis_map: 'admin.php?page=pgd-places',
		news_magazine: 'edit.php?pgd_content_type=article',
		events_poster: 'edit.php?pgd_content_type=event',
	};

	function getSectionManageUrl(key) {
		const rel = HOME_SECTION_MANAGE_PATHS[key];
		if (!rel) return '#';
		const base = adminUrl ? adminUrl.replace(/\/+$/, '') + '/' : '';
		return base + rel;
	}

	function renderHomeSectionRows(list) {
		const rows = (list || []).map((s, idx) => {
			const manageUrl = getSectionManageUrl(s.key);
			const hasLink = manageUrl !== '#';
			return `
			<tr data-key="${esc(s.key)}" data-label="${esc(s.label)}">
				<td style="text-align:center;"><span class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></span></td>
				<td style="text-align:center;">${idx + 1}</td>
				<td class="title column-title has-row-actions column-primary">
					<strong>${
						hasLink
							? `<a href="${esc(manageUrl)}" class="row-title">${esc(s.label)}</a>`
							: `<a href="#" class="row-title pgd-sec-edit" data-key="${esc(s.key)}">${esc(s.label)}</a>`
					}</strong>
					<div class="row-actions">
						${hasLink ? `<span class="view"><a href="${esc(manageUrl)}">Quản lý nội dung</a> | </span>` : ''}
						<span class="edit"><a href="#" class="pgd-sec-edit" data-key="${esc(s.key)}">Sửa tên</a></span>
					</div>
				</td>
				<td><code>${esc(s.key)}</code></td>
				<td><label><input type="checkbox" class="pgd-sec-vis" ${s.isVisible ? 'checked' : ''} /> Hiển thị</label></td>
			</tr>
		`;
		}).join('');
		$('#pgd-home-sections-tbody').html(rows).sortable({ handle: '.pgd-drag-handle', axis: 'y' });
		attachRowSearch('#pgd-home-sections-tbody');
	}

	function collectHomeSectionsPayload() {
		return $('#pgd-home-sections-tbody tr').map((_, tr) => ({
			key: $(tr).data('key'),
			label: $(tr).attr('data-label') || $(tr).data('label'),
			isVisible: $(tr).find('.pgd-sec-vis').is(':checked'),
		})).get();
	}

	if ($('#pgd-home-sections-tbody').length) {
		api('/home-sections').done((res) => {
			renderHomeSectionRows(res.data || []);
		});

		$(document).on('click', '.pgd-sec-edit', function (e) {
			e.preventDefault();
			const key = String($(this).data('key') || '');
			const $tr = $(`#pgd-home-sections-tbody tr[data-key="${key}"]`);
			if (!$tr.length) return;
			const label = $tr.attr('data-label') || '';
			const isVisible = $tr.find('.pgd-sec-vis').is(':checked');
			$('#pgd-sec-key').val(key);
			$('#pgd-sec-key-code').text(key);
			$('#pgd-sec-label').val(label);
			$('#pgd-sec-vis').prop('checked', isVisible);
			$('#pgd-section-modal').fadeIn(120);
		});

		$(document).on('click', '.pgd-sec-close, #pgd-section-modal .pgd-modal-backdrop', () => {
			$('#pgd-section-modal').fadeOut(120);
		});

		$('#pgd-section-form').on('submit', function (e) {
			e.preventDefault();
			const key = $('#pgd-sec-key').val();
			const newLabel = $('#pgd-sec-label').val().trim();
			const newVis = $('#pgd-sec-vis').is(':checked');
			if (!key || !newLabel) return;
			const $tr = $(`#pgd-home-sections-tbody tr[data-key="${key}"]`);
			if ($tr.length) {
				$tr.attr('data-label', newLabel).data('label', newLabel);
				$tr.find('.row-title').text(newLabel);
				$tr.find('.pgd-sec-vis').prop('checked', newVis);
			}
			api('/home-sections', 'POST', { sections: collectHomeSectionsPayload() })
				.done((res) => {
					$('#pgd-section-modal').fadeOut(120);
					renderHomeSectionRows(res.data || []);
					showNotice('Đã cập nhật tên và trạng thái khối trang chủ.');
				})
				.fail(() => showNotice('Không thể lưu khối trang chủ.', 'error'));
		});

		$('#pgd-save-sections-btn').on('click', function (e) {
			e.preventDefault();
			api('/home-sections', 'POST', { sections: collectHomeSectionsPayload() })
				.done((res) => {
					renderHomeSectionRows(res.data || []);
					showNotice('Đã lưu thứ tự và trạng thái khối trang chủ.');
				})
				.fail(() => showNotice('Không thể lưu khối trang chủ.', 'error'));
		});
	}

	/* ── UC 6: Links ── */
	let linksCache = [];
	function loadLinks() {
		api('/links?include_inactive=1').done((res) => {
			linksCache = res.data || [];
			const rows = linksCache.map((l, idx) => `
				<tr data-id="${l.id}">
					<td style="text-align:center;"><span class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></span></td>
					<td style="text-align:center;">${idx + 1}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-link-edit" data-id="${l.id}">${esc(l.title)}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="#" class="pgd-link-edit" data-id="${l.id}">Sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-link-del" data-id="${l.id}">Xóa</a></span>
						</div>
					</td>
					<td><a href="${esc(l.url)}" target="_blank">${esc(l.url)}</a></td>
					<td>${esc(l.group)}</td>
					<td><span class="pgd-status-pill ${l.isActive ? 'pgd-pill-green' : 'pgd-pill-gray'}">${l.isActive ? 'Hiển thị' : 'Đã ẩn'}</span></td>
				</tr>
			`).join('');
			$('#pgd-links-tbody').html(rows).sortable({
				handle: '.pgd-drag-handle',
				axis: 'y',
				update: () => {
					const ids = $('#pgd-links-tbody tr').map((_, tr) => Number($(tr).data('id'))).get();
					api('/links/reorder', 'POST', { ids }).done(() => { showNotice('Đã lưu thứ tự liên kết.'); loadLinks(); });
				},
			});
			attachRowSearch('#pgd-links-tbody');
		});
	}
	if ($('#pgd-links-tbody').length) {
		function syncUrlVisibility() {
			const hasSubs = $('#pgd-link-sublinks-list .pgd-sublink-row').length > 0;
			if (hasSubs) {
				$('#pgd-link-url-row').hide();
				$('#pgd-link-url').prop('required', false);
			} else {
				$('#pgd-link-url-row').show();
				$('#pgd-link-url').prop('required', true);
			}
		}
		function renderSublinkRow(sub = {}) {
			const icon = sub.icon || 'website';
			const $row = $(`
				<div class="pgd-sublink-row" style="display:grid;grid-template-columns:1fr 1.2fr 120px 32px;gap:8px;align-items:center;padding:8px 10px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;">
					<input type="text" class="pgd-sub-title" placeholder="Tên (VD: Facebook)" style="width:100%;height:32px;margin:0;" />
					<input type="text" class="pgd-sub-url" placeholder="https://..." style="width:100%;height:32px;margin:0;" />
					<select class="pgd-sub-icon" style="width:100%;height:32px;margin:0;">
						<option value="website">Website</option>
						<option value="facebook">Facebook</option>
						<option value="zalo">Zalo</option>
						<option value="youtube">YouTube</option>
						<option value="other">Khác</option>
					</select>
					<button type="button" class="button pgd-sub-del" style="height:32px;padding:0;display:flex;align-items:center;justify-content:center;" title="Xóa">&times;</button>
				</div>
			`);
			$row.find('.pgd-sub-title').val(sub.title || '');
			$row.find('.pgd-sub-url').val(sub.url || '');
			$row.find('.pgd-sub-icon').val(icon);
			return $row;
		}
		function renderSublinks(list) {
			const $wrap = $('#pgd-link-sublinks-list').empty();
			(Array.isArray(list) ? list : []).forEach((s) => $wrap.append(renderSublinkRow(s)));
			syncUrlVisibility();
		}
		$('#pgd-add-sublink').on('click', () => { $('#pgd-link-sublinks-list').append(renderSublinkRow()); syncUrlVisibility(); });
		$(document).on('click', '.pgd-sub-del', function () { $(this).closest('.pgd-sublink-row').remove(); syncUrlVisibility(); });

		loadLinks();
		$('#pgd-add-link-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-link-form')[0].reset();
			$('#pgd-link-id').val('');
			$('#pgd-link-form-title').text('Thêm Liên kết mới');
			$('#pgd-link-active').prop('checked', true);
			renderSublinks([]);
			$('#pgd-link-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-link-close, #pgd-link-modal .pgd-modal-backdrop', () => $('#pgd-link-modal').fadeOut(120));
		$(document).on('click', '.pgd-link-edit', function (e) {
			e.preventDefault();
			const l = linksCache.find((x) => x.id === Number($(this).data('id')));
			if (!l) return;
			$('#pgd-link-id').val(l.id);
			$('#pgd-link-form-title').text(`Chỉnh sửa Liên kết #${l.id}`);
			$('#pgd-link-title').val(l.title);
			$('#pgd-link-group').val(l.group);
			$('#pgd-link-url').val(l.url);
			$('#pgd-link-icon').val(l.icon || 'landmark');
			$('#pgd-link-desc').val(l.description || '');
			$('#pgd-link-active').prop('checked', l.isActive);
			renderSublinks(l.subLinks || []);
			$('#pgd-link-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-link-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa liên kết này?')) return;
			api(`/links/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa liên kết.'); loadLinks(); });
		});
		$('#pgd-link-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-link-id').val();
			const subLinks = [];
			$('#pgd-link-sublinks-list .pgd-sublink-row').each(function () {
				const st = $(this).find('.pgd-sub-title').val().trim();
				const su = $(this).find('.pgd-sub-url').val().trim();
				const si = $(this).find('.pgd-sub-icon').val();
				if (st && su) subLinks.push({ title: st, url: su, icon: si });
			});
			const payload = {
				title: $('#pgd-link-title').val().trim(),
				group: $('#pgd-link-group').val(),
				url: $('#pgd-link-url').val().trim(),
				icon: $('#pgd-link-icon').val(),
				description: $('#pgd-link-desc').val().trim(),
				isActive: $('#pgd-link-active').is(':checked'),
				subLinks,
			};
			api(id ? `/links/${id}` : '/links', id ? 'PUT' : 'POST', payload)
				.done(() => { $('#pgd-link-modal').fadeOut(120); showNotice('Đã lưu liên kết.'); loadLinks(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu liên kết.', 'error'));
		});
	}

	/* ── UC I.1.4: Highlights (Thông tin nổi bật) ── */
	let hlCache = [];
	let hlFilter = 'all';
	const HL_CAT_LABELS = {
		chi_tieu: 'Chỉ tiêu phát triển',
		thanh_tuu: 'Thành tựu nổi bật',
		hoat_dong: 'Hoạt động tiêu biểu',
	};
	function renderHighlightsTable() {
		const list = hlFilter === 'all' ? hlCache : hlCache.filter((item) => item.category === hlFilter);
		const rows = list.length ? list.map((h, idx) => {
			const cleanDesc = String(h.description || '').replace(/\s+/g, ' ').trim();
			const shortDesc = cleanDesc.length > 220 ? `${cleanDesc.slice(0, 220).trim()}...` : cleanDesc;
			return `
			<tr data-id="${h.id}">
				<td style="text-align:center;"><span class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></span></td>
				<td style="text-align:center;">${idx + 1}</td>
				<td>${esc(HL_CAT_LABELS[h.category] || h.category)}</td>
				<td class="title column-title has-row-actions column-primary">
					<strong><a href="#" class="row-title pgd-hl-edit" data-id="${h.id}">${esc(h.title)}</a></strong>
					${shortDesc ? `<div class="description" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;text-overflow:ellipsis;line-height:1.45;margin-top:4px;max-width:540px;color:#646970;">${esc(shortDesc)}</div>` : ''}
					<div class="row-actions">
						<span class="edit"><a href="#" class="pgd-hl-edit" data-id="${h.id}">Sửa</a> | </span>
						<span class="trash"><a href="#" class="submitdelete pgd-hl-del" data-id="${h.id}">Xóa</a></span>
					</div>
				</td>
				<td><strong>${esc(h.metricValue || '—')}</strong></td>
				<td>${h.imageUrl ? `<img src="${esc(h.imageUrl)}" class="pgd-thumb" alt="" style="max-width:48px;max-height:36px;object-fit:cover;border-radius:3px;" />` : '—'}</td>
				<td><span class="pgd-status-pill ${h.isActive ? 'pgd-pill-green' : 'pgd-pill-gray'}">${h.isActive ? 'Hiển thị' : 'Đã ẩn'}</span></td>
			</tr>
		`;
		}).join('') : '<tr><td colspan="7">Chưa có thông tin nổi bật nào.</td></tr>';
		$('#pgd-highlights-tbody').html(rows).sortable({
			handle: '.pgd-drag-handle',
			axis: 'y',
			update: () => {
				const ids = $('#pgd-highlights-tbody tr[data-id]').map((_, tr) => Number($(tr).data('id'))).get();
				if (ids.length) {
					api('/highlights/reorder', 'POST', { ids }).done(() => { showNotice('Đã lưu thứ tự hiển thị.'); loadHighlights(); });
				}
			},
		});
		attachRowSearch('#pgd-highlights-tbody');
	}
	function loadHighlights() {
		api('/highlights?include_inactive=1').done((res) => {
			hlCache = res.data || [];
			renderHighlightsTable();
		});
	}
	if ($('#pgd-highlights-tbody').length) {
		loadHighlights();
		$('#pgd-hl-filter-tabs').on('click', 'a', function (e) {
			e.preventDefault();
			$('#pgd-hl-filter-tabs a').removeClass('current');
			$(this).addClass('current');
			hlFilter = $(this).data('category') || 'all';
			renderHighlightsTable();
		});
		$('#pgd-add-hl-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-hl-form')[0].reset();
			$('#pgd-hl-id').val('');
			$('#pgd-hl-active').prop('checked', true);
			$('#pgd-hl-modal-title').text('Thêm thông tin nổi bật');
			$('#pgd-hl-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-hl-close, #pgd-hl-modal .pgd-modal-backdrop', () => $('#pgd-hl-modal').fadeOut(120));
		$('#pgd-hl-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh thông tin nổi bật', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-hl-image').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$(document).on('click', '.pgd-hl-edit', function (e) {
			e.preventDefault();
			const h = hlCache.find((x) => x.id === Number($(this).data('id')));
			if (!h) return;
			$('#pgd-hl-id').val(h.id);
			$('#pgd-hl-modal-title').text(`Chỉnh sửa #${h.id}`);
			$('#pgd-hl-category').val(h.category || 'chi_tieu');
			$('#pgd-hl-title').val(h.title || '');
			$('#pgd-hl-metric').val(h.metricValue || '');
			$('#pgd-hl-desc').val(h.description || '');
			$('#pgd-hl-image').val(h.imageUrl || '');
			$('#pgd-hl-link').val(h.linkUrl || '');
			$('#pgd-hl-active').prop('checked', Boolean(h.isActive));
			$('#pgd-hl-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-hl-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa mục thông tin nổi bật này?')) return;
			api(`/highlights/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa thông tin nổi bật.'); loadHighlights(); });
		});
		$('#pgd-hl-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-hl-id').val();
			const payload = {
				category: $('#pgd-hl-category').val(),
				title: $('#pgd-hl-title').val().trim(),
				metricValue: $('#pgd-hl-metric').val().trim(),
				description: $('#pgd-hl-desc').val().trim(),
				imageUrl: $('#pgd-hl-image').val().trim(),
				linkUrl: $('#pgd-hl-link').val().trim(),
				isActive: $('#pgd-hl-active').is(':checked'),
			};
			api(id ? `/highlights/${id}` : '/highlights', id ? 'PUT' : 'POST', payload)
				.done(() => { $('#pgd-hl-modal').fadeOut(120); showNotice('Đã lưu thông tin nổi bật.'); loadHighlights(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu thông tin nổi bật.', 'error'));
		});
	}

	/* ── Bản đồ số 360° (Map Hub: Ảnh nền, Phụ đề, Danh sách thẻ & link) ── */
	let mhLayerLabels = {};
	const MH_THEME_SWATCH = {
		teal: { label: 'Teal', color: '#0d9488' },
		emerald: { label: 'Emerald', color: '#047857' },
		red: { label: 'Đỏ', color: '#ef4444' },
		sky: { label: 'Sky', color: '#0284c7' },
		indigo: { label: 'Indigo', color: '#4f46e5' },
		rose: { label: 'Rose', color: '#e11d48' },
		amber: { label: 'Amber', color: '#d97706' },
		purple: { label: 'Tím', color: '#7c3aed' },
	};

	let mhState = { subtitle: '', backgroundImage: '', cards: [] };

	function updateMhBgPreview(url) {
		const val = String(url || '').trim();
		const $box = $('#pgd-mh-bg-preview');
		if (val && /^https?:\/\//i.test(val)) {
			$box.find('img').attr('src', val);
			$box.show();
		} else {
			$box.hide();
		}
	}

	const MH_HEX_MAP = {
		teal: '#0d9488',
		emerald: '#059669',
		red: '#ef4444',
		sky: '#0284c7',
		indigo: '#4f46e5',
		rose: '#e11d48',
		amber: '#d97706',
		purple: '#7c3aed',
	};

	function mhToHex(val) {
		const s = String(val || '').trim();
		if (/^#[0-9a-f]{3,6}$/i.test(s)) return s;
		return MH_HEX_MAP[s] || '#059669';
	}

	function renderMapHubTable() {
		const $tb = $('#pgd-mh-tbody').empty();
		const cards = mhState.cards || [];
		if (!cards.length) {
			$tb.append('<tr><td colspan="8">Chưa có thẻ nào. Bấm "+ Thêm thẻ mới" hoặc "Khôi phục mặc định 8 thẻ".</td></tr>');
			return;
		}
		cards.forEach((c, idx) => {
			const sideBadge = c.side === 'right'
				? '<span style="display:inline-block;padding:2px 8px;border-radius:4px;background:#eef2ff;color:#3730a3;font-weight:600;font-size:12px;">Cột phải</span>'
				: '<span style="display:inline-block;padding:2px 8px;border-radius:4px;background:#ecfdf5;color:#065f46;font-weight:600;font-size:12px;">Cột trái</span>';
			const sw = MH_THEME_SWATCH[c.colorTheme] || MH_THEME_SWATCH.emerald;
			const layerLbl = mhLayerLabels[c.mapCategory] || c.mapCategory || '';
			$tb.append(`
				<tr data-card-id="${esc(c.id)}">
					<td style="text-align:center;cursor:move;" class="pgd-drag-handle" title="Kéo để sắp xếp">☰</td>
					<td>${sideBadge}</td>
					<td>
						<div style="font-size:11px;font-weight:700;color:${sw.color};text-transform:uppercase;">${esc(c.badge)}</div>
						<div style="font-weight:600;color:#1d2327;margin-top:2px;">${esc(c.title)}</div>
					</td>
					<td><code>${esc(c.mapCategory)}</code><div style="font-size:11px;color:#646970;">${esc(layerLbl)}</div></td>
					<td><code style="word-break:break-all;">${esc(c.detailHref)}</code></td>
					<td>
						<span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;">
							<span style="width:12px;height:12px;border-radius:3px;background:${sw.color};display:inline-block;"></span>
							${esc(sw.label)}
						</span>
					</td>
					<td>
						<label style="cursor:pointer;">
							<input type="checkbox" class="pgd-mh-toggle" data-idx="${idx}" ${c.isActive ? 'checked' : ''} />
							${c.isActive ? 'Hiện' : 'Ẩn'}
						</label>
					</td>
					<td>
						<a href="#" class="pgd-mh-edit" data-idx="${idx}">Sửa</a> |
						<a href="#" class="pgd-mh-del" data-idx="${idx}" style="color:#b32d2e;">Xóa</a>
					</td>
				</tr>
			`);
		});
		if ($.fn.sortable) {
			$tb.sortable({ handle: '.pgd-drag-handle', axis: 'y' });
		}
	}

	function saveMapHubState(msg) {
		return api('/map-hub', 'PUT', mhState)
			.done((res) => {
				mhState = res.data || mhState;
				$('#pgd-mh-subtitle').val(mhState.subtitle || '');
				$('#pgd-mh-bg').val(mhState.backgroundImage || '');
				updateMhBgPreview(mhState.backgroundImage);
				renderMapHubTable();
				showNotice(msg || 'Đã lưu cấu hình Bản đồ số 360°.');
			})
			.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu cấu hình Bản đồ số 360°.', 'error'));
	}

	function loadMapHubLayers() {
		return api('/map-layers').done((res) => {
			const layers = Array.isArray(res?.data) ? res.data : [];
			const $sel = $('#pgd-mh-card-layer').empty();
			mhLayerLabels = {};
			if (!layers.length) {
				$sel.append('<option value="commune">Thôn / Ấp trực thuộc (commune)</option>');
				return;
			}
			layers.forEach((l) => {
				const key = String(l.key || '');
				const label = String(l.label || key);
				if (!key) return;
				mhLayerLabels[key] = label;
				$sel.append(`<option value="${esc(key)}">${esc(label)} (${esc(key)})</option>`);
			});
		});
	}

	function loadMapHub() {
		$.when(loadMapHubLayers(), api('/map-hub')).done((_lRes, mhRes) => {
			const res = Array.isArray(mhRes) ? mhRes[0] : mhRes;
			mhState = res?.data || { subtitle: '', backgroundImage: '', cards: [] };
			$('#pgd-mh-subtitle').val(mhState.subtitle || '');
			$('#pgd-mh-bg').val(mhState.backgroundImage || '');
			updateMhBgPreview(mhState.backgroundImage);
			renderMapHubTable();
		});
	}

	if ($('#pgd-mh-tbody').length) {
		loadMapHub();

		$('#pgd-mh-bg').on('input change', function () {
			updateMhBgPreview($(this).val());
		});

		$('#pgd-mh-bg-upload').on('click', function () {
			const frame = wp.media({ title: 'Chọn ảnh nền Bản đồ số 360°', library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				const url = frame.state().get('selection').first().toJSON().url;
				$('#pgd-mh-bg').val(url);
				updateMhBgPreview(url);
			});
			frame.open();
		});

		$('#pgd-mh-general-form').on('submit', function (e) {
			e.preventDefault();
			mhState.subtitle = $('#pgd-mh-subtitle').val().trim();
			mhState.backgroundImage = $('#pgd-mh-bg').val().trim();
			saveMapHubState('Đã lưu ảnh nền và phụ đề Bản đồ số 360°.');
		});

		$('#pgd-mh-add-btn').on('click', function (e) {
			e.preventDefault();
			$('#pgd-mh-card-form')[0].reset();
			$('#pgd-mh-card-index').val('-1');
			$('#pgd-mh-card-id').val('');
			$('#pgd-mh-card-side').val('left');
			$('#pgd-mh-card-layer').val('admin');
			$('#pgd-mh-card-icon').val('map');
			const hex = mhToHex(c.colorTheme);
			$('#pgd-mh-card-theme').val(hex);
			$('#pgd-mh-card-theme-hex').text(hex.toUpperCase());
			$('#pgd-mh-card-active').prop('checked', true);
			$('#pgd-mh-modal-title').text('Thêm thẻ Bản đồ số 360°');
			$('#pgd-mh-modal').fadeIn(120);
		});

		$(document).on('click', '.pgd-mh-close, #pgd-mh-modal .pgd-modal-backdrop', function () {
			$('#pgd-mh-modal').fadeOut(120);
		});

		$(document).on('click', '.pgd-mh-edit', function (e) {
			e.preventDefault();
			const idx = Number($(this).data('idx'));
			const c = (mhState.cards || [])[idx];
			if (!c) return;
			$('#pgd-mh-card-index').val(String(idx));
			$('#pgd-mh-card-id').val(c.id || '');
			$('#pgd-mh-card-badge').val(c.badge || '');
			$('#pgd-mh-card-title').val(c.title || '');
			$('#pgd-mh-card-side').val(c.side || 'left');
			$('#pgd-mh-card-layer').val(c.mapCategory || 'commune');
			$('#pgd-mh-card-icon').val(c.icon || 'map');
			const hex = mhToHex(c.colorTheme);
			$('#pgd-mh-card-theme').val(hex);
			$('#pgd-mh-card-theme-hex').text(hex.toUpperCase());
			$('#pgd-mh-card-href').val(c.detailHref || '/ban-do-so');
			$('#pgd-mh-card-active').prop('checked', Boolean(c.isActive));
			$('#pgd-mh-modal-title').text(`Chỉnh sửa thẻ: ${c.badge || c.title}`);
			$('#pgd-mh-modal').fadeIn(120);
		});

		$(document).on('change', '.pgd-mh-toggle', function () {
			const idx = Number($(this).data('idx'));
			if (!mhState.cards || !mhState.cards[idx]) return;
			mhState.cards[idx].isActive = $(this).is(':checked');
			saveMapHubState('Đã cập nhật trạng thái hiển thị thẻ.');
		});

		$(document).on('click', '.pgd-mh-del', function (e) {
			e.preventDefault();
			const idx = Number($(this).data('idx'));
			const c = (mhState.cards || [])[idx];
			if (!c) return;
			if (!confirm(`Xóa thẻ "${c.title || c.badge}" khỏi Bản đồ số 360°?`)) return;
			mhState.cards.splice(idx, 1);
			saveMapHubState('Đã xóa thẻ khỏi Bản đồ số 360°.');
		});

		$('#pgd-mh-card-form').on('submit', function (e) {
			e.preventDefault();
			const idx = Number($('#pgd-mh-card-index').val());
			const card = {
				id: $('#pgd-mh-card-id').val() || `card_${Date.now()}`,
				badge: $('#pgd-mh-card-badge').val().trim(),
				title: $('#pgd-mh-card-title').val().trim(),
				side: $('#pgd-mh-card-side').val() === 'right' ? 'right' : 'left',
				mapCategory: $('#pgd-mh-card-layer').val(),
				icon: $('#pgd-mh-card-icon').val(),
				colorTheme: $('#pgd-mh-card-theme').val(),
				detailHref: $('#pgd-mh-card-href').val().trim() || '/ban-do-so',
				isActive: $('#pgd-mh-card-active').is(':checked'),
			};
			if (!Array.isArray(mhState.cards)) mhState.cards = [];
			if (idx >= 0 && idx < mhState.cards.length) {
				mhState.cards[idx] = card;
			} else {
				mhState.cards.push(card);
			}
			$('#pgd-mh-modal').fadeOut(120);
			saveMapHubState(idx >= 0 ? 'Đã cập nhật thẻ danh mục.' : 'Đã thêm thẻ mới.');
		});

		$('#pgd-mh-card-theme').on('input change', function () {
			$('#pgd-mh-card-theme-hex').text(String($(this).val() || '#059669').toUpperCase());
		});

		$('#pgd-mh-save-order').on('click', function () {
			const byId = new Map((mhState.cards || []).map((c) => [String(c.id), c]));
			const reordered = [];
			$('#pgd-mh-tbody tr[data-card-id]').each(function () {
				const id = String($(this).data('card-id'));
				if (byId.has(id)) reordered.push(byId.get(id));
			});
			if (reordered.length) {
				const splitIdx = Math.ceil(reordered.length / 2);
				reordered.forEach((c, idx) => {
					c.sortOrder = idx + 1;
					c.side = idx < splitIdx ? 'left' : 'right';
				});
				mhState.cards = reordered;
				saveMapHubState('Đã lưu thứ tự sắp xếp thẻ.');
			}
		});

		$('#pgd-mh-reset-btn').on('click', function () {
			if (!confirm('Khôi phục lại ảnh nền, phụ đề và 8 thẻ mặc định ban đầu?')) return;
			api('/map-hub/reset', 'POST')
				.done((res) => {
					mhState = res.data || mhState;
					$('#pgd-mh-subtitle').val(mhState.subtitle || '');
					$('#pgd-mh-bg').val(mhState.backgroundImage || '');
					updateMhBgPreview(mhState.backgroundImage);
					renderMapHubTable();
					showNotice('Đã khôi phục mặc định 8 thẻ Bản đồ số 360°.');
				})
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi khôi phục mặc định.', 'error'));
		});
	}

	/* ── Quản lý Chân trang (Footer: Bảng danh sách + trang chi tiết) ── */
	let ftState = { blocks: [] };

	function renderFooterLinkRow(label = '', href = '') {
		return `
			<div class="pgd-ft-link-row" style="display:flex;gap:8px;align-items:center;">
				<input type="text" class="regular-text pgd-ft-link-label" style="flex:1;min-width:160px;" placeholder="Tên mục (VD: Về chúng tôi)" value="${esc(label)}" />
				<input type="text" class="regular-text pgd-ft-link-href" style="flex:1.2;min-width:180px;" placeholder="Đường dẫn (VD: /gioi-thieu/ve-chung-toi)" value="${esc(href)}" />
				<button type="button" class="button button-small pgd-ft-del-link" title="Xóa link">&times;</button>
			</div>
		`;
	}

	function renderFooterTable() {
		const $tb = $('#pgd-ft-tbody').empty();
		const blocks = ftState.blocks || [];
		if (!blocks.length) {
			$tb.append('<tr><td colspan="6">Chưa có khối nào. Bấm "+ Thêm khối cột mới" hoặc "Khôi phục mặc định".</td></tr>');
			return;
		}
		const baseAdmin = adminUrl ? adminUrl.replace(/\/+$/, '') + '/' : '';
		const sloganUrl = `${baseAdmin}admin.php?page=pgd-slogan`;

		blocks.forEach((b, idx) => {
			const bType = b.type || 'links';
			let typeLabel = 'Khối liên kết';
			let summary = `${(b.links || []).length} đường dẫn`;
			let detailHref = '#';
			let linkClass = 'row-title pgd-ft-open-detail';
			let editClass = 'pgd-ft-open-detail';

			if (bType === 'brand') {
				typeLabel = 'Slogan';
				summary = 'Logo, đoạn giới thiệu & MXH';
				detailHref = sloganUrl;
				linkClass = 'row-title';
				editClass = '';
			} else if (bType === 'admin_info') {
				typeLabel = 'Thông tin hành chính';
				summary = ftState.managingAgency || 'Cơ quan, địa chỉ, điện thoại';
			}

			$tb.append(`
				<tr data-block-id="${esc(b.id)}">
					<td style="text-align:center;cursor:move;" class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></td>
					<td style="text-align:center;">${idx + 1}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="${esc(detailHref)}" class="${linkClass}" data-idx="${idx}">${esc(b.title || '')}</a></strong>
						<div class="row-actions">
							<span class="edit"><a href="${esc(detailHref)}" class="${editClass}" data-idx="${idx}">Chỉnh sửa</a> | </span>
							<span class="trash"><a href="#" class="submitdelete pgd-ft-del-col" data-idx="${idx}">Xóa</a></span>
						</div>
					</td>
					<td>${esc(typeLabel)}</td>
					<td>${esc(summary)}</td>
					<td>
						<label style="cursor:pointer;">
							<input type="checkbox" class="pgd-ft-toggle" data-idx="${idx}" ${b.isVisible !== false ? 'checked' : ''} />
							${b.isVisible !== false ? 'Hiện' : 'Ẩn'}
						</label>
					</td>
				</tr>
			`);
		});

		if ($.fn.sortable) {
			$tb.sortable({ handle: '.pgd-drag-handle', axis: 'y' });
		}
	}

	function fillFooterState(d) {
		ftState = d || { blocks: [] };
		$('#pgd-ft-bg').val(ftState.backgroundImage || '');
		$('#pgd-ft-copyright').val(ftState.copyrightText || '');
		const bg = String(ftState.backgroundImage || '').trim();
		if (bg && /^https?:\/\//i.test(bg)) {
			$('#pgd-ft-bg-preview img').attr('src', bg);
			$('#pgd-ft-bg-preview').show();
		} else {
			$('#pgd-ft-bg-preview').hide();
		}
		renderFooterTable();
	}

	function openFooterDetail(idx) {
		const isNew = idx < 0;
		const b = isNew
			? { id: `links_${Date.now()}`, type: 'links', title: '', isVisible: true, links: [{ label: '', href: '/' }] }
			: (ftState.blocks || [])[idx];
		if (!b) return;

		$('#pgd-ft-detail-idx').val(String(idx));
		$('#pgd-ft-detail-heading').text(isNew ? 'Thêm khối cột mới' : `Chi tiết: ${b.title || 'Khối chân trang'}`);
		$('#pgd-ft-detail-title').val(b.title || '');
		$('#pgd-ft-detail-vis').prop('checked', b.isVisible !== false);

		if (b.type === 'admin_info') {
			$('#pgd-ft-detail-admin-fields').show();
			$('#pgd-ft-detail-links-fields').hide();
			$('#pgd-ft-agency').val(ftState.managingAgency || '');
			$('#pgd-ft-unit').val(ftState.responsibleUnit || '');
			$('#pgd-ft-address').val(ftState.address || '');
			$('#pgd-ft-phone').val(ftState.phone || '');
			$('#pgd-ft-website').val(ftState.website || '');
		} else {
			$('#pgd-ft-detail-admin-fields').hide();
			$('#pgd-ft-detail-links-fields').show();
			const $list = $('#pgd-ft-detail-links-list').empty();
			(b.links || []).forEach((l) => $list.append(renderFooterLinkRow(l.label, l.href)));
		}

		$('#pgd-ft-list-view').hide();
		$('#pgd-ft-detail-view').fadeIn(120);
	}

	function saveFooterPayload(payload, msg) {
		return api('/footer', 'PUT', payload)
			.done((res) => {
				fillFooterState(res?.data);
				showNotice(msg || 'Đã lưu cấu hình chân trang.');
			})
			.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu cấu hình chân trang.', 'error'));
	}

	if ($('#pgd-ft-tbody').length) {
		api('/footer').done((res) => fillFooterState(res?.data));

		$('#pgd-ft-bg').on('input change', function () {
			const val = String($(this).val() || '').trim();
			if (val && /^https?:\/\//i.test(val)) {
				$('#pgd-ft-bg-preview img').attr('src', val);
				$('#pgd-ft-bg-preview').show();
			} else {
				$('#pgd-ft-bg-preview').hide();
			}
		});

		$('#pgd-ft-bg-upload').on('click', function () {
			const frame = wp.media({ title: 'Chọn ảnh nền chân trang', library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				const url = frame.state().get('selection').first().toJSON().url;
				$('#pgd-ft-bg').val(url).trigger('change');
			});
			frame.open();
		});

		$('#pgd-footer-bg-form').on('submit', function (e) {
			e.preventDefault();
			saveFooterPayload(
				{
					backgroundImage: $('#pgd-ft-bg').val().trim(),
					copyrightText: $('#pgd-ft-copyright').val().trim(),
				},
				'Đã lưu ảnh nền & dòng bản quyền chân trang.',
			);
		});

		$('#pgd-ft-add-col').on('click', function (e) {
			e.preventDefault();
			openFooterDetail(-1);
		});

		$(document).on('click', '.pgd-ft-open-detail', function (e) {
			e.preventDefault();
			openFooterDetail(Number($(this).data('idx')));
		});

		$('#pgd-ft-back-list, #pgd-ft-detail-cancel').on('click', function (e) {
			e.preventDefault();
			$('#pgd-ft-detail-view').hide();
			$('#pgd-ft-list-view').fadeIn(120);
		});

		$('#pgd-ft-detail-add-link').on('click', function () {
			$('#pgd-ft-detail-links-list').append(renderFooterLinkRow('', '/'));
		});

		$(document).on('click', '.pgd-ft-del-link', function () {
			$(this).closest('.pgd-ft-link-row').remove();
		});

		$(document).on('change', '.pgd-ft-toggle', function () {
			const idx = Number($(this).data('idx'));
			if (!ftState.blocks || !ftState.blocks[idx]) return;
			ftState.blocks[idx].isVisible = $(this).is(':checked');
			saveFooterPayload({ blocks: ftState.blocks }, 'Đã cập nhật trạng thái hiển thị khối.');
		});

		$(document).on('click', '.pgd-ft-del-col', function (e) {
			e.preventDefault();
			const idx = Number($(this).data('idx'));
			const b = (ftState.blocks || [])[idx];
			if (!b || !confirm(`Xóa khối "${b.title}" khỏi chân trang?`)) return;
			ftState.blocks.splice(idx, 1);
			saveFooterPayload({ blocks: ftState.blocks }, 'Đã xóa khối khỏi chân trang.');
		});

		$('#pgd-ft-save-list').on('click', function () {
			const byId = new Map((ftState.blocks || []).map((b) => [String(b.id), b]));
			const reordered = [];
			$('#pgd-ft-tbody tr[data-block-id]').each(function () {
				const id = String($(this).data('block-id'));
				if (byId.has(id)) reordered.push(byId.get(id));
			});
			if (reordered.length) {
				saveFooterPayload({ blocks: reordered }, 'Đã lưu thứ tự các khối chân trang.');
			}
		});

		$('#pgd-ft-detail-form').on('submit', function (e) {
			e.preventDefault();
			const idx = Number($('#pgd-ft-detail-idx').val());
			const isNew = idx < 0;
			const existing = isNew
				? { id: `links_${Date.now()}`, type: 'links', links: [] }
				: ftState.blocks[idx];
			if (!existing) return;

			const updatedBlock = {
				id: existing.id,
				type: existing.type || 'links',
				title: $('#pgd-ft-detail-title').val().trim(),
				isVisible: $('#pgd-ft-detail-vis').is(':checked'),
				links:
					existing.type === 'admin_info'
						? []
						: $('#pgd-ft-detail-links-list .pgd-ft-link-row')
								.map((_, row) => ({
									label: $(row).find('.pgd-ft-link-label').val().trim(),
									href: $(row).find('.pgd-ft-link-href').val().trim() || '/',
								}))
								.get()
								.filter((l) => l.label),
			};

			if (!Array.isArray(ftState.blocks)) ftState.blocks = [];
			if (isNew) {
				ftState.blocks.push(updatedBlock);
			} else {
				ftState.blocks[idx] = updatedBlock;
			}

			const payload = { blocks: ftState.blocks };
			if (existing.type === 'admin_info') {
				payload.adminHeading = updatedBlock.title;
				payload.managingAgency = $('#pgd-ft-agency').val().trim();
				payload.responsibleUnit = $('#pgd-ft-unit').val().trim();
				payload.address = $('#pgd-ft-address').val().trim();
				payload.phone = $('#pgd-ft-phone').val().trim();
				payload.website = $('#pgd-ft-website').val().trim();
			}

			saveFooterPayload(payload, isNew ? 'Đã thêm khối mới.' : 'Đã lưu chi tiết khối chân trang.').done(() => {
				$('#pgd-ft-detail-view').hide();
				$('#pgd-ft-list-view').fadeIn(120);
			});
		});

		$('#pgd-ft-reset').on('click', function () {
			if (!confirm('Khôi phục cấu hình chân trang về mặc định?')) return;
			api('/footer/reset', 'POST')
				.done((res) => {
					fillFooterState(res?.data);
					showNotice('Đã khôi phục cấu hình chân trang mặc định.');
				})
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi khôi phục mặc định.', 'error'));
		});
	}
})(jQuery);
