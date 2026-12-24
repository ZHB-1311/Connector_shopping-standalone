<?php
/**
 * 商品列表缩略图预热：给在售商品的首图生成 400px WebP 缩略图（/storage/thumb/400/...）。
 *
 * 背景：列表卡片图区约 190px 高，原图 935×650 / 70–100KB，分类页 42 个商品要下 8MB 图片；
 * 缩略图约 20KB，整页图片从 8MB 降到 1.5MB 左右（见 app/service/ThumbService.php）。
 * 缩略图本身是「按需生成 + 静态缓存」，本脚本只是把存量商品的首次生成成本提前跑掉，
 * 避免第一批访客触发大量同步缩放（每张约 30–600ms）。
 *
 * 只处理「水印缓存图已存在」的商品：水印缓存缺失时缩略图要先合成水印（0.3–0.6s/张），
 * 那种情况留给线上按需生成或 root 定时任务，不在本脚本里批量做（会跑很久且吃 CPU）。
 *
 * 幂等：目标文件已存在就跳过。
 *
 * 用法（服务器上，项目根目录；建议以 www 身份跑，避免 runtime 里出现 root 属主文件）：
 *   /www/server/php/82/bin/php database/etl/prewarm_thumbs.php dry
 *   /www/server/php/82/bin/php database/etl/prewarm_thumbs.php run [分片号] [总分片]
 * 多进程示例（8 片并发）：
 *   for i in 1 2 3 4 5 6 7 8; do php ... run $i 8 & done; wait
 *
 * 回滚：直接 rm -rf public/storage/thumb（缩略图是纯派生缓存，随时可重建）。
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

use think\facade\Db;

require __DIR__ . '/../../vendor/autoload.php';

$app = new \think\App();
$app->initialize();

$mode  = $argv[1] ?? 'dry';
$shard = max(1, (int) ($argv[2] ?? 1));
$of    = max(1, (int) ($argv[3] ?? 1));
if (!in_array($mode, ['dry', 'run'], true)) {
    fwrite(STDERR, "用法：php prewarm_thumbs.php dry|run [分片号] [总分片]\n");
    exit(1);
}

const WIDTH  = 400;
const BATCH  = 1000;
const WM_DIR = 'watermark_image_cache/';

$stats = ['scanned' => 0, 'have' => 0, 'made' => 0, 'skip_no_wm' => 0, 'skip_other' => 0, 'fail' => 0];
$lastId = 0;
$t0 = microtime(true);

while (true) {
    $rows = Db::name('goods')
        ->where('is_del', 2)
        ->where('id', '>', $lastId)
        ->field('id,logoimg,slider_image')
        ->order('id', 'asc')
        ->limit(BATCH)
        ->select()
        ->toArray();
    if (!$rows) {
        break;
    }

    foreach ($rows as $r) {
        $lastId = (int) $r['id'];
        if (($lastId % $of) !== ($shard - 1)) {
            continue;
        }
        $stats['scanned']++;

        // 与 goods_display_img() 同口径：优先 logoimg，否则轮播首图
        $url = '';
        if (!empty($r['logoimg'])) {
            $url = (string) $r['logoimg'];
        } else {
            $arr = @json_decode((string) $r['slider_image'], true);
            if (is_array($arr) && !empty($arr[0])) {
                $url = (string) $arr[0];
            }
        }
        if ($url === '') {
            $stats['skip_other']++;
            continue;
        }

        // 普通用户视角的展示地址（水印缓存地址）
        $mapped = \app\common\service\WatermarkService::mapUrl($url);
        if ($mapped === '') {
            $stats['skip_other']++;
            continue;
        }

        // 只处理水印缓存已就绪的，避免批量合成水印把 CPU 打满
        $srcRel = '';
        if (strpos($mapped, '/storage/' . WM_DIR) === 0) {
            $srcRel = WM_DIR . substr($mapped, strlen('/storage/' . WM_DIR));
            if (($q = strpos($srcRel, '?')) !== false) {
                $srcRel = substr($srcRel, 0, $q);
            }
            if (!is_file($app->getRootPath() . 'public/storage/' . $srcRel)) {
                $stats['skip_no_wm']++;
                continue;
            }
        }

        $thumbUrl = \app\common\service\ThumbService::url($mapped, WIDTH);
        $cacheAbs = thumbCachePath($thumbUrl);
        if ($cacheAbs === null) {
            $stats['skip_other']++;
            continue;
        }
        if (is_file($cacheAbs)) {
            $stats['have']++;
            continue;
        }
        if ($mode === 'dry') {
            $stats['made']++;
            continue;
        }

        $made = \app\common\service\ThumbService::ensureFile($mapped, WIDTH);
        if ($made !== null && is_file($made)) {
            $stats['made']++;
        } else {
            $stats['fail']++;
        }
    }

    if ($mode === 'run') {
        printf(
            "[shard %d/%d] scanned=%d made=%d have=%d skip_no_wm=%d skip_other=%d fail=%d elapsed=%.0fs\n",
            $shard,
            $of,
            $stats['scanned'],
            $stats['made'],
            $stats['have'],
            $stats['skip_no_wm'],
            $stats['skip_other'],
            $stats['fail'],
            microtime(true) - $t0
        );
    }
}

printf(
    "%s done: scanned=%d made=%d have=%d skip_no_wm=%d skip_other=%d fail=%d elapsed=%.1fs\n",
    $mode,
    $stats['scanned'],
    $stats['made'],
    $stats['have'],
    $stats['skip_no_wm'],
    $stats['skip_other'],
    $stats['fail'],
    microtime(true) - $t0
);

/** /storage/thumb/400/xxx.webp → public/storage/thumb/400/xxx.webp */
function thumbCachePath(string $thumbUrl)
{
    $prefix = \app\common\service\ThumbService::URL_PREFIX . '/';
    if (strpos($thumbUrl, $prefix) !== 0) {
        return null;
    }
    $path = substr($thumbUrl, strlen($prefix));
    if (($q = strpos($path, '?')) !== false) {
        $path = substr($path, 0, $q);
    }
    return app()->getRootPath() . 'public/storage/thumb/' . $path;
}
