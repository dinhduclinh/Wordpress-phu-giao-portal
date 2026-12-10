(function ($) {
	'use strict';

	const { restBase, nonce } = window.pgdUiConfig || {};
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

	function renderDestStatsBlock(dest) {
		const $box = $(`
			<div class="pgd-dest-stat-box" data-id="${dest.id}" style="border:1px solid #c3c4c7; padding:10px 12px; margin-bottom:10px; background:#fff;">
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
					<strong>${esc(dest.name)}</strong>
					<button type="button" class="button button-small pgd-dest-add-stat">+ Thêm chỉ số</button>
				</div>
				<div class="pgd-repeater-list pgd-dest-rows"></div>
			</div>
		`);
		const $rows = $box.find('.pgd-dest-rows');
		(dest.stats || []).forEach((s) => addIndicatorRow(s.label, s.value, $rows));
		return $box;
	}

	if ($('#pgd-overview-form').length) {
		api('/overview').done((res) => {
			const d = res.data || {};
			$('#pgd-ov-population').val(d.population || '');
			$('#pgd-ov-households').val(d.households || '');
			$('#pgd-ov-hamlets').val(d.hamletsCount || '');
			$('#pgd-ov-area').val(d.area || '');
			$('#pgd-ov-indicators').empty();
			(d.indicators || []).forEach((i) => addIndicatorRow(i.label, i.value));

			const $destContainer = $('#pgd-ov-dest-stats').empty();
			const destList = d.destinationStats || [];
			if (!destList.length) {
				$destContainer.html('<p class="description">Chưa có banner điểm đến nào.</p>');
			} else {
				destList.forEach((dest) => $destContainer.append(renderDestStatsBlock(dest)));
			}
		});
		$('#pgd-ov-add-ind').on('click', () => addIndicatorRow());
		$(document).on('click', '.pgd-dest-add-stat', function () {
			const $rows = $(this).closest('.pgd-dest-stat-box').find('.pgd-dest-rows');
			addIndicatorRow('', '', $rows);
		});
		$(document).on('click', '.pgd-remove-row', function () {
			$(this).closest('.pgd-repeater-row').remove();
		});
		$('#pgd-overview-form').on('submit', function (e) {
			e.preventDefault();
			const indicators = $('#pgd-ov-indicators .pgd-ov-row').map((_, el) => ({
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
				population: $('#pgd-ov-population').val().trim(),
				households: $('#pgd-ov-households').val().trim(),
				hamletsCount: $('#pgd-ov-hamlets').val().trim(),
				area: $('#pgd-ov-area').val().trim(),
				indicators,
				destinationStats,
			})
				.done(() => showNotice('Đã lưu thông tin tổng quan & chỉ số các điểm đến.'))
				.fail(() => showNotice('Lỗi khi lưu thông tin tổng quan.', 'error'));
		});
	}

	/* ── UC 4: Home Sections ── */
	function renderHomeSectionRows(list) {
		const rows = (list || []).map((s, idx) => `
			<tr data-key="${esc(s.key)}" data-label="${esc(s.label)}">
				<td style="text-align:center;"><span class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></span></td>
				<td style="text-align:center;">${idx + 1}</td>
				<td class="title column-title has-row-actions column-primary">
					<strong><a href="#" class="row-title pgd-sec-edit" data-key="${esc(s.key)}">${esc(s.label)}</a></strong>
					<div class="row-actions">
						<span class="edit"><a href="#" class="pgd-sec-edit" data-key="${esc(s.key)}">Sửa</a></span>
					</div>
				</td>
				<td><code>${esc(s.key)}</code></td>
				<td><label><input type="checkbox" class="pgd-sec-vis" ${s.isVisible ? 'checked' : ''} /> Hiển thị</label></td>
			</tr>
		`).join('');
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
		const rows = list.length ? list.map((h, idx) => `
			<tr data-id="${h.id}">
				<td style="text-align:center;"><span class="pgd-drag-handle" title="Kéo để sắp xếp"><span class="dashicons dashicons-menu"></span></span></td>
				<td style="text-align:center;">${idx + 1}</td>
				<td>${esc(HL_CAT_LABELS[h.category] || h.category)}</td>
				<td class="title column-title has-row-actions column-primary">
					<strong><a href="#" class="row-title pgd-hl-edit" data-id="${h.id}">${esc(h.title)}</a></strong>
					${h.description ? `<div class="description">${esc(h.description)}</div>` : ''}
					<div class="row-actions">
						<span class="edit"><a href="#" class="pgd-hl-edit" data-id="${h.id}">Sửa</a> | </span>
						<span class="trash"><a href="#" class="submitdelete pgd-hl-del" data-id="${h.id}">Xóa</a></span>
					</div>
				</td>
				<td><strong>${esc(h.metricValue || '—')}</strong></td>
				<td>${h.imageUrl ? `<img src="${esc(h.imageUrl)}" class="pgd-thumb" alt="" style="max-width:48px;max-height:36px;object-fit:cover;border-radius:3px;" />` : '—'}</td>
				<td><span class="pgd-status-pill ${h.isActive ? 'pgd-pill-green' : 'pgd-pill-gray'}">${h.isActive ? 'Hiển thị' : 'Đã ẩn'}</span></td>
			</tr>
		`).join('') : '<tr><td colspan="7">Chưa có thông tin nổi bật nào.</td></tr>';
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
})(jQuery);
