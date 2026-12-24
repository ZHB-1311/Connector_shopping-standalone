<?php
/**
 * stamp_pdf.php —— 给 PDF 逐页盖上旧站水印图 database/etl/watermark/fr_watermark.png
 *
 * 用途：站点 php-fpm 禁了 exec、且免费版 FPDI 读不了部分 PDF（压缩 xref/加密/损坏），
 * 这部分由 root 定时任务 watermark_pdf_gs.sh 先调 ghostscript 修复重建，再调本脚本盖图。
 *
 * 用法（CLI）：
 *   php stamp_pdf.php <输入.pdf> <输出.pdf>
 * 退出码 0 = 成功，非 0 = 失败（失败时调用方保留原样并记日志）。
 */

// 项目根目录：本文件在 <root>/database/etl/watermark/ 下，往上三级
$root = dirname(__DIR__, 3);

require $root . '/vendor/autoload.php';

$src = $argv[1] ?? '';
$dst = $argv[2] ?? '';
$overlay = __DIR__ . '/fr_watermark.png';

// 参数/素材校验：任一不满足直接退出，调用方会按失败处理
if ($src === '' || $dst === '' || !is_file($src) || !is_file($overlay)) {
    fwrite(STDERR, "usage: php stamp_pdf.php <in.pdf> <out.pdf> (overlay missing?)\n");
    exit(2);
}

try {
    // 用与站点运行时同一套 FPDI+TCPDF，保证产出一致
    $pdf = new \setasign\Fpdi\Tcpdf\Fpdi();
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    $pageCount = $pdf->setSourceFile($src);

    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
        $tpl = $pdf->importPage($pageNo);
        $size = $pdf->getTemplateSize($tpl);

        // 页面方向按原页宽高判定，保持横/竖向不翻车
        $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
        $pdf->AddPage($orientation, [$size['width'], $size['height']]);
        $pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);

        // 以页宽缩放水印图，纵向循环铺满（1871:1323 = 原图比例；A4 横向正好一张）
        $tileW = $size['width'];
        $tileH = $tileW * 1323 / 1871;
        for ($ty = 0; $ty < $size['height']; $ty += $tileH) {
            $pdf->Image($overlay, 0, $ty, $tileW, $tileH, 'PNG', '', '', false, 300, '', false, false, 0);
        }
    }

    $pdf->Output($dst, 'F');
    exit(is_file($dst) && filesize($dst) > 0 ? 0 : 3);
} catch (\Throwable $e) {
    fwrite(STDERR, 'stamp failed: ' . $e->getMessage() . "\n");
    exit(1);
}
