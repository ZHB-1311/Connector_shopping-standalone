<?php
/**
 * filter_build.php —— 给「有商品但没有规格模板」的分类建筛选模板 + 规格项/值/已选
 *
 * 做法（与库内既有爬虫分类口径一致）：
 *   1) 复制父分类模板的规格项作为骨架（名称/顺序一致，兄弟分类面板统一）
 *   2) 把该分类下商品的 attrs 参数并集补进来（父模板没有的项追加，sort_order 从 1000 起）
 *   3) 规格值按商品里出现的值建；每个商品×参数对写 sp_goods_rule_selected，并回填 goods.gid=新模板 id
 *   4) 导出逐表 id 区间的回滚 SQL 到 /tmp 和状态目录
 *
 * 用法：[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/filter_build.php /tmp/hyc_import1217 dry|run'
 */
require __DIR__ . '/common.php';
use think\facade\Db;

ci_boot();

$args = ci_args();
$run = $args['mode'] === 'run';
$since = ci_resolve_since($args);
$batchId = ci_batch_id($args['dir']);
$stateDir = ci_state_dir($args['dir']);

// normKey：规格项/值匹配用的归一化键（去空白、常见标点、统一小写）
function normKey(string $s): string
{
    $s = preg_replace('/\s+/u', '', $s);
    $s = str_replace(['（', '）', '(', ')', '：', ':', '／', '/', '-', '－'], '', $s);
    return mb_strtolower($s);
}

// isPackTitle：包装方式类项名
function fIsPackTitle(string $t): bool
{
    foreach (['包装', '封装', 'packag'] as $k) {
        if (mb_stripos($t, $k) !== false) {
            return true;
        }
    }
    return false;
}

$cates = Db::query(
    "SELECT c.id, c.pid, c.name FROM sp_goods_cate c
     WHERE EXISTS (SELECT 1 FROM sp_goods g WHERE g.cate_id = c.id AND g.create_time >= ?)
       AND NOT EXISTS (SELECT 1 FROM sp_goods_rule_tpl t WHERE t.cid = c.id)
     ORDER BY c.pid, c.id",
    [$since]
);

$now = date('Y-m-d H:i:s');
$sum = ['cates' => 0, 'tpls' => 0, 'items' => 0, 'options' => 0, 'selected' => 0, 'goods_gid' => 0, 'skipped' => 0];
$perCate = [];
$rollback = ["-- crawler_filter_rollback_{$batchId}.sql —— 撤销本批次的筛选模板/项/值/已选", "-- 执行前先 COUNT 核对；执行后清 runtime/cache/* 并 bumpCateCache()", "START TRANSACTION;"];
$tplIds = [];
$goodsIds = [];

