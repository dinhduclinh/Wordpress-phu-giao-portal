(function ($) {
	'use strict';

	var currentData = null;
	var qualityFilter = 'all';

	function esc(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function fmtNum(n) {
		return Number(n || 0).toLocaleString('vi-VN');
	}

	function kpiCard(label, value, sub, tone) {
		return '<div class="pgd-rp-kpi ' + (tone || '') + '">' +
			'<div class="pgd-rp-kpi-label">' + esc(label) + '</div>' +
			'<div class="pgd-rp-kpi-val">' + esc(value) + '</div>' +
			(sub ? '<div class="pgd-rp-kpi-sub">' + esc(sub) + '</div>' : '') +
			'</div>';
	}

	function renderTraffic(t) {
		$('#pgd-rp-traffic-kpis').html(
			kpiCard('Tổng lượt truy cập (kỳ)', fmtNum(t.totalVisits), 'Ghi nhận trực tiếp từ cổng thông tin', 'is-emerald') +
			kpiCard('Phiên truy cập duy nhất', fmtNum(t.uniqueVisitors), 'Theo thiết bị / trình duyệt trong ngày') +
			kpiCard('Trung bình lượt / ngày', fmtNum(t.avgDailyVisits), 'Trong khoảng thời gian đã chọn') +
			kpiCard('Tổng lượt đọc tin bài', fmtNum(t.totalArticleViews), 'Cộng dồn toàn bộ tin bài đã xuất bản', 'is-emerald')
		);

		var daily = t.daily || [];
		if (!daily.length) {
			$('#pgd-rp-traffic-chart').html('<p class="description" style="margin:auto;">Chưa có dữ liệu truy cập trong khoảng thời gian này. Hãy mở trang frontend để hệ thống bắt đầu ghi nhận lượt truy cập.</p>');
		} else {
			var maxVal = 1;
			daily.forEach(function (d) { if (d.visits > maxVal) maxVal = d.visits; });
			var barsHtml = daily.map(function (d) {
				var h = Math.max(6, Math.round((d.visits / maxVal) * 125));
				var lbl = d.date.slice(5).split('-').reverse().join('/');
				return '<div class="pgd-rp-bar-col" title="' + esc(d.date + ': ' + d.visits + ' lượt') + '">' +
					'<span class="pgd-rp-bar-val">' + fmtNum(d.visits) + '</span>' +
					'<div class="pgd-rp-bar" style="height:' + h + 'px;"></div>' +
					'<span class="pgd-rp-bar-lbl">' + esc(lbl) + '</span>' +
					'</div>';
			}).join('');
			$('#pgd-rp-traffic-chart').html(barsHtml);
		}

		var arts = t.topArticles || [];
		$('#pgd-rp-top-articles').html(arts.length ? arts.map(function (a, i) {
			return '<tr><td>' + (i + 1) + '</td><td><a href="' + esc(a.editUrl) + '">' + esc(a.title) + '</a></td><td>' + esc(a.category) + '</td><td><strong>' + fmtNum(a.views) + '</strong></td></tr>';
		}).join('') : '<tr><td colspan="4">Chưa có bài viết nào được xuất bản.</td></tr>');

		var pages = t.topPages || [];
		$('#pgd-rp-top-pages').html(pages.length ? pages.map(function (p, i) {
			return '<tr><td>' + (i + 1) + '</td><td><strong>' + esc(p.title) + '</strong><br><small style="color:#64748b;">' + esc(p.path) + '</small></td><td><strong>' + fmtNum(p.visits) + '</strong></td><td>' + fmtNum(p.visitors) + '</td></tr>';
		}).join('') : '<tr><td colspan="4">Chưa ghi nhận lượt truy cập trang trong kỳ.</td></tr>');
	}

	function renderArticles(a) {
		var s = a.summary || {};
		$('#pgd-rp-article-kpis').html(
			kpiCard('Tin bài đã đăng', fmtNum(s.published), 'Trong kỳ đã chọn: +' + fmtNum(s.rangePublished), 'is-emerald') +
			kpiCard('Tin bài chờ duyệt', fmtNum(s.pending), 'Trong kỳ đã chọn: ' + fmtNum(s.rangePending), s.pending > 0 ? 'is-amber' : '') +
			kpiCard('Bản nháp', fmtNum(s.draft), 'Đang biên tập') +
			kpiCard('Hẹn giờ xuất bản', fmtNum(s.future), 'Thùng rác: ' + fmtNum(s.trash))
		);

		var cats = a.byCategory || [];
		$('#pgd-rp-cat-rows').html(cats.length ? cats.map(function (c) {
			return '<tr><td><strong>' + esc(c.name) + '</strong></td><td>' + fmtNum(c.published) + '</td><td>' + fmtNum(c.pending) + '</td><td>' + fmtNum(c.views) + '</td></tr>';
		}).join('') : '<tr><td colspan="4">Chưa có dữ liệu chuyên mục.</td></tr>');

		var authors = a.byAuthor || [];
		$('#pgd-rp-author-rows').html(authors.length ? authors.map(function (u) {
			return '<tr><td><strong>' + esc(u.name) + '</strong></td><td>' + fmtNum(u.published) + '</td><td>' + fmtNum(u.pending) + '</td><td>' + fmtNum(u.views) + '</td></tr>';
		}).join('') : '<tr><td colspan="4">Chưa có dữ liệu tác giả.</td></tr>');
	}

	function renderQuality(dq) {
		var s = dq.summary || {};
		$('#pgd-rp-quality-kpis').html(
			kpiCard('Thiếu thông tin', fmtNum(s.missingCount), 'Thiếu ảnh, mô tả, MST hoặc tọa độ', s.missingCount > 0 ? 'is-amber' : 'is-emerald') +
			kpiCard('Chưa xác minh / Chờ duyệt', fmtNum(s.unverifiedCount), 'Tin bài, địa điểm, ấp/thôn, phản ánh', s.unverifiedCount > 0 ? 'is-amber' : 'is-emerald') +
			kpiCard('Chưa cập nhật / Quá hạn', fmtNum(s.staleCount), 'Dự án >90 ngày, phản ánh quá hạn', s.staleCount > 0 ? 'is-red' : 'is-emerald') +
			kpiCard('Tổng mục cần rà soát', fmtNum(s.totalIssues), 'Trên toàn bộ phân hệ dữ liệu')
		);

		var rows = [];
		if (qualityFilter === 'all' || qualityFilter === 'missing') {
			(dq.missing || []).forEach(function (x) { rows.push($.extend({ type: 'missing', label: 'Thiếu thông tin' }, x)); });
		}
		if (qualityFilter === 'all' || qualityFilter === 'unverified') {
			(dq.unverified || []).forEach(function (x) { rows.push($.extend({ type: 'unverified', label: 'Chưa xác minh' }, x)); });
		}
		if (qualityFilter === 'all' || qualityFilter === 'stale') {
			(dq.stale || []).forEach(function (x) { rows.push($.extend({ type: 'stale', label: 'Chưa cập nhật' }, x)); });
		}

		$('#pgd-rp-quality-rows').html(rows.length ? rows.map(function (r, idx) {
			return '<tr>' +
				'<td>' + (idx + 1) + '</td>' +
				'<td><span class="pgd-rp-badge pgd-rp-badge-' + esc(r.type) + '">' + esc(r.label) + '</span></td>' +
				'<td><strong>' + esc(r.module) + '</strong></td>' +
				'<td>' + esc(r.title) + '</td>' +
				'<td>' + esc(r.issue) + '</td>' +
				'<td><a class="button button-small" href="' + esc(r.editUrl) + '">Kiểm tra</a></td>' +
				'</tr>';
		}).join('') : '<tr><td colspan="6">Không phát hiện dữ liệu thiếu sót theo bộ lọc hiện tại.</td></tr>');
	}

	function loadOverview() {
		var from = $('#pgd-rp-from').val();
		var to = $('#pgd-rp-to').val();
		$('#pgd-rp-loading').show();

		$.ajax({
			url: pgdReportConfig.restUrl,
			method: 'GET',
			data: { from: from, to: to },
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', pgdReportConfig.nonce);
			}
		}).done(function (res) {
			currentData = res && res.data ? res.data : null;
			if (!currentData) return;
			renderTraffic(currentData.traffic || {});
			renderArticles(currentData.articles || {});
			renderQuality(currentData.dataQuality || {});
		}).always(function () {
			$('#pgd-rp-loading').hide();
		});
	}

	function triggerExport(format) {
		var params = new URLSearchParams({
			action: 'pgd_export_report',
			_wpnonce: pgdReportConfig.exportNonce,
			report_type: $('#pgd-rp-exp-type').val() || 'summary',
			format: format,
			from: $('#pgd-rp-from').val() || '',
			to: $('#pgd-rp-to').val() || '',
			unit: $('#pgd-rp-exp-unit').val() || 'UBND Xã Phú Giáo'
		});
		var url = pgdReportConfig.exportUrl + '?' + params.toString();
		if (format === 'pdf') {
			window.open(url, '_blank');
		} else {
			window.location.href = url;
		}
	}

	$(function () {
		$('.pgd-rp-tab').on('click', function () {
			var tab = $(this).data('tab');
			$('.pgd-rp-tab').removeClass('is-active');
			$(this).addClass('is-active');
			$('.pgd-rp-panel').removeClass('is-active');
			$('.pgd-rp-panel[data-panel="' + tab + '"]').addClass('is-active');
		});

		$('.pgd-rp-q-filters .button').on('click', function () {
			$('.pgd-rp-q-filters .button').removeClass('is-active');
			$(this).addClass('is-active');
			qualityFilter = $(this).data('qfilter');
			if (currentData && currentData.dataQuality) {
				renderQuality(currentData.dataQuality);
			}
		});

		$('#pgd-rp-apply').on('click', loadOverview);
		$('#pgd-rp-btn-excel').on('click', function () { triggerExport('excel'); });
		$('#pgd-rp-btn-pdf').on('click', function () { triggerExport('pdf'); });

		loadOverview();
	});
})(jQuery);
