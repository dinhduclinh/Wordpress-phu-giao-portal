(function ($) {
	'use strict';

	function showToast(msg, type) {
		const text = $.trim(String(msg || ''));
		if (!text) return;

		let $wrap = $('#pgd-toast-wrap');
		if (!$wrap.length) {
			$wrap = $('<div id="pgd-toast-wrap" class="pgd-toast-wrap"></div>').appendTo('body');
		}
		const cls = type === 'error' ? 'is-error' : (type === 'warning' ? 'is-warning' : (type === 'info' ? 'is-info' : ''));
		const $t = $('<div class="pgd-toast ' + cls + '"><span></span><button type="button" class="pgd-toast-close" aria-label="Đóng">&times;</button></div>');
		$t.find('span').text(text);
		$t.find('.pgd-toast-close').on('click', function () {
			$t.fadeOut(150, function () { $t.remove(); });
		});
		$wrap.append($t);
		setTimeout(function () {
			$t.fadeOut(200, function () { $t.remove(); });
		}, 3800);
	}

	window.pgdToast = showToast;

	function convertNoticeEl(el) {
		const $el = $(el);
		if (!$el.length || $el.hasClass('inline') || $el.hasClass('hidden') || $el.closest('.pgd-sys-modal, .pgd-zalo-modal').length) {
			return;
		}
		if ($el.css('display') === 'none') {
			return;
		}
		const $clone = $el.clone();
		$clone.find('.notice-dismiss, .screen-reader-text').remove();
		const txt = $.trim($clone.text());
		if (!txt) {
			$el.hide();
			return;
		}
		const type = $el.hasClass('notice-error') ? 'error' : ($el.hasClass('notice-warning') ? 'warning' : ($el.hasClass('notice-info') ? 'info' : 'success'));
		const sig = type + '|' + txt;
		if ($el.data('pgdToastSig') === sig) {
			$el.hide();
			return;
		}
		$el.data('pgdToastSig', sig);
		$el.hide();
		showToast(txt, type);
	}

	function scanAllNotices() {
		$('.wrap > .notice, .wrap > div.updated, .wrap > div.error').each(function () {
			convertNoticeEl(this);
		});
	}

	$(function () {
		scanAllNotices();

		if (typeof MutationObserver !== 'undefined') {
			const observer = new MutationObserver(function (mutations) {
				mutations.forEach(function (m) {
					if (m.type === 'attributes' && m.target && $(m.target).hasClass('notice')) {
						convertNoticeEl(m.target);
					} else if (m.type === 'childList') {
						$(m.addedNodes).each(function () {
							if ($(this).hasClass('notice')) {
								convertNoticeEl(this);
							} else if ($(this).find) {
								$(this).find('.wrap > .notice').each(function () { convertNoticeEl(this); });
							}
						});
						if (m.target && $(m.target).closest('.wrap > .notice').length) {
							convertNoticeEl($(m.target).closest('.wrap > .notice')[0]);
						}
					}
				});
			});
			observer.observe(document.body, {
				childList: true,
				subtree: true,
				attributes: true,
				attributeFilter: ['style', 'class'],
			});
		}
	});
})(jQuery);
