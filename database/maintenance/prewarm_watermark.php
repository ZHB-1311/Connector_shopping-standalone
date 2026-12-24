<?php
/**
 * 商品图/PDF 实时水印缓存预热：把 public/storage/product/ 下全部可水印素材的水印副本
 * 提前生成，让详情页/列表的首次访问直接命中 Apache 静态返回，不再等待 PHP 现场合成。
 *
 * 背景（2026-11-14 实测）：源图 14.5 万张、源 PDF 15.1 万个，水印缓存只覆盖约 3% / 0.1%；
 * 冷合成单张图 ~2.4s（11MP 大图 ~11s，提速后 ~1s 上下）、PDF ~5s，首次访问明显卡顿。
 *
 * 范围：public/storage/product/ 全部 jpg/jpeg/png/gif/webp/pdf。与线上 WatermarkService::mapUrl
 * 完全同一口径判断「哪些文件会打水印」——logoimg/epdf/sgsimg/comimg/img3dlist 以及
 * 素材目录扫描出的 mediaImages/mediaPdfs 都落在这批 product 目录里，一并覆盖。
 * FPDI 解析不了的 PDF（约 1/3）会自动「复制原文件进缓存」占位，仍由 root 定时任务
 * watermark_pdf_gs.sh（每 2 分钟）补打水印；超过 20MB 的 PDF 同样走该回退。
 *
 * 幂等：缓存文件已存在就跳过，可随时中断续跑；dry 跑一遍后再 run，命中数应为 0。
 * 内存：单文件峰值图片 ~42MB（11MP 大图 ~140MB，>20MP 的跳过）、PDF ~50MB，逐个生成不累积。
 * 耗时参考：图片 8 分片约 8–12 小时、PDF 8 分片约 15–20 小时（CPU 密集，建议低峰跑）。
 *
 * 用法（服务器上，项目根目录；必须以 www 身份跑，避免 runtime/storage 出现 root 属主文件）：
 *   /www/server/php/82/bin/php database/etl/prewarm_watermark.php dry img|pdf
 *   /www/server/php/82/bin/php database/etl/prewarm_watermark.php run img|pdf [分片号] [总分片]
 * 多进程示例（8 片并发，CPU 32 核）：
 *   for i in 1 2 3 4 5 6 7 8; do /www/server/php/82/bin/php database/etl/prewarm_watermark.php run img $i 8 & done; wait
 *
 * 回滚：直接 rm -rf public/storage/watermark_image_cache（纯派生缓存，可随时重建）。
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

require __DIR__ . '/../../vendor/autoload.php';

$app = new \think\App();
$app->initialize();

$mode  = $argv[1] ?? 'dry';             // dry=只统计不生成 / run=实际生成
$kind  = $argv[2] ?? 'img';             // img=图片（jpg/jpeg/png/gif/webp）/ pdf=PDF，分两批跑（先图后 PDF）
$shard = max(1, (int) ($argv[3] ?? 1)); // 当前分片号（从 1 起）
$of    = max(1, (int) ($argv[4] ?? 1)); // 总分片数
if (!in_array($mode, ['dry', 'run'], true) || !in_array($kind, ['img', 'pdf'], true)) {
    fwrite(STDERR, "用法：php prewarm_watermark.php dry|run img|pdf [分片号] [总分片]\n");
    exit(1);
}
if ($of > 1 && $shard > $of) {
    fwrite(STDERR, "分片号 {$shard} 超过总分片数 {$of}\n");
    exit(1);
}

const PROGRESS_EVERY = 200;   // 每生成多少个文件打印一次进度
const MAX_PIXELS = 20000000;  // 超过 2000 万像素的图片跳过（GD 双缓冲 ~184MB，接近 CLI 512M 上限，留给线上按需回退）

$exts = $kind === 'pdf' ? ['pdf'] : ['jpg', 'jpeg', 'png', 'gif', 'webp'];

$base = $app->getRootPath() . 'public/storage/product';
if (!is_dir($base)) {
    fwrite(STDERR, "目录不存在: {$base}\n");
    exit(1);
}

$stats = ['scanned' => 0, 'have' => 0, 'made' => 0, 'fail' => 0, 'skip_big' => 0, 'skip_other' => 0];
$todo        = 0;      // dry 模式下统计待生成数
$bytesSum    = 0;      // 抽样源文件字节合计，用于估算总量
$bytesN      = 0;
$t0          = microtime(true);

// 一次性列出全部顶层商品目录（~13 万个，内存 ~15MB），按下标取模分片，各进程互不重叠
$entries = scandir($base) ?: [];
$dirs = [];
foreach ($entries as $d) {
    if ($d === '.' || $d === '..') {
        continue;
    }
    if (is_dir($base . '/' . $d)) {
        $dirs[] = $d;
    }
}
unset($entries);

printf("[shard %d/%d] kind=%s mode=%s dirs=%d start=%s\n", $shard, $of, $kind, $mode, count($dirs), date('H:i:s'));

foreach ($dirs as $i => $dir) {
    // 按目录下标取模分片：与 prewarm_thumbs 同一思路，保证 8 个进程处理互不相同的商品目录
    if (($i % $of) !== ($shard - 1)) {
        continue;
    }
    $dirAbs = $base . '/' . $dir;
    foreach (scandir($dirAbs) ?: [] as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        $fileAbs = $dirAbs . '/' . $file;
        if (!is_file($fileAbs)) {
            continue;    // 跳过子目录（水印链路只处理文件）
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $exts, true)) {
            continue;    // 只处理本批次（图/PDF）关心的扩展名
        }
        $stats['scanned']++;

        $rel = 'product/' . $dir . '/' . $file;

        // 与线上 WatermarkService::isWatermarkable 同口径：文件名已含 _watermark 的是
        // 「预烘焙水印副本」，不再二次打水印（⚠ mapUrl 对这类文件返回的是原 URL 而非空串，
        // 不能靠 mapUrl 区分——第一轮预热就是把缓存路径喂给 ensureCacheFile 导致 15 万 fail 的教训）
        if (strpos($file, '_watermark') !== false) {
            $stats['skip_other']++;
            continue;
        }

        // 内联拼缓存名（与 WatermarkService::watermarkName 同规则：<名>_watermark.<扩展>），判断是否已缓存
        // ⚠ 扩展名必须沿用源文件原始大小写（Linux 区分大小写，.JPG 不能按 .jpg 找），白名单过滤才用小写 $ext
        $extRaw = pathinfo($rel, PATHINFO_EXTENSION);
        $dirPart = dirname($rel);
        $cacheName = ($dirPart !== '.' ? $dirPart . '/' : '')
            . pathinfo($rel, PATHINFO_FILENAME) . '_watermark'
            . ($extRaw !== '' ? '.' . $extRaw : '');
        if (is_file(\app\common\service\WatermarkService::cachePath($cacheName))) {
            $stats['have']++;
            continue;
        }
        $todo++;
        $bytesSum += filesize($fileAbs);
        $bytesN++;
        if ($mode === 'dry') {
            continue;    // dry 只统计，不动磁盘
        }

        // 超大图跳过（避免逼近 CLI 内存上限），数量单独记，宁可留线上慢点也别把预热进程打死
        if ($kind === 'img') {
            $dim = @getimagesize($fileAbs);
            if ($dim && $dim[0] * $dim[1] > MAX_PIXELS) {
                $stats['skip_big']++;
                continue;
            }
        }

        try {
            // ensureCacheFileRaw：传「原图原始路径」，缓存缺失就合成（图片 GD / PDF FPDI，失败回退复制原文件）
            $made = \app\common\service\WatermarkService::ensureCacheFileRaw($rel);
            if ($made !== null && is_file($made)) {
                $stats['made']++;
            } else {
                $stats['fail']++;
                if ($stats['fail'] <= 5) {
                    fwrite(STDERR, '[fail-null] ' . $rel . "\n");    // 源文件读不到等极端情况
                }
            }
        } catch (\Throwable $e) {
            $stats['fail']++;
            if ($stats['fail'] <= 5) {
                fwrite(STDERR, '[fail] ' . $rel . ': ' . $e->getMessage() . "\n");
            }
        }

        // 定期打印进度，方便 nohup 日志里观察是否卡住
        if ($stats['made'] > 0 && $stats['made'] % PROGRESS_EVERY === 0) {
            printf(
                "[shard %d/%d] scanned=%d made=%d have=%d fail=%d skip_big=%d elapsed=%.0fs\n",
                $shard,
                $of,
                $stats['scanned'],
                $stats['made'],
                $stats['have'],
                $stats['fail'],
                $stats['skip_big'],
                microtime(true) - $t0
            );
        }
    }
}

$avgKB = $bytesN > 0 ? (int) ($bytesSum / $bytesN / 1024) : 0;
printf(
    "%s done: kind=%s shard=%d/%d scanned=%d todo=%d have=%d made=%d fail=%d skip_big=%d skip_other=%d avgSrcKB=%d elapsed=%.0fs\n",
    $mode,
    $kind,
    $shard,
    $of,
    $stats['scanned'],
    $todo,
    $stats['have'],
    $stats['made'],
    $stats['fail'],
    $stats['skip_big'],
    $stats['skip_other'],
    $avgKB,
    microtime(true) - $t0
);
