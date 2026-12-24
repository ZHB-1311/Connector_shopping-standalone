<?php
/**
 * import.php —— 爬虫批次导入（按优先级顺序导入；跨文件重复型号归高优先级来源）
 *
 * 口径：
 *   - 前置 prep.php 已把类目路径锁定到对应品牌一级分类（数据只落六个根下）
 *   - 跨文件重复型号优先级：LC(2) > HQ(3) > YLM(4) > MZ(5) > DJ(6) > YH(7)
 *     做法：按优先级顺序逐个文件导入 + dup_action=skip → 先导入的高优先级行留下，低优先级同型号被跳过
 *   - 导入副本应已删「图片链接/数据手册PDF链接」两列（不写库、不下载）
 *   - add_glm=true、download_pdf=false；导入后按本文件 id 水位线补 is_drawing=1
 *   - 导入起点时间 since 写入状态目录 meta.json，供 bzdw.php / filter_build.php 复用
 *
 * 用法：[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/import.php /tmp/hyc_import1217 dry|run'
 */
require __DIR__ . '/common.php';
use think\facade\Db;

ci_boot();

$args = ci_args();
$run = $args['mode'] === 'run';
$files = ci_scan_files($args['dir']);   // 已按优先级排序（LC 最先）
$stateDir = ci_state_dir($args['dir']);
$base = $stateDir;

// ---- 1) 预扫各文件型号，统计跨文件重复（只读，不写库） ---- //
$skuOwner = [];       // sku => 最高优先级文件下标
$skuSeen = [];        // sku => [文件下标…]
foreach ($files as $i => $f) {
    $tmp = new \app\admin\service\CrawlerImportService();
    $parse = new ReflectionMethod($tmp, 'parseExcel');
    $parse->setAccessible(true);
    $rows = $parse->invoke($tmp, $f['file'])['rows'];
    $seenInFile = [];
    foreach ($rows as $r) {
        $sku = (string) ($r['sku'] ?? '');
        if ($sku === '' || isset($seenInFile[$sku])) {
            continue;
        }
        $seenInFile[$sku] = true;
        if (!isset($skuOwner[$sku])) {
            $skuOwner[$sku] = $i;   // 文件已按优先级排序 → 首见即最高优先级
        }
        $skuSeen[$sku][] = $i;
    }
    unset($tmp, $rows, $seenInFile);
}
$dupCross = [];
$dupTotal = 0;
$dupRowsSkipped = [];
foreach ($skuSeen as $sku => $idxs) {
    if (count($idxs) > 1) {
        $dupTotal++;
        $win = $idxs[0];
        // 低优先级文件里这些行会被跳过
        foreach (array_slice($idxs, 1) as $loser) {
            $dupRowsSkipped[$loser] = ($dupRowsSkipped[$loser] ?? 0) + 1;
        }
        if (count($dupCross) < 20) {
            $dupCross[] = [
                'sku'    => $sku,
                'winner' => basename($files[$win]['file']),
                'losers' => array_map(fn ($x) => basename($files[$x]['file']), array_slice($idxs, 1)),
            ];
        }
    }
}
fwrite(STDERR, "跨文件重复型号: $dupTotal 个\n");

