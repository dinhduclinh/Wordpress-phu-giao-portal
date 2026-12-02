(function () {
	if (!window.tinymce) return;
	tinymce.PluginManager.add('pgd_media', function (editor) {
		editor.addButton('pgd_media', {
			icon: 'image',
			text: 'Ảnh / Video',
			tooltip: 'Chèn ảnh / video từ thư viện',
			onclick: function () {
				if (!window.wp || !wp.media) return;
				var frame = wp.media({
					title: 'Chọn ảnh / video chèn vào bài',
					multiple: false,
				});
				frame.on('select', function () {
					var att = frame.state().get('selection').first().toJSON();
					if (att.type === 'video') {
						editor.insertContent('<video controls src="' + att.url + '" style="max-width:100%;"></video>');
					} else {
						var alt = (att.alt || att.title || '').replace(/"/g, '&quot;');
						editor.insertContent('<img class="aligncenter" src="' + att.url + '" alt="' + alt + '" />');
					}
				});
				frame.open();
			},
		});
		function moveSelectedBlock(dir) {
			var body = editor.getBody();
			var node = editor.selection.getNode();
			var block = editor.dom.getParent(node, 'p,figure,h1,h2,h3,h4,blockquote,li');
			if (!block || block === body) {
				if (node && node !== body && node.parentNode) {
					block = node;
				} else {
					return;
				}
			}
			// Nếu chọn 1 ảnh nằm chung với ảnh/chữ khác trong cùng <p>, tách riêng ảnh đó ra 1 <p> mới
			if (node && node.nodeName === 'IMG' && block.nodeName === 'P' && (block.querySelectorAll('img').length > 1 || block.textContent.trim() !== '')) {
				var newP = editor.dom.create('p');
				newP.appendChild(node);
				if (dir < 0) {
					block.parentNode.insertBefore(newP, block);
				} else {
					block.parentNode.insertBefore(newP, block.nextSibling);
				}
				editor.selection.select(node);
				editor.nodeChanged();
				return;
			}
			var parent = block.parentNode;
			if (!parent) return;
			if (dir < 0) {
				if (block.previousElementSibling) {
					parent.insertBefore(block, block.previousElementSibling);
				} else if (parent !== body && parent.parentNode) {
					parent.parentNode.insertBefore(block, parent);
				}
			} else {
				if (block.nextElementSibling) {
					parent.insertBefore(block.nextElementSibling, block);
				} else if (parent !== body && parent.parentNode) {
					parent.parentNode.insertBefore(block, parent.nextSibling);
				}
			}
			editor.selection.select(node);
			editor.nodeChanged();
		}
		editor.addButton('pgd_move_up', {
			text: '↑ Lên',
			tooltip: 'Đưa ảnh hoặc đoạn đang chọn lên trên 1 đoạn',
			onclick: function () { moveSelectedBlock(-1); },
		});
		editor.addButton('pgd_move_down', {
			text: '↓ Xuống',
			tooltip: 'Đưa ảnh hoặc đoạn đang chọn xuống dưới 1 đoạn',
			onclick: function () { moveSelectedBlock(1); },
		});
		editor.on('init', function () {
			editor.formatter.register('pgd_green_box', {
				selector: 'p,h1,h2,h3,h4,div,blockquote',
				classes: 'pgd-green-box',
			});
		});
		editor.on('keydown', function (e) {
			if (e.keyCode === 27 && window.jQuery) {
				window.jQuery(editor.getContainer()).closest('.pgd-editor-block.pgd-editor-fullscreen').removeClass('pgd-editor-fullscreen');
			}
		});
		editor.addButton('pgd_green_box', {
			text: 'Khung xanh',
			tooltip: 'Bật/tắt khung nền xanh nổi bật cho đoạn đang chọn',
			onclick: function () {
				editor.formatter.toggle('pgd_green_box');
				editor.nodeChanged();
			},
		});
		editor.addButton('pgd_fullscreen', {
			text: '⛶ Toàn màn hình',
			tooltip: 'Phóng to / Thu gọn trình soạn thảo toàn màn hình',
			onclick: function () {
				if (window.jQuery) {
					window.jQuery(editor.getContainer()).closest('.pgd-editor-block').toggleClass('pgd-editor-fullscreen');
				}
			},
		});
	});
})();
