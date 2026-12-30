(function ($) {
	'use strict';

	const { restBase, nonce } = window.pgdCrawlConfig || {};
	if (!restBase) return;

	function showNotice(msg, type = 'success') {
		const $n = $('#pgd-crawl-notice');
		const noticeClass = type === 'error' ? 'notice-error' : (type === 'warning' ? 'notice-warning' : 'notice-success');
		$n.removeClass('notice-success notice-error notice-warning').addClass(noticeClass).find('p').text(msg);
		$n.fadeIn(150);
		setTimeout(() => $n.fadeOut(300), 3500);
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

	function crawlTypeLabel(t) {
		if (t === 'facebook_apify') return 'Facebook (Apify)';
		if (t === 'html') return 'Website HTML';
		return 'RSS Feed';
	}

	const PRESET_SOURCES = {
		preset_fb_phugiao: {
			name: 'Thông tin xã Phú Giáo',
			url: 'https://www.facebook.com/profile.php?id=61577838634603',
			match: '61577838634603',
		},
		preset_edu_phugiao: {
			name: 'Cổng TTĐT Xã Phú Giáo',
			url: 'https://xaphugiao.hcm.edu.vn/',
			match: 'xaphugiao.hcm.edu.vn',
		},
	};

	function getRealSourceType() {
		return $('#pgd-cr-type option:selected').data('real-type') || $('#pgd-cr-type').val();
	}

	function toggleCrawlFields() {
		const t = getRealSourceType();
		$('.pgd-cr-apify-row').toggle(t === 'facebook_apify');
		$('.pgd-cr-selector-row').toggle(t !== 'facebook_apify');
	}

	function applyPresetIfSelected() {
		if ($('#pgd-cr-id').val()) return;
		const val = $('#pgd-cr-type').val();
		const preset = PRESET_SOURCES[val];
		if (preset) {
			$('#pgd-cr-name').val(preset.name);
			$('#pgd-cr-url').val(preset.url);
		} else {
			const curUrl = $('#pgd-cr-url').val().trim();
			if (Object.values(PRESET_SOURCES).some((p) => p.url === curUrl)) {
				$('#pgd-cr-name').val('');
				$('#pgd-cr-url').val('');
			}
		}
	}

	function syncPresetOptions(isEdit) {
		Object.entries(PRESET_SOURCES).forEach(([key, preset]) => {
			const exists = (crawlSourcesCache || []).some((s) => (s.sourceUrl || '').includes(preset.match));
			const $opt = $(`#pgd-cr-type option[value="${key}"]`);
			if (isEdit || exists) {
				$opt.hide().prop('disabled', true);
			} else {
				$opt.show().prop('disabled', false);
			}
		});
		if (!isEdit) {
			const $firstAvail = $('#pgd-cr-type option:not(:disabled)').first();
			if ($firstAvail.length) {
				$('#pgd-cr-type').val($firstAvail.val());
			}
		}
	}

	const WEEKDAY_LABELS = {
		1: 'Thứ 2',
		2: 'Thứ 3',
		3: 'Thứ 4',
		4: 'Thứ 5',
		5: 'Thứ 6',
		6: 'Thứ 7',
		7: 'Chủ nhật',
	};

	function updateSchedulePreview() {
		const m = $('#pgd-cr-sched-mode').val();
		const val = Math.max(1, Number($('#pgd-cr-sched-val').val()) || 1);
		const u = $('#pgd-cr-sched-unit').val();
		const time = $('#pgd-cr-sched-time').val() || '08:00';
		const wd = Number($('#pgd-cr-sched-wd').val()) || 1;
		const wdLabel = WEEKDAY_LABELS[wd] || 'Thứ 2';
		let text = '';
		if (m === 'manual') {
			text = 'Chỉ chạy khi bấm "Chạy ngay".';
		} else if (m === 'daily') {
			text = `Tự động chạy hằng ngày lúc ${time}.`;
		} else if (m === 'weekly') {
			text = `Tự động chạy vào ${wdLabel} hằng tuần lúc ${time}.`;
		} else if (u === 'days') {
			text = `Tự động chạy mỗi ${val} ngày lúc ${time}.`;
		} else if (u === 'weeks') {
			text = `Tự động chạy mỗi ${val} tuần vào ${wdLabel} lúc ${time}.`;
		} else if (u === 'minutes') {
			text = `Tự động chạy lặp lại mỗi ${val} phút.`;
		} else {
			text = `Tự động chạy lặp lại mỗi ${val} giờ.`;
		}
		$('#pgd-cr-sched-preview').text(text);
	}

	function toggleScheduleFields() {
		const m = $('#pgd-cr-sched-mode').val();
		const u = $('#pgd-cr-sched-unit').val();
		$('.pgd-sched-every').toggle(m === 'every');
		$('.pgd-sched-weekly').toggle(m === 'weekly' || (m === 'every' && u === 'weeks'));
		$('.pgd-sched-time').toggle(
			m === 'daily' || m === 'weekly' || (m === 'every' && (u === 'days' || u === 'weeks'))
		);
		updateSchedulePreview();
	}

	let crawlSourcesCache = [];
	let crawlLogsCache = [];
	const logsPageState = { page: 1, perPage: 10 };

	function renderLogsTable() {
		const total = crawlLogsCache.length;
		const perPage = logsPageState.perPage;
		const totalPages = Math.max(1, Math.ceil(total / perPage));
		logsPageState.page = Math.min(Math.max(1, logsPageState.page || 1), totalPages);
		const start = (logsPageState.page - 1) * perPage;
		const slice = crawlLogsCache.slice(start, start + perPage);

		const html = slice.length ? slice.map((l, idx) => `
			<tr>
				<td style="text-align:center;">${start + idx + 1}</td>
				<td>${esc(l.createdAt)}</td>
				<td><strong>${esc(l.sourceName)}</strong></td>
				<td>${l.status === 'error' ? '<span style="color:#b32d2e;font-weight:600;">Lỗi</span>' : '<span style="color:#007017;font-weight:600;">Thành công</span>'}</td>
				<td style="text-align:center;">${l.fetchedCount}</td>
				<td style="text-align:center;"><strong>${l.insertedCount}</strong></td>
				<td style="text-align:center;">${l.skippedCount}</td>
				<td>${l.errorMessage ? `<span style="color:#b32d2e;">${esc(l.errorMessage)}</span>` : 'Hoàn tất bình thường'}</td>
			</tr>
		`).join('') : '<tr><td colspan="8">Chưa có nhật ký thu thập nào.</td></tr>';
		$('#pgd-crawl-logs-tbody').html(html);

		const $pag = $('#pgd-crawl-logs-pag');
		if (!total) {
			$pag.hide();
			return;
		}
		const prevDis = logsPageState.page <= 1 ? 'disabled' : '';
		const nextDis = logsPageState.page >= totalPages ? 'disabled' : '';
		$pag.show().find('.tablenav-pages').html(`
			<span class="displaying-num">${total} mục</span>
			<span class="pagination-links">
				<button type="button" class="tablenav-pages-navspan button pgd-log-pg" data-p="1" ${prevDis}>&laquo;</button>
				<button type="button" class="tablenav-pages-navspan button pgd-log-pg" data-p="${logsPageState.page - 1}" ${prevDis}>&lsaquo;</button>
				<span class="paging-input"><span class="tablenav-paging-text">Trang ${logsPageState.page} / <span class="total-pages">${totalPages}</span></span></span>
				<button type="button" class="tablenav-pages-navspan button pgd-log-pg" data-p="${logsPageState.page + 1}" ${nextDis}>&rsaquo;</button>
				<button type="button" class="tablenav-pages-navspan button pgd-log-pg" data-p="${totalPages}" ${nextDis}>&raquo;</button>
			</span>
		`);
	}

	function loadCrawlData() {
		api('/crawl-sources').done((res) => {
			crawlSourcesCache = res.data || [];
			$('#pgd-crawl-global-img').val(res.defaultImage || '');
			const html = crawlSourcesCache.length ? crawlSourcesCache.map((s, idx) => {
				const errBadge = s.consecutiveFailures >= 3
					? `<div style="color:#b32d2e;font-weight:600;">Cảnh báo: lỗi ${s.consecutiveFailures} lần liên tiếp</div>`
					: '';
				const statusTxt = !s.isActive
					? '<span style="color:#646970;">Đang tắt</span>'
					: (s.lastStatus === 'error'
						? `<span style="color:#b32d2e;">Lỗi: ${esc(s.lastError || 'Không rõ')}</span>`
						: (s.lastStatus === 'success' ? `<span style="color:#007017;">Hoạt động (${esc(s.lastRunAt)})</span>` : '<span>Chưa chạy</span>'));
				const modeBadge = s.publishMode === 'published'
					? '<strong style="color:#007017;">Đăng luôn</strong>'
					: '<span>Chờ duyệt</span>';
				const fromTxt = s.crawlFromDate ? `<div class="description">Từ ngày: ${esc(s.crawlFromDate.split('-').reverse().join('/'))}</div>` : '';
				const maxTxt = `<div class="description">Số bài/lượt: ${Number(s.maxItems) > 0 ? esc(s.maxItems) : 'Tất cả (tối đa 100)'}</div>`;
				return `
				<tr>
					<td style="text-align:center;">${idx + 1}</td>
					<td class="title column-title has-row-actions column-primary">
						<strong><a href="#" class="row-title pgd-cr-edit" data-id="${s.id}">${esc(s.name)}</a></strong>
						<div class="description" style="word-break:break-all;">${esc(s.sourceUrl)}</div>
						<div class="row-actions">
							<span class="edit"><button type="button" class="button-link pgd-cr-run" data-id="${s.id}">Chạy ngay</button> | </span>
							<span class="edit"><a href="#" class="pgd-cr-edit" data-id="${s.id}">Sửa</a> | </span>
							<span class="trash"><button type="button" class="button-link submitdelete pgd-cr-del" data-id="${s.id}" style="color:#b32d2e;">Xóa</button></span>
						</div>
					</td>
					<td>${esc(crawlTypeLabel(s.sourceType))}</td>
					<td>${modeBadge}${fromTxt}${maxTxt}</td>
					<td>
						<div>${esc(s.scheduleLabel || 'Thủ công')}</div>
						${s.nextRunAt ? `<div class="description">Kế tiếp: ${esc(s.nextRunAt)}</div>` : ''}
					</td>
					<td>${statusTxt}${errBadge}</td>
				</tr>`;
			}).join('') : '<tr><td colspan="6">Chưa có nguồn thu thập nào.</td></tr>';
			$('#pgd-crawl-sources-tbody').html(html);
		});

		api('/crawl-logs').done((res) => {
			crawlLogsCache = res.data || [];
			renderLogsTable();
		});
	}

	if ($('#pgd-crawl-sources-tbody').length) {
		loadCrawlData();
		$(document).on('click', '.pgd-log-pg', function () {
			if ($(this).prop('disabled')) return;
			logsPageState.page = Number($(this).data('p')) || 1;
			renderLogsTable();
		});
		$('#pgd-cr-type').on('change', () => {
			applyPresetIfSelected();
			toggleCrawlFields();
		});
		$('#pgd-cr-sched-mode, #pgd-cr-sched-unit').on('change', toggleScheduleFields);
		$('#pgd-cr-sched-val, #pgd-cr-sched-time, #pgd-cr-sched-wd').on('input change', updateSchedulePreview);
		$('#pgd-crawl-global-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh đại diện mặc định chung', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-crawl-global-img').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$('#pgd-cr-upload').on('click', () => {
			const frame = wp.media({ title: 'Chọn ảnh mặc định cho nguồn', library: { type: 'image' }, multiple: false });
			frame.on('select', () => $('#pgd-cr-defimg').val(frame.state().get('selection').first().toJSON().url));
			frame.open();
		});
		$('#pgd-crawl-global-save').on('click', () => {
			api('/crawl-settings', 'POST', { defaultImage: $('#pgd-crawl-global-img').val().trim() })
				.done(() => showNotice('Đã lưu ảnh mặc định chung.'))
				.fail(() => showNotice('Lỗi lưu cài đặt.', 'error'));
		});
		$('#pgd-add-crawl-btn').on('click', (e) => {
			e.preventDefault();
			$('#pgd-crawl-form')[0].reset();
			$('#pgd-cr-id').val('');
			$('#pgd-cr-sched-mode').val('every');
			$('#pgd-cr-sched-val').val(1);
			$('#pgd-cr-sched-unit').val('hours');
			$('#pgd-cr-sched-time').val('08:00');
			$('#pgd-cr-sched-wd').val('1');
			$('#pgd-cr-from-date').val('');
			$('#pgd-cr-max-items').val(5);
			$('#pgd-cr-autocat, #pgd-cr-active').prop('checked', true);
			syncPresetOptions(false);
			applyPresetIfSelected();
			toggleCrawlFields();
			toggleScheduleFields();
			$('#pgd-cr-modal-title').text('Thêm nguồn thu thập mới');
			$('#pgd-crawl-modal').fadeIn(120);
		});
		$(document).on('click', '.pgd-cr-close, #pgd-crawl-modal .pgd-modal-backdrop', () => $('#pgd-crawl-modal').fadeOut(120));
		$(document).on('click', '.pgd-cr-edit', function (e) {
			e.preventDefault();
			const s = crawlSourcesCache.find((x) => x.id === Number($(this).data('id')));
			if (!s) return;
			const cfg = s.scheduleConfig || {};
			$('#pgd-cr-id').val(s.id);
			$('#pgd-cr-modal-title').text(`Chỉnh sửa nguồn: ${s.name}`);
			syncPresetOptions(true);
			$('#pgd-cr-name').val(s.name);
			$('#pgd-cr-type').val(s.sourceType);
			$('#pgd-cr-url').val(s.sourceUrl);
			$('#pgd-cr-token').val(s.apiToken || '');
			$('#pgd-cr-item-sel').val(s.itemSelector || '');
			$('#pgd-cr-content-sel').val(s.contentSelector || '');
			$('#pgd-cr-ctype').val(s.defaultContentType || 'article');
			$('#pgd-cr-cat').val(s.defaultCategory || 'xa-hoi');
			$('#pgd-cr-mode').val(s.publishMode || 'pending');
			$('#pgd-cr-sched-mode').val(cfg.mode || s.scheduleInterval || 'every');
			$('#pgd-cr-sched-val').val(cfg.value || 1);
			$('#pgd-cr-sched-unit').val(cfg.unit || 'hours');
			$('#pgd-cr-sched-time').val(cfg.time || '08:00');
			$('#pgd-cr-sched-wd').val(String(cfg.weekday || 1));
			$('#pgd-cr-defimg').val(s.defaultImage || '');
			$('#pgd-cr-from-date').val(s.crawlFromDate || '');
			$('#pgd-cr-max-items').val(s.maxItems ?? 5);
			$('#pgd-cr-autocat').prop('checked', s.autoCategorize);
			$('#pgd-cr-active').prop('checked', s.isActive);
			toggleCrawlFields();
			toggleScheduleFields();
			$('#pgd-crawl-modal').fadeIn(120);
		});
		$('#pgd-crawl-form').on('submit', function (e) {
			e.preventDefault();
			const id = $('#pgd-cr-id').val();
			const schedMode = $('#pgd-cr-sched-mode').val();
			api(id ? `/crawl-sources/${id}` : '/crawl-sources', id ? 'PUT' : 'POST', {
				name: $('#pgd-cr-name').val().trim(),
				sourceType: getRealSourceType(),
				sourceUrl: $('#pgd-cr-url').val().trim(),
				apiToken: $('#pgd-cr-token').val().trim(),
				itemSelector: $('#pgd-cr-item-sel').val().trim(),
				contentSelector: $('#pgd-cr-content-sel').val().trim(),
				defaultContentType: $('#pgd-cr-ctype').val(),
				defaultCategory: $('#pgd-cr-cat').val(),
				publishMode: $('#pgd-cr-mode').val(),
				scheduleInterval: schedMode,
				scheduleConfig: {
					mode: schedMode,
					value: Math.max(1, Number($('#pgd-cr-sched-val').val()) || 1),
					unit: $('#pgd-cr-sched-unit').val(),
					time: $('#pgd-cr-sched-time').val() || '08:00',
					weekday: Number($('#pgd-cr-sched-wd').val()) || 1,
				},
				defaultImage: $('#pgd-cr-defimg').val().trim(),
				crawlFromDate: $('#pgd-cr-from-date').val() || '',
				maxItems: Math.max(0, Math.min(200, Number($('#pgd-cr-max-items').val() || 0))),
				autoCategorize: $('#pgd-cr-autocat').is(':checked'),
				isActive: $('#pgd-cr-active').is(':checked'),
			}).done(() => { $('#pgd-crawl-modal').fadeOut(120); showNotice('Đã lưu cấu hình nguồn tin.'); loadCrawlData(); })
				.fail((x) => showNotice(x.responseJSON?.message || 'Lỗi lưu nguồn tin.', 'error'));
		});
		$(document).on('click', '.pgd-cr-del', function () {
			if (!confirm('Xóa nguồn thu thập này?')) return;
			api(`/crawl-sources/${$(this).data('id')}`, 'DELETE').done(() => { showNotice('Đã xóa nguồn tin.'); loadCrawlData(); });
		});
		function pollApify(id, $btn, tries = 0) {
			if (tries >= 45) {
				$btn.prop('disabled', false).text('Chạy ngay');
				showNotice('Apify đang xử lý lâu hơn dự kiến, hệ thống sẽ tự nhận bài khi chạy xong.', 'error');
				return;
			}
			setTimeout(() => {
				api(`/crawl-sources/${id}/poll`, 'GET')
					.done((res) => {
						const d = res.data || {};
						if (d.status === 'running') {
							pollApify(id, $btn, tries + 1);
							return;
						}
						$btn.prop('disabled', false).text('Chạy ngay');
						if (d.status === 'error') {
							showNotice(`Lỗi thu thập: ${d.errorMessage}`, 'error');
						} else if (d.status === 'success') {
							showNotice(`Đã lấy ${d.insertedCount} bài mới (bỏ qua ${d.skippedCount} bài trùng).`);
						} else if (d.status === 'idle') {
							showNotice('Không còn tiến trình thu thập đang chạy. Vui lòng kiểm tra nhật ký để xem kết quả.', 'warning');
						}
						loadCrawlData();
					})
					.fail(() => {
						$btn.prop('disabled', false).text('Chạy ngay');
						showNotice('Lỗi kiểm tra tiến trình Apify.', 'error');
					});
			}, 4000);
		}
		$(document).on('click', '.pgd-cr-run', function () {
			const id = $(this).data('id');
			const $btn = $(this).prop('disabled', true).text('Đang chạy...');
			api(`/crawl-sources/${id}/run`, 'POST')
				.done((res) => {
					const d = res.data || {};
					if (d.status === 'running') {
						showNotice('Đang thu thập từ Facebook (Apify)... vui lòng chờ.');
						pollApify(id, $btn, 0);
						return;
					}
					$btn.prop('disabled', false).text('Chạy ngay');
					if (d.status === 'error') {
						showNotice(`Lỗi thu thập: ${d.errorMessage}`, 'error');
					} else {
						showNotice(`Đã lấy ${d.insertedCount} bài mới (bỏ qua ${d.skippedCount} bài trùng).`);
					}
					loadCrawlData();
				})
				.fail((x) => {
					$btn.prop('disabled', false).text('Chạy ngay');
					showNotice(x.responseJSON?.message || 'Lỗi khi chạy thu thập.', 'error');
				});
		});
		$('#pgd-crawl-run-all').on('click', function () {
			const $btn = $(this).prop('disabled', true).text('Đang chạy tất cả...');
			api('/crawl-run-all', 'POST')
				.done(() => { showNotice('Đã chạy thu thập cho tất cả nguồn đang bật.'); loadCrawlData(); })
				.fail(() => showNotice('Lỗi khi chạy thu thập.', 'error'))
				.always(() => $btn.prop('disabled', false).text('Chạy tất cả nguồn đang bật'));
		});
	}
})(jQuery);
