<?php
/**
 * prep.php —— 导入前把每个来源文件的「类目路径」锁定到对应品牌一级分类下
 *
 * 规则：数据只能落在 LC 连接器2 / HQ 连接器3 / YLM 连接器4 / MZ 连接器5 / DJ 连接器6 / YH 连接器7 六个根下。
 * 做法：
 *   - 路径首段必须等于该来源的根名（否则记为违规、不建不映射，交给调用方处理）
 *   - 叶子名在根下按归一化同名找二级；没有则新建（pid = 根分类 id）
 *   - upsert sp_cate_source_map「原始路径 → 该二级」，导入时 matchCate 第一步精确命中
 *
 * 用法：[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/prep.php /tmp/hyc_import1217 dry|run'
 */
require __DIR__ . '/common.php';
use think\facade\Db;

ci_boot();

$args = ci_args();
$run = $args['mode'] === 'run';
$files = ci_scan_files($args['dir']);

$svc = new \app\admin\service\CrawlerImportService();
$parse = new ReflectionMethod($svc, 'parseExcel');
$parse->setAccessible(true);

$now = date('Y-m-d H:i:s');
$summary = [];

foreach ($files as $f) {
    $rows = $parse->invoke($svc, $f['file'])['rows'];

    // 本文件出现的类目路径 → 行数
    $pathRows = [];
    foreach ($rows as $r) {
        if ($r['cate'] !== '') {
            $pathRows[$r['cate']] = ($pathRows[$r['cate']] ?? 0) + 1;
        }
    }

    // 根下已有的二级：归一化名 → id
    $childByKey = [];
    foreach (Db::name('goods_cate')->where('pid', $f['root'])->field('id,name')->select()->toArray() as $c) {
        $childByKey[ci_norm_name((string) $c['name'])] = (int) $c['id'];
    }

    $stat = ['rows' => count($rows), 'paths' => count($pathRows), 'existing' => 0, 'new' => 0, 'rows_new' => 0, 'violations' => []];
    foreach ($pathRows as $path => $cnt) {
        $parts = array_values(array_filter(array_map('trim', preg_split('/[>＞]+/u', (string) $path)), fn ($v) => $v !== ''));
        $leaf = (string) end($parts);
        $first = (string) ($parts[0] ?? '');
        // 路径首段必须是本来源的根名，否则视为违规（不建、不映射）
        if (ci_norm_name($first) !== ci_norm_name($f['root_name']) || count($parts) < 2) {
            $stat['violations'][] = $path . ' (' . $cnt . ' 行)';
            continue;
        }
        $key = ci_norm_name($leaf);
        if (isset($childByKey[$key])) {
            $stat['existing']++;
            $cateId = $childByKey[$key];
        } else {
            $stat['new']++;
            $stat['rows_new'] += $cnt;
            $cateId = 0;
            if ($run) {
                $cateId = (int) Db::name('goods_cate')->insertGetId([
                    'pid' => (int) $f['root'], 'level' => 2, 'path' => '', 'name' => $leaf, 'sub_name' => '',
                    'desc' => '', 'sort' => 50, 'is_recommend' => 2, 'status' => 1,
                    'seo_title' => $leaf, 'seo_keywords' => $leaf, 'seo_desc' => $leaf,
                    'language' => '', 'amount' => 0, 'bmount' => 0,
                    'create_time' => $now, 'update_time' => $now,
                ]);
                $childByKey[$key] = $cateId;
            }
        }
        if ($run && $cateId > 0) {
            Db::execute(
                'INSERT INTO sp_cate_source_map (source_site, source_path, source_name, cate_id, cate_name, cate_level, cate_root_id, match_type, product_count, create_time)
                 VALUES (?, ?, ?, ?, ?, 2, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE cate_id = VALUES(cate_id), cate_name = VALUES(cate_name), match_type = VALUES(match_type)',
                ['crawler', $path, $leaf, $cateId, $leaf, (int) $f['root'], '锁定', $cnt]
            );
        }
    }
    $summary[] = ['file' => basename($f['file']), 'ps' => $f['ps'], 'root' => $f['root']] + $stat;
}

$out = ['mode' => $args['mode'], 'batch_dir' => $args['dir'], 'files' => $summary];
$stateDir = ci_state_dir($args['dir']);
file_put_contents($stateDir . 'prep_' . $args['mode'] . '.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
