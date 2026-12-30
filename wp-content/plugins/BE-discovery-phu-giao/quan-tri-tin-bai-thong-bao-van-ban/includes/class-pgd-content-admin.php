<?php

defined( 'ABSPATH' ) || exit;

class PGD_Content_Admin {

	public function init() {
		add_action( 'admin_init', array( $this, 'disable_autosave' ) );
		add_filter( 'screen_options_show_screen', '__return_false' );
		add_action( 'admin_head', array( $this, 'remove_help_tabs' ) );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'use_classic_editor_for_posts' ), 10, 2 );
		add_filter( 'get_sample_permalink_html', array( $this, 'hide_post_permalink_box' ), 10, 5 );
		add_filter( 'post_updated_messages', array( $this, 'strip_wp_preview_links_in_messages' ), 99 );
		add_filter( 'wp_editor_settings', array( $this, 'hide_code_tab_in_post_editor' ), 10, 2 );
		add_filter( 'mce_external_plugins', array( $this, 'register_tinymce_plugin' ) );
		add_filter( 'mce_buttons', array( $this, 'tinymce_buttons_row1' ) );
		add_filter( 'mce_buttons_2', array( $this, 'tinymce_buttons_row2' ) );
		add_filter( 'tiny_mce_before_init', array( $this, 'configure_tinymce' ), 99 );
		add_action( 'admin_menu', array( $this, 'register_posts_submenus' ) );
		add_action( 'admin_head-edit.php', array( $this, 'print_posts_stt_column_css' ) );
		add_action( 'admin_head-post.php', array( $this, 'print_compact_publish_box_css' ) );
		add_action( 'admin_head-post-new.php', array( $this, 'print_compact_publish_box_css' ) );
		add_action( 'load-post.php', array( $this, 'override_notice_editor_labels' ) );
		add_action( 'load-post-new.php', array( $this, 'override_notice_editor_labels' ) );
		add_action( 'edit_form_top', array( $this, 'render_title_field_label' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_post_assets' ) );

		add_action( 'add_meta_boxes', array( $this, 'register_post_metabox' ) );
		add_action( 'save_post_post', array( $this, 'save_post_metabox' ) );
		add_filter( 'manage_post_posts_columns', array( $this, 'add_post_columns' ) );
		add_action( 'manage_post_posts_custom_column', array( $this, 'render_post_column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'filter_posts_by_type' ) );
		add_action( 'pre_get_posts', array( $this, 'apply_type_filter_query' ) );
		add_filter( 'post_row_actions', array( $this, 'replace_post_row_view_action' ), 10, 2 );
		add_filter( 'views_edit-post', array( $this, 'always_show_trash_view' ) );
		add_filter( 'edit_post_per_page', array( $this, 'default_posts_per_page' ) );
		add_action( 'admin_footer-post.php', array( $this, 'render_post_preview_footer' ) );
		add_action( 'admin_footer-post-new.php', array( $this, 'render_post_preview_footer' ) );
		add_action( 'admin_footer-edit.php', array( $this, 'render_post_preview_footer' ) );
		add_action( 'wp_ajax_pgd_set_posts_per_page', array( $this, 'ajax_set_posts_per_page' ) );
	}

	public function ajax_set_posts_per_page() {
		check_ajax_referer( 'pgd_set_per_page', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		$per_page = isset( $_POST['per_page'] ) ? (int) $_POST['per_page'] : 10;
		if ( ! in_array( $per_page, array( 10, 20, 50, 100 ), true ) ) {
			$per_page = 10;
		}
		update_user_meta( get_current_user_id(), 'edit_post_per_page', $per_page );
		wp_send_json_success( array( 'perPage' => $per_page ) );
	}

	public function use_classic_editor_for_posts( $use_block_editor, $post_type ) {
		return 'post' === $post_type ? false : $use_block_editor;
	}

	public function default_posts_per_page( $per_page ) {
		$user_setting = get_user_option( 'edit_post_per_page' );
		return $user_setting ? (int) $user_setting : 10;
	}

	public function hide_post_permalink_box( $return, $post_id, $new_title, $new_slug, $post ) {
		return ( $post && 'post' === $post->post_type ) ? '' : $return;
	}

	public function strip_wp_preview_links_in_messages( $messages ) {
		if ( isset( $messages['post'] ) && is_array( $messages['post'] ) ) {
			foreach ( $messages['post'] as $code => $msg ) {
				$messages['post'][ $code ] = trim( preg_replace( '#\s*<a\b[^>]*>.*?</a>#iu', '', (string) $msg ) );
			}
		}
		return $messages;
	}

	public function hide_code_tab_in_post_editor( $settings, $editor_id ) {
		if ( 'content' === $editor_id && $this->is_post_edit_screen() ) {
			$settings['quicktags']     = false;
			$settings['media_buttons'] = false;
		}
		return $settings;
	}

	public function override_notice_editor_labels() {
		global $wp_post_types, $title;
		$is_notice = ( 'notice' === sanitize_key( $_GET['pgd_content_type'] ?? '' ) );
		if ( ! $is_notice && isset( $_GET['post'] ) ) {
			$post_id   = absint( $_GET['post'] );
			$is_notice = ( 'notice' === get_post_meta( $post_id, '_pgd_content_type', true ) );
		}
		if ( ! $is_notice || ! isset( $wp_post_types['post']->labels ) ) {
			return;
		}
		$labels               = $wp_post_types['post']->labels;
		$labels->add_new      = 'Thêm thông báo';
		$labels->add_new_item = 'Thêm thông báo';
		$labels->edit_item    = 'Sửa thông báo';
		$labels->new_item     = 'Thông báo mới';
		$title                = isset( $_GET['post'] ) ? 'Sửa thông báo' : 'Thêm thông báo';
	}

	public function render_title_field_label( $post ) {
		if ( $post && 'post' === $post->post_type ) {
			$ctype     = get_post_meta( $post->ID, '_pgd_content_type', true ) ?: sanitize_key( $_GET['pgd_content_type'] ?? 'article' );
			$is_notice = ( 'notice' === $ctype );
			$label     = $is_notice ? 'Tiêu đề thông báo' : 'Tiêu đề bài viết';
			echo '<label id="pgd-title-label" class="pgd-title-label" for="title" style="display:none;">' . esc_html( $label ) . ' <span style="color:#d63638;">*</span></label>';
		}
	}

	private function is_post_edit_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}
		$screen = get_current_screen();
		return $screen && 'post' === $screen->post_type && 'post' === $screen->base;
	}

	public function register_tinymce_plugin( $plugins ) {
		if ( $this->is_post_edit_screen() ) {
			$plugins['pgd_media'] = PGD_CONTENT_URL . 'assets/js/tinymce-pgd-media.js';
		}
		return $plugins;
	}

	public function tinymce_buttons_row1( $buttons ) {
		if ( ! $this->is_post_edit_screen() ) {
			return $buttons;
		}
		return array( 'formatselect', 'fontselect', 'fontsizeselect', 'bold', 'italic', 'underline', 'strikethrough', 'forecolor', 'backcolor', 'alignleft', 'aligncenter', 'alignright', 'alignjustify', 'fullscreen' );
	}

	public function tinymce_buttons_row2( $buttons ) {
		if ( ! $this->is_post_edit_screen() ) {
			return $buttons;
		}
		return array( 'bullist', 'numlist', 'outdent', 'indent', 'blockquote', 'pgd_green_box', 'link', 'unlink', 'pgd_media', 'pgd_move_up', 'pgd_move_down', 'hr', 'removeformat', 'undo', 'redo' );
	}

	public function configure_tinymce( $init ) {
		if ( ! $this->is_post_edit_screen() ) {
			return $init;
		}
		$init['wordpress_adv_hidden']          = false;
		$init['paste_webkit_styles']           = 'none';
		$init['paste_remove_styles_if_webkit'] = true;
		$init['font_formats']                  = 'Times New Roman=times new roman,times,serif;Arial=arial,helvetica,sans-serif;Tahoma=tahoma,arial,helvetica,sans-serif;Verdana=verdana,geneva,sans-serif;Georgia=georgia,palatino,serif;Roboto=Roboto,sans-serif;Inter=Inter,sans-serif;Courier New=courier new,courier,monospace;';
		$init['fontsize_formats']              = '11px 12px 13px 14px 15px 16px 17px 18px 20px 22px 24px 28px 32px 36px 48px';
		$custom_style = "html { background: #fff !important; } body, body#tinymce.wp-editor { display: flow-root !important; box-sizing: border-box !important; width: 100% !important; max-width: none !important; min-height: 420px !important; margin: 0 !important; padding: 32px 48px !important; background: #fff !important; border: none !important; font-family: 'Times New Roman', Times, serif; font-size: 17px; line-height: 1.8; color: #1e293b; } p { margin: 0 0 1.25rem; color: #334155; } h1 { font-size: 2rem; font-weight: 700; margin: 2rem 0 1rem; line-height: 1.3; } h2 { font-size: 1.65rem; font-weight: 700; margin: 2rem 0 0.85rem; line-height: 1.35; } h3 { font-size: 1.25rem; font-weight: 700; margin: 1.5rem 0 0.65rem; line-height: 1.4; } blockquote { border-left: 3px solid #16a34a; background: #f0fdf4; padding: 1rem 1.25rem; margin: 1.5rem 0; border-radius: 0 6px 6px 0; font-style: italic; } .pgd-green-box { border-left: 3px solid #059669; background: rgba(236, 253, 245, 0.65); padding: 0.9rem 1.15rem; margin: 1.25rem 0; border-radius: 0 6px 6px 0; font-weight: 500; color: #1e293b; } img, video { max-width: 100%; height: auto; border-radius: 6px; } img.aligncenter { display: block; margin-left: auto; margin-right: auto; } img.alignleft { float: left; max-width: calc(50% - 24px); margin: 0 16px 12px 0; } img.alignright { float: right; max-width: calc(50% - 24px); margin: 0 0 12px 16px; }";
		$init['content_style'] = trim( ( $init['content_style'] ?? '' ) . ' ' . $custom_style );
		return $init;
	}

	public function register_posts_submenus() {
		global $menu;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $key => $item ) {
				if ( isset( $item[2] ) && 'edit.php' === $item[2] ) {
					$menu[ $key ][0] = 'Quản trị tin bài và thông báo văn bản';
					break;
				}
			}
		}
		add_submenu_page( 'edit.php', 'Quản lý thông báo', 'Quản lý thông báo', 'edit_posts', 'pgd-article-notices', array( $this, 'render_notices_page' ) );
		add_submenu_page( 'edit.php', 'Quy trình kiểm duyệt', 'Quy trình kiểm duyệt', 'edit_posts', 'pgd-article-workflow', array( $this, 'render_workflow_page' ) );
		add_submenu_page( 'edit.php', 'Lập lịch xuất bản', 'Lập lịch xuất bản', 'edit_others_posts', 'pgd-article-schedule', array( $this, 'render_schedule_page' ) );
		add_submenu_page( 'edit.php', 'Lịch sử chỉnh sửa', 'Lịch sử chỉnh sửa', 'edit_others_posts', 'pgd-article-revisions', array( $this, 'render_revisions_page' ) );
		remove_submenu_page( 'edit.php', 'edit-tags.php?taxonomy=post_tag' );
	}

	public function enqueue_post_assets( $hook ) {
		if ( false !== strpos( $hook, 'pgd-article-' ) ) {
			$css_ver = @filemtime( PGD_CONTENT_DIR . 'assets/css/admin-content.css' ) ?: PGD_CONTENT_VERSION;
		wp_enqueue_style( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/css/admin-content.css', array(), $css_ver );
			wp_enqueue_script( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/js/admin-content.js', array( 'jquery' ), PGD_CONTENT_VERSION, true );
			wp_localize_script(
				'pgd-content-admin',
				'pgdContentConfig',
				array(
					'restBase'   => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
					'nonce'      => wp_create_nonce( 'wp_rest' ),
					'canEdit'    => current_user_can( 'edit_posts' ),
					'canApprove' => current_user_can( 'edit_others_posts' ),
				)
			);
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->post_type ) {
			return;
		}
		$css_ver = @filemtime( PGD_CONTENT_DIR . 'assets/css/admin-content.css' ) ?: PGD_CONTENT_VERSION;
		wp_enqueue_style( 'pgd-content-admin', PGD_CONTENT_URL . 'assets/css/admin-content.css', array(), $css_ver );
		wp_localize_script(
			'jquery',
			'pgdPostPreviewConfig',
			array(
				'restBase' => esc_url_raw( rest_url( PGD_REST_NAMESPACE ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			)
		);
		$inline_js = "jQuery(function($){
			function esc(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\"/g,'&quot;'); }
			function showPgdPreview(item){
				if(!item) return;
				var catText = item.contentType === 'event' ? (item.eventStatusLabel || 'Sự kiện') : (item.categoryLabel || 'Tin tức');
				$('#pgd-pv-breadcrumb').html('Trang chủ &rsaquo; Tin tức &amp; Sự kiện &rsaquo; <strong style=\"color:#065f46;\">' + esc(catText) + '</strong>');
				$('#pgd-pv-title').text(item.title || '');
				var meta = [item.author, item.publishedAt, (item.views || 0) + ' lượt xem'].filter(Boolean);
				$('#pgd-pv-meta').text(meta.join('  •  '));
				$('#pgd-pv-content').html(item.content || '<em>Chưa có nội dung chi tiết.</em>');
				if(item.source || item.sourceUrl){
					var link = item.sourceUrl ? ' — <a href=\"' + esc(item.sourceUrl) + '\" target=\"_blank\" rel=\"noopener noreferrer\" style=\"color:#047857;font-weight:600;\">Xem bài viết gốc &rarr;</a>' : '';
					$('#pgd-pv-source').html('<strong>Nguồn:</strong> ' + esc(item.source || 'Tổng hợp') + link).show();
				} else {
					$('#pgd-pv-source').hide();
				}
				$('#pgd-preview-modal').fadeIn(120);
			}
			$(document).on('click', '.pgd-pv-close, #pgd-preview-modal .pgd-modal-backdrop', function(){ $('#pgd-preview-modal').fadeOut(120); });
			$(document).on('keydown', function(e){ if(e.key === 'Escape'){ $('#pgd-preview-modal').fadeOut(120); } });

			$(document).on('click', '.pgd-list-preview', function(e){
				e.preventDefault();
				var id = $(this).data('id');
				$.ajax({
					url: pgdPostPreviewConfig.restBase + '/articles/' + id,
					method: 'GET',
					beforeSend: function(xhr){ xhr.setRequestHeader('X-WP-Nonce', pgdPostPreviewConfig.nonce); }
				}).done(function(res){
					showPgdPreview(res && res.data ? res.data : res);
				}).fail(function(xhr){
					var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Không tải được nội dung xem trước.';
					alert(msg);
				});
			});

			if($('#pgd-title-label').length && $('#titlewrap').length){
				$('#titlewrap').prepend($('#pgd-title-label').css('display', 'inline-block'));
				$('#title').attr('placeholder', 'Nhập tiêu đề bài viết...');
			}
			function syncNoticeLabels(){
				if(!$('#pgd_content_type').length) return;
				var isNotice = ($('#pgd_content_type').val() === 'notice');
				var h1El = $('.wrap > h1.wp-heading-inline').first();
				var addBtnEl = $('.wrap > a.page-title-action').first();
				if(isNotice){
					if(h1El.length){
						var cur = h1El.text().trim();
						if(cur.indexOf('Thêm') !== -1){
							h1El.text('Thêm thông báo');
							document.title = document.title.replace('Thêm Bài Viết', 'Thêm thông báo');
						} else if(cur.indexOf('Sửa') !== -1){
							h1El.text('Sửa thông báo');
							document.title = document.title.replace('Sửa bài viết', 'Sửa thông báo');
						}
					}
					if(addBtnEl.length){
						addBtnEl.text('Thêm thông báo').attr('href', 'post-new.php?pgd_content_type=notice');
					}
					$('#pgd-title-label').html('Tiêu đề thông báo <span style=\"color:#d63638;\">*</span>');
					$('#title').attr('placeholder', 'Nhập tiêu đề thông báo...');
					$('#categorydiv, #postimagediv, .pgd-featured-hint').hide();
				} else {
					if(h1El.length){
						var cur2 = h1El.text().trim();
						if(cur2 === 'Thêm thông báo') h1El.text('Thêm Bài Viết');
						if(cur2 === 'Sửa thông báo') h1El.text('Sửa bài viết');
					}
					if(addBtnEl.length){
						addBtnEl.text('Thêm Bài Viết').attr('href', 'post-new.php');
					}
					$('#pgd-title-label').html('Tiêu đề bài viết <span style=\"color:#d63638;\">*</span>');
					$('#title').attr('placeholder', 'Nhập tiêu đề bài viết...');
					$('#categorydiv, #postimagediv, .pgd-featured-hint').show();
				}
			}
			syncNoticeLabels();
			$('#pgd_content_type').on('change', syncNoticeLabels);
			if (!$('#save-post').length) {
				$('#save-action').hide();
			} else {
				$('#save-post').val('Lưu');
				if (window.postL10n) {
					postL10n.savePending = 'Lưu';
					postL10n.saveDraft = 'Lưu';
				}
			}
			$('#post-preview').attr('href', '#').removeAttr('target');

			document.addEventListener('click', function(e){
				var target = e.target && e.target.closest ? e.target.closest('#post-preview') : null;
				if(!target || !$('#post').length) return;
				e.preventDefault();
				e.stopPropagation();
				if(e.stopImmediatePropagation) e.stopImmediatePropagation();
				var content = (window.tinymce && tinymce.get('content')) ? tinymce.get('content').getContent() : ($('#content').val() || '');
				var catLabel = $('#categorychecklist input:checked').first().parent().text().trim() || 'Tin tức';
				var ctype = $('#pgd_content_type').val() || 'article';
				var evStatusLabel = $('#pgd_event_status option:selected').text() || 'Sự kiện';
				showPgdPreview({
					title: $('#title').val() || '(Chưa có tiêu đề)',
					contentType: ctype,
					categoryLabel: catLabel,
					eventStatusLabel: evStatusLabel,
					author: $('#pgd_author_name').val() || 'Cổng Thông Tin Điện Tử Xã Phú Giáo',
					publishedAt: new Date().toLocaleDateString('vi-VN'),
					views: 0,
					content: content,
					source: $('#pgd_source_name').val() || '',
					sourceUrl: $('#pgd_source_url').val() || ''
				});
			}, true);

			$('#post').on('submit', function(e){
				var ctype = $('#pgd_content_type').val() || 'article';
				var thumb = $('#_thumbnail_id').val();
				if ((ctype === 'article' || ctype === 'event') && (!thumb || thumb === '-1')) {
					e.preventDefault();
					alert('Vui lòng chọn Ảnh đại diện (Featured Image) ở cột bên phải trước khi lưu/đăng bài.');
					$('#postimagediv').css('border', '2px solid #d63638');
					$('html, body').animate({ scrollTop: $('#postimagediv').offset().top - 50 }, 300);
				}
			});
		});";
		wp_add_inline_script( 'jquery', $inline_js );
	}

	public function disable_autosave() {
		wp_deregister_script( 'autosave' );
	}

	public function remove_help_tabs() {
		$screen = get_current_screen();
		if ( $screen ) {
			$screen->remove_help_tabs();
		}
	}

	public function register_post_metabox() {
		foreach ( array( 'tagsdiv-post_tag', 'slugdiv', 'authordiv' ) as $box ) {
			remove_meta_box( $box, 'post', 'side' );
			remove_meta_box( $box, 'post', 'normal' );
		}
		$is_notice = ( 'notice' === sanitize_key( $_GET['pgd_content_type'] ?? '' ) );
		if ( ! $is_notice && isset( $_GET['post'] ) ) {
			$is_notice = ( 'notice' === get_post_meta( absint( $_GET['post'] ), '_pgd_content_type', true ) );
		}
		if ( $is_notice ) {
			remove_meta_box( 'categorydiv', 'post', 'side' );
			remove_meta_box( 'postimagediv', 'post', 'side' );
		}
		add_meta_box(
			'pgd_post_extra_meta',
			'Thông tin bổ sung (Phú Giáo Discovery)',
			array( $this, 'render_post_metabox' ),
			'post',
			'normal',
			'high'
		);
	}

	public function render_post_metabox( WP_Post $post ) {
		wp_nonce_field( 'pgd_save_post_meta', 'pgd_post_meta_nonce' );
		$id            = $post->ID;
		$default_ctype = sanitize_key( $_GET['pgd_content_type'] ?? '' );
		if ( ! in_array( $default_ctype, array( 'article', 'event', 'notice' ), true ) ) {
			$default_ctype = 'article';
		}
		$ctype         = get_post_meta( $id, '_pgd_content_type', true ) ?: $default_ctype;
		$priority    = get_post_meta( $id, '_pgd_priority', true ) ?: 'normal';
		$doc_num     = get_post_meta( $id, '_pgd_doc_number', true );
		$featured      = '1' === get_post_meta( $id, '_pgd_is_featured', true );
		$show_comments = '0' !== get_post_meta( $id, '_pgd_show_comments', true );
		$src_name    = get_post_meta( $id, '_pgd_source_name', true );
		$src_url     = get_post_meta( $id, '_pgd_source_url', true );
		$ev_start    = get_post_meta( $id, '_pgd_event_start_date', true );
		$ev_end      = get_post_meta( $id, '_pgd_event_end_date', true );
		$ev_time     = get_post_meta( $id, '_pgd_event_time', true );
		$ev_loc      = get_post_meta( $id, '_pgd_event_location', true );
		$ev_status   = get_post_meta( $id, '_pgd_event_status', true ) ?: 'upcoming';
		$review_note = get_post_meta( $id, '_pgd_review_note', true );
		$views       = (int) get_post_meta( $id, '_pgd_views', true );
		?>
		<p class="description pgd-featured-hint" style="margin-bottom:8px;<?php echo 'notice' === $ctype ? 'display:none;' : ''; ?>">
			<strong>Lưu ý:</strong> Tin tức &amp; Sự kiện bắt buộc chọn <strong>Ảnh đại diện (Featured Image)</strong> ở cột bên phải. Trong khung soạn thảo có sẵn nút <strong>Khung xanh</strong>, <strong>↑ Lên / ↓ Xuống</strong>, <strong>Toàn màn hình</strong>.
		</p>
		<table class="form-table" role="presentation">
			<tbody>
				<?php if ( 'notice' === $ctype ) : ?>
					<input type="hidden" name="pgd_content_type" id="pgd_content_type" value="notice" />
				<?php else : ?>
					<tr>
						<th><label for="pgd_content_type">Loại bài đăng</label></th>
						<td>
							<select name="pgd_content_type" id="pgd_content_type">
								<option value="article" <?php selected( $ctype, 'article' ); ?>>Tin tức</option>
								<option value="event" <?php selected( $ctype, 'event' ); ?>>Sự kiện</option>
							</select>
							<label style="margin-left:16px;">
								<input type="checkbox" name="pgd_is_featured" value="1" <?php checked( $featured ); ?> /> Nổi bật
							</label>
							<label style="margin-left:16px;">
								<input type="checkbox" name="pgd_allow_comments" value="1" <?php checked( 'open', $post->comment_status ); ?> /> Cho phép bình luận
							</label>
							<label style="margin-left:16px;">
								<input type="checkbox" name="pgd_show_comments" value="1" <?php checked( $show_comments ); ?> /> Hiển thị bình luận
							</label>
						</td>
					</tr>
				<?php endif; ?>
				<tr class="pgd-row-notice" style="<?php echo 'notice' === $ctype ? '' : 'display:none;'; ?>">
					<th><label for="pgd_priority">Loại thông báo</label></th>
					<td>
						<select name="pgd_priority" id="pgd_priority">
							<option value="normal" <?php selected( $priority, 'normal' ); ?>>Thông báo hành chính</option>
							<option value="urgent" <?php selected( $priority, 'urgent' ); ?>>Tin khẩn</option>
						</select>
						<input type="text" name="pgd_doc_number" value="<?php echo esc_attr( $doc_num ); ?>" placeholder="Số hiệu (VD: 124/TB-UBND)" class="regular-text" style="margin-left:8px;" />
					</td>
				</tr>
				<tr class="pgd-row-event" style="<?php echo 'event' === $ctype ? '' : 'display:none;'; ?>">
					<th>Thông tin sự kiện</th>
					<td>
						<div style="display:flex;flex-wrap:wrap;gap:8px;">
							<input type="text" name="pgd_event_start_date" value="<?php echo esc_attr( $ev_start ); ?>" placeholder="Ngày bắt đầu (VD: 18/09/2026)" style="width:180px;" />
							<input type="text" name="pgd_event_end_date" value="<?php echo esc_attr( $ev_end ); ?>" placeholder="Ngày kết thúc (tùy chọn)" style="width:180px;" />
							<input type="text" name="pgd_event_time" value="<?php echo esc_attr( $ev_time ); ?>" placeholder="Giờ (VD: 07:30 - 21:30)" style="width:170px;" />
							<input type="text" name="pgd_event_location" value="<?php echo esc_attr( $ev_loc ); ?>" placeholder="Địa điểm tổ chức" style="flex:1;min-width:200px;" />
							<select name="pgd_event_status">
								<option value="upcoming" <?php selected( $ev_status, 'upcoming' ); ?>>Sắp diễn ra</option>
								<option value="ongoing" <?php selected( $ev_status, 'ongoing' ); ?>>Đang diễn ra</option>
								<option value="ended" <?php selected( $ev_status, 'ended' ); ?>>Đã diễn ra</option>
							</select>
						</div>
					</td>
				</tr>
				<tr>
					<th><label for="pgd_source_name">Nguồn &amp; Liên kết gốc</label></th>
					<td>
						<div style="display:flex;gap:8px;flex-wrap:wrap;">
							<input type="text" id="pgd_source_name" name="pgd_source_name" value="<?php echo esc_attr( $src_name ); ?>" placeholder="Tên nguồn (VD: Thông tin xã Phú Giáo)" class="regular-text" />
							<input type="url" name="pgd_source_url" value="<?php echo esc_attr( $src_url ); ?>" placeholder="Link bài gốc (nếu có)" class="regular-text" style="flex:1;" />
						</div>
					</td>
				</tr>
				<tr>
					<th><label for="pgd_review_note">Ghi chú kiểm duyệt</label></th>
					<td>
						<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
							<input type="text" id="pgd_review_note" name="pgd_review_note" value="<?php echo esc_attr( $review_note ); ?>" placeholder="Nhập ghi chú hoặc lý do trả bài về Nháp..." class="large-text" />
						<?php elseif ( '' !== $review_note ) : ?>
							<span style="color:#b32d2e;font-weight:600;"><?php echo esc_html( $review_note ); ?></span>
						<?php else : ?>
							<span style="color:#646970;">Không có</span>
						<?php endif; ?>
					</td>
				</tr>
			</tbody>
		</table>
		<script>
			(function(){
				var sel = document.getElementById('pgd_content_type');
				if (!sel) return;
				function syncRows() {
					var v = sel.value;
					document.querySelectorAll('.pgd-row-notice').forEach(function(el){ el.style.display = v === 'notice' ? '' : 'none'; });
					document.querySelectorAll('.pgd-row-event').forEach(function(el){ el.style.display = v === 'event' ? '' : 'none'; });
				}
				sel.addEventListener('change', syncRows);
			})();
		</script>
		<?php
	}

	public function save_post_metabox( $post_id ) {
		if ( ! isset( $_POST['pgd_post_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pgd_post_meta_nonce'] ) ), 'pgd_save_post_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$ctype = sanitize_key( $_POST['pgd_content_type'] ?? 'article' );
		if ( ! in_array( $ctype, array( 'article', 'event', 'notice' ), true ) ) {
			$ctype = 'article';
		}
		update_post_meta( $post_id, '_pgd_content_type', $ctype );
		update_post_meta( $post_id, '_pgd_is_featured', ! empty( $_POST['pgd_is_featured'] ) ? '1' : '0' );
		update_post_meta( $post_id, '_pgd_show_comments', ! empty( $_POST['pgd_show_comments'] ) ? '1' : '0' );
		global $wpdb;
		$wpdb->update(
			$wpdb->posts,
			array( 'comment_status' => ! empty( $_POST['pgd_allow_comments'] ) ? 'open' : 'closed' ),
			array( 'ID' => $post_id ),
			array( '%s' ),
			array( '%d' )
		);
		clean_post_cache( $post_id );
		update_post_meta( $post_id, '_pgd_priority', sanitize_key( $_POST['pgd_priority'] ?? 'normal' ) );
		update_post_meta( $post_id, '_pgd_doc_number', sanitize_text_field( wp_unslash( $_POST['pgd_doc_number'] ?? '' ) ) );
		update_post_meta( $post_id, '_pgd_event_start_date', sanitize_text_field( wp_unslash( $_POST['pgd_event_start_date'] ?? '' ) ) );
		update_post_meta( $post_id, '_pgd_event_end_date', sanitize_text_field( wp_unslash( $_POST['pgd_event_end_date'] ?? '' ) ) );
		update_post_meta( $post_id, '_pgd_event_time', sanitize_text_field( wp_unslash( $_POST['pgd_event_time'] ?? '' ) ) );
		update_post_meta( $post_id, '_pgd_event_location', sanitize_text_field( wp_unslash( $_POST['pgd_event_location'] ?? '' ) ) );
		update_post_meta( $post_id, '_pgd_event_status', sanitize_key( $_POST['pgd_event_status'] ?? 'upcoming' ) );
		update_post_meta( $post_id, '_pgd_source_name', sanitize_text_field( wp_unslash( $_POST['pgd_source_name'] ?? '' ) ) );
		update_post_meta( $post_id, '_pgd_source_url', esc_url_raw( wp_unslash( $_POST['pgd_source_url'] ?? '' ) ) );
		if ( current_user_can( 'edit_others_posts' ) && isset( $_POST['pgd_review_note'] ) ) {
			update_post_meta( $post_id, '_pgd_review_note', sanitize_text_field( wp_unslash( $_POST['pgd_review_note'] ) ) );
		}
		if ( 'notice' === $ctype ) {
			$admin_term = get_term_by( 'slug', 'admin', 'category' );
			if ( $admin_term ) {
				wp_set_post_categories( $post_id, array( (int) $admin_term->term_id ), false );
			}
		}
	}

	public function print_posts_stt_column_css() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->post_type ) {
			echo '<style>.wp-list-table .column-pgd_stt{width:56px;text-align:center;}.wp-list-table .column-pgd_views,.wp-list-table .column-pgd_comments{width:96px;text-align:center;}.wp-list-table .column-pgd_actions{width:120px;text-align:center;}</style>';
		}
	}

	public function print_compact_publish_box_css() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->post_type ) {
			echo '<style>
				#wp-admin-bar-view, #wp-admin-bar-preview { display: none !important; }
				#titlewrap { display: flex; align-items: center; gap: 12px; }
				#titlewrap .pgd-title-label { flex: 0 0 auto; font-weight: 600; font-size: 14px; color: #1d2327; white-space: nowrap; margin: 0; }
				#titlewrap #title { flex: 1 1 auto; }
				#titlewrap #title-prompt-text { display: none !important; }
				#submitdiv .misc-pub-visibility,
				#submitdiv .misc-pub-revisions,
				#submitdiv .misc-pub-curtime { display: none !important; }
				#submitdiv #minor-publishing-actions { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 10px 12px 6px; }
				#submitdiv #minor-publishing-actions .clear { display: none; }
				#submitdiv #save-action:not(:has(#save-post)) { display: none; }
				#submitdiv #save-action, #submitdiv #preview-action { flex: 1 1 0; float: none; margin: 0; padding: 0; display: flex; align-items: center; }
				#submitdiv #save-post, #submitdiv #post-preview { float: none; margin: 0; width: 100%; text-align: center; }
				#submitdiv #save-action .spinner { display: none; }
				#submitdiv #save-action .spinner.is-active { display: inline-block; margin: 0 0 0 4px; }
				#submitdiv #misc-publishing-actions { padding-bottom: 6px; }
			</style>';
		}
	}

	public function add_post_columns( $columns ) {
		$new = array();
		foreach ( $columns as $k => $v ) {
			if ( in_array( $k, array( 'tags', 'comments' ), true ) ) {
				continue;
			}
			if ( 'author' === $k ) {
				$new['pgd_author'] = $v;
				continue;
			}
			$new[ $k ] = $v;
			if ( 'cb' === $k ) {
				$new['pgd_stt'] = 'STT';
			} elseif ( 'title' === $k ) {
				$new['pgd_type'] = 'Loại tin';
			}
		}
		if ( ! isset( $new['pgd_stt'] ) ) {
			$new = array( 'pgd_stt' => 'STT' ) + $new;
		}
		unset( $new['date'] );
		$new['pgd_views']   = 'Lượt xem';
		$new['pgd_actions'] = 'Thao tác';
		return $new;
	}

	public function render_post_column( $column, $post_id ) {
		if ( 'pgd_stt' === $column ) {
			global $wp_query;
			static $stt_counter = null;
			if ( null === $stt_counter ) {
				$paged       = max( 1, (int) get_query_var( 'paged' ) );
				$per_page    = (int) ( $wp_query ? $wp_query->get( 'posts_per_page' ) : 20 );
				$stt_counter = ( $paged - 1 ) * max( 1, $per_page );
			}
			++$stt_counter;
			echo '<span class="pgd-cell-stt">' . esc_html( $stt_counter ) . '</span>';
		} elseif ( 'pgd_type' === $column ) {
			$ctype = get_post_meta( $post_id, '_pgd_content_type', true ) ?: 'article';
			if ( 'event' === $ctype ) {
				echo '<span class="pgd-cell-link-tag is-event">Sự kiện</span>';
			} elseif ( 'notice' === $ctype ) {
				$prio = get_post_meta( $post_id, '_pgd_priority', true );
				echo 'urgent' === $prio ? '<span class="pgd-cell-link-tag is-urgent">Tin khẩn</span>' : '<span class="pgd-cell-link-tag is-notice">Thông báo</span>';
			} else {
				echo '<span class="pgd-cell-link-tag is-article">Tin tức</span>';
			}
			$note = get_post_meta( $post_id, '_pgd_review_note', true );
			if ( '' !== $note ) {
				echo '<div class="pgd-cell-note">Ghi chú: ' . esc_html( $note ) . '</div>';
			}
		} elseif ( 'pgd_views' === $column ) {
			echo esc_html( (int) get_post_meta( $post_id, '_pgd_views', true ) );
		} elseif ( 'pgd_author' === $column ) {
			$crawl_source_id = absint( get_post_meta( $post_id, '_pgd_crawl_source_id', true ) );
			$post            = get_post( $post_id );
			$post_author_id  = $post ? (int) $post->post_author : 0;
			$author          = $post_author_id > 0 ? get_userdata( $post_author_id ) : false;

			if ( $crawl_source_id > 0 || 0 === $post_author_id ) {
				echo '<span class="pgd-cell-link-tag">Thu thập tự động</span>';
			} elseif ( $author ) {
				$author_url = add_query_arg( 'author', $author->ID, admin_url( 'edit.php' ) );
				echo '<a href="' . esc_url( $author_url ) . '">' . esc_html( $author->display_name ) . '</a>';
			} else {
				echo '&mdash;';
			}
		} elseif ( 'pgd_actions' === $column ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				return;
			}
			$eye_svg   = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
			$edit_svg  = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';
			$trash_svg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>';
			$undo_svg  = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>';

			echo '<div class="pgd-row-icon-actions">';
			if ( 'trash' === $post->post_status ) {
				$restore_url = wp_nonce_url( admin_url( 'post.php?action=untrash&post=' . (int) $post_id ), 'untrash-post_' . (int) $post_id );
				$delete_url  = get_delete_post_link( $post_id, '', true );
				echo '<a href="' . esc_url( $restore_url ) . '" class="pgd-icon-btn is-restore" title="Khôi phục" aria-label="Khôi phục">' . $undo_svg . '</a>';
				if ( $delete_url && current_user_can( 'delete_post', $post_id ) ) {
					echo '<a href="' . esc_url( $delete_url ) . '" class="pgd-icon-btn is-delete" data-confirm-mode="permanent" data-title="' . esc_attr( get_the_title( $post_id ) ) . '" title="Xóa vĩnh viễn" aria-label="Xóa vĩnh viễn">' . $trash_svg . '</a>';
				}
			} else {
				echo '<a href="#" class="pgd-icon-btn pgd-list-preview" data-id="' . (int) $post_id . '" title="Xem trước" aria-label="Xem trước">' . $eye_svg . '</a>';
				$edit_url = get_edit_post_link( $post_id );
				if ( $edit_url && current_user_can( 'edit_post', $post_id ) ) {
					echo '<a href="' . esc_url( $edit_url ) . '" class="pgd-icon-btn is-edit" title="Chỉnh sửa" aria-label="Chỉnh sửa">' . $edit_svg . '</a>';
				}
				$trash_url = get_delete_post_link( $post_id );
				if ( $trash_url && current_user_can( 'delete_post', $post_id ) ) {
					echo '<a href="' . esc_url( $trash_url ) . '" class="pgd-icon-btn is-delete" data-confirm-mode="trash" data-title="' . esc_attr( get_the_title( $post_id ) ) . '" title="Chuyển vào thùng rác" aria-label="Xóa">' . $trash_svg . '</a>';
				}
			}
			echo '</div>';
		}
	}

	public function filter_posts_by_type( $post_type ) {
		if ( 'post' !== $post_type ) {
			return;
		}
		$current = sanitize_key( $_GET['pgd_content_type'] ?? '' );
		$sort    = sanitize_key( $_GET['pgd_sort'] ?? 'asc' );
		if ( ! in_array( $sort, array( 'asc', 'desc' ), true ) ) {
			$sort = 'asc';
		}
		$next_sort  = 'asc' === $sort ? 'desc' : 'asc';
		$sort_title = 'asc' === $sort
			? 'Đang sắp xếp: Sớm nhất trước'
			: 'Đang sắp xếp: Mới nhất trước';
		?>
		<select name="pgd_content_type">
			<option value="">Tất cả loại tin</option>
			<option value="article" <?php selected( $current, 'article' ); ?>>Tin tức</option>
			<option value="event" <?php selected( $current, 'event' ); ?>>Sự kiện</option>
			<option value="notice" <?php selected( $current, 'notice' ); ?>>Thông báo</option>
		</select>
		<input type="hidden" name="pgd_sort" value="<?php echo esc_attr( $sort ); ?>" />
		<button
			type="button"
			class="button pgd-sort-toggle"
			title="<?php echo esc_attr( $sort_title ); ?>"
			aria-label="<?php echo esc_attr( $sort_title ); ?>"
			style="display:inline-flex;align-items:center;gap:3px;height:30px;padding:0 8px;margin-right:4px;vertical-align:top;"
			onclick="var f=this.form;if(f&&f.pgd_sort){f.pgd_sort.value='<?php echo esc_js( $next_sort ); ?>';f.submit();}"
		>
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
			</svg>
			<span style="font-size:11px;font-weight:700;line-height:1;"><?php echo 'asc' === $sort ? '&uarr;' : '&darr;'; ?></span>
		</button>
		<?php
	}

	public function apply_type_filter_query( WP_Query $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'post' !== $query->get( 'post_type' ) ) {
			return;
		}
		if ( empty( $_GET['orderby'] ) ) {
			$sort = sanitize_key( $_GET['pgd_sort'] ?? 'asc' );
			$query->set( 'orderby', 'date' );
			$query->set( 'order', 'desc' === $sort ? 'DESC' : 'ASC' );
		}
		$ctype = sanitize_key( $_GET['pgd_content_type'] ?? '' );
		if ( '' === $ctype ) {
			return;
		}
		if ( 'article' === $ctype ) {
			$query->set(
				'meta_query',
				array(
					'relation' => 'OR',
					array( 'key' => '_pgd_content_type', 'value' => 'article' ),
					array( 'key' => '_pgd_content_type', 'compare' => 'NOT EXISTS' ),
				)
			);
		} else {
			$query->set(
				'meta_query',
				array(
					array( 'key' => '_pgd_content_type', 'value' => $ctype ),
				)
			);
		}
	}

	public function render_notices_page() {
		$new_notice_url = admin_url( 'post-new.php?pgd_content_type=notice' );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Quản lý thông báo</h1>
			<a href="<?php echo esc_url( $new_notice_url ); ?>" id="pgd-add-notice-btn" class="page-title-action">Thêm thông báo</a>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th style="width:52px;text-align:center;">STT</th>
						<th>Tiêu đề thông báo</th>
						<th style="width:150px;">Phân loại</th>
						<th style="width:160px;">Số văn bản</th>
						<th style="width:180px;">Người đăng</th>
						<th style="width:140px;">Trạng thái</th>
					</tr>
				</thead>
				<tbody id="pgd-notices-tbody">
					<tr><td colspan="6">Đang tải dữ liệu...</td></tr>
				</tbody>
			</table>
			<?php $this->render_preview_modal(); ?>
		</div>
		<?php
	}

	public function render_workflow_page() {
		?>
		<div class="wrap">
			<h1>Quy trình kiểm duyệt (Soạn thảo &rarr; Gửi duyệt &rarr; Phê duyệt &rarr; Xuất bản)</h1>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<ul class="subsubsub">
				<li><a href="#" class="pgd-wf-filter current" data-status="all">Tất cả</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="draft">Soạn thảo</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="pending">Chờ duyệt</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="approved">Đã phê duyệt</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="published">Đã xuất bản</a> |</li>
				<li><a href="#" class="pgd-wf-filter" data-status="rejected">Từ chối</a></li>
			</ul>
			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:52px;">STT</th>
						<th class="manage-column column-primary">Tiêu đề</th>
						<th class="manage-column" style="width:120px;">Loại</th>
						<th class="manage-column" style="width:130px;">Trạng thái</th>
						<th class="manage-column" style="width:290px;">Chuyển bước quy trình</th>
					</tr>
				</thead>
				<tbody id="pgd-wf-tbody"></tbody>
			</table>
			<?php $this->render_preview_modal(); ?>
		</div>
		<?php
	}

	public function render_schedule_page() {
		?>
		<div class="wrap">
			<h1>Lập lịch xuất bản (Hẹn ngày đăng &amp; ngày ngừng hiển thị)</h1>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column column-primary" style="width:35%;">Tin bài / Thông báo</th>
						<th class="manage-column" style="width:14%;">Trạng thái</th>
						<th class="manage-column" style="width:23%;">Ngày giờ đăng</th>
						<th class="manage-column" style="width:23%;">Ngày giờ ngừng hiển thị</th>
					</tr>
				</thead>
				<tbody id="pgd-sched-tbody"></tbody>
			</table>
		</div>
		<?php
	}

	public function render_revisions_page() {
		?>
		<div class="wrap">
			<h1>Lịch sử chỉnh sửa &amp; Phiên bản</h1>
			<hr class="wp-header-end">
			<div id="pgd-content-notice" class="notice is-dismissible" style="display:none;"><p></p></div>
			<table class="wp-list-table widefat fixed striped table-view-list" style="margin-top:12px;">
				<thead>
					<tr>
						<th class="manage-column" style="width:5%;text-align:center;">STT</th>
						<th class="manage-column" style="width:8%;">Phiên bản</th>
						<th class="manage-column column-primary" style="width:43%;">Tiêu đề tại thời điểm lưu</th>
						<th class="manage-column" style="width:16%;">Hành động</th>
						<th class="manage-column" style="width:13%;">Người thực hiện</th>
						<th class="manage-column" style="width:15%;">Thời gian</th>
					</tr>
				</thead>
				<tbody id="pgd-rev-tbody"></tbody>
			</table>
			<div id="pgd-rev-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
				<div class="pgd-modal-backdrop"></div>
				<div class="pgd-modal-dialog pgd-modal-wide">
					<div class="pgd-modal-header">
						<h2 id="pgd-rv-modal-title">Chi tiết phiên bản</h2>
						<button type="button" class="pgd-modal-close pgd-rv-close" aria-label="Đóng">&times;</button>
					</div>
					<div class="pgd-modal-body" style="flex:1;display:flex;flex-direction:column;min-height:0;overflow:hidden;">
						<p style="margin:0 0 12px;font-size:15px;"><strong>Tiêu đề:</strong> <span id="pgd-rv-title"></span></p>
						<div style="flex:1;min-height:0;border:1px solid #dcdcde;padding:20px 26px;border-radius:6px;background:#fff;overflow:auto;font-size:15px;line-height:1.75;" id="pgd-rv-content"></div>
						<div class="pgd-modal-footer" style="margin-top:14px;flex-shrink:0;">
							<button type="button" class="button button-primary pgd-rv-close">Đóng</button>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function replace_post_row_view_action( $actions, $post ) {
		if ( $post && 'post' === $post->post_type ) {
			$actions['view'] = '<a href="#" class="pgd-list-preview" data-id="' . (int) $post->ID . '">Xem trước</a>';
		}
		return $actions;
	}

	public function always_show_trash_view( $views ) {
		if ( ! isset( $views['trash'] ) ) {
			$counts         = wp_count_posts( 'post' );
			$trash_count    = isset( $counts->trash ) ? (int) $counts->trash : 0;
			$current_status = sanitize_key( $_GET['post_status'] ?? '' );
			$class          = 'trash' === $current_status ? ' class="current"' : '';
			$url            = admin_url( 'edit.php?post_status=trash&post_type=post' );
			$views['trash'] = sprintf( '<a href="%s"%s>Thùng rác <span class="count">(%d)</span></a>', esc_url( $url ), $class, $trash_count );
		}
		return $views;
	}

	public function render_post_preview_footer() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->post_type ) {
			$this->render_preview_modal();
		}
	}

	private function render_preview_modal() {
		?>
		<div id="pgd-preview-modal" class="pgd-modal" style="display:none;" role="dialog" aria-modal="true">
			<div class="pgd-modal-backdrop"></div>
			<div class="pgd-modal-dialog" style="width:95vw;max-width:980px;max-height:92vh;display:flex;flex-direction:column;">
				<div class="pgd-modal-header">
					<h2 id="pgd-pv-modal-title">Xem trước bài viết trên Web</h2>
					<button type="button" class="pgd-modal-close pgd-pv-close" aria-label="Đóng">&times;</button>
				</div>
				<div class="pgd-modal-body" style="padding:24px 32px;background:#fff;overflow-y:auto;">
					<div style="max-width:910px;margin:0 auto;">
						<div id="pgd-pv-breadcrumb" style="font-size:13px;color:#525252;margin-bottom:10px;"></div>
						<h1 id="pgd-pv-title" style="margin:0 0 12px;font-size:26px;font-weight:700;line-height:1.3;color:#171717;"></h1>
						<div id="pgd-pv-meta" style="color:#525252;font-size:13px;padding-bottom:16px;margin-bottom:20px;border-bottom:1px solid #e5e5e5;"></div>
						<div id="pgd-pv-content"></div>
						<div id="pgd-pv-source" style="margin-top:20px;padding:10px 14px;background:#fafafa;border:1px solid #e5e5e5;border-radius:6px;font-size:13px;color:#404040;display:none;"></div>
					</div>
					<div class="pgd-modal-footer">
						<button type="button" class="button button-primary pgd-pv-close">Đóng</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
