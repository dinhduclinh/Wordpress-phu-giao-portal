(function ($) {
	'use strict';

	const { restUrl, nonce } = window.pgdBannerConfig || {};
	let bannersCache = [];
	let currentFilter = 'all';

	const STATUS_LABELS = {
		active: 'Đang hiển thị',
		scheduled: 'Chờ lịch',
		expired: 'Hết hạn',
		inactive: 'Đã tắt',
	};

	const POSITION_LABELS = {
		hero_home: 'Hero Trang chủ',
		market: 'Banner Sản phẩm',
	};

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

	function showNotice(message, type = 'success') {
		const $notice = $('#pgd-notice');
		$notice
			.removeClass('notice-success notice-error')
			.addClass(type === 'error' ? 'notice-error' : 'notice-success')
			.find('p')
			.text(message);
		$notice.fadeIn(150);
		setTimeout(() => $notice.fadeOut(300), 3500);
	}

	function apiRequest(path, method = 'GET', data = null) {
		return $.ajax({
			url: restUrl + path,
			method,
			contentType: 'application/json',
			data: data ? JSON.stringify(data) : undefined,
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', nonce);
			},
		});
	}

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function toInputDatetime(mysqlDatetime) {
		if (!mysqlDatetime) return '';
		return mysqlDatetime.replace(' ', 'T').slice(0, 16);
	}

	function formatDisplayRange(startAt, endAt) {
		if (!startAt && !endAt) return 'Luôn hiển thị';
		const s = startAt ? startAt.slice(0, 16) : 'Ngay lập tức';
		const e = endAt ? endAt.slice(0, 16) : 'Vô thời hạn';
		return `${s} → ${e}`;
	}

	function loadBanners() {
		const query = `?include_inactive=1&position=${encodeURIComponent(currentFilter)}`;
		apiRequest(query, 'GET')
			.done((res) => {
				bannersCache = res.data || [];
				renderTable(bannersCache);
			})
			.fail((xhr) => {
				const msg = xhr.responseJSON?.message || 'Lỗi tải danh sách banner.';
				showNotice(msg, 'error');
			});
	}

	function renderTable(items) {
		const $tbody = $('#pgd-banner-tbody');
		if (!items.length) {
			$tbody.html('<tr><td colspan="7" class="pgd-loading-cell">Chưa có banner nào. Nhấn "Thêm Banner mới" để tạo.</td></tr>');
			return;
		}

		const rowsHtml = items
			.map((item, idx) => {
				const thumbHtml = item.image
					? `<img src="${escapeHtml(item.image)}" class="pgd-thumb" alt="" />`
					: '<div class="pgd-thumb"></div>';
				const mediaBadge = item.mediaType === 'video' ? 'Video' : 'Ảnh';
				const statusText = STATUS_LABELS[item.scheduleStatus] || 'Đã tắt';
				const statusCls = item.scheduleStatus === 'active'
					? 'pgd-pill-green'
					: (item.scheduleStatus === 'scheduled' ? 'pgd-pill-blue' : 'pgd-pill-gray');
				const posLabel = POSITION_LABELS[item.position] || item.position;
				const toggleLabel = item.isActive ? 'Tắt' : 'Bật';

				return `
					<tr data-id="${item.id}">
						<td style="text-align:center;">
							<span class="pgd-drag-handle" title="Kéo để sắp xếp">
								<span class="dashicons dashicons-menu"></span>
							</span>
						</td>
						<td style="text-align:center;">${idx + 1}</td>
						<td>
							${thumbHtml}
							<span class="description">${mediaBadge}</span>
						</td>
						<td class="title column-title has-row-actions column-primary">
							<strong><a href="#" class="row-title pgd-edit-btn" data-id="${item.id}">${escapeHtml(item.name)}</a></strong>
							${item.timelineLabel ? `<div class="description">Timeline: ${escapeHtml(item.timelineLabel)}</div>` : ''}
							<div class="row-actions">
								<span class="edit"><a href="#" class="pgd-edit-btn" data-id="${item.id}">Sửa</a> | </span>
								<span class="inline"><a href="#" class="pgd-toggle-btn" data-id="${item.id}" data-active="${item.isActive ? 1 : 0}">${toggleLabel}</a> | </span>
								<span class="trash"><a href="#" class="submitdelete pgd-delete-btn" data-id="${item.id}">Xóa</a></span>
							</div>
						</td>
						<td>${escapeHtml(posLabel)}</td>
						<td>${escapeHtml(formatDisplayRange(item.startAt, item.endAt))}</td>
						<td><span class="pgd-status-pill ${statusCls}">${statusText}</span></td>
					</tr>
				`;
			})
			.join('');

		$tbody.html(rowsHtml);
		initSortable();
		attachRowSearch('#pgd-banner-tbody');
	}

	function initSortable() {
		const $tbody = $('#pgd-banner-tbody');
		if ($tbody.hasClass('ui-sortable')) {
			$tbody.sortable('destroy');
		}
		$tbody.sortable({
			handle: '.pgd-drag-handle',
			axis: 'y',
			update: function () {
				const ids = $tbody
					.find('tr[data-id]')
					.map((_, el) => Number($(el).data('id')))
					.get();

				apiRequest('/reorder', 'POST', { ids })
					.done(() => {
						showNotice('Đã lưu thứ tự banner.');
						loadBanners();
					})
					.fail(() => showNotice('Không thể lưu thứ tự banner.', 'error'));
			},
		});
	}

	function addHighlightRow(text = '') {
		$('#pgd-highlights-list').append(`
			<div class="pgd-repeater-row pgd-highlight-row">
				<input type="text" class="pgd-highlight-text" placeholder="Điểm nhấn..." value="${escapeHtml(text)}" />
				<button type="button" class="button button-small pgd-remove-row">&times;</button>
			</div>
		`);
	}

	function toggleMediaFields() {
		const isVideo = $('#pgd-field-media-type').val() === 'video';
		$('#pgd-video-row').toggle(isVideo);
	}

	function openModal(item = null) {
		$('#pgd-banner-form')[0].reset();
		$('#pgd-highlights-list').empty();

		if (item) {
			$('#pgd-modal-title').text(`Chỉnh sửa Banner #${item.id}`);
			$('#pgd-field-id').val(item.id);
			$('#pgd-field-position').val(item.position || 'hero_home');
			$('#pgd-field-type').val(item.type || 'overview');
			$('#pgd-field-active').prop('checked', Boolean(item.isActive));
			$('#pgd-field-name').val(item.name || '');
			$('#pgd-field-timeline-label').val(item.timelineLabel || '');
			$('#pgd-field-sub-name').val(item.subName || '');
			$('#pgd-field-badge-text').val(item.badgeText || '');
			$('#pgd-field-slogan').val(item.slogan || '');
			$('#pgd-field-description').val(item.description || '');
			$('#pgd-field-media-type').val(item.mediaType || 'image');
			$('#pgd-field-image').val(item.image || '');
			$('#pgd-field-video').val(item.videoUrl || '');
			$('#pgd-field-start-at').val(toInputDatetime(item.startAt));
			$('#pgd-field-end-at').val(toInputDatetime(item.endAt));
			$('#pgd-field-cta-text').val(item.ctaText || '');
			$('#pgd-field-cta-link').val(item.ctaLink || '');

			(item.highlights || []).forEach((h) => addHighlightRow(h));
		} else {
			$('#pgd-modal-title').text('Thêm Banner mới');
			$('#pgd-field-id').val('');
			$('#pgd-field-active').prop('checked', true);
		}

		toggleMediaFields();
		$('#pgd-banner-modal').fadeIn(120);
	}

	function closeModal() {
		$('#pgd-banner-modal').fadeOut(120);
	}

	$(document).ready(function () {
		loadBanners();

		$('.pgd-filter-btn').on('click', function (e) {
			e.preventDefault();
			$('.pgd-filter-btn').removeClass('current');
			$(this).addClass('current');
			currentFilter = $(this).data('position');
			loadBanners();
		});

		$('#pgd-add-banner-btn').on('click', (e) => {
			e.preventDefault();
			openModal(null);
		});
		$('.pgd-modal-close, .pgd-modal-cancel, .pgd-modal-backdrop').on('click', closeModal);
		$('#pgd-field-media-type').on('change', toggleMediaFields);
		$('#pgd-add-highlight').on('click', () => addHighlightRow());

		$(document).on('click', '.pgd-remove-row', function () {
			$(this).closest('.pgd-repeater-row').remove();
		});

		$(document).on('click', '.pgd-upload-btn', function () {
			const targetId = $(this).data('target');
			const mediaType = $(this).data('type');
			const frame = wp.media({
				title: mediaType === 'video' ? 'Chọn Video Banner' : 'Chọn Ảnh Banner',
				library: { type: mediaType },
				multiple: false,
			});
			frame.on('select', function () {
				const attachment = frame.state().get('selection').first().toJSON();
				$('#' + targetId).val(attachment.url);
			});
			frame.open();
		});

		$(document).on('click', '.pgd-edit-btn', function (e) {
			e.preventDefault();
			const id = Number($(this).data('id'));
			const item = bannersCache.find((b) => b.id === id);
			if (item) openModal(item);
		});

		$(document).on('click', '.pgd-toggle-btn', function (e) {
			e.preventDefault();
			const id = Number($(this).data('id'));
			const currentActive = Number($(this).data('active')) === 1;
			apiRequest(`/${id}/toggle`, 'PATCH', { isActive: !currentActive })
				.done(() => {
					showNotice('Đã cập nhật trạng thái banner.');
					loadBanners();
				})
				.fail(() => showNotice('Không thể cập nhật trạng thái.', 'error'));
		});

		$(document).on('click', '.pgd-delete-btn', function (e) {
			e.preventDefault();
			const id = Number($(this).data('id'));
			if (!window.confirm('Bạn có chắc muốn xóa banner này?')) return;

			apiRequest(`/${id}`, 'DELETE')
				.done(() => {
					showNotice('Đã xóa banner.');
					loadBanners();
				})
				.fail(() => showNotice('Không thể xóa banner.', 'error'));
		});

		$('#pgd-banner-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-field-id').val();

			const highlights = $('.pgd-highlight-row')
				.map((_, el) => $(el).find('.pgd-highlight-text').val().trim())
				.get()
				.filter(Boolean);

			const payload = {
				position: $('#pgd-field-position').val(),
				type: $('#pgd-field-type').val(),
				isActive: $('#pgd-field-active').is(':checked'),
				name: $('#pgd-field-name').val().trim(),
				timelineLabel: $('#pgd-field-timeline-label').val().trim(),
				subName: $('#pgd-field-sub-name').val().trim(),
				badgeText: $('#pgd-field-badge-text').val().trim(),
				slogan: $('#pgd-field-slogan').val().trim(),
				description: $('#pgd-field-description').val().trim(),
				mediaType: $('#pgd-field-media-type').val(),
				image: $('#pgd-field-image').val().trim(),
				videoUrl: $('#pgd-field-video').val().trim(),
				startAt: $('#pgd-field-start-at').val() || null,
				endAt: $('#pgd-field-end-at').val() || null,
				ctaText: $('#pgd-field-cta-text').val().trim(),
				ctaLink: $('#pgd-field-cta-link').val().trim(),
				highlights,
			};

			const method = id ? 'PUT' : 'POST';
			const path = id ? `/${id}` : '';

			apiRequest(path, method, payload)
				.done(() => {
					closeModal();
					showNotice(id ? 'Đã cập nhật banner.' : 'Đã thêm banner mới.');
					loadBanners();
				})
				.fail((xhr) => {
					const msg = xhr.responseJSON?.message || 'Lỗi khi lưu banner.';
					showNotice(msg, 'error');
				});
		});
	});
})(jQuery);
