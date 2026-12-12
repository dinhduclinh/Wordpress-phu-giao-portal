(function ($) {
	'use strict';

	var currentData = null;
	var qualityFilter = 'all';
	var charts = {};
	var tablePages = {};
	var activeSection = (window.pgdReportConfig && window.pgdReportConfig.section) || 'traffic';

	// Native WordPress admin palette
	var PALETTE = [
		'#2271b1', // WP Blue
		'#00a32a', // WP Green
		'#dba617', // WP Amber
		'#8c5e58',
		'#d63638', // WP Red
		'#3582c4',
		'#007cba',
		'#646970'
	];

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

	function decodeHtml(str) {
		var txt = document.createElement('textarea');
		txt.innerHTML = String(str == null ? '' : str);
		return txt.value;
	}

	function shortLabel(text, maxLen) {
		var s = decodeHtml(text).trim();
		if (s.length <= maxLen) return s;
		return s.slice(0, maxLen - 1) + '…';
	}

	function kpiCard(label, value, sub, tone) {
		return '<div class="pgd-rp-kpi ' + (tone || '') + '">' +
			'<div class="pgd-rp-kpi-label">' + esc(label) + '</div>' +
			'<div class="pgd-rp-kpi-val">' + esc(value) + '</div>' +
			(sub ? '<div class="pgd-rp-kpi-sub">' + esc(sub) + '</div>' : '') +
			'</div>';
	}

	function renderPaginatedTable(opts) {
		var key = opts.key;
		var items = opts.items || [];
		var pageSize = opts.pageSize || 10;
		var $tbody = $('#' + opts.tbodyId);
		var $pager = $('#' + opts.pagerId);
		if (!$tbody.length) return;

		var total = items.length;
		if (!total) {
			$tbody.html('<tr><td colspan="' + opts.colspan + '">' + esc(opts.emptyText) + '</td></tr>');
			$pager.empty();
			return;
		}

		var totalPages = Math.max(1, Math.ceil(total / pageSize));
		var page = tablePages[key] || 1;
		if (page > totalPages) page = totalPages;
		if (page < 1) page = 1;
		tablePages[key] = page;

		var start = (page - 1) * pageSize;
		var slice = items.slice(start, start + pageSize);
		$tbody.html(slice.map(function (item, i) {
			return opts.renderRow(item, start + i);
		}).join(''));

		if (totalPages <= 1) {
			$pager.html('<div class="tablenav-pages one-page"><span class="displaying-num">' + fmtNum(total) + ' mục</span></div>');
			return;
		}

		var isFirst = page <= 1;
		var isLast = page >= totalPages;
		var html = '<div class="tablenav-pages">' +
			'<span class="displaying-num">' + fmtNum(total) + ' mục</span>' +
			'<span class="pagination-links">' +
			'<button type="button" class="tablenav-pages-navspan button" data-page="1"' + (isFirst ? ' disabled' : '') + ' title="Trang đầu">&laquo;</button>' +
			'<button type="button" class="tablenav-pages-navspan button" data-page="' + (page - 1) + '"' + (isFirst ? ' disabled' : '') + ' title="Trang trước">&lsaquo;</button>' +
			'<span class="paging-input"><strong>' + page + '</strong> / ' + totalPages + '</span>' +
			'<button type="button" class="tablenav-pages-navspan button" data-page="' + (page + 1) + '"' + (isLast ? ' disabled' : '') + ' title="Trang sau">&rsaquo;</button>' +
			'<button type="button" class="tablenav-pages-navspan button" data-page="' + totalPages + '"' + (isLast ? ' disabled' : '') + ' title="Trang cuối">&raquo;</button>' +
			'</span></div>';

		$pager.html(html);
		$pager.find('button[data-page]').on('click', function () {
			var target = parseInt($(this).data('page'), 10);
			if (!isNaN(target) && target >= 1 && target <= totalPages) {
				tablePages[key] = target;
				renderPaginatedTable(opts);
			}
		});
	}

	function destroyChart(key) {
		if (charts[key]) {
			charts[key].destroy();
			delete charts[key];
		}
	}

	function mountChart(key, canvasId, emptyId, hasData, configFactory) {
		destroyChart(key);
		var $canvas = $('#' + canvasId);
		var $empty = $('#' + emptyId);
		if (!$canvas.length) return;
		if (!hasData || typeof window.Chart === 'undefined') {
			$canvas.hide();
			$empty.show();
			return;
		}
		$empty.hide();
		$canvas.show();
		var ctx = $canvas[0].getContext('2d');
		charts[key] = new window.Chart(ctx, configFactory(ctx));
	}

	function baseChartOptions(extra) {
		return $.extend(true, {
			responsive: true,
			maintainAspectRatio: false,
			plugins: {
				legend: {
					labels: {
						boxWidth: 12,
						padding: 12,
						color: '#1d2327',
						font: { family: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif', size: 12 }
					}
				},
				tooltip: {
					backgroundColor: 'rgba(29, 35, 39, 0.94)',
					padding: 9,
					cornerRadius: 4,
					titleFont: { size: 12, weight: 'bold' },
					bodyFont: { size: 12 }
				}
			}
		}, extra || {});
	}

	function renderTraffic(t) {
		$('#pgd-rp-traffic-kpis').html(
			kpiCard('Tổng lượt truy cập (kỳ)', fmtNum(t.totalVisits), 'Ghi nhận từ cổng thông tin', 'is-primary') +
			kpiCard('Phiên truy cập duy nhất', fmtNum(t.uniqueVisitors), 'Theo thiết bị / trình duyệt trong ngày') +
			kpiCard('Trung bình lượt / ngày', fmtNum(t.avgDailyVisits), 'Trong khoảng thời gian đã chọn') +
			kpiCard('Tổng lượt đọc tin bài', fmtNum(t.totalArticleViews), 'Cộng dồn toàn bộ tin bài đã xuất bản', 'is-success')
		);

		var daily = t.daily || [];
		mountChart('trafficDaily', 'pgd-chart-traffic-daily', 'pgd-empty-traffic-daily', daily.length > 0, function (ctx) {
			var grad = ctx.createLinearGradient(0, 0, 0, 250);
			grad.addColorStop(0, 'rgba(34, 113, 177, 0.22)');
			grad.addColorStop(1, 'rgba(34, 113, 177, 0.01)');

			return {
				type: 'line',
				data: {
					labels: daily.map(function (d) { return d.date.slice(5).split('-').reverse().join('/'); }),
					datasets: [
						{
							label: 'Lượt truy cập',
							data: daily.map(function (d) { return d.visits; }),
							borderColor: '#2271b1',
							backgroundColor: grad,
							borderWidth: 2,
							fill: true,
							tension: 0.28,
							pointRadius: 3,
							pointHoverRadius: 5,
							pointBackgroundColor: '#2271b1'
						},
						{
							label: 'Phiên duy nhất',
							data: daily.map(function (d) { return d.visitors; }),
							borderColor: '#00a32a',
							backgroundColor: 'transparent',
							borderWidth: 2,
							borderDash: [5, 4],
							fill: false,
							tension: 0.28,
							pointRadius: 2.5,
							pointHoverRadius: 5,
							pointBackgroundColor: '#00a32a'
						}
					]
				},
				options: baseChartOptions({
					interaction: { mode: 'index', intersect: false },
					scales: {
						y: { beginAtZero: true, ticks: { precision: 0, color: '#50575e' }, grid: { color: '#f0f0f1' } },
						x: { ticks: { color: '#50575e', maxRotation: 0, autoSkip: true }, grid: { display: false } }
					}
				})
			};
		});

		var pages = t.topPages || [];
		var topPagesSlice = pages.slice(0, 6);
		var fullPageLabels = topPagesSlice.map(function (p) { return decodeHtml(p.title || p.path); });
		mountChart('trafficPages', 'pgd-chart-traffic-pages', 'pgd-empty-traffic-pages', topPagesSlice.length > 0, function () {
			return {
				type: 'doughnut',
				data: {
					labels: topPagesSlice.map(function (p) { return shortLabel(p.title || p.path, 26); }),
					datasets: [{
						data: topPagesSlice.map(function (p) { return p.visits; }),
						backgroundColor: PALETTE.slice(0, topPagesSlice.length),
						borderWidth: 2,
						borderColor: '#ffffff'
					}]
				},
				options: baseChartOptions({
					cutout: '58%',
					plugins: {
						legend: { position: 'right' },
						tooltip: {
							callbacks: {
								title: function (items) {
									var idx = items && items[0] ? items[0].dataIndex : -1;
									return idx >= 0 ? fullPageLabels[idx] : '';
								},
								label: function (ctx) {
									var p = topPagesSlice[ctx.dataIndex];
									return ' ' + fmtNum(ctx.parsed) + ' lượt xem' + (p ? ' (' + p.path + ')' : '');
								}
							}
						}
					}
				})
			};
		});

		var arts = t.topArticles || [];
		var topArtsSlice = arts.slice(0, 6);
		var fullArtLabels = topArtsSlice.map(function (a) { return decodeHtml(a.title); });
		mountChart('trafficTopArticles', 'pgd-chart-traffic-top-articles', 'pgd-empty-traffic-top-articles', topArtsSlice.length > 0, function () {
			return {
				type: 'bar',
				data: {
					labels: topArtsSlice.map(function (a) { return shortLabel(a.title, 30); }),
					datasets: [{
						label: 'Lượt xem',
						data: topArtsSlice.map(function (a) { return a.views; }),
						backgroundColor: '#2271b1',
						hoverBackgroundColor: '#135e96',
						borderRadius: 3,
						maxBarThickness: 22
					}]
				},
				options: baseChartOptions({
					indexAxis: 'y',
					plugins: {
						legend: { display: false },
						tooltip: {
							callbacks: {
								title: function (items) {
									var idx = items && items[0] ? items[0].dataIndex : -1;
									return idx >= 0 ? fullArtLabels[idx] : '';
								},
								label: function (ctx) {
									return ' Lượt xem: ' + fmtNum(ctx.parsed.x);
								}
							}
						}
					},
					scales: {
						x: { beginAtZero: true, ticks: { precision: 0, color: '#50575e' }, grid: { color: '#f0f0f1' } },
						y: { ticks: { color: '#1d2327', font: { size: 11 } }, grid: { display: false } }
					}
				})
			};
		});

		renderPaginatedTable({
			key: 'topArticles',
			items: arts,
			pageSize: 10,
			tbodyId: 'pgd-rp-top-articles',
			pagerId: 'pgd-pager-top-articles',
			colspan: 4,
			emptyText: 'Chưa có bài viết nào được xuất bản.',
			renderRow: function (a, idx) {
				var fullTitle = decodeHtml(a.title);
				return '<tr><td>' + (idx + 1) + '</td><td><strong title="' + esc(fullTitle) + '"><a href="' + esc(a.editUrl) + '" title="' + esc(fullTitle) + '">' + esc(fullTitle) + '</a></strong></td><td>' + esc(a.category) + '</td><td><strong>' + fmtNum(a.views) + '</strong></td></tr>';
			}
		});

		renderPaginatedTable({
			key: 'topPages',
			items: pages,
			pageSize: 10,
			tbodyId: 'pgd-rp-top-pages',
			pagerId: 'pgd-pager-top-pages',
			colspan: 4,
			emptyText: 'Chưa ghi nhận lượt truy cập trang trong kỳ.',
			renderRow: function (p, idx) {
				var fullTitle = decodeHtml(p.title);
				return '<tr><td>' + (idx + 1) + '</td><td><strong title="' + esc(fullTitle) + '">' + esc(fullTitle) + '</strong><br><small style="color:#646970;" title="' + esc(p.path) + '">' + esc(p.path) + '</small></td><td><strong>' + fmtNum(p.visits) + '</strong></td><td>' + fmtNum(p.visitors) + '</td></tr>';
			}
		});
	}

	function renderArticles(a) {
		var s = a.summary || {};
		$('#pgd-rp-article-kpis').html(
			kpiCard('Tin bài đã đăng', fmtNum(s.published), 'Trong kỳ đã chọn: +' + fmtNum(s.rangePublished), 'is-primary') +
			kpiCard('Tin bài chờ duyệt', fmtNum(s.pending), 'Trong kỳ đã chọn: ' + fmtNum(s.rangePending), s.pending > 0 ? 'is-warning' : '') +
			kpiCard('Bản nháp', fmtNum(s.draft), 'Đang biên tập') +
			kpiCard('Hẹn giờ xuất bản', fmtNum(s.future), 'Thùng rác: ' + fmtNum(s.trash))
		);

		var statusTotal = (s.published || 0) + (s.pending || 0) + (s.draft || 0) + (s.future || 0) + (s.trash || 0);
		mountChart('articleStatus', 'pgd-chart-article-status', 'pgd-empty-article-status', statusTotal > 0, function () {
			return {
				type: 'doughnut',
				data: {
					labels: ['Đã đăng', 'Chờ duyệt', 'Bản nháp', 'Hẹn giờ', 'Thùng rác'],
					datasets: [{
						data: [s.published || 0, s.pending || 0, s.draft || 0, s.future || 0, s.trash || 0],
						backgroundColor: ['#2271b1', '#dba617', '#646970', '#00a32a', '#d63638'],
						borderWidth: 2,
						borderColor: '#ffffff'
					}]
				},
				options: baseChartOptions({
					cutout: '58%',
					plugins: { legend: { position: 'right' } }
				})
			};
		});

		var cats = a.byCategory || [];
		var activeCats = cats.filter(function (c) { return (c.published || 0) + (c.pending || 0) > 0; }).slice(0, 8);
		var fullCatLabels = activeCats.map(function (c) { return decodeHtml(c.name); });
		var hasCatPending = activeCats.some(function (c) { return (c.pending || 0) > 0; });
		mountChart('articleCategory', 'pgd-chart-article-category', 'pgd-empty-article-category', activeCats.length > 0, function () {
			var datasets = [
				{ label: 'Đã đăng', data: activeCats.map(function (c) { return c.published || 0; }), backgroundColor: '#2271b1', borderRadius: 3, maxBarThickness: 30 }
			];
			if (hasCatPending) {
				datasets.push({ label: 'Chờ duyệt', data: activeCats.map(function (c) { return c.pending || 0; }), backgroundColor: '#dba617', borderRadius: 3, maxBarThickness: 30 });
			}
			return {
				type: 'bar',
				data: {
					labels: activeCats.map(function (c) { return shortLabel(c.name, 18); }),
					datasets: datasets
				},
				options: baseChartOptions({
					plugins: {
						tooltip: {
							callbacks: {
								title: function (items) {
									var idx = items && items[0] ? items[0].dataIndex : -1;
									return idx >= 0 ? fullCatLabels[idx] : '';
								}
							}
						}
					},
					scales: {
						y: { beginAtZero: true, ticks: { precision: 0, color: '#50575e' }, grid: { color: '#f0f0f1' } },
						x: { ticks: { color: '#1d2327', font: { size: 11 } }, grid: { display: false } }
					}
				})
			};
		});

		var authors = a.byAuthor || [];
		var topAuthors = authors.slice(0, 8);
		var fullAuthorLabels = topAuthors.map(function (u) { return decodeHtml(u.name); });
		var hasAuthorPending = topAuthors.some(function (u) { return (u.pending || 0) > 0; });
		mountChart('articleAuthor', 'pgd-chart-article-author', 'pgd-empty-article-author', topAuthors.length > 0, function () {
			var datasets = [
				{ label: 'Bài đã đăng', data: topAuthors.map(function (u) { return u.published || 0; }), backgroundColor: '#2271b1', borderRadius: 3, maxBarThickness: 22 }
			];
			if (hasAuthorPending) {
				datasets.push({ label: 'Bài chờ duyệt', data: topAuthors.map(function (u) { return u.pending || 0; }), backgroundColor: '#dba617', borderRadius: 3, maxBarThickness: 22 });
			}
			return {
				type: 'bar',
				data: {
					labels: topAuthors.map(function (u) { return shortLabel(u.name, 24); }),
					datasets: datasets
				},
				options: baseChartOptions({
					indexAxis: 'y',
					plugins: {
						tooltip: {
							callbacks: {
								title: function (items) {
									var idx = items && items[0] ? items[0].dataIndex : -1;
									return idx >= 0 ? fullAuthorLabels[idx] : '';
								}
							}
						}
					},
					scales: {
						x: { beginAtZero: true, ticks: { precision: 0, color: '#50575e' }, grid: { color: '#f0f0f1' } },
						y: { ticks: { color: '#1d2327', font: { size: 12 } }, grid: { display: false } }
					}
				})
			};
		});

		renderPaginatedTable({
			key: 'catRows',
			items: cats,
			pageSize: 10,
			tbodyId: 'pgd-rp-cat-rows',
			pagerId: 'pgd-pager-cat-rows',
			colspan: 4,
			emptyText: 'Chưa có dữ liệu chuyên mục.',
			renderRow: function (c) {
				return '<tr><td><strong>' + esc(c.name) + '</strong></td><td>' + fmtNum(c.published) + '</td><td>' + fmtNum(c.pending) + '</td><td>' + fmtNum(c.views) + '</td></tr>';
			}
		});

		renderPaginatedTable({
			key: 'authorRows',
			items: authors,
			pageSize: 10,
			tbodyId: 'pgd-rp-author-rows',
			pagerId: 'pgd-pager-author-rows',
			colspan: 4,
			emptyText: 'Chưa có dữ liệu tác giả.',
			renderRow: function (u) {
				return '<tr><td><strong>' + esc(u.name) + '</strong></td><td>' + fmtNum(u.published) + '</td><td>' + fmtNum(u.pending) + '</td><td>' + fmtNum(u.views) + '</td></tr>';
			}
		});
	}

	function renderQuality(dq) {
		var s = dq.summary || {};
		$('#pgd-rp-quality-kpis').html(
			kpiCard('Thiếu thông tin', fmtNum(s.missingCount), 'Thiếu ảnh, mô tả, MST hoặc tọa độ', s.missingCount > 0 ? 'is-warning' : 'is-success') +
			kpiCard('Chưa xác minh / Chờ duyệt', fmtNum(s.unverifiedCount), 'Tin bài, địa điểm, ấp/thôn, phản ánh', s.unverifiedCount > 0 ? 'is-primary' : 'is-success') +
			kpiCard('Chưa cập nhật / Quá hạn', fmtNum(s.staleCount), 'Dự án >90 ngày, phản ánh quá hạn', s.staleCount > 0 ? 'is-danger' : 'is-success') +
			kpiCard('Tổng mục cần rà soát', fmtNum(s.totalIssues), 'Trên toàn bộ phân hệ dữ liệu')
		);

		$('#pgd-q-count-all').text('(' + fmtNum(s.totalIssues) + ')');
		$('#pgd-q-count-missing').text('(' + fmtNum(s.missingCount) + ')');
		$('#pgd-q-count-unverified').text('(' + fmtNum(s.unverifiedCount) + ')');
		$('#pgd-q-count-stale').text('(' + fmtNum(s.staleCount) + ')');

		var totalIssues = (s.missingCount || 0) + (s.unverifiedCount || 0) + (s.staleCount || 0);
		mountChart('qualityType', 'pgd-chart-quality-type', 'pgd-empty-quality-type', totalIssues > 0, function () {
			return {
				type: 'doughnut',
				data: {
					labels: ['Thiếu thông tin', 'Chưa xác minh / Chờ duyệt', 'Chưa cập nhật / Quá hạn'],
					datasets: [{
						data: [s.missingCount || 0, s.unverifiedCount || 0, s.staleCount || 0],
						backgroundColor: ['#dba617', '#2271b1', '#d63638'],
						borderWidth: 2,
						borderColor: '#ffffff'
					}]
				},
				options: baseChartOptions({
					cutout: '58%',
					plugins: { legend: { position: 'right' } }
				})
			};
		});

		var moduleMap = {};
		function addMod(list) {
			(list || []).forEach(function (item) {
				var mod = item.module || 'Khác';
				moduleMap[mod] = (moduleMap[mod] || 0) + 1;
			});
		}
		addMod(dq.missing);
		addMod(dq.unverified);
		addMod(dq.stale);

		var moduleEntries = Object.keys(moduleMap).map(function (k) {
			return { name: k, count: moduleMap[k] };
		}).sort(function (a, b) { return b.count - a.count; });

		mountChart('qualityModule', 'pgd-chart-quality-module', 'pgd-empty-quality-module', moduleEntries.length > 0, function () {
			return {
				type: 'bar',
				data: {
					labels: moduleEntries.map(function (m) { return m.name; }),
					datasets: [{
						label: 'Mục cần rà soát',
						data: moduleEntries.map(function (m) { return m.count; }),
						backgroundColor: moduleEntries.map(function (_, i) { return PALETTE[i % PALETTE.length]; }),
						borderRadius: 3,
						maxBarThickness: 24
					}]
				},
				options: baseChartOptions({
					indexAxis: 'y',
					plugins: { legend: { display: false } },
					scales: {
						x: { beginAtZero: true, ticks: { precision: 0, color: '#50575e' }, grid: { color: '#f0f0f1' } },
						y: { ticks: { color: '#1d2327', font: { size: 12 } }, grid: { display: false } }
					}
				})
			};
		});

		renderQualityTable(dq);
	}

	function renderQualityTable(dq) {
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

		renderPaginatedTable({
			key: 'qualityRows',
			items: rows,
			pageSize: 15,
			tbodyId: 'pgd-rp-quality-rows',
			pagerId: 'pgd-pager-quality-rows',
			colspan: 6,
			emptyText: 'Không phát hiện dữ liệu thiếu sót theo bộ lọc hiện tại.',
			renderRow: function (r, idx) {
				return '<tr>' +
					'<td>' + (idx + 1) + '</td>' +
					'<td><span class="pgd-rp-badge pgd-rp-badge-' + esc(r.type) + '">' + esc(r.label) + '</span></td>' +
					'<td><strong>' + esc(r.module) + '</strong></td>' +
					'<td>' + esc(r.title) + '</td>' +
					'<td>' + esc(r.issue) + '</td>' +
					'<td><a class="button button-small" href="' + esc(r.editUrl) + '">Kiểm tra</a></td>' +
					'</tr>';
			}
		});
	}

	function loadOverview() {
		if (activeSection === 'export') return;
		tablePages = {};
		var from = $('#pgd-rp-from').val() || pgdReportConfig.defaultFrom;
		var to = $('#pgd-rp-to').val() || pgdReportConfig.defaultTo;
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
			if (activeSection === 'traffic') {
				renderTraffic(currentData.traffic || {});
			} else if (activeSection === 'articles') {
				renderArticles(currentData.articles || {});
			} else if (activeSection === 'quality') {
				renderQuality(currentData.dataQuality || {});
			}
		}).always(function () {
			$('#pgd-rp-loading').hide();
		});
	}

	function formatDateYmd(dateObj) {
		var y = dateObj.getFullYear();
		var m = String(dateObj.getMonth() + 1).padStart(2, '0');
		var d = String(dateObj.getDate()).padStart(2, '0');
		return y + '-' + m + '-' + d;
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
		$('.pgd-rp-preset').on('click', function () {
			$('.pgd-rp-preset').removeClass('is-active');
			$(this).addClass('is-active');
			var mode = $(this).data('days');
			var today = new Date();
			var fromDate = new Date(today.getTime());
			if (mode === 'month') {
				fromDate = new Date(today.getFullYear(), today.getMonth(), 1);
			} else {
				var days = parseInt(mode, 10) || 30;
				fromDate.setDate(today.getDate() - (days - 1));
			}
			$('#pgd-rp-from').val(formatDateYmd(fromDate));
			$('#pgd-rp-to').val(formatDateYmd(today));
			loadOverview();
		});

		$('#pgd-rp-from, #pgd-rp-to').on('change', function () {
			$('.pgd-rp-preset').removeClass('is-active');
		});

		$('.pgd-rp-subsubsub a').on('click', function (e) {
			e.preventDefault();
			$('.pgd-rp-subsubsub a').removeClass('current');
			$(this).addClass('current');
			qualityFilter = $(this).data('qfilter');
			tablePages.qualityRows = 1;
			if (currentData && currentData.dataQuality) {
				renderQualityTable(currentData.dataQuality);
			}
		});

		$('#pgd-rp-apply').on('click', loadOverview);
		$('#pgd-rp-btn-excel').on('click', function () { triggerExport('excel'); });
		$('#pgd-rp-btn-pdf').on('click', function () { triggerExport('pdf'); });

		loadOverview();
	});
})(jQuery);
