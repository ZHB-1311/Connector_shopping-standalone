<?php
/**
 * 期刊缩略图补齐：为 sp_journal.address 里引用的图片生成 img_cache/220/*.webp
 *
 * 背景：期刊页面 <img :src="l.oimg"> 用的是 `JournalService` 拼出来的
 * `/img_cache/220/<相对路径去掉扩展名>.webp`（220 宽缩略图），
 * 这套缓存是**静态文件**、没有按需生成机制——新加的图没生成就会显示空白。
 *
 * 用法（服务器 root）：
 *   php database/etl/old_to_new/gen_journal_thumbs.php dry
 *   php database/etl/old_to_new/gen_journal_thumbs.php run
 *   php database/etl/old_to_new/gen_journal_thumbs.php run --id=190
 */

$ROOT = dirname(__DIR__, 3);
require $ROOT . '/vendor/autoload.php';
$app = new \think\App($ROOT . '/');
$app->initialize();

const W = 220;          // 缩略图宽（与既有 /img_cache/220/ 一致）
const Q = 80;           // webp 质量

$mode = $argv[1] ?? 'dry';
if (!in_array($mode, ['dry', 'run'], true)) {
    fwrite(STDERR, "用法: php gen_journal_thumbs.php dry|run [--id=190]\n");
    exit(1);
}
$opts = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z_]+)=(.*)$/', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$onlyId = isset($opts['id']) ? (int)$opts['id'] : 0;

if (!extension_loaded('gd') || !function_exists('imagewebp')) {
    fwrite(STDERR, "GD 或 webp 支持缺失\n");
    exit(1);
}

$db = \think\facade\Db::connect()->connect();
$sql = "SELECT id,name,address FROM sp_journal";
$rows = $onlyId > 0
    ? $db->query($sql . " WHERE id = " . $onlyId)->fetchAll(PDO::FETCH_ASSOC)
    : $db->query($sql . " ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$public = rtrim($ROOT, '/') . '/public';

// pathOf：从 img 值取出 /storage 开头的路径
function pathOf(string $u): string
{
    $u = str_replace('\\/', '/', $u);
    $u = preg_replace('#^(https?:)?//[^/]+#i', '', $u);
    $u = preg_replace('/[?#].*$/', '', $u);
    return strpos($u, '/storage/') === 0 ? $u : '';
}

$todo = [];      // target => source
$have = 0;
$noSource = [];
foreach ($rows as $r) {
    $arr = json_decode((string)$r['address'], true);
    if (!is_array($arr)) {
        continue;
    }
    foreach ($arr as $e) {
        $p = pathOf((string)($e['img'] ?? ''));
        if ($p === '') {
            continue;
        }
        $rel = ltrim($p, '/');
        $target = $public . '/img_cache/' . W . '/' . preg_replace('/\.[^.\/]+$/', '', $rel) . '.webp';
        if (is_file($target) && filesize($target) > 0) {
            $have++;
            continue;
        }
        if (!is_file($public . '/' . $rel)) {
            $noSource[] = $rel;
            continue;
        }
        $todo[$target] = $public . '/' . $rel;
    }
}

echo "已有缩略图: {$have}，待生成: " . count($todo) . "，源文件缺失: " . count($noSource) . PHP_EOL;
foreach (array_slice($noSource, 0, 5) as $s) {
    echo "   ! 源缺失 {$s}" . PHP_EOL;
}
$i = 0;
foreach ($todo as $t => $s) {
    if ($i++ < 3) {
        $dim = @getimagesize($s);
        echo "   + " . str_replace($public, '', $t) . ($dim ? "  ({$dim[0]}x{$dim[1]})" : '') . PHP_EOL;
    }
}

if ($mode === 'dry') {
    echo PHP_EOL . "=== DRY 结束，未生成文件 ===" . PHP_EOL;
    exit(0);
}

$done = 0;
$fail = 0;
foreach ($todo as $target => $src) {
    $info = @getimagesize($src);
    if (!$info) {
        $fail++;
        continue;
    }
    $raw = @file_get_contents($src);
    $im = $raw === false ? false : @imagecreatefromstring($raw);
    if (!$im) {
        $fail++;
        continue;
    }
    $sw = imagesx($im);
    $sh = imagesy($im);
    $nw = min(W, $sw);
    $nh = (int)max(1, round($sh * $nw / $sw));
    $dst = imagecreatetruecolor($nw, $nh);
    // webp 支持透明
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $nw, $nh, $trans);
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $sw, $sh);

    $dir = dirname($target);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        $fail++;
        continue;
    }
    $tmp = $target . '.tmp' . getmypid();
    if (!@imagewebp($dst, $tmp, Q) || !@rename($tmp, $target)) {
        @unlink($tmp);
        $fail++;
    } else {
        $done++;
    }
    imagedestroy($im);
    imagedestroy($dst);
}

@exec('chown -R www:www ' . escapeshellarg($public . '/img_cache') . ' 2>/dev/null');
echo PHP_EOL . "=== RUN 完成 === 生成 {$done}，失败 {$fail}" . PHP_EOL;
