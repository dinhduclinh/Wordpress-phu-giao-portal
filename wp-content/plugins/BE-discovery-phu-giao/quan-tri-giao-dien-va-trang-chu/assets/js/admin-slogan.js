(function ($) {
	'use strict';

	const { restUrl, nonce } = window.pgdSloganConfig || {};

	function showNotice(message, type = 'success') {
		const $notice = $('#pgd-slogan-notice');
		$notice
			.removeClass('notice-success notice-error')
			.addClass(type === 'error' ? 'notice-error' : 'notice-success')
			.find('p')
			.text(message);
		$notice.fadeIn(150);
		setTimeout(() => $notice.fadeOut(300), 3500);
	}

	function populateForm(data) {
		$('#pgd-slogan-commune-name').val(data.communeName || '');
		$('#pgd-slogan-brand-title').val(data.brandTitle || '');
		$('#pgd-slogan-brand-accent').val(data.brandAccent || '');
		$('#pgd-slogan-text').val(data.slogan || '');
		$('#pgd-slogan-hero').val(data.heroSlogan || '');
		$('#pgd-slogan-intro').val(data.introduction || '');
		updatePreview(data);
	}

	function updatePreview(data) {
		$('#pgd-preview-title').text(data.brandTitle || data.communeName || 'Phú Giáo');
		$('#pgd-preview-accent').text(data.brandAccent || '');
		$('#pgd-preview-tagline').text(data.slogan || '');
		$('#pgd-preview-intro').text(data.introduction || '');
	}

	$(document).ready(function () {
		if (!restUrl) return;

		$.ajax({
			url: restUrl,
			method: 'GET',
			beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', nonce),
		})
			.done((res) => {
				if (res?.data) {
					populateForm(res.data);
				}
			})
			.fail(() => showNotice('Không thể tải cấu hình slogan.', 'error'));

		$('#pgd-slogan-form input, #pgd-slogan-form textarea').on('input', function () {
			updatePreview({
				communeName: $('#pgd-slogan-commune-name').val(),
				brandTitle: $('#pgd-slogan-brand-title').val(),
				brandAccent: $('#pgd-slogan-brand-accent').val(),
				slogan: $('#pgd-slogan-text').val(),
				introduction: $('#pgd-slogan-intro').val(),
			});
		});

		$('#pgd-slogan-form').on('submit', function (e) {
			e.preventDefault();
			const $btn = $('#pgd-save-slogan-btn');
			$btn.prop('disabled', true).text('Đang lưu...');

			const payload = {
				communeName: $('#pgd-slogan-commune-name').val().trim(),
				brandTitle: $('#pgd-slogan-brand-title').val().trim(),
				brandAccent: $('#pgd-slogan-brand-accent').val().trim(),
				slogan: $('#pgd-slogan-text').val().trim(),
				heroSlogan: $('#pgd-slogan-hero').val().trim(),
				introduction: $('#pgd-slogan-intro').val().trim(),
			};

			$.ajax({
				url: restUrl,
				method: 'POST',
				contentType: 'application/json',
				data: JSON.stringify(payload),
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', nonce),
			})
				.done((res) => {
					if (res?.data) {
						populateForm(res.data);
					}
					showNotice('Đã lưu cấu hình tên xã, slogan và lời giới thiệu.');
				})
				.fail((xhr) => {
					const msg = xhr.responseJSON?.message || 'Lỗi khi lưu cấu hình slogan.';
					showNotice(msg, 'error');
				})
				.always(() => {
					$btn.prop('disabled', false).text('Lưu cấu hình');
				});
		});
	});
})(jQuery);
