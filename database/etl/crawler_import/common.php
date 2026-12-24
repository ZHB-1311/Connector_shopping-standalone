<?php
/**
 * common.php —— 爬虫导入批次脚本基地的公共引导（不单独运行，只被同目录脚本 require）
 *
 * 规则（2026-12-09 / 2026-12-10 / 2026-12-17 用户确认，详见 README.md）：
 *   1) 上传数据只能落在来源对应的一级分类树下（六根锁定）
 *   2) 跨文件重复型号按优先级 LC > HQ > YLM > MZ > DJ > YH 取一条
 *   3) 每个批次复用本目录脚本，只传「批次目录 + dry/run」，不再每次生成新脚本
 */
use think\facade\Db;

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING & ~E_NOTICE);
ini_set('memory_limit', '2048M');
@set_time_limit(0);

// 服务器站点根目录（脚本一律在服务器上跑）
const CI_ROOT = '/www/wwwroot/connector_shopping/';

// 来源配置：文件名前缀 => 来源信息；priority 越小越优先（跨文件重复型号归它）
//    注意：priority 按用户口径 LC>HQ>YLM>MZ>DJ>YH，正好等于 ps 从小到大
const CI_SOURCES = [
    'lc2'  => ['ps' => 2, 'root' => 2221, 'root_name' => 'LC 连接器2',  'priority' => 1],
    'hq3'  => ['ps' => 3, 'root' => 2443, 'root_name' => 'HQ 连接器3',  'priority' => 2],
    'ylm4' => ['ps' => 4, 'root' => 2665, 'root_name' => 'YLM 连接器4', 'priority' => 3],
    'mz5'  => ['ps' => 5, 'root' => 2666, 'root_name' => 'MZ 连接器5',  'priority' => 4],
    'dj6'  => ['ps' => 6, 'root' => 3109, 'root_name' => 'DJ 连接器6',  'priority' => 5],
    'yh7'  => ['ps' => 7, 'root' => 3110, 'root_name' => 'YH 连接器7',  'priority' => 6],
];

// ci_boot：加载 TP8 框架（CLI），配置 .env / 数据库连接
function ci_boot(): void
{
    require CI_ROOT . 'vendor/autoload.php';
    $app = new \think\App(CI_ROOT);
    $app->initialize();
}

// ci_args：解析命令行参数 <批次目录> [dry|run] [--since='Y-m-d H:i:s']
function ci_args(): array
{
    global $argv;
    $dir = (string) ($argv[1] ?? '');
    if ($dir === '' || !is_dir($dir)) {
        fwrite(STDERR, "用法: php " . basename((string) ($argv[0] ?? '')) . " <批次目录> [dry|run] [--since='Y-m-d H:i:s']\n");
        exit(2);
    }
    $mode = (string) ($argv[2] ?? 'dry');
    $since = '';
    foreach ($argv as $a) {
        if (strpos((string) $a, '--since=') === 0) {
            $since = trim(substr((string) $a, 8), "'\"");
        }
    }
    return ['dir' => rtrim($dir, '/\\'), 'mode' => $mode === 'run' ? 'run' : 'dry', 'since' => $since];
}

// ci_scan_files：扫批次目录下的 xlsx，按文件名里的来源前缀映射到 ps/根，并按优先级排序返回
// 文件名需含 lc2 / hq3 / ylm4 / mz5 / dj6 / yh7 之一（如 lc2a.xlsx、ylm4.xlsx）
function ci_scan_files(string $dir): array
{
    $out = [];
    foreach (glob($dir . '/*.xlsx') ?: [] as $f) {
        $base = strtolower(basename($f));
        $hit = null;
        foreach (CI_SOURCES as $prefix => $cfg) {
            if (strpos($base, $prefix) !== false) {
                $hit = [$prefix, $cfg];
                break;
            }
        }
        if ($hit === null) {
            fwrite(STDERR, "无法识别来源前缀（文件名需含 lc2/hq3/ylm4/mz5/dj6/yh7 之一）: " . basename($f) . "\n");
            exit(2);
        }
        $out[] = [
            'file'      => $f,
            'prefix'    => $hit[0],
            'tag'       => preg_replace('/[^A-Za-z0-9_]/', '_', pathinfo($f, PATHINFO_FILENAME)),
            'ps'        => $hit[1]['ps'],
            'root'      => $hit[1]['root'],
            'root_name' => $hit[1]['root_name'],
            'priority'  => $hit[1]['priority'],
        ];
    }
    if (!$out) {
        fwrite(STDERR, "目录下没有 xlsx: $dir\n");
        exit(2);
    }
    // 按优先级升序（LC 最先），同优先级按文件名
    usort($out, fn ($a, $b) => $a['priority'] <=> $b['priority'] ?: strcmp($a['file'], $b['file']));
    return $out;
}

// ci_batch_id：批次标识（批次目录名清洗后），用于状态目录 / 备份表名 / 回滚文件名
function ci_batch_id(string $batchDir): string
{
    return preg_replace('/[^A-Za-z0-9_]/', '_', basename($batchDir));
}

// ci_state_dir：批次状态目录（job.json / source.xlsx / result.json / meta.json 都放这里，避开 worker 扫描的 runtime/crawler_import）
function ci_state_dir(string $batchDir): string
{
    $d = CI_ROOT . 'runtime/crawler_batch_' . ci_batch_id($batchDir) . '/';
    if (!is_dir($d)) {
        @mkdir($d, 0755, true);
    }
    return $d;
}

// ci_read_meta：读批次 meta.json（import.php 写入 since 等），没有返回 []
function ci_read_meta(string $batchDir): array
{
    $f = CI_ROOT . 'runtime/crawler_batch_' . ci_batch_id($batchDir) . '/meta.json';
    if (!is_file($f)) {
        return [];
    }
    $m = json_decode((string) file_get_contents($f), true);
    return is_array($m) ? $m : [];
}

// ci_write_meta：合并写入批次 meta.json
function ci_write_meta(string $batchDir, array $patch): void
{
    $f = CI_ROOT . 'runtime/crawler_batch_' . ci_batch_id($batchDir) . '/meta.json';
    $old = ci_read_meta($batchDir);
    file_put_contents($f, json_encode(array_merge($old, $patch), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

// ci_norm_name：类目名归一化（去括号内容、去空白、小写），与 CrawlerImportService::normText 同口径
function ci_norm_name(string $s): string
{
    $s = preg_replace('/[（(][^（）()]*[)）]/u', '', $s);
    $s = preg_replace('/\s+/u', '', $s);
    return mb_strtolower(trim((string) $s));
}

// ci_resolve_since：拿到批次的导入起点时间（meta.json 优先，其次 --since 参数），没有就报错退出
function ci_resolve_since(array $args): string
{
    $meta = ci_read_meta($args['dir']);
    $since = (string) ($meta['since'] ?? '');
    if ($since === '') {
        $since = (string) $args['since'];
    }
    if ($since === '') {
        fwrite(STDERR, "缺少批次起点时间：先跑 import.php 生成 meta.json，或用 --since='Y-m-d H:i:s' 指定\n");
        exit(2);
    }
    return $since;
}