if (!$run) {
    $out = [
        'mode' => 'dry',
        'files' => array_map(fn ($f) => ['file' => basename($f['file']), 'ps' => $f['ps'], 'root' => $f['root']], $files),
        'cross_file_dup_skus' => $dupTotal,
        'cross_file_dup_samples' => $dupCross,
        'would_skip_in_file' => array_map(fn ($i, $n) => ['file' => basename($files[$i]['file']), 'rows' => $n], array_keys($dupRowsSkipped), $dupRowsSkipped),
    ];
    file_put_contents($stateDir . 'import_dry.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit(0);
}

// ---- 2) 正式导入 ---- //
$since = date('Y-m-d H:i:s');   // 本次批次起点（bzdw/filter_build 用）
$tables = ['goods', 'seller', 'goods_cate', 'cate_source_map', 'goods_rule_item', 'goods_rule_option'];
$before = [];
foreach ($tables as $t) {
    $before[$t] = (int) Db::name($t)->max('id');
}
$report = [];

foreach ($files as $i => $f) {
    $ps = $f['ps'];
    $t0 = microtime(true);
    $goodsMax = (int) Db::name('goods')->max('id');   // 本文件商品 id 水位线（同 ps 多文件必须逐文件取）

    $svc = new \app\admin\service\CrawlerImportService();
    $pc = $svc->precheck($f['file']);

    $opt = [
        'product_source' => $ps,
        'dup_action'     => 'skip',
        'download_pdf'   => false,
        'add_glm'        => true,
        'sellers'        => [],
        'cates'          => [],
        'spec_items'     => [],
        'spec_values'    => [],
    ];
    foreach ($pc['brands']['missing'] as $b) {
        $opt['sellers'][] = ['brand' => $b['brand'], 'code' => $b['code'], 'create' => true];
    }
    foreach ($pc['cates']['missing'] as $c) {
        $opt['cates'][] = ['path' => $c['path'], 'create' => true];
    }
    foreach ($pc['specs'] as $s) {
        foreach ($s['missing_items'] as $it) {
            $opt['spec_items'][] = ['cate_id' => $s['cate_id'], 'title' => $it['title'], 'values' => $it['values'], 'create' => true];
        }
        foreach ($s['missing_values'] as $it) {
            foreach (array_slice($it['values'], 0, 200) as $v) {
                $opt['spec_values'][] = ['cate_id' => $s['cate_id'], 'title' => $it['title'], 'value' => $v, 'create' => true];
            }
        }
    }

    // 作业目录放在状态目录下（避开 runtime/crawler_import，否则会被 cron worker 重复 runJob）
    $jobDir = $base . $f['tag'] . '/';
    if (!is_dir($jobDir)) {
        @mkdir($jobDir, 0755, true);
    }
    @copy($f['file'], $jobDir . 'source.xlsx');
    @file_put_contents($jobDir . 'job.json', json_encode($opt, JSON_UNESCAPED_UNICODE));

    $res = $svc->import($f['file'], $opt, null, $jobDir);
    $summary = $res['summary'];
    unset($res, $svc);

    $upd = Db::name('goods')->where('id', '>', $goodsMax)->where('Product_Source', $ps)->update(['is_drawing' => 1]);
    $goodsRows = Db::name('goods')->where('id', '>', $goodsMax)->where('Product_Source', $ps)->count();

    $report[] = [
        'file'                  => basename($f['file']),
        'product_source'        => $ps,
        'summary'               => $summary,
        'goods_rows_in_db'      => (int) $goodsRows,
        'is_drawing_updated'    => (int) $upd,
        'cross_file_skip_rows'  => (int) ($dupRowsSkipped[$i] ?? 0),
        'glm_end'               => $pc['glm']['end'] ?? null,
        'seconds'               => round(microtime(true) - $t0, 1),
    ];
    file_put_contents($stateDir . 'result.json', json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fwrite(STDERR, basename($f['file']) . ' done: ' . json_encode($summary, JSON_UNESCAPED_UNICODE) . "\n");
}

$created = [];
foreach ($tables as $t) {
    $created[$t] = (int) Db::name($t)->where('id', '>', $before[$t])->count();
}

$out = [
    'batch_dir'          => $args['dir'],
    'since'              => $since,
    'cross_file_dup_skus' => $dupTotal,
    'cross_file_dup_samples' => $dupCross,
    'report'             => $report,
    'created'            => $created,
];
ci_write_meta($args['dir'], [
    'batch'       => ci_batch_id($args['dir']),
    'since'       => $since,
    'finished_at' => date('Y-m-d H:i:s'),
    'cross_file_dup_skus' => $dupTotal,
]);
file_put_contents($stateDir . 'result.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
