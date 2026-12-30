(function ($) {
	'use strict';

	const cfg = window.pgdAdminThemeConfig || {};

	function injectSidebarBrand() {
		const $wrap = $('#adminmenuwrap');
		if (!$wrap.length || $('#pgd-sidebar-brand').length) {
			return;
		}
		const logoHtml = cfg.logoUrl
			? `<img class="pgd-sidebar-brand-logo" src="${cfg.logoUrl}" alt="${cfg.brandTitle || 'Phú Giáo Admin'}" />`
			: `<span class="pgd-sidebar-brand-fallback" aria-hidden="true">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
				</svg>
			</span>`;
		const brandHtml = `
			<a id="pgd-sidebar-brand" class="pgd-sidebar-brand" href="${cfg.homeUrl || '/wp-admin/'}">
				${logoHtml}
				<span class="pgd-sidebar-brand-text">
					<span class="pgd-sidebar-brand-title">${cfg.brandTitle || 'Phú Giáo Admin'}</span>
					<span class="pgd-sidebar-brand-sub">${cfg.brandSub || 'Ủy ban nhân dân xã Phú Giáo'}</span>
				</span>
			</a>
		`;
		$wrap.prepend(brandHtml);
	}

	function injectTopbarSearch() {
		const $root = $('#wp-admin-bar-root-default');
		if (!$root.length || $('#pgd-tb-search-item').length) {
			return;
		}
		const val = $('<div>').text(cfg.currentSearch || '').html();
		const ph = cfg.searchPlaceholder || 'Tìm kiếm ...';
		const action = cfg.searchUrl || '/wp-admin/edit.php';
		const searchHtml = `
			<li id="pgd-tb-search-item" role="group">
				<form class="pgd-tb-search-form" method="get" action="${action}">
					<span class="pgd-tb-search-icon" aria-hidden="true">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="11" cy="11" r="8"></circle>
							<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
						</svg>
					</span>
					<input type="search" name="s" class="pgd-tb-search-input" value="${val}" placeholder="${ph}" aria-label="Tìm kiếm bài viết" />
				</form>
			</li>
		`;
		$root.prepend(searchHtml);
	}

	function markPendingCommentsDot() {
		if (Number(cfg.pendingComments) > 0) {
			$('#wp-admin-bar-comments').addClass('pgd-has-pending');
		}
	}

	function enhanceHeaderBar() {
		const $wrap = $('#wpbody-content > .wrap').first();
		if (!$wrap.length || $wrap.find('> .pgd-admin-header-bar').length) {
			return;
		}
		const $h1 = $wrap.find('> h1').first();
		if (!$h1.length) {
			return;
		}
		const $actions = $wrap.find('> .page-title-action');
		const $bar = $('<div class="pgd-admin-header-bar"></div>');
		const $left = $('<div class="pgd-admin-header-left"></div>');
		const $right = $('<div class="pgd-admin-header-right"></div>');

		$h1.before($bar);
		$left.append($h1);

		if ($('body').hasClass('edit-php') && $('body').hasClass('post-type-post')) {
			$h1.text('Danh sách bài viết');
			$left.append('<p class="pgd-admin-subtitle">Quản lý bài viết</p>');
			$actions.first().html(
				'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg><span>Thêm mới bài viết</span>'
			);
		}

		if ($actions.length) {
			$right.append($actions);
		}
		$bar.append($left);
		if ($right.children().length) {
			$bar.append($right);
		}
	}

	function exportTableCsv($table) {
		const rows = [];
		$table.find('thead tr th, thead tr td').each(function () {
			// build header below
		});
		const headers = [];
		$table.find('thead tr').first().children().each(function () {
			const $c = $(this);
			if ($c.hasClass('check-column') || $c.hasClass('column-pgd_actions')) return;
			headers.push('"' + $c.text().replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"');
		});
		rows.push(headers.join(','));
		$table.find('tbody tr').each(function () {
			const $tr = $(this);
			if ($tr.hasClass('no-items')) return;
			const cols = [];
			$tr.children().each(function () {
				const $c = $(this);
				if ($c.hasClass('check-column') || $c.hasClass('column-pgd_actions')) return;
				const txt = $c.clone().find('.row-actions').remove().end().text().replace(/\s+/g, ' ').trim();
				cols.push('"' + txt.replace(/"/g, '""') + '"');
			});
			if (cols.length) rows.push(cols.join(','));
		});
		const csv = '\uFEFF' + rows.join('\r\n');
		const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url;
		a.download = 'danh-sach-bai-viet.csv';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
	}

	function enhancePostsListToFigma() {
		if (!$('body').hasClass('edit-php') || !$('body').hasClass('post-type-post')) {
			return;
		}
		const $form = $('#posts-filter');
		const $table = $form.find('table.wp-list-table').first();
		if (!$form.length || !$table.length || $form.find('.pgd-figma-table-card').length) {
			return;
		}

		// Clean native pipe text inside status filter tabs
		$('.wrap > ul.subsubsub li').each(function () {
			$(this).contents().filter(function () { return this.nodeType === 3; }).remove();
		});

		const $topNav = $form.find('.tablenav.top');
		const $botNav = $form.find('.tablenav.bottom');
		const $searchBox = $form.find('p.search-box').first();
		const $searchInput = $searchBox.find('#post-search-input');
		if ($searchInput.length) {
			$searchInput.attr('placeholder', 'Tìm kiếm');
		}

		const $typeSel = $topNav.find('select[name="pgd_content_type"]').first();
		const $catSel = $topNav.find('select[name="cat"]').first();
		if ($typeSel.length) {
			$typeSel.find('option[value=""]').text('Loại tin');
		}
		if ($catSel.length) {
			$catSel.find('option[value="0"]').text('Danh mục');
		}

		const $card = $('<div class="pgd-figma-table-card"></div>');
		const $toolbar = $('<div class="pgd-figma-toolbar"></div>');
		const $left = $('<div class="pgd-figma-toolbar-left"></div>');
		const $right = $('<div class="pgd-figma-toolbar-right"></div>');

		if ($searchBox.length) {
			$left.append($searchBox);
		}
		if ($typeSel.length) {
			$typeSel.on('change', () => $form.trigger('submit'));
			$left.append($typeSel);
		}
		if ($catSel.length) {
			$catSel.on('change', () => $form.trigger('submit'));
			$left.append($catSel);
		}

		const refreshIcon = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>';
		const historyIcon = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>';
		const exportIcon = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>';

		const $refreshBtn = $('<button type="button" class="pgd-toolbar-icon-btn" title="Làm mới danh sách" aria-label="Làm mới"></button>').html(refreshIcon).on('click', () => window.location.reload());
		const $historyBtn = $('<a class="pgd-toolbar-icon-btn" title="Lịch sử chỉnh sửa" aria-label="Lịch sử chỉnh sửa"></a>').attr('href', cfg.revisionsUrl || 'edit.php?page=pgd-article-revisions').html(historyIcon);
		const $exportBtn = $('<button type="button" class="pgd-toolbar-icon-btn" title="Xuất CSV" aria-label="Xuất CSV"></button>').html(exportIcon).on('click', () => exportTableCsv($table));
		$right.append($refreshBtn, $historyBtn, $exportBtn);
		$toolbar.append($left, $right);

		// Move Bulk Actions into a contextual bar shown only when rows are selected
		const $bulkBar = $('<div class="pgd-figma-bulk-bar"></div>');
		const $bulkActions = $topNav.find('.bulkactions').first();
		const $bulkCount = $('<span class="pgd-bulk-count" style="font-weight:600;"></span>');
		if ($bulkActions.length) {
			$bulkBar.append($bulkCount, $bulkActions);
		}

		// Wrap table inside horizontal scroll container
		const $scroll = $('<div class="pgd-figma-table-scroll"></div>');
		$table.before($card);
		$card.append($toolbar, $bulkBar, $scroll);
		$scroll.append($table);
		if ($topNav.length) {
			$card.append($topNav);
		}
		if ($botNav.length) {
			$card.append($botNav);
		}

		const updateBulkBar = () => {
			const cnt = $table.find('tbody th.check-column input[type="checkbox"]:checked').length;
			if (cnt > 0) {
				$bulkCount.text(`Đã chọn ${cnt} bài viết:`);
				$bulkBar.addClass('is-visible');
			} else {
				$bulkBar.removeClass('is-visible');
			}
		};
		$form.on('change', 'th.check-column input[type="checkbox"], #cb-select-all-1, #cb-select-all-2', () => {
			setTimeout(updateBulkBar, 10);
		});

		// Build exact Figma pagination footer (node 3072:10766)
		const $pagesSrc = $botNav.find('.tablenav-pages').first();
		$card.append(buildFigmaPagination($pagesSrc, $table, {
			perPage: cfg.perPage || 10,
			perPageOption: 'edit_post_per_page',
		}));
	}

	function buildFigmaPagination($pagesSrc, $table, options) {
		const opts = options || {};
		const dispText = ($pagesSrc.find('.displaying-num').text() || '').replace(/[^\d]/g, '');
		const rowCount = $table.find('tbody tr').not('.no-items').length;
		const totalItems = dispText ? Number(dispText) : rowCount;
		const perPage = Number(opts.perPage) || Number(cfg.perPage) || 20;
		const curPage = Math.max(1, Number($pagesSrc.find('.current-page').val()) || Number(cfg.paged) || 1);
		const totalPages = Math.max(1, Number($pagesSrc.find('.total-pages').text().replace(/[^\d]/g, '')) || Math.ceil(totalItems / Math.max(1, perPage)));
		const startIdx = totalItems === 0 ? 0 : (curPage - 1) * perPage + 1;
		const endIdx = totalItems === 0 ? 0 : Math.min(totalItems, startIdx + Math.max(0, rowCount - 1));

		const makeNavBtn = (selector, svg, label) => {
			const $link = $pagesSrc.find('a' + selector).first();
			if ($link.length) {
				return $(`<a class="pgd-pag-btn" title="${label}" aria-label="${label}"></a>`).attr('href', $link.attr('href')).html(svg);
			}
			return $(`<span class="pgd-pag-btn is-disabled" aria-disabled="true" title="${label}"></span>`).html(svg);
		};

		const firstSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>';
		const prevSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
		const nextSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
		const lastSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 17 5-5-5-5"/><path d="m13 17 5-5-5-5"/></svg>';

		const $pag = $('<div class="pgd-figma-pagination"></div>');
		$pag.append(`<div class="pgd-figma-pag-info">Hiển thị ${startIdx} – ${endIdx} / ${totalItems} bản ghi</div>`);

		const $pagRight = $('<div class="pgd-figma-pag-right"></div>');
		const $ppWrap = $('<div class="pgd-figma-pag-perpage"></div>');
		const ppOption = opts.perPageOption !== undefined ? opts.perPageOption : (cfg.perPageOption || 'edit_post_per_page');
		if (ppOption) {
			const $ppSel = $('<select class="pgd-per-page-select" aria-label="Số bản ghi mỗi trang"></select>');
			const choices = [10, 20, 50, 100];
			if (choices.indexOf(perPage) === -1 && perPage > 0) {
				choices.push(perPage);
				choices.sort((a, b) => a - b);
			}
			choices.forEach((n) => {
				$ppSel.append(`<option value="${n}" ${n === perPage ? 'selected' : ''}>${n}</option>`);
			});
			$ppSel.on('change', function () {
				const val = Number($(this).val()) || 20;
				const action = ppOption === 'edit_post_per_page' ? 'pgd_set_posts_per_page' : 'pgd_set_screen_per_page';
				$.post(cfg.ajaxUrl || ajaxurl, {
					action: action,
					option: ppOption,
					nonce: cfg.perPageNonce || '',
					per_page: val,
				}).always(() => {
					const url = new URL(window.location.href);
					url.searchParams.delete('paged');
					window.location.href = url.toString();
				});
			});
			$ppWrap.append($ppSel);
		}
		$ppWrap.append(`<span>/ ${totalPages} trang</span>`);

		const $btns = $('<div class="pgd-figma-pag-btns"></div>');
		$btns.append(
			makeNavBtn('.first-page', firstSvg, 'Trang đầu'),
			makeNavBtn('.prev-page', prevSvg, 'Trang trước'),
			makeNavBtn('.next-page', nextSvg, 'Trang sau'),
			makeNavBtn('.last-page', lastSvg, 'Trang cuối')
		);

		$pagRight.append($ppWrap, $btns);
		$pag.append($pagRight);
		return $pag;
	}

	function enhanceCoreListTablesToFigma() {
		const $body = $('body');
		const isCoreList = $body.hasClass('upload-php')
			|| $body.hasClass('edit-comments-php')
			|| $body.hasClass('edit-tags-php')
			|| $body.hasClass('users-php')
			|| $body.hasClass('plugins-php')
			|| ($body.hasClass('edit-php') && !$body.hasClass('post-type-post'));
		if (!isCoreList) {
			return;
		}
		const $table = $('#wpbody-content > .wrap table.wp-list-table').first();
		if (!$table.length || $table.closest('.pgd-figma-table-card, .pgd-generic-list-card').length) {
			return;
		}
		const $form = $table.closest('form');
		if (!$form.length) {
			return;
		}

		// Clean native pipe separators inside subsubsub status tabs
		$('#wpbody-content > .wrap ul.subsubsub li').each(function () {
			$(this).contents().filter(function () { return this.nodeType === 3; }).remove();
		});

		const $topNav = $form.find('.tablenav.top').first();
		const $botNav = $form.find('.tablenav.bottom').first();
		const $pagesSrc = $botNav.find('.tablenav-pages').first().length
			? $botNav.find('.tablenav-pages').first()
			: $topNav.find('.tablenav-pages').first();

		// Remove top pagination text/buttons directly from DOM (keep hidden copy via bottom/source)
		if ($topNav.length) {
			$topNav.find('.tablenav-pages').hide();
		}

		const $card = $('<div class="pgd-generic-list-card"></div>');
		const $searchBox = $form.find('p.search-box').first();
		if ($searchBox.length) {
			const $searchSlot = $('<div class="pgd-generic-search-slot"></div>');
			$searchBox.find('input[type="search"]').attr('placeholder', 'Tìm kiếm');
			$searchSlot.append($searchBox);
			$card.append($searchSlot);
		}

		$table.before($card);
		if ($topNav.length) {
			$card.append($topNav);
		}
		const $scroll = $('<div class="pgd-figma-table-scroll"></div>');
		$scroll.append($table);
		$card.append($scroll);
		if ($botNav.length) {
			$card.append($botNav);
		}

		$card.append(buildFigmaPagination($pagesSrc, $table, {
			perPage: cfg.perPage,
			perPageOption: cfg.perPageOption,
		}));
	}

	function enhanceMediaScreenToFigma() {
		if (!$('body').hasClass('upload-php')) {
			return;
		}
		const $bar = $('#wpbody-content > .wrap > .pgd-admin-header-bar').first();
		if (!$bar.length || $bar.data('pgdMediaReady')) {
			return;
		}
		$bar.data('pgdMediaReady', 1);
		const $h1 = $bar.find('h1').first();
		if ($h1.length) {
			$h1.text('Tất cả tệp tin');
			if (!$bar.find('.pgd-admin-subtitle').length) {
				$h1.after('<p class="pgd-admin-subtitle">Quản lý toàn bộ tệp tin của trang web</p>');
			}
		}
		const $cta = $bar.find('.page-title-action').first();
		if ($cta.length && !$cta.find('svg').length) {
			$cta.html(
				'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg><span>Tải tệp lên</span>'
			);
		}
	}

	function enhancePostEditorToFigma() {
		const $body = $('body');
		const isEditor = ($body.hasClass('post-php') || $body.hasClass('post-new-php'))
			&& ($body.hasClass('post-type-post') || $body.hasClass('post-type-page'));
		if (!isEditor) {
			return;
		}
		const $wrap = $('#wpbody-content > .wrap').first();
		if (!$wrap.length || $wrap.find('.pgd-editor-topbar').length) {
			return;
		}
		const $oldBar = $wrap.find('> .pgd-admin-header-bar').first();
		const $h1 = $oldBar.find('h1').first();
		const isNew = $body.hasClass('post-new-php');
		const isPage = $body.hasClass('post-type-page');
		const titleText = ($h1.text() || '').trim() || (isPage ? (isNew ? 'Thêm mới trang' : 'Chỉnh sửa trang') : (isNew ? 'Thêm mới bài viết' : 'Chỉnh sửa bài viết'));
		const backUrl = isPage ? 'edit.php?post_type=page' : 'edit.php';
		const submitLabel = isNew ? 'Xuất bản' : 'Lưu chỉnh sửa';

		const backSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>';
		const $topbar = $(`
			<div class="pgd-editor-topbar">
				<div class="pgd-editor-topbar-left">
					<a class="pgd-editor-back-btn" href="${backUrl}" title="Quay lại danh sách" aria-label="Quay lại">${backSvg}</a>
					<h1 class="pgd-editor-topbar-title"></h1>
				</div>
				<div class="pgd-editor-topbar-actions">
					<a class="pgd-editor-btn-cancel" href="${backUrl}">Huỷ</a>
					<button type="button" class="pgd-editor-btn-submit">${submitLabel}</button>
				</div>
			</div>
		`);
		$topbar.find('.pgd-editor-topbar-title').text(titleText);
		$topbar.find('.pgd-editor-btn-submit').on('click', function () {
			const $pub = $('#publish');
			if ($pub.length) {
				$pub.trigger('click');
			}
		});

		if ($oldBar.length) {
			$oldBar.addClass('pgd-editor-replaced').after($topbar);
		} else {
			$wrap.prepend($topbar);
		}

		// Wrap #titlediv + #postdivrich into one unified Figma white card
		const $titlediv = $('#titlediv');
		const $rich = $('#postdivrich');
		if ($titlediv.length && $rich.length && !$titlediv.parent().hasClass('pgd-editor-main-card')) {
			const $card = $('<div class="pgd-editor-main-card"></div>');
			$titlediv.before($card);
			$card.append($titlediv, $rich);
		}
	}

	function initFigmaDeleteConfirm() {
		if (document.getElementById('pgd-delete-confirm-modal')) {
			return;
		}
		const trashSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>';
		const xSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
		const $modal = $(`
			<div id="pgd-delete-confirm-modal" class="pgd-popconfirm-overlay" role="dialog" aria-modal="true" aria-labelledby="pgd-pc-title">
				<div class="pgd-popconfirm-box">
					<button type="button" class="pgd-popconfirm-close" aria-label="Đóng">${xSvg}</button>
					<div class="pgd-popconfirm-body">
						<span class="pgd-popconfirm-icon" aria-hidden="true">${trashSvg}</span>
						<div class="pgd-popconfirm-text">
							<h3 id="pgd-pc-title">Xác nhận xoá bản ghi bài viết</h3>
							<p id="pgd-pc-desc"></p>
						</div>
					</div>
					<div class="pgd-popconfirm-divider"></div>
					<div class="pgd-popconfirm-actions">
						<button type="button" class="pgd-popconfirm-cancel">Huỷ</button>
						<button type="button" class="pgd-popconfirm-confirm">Xác nhận</button>
					</div>
				</div>
			</div>
		`).appendTo('body');

		let pendingUrl = '';
		const closeModal = () => {
			pendingUrl = '';
			$modal.removeClass('is-open');
		};
		$modal.on('click', '.pgd-popconfirm-close, .pgd-popconfirm-cancel', closeModal);
		$modal.on('click', function (e) {
			if (e.target === $modal[0]) closeModal();
		});
		$modal.on('click', '.pgd-popconfirm-confirm', function () {
			if (pendingUrl) {
				window.location.href = pendingUrl;
			}
		});
		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $modal.hasClass('is-open')) {
				closeModal();
			}
		});
		$(document).on('click', '.pgd-icon-btn.is-delete', function (e) {
			const href = $(this).attr('href');
			if (!href || href === '#') {
				return;
			}
			e.preventDefault();
			pendingUrl = href;
			const mode = $(this).attr('data-confirm-mode') || 'trash';
			const $tr = $(this).closest('tr');
			const title = ($(this).attr('data-title') || $tr.find('.row-title').first().text() || 'bài viết này').trim();
			const $desc = $modal.find('#pgd-pc-desc').empty();
			if (mode === 'permanent') {
				$modal.find('#pgd-pc-title').text('Xác nhận xóa vĩnh viễn bài viết');
				$desc.append(document.createTextNode('Bạn xác nhận xóa vĩnh viễn bản ghi bài viết '));
			} else {
				$modal.find('#pgd-pc-title').text('Xác nhận xoá bản ghi bài viết');
				$desc.append(document.createTextNode('Bạn xác nhận xóa bản ghi bài viết '));
			}
			$desc.append($('<strong></strong>').text(`“${title}”`)).append(document.createTextNode('?'));
			$modal.addClass('is-open');
		});
	}

	function enhancePostTableIconActions() {
		enhancePostsListToFigma();
		enhanceCoreListTablesToFigma();
		enhanceMediaScreenToFigma();
		enhancePostEditorToFigma();
		initFigmaDeleteConfirm();
	}

	function safeRun(label, fn) {
		try {
			fn();
		} catch (err) {
			if (window.console && console.error) {
				console.error('[PGD Admin Theme] ' + label + ':', err);
			}
		}
	}

	function initSidebarAccordion() {
		const menuEl = document.getElementById('adminmenu');
		if (!menuEl || menuEl.dataset.pgdAccordionReady === '1') {
			return;
		}
		menuEl.dataset.pgdAccordionReady = '1';

		// Tắt transition lúc khởi tạo để menu đang active mở sẵn không bị nháy
		menuEl.classList.add('pgd-no-anim');

		const items = Array.prototype.filter.call(menuEl.children, function (el) {
			return el.classList && el.classList.contains('wp-has-submenu');
		});
		items.forEach(function (li) {
			const sub = Array.prototype.find.call(li.children, function (el) {
				return el.classList && el.classList.contains('wp-submenu');
			});
			const topLink = Array.prototype.find.call(li.children, function (el) {
				return el.tagName === 'A' && el.classList.contains('menu-top');
			});
			if (!sub || !topLink) {
				return;
			}
			// Bọc ul.wp-submenu vào CSS Grid wrapper để animation đóng/mở mượt 60fps
			if (!sub.parentElement || !sub.parentElement.classList.contains('pgd-sub-collapse-inner')) {
				const outer = document.createElement('div');
				outer.className = 'pgd-sub-collapse';
				const inner = document.createElement('div');
				inner.className = 'pgd-sub-collapse-inner';
				sub.parentNode.insertBefore(outer, sub);
				inner.appendChild(sub);
				outer.appendChild(inner);
			}
			sub.removeAttribute('style');

			const isCurrent = li.classList.contains('wp-has-current-submenu');
			li.classList.toggle('pgd-sub-open', isCurrent);
			li.classList.remove('opensub');
			topLink.setAttribute('aria-expanded', isCurrent ? 'true' : 'false');

			li.addEventListener('mouseleave', function () {
				if (!document.body.classList.contains('folded')) {
					li.classList.remove('opensub');
				}
			});
		});

		const raf = window.requestAnimationFrame || function (cb) { return window.setTimeout(cb, 16); };
		raf(function () {
			raf(function () {
				menuEl.classList.remove('pgd-no-anim');
			});
		});

		// Capture-phase listener: luôn chạy trước WP core, đóng toàn bộ menu khác và không nhảy trang
		menuEl.addEventListener(
			'click',
			function (e) {
				if (document.body.classList.contains('folded')) {
					return;
				}
				const target = e.target && e.target.closest ? e.target : (e.target ? e.target.parentElement : null);
				const topLink = target && target.closest ? target.closest('a.menu-top') : null;
				if (!topLink || !menuEl.contains(topLink)) {
					return;
				}
				const li = topLink.parentElement;
				if (!li || li.parentElement !== menuEl || !li.classList.contains('wp-has-submenu')) {
					return;
				}
				const sub = li.querySelector('ul.wp-submenu');
				if (!sub) {
					return;
				}

				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();

				const willOpen = !li.classList.contains('pgd-sub-open');

				// Đóng tất cả các menu khác đang mở sẵn (single-open accordion)
				items.forEach(function (other) {
					if (other === li) {
						return;
					}
					other.classList.remove('pgd-sub-open', 'opensub');
					const otherLink = Array.prototype.find.call(other.children, function (el) {
						return el.tagName === 'A' && el.classList.contains('menu-top');
					});
					if (otherLink) {
						otherLink.setAttribute('aria-expanded', 'false');
					}
					const otherSub = other.querySelector('ul.wp-submenu');
					if (otherSub) {
						otherSub.removeAttribute('style');
					}
				});

				sub.removeAttribute('style');
				li.classList.toggle('pgd-sub-open', willOpen);
				li.classList.remove('opensub');
				topLink.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			},
			true
		);
	}

	function bootstrapUI() {
		safeRun('initSidebarAccordion', initSidebarAccordion);
		safeRun('injectSidebarBrand', injectSidebarBrand);
		safeRun('injectTopbarSearch', injectTopbarSearch);
		safeRun('markPendingCommentsDot', markPendingCommentsDot);
		safeRun('enhanceHeaderBar', enhanceHeaderBar);
		safeRun('enhancePostTableIconActions', enhancePostTableIconActions);
		if (document.body) {
			document.body.classList.add('pgd-ui-ready');
			const raf = window.requestAnimationFrame || function (cb) { return window.setTimeout(cb, 16); };
			raf(function () {
				raf(function () {
					document.body.classList.add('pgd-motion-ready');
				});
			});
		}
	}

	// Chạy đồng bộ ngay khi nạp ở footer (DOM đã parse xong) để triệt tiêu FOUC / giật layout
	bootstrapUI();

	$(function () {
		bootstrapUI();
	});
})(jQuery);
