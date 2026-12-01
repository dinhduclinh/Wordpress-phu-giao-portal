(function () {
	if (!window.tinymce) return;
	tinymce.PluginManager.add('pgd_media', function (editor) {
		editor.addButton('pgd_media', {
			icon: 'image',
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
						editor.insertContent('<img src="' + att.url + '" alt="' + alt + '" style="max-width:100%;height:auto;" />');
					}
				});
				frame.open();
			},
		});
	});
})();
