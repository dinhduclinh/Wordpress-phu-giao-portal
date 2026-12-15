<?php
/**
 * Excel (.xls) & Printable PDF template exporter for Báo cáo và thống kê.
 */

defined( 'ABSPATH' ) || exit;

class PGD_Report_Export {

	public static function init() {
		add_action( 'admin_post_pgd_export_report', array( __CLASS__, 'handle_export' ) );
	}

	public static function handle_export() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'Bạn không có quyền xuất báo cáo.', 403 );
		}
		check_admin_referer( 'pgd_export_report' );

		$type   = sanitize_key( (string) ( $_GET['report_type'] ?? 'summary' ) );
		$format = sanitize_key( (string) ( $_GET['format'] ?? 'excel' ) );
		$from   = sanitize_text_field( (string) ( $_GET['from'] ?? '' ) );
		$to     = sanitize_text_field( (string) ( $_GET['to'] ?? '' ) );
		$unit   = sanitize_text_field( (string) ( $_GET['unit'] ?? 'UBND Xã Phú Giáo' ) );
		if ( '' === $unit ) {
			$unit = 'UBND Xã Phú Giáo';
		}

		if ( ! in_array( $type, array( 'summary', 'traffic', 'articles', 'data_quality' ), true ) ) {
			$type = 'summary';
		}

		$data = PGD_Report_Repo::get_overview( $from, $to );
		if ( is_wp_error( $data ) ) {
			wp_die( esc_html( $data->get_error_message() ), 'Không thể xuất báo cáo', array( 'response' => 500 ) );
		}
		$titles      = array(
			'summary'      => 'BÁO CÁO TỔNG HỢP HOẠT ĐỘNG CỔNG THÔNG TIN & DỮ LIỆU SỐ',
			'traffic'      => 'BÁO CÁO THỐNG KÊ LƯỢT TRUY CẬP & NỘI DUNG QUAN TÂM',
			'articles'     => 'BÁO CÁO THỐNG KÊ TIN BÀI THEO TRẠNG THÁI & CHUYÊN MỤC',
			'data_quality' => 'BÁO CÁO RÀ SOÁT CHẤT LƯỢNG DỮ LIỆU HỆ THỐNG',
		);
		$report_title = $titles[ $type ];

		$body_html = self::render_report_body( $type, $data );

		if ( 'pdf' === $format ) {
			self::output_printable_pdf( $report_title, $unit, $data, $body_html );
			exit;
		}

		self::output_excel( $type, $report_title, $unit, $data, $body_html );
		exit;
	}

	private static function render_report_body( $type, $data ) {
		$traffic = $data['traffic'];
		$art     = $data['articles'];
		$dq      = $data['dataQuality'];
		ob_start();

		if ( 'summary' === $type || 'traffic' === $type ) :
			?>
			<h3>I. THỐNG KÊ TRUY CẬP HỆ THỐNG</h3>
			<table class="tbl">
				<thead>
					<tr>
						<th>Tổng lượt truy cập</th>
						<th>Phiên truy cập duy nhất</th>
						<th>Trung bình lượt / ngày</th>
						<th>Tổng lượt đọc tin bài</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td class="num"><?php echo esc_html( number_format_i18n( $traffic['totalVisits'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $traffic['uniqueVisitors'] ) ); ?></td>
						<td class="num"><?php echo esc_html( $traffic['avgDailyVisits'] ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $traffic['totalArticleViews'] ) ); ?></td>
					</tr>
				</tbody>
			</table>

			<h4>Nội dung tin bài được quan tâm nhiều nhất</h4>
			<table class="tbl">
				<thead>
					<tr>
						<th style="width:45px;">STT</th>
						<th>Tiêu đề bài viết</th>
						<th>Chuyên mục</th>
						<th>Ngày đăng</th>
						<th style="width:90px;">Lượt xem</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $traffic['topArticles'] ) ) : ?>
						<tr><td colspan="5" class="center">Chưa có dữ liệu bài viết</td></tr>
					<?php else : ?>
						<?php foreach ( $traffic['topArticles'] as $idx => $item ) : ?>
							<tr>
								<td class="center"><?php echo (int) ( $idx + 1 ); ?></td>
								<td><?php echo esc_html( $item['title'] ); ?></td>
								<td><?php echo esc_html( $item['category'] ); ?></td>
								<td class="center"><?php echo esc_html( $item['date'] ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $item['views'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<?php if ( ! empty( $traffic['topPages'] ) ) : ?>
			<h4>Trang / Chức năng được truy cập nhiều trong kỳ</h4>
			<table class="tbl">
				<thead>
					<tr>
						<th style="width:45px;">STT</th>
						<th>Trang / Nội dung</th>
						<th>Đường dẫn</th>
						<th style="width:100px;">Lượt truy cập</th>
						<th style="width:100px;">Phiên duy nhất</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $traffic['topPages'] as $idx => $pg ) : ?>
						<tr>
							<td class="center"><?php echo (int) ( $idx + 1 ); ?></td>
							<td><?php echo esc_html( $pg['title'] ); ?></td>
							<td><?php echo esc_html( $pg['path'] ); ?></td>
							<td class="num"><?php echo esc_html( number_format_i18n( $pg['visits'] ) ); ?></td>
							<td class="num"><?php echo esc_html( number_format_i18n( $pg['visitors'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
			<?php
		endif;

		if ( 'summary' === $type || 'articles' === $type ) :
			$s = $art['summary'];
			?>
			<h3><?php echo 'summary' === $type ? 'II.' : 'I.'; ?> THỐNG KÊ TIN BÀI</h3>
			<table class="tbl">
				<thead>
					<tr>
						<th>Đã xuất bản</th>
						<th>Chờ duyệt</th>
						<th>Bản nháp</th>
						<th>Lên lịch</th>
						<th>Đăng mới trong kỳ</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td class="num"><?php echo esc_html( number_format_i18n( $s['published'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $s['pending'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $s['draft'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $s['future'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $s['rangePublished'] ) ); ?></td>
					</tr>
				</tbody>
			</table>

			<h4>Phân bổ tin bài theo chuyên mục</h4>
			<table class="tbl">
				<thead>
					<tr>
						<th style="width:45px;">STT</th>
						<th>Chuyên mục</th>
						<th style="width:100px;">Số bài đã đăng</th>
						<th style="width:100px;">Số bài chờ duyệt</th>
						<th style="width:100px;">Tổng lượt xem</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $art['byCategory'] ) ) : ?>
						<tr><td colspan="5" class="center">Chưa có dữ liệu chuyên mục</td></tr>
					<?php else : ?>
						<?php foreach ( $art['byCategory'] as $idx => $cat ) : ?>
							<tr>
								<td class="center"><?php echo (int) ( $idx + 1 ); ?></td>
								<td><?php echo esc_html( $cat['name'] ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $cat['published'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $cat['pending'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( $cat['views'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			<?php
		endif;

		if ( 'summary' === $type || 'data_quality' === $type ) :
			$dqs      = $dq['summary'];
			$all_rows = array_merge(
				array_map( function ( $x ) { $x['group'] = 'Thiếu thông tin'; return $x; }, $dq['missing'] ),
				array_map( function ( $x ) { $x['group'] = 'Chưa xác minh'; return $x; }, $dq['unverified'] ),
				array_map( function ( $x ) { $x['group'] = 'Chưa cập nhật / Quá hạn'; return $x; }, $dq['stale'] )
			);
			?>
			<h3><?php echo 'summary' === $type ? 'III.' : 'I.'; ?> ĐÁNH GIÁ CHẤT LƯỢNG DỮ LIỆU</h3>
			<table class="tbl">
				<thead>
					<tr>
						<th>Thiếu thông tin</th>
						<th>Chưa xác minh / Chờ duyệt</th>
						<th>Chưa cập nhật / Quá hạn</th>
						<th>Tổng mục cần rà soát</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td class="num"><?php echo esc_html( number_format_i18n( $dqs['missingCount'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $dqs['unverifiedCount'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $dqs['staleCount'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $dqs['totalIssues'] ) ); ?></td>
					</tr>
				</tbody>
			</table>

			<h4>Danh sách dữ liệu cần bổ sung / xác minh / cập nhật</h4>
			<table class="tbl">
				<thead>
					<tr>
						<th style="width:45px;">STT</th>
						<th style="width:140px;">Nhóm cảnh báo</th>
						<th style="width:130px;">Phân hệ</th>
						<th>Đối tượng / Tiêu đề</th>
						<th>Chi tiết vấn đề</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $all_rows ) ) : ?>
						<tr><td colspan="5" class="center">Dữ liệu hệ thống đạt chuẩn, không phát hiện mục thiếu sót.</td></tr>
					<?php else : ?>
						<?php foreach ( $all_rows as $idx => $row ) : ?>
							<tr>
								<td class="center"><?php echo (int) ( $idx + 1 ); ?></td>
								<td><?php echo esc_html( $row['group'] ); ?></td>
								<td><?php echo esc_html( $row['module'] ); ?></td>
								<td><?php echo esc_html( $row['title'] ); ?></td>
								<td><?php echo esc_html( $row['issue'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			<?php
		endif;

		return ob_get_clean();
	}

	private static function output_excel( $type, $report_title, $unit, $data, $body_html ) {
		$filename = 'bao-cao-' . $type . '-' . gmdate( 'Ymd-His' ) . '.xls';

		header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		echo "\xEF\xBB\xBF";
		?>
<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="UTF-8" />
<style>
	body { font-family: "Times New Roman", serif; font-size: 13px; color: #111; }
	.hdr { text-align: center; font-weight: bold; }
	.tbl { border-collapse: collapse; width: 100%; margin: 8px 0 16px; }
	.tbl th, .tbl td { border: 1px solid #333; padding: 6px 8px; vertical-align: middle; }
	.tbl th { background: #e6f4ea; font-weight: bold; text-align: center; }
	.num { text-align: right; }
	.center { text-align: center; }
	h3 { margin: 14px 0 6px; font-size: 14px; color: #065f46; }
	h4 { margin: 10px 0 4px; font-size: 13px; }
</style>
</head>
<body>
	<table>
		<tr><td colspan="5" class="hdr" style="font-size:13px;"><?php echo esc_html( mb_strtoupper( $unit, 'UTF-8' ) ); ?> — CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM (Độc lập - Tự do - Hạnh phúc)</td></tr>
		<tr><td colspan="5" class="hdr" style="font-size:16px;padding:8px 0;"><?php echo esc_html( $report_title ); ?></td></tr>
		<tr><td colspan="5" class="center">Kỳ báo cáo: Từ <?php echo esc_html( $data['range']['from'] ); ?> đến <?php echo esc_html( $data['range']['to'] ); ?> | Ngày xuất: <?php echo esc_html( $data['generatedAt'] ); ?></td></tr>
	</table>
	<?php echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</body>
</html>
		<?php
	}

	private static function output_printable_pdf( $report_title, $unit, $data, $body_html ) {
		header( 'Content-Type: text/html; charset=UTF-8' );
		$current_user = wp_get_current_user();
		$creator      = $current_user && $current_user->display_name ? $current_user->display_name : 'Quản trị viên';
		?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8" />
<title><?php echo esc_html( $report_title ); ?></title>
<style>
	@page { size: A4 portrait; margin: 15mm 14mm; }
	* { box-sizing: border-box; }
	body { font-family: "Times New Roman", Times, serif; font-size: 13px; line-height: 1.45; color: #0f172a; margin: 0; background: #f1f5f9; }
	.toolbar { position: sticky; top: 0; z-index: 10; background: #0f172a; color: #fff; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; font-family: system-ui, sans-serif; }
	.toolbar button { background: #15803d; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 13px; }
	.toolbar button:hover { background: #166534; }
	.sheet { max-width: 210mm; margin: 20px auto; background: #fff; padding: 18mm 16mm; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12); }
	.gov-header { display: flex; justify-content: space-between; text-align: center; margin-bottom: 18px; }
	.gov-col { width: 48%; }
	.gov-unit { font-weight: bold; text-transform: uppercase; font-size: 13px; }
	.gov-sub { font-weight: bold; font-size: 12px; }
	.gov-line { width: 120px; height: 1px; background: #0f172a; margin: 4px auto 0; }
	.doc-title { text-align: center; margin: 16px 0 6px; font-size: 16px; font-weight: bold; text-transform: uppercase; }
	.doc-range { text-align: center; font-style: italic; margin-bottom: 18px; color: #334155; }
	h3 { margin: 16px 0 8px; font-size: 14px; color: #065f46; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
	h4 { margin: 12px 0 6px; font-size: 13px; }
	.tbl { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 12.5px; }
	.tbl th, .tbl td { border: 1px solid #334155; padding: 6px 8px; }
	.tbl th { background: #ecfdf5; font-weight: bold; text-align: center; }
	.num { text-align: right; font-variant-numeric: tabular-nums; }
	.center { text-align: center; }
	.signs { display: flex; justify-content: space-between; margin-top: 28px; text-align: center; page-break-inside: avoid; }
	.sign-box { width: 42%; }
	.sign-title { font-weight: bold; text-transform: uppercase; font-size: 12.5px; }
	.sign-note { font-style: italic; font-size: 11.5px; color: #475569; margin-bottom: 54px; }
	@media print {
		body { background: #fff; }
		.toolbar { display: none !important; }
		.sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
	}
</style>
</head>
<body>
	<div class="toolbar">
		<span>Bản xem trước mẫu báo cáo hành chính (PDF / In ấn)</span>
		<button type="button" onclick="window.print()">In / Lưu thành PDF</button>
	</div>
	<div class="sheet">
		<div class="gov-header">
			<div class="gov-col">
				<div class="gov-unit"><?php echo esc_html( $unit ); ?></div>
				<div class="gov-sub">CỔNG THÔNG TIN PHÚ GIÁO</div>
				<div class="gov-line"></div>
			</div>
			<div class="gov-col">
				<div class="gov-unit">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
				<div class="gov-sub">Độc lập - Tự do - Hạnh phúc</div>
				<div class="gov-line"></div>
			</div>
		</div>

		<div class="doc-title"><?php echo esc_html( $report_title ); ?></div>
		<div class="doc-range">Kỳ thống kê: Từ ngày <?php echo esc_html( $data['range']['from'] ); ?> đến ngày <?php echo esc_html( $data['range']['to'] ); ?> &bull; Ngày lập: <?php echo esc_html( $data['generatedAt'] ); ?></div>

		<?php echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<div class="signs">
			<div class="sign-box">
				<div class="sign-title">Người lập báo cáo</div>
				<div class="sign-note">(Ký, ghi rõ họ tên)</div>
				<div><strong><?php echo esc_html( $creator ); ?></strong></div>
			</div>
			<div class="sign-box">
				<div class="sign-title">Phụ trách đơn vị</div>
				<div class="sign-note">(Ký, đóng dấu)</div>
			</div>
		</div>
	</div>
	<script>
		window.addEventListener('load', function () {
			setTimeout(function () { window.print(); }, 350);
		});
	</script>
</body>
</html>
		<?php
	}
}