foreach ($cates as $c) {
    $cid = (int) $c['id'];
    $pid = (int) $c['pid'];
    $goods = Db::name('goods')->where('cate_id', $cid)->field('id,attrs')->select()->toArray();
    if (!$goods) {
        $sum['skipped']++;
        continue;
    }

    // 解析 attrs → 每商品参数对
    $pairsOf = [];
    $titleFreq = [];
    foreach ($goods as $g) {
        $arr = json_decode((string) $g['attrs'], true);
        if (!is_array($arr)) {
            $arr = [];
        }
        $pairs = [];
        $seen = [];
        foreach ($arr as $p) {
            $name = trim((string) ($p['name'] ?? ''));
            $val = trim((string) ($p['value'] ?? ''));
            if ($name === '' || $val === '') {
                continue;
            }
            $k = normKey($name) . "\0" . normKey($val);
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = 1;
            $pairs[] = ['name' => mb_substr($name, 0, 100), 'value' => mb_substr($val, 0, 100)];
            $titleFreq[$name] = ($titleFreq[$name] ?? 0) + 1;
        }
        $pairsOf[(int) $g['id']] = $pairs;
    }
    $totalPairs = 0;
    foreach ($pairsOf as $ps) {
        $totalPairs += count($ps);
    }
    if ($totalPairs === 0) {
        $sum['skipped']++;
        $perCate[] = ['cid' => $cid, 'name' => $c['name'], 'goods' => count($goods), 'note' => 'attrs 全空，跳过'];
        continue;
    }

    // 父模板骨架
    $parentTplId = (int) (Db::name('goods_rule_tpl')->where('cid', $pid)->order('id asc')->value('id') ?: 0);
    $skeleton = [];
    if ($parentTplId > 0) {
        foreach (Db::name('goods_rule_item')->where('rule_tpl_id', $parentTplId)->order('sort_order asc, id asc')->field('title,sort_order')->select() as $it) {
            $t = trim((string) $it['title']);
            if ($t !== '') {
                $skeleton[normKey($t)] = ['title' => mb_substr($t, 0, 100), 'sort' => (int) $it['sort_order']];
            }
        }
    }

    // 目标项：父模板骨架 ∪ 本类商品里父模板没有的参数名
    $items = [];
    foreach ($skeleton as $k => $s) {
        $items[$k] = ['title' => $s['title'], 'sort' => $s['sort'], 'new' => false];
    }
    $extra = [];
    foreach ($titleFreq as $t => $n) {
        $k = normKey($t);
        if (isset($items[$k])) {
            continue;
        }
        if (fIsPackTitle($t)) {
            foreach ($items as $ik => $iv) {
                if (fIsPackTitle($iv['title'])) {
                    $items[$k] = ['title' => mb_substr($t, 0, 100), 'sort' => $iv['sort'], 'aliasOf' => $ik];
                    continue 2;
                }
            }
        }
        $extra[$k] = ['title' => mb_substr($t, 0, 100), 'n' => $n];
    }
    uasort($extra, function ($a, $b) {
        return $b['n'] <=> $a['n'];
    });
    $sort = 1000;
    foreach ($extra as $k => $e) {
        $items[$k] = ['title' => $e['title'], 'sort' => $sort++, 'new' => true];
    }

    // 值集合
    $values = [];
    foreach ($pairsOf as $ps) {
        foreach ($ps as $p) {
            $ik = normKey($p['name']);
            if (!isset($items[$ik])) {
                continue;
            }
            if (isset($items[$ik]['aliasOf'])) {
                $ik = $items[$ik]['aliasOf'];
            }
            $values[$ik][normKey($p['value'])] = $p['value'];
        }
    }

    $perCate[] = [
        'cid' => $cid,
        'name' => $c['name'],
        'parent_tpl' => $parentTplId,
        'goods' => count($goods),
        'pairs' => $totalPairs,
        'items' => count($items),
        'new_items' => count($extra),
        'options' => array_sum(array_map('count', $values)),
    ];
    $sum['cates']++;
    $sum['items'] += count($items);
    $sum['options'] += array_sum(array_map('count', $values));
    $sum['selected'] += $totalPairs;
    $sum['goods_gid'] += count($goods);

    if (!$run) {
        continue;
    }

    // ===== 写入 =====
    $tplId = (int) Db::name('goods_rule_tpl')->insertGetId([
        'name'   => mb_substr('重建-' . $cid, 0, 55),
        'cid'    => $cid,
        'pid'    => $pid,          // ⚠ 必须是父「分类」id，不是父模板 id
        'status' => 1,
    ]);
    $tplIds[] = $tplId;
    $sum['tpls']++;

    $rows = [];
    foreach ($items as $it) {
        $rows[] = ['rule_tpl_id' => $tplId, 'title' => $it['title'], 'sort_order' => $it['sort'], 'created_at' => $now, 'updated_at' => $now];
    }
    foreach (array_chunk($rows, 200) as $chunk) {
        Db::name('goods_rule_item')->insertAll($chunk);
    }
    $itemIdOf = [];
    foreach (Db::name('goods_rule_item')->where('rule_tpl_id', $tplId)->field('id,title')->select() as $it) {
        $itemIdOf[normKey((string) $it['title'])] = (int) $it['id'];
    }
    foreach ($items as $k => $it) {
        if (isset($it['aliasOf']) && isset($itemIdOf[$it['aliasOf']])) {
            $itemIdOf[$k] = $itemIdOf[$it['aliasOf']];
        }
    }

    $optRows = [];
    foreach ($values as $ik => $vals) {
        if (!isset($itemIdOf[$ik])) {
            continue;
        }
        $iid = $itemIdOf[$ik];
        $so = 0;
        foreach ($vals as $v) {
            $optRows[] = [
                'rule_item_id' => $iid,
                'rule_tpl_id'  => $tplId,
                'value'        => $v,
                'sort_order'   => $so++,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }
    }
    foreach (array_chunk($optRows, 500) as $chunk) {
        Db::name('goods_rule_option')->insertAll($chunk);
    }
    $optIdOf = [];
    foreach (Db::name('goods_rule_option')->where('rule_tpl_id', $tplId)->field('id,rule_item_id,value')->select() as $o) {
        $optIdOf[(int) $o['rule_item_id'] . "\0" . normKey((string) $o['value'])] = [(int) $o['id'], (string) $o['value']];
    }

    $selRows = [];
    foreach ($pairsOf as $gidGoods => $ps) {
        $seenSel = [];
        foreach ($ps as $p) {
            $ik = normKey($p['name']);
            if (!isset($itemIdOf[$ik])) {
                continue;
            }
            $iid = $itemIdOf[$ik];
            $ok = $iid . "\0" . normKey($p['value']);
            if (!isset($optIdOf[$ok]) || isset($seenSel[$ok])) {
                continue;
            }
            $seenSel[$ok] = 1;
            [$oid, $oname] = $optIdOf[$ok];
            $selRows[] = [
                'goods_id'    => $gidGoods,
                'item_id'     => $iid,
                'val_id'      => $oid,
                'val_name'    => mb_substr($oname, 0, 255),
                'tpl_id'      => $tplId,
                'category_id' => $cid,
            ];
            $goodsIds[$gidGoods] = $tplId;
        }
    }
    foreach (array_chunk($selRows, 500) as $chunk) {
        Db::name('goods_rule_selected')->insertAll($chunk);
    }
    $sum['selected_rows'] = ($sum['selected_rows'] ?? 0) + count($selRows);

    // 回填 gid
    foreach (array_chunk(array_keys($pairsOf), 500) as $chunk) {
        Db::name('goods')->whereIn('id', $chunk)->where('gid', 0)->update(['gid' => $tplId]);
    }

    fwrite(STDERR, "cid={$cid} tpl={$tplId} items=" . count($rows) . " options=" . count($optRows) . " selected=" . count($selRows) . "\n");
}

if ($run) {
    if ($tplIds) {
        $rollback[] = 'DELETE FROM sp_goods_rule_selected WHERE tpl_id IN (' . implode(',', $tplIds) . ');';
        $rollback[] = 'DELETE FROM sp_goods_rule_option  WHERE rule_tpl_id IN (' . implode(',', $tplIds) . ');';
        $rollback[] = 'DELETE FROM sp_goods_rule_item    WHERE rule_tpl_id IN (' . implode(',', $tplIds) . ');';
        $rollback[] = 'DELETE FROM sp_goods_rule_tpl     WHERE id IN (' . implode(',', $tplIds) . ');';
    }
    if ($goodsIds) {
        $ids = array_keys($goodsIds);
        foreach (array_chunk($ids, 1000) as $chunk) {
            $rollback[] = 'UPDATE sp_goods SET gid = 0 WHERE id IN (' . implode(',', $chunk) . ');';
        }
    }
    $rollback[] = 'COMMIT;';
    $rbSql = implode("\n", $rollback) . "\n";
    file_put_contents('/tmp/crawler_filter_rollback_' . $batchId . '.sql', $rbSql);
    file_put_contents($stateDir . 'filter_rollback.sql', $rbSql);
}

$sum['tpl_ids'] = $tplIds;
$out = ['mode' => $args['mode'], 'sum' => $sum, 'per_cate' => $perCate];
file_put_contents($stateDir . 'filter_' . $args['mode'] . '.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
