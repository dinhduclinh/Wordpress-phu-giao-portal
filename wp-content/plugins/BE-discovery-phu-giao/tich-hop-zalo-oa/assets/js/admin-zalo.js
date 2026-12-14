(function ($) {
	'use strict';

	const cfg = window.pgdZaloConfig || {};

	function api(path, method, data) {
		return $.ajax({
			url: cfg.restBase + path,
			method: method || 'GET',
			contentType: 'application/json',
			data: data ? JSON.stringify(data) : undefined,
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', cfg.nonce);
			},
		});
	}

	function esc(str) {
		return $('<div>').text(str == null ? '' : String(str)).html();
	}

	function showNotice(msg, type) {
		if (!msg) return;
		let $wrap = $('#pgd-toast-wrap');
		if (!$wrap.length) {
			$wrap = $('<div id="pgd-toast-wrap" class="pgd-toast-wrap"></div>').appendTo('body');
		}
		const $t = $('<div class="pgd-toast ' + (type === 'error' ? 'is-error' : '') + '"><span></span><button type="button" class="pgd-toast-close" aria-label="Đóng">&times;</button></div>');
		$t.find('span').text(msg);
		$t.find('.pgd-toast-close').on('click', function () {
			$t.fadeOut(150, function () { $t.remove(); });
		});
		$wrap.append($t);
		setTimeout(function () {
			$t.fadeOut(200, function () { $t.remove(); });
		}, 3500);
	}

	function errMsg(xhr, fallback) {
		if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
			return xhr.responseJSON.message;
		}
		return fallback || 'Có lỗi xảy ra, vui lòng thử lại.';
	}

	function renderPager($el, page, totalPages, total, onPage) {
		if (!total) {
			$el.hide();
			return;
		}
		const prevDis = page <= 1 ? 'disabled' : '';
		const nextDis = page >= totalPages ? 'disabled' : '';
		$el.show().find('.tablenav-pages').html(
			'<span class="displaying-num">' + total + ' mục</span>' +
			'<span class="pagination-links">' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="1" ' + prevDis + '>&laquo;</button> ' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="' + (page - 1) + '" ' + prevDis + '>&lsaquo;</button> ' +
				'<span class="paging-input"><span class="tablenav-paging-text">Trang ' + page + ' / <span class="total-pages">' + totalPages + '</span></span></span> ' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="' + (page + 1) + '" ' + nextDis + '>&rsaquo;</button> ' +
				'<button type="button" class="tablenav-pages-navspan button pgd-pg-btn" data-p="' + totalPages + '" ' + nextDis + '>&raquo;</button>' +
			'</span>'
		);
		$el.off('click', '.pgd-pg-btn').on('click', '.pgd-pg-btn', function () {
			if ($(this).prop('disabled')) return;
			const target = parseInt($(this).data('p'), 10);
			if (target && target !== page) onPage(target);
		});
	}

	function htmlToZaloPlain(html) {
		const s = String(html || '');
		if (s.indexOf('<') === -1) return s.trim();
		const normalized = s
			.replace(/<li[^>]*>/gi, '\n- ')
			.replace(/<\/(p|div|li|h[1-6])>/gi, '\n')
			.replace(/<br\s*\/?>/gi, '\n');
		return $('<div>').html(normalized).text().replace(/\n{3,}/g, '\n\n').trim();
	}

	function getEditorText(id) {
		if (window.tinymce) {
			const ed = window.tinymce.get(id);
			if (ed && !ed.isHidden()) {
				return htmlToZaloPlain(ed.getContent());
			}
		}
		return String($('#' + id).val() || '').trim();
	}

	function setEditorText(id, plainText) {
		const text = String(plainText || '');
		$('#' + id).val(text);
		if (window.tinymce) {
			const ed = window.tinymce.get(id);
			if (ed) {
				const html = text ? esc(text).replace(/\n/g, '<br>') : '';
				ed.setContent(html);
			}
		}
		$('#' + id).trigger('input');
	}

	function initEditors() {
		$(document).on('click', '.pgd-var-chip', function () {
			const $wrap = $(this).closest('.pgd-zalo-editor-wrap');
			const id = $wrap.data('target');
			const val = $(this).data('var') || '';
			if (window.tinymce) {
				const ed = window.tinymce.get(id);
				if (ed && !ed.isHidden()) {
					ed.focus();
					ed.execCommand('mceInsertContent', false, esc(val));
					ed.fire('change');
					return;
				}
			}
			const ta = document.getElementById(id);
			if (!ta) return;
			const start = ta.selectionStart || 0;
			const end = ta.selectionEnd || 0;
			ta.value = ta.value.slice(0, start) + val + ta.value.slice(end);
			ta.selectionStart = ta.selectionEnd = start + val.length;
			$(ta).trigger('input').trigger('focus');
		});
	}

	/* -------------------------------------------------------------------------
	 * 1. THỐNG KÊ TƯƠNG TÁC
	 * ---------------------------------------------------------------------- */
	function initStats() {
		if (!$('#pgd-zalo-stats-root').length) return;
		api('/zalo/stats').done(function (res) {
			const d = res.data || {};
			const s = d.summary || {};
			$('#pgd-zalo-kpis').html([
				kpiCard('Tổng lượt gửi', s.totalAll || 0),
				kpiCard('Gửi thành công', s.totalSent || 0, '#166534'),
				kpiCard('Gửi thất bại', s.totalFailed || 0, '#991b1b'),
				kpiCard('Tỷ lệ thành công', (s.successRate || 0) + '%'),
				kpiCard('Follower OA hợp lệ', s.followersActive || 0),
				kpiCard('SĐT nhận ZNS hợp lệ', s.znsEligible || 0),
				kpiCard('Sự kiện Webhook', s.webhookEvents || 0),
			].join(''));

			const catRows = (d.byCategory || []).map(function (c) {
				const tot = c.sent + c.failed;
				const rate = tot > 0 ? Math.round((c.sent / tot) * 100) + '%' : '—';
				return '<tr><td><strong>' + esc(c.label) + '</strong></td>' +
					'<td><span class="pgd-zalo-badge is-success">' + c.sent + '</span></td>' +
					'<td><span class="pgd-zalo-badge ' + (c.failed > 0 ? 'is-danger' : 'is-neutral') + '">' + c.failed + '</span></td>' +
					'<td>' + rate + '</td></tr>';
			});
			$('#pgd-zalo-cat-tbody').html(catRows.join('') || '<tr><td colspan="4">Chưa có dữ liệu.</td></tr>');

			const dailyRows = (d.daily || []).map(function (r) {
				return '<tr><td>' + esc(r.date) + '</td>' +
					'<td><span class="pgd-zalo-badge is-success">' + r.sent + '</span></td>' +
					'<td><span class="pgd-zalo-badge ' + (r.failed > 0 ? 'is-danger' : 'is-neutral') + '">' + r.failed + '</span></td></tr>';
			});
			$('#pgd-zalo-daily-tbody').html(dailyRows.join('') || '<tr><td colspan="3">Chưa có lượt gửi trong 7 ngày qua.</td></tr>');
		});
	}

	function kpiCard(label, val, color) {
		return '<div class="pgd-zalo-kpi"><div class="pgd-zalo-kpi-label">' + esc(label) + '</div>' +
			'<div class="pgd-zalo-kpi-val" style="' + (color ? 'color:' + color : '') + '">' + esc(val) + '</div></div>';
	}

	/* -------------------------------------------------------------------------
	 * 2. GỬI THÔNG BÁO
	 * ---------------------------------------------------------------------- */
	function initSend() {
		if (!$('#pgd-zalo-send-root').length) return;
		let templates = [];

		function updatePreview() {
			let txt = getEditorText('send-content') || 'Nhập nội dung hoặc chọn mẫu để xem trước...';
			const singleName = parseInt($('#send-recipient').val(), 10) > 0
				? ($('#send-recipient').data('name') || 'Quý công dân')
				: 'Nguyễn Văn An';
			txt = txt.replace(/\{\{ten_nguoi_nhan\}\}|\[Tên người nhận\]/g, singleName);
			$('#pgd-zalo-preview-text').text(txt);
		}

		// Sync live preview when typing inside TinyMCE wp_editor.
		setTimeout(function () {
			if (window.tinymce && window.tinymce.get('send-content')) {
				window.tinymce.get('send-content').on('input change keyup', updatePreview);
			}
		}, 400);

		api('/zalo/templates?status=active').done(function (res) {
			templates = res.data || [];
			const opts = ['<option value="0">-- Tự soạn nội dung --</option>'];
			templates.forEach(function (t) {
				if (t.category !== 'feedback') {
					opts.push('<option value="' + t.id + '">[' + esc(t.categoryLabel) + '] ' + esc(t.name) + '</option>');
				}
			});
			$('#send-template').html(opts.join(''));
		});

		api('/zalo/groups').done(function (res) {
			const opts = [
				'<option value="0">Tất cả đối tượng hợp lệ theo kênh</option>',
				'<option value="single">Gửi riêng từng người</option>'
			];
			(res.data || []).forEach(function (g) {
				opts.push('<option value="' + g.id + '">' + esc(g.name) + ' (' + g.memberCount + ')</option>');
			});
			$('#send-group').html(opts.join(''));
		});

		$('#send-group').on('change', function () {
			if ($(this).val() === 'single') {
				$('#send-single-row').show();
			} else {
				$('#send-single-row').hide();
				$('#rcp-picker-panel').hide();
				$('#send-recipient').val('0').data('name', '').trigger('change');
				$('#rcp-picker-label').text('-- Chọn người nhận --');
			}
		});

		const rcpState = { page: 1, totalPages: 1, loading: false, search: '', timer: null };

		function loadPickerPage(reset) {
			if (rcpState.loading) return;
			if (!reset && rcpState.page >= rcpState.totalPages) return;
			rcpState.loading = true;
			const nextPage = reset ? 1 : (rcpState.page + 1);
			const ch = $('#send-channel').val() || 'all';
			const $list = $('#rcp-picker-list');
			if (reset) {
				$list.html('<div class="pgd-rcp-status">Đang tải...</div>');
			} else {
				$list.find('.pgd-rcp-status').remove();
				$list.append('<div class="pgd-rcp-status">Đang tải thêm...</div>');
			}
			api('/zalo/recipients?page=' + nextPage + '&per_page=5&status=active&channel=' + encodeURIComponent(ch) + '&search=' + encodeURIComponent(rcpState.search)).done(function (res) {
				const d = res.data || {};
				const items = d.items || [];
				rcpState.page = d.page || nextPage;
				rcpState.totalPages = d.totalPages || 1;
				$list.find('.pgd-rcp-status').remove();
				const curId = parseInt($('#send-recipient').val(), 10) || 0;
				items.forEach(function (r) {
					const sub = r.zaloUserId ? ('UID: ' + r.zaloUserId) : (r.phone || '');
					const $it = $('<div class="pgd-rcp-item' + (r.id === curId ? ' is-active' : '') + '"></div>')
						.attr('data-id', r.id)
						.attr('data-name', r.displayName)
						.append($('<strong></strong>').text(r.displayName))
						.append(sub ? $('<small></small>').text(sub) : '');
					$list.append($it);
				});
				if (!items.length && reset) {
					$list.append('<div class="pgd-rcp-status">Không tìm thấy người nhận phù hợp.</div>');
				}
			}).always(function () {
				rcpState.loading = false;
			});
		}

		$('#rcp-picker-trigger').on('click', function (e) {
			e.stopPropagation();
			const $panel = $('#rcp-picker-panel');
			if ($panel.is(':visible')) {
				$panel.hide();
			} else {
				$panel.show();
				$('#rcp-picker-search').trigger('focus');
				if ($('#rcp-picker-list .pgd-rcp-item').length <= 1) {
					loadPickerPage(true);
				}
			}
		});

		$('#rcp-picker-search').on('input', function () {
			clearTimeout(rcpState.timer);
			rcpState.search = $(this).val() || '';
			rcpState.timer = setTimeout(function () {
				loadPickerPage(true);
			}, 250);
		});

		$('#rcp-picker-list').on('scroll', function () {
			if (this.scrollTop + this.clientHeight >= this.scrollHeight - 20) {
				loadPickerPage(false);
			}
		}).on('click', '.pgd-rcp-item', function () {
			const id = parseInt($(this).attr('data-id'), 10) || 0;
			const name = $(this).attr('data-name') || '';
			$('#send-recipient').val(id).data('name', name).trigger('change');
			$('#rcp-picker-label').text(id > 0 ? name : '-- Chọn người nhận --');
			$('#rcp-picker-panel').hide();
		});

		$('#send-channel').on('change', function () {
			loadPickerPage(true);
		});

		$(document).on('click', function (e) {
			if (!$(e.target).closest('#pgd-send-rcp-picker').length) {
				$('#rcp-picker-panel').hide();
			}
		});

		$('#send-template').on('change', function () {
			const id = parseInt($(this).val(), 10);
			const tpl = templates.find(function (t) { return t.id === id; });
			if (tpl) {
				$('#send-category').val(tpl.category);
				$('#send-channel').val(tpl.channel);
				setEditorText('send-content', tpl.content);
			}
			updatePreview();
		});

		$('#send-content, #send-recipient').on('input change', updatePreview);

		$('#pgd-zalo-send-btn').on('click', function () {
			const rawContent = getEditorText('send-content');
			if (!rawContent) {
				showNotice('Vui lòng nhập nội dung tin nhắn trước khi gửi.', 'error');
				return;
			}
			const groupVal = $('#send-group').val();
			const singleRcp = parseInt($('#send-recipient').val(), 10) || 0;
			if (groupVal === 'single' && singleRcp === 0) {
				showNotice('Vui lòng chọn người nhận cụ thể.', 'error');
				return;
			}
			const firstLine = rawContent.split('\n')[0].trim().slice(0, 80);
			const $btn = $(this).prop('disabled', true).text('Đang gửi...');
			api('/zalo/send', 'POST', {
				campaignTitle: firstLine || 'Thông báo Zalo OA',
				category: $('#send-category').val(),
				channel: $('#send-channel').val(),
				templateId: parseInt($('#send-template').val(), 10) || 0,
				groupId: singleRcp > 0 ? 0 : (parseInt($('#send-group').val(), 10) || 0),
				recipientIds: singleRcp > 0 ? [singleRcp] : [],
				customContent: rawContent,
				variables: {},
			}).done(function (res) {
				const d = res.data || {};
				$('#pgd-zalo-send-result').show().html(
					'<strong>Kết quả gửi chiến dịch:</strong><br>' +
					'Tổng đối tượng hợp lệ: <strong>' + (d.total || 0) + '</strong> • ' +
					'Thành công: <strong style="color:#166534;">' + (d.sentCount || 0) + '</strong> • ' +
					'Thất bại: <strong style="color:#991b1b;">' + (d.failedCount || 0) + '</strong>'
				);
				showNotice('Đã hoàn tất gửi thông báo Zalo OA.');
			}).fail(function (xhr) {
				showNotice(errMsg(xhr, 'Không thể gửi thông báo.'), 'error');
			}).always(function () {
				$btn.prop('disabled', false).text('Gửi thông báo ngay');
			});
		});
	}

	/* -------------------------------------------------------------------------
	 * 3. THÔNG BÁO PHẢN ÁNH
	 * ---------------------------------------------------------------------- */
	function initFeedbackNotify() {
		if (!$('#pgd-zalo-feedback-root').length) return;
		let page = 1;

		api('/zalo/settings').done(function (res) {
			const st = res.data || {};
			$('#fb-auto-received').prop('checked', !!st.auto_notify_feedback_received);
			$('#fb-auto-resolved').prop('checked', !!st.auto_notify_feedback_resolved);
		});

		$('#pgd-zalo-save-fb-cfg').on('click', function () {
			api('/zalo/settings', 'POST', {
				auto_notify_feedback_received: $('#fb-auto-received').is(':checked') ? 1 : 0,
				auto_notify_feedback_resolved: $('#fb-auto-resolved').is(':checked') ? 1 : 0,
			}).done(function () {
				showNotice('Đã lưu cấu hình tự động thông báo phản ánh.');
			});
		});

		let fbCache = [];

		function renderFeedbackPage(p) {
			page = p || 1;
			const total = fbCache.length;
			const perPage = 10;
			const totalPages = Math.max(1, Math.ceil(total / perPage));
			page = Math.min(Math.max(1, page), totalPages);
			const start = (page - 1) * perPage;
			const items = fbCache.slice(start, start + perPage);
			const rows = items.map(function (f, idx) {
				return '<tr>' +
					'<td style="text-align:center;">' + (start + idx + 1) + '</td>' +
					'<td><strong>' + esc(f.ticketCode) + '</strong></td>' +
					'<td><strong>' + esc(f.title) + '</strong>' +
					'<div class="row-actions">' +
					'<span><a href="#" class="fb-send-one" data-id="' + f.id + '" data-type="received">Gửi báo tiếp nhận</a> | </span>' +
					'<span><a href="#" class="fb-send-one" data-id="' + f.id + '" data-type="resolved">Gửi báo kết quả</a></span>' +
					'</div></td>' +
					'<td>' + esc(f.senderName) + '<br><small>' + esc(f.senderPhone || 'Chưa có SĐT') + '</small></td>' +
					'<td><span class="pgd-zalo-badge is-info">' + esc(f.processLabel || f.processStatus) + '</span></td>' +
					'</tr>';
			});
			$('#pgd-zalo-fb-tbody').html(rows.join('') || '<tr><td colspan="5">Không có phản ánh nào.</td></tr>');
			renderPager($('#pgd-zalo-fb-pager'), page, totalPages, total, renderFeedbackPage);
		}

		function loadFeedbacks(p) {
			const q = encodeURIComponent($('#pgd-zalo-fb-search').val() || '');
			api('/feedbacks?include_all=1&search=' + q).done(function (res) {
				fbCache = Array.isArray(res.data) ? res.data : ((res.data && res.data.items) || []);
				renderFeedbackPage(p || 1);
			});
		}

		$('#pgd-zalo-fb-tbody').on('click', '.fb-send-one', function (e) {
			e.preventDefault();
			const id = $(this).data('id');
			const type = $(this).data('type');
			api('/zalo/feedback-notify', 'POST', { feedbackId: id, eventType: type }).done(function (res) {
				const ok = res.data && res.data.ok;
				showNotice(ok ? 'Đã gửi thông báo Zalo cho người gửi phản ánh.' : 'Gửi thất bại: ' + (res.data.result.error_message || ''), ok ? 'success' : 'error');
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});

		$('#pgd-zalo-fb-search').on('input', function () { loadFeedbacks(1); });
		loadFeedbacks(1);
	}

	/* -------------------------------------------------------------------------
	 * 4. MẪU THÔNG BÁO
	 * ---------------------------------------------------------------------- */
	function initTemplates() {
		if (!$('#pgd-zalo-templates-root').length) return;
		let allTemplates = [];

		function loadTemplates() {
			const cat = $('#tpl-filter-cat').val();
			const q = encodeURIComponent($('#tpl-filter-search').val() || '');
			api('/zalo/templates?category=' + cat + '&search=' + q).done(function (res) {
				allTemplates = res.data || [];
				const rows = allTemplates.map(function (t, idx) {
					const stClass = t.status === 'active' ? 'is-success' : (t.status === 'draft' ? 'is-warning' : 'is-neutral');
					const stLabel = t.status === 'active' ? 'Đang dùng' : (t.status === 'draft' ? 'Nháp' : 'Tạm tắt');
					return '<tr>' +
						'<td style="text-align:center;">' + (idx + 1) + '</td>' +
						'<td><code>' + esc(t.code) + '</code></td>' +
						'<td><strong>' + esc(t.name) + '</strong><br><small>' + esc(t.content.slice(0, 90)) + '...</small>' +
						'<div class="row-actions"><span><a href="#" class="tpl-edit" data-id="' + t.id + '">Sửa</a> | </span>' +
						'<span class="delete"><a href="#" class="tpl-del" data-id="' + t.id + '">Xóa</a></span></div></td>' +
						'<td><span class="pgd-zalo-badge is-info">' + esc(t.categoryLabel) + '</span></td>' +
						'<td>' + esc(t.channelLabel) + '</td>' +
						'<td><span class="pgd-zalo-badge ' + stClass + '">' + stLabel + '</span></td>' +
						'</tr>';
				});
				$('#pgd-zalo-tpl-tbody').html(rows.join('') || '<tr><td colspan="6">Chưa có mẫu thông báo.</td></tr>');
			});
		}

		function resetForm() {
			$('#tpl-id').val(0);
			$('#tpl-code, #tpl-name, #tpl-zalo-id').val('');
			setEditorText('tpl-content', '');
			$('#tpl-category').val('admin');
			$('#tpl-channel').val('oa_cs');
			$('#tpl-status').val('active');
			$('#tpl-form-title').text('Thêm mẫu thông báo');
		}

		$('#tpl-add-open-btn').on('click', function () {
			resetForm();
			$('#pgd-zalo-tpl-modal').fadeIn(120);
		});

		$('#pgd-zalo-tpl-modal').on('click', '.pgd-zalo-modal-close', function () {
			$('#pgd-zalo-tpl-modal').fadeOut(120);
		}).on('click', function (e) {
			if (e.target === this) $('#pgd-zalo-tpl-modal').fadeOut(120);
		});

		$('#pgd-zalo-tpl-tbody').on('click', '.tpl-edit', function (e) {
			e.preventDefault();
			const id = $(this).data('id');
			const t = allTemplates.find(function (x) { return x.id === id; });
			if (!t) return;
			$('#tpl-id').val(t.id);
			$('#tpl-code').val(t.code);
			$('#tpl-name').val(t.name);
			$('#tpl-category').val(t.category);
			$('#tpl-channel').val(t.channel);
			$('#tpl-zalo-id').val(t.zaloTemplateId);
			setEditorText('tpl-content', t.content);
			$('#tpl-status').val(t.status);
			$('#tpl-form-title').text('Sửa mẫu: ' + t.name);
			$('#pgd-zalo-tpl-modal').fadeIn(120);
		}).on('click', '.tpl-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa mẫu thông báo này?')) return;
			api('/zalo/templates/' + $(this).data('id'), 'DELETE').done(function () {
				showNotice('Đã xóa mẫu thông báo.');
				loadTemplates();
			});
		});

		$('#tpl-save-btn').on('click', function () {
			const id = parseInt($('#tpl-id').val(), 10) || 0;
			const payload = {
				code: $('#tpl-code').val(),
				name: $('#tpl-name').val(),
				category: $('#tpl-category').val(),
				channel: $('#tpl-channel').val(),
				zaloTemplateId: $('#tpl-zalo-id').val(),
				content: getEditorText('tpl-content'),
				status: $('#tpl-status').val(),
			};
			api(id > 0 ? '/zalo/templates/' + id : '/zalo/templates', id > 0 ? 'PUT' : 'POST', payload).done(function () {
				$('#pgd-zalo-tpl-modal').fadeOut(120);
				showNotice('Đã lưu mẫu thông báo.');
				resetForm();
				loadTemplates();
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});

		$('#tpl-reset-btn').on('click', resetForm);
		$('#tpl-filter-cat').on('change', loadTemplates);
		$('#tpl-filter-search').on('input', loadTemplates);
		loadTemplates();
	}

	/* -------------------------------------------------------------------------
	 * 5. ĐỐI TƯỢNG NHẬN & PHÂN NHÓM
	 * ---------------------------------------------------------------------- */
	function initRecipients() {
		if (!$('#pgd-zalo-recipients-root').length) return;
		let page = 1;
		let currentItems = [];

		function loadGroups() {
			api('/zalo/groups').done(function (res) {
				const groups = res.data || [];
				const filterOpts = ['<option value="all">Tất cả nhóm</option>'];
				const formOpts = ['<option value="0">-- Chưa phân nhóm --</option>'];
				const rows = [];
				groups.forEach(function (g) {
					filterOpts.push('<option value="' + g.id + '">' + esc(g.name) + ' (' + g.memberCount + ')</option>');
					formOpts.push('<option value="' + g.id + '">' + esc(g.name) + '</option>');
					rows.push('<tr><td><strong>' + esc(g.name) + '</strong>' +
						'<div class="row-actions"><span class="delete"><a href="#" class="grp-del" data-id="' + g.id + '">Xóa</a></span></div></td>' +
						'<td><span class="pgd-zalo-badge is-info">' + g.memberCount + '</span></td></tr>');
				});
				$('#rcp-filter-group').html(filterOpts.join(''));
				$('#rcp-group').html(formOpts.join(''));
				$('#pgd-zalo-grp-tbody').html(rows.join(''));
			});
		}

		function loadRecipients(p) {
			page = p || 1;
			const grp = $('#rcp-filter-group').val() || 'all';
			const ch = $('#rcp-filter-channel').val() || 'all';
			const q = encodeURIComponent($('#rcp-filter-search').val() || '');
			api('/zalo/recipients?page=' + page + '&per_page=10&group_id=' + grp + '&channel=' + ch + '&search=' + q).done(function (res) {
				const d = res.data || {};
				currentItems = d.items || [];
				const rows = currentItems.map(function (r, idx) {
					const badges = [];
					if (r.eligibleOa) badges.push('<span class="pgd-zalo-badge is-success">OA</span>');
					if (r.eligibleZns) badges.push('<span class="pgd-zalo-badge is-info">ZNS</span>');
					const stt = ((d.page || 1) - 1) * (d.perPage || 10) + idx + 1;
					return '<tr>' +
						'<td style="text-align:center;">' + stt + '</td>' +
						'<td><strong>' + esc(r.displayName) + '</strong>' + (r.area ? '<br><small>' + esc(r.area) + '</small>' : '') +
						'<div class="row-actions"><span><a href="#" class="rcp-edit" data-id="' + r.id + '">Sửa</a> | </span>' +
						'<span class="delete"><a href="#" class="rcp-del" data-id="' + r.id + '">Xóa</a></span></div></td>' +
						'<td>' + (r.phone ? esc(r.phone) + '<br>' : '') + (r.zaloUserId ? '<small><code>' + esc(r.zaloUserId) + '</code></small>' : '') + '</td>' +
						'<td>' + esc(r.groupName || 'Chưa phân nhóm') + '</td>' +
						'<td>' + (badges.join(' ') || '<span class="pgd-zalo-badge is-warning">Chưa đủ ĐK</span>') + '</td>' +
						'<td><span class="pgd-zalo-badge ' + (r.status === 'active' ? 'is-success' : 'is-neutral') + '">' + (r.status === 'active' ? 'Hợp lệ' : esc(r.status)) + '</span></td>' +
						'</tr>';
				});
				$('#pgd-zalo-rcp-tbody').html(rows.join('') || '<tr><td colspan="6">Chưa có người nhận. Bấm "Đồng bộ Follower OA & SĐT Phản ánh" để tải dữ liệu.</td></tr>');
				renderPager($('#pgd-zalo-rcp-pager'), d.page || 1, d.totalPages || 1, d.total || 0, loadRecipients);
			});
		}

		function resetForm() {
			$('#rcp-id').val(0);
			$('#rcp-name, #rcp-phone, #rcp-uid, #rcp-area').val('');
			$('#rcp-group').val(0);
			$('#rcp-follower').prop('checked', false);
			$('#rcp-zns').prop('checked', true);
			$('#rcp-form-title').text('Thêm người nhận');
		}

		$('#rcp-sync-btn').on('click', function () {
			const $b = $(this).prop('disabled', true).text('Đang đồng bộ...');
			api('/zalo/recipients/sync', 'POST').done(function (res) {
				const d = res.data || {};
				showNotice('Đã đồng bộ ' + (d.followersSynced || 0) + ' Follower OA và nhập ' + (d.feedbackImported || 0) + ' SĐT từ phản ánh.');
				loadGroups();
				loadRecipients(1);
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			}).always(function () {
				$b.prop('disabled', false).text('Đồng bộ Follower OA & SĐT Phản ánh');
			});
		});

		$('#rcp-add-open-btn').on('click', function () {
			resetForm();
			$('#pgd-zalo-rcp-modal').fadeIn(120);
		});

		$('#grp-open-btn').on('click', function () {
			$('#pgd-zalo-grp-modal').fadeIn(120);
		});

		$('#pgd-zalo-rcp-modal, #pgd-zalo-grp-modal').on('click', '.pgd-zalo-modal-close', function () {
			$(this).closest('.pgd-zalo-modal').fadeOut(120);
		}).on('click', function (e) {
			if (e.target === this) $(this).fadeOut(120);
		});

		$('#pgd-zalo-rcp-tbody').on('click', '.rcp-edit', function (e) {
			e.preventDefault();
			const r = currentItems.find(function (x) { return x.id === $(e.currentTarget).data('id'); });
			if (!r) return;
			$('#rcp-id').val(r.id);
			$('#rcp-name').val(r.displayName);
			$('#rcp-phone').val(r.phone);
			$('#rcp-uid').val(r.zaloUserId);
			$('#rcp-group').val(r.groupId || 0);
			$('#rcp-area').val(r.area);
			$('#rcp-follower').prop('checked', !!r.isFollower);
			$('#rcp-zns').prop('checked', !!r.znsConsent);
			$('#rcp-form-title').text('Sửa: ' + r.displayName);
			$('#pgd-zalo-rcp-modal').fadeIn(120);
		}).on('click', '.rcp-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa người nhận này?')) return;
			api('/zalo/recipients/' + $(this).data('id'), 'DELETE').done(function () {
				showNotice('Đã xóa người nhận.');
				loadGroups();
				loadRecipients(page);
			});
		});

		$('#rcp-save-btn').on('click', function () {
			const id = parseInt($('#rcp-id').val(), 10) || 0;
			api(id > 0 ? '/zalo/recipients/' + id : '/zalo/recipients', id > 0 ? 'PUT' : 'POST', {
				displayName: $('#rcp-name').val(),
				phone: $('#rcp-phone').val(),
				zaloUserId: $('#rcp-uid').val(),
				groupId: parseInt($('#rcp-group').val(), 10) || 0,
				area: $('#rcp-area').val(),
				isFollower: $('#rcp-follower').is(':checked'),
				znsConsent: $('#rcp-zns').is(':checked'),
			}).done(function () {
				$('#pgd-zalo-rcp-modal').fadeOut(120);
				showNotice('Đã lưu người nhận.');
				resetForm();
				loadGroups();
				loadRecipients(page);
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});

		$('#grp-add-btn').on('click', function () {
			const name = $('#grp-name').val().trim();
			if (!name) return;
			api('/zalo/groups', 'POST', { name: name }).done(function () {
				$('#grp-name').val('');
				loadGroups();
			});
		});

		$('#pgd-zalo-grp-tbody').on('click', '.grp-del', function (e) {
			e.preventDefault();
			if (!confirm('Xóa nhóm này?')) return;
			api('/zalo/groups/' + $(this).data('id'), 'DELETE').done(function () {
				loadGroups();
				loadRecipients(page);
			});
		});

		$('#rcp-reset-btn').on('click', resetForm);
		$('#rcp-filter-group, #rcp-filter-channel').on('change', function () { loadRecipients(1); });
		$('#rcp-filter-search').on('input', function () { loadRecipients(1); });
		loadGroups();
		loadRecipients(1);
	}

	/* -------------------------------------------------------------------------
	 * 6. LỊCH SỬ GỬI
	 * ---------------------------------------------------------------------- */
	function initLogs() {
		if (!$('#pgd-zalo-logs-root').length) return;
		let page = 1;

		function loadLogs(p) {
			page = p || 1;
			const cat = $('#log-filter-cat').val();
			const st = $('#log-filter-status').val();
			const ch = $('#log-filter-channel').val();
			const q = encodeURIComponent($('#log-filter-search').val() || '');
			api('/zalo/logs?page=' + page + '&per_page=10&category=' + cat + '&status=' + st + '&channel=' + ch + '&search=' + q).done(function (res) {
				const d = res.data || {};
				const items = d.items || [];
				const rows = items.map(function (l, idx) {
					const ok = l.status === 'sent';
					const stt = ((d.page || 1) - 1) * (d.perPage || 10) + idx + 1;
					return '<tr>' +
						'<td style="text-align:center;">' + stt + '</td>' +
						'<td>' + esc(l.sentAt) + (l.isSandbox ? '<br><span class="pgd-zalo-badge is-warning">Sandbox</span>' : '') + '</td>' +
						'<td><strong>' + esc(l.campaignTitle) + '</strong>' + (l.feedbackTicket ? '<br><small>Mã PA: <code>' + esc(l.feedbackTicket) + '</code></small>' : '') +
						'<div class="row-actions">' + (!ok ? '<span><a href="#" class="log-retry" data-id="' + l.id + '">Gửi lại</a></span>' : '<span style="color:#646970;">Msg ID: ' + esc(l.zaloMsgId || '—') + '</span>') + '</div></td>' +
						'<td>' + esc(l.recipientName || 'Công dân') + '<br><small><code>' + esc(l.targetAddress) + '</code></small></td>' +
						'<td><span class="pgd-zalo-badge is-info">' + esc(l.categoryLabel) + '</span><br><small>' + esc(l.channelLabel) + '</small></td>' +
						'<td><span class="pgd-zalo-badge ' + (ok ? 'is-success' : 'is-danger') + '">' + (ok ? 'Thành công' : 'Thất bại') + '</span></td>' +
						'<td>' + (ok ? '<small>Mã Zalo: ' + esc(l.zaloMsgId || 'OK') + '</small>' : '<strong style="color:#991b1b;">Lỗi ' + esc(l.errorCode) + ':</strong> <small>' + esc(l.errorMessage) + '</small>') + '</td>' +
						'</tr>';
				});
				$('#pgd-zalo-log-tbody').html(rows.join('') || '<tr><td colspan="7">Chưa có lịch sử gửi nào.</td></tr>');
				renderPager($('#pgd-zalo-log-pager'), d.page || 1, d.totalPages || 1, d.total || 0, loadLogs);
			});
		}

		$('#pgd-zalo-log-tbody').on('click', '.log-retry', function (e) {
			e.preventDefault();
			api('/zalo/logs/' + $(this).data('id') + '/retry', 'POST').done(function (res) {
				const ok = res.data && res.data.ok;
				showNotice(ok ? 'Gửi lại thành công.' : 'Gửi lại vẫn thất bại.', ok ? 'success' : 'error');
				loadLogs(page);
			});
		});

		$('#log-filter-cat, #log-filter-status, #log-filter-channel').on('change', function () { loadLogs(1); });
		$('#log-filter-search').on('input', function () { loadLogs(1); });
		loadLogs(1);
	}

	/* -------------------------------------------------------------------------
	 * 7. KẾT NỐI ZALO OA
	 * ---------------------------------------------------------------------- */
	function initSettings() {
		if (!$('#pgd-zalo-settings-root').length) return;

		function renderStatus(s) {
			const cls = s.last_connection_status === 'connected' ? 'is-success' : (s.last_connection_status === 'error' ? 'is-danger' : 'is-warning');
			const label = s.last_connection_status === 'connected' ? 'Đã kết nối' : (s.last_connection_status === 'error' ? 'Lỗi kết nối' : 'Chưa kết nối');
			$('#cfg-status-box').html(
				'<span class="pgd-zalo-badge ' + cls + '">' + esc(label) + '</span>' +
				'<p style="margin:8px 0 4px;">' + esc(s.last_connection_message || '') + '</p>' +
				'<small>Kiểm tra gần nhất: ' + esc(s.last_checked_at || 'Chưa kiểm tra') +
				' • Hạn Access Token: ' + esc(s.token_expires_at || '—') + '</small>'
			);
		}

		api('/zalo/settings').done(function (res) {
			const s = res.data || {};
			$('#cfg-oa-id').val(s.oa_id || '');
			$('#cfg-oa-name').val(s.oa_name || '');
			$('#cfg-app-id').val(s.app_id || '');
			$('#cfg-app-secret').val(s.app_secret || '');
			$('#cfg-oa-secret').val(s.oa_secret_key || '');
			$('#cfg-access-token').val(s.access_token || '');
			$('#cfg-refresh-token').val(s.refresh_token || '');
			renderStatus(s);
		});

		function collectSettings() {
			return {
				sandbox_mode: 0,
				oa_id: $('#cfg-oa-id').val(),
				oa_name: $('#cfg-oa-name').val(),
				app_id: $('#cfg-app-id').val(),
				app_secret: $('#cfg-app-secret').val(),
				oa_secret_key: $('#cfg-oa-secret').val(),
				access_token: $('#cfg-access-token').val(),
				refresh_token: $('#cfg-refresh-token').val(),
			};
		}

		$('#cfg-save-btn').on('click', function () {
			api('/zalo/settings', 'POST', collectSettings()).done(function (res) {
				renderStatus(res.data || {});
				showNotice('Đã lưu cấu hình kết nối Zalo OA.');
			});
		});

		$('#cfg-test-btn').on('click', function () {
			api('/zalo/settings', 'POST', collectSettings()).then(function () {
				return api('/zalo/test-connection', 'POST');
			}).done(function (res) {
				const d = res.data || {};
				if (d.settings) {
					renderStatus(d.settings);
					if (d.settings.oa_id) $('#cfg-oa-id').val(d.settings.oa_id);
					if (d.settings.oa_name) $('#cfg-oa-name').val(d.settings.oa_name);
					$('.pgd-zalo-wrap > .pgd-zalo-badge')
						.removeClass('is-warning')
						.addClass('is-success')
						.text('Đã kết nối: ' + (d.settings.oa_name || 'Zalo OA'));
				}
				showNotice(d.message || 'Kiểm tra kết nối thành công.');
			}).fail(function (xhr) {
				showNotice(errMsg(xhr, 'Kết nối Zalo OA thất bại.'), 'error');
			});
		});

		$('#cfg-refresh-btn').on('click', function () {
			api('/zalo/refresh-token', 'POST').done(function (res) {
				const s = res.data || {};
				$('#cfg-access-token').val(s.access_token || '');
				$('#cfg-refresh-token').val(s.refresh_token || '');
				renderStatus(s);
				showNotice('Đã làm mới Access Token.');
			}).fail(function (xhr) {
				showNotice(errMsg(xhr), 'error');
			});
		});
	}

	$(function () {
		initEditors();
		initStats();
		initSend();
		initFeedbackNotify();
		initTemplates();
		initRecipients();
		initLogs();
		initSettings();
	});
	$(document).on('click', '.pgd-zalo-toggle-secret', function () {
		const target = $(this).data('target');
		const $input = $(target);
		if (!$input.length) return;
		const isHidden = $input.attr('type') === 'password';
		$input.attr('type', isHidden ? 'text' : 'password');
		$(this).find('.dashicons')
			.toggleClass('dashicons-visibility', !isHidden)
			.toggleClass('dashicons-hidden', isHidden);
	});
})(jQuery);
