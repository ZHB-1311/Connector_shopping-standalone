<?php
/**
 * purge_stale_caches.php：清理「源图比缓存新」的派生缓存（实时水印副本 + 缩略图）。
 * 只删派生文件，不动源图与数据库；下一次访问按新图重新生成，删多了最多首访慢一次。
 *
 * 用法（服务器项目根目录，以 www 身份）：
 *   php database/etl/purge_stale_caches.php dry   # 只统计、打印样例
 *   php database/etl/purge_stale_caches.php run   # 真正删除
 *
 * 回滚：派生缓存会自动重建，无需备份；若要“恢复”只能重新预热。
 */
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

// 引入框架，拿 app() 根路径
require __DIR__ . '/../../vendor/autoload.php';
$app = new \think\App();
$app->initialize();

// 模式：dry 只统计，run 才删
$mode = (string) ($argv[1] ?? 'dry');
// public 根目录
$public = rtrim(app()->getRootPath(), '/\\') . '/public';
// 水印缓存目录
$cacheRoot = $public . '/storage/watermark_image_cache';
// 缩略图目录
$thumbRoot = $public . '/storage/thumb';

// 计数器
$scanned = 0;
$stale = 0;
$deleted = 0;
$missing = 0;
$samples = [];

// 缓存目录不存在时直接退出，避免异常
if (!is_dir($cacheRoot)) {
    echo "cache dir missing: {$cacheRoot}\n";
    exit(0);
}

// 递归遍历水印缓存，逐个反查源图 mtime
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($cacheRoot, FilesystemIterator::SKIP_DOTS)
);
foreach ($it as $file) {
    // 只处理文件，跳过目录
    if (!$file->isFile()) {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    // 只认带 _watermark 后缀的派生文件（旧的无后缀副本不在此列）
    if (stripos(basename($path), '_watermark.') === false) {
        continue;
    }
    $scanned++;
    // 缓存相对路径：watermark_image_cache/product/.../x_watermark.jpg
    $relCache = substr($path, strlen($public . '/storage/'));
    // 源图相对路径：去掉 watermark_image_cache/ 前缀与 _watermark 后缀
    $srcRel = substr($relCache, strlen('watermark_image_cache/'));
    $srcRel = preg_replace('/_watermark(\.[^.]+)$/i', '$1', $srcRel);
    $srcAbs = $public . '/storage/' . $srcRel;
    // 源图已删除（商品删除/改目录）→ 不处理，避免误删后无法重建
    if (!is_file($srcAbs)) {
        $missing++;
        continue;
    }
    // 缓存不比源图旧 → 正常，跳过
    if (@filemtime($srcAbs) <= @filemtime($path)) {
        continue;
    }
    $stale++;
    // 打印前 10 个样例，方便人工核对
    if (count($samples) < 10) {
        $samples[] = $srcRel;
    }
    // dry 模式不删
    if ($mode !== 'run') {
        continue;
    }
    // 删水印副本
    if (@unlink($path)) {
        $deleted++;
    }
    // 删对应缩略图：普通用户缩略图基于水印副本，staff 缩略图基于源图，两种都清
    foreach (scandir($thumbRoot) ?: [] as $wDir) {
        // 只认数字宽度目录（80~1200）
        if (!ctype_digit($wDir)) {
            continue;
        }
        foreach ([$relCache . '.webp', $srcRel . '.webp'] as $tr) {
            $f = $thumbRoot . '/' . $wDir . '/' . $tr;
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
}

// 汇总输出
echo "mode={$mode} scanned={$scanned} stale={$stale} deleted={$deleted} missing_src={$missing}\n";
// 打印样例
foreach ($samples as $s) {
    echo "  stale: {$s}\n";
}
