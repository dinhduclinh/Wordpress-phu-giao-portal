(function ($) {
	'use strict';

	var allItems = [];
	var currentType = 'all';

	function esc(s) {
		return String(s == null ? '' : s)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function updateCounts() {
		var counts = { all: allItems.length, image: 0, video: 0, document: 0 };
		allItems.forEach(function (item) {
			if (counts[item.mediaType] !== undefined) counts[item.mediaType]++;
		});
		$('#pgd-lib-type-tabs a').each(function () {
			var t = $(this).data('type');
			$(this).find('.count').text('(' + (counts[t] || 0) + ')');
		});
	}

	function renderTable() {
		var cat = $('#pgd-lib-filter-cat').val() || 'all';
		var q = ($('#pgd-lib-search').val() || '').toLowerCase().trim();

		var list = allItems.filter(function (item) {
			if (currentType !== 'all' && item.mediaType !== currentType) return false;
			if (cat !== 'all' && item.category !== cat) return false;
			if (q) {
				var hay = [item.title, item.locationName, item.areaName, item.authorName].join(' ').toLowerCase();
				if (hay.indexOf(q) === -1) return false;
			}
			return true;
		});

		if (!list.length) {
			$('#pgd-lib-tbody').html('<tr><td colspan="7">Không có tư liệu nào phù hợp.</td></tr>');
			return;
		}

		var html = list.map(function (item) {
			var thumb = item.thumbnailUrl || (item.mediaType === 'image' ? item.fileUrl : '');
			var previewHtml = thumb
				? '<img src="' + esc(thumb) + '" alt="" style="width:72px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #dcdcde;" />'
				: '<span class="dashicons dashicons-' + (item.mediaType === 'video' ? 'video-alt3' : 'media-document') + '" style="font-size:28px;color:#047857;"></span>';

			var loc = [item.areaName, item.locationName].filter(Boolean).join(' — ') || '—';

			return '<tr>' +
				'<td>' + previewHtml + '</td>' +
				'<td><strong>' + esc(item.title) + '</strong>' +
				'<div class="row-actions">' +
				'<span class="edit"><a href="#" class="pgd-lib-edit" data-id="' + item.id + '">Sửa</a> | </span>' +
				'<span class="trash"><a href="#" class="pgd-lib-delete" data-id="' + item.id + '" style="color:#b32d2e;">Xóa</a></span>' +
				'</div></td>' +
				'<td>' + esc(item.mediaTypeLabel) + '</td>' +
				'<td>' + esc(item.categoryLabel) + '</td>' +
				'<td>' + esc(loc) + '</td>' +
				'<td>' + esc(item.capturedDate || '—') + '</td>' +
				'<td><button type="button" class="button button-small pgd-lib-toggle" data-id="' + item.id + '" data-active="' + (item.isActive ? '1' : '0') + '">' +
				(item.isActive ? 'Đang hiện' : 'Đang ẩn') + '</button></td>' +
				'</tr>';
		}).join('');

		$('#pgd-lib-tbody').html(html);
	}

	function loadItems() {
		$.ajax({
			url: pgdLibraryConfig.restUrl + '?include_inactive=1',
			method: 'GET',
			beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', pgdLibraryConfig.nonce); }
		}).done(function (res) {
			allItems = (res && res.data) ? res.data : [];
			updateCounts();
			renderTable();
		});
	}

	function openModal(item) {
		$('#pgd-lib-id').val(item ? item.id : '');
		$('#pgd-lib-modal-title').text(item ? 'Chỉnh sửa tư liệu thư viện' : 'Thêm tư liệu thư viện');
		$('#pgd-lib-type').val(item ? item.mediaType : 'image');
		$('#pgd-lib-category').val(item ? item.category : 'landscape');
		$('#pgd-lib-title').val(item ? item.title : '');
		$('#pgd-lib-desc').val(item ? item.description : '');
		$('#pgd-lib-file-url').val(item ? item.fileUrl : '');
		$('#pgd-lib-thumb-url').val(item ? item.thumbnailUrl : '');
		$('#pgd-lib-attach-url').val(item ? item.attachmentUrl : '');
		$('#pgd-lib-location').val(item ? item.locationName : '');
		$('#pgd-lib-area').val(item ? item.areaName : '');
		$('#pgd-lib-author').val(item ? item.authorName : 'UBND Xã Phú Giáo');
		$('#pgd-lib-date').val(item ? item.capturedDate : new Date().toISOString().slice(0, 10));
		$('#pgd-lib-order').val(item ? item.sortOrder : 0);
		$('#pgd-lib-active').prop('checked', item ? !!item.isActive : true);
		$('#pgd-lib-modal').fadeIn(120);
	}

	$(function () {
		loadItems();

		$('#pgd-lib-type-tabs a').on('click', function (e) {
			e.preventDefault();
			$('#pgd-lib-type-tabs a').removeClass('current');
			$(this).addClass('current');
			currentType = $(this).data('type');
			renderTable();
		});

		$('#pgd-lib-btn-filter, #pgd-lib-filter-cat').on('click change', renderTable);
		$('#pgd-lib-search').on('keyup', function (e) { if (e.key === 'Enter') renderTable(); });

		$('#pgd-lib-add-btn').on('click', function (e) {
			e.preventDefault();
			openModal(null);
		});

		$(document).on('click', '.pgd-lib-edit', function (e) {
			e.preventDefault();
			var id = Number($(this).data('id'));
			var found = allItems.find(function (x) { return x.id === id; });
			if (found) openModal(found);
		});

		$(document).on('click', '.pgd-modal-close, .pgd-modal-backdrop', function () {
			$('#pgd-lib-modal').fadeOut(100);
		});

		$(document).on('click', '.pgd-lib-pick', function () {
			var target = $(this).data('target');
			var frame = wp.media({ title: 'Chọn hoặc tải lên tệp thư viện', multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				$(target).val(att.url || '');
			});
			frame.open();
		});

		$('#pgd-lib-form').on('submit', function (e) {
			e.preventDefault();
			var id = $('#pgd-lib-id').val();
			var payload = {
				mediaType: $('#pgd-lib-type').val(),
				category: $('#pgd-lib-category').val(),
				title: $('#pgd-lib-title').val(),
				description: $('#pgd-lib-desc').val(),
				fileUrl: $('#pgd-lib-file-url').val(),
				thumbnailUrl: $('#pgd-lib-thumb-url').val(),
				attachmentUrl: $('#pgd-lib-attach-url').val(),
				locationName: $('#pgd-lib-location').val(),
				areaName: $('#pgd-lib-area').val(),
				authorName: $('#pgd-lib-author').val(),
				capturedDate: $('#pgd-lib-date').val(),
				sortOrder: Number($('#pgd-lib-order').val() || 0),
				isActive: $('#pgd-lib-active').is(':checked')
			};
			$.ajax({
				url: id ? (pgdLibraryConfig.restUrl + '/' + id) : pgdLibraryConfig.restUrl,
				method: id ? 'PUT' : 'POST',
				contentType: 'application/json',
				data: JSON.stringify(payload),
				beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', pgdLibraryConfig.nonce); }
			}).done(function () {
				$('#pgd-lib-modal').fadeOut(100);
				loadItems();
			}).fail(function (xhr) {
				alert((xhr.responseJSON && xhr.responseJSON.message) || 'Không thể lưu tư liệu.');
			});
		});

		$(document).on('click', '.pgd-lib-toggle', function () {
			var id = $(this).data('id');
			var next = $(this).data('active') !== 1;
			$.ajax({
				url: pgdLibraryConfig.restUrl + '/' + id + '/toggle',
				method: 'PATCH',
				contentType: 'application/json',
				data: JSON.stringify({ isActive: next }),
				beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', pgdLibraryConfig.nonce); }
			}).done(loadItems);
		});

		$(document).on('click', '.pgd-lib-delete', function (e) {
			e.preventDefault();
			if (!confirm('Bạn có chắc chắn muốn xóa tư liệu này?')) return;
			var id = $(this).data('id');
			$.ajax({
				url: pgdLibraryConfig.restUrl + '/' + id,
				method: 'DELETE',
				beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', pgdLibraryConfig.nonce); }
			}).done(loadItems);
		});
	});
})(jQuery);
