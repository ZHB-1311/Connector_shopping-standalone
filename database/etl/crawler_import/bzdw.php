<?php
/**
 * bzdw.php —— 本批商品「包装方式」为空时补默认「编带」
 *
 * 口径：
 *   - 范围：本批导入起点 since 之后、Product_Source IN (2,3,4,5,6,7) 且 bzdw 为空的商品
 *   - 已有包装勾选值的不补（避免一个商品同时命中「散装」和「编带」）
 *   - 分类还没有筛选模板/包装项时，只往 attrs 补「包装/方式=编带」，供随后的 filter_build.php 建成规格项
 *   - run 前建备份表 sp_goods_bzdw_bak_<批次>，并导出按 id 区间的回滚 SQL 到 /tmp
 *
 * 用法：[服务器·root] su -s /bin/bash www -c 'php /www/wwwroot/connector_shopping/database/etl/crawler_import/bzdw.php /tmp/hyc_import1217 dry|run'
 */
require __DIR__ . '/common.php';
use think\facade\Db;

ci_boot();

$args = ci_args();
$run = $args['mode'] === 'run';
$since = ci_resolve_since($args);
$batchId = ci_batch_id($args['dir']);
$bakTable = 'sp_goods_bzdw_bak_' . $batchId;
$now = date('Y-m-d H:i:s');
$stateDir = ci_state_dir($args['dir']);

// isPackTitle：包装方式类项名
function isPackTitle(string $t): bool
{
    foreach (['包装', '封装', 'packag', '打包'] as $k) {
        if (mb_stripos($t, $k) !== false) {
            return true;
        }
    }
    return false;
}

$goods = Db::query(
    "SELECT id, cate_id, gid, attrs FROM sp_goods
     WHERE create_time >= ? AND Product_Source IN (2,3,4,5,6,7) AND (bzdw = '' OR bzdw IS NULL) ORDER BY id",
    [$since]
);

// 模板 → 包装项
$gids = array_values(array_unique(array_map(fn ($g) => (int) $g['gid'], $goods)));
$packItem = [];
foreach (array_chunk($gids, 500) as $chunk) {
    $in = implode(',', array_map('intval', $chunk));
    foreach (Db::query("SELECT id, rule_tpl_id, title FROM sp_goods_rule_item WHERE rule_tpl_id IN ($in) ORDER BY id") as $it) {
        $tplId = (int) $it['rule_tpl_id'];
        if (!isset($packItem[$tplId]) && isPackTitle((string) $it['title'])) {
            $packItem[$tplId] = ['id' => (int) $it['id'], 'title' => (string) $it['title']];
        }
    }
}

// 已有包装勾选的商品
$hasPackSel = [];
foreach (array_chunk(array_column($goods, 'id'), 500) as $chunk) {
    $in = implode(',', array_map('intval', $chunk));
    foreach (Db::query("SELECT DISTINCT s.goods_id FROM sp_goods_rule_selected s
        JOIN sp_goods_rule_item i ON i.id = s.item_id
        WHERE s.goods_id IN ($in) AND (i.title LIKE '%包装%' OR i.title LIKE '%封装%' OR i.title LIKE '%打包%')") as $r) {
        $hasPackSel[(int) $r['goods_id']] = true;
    }
}

$needSel = [];
$needOptItem = [];
$needAttrs = [];
$noPackItem = 0;
foreach ($goods as $g) {
    $gid = (int) $g['gid'];
    $it = $packItem[$gid] ?? null;
    $a = json_decode((string) $g['attrs'], true);
    $hasPackName = false;
    if (is_array($a)) {
        foreach ($a as $p) {
            if (isPackTitle((string) ($p['name'] ?? ''))) {
                $hasPackName = true;
                break;
            }
        }
    }
    if (!$it) {
        $noPackItem++;
        if (!$hasPackName) {
            $needAttrs[(int) $g['id']] = ['attrs' => $a, 'title' => '包装/方式'];
        }
        continue;
    }
    if (isset($hasPackSel[(int) $g['id']])) {
        continue;
    }
    $needSel[] = ['goods_id' => (int) $g['id'], 'item_id' => $it['id'], 'tpl_id' => $gid, 'cate_id' => (int) $g['cate_id']];
    $needOptItem[$it['id']] = true;
    if (!$hasPackName) {
        $needAttrs[(int) $g['id']] = ['attrs' => $a, 'title' => $it['title']];
    }
}

$optId = [];
foreach (array_chunk(array_keys($needOptItem), 500) as $chunk) {
    $in = implode(',', array_map('intval', $chunk));
    foreach (Db::query("SELECT id, rule_item_id FROM sp_goods_rule_option WHERE rule_item_id IN ($in) AND value = '编带'") as $o) {
        $optId[(int) $o['rule_item_id']] = (int) $o['id'];
    }
}
$optToCreate = array_values(array_diff(array_keys($needOptItem), array_keys($optId)));

echo json_encode([
    'since' => $since, 'bzdw_empty' => count($goods), 'has_pack_selected' => count($hasPackSel),
    'will_fill_selected' => count($needSel), 'will_create_options' => count($optToCreate),
    'will_update_attrs' => count($needAttrs), 'no_pack_item' => $noPackItem,
], JSON_UNESCAPED_UNICODE), "\n";

if (!$run) {
    exit(0);
}

Db::execute("DROP TABLE IF EXISTS `$bakTable`");
Db::execute("CREATE TABLE `$bakTable` AS SELECT id, bzdw, attrs FROM sp_goods WHERE create_time >= ? AND Product_Source IN (2,3,4,5,6,7) AND (bzdw = '' OR bzdw IS NULL)", [$since]);

$minSel = (int) (Db::name('goods_rule_selected')->max('id') ?: 0) + 1;
$minOpt = (int) (Db::name('goods_rule_option')->max('id') ?: 0) + 1;

$ids = array_column($goods, 'id');
foreach (array_chunk($ids, 500) as $chunk) {
    $in = implode(',', array_map('intval', $chunk));
    Db::execute("UPDATE sp_goods SET bzdw = '编带', update_time = ? WHERE id IN ($in)", [$now]);
}

$itemTpl = [];
foreach ($packItem as $tid => $it) {
    $itemTpl[$it['id']] = (int) $tid;
}
foreach (array_chunk($optToCreate, 500) as $chunk) {
    $rows = [];
    foreach ($chunk as $itemId) {
        $rows[] = ['rule_item_id' => $itemId, 'rule_tpl_id' => $itemTpl[$itemId] ?? 0, 'seller_id' => 0, 'value' => '编带', 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now];
    }
    Db::name('goods_rule_option')->insertAll($rows);
}

$optId = [];
foreach (array_chunk(array_keys($needOptItem), 500) as $chunk) {
    $in = implode(',', array_map('intval', $chunk));
    foreach (Db::query("SELECT id, rule_item_id FROM sp_goods_rule_option WHERE rule_item_id IN ($in) AND value = '编带'") as $o) {
        $optId[(int) $o['rule_item_id']] = (int) $o['id'];
    }
}

$selRows = [];
foreach ($needSel as $s) {
    $vid = $optId[$s['item_id']] ?? 0;
    if ($vid <= 0) {
        continue;
    }
    $selRows[] = ['goods_id' => $s['goods_id'], 'item_id' => $s['item_id'], 'val_id' => $vid, 'val_name' => '编带', 'tpl_id' => $s['tpl_id'], 'category_id' => $s['cate_id']];
}
foreach (array_chunk($selRows, 500) as $chunk) {
    Db::name('goods_rule_selected')->insertAll($chunk);
}

$n = 0;
foreach ($needAttrs as $gid => $it) {
    $a = is_array($it['attrs']) ? $it['attrs'] : [];
    $a[] = ['name' => $it['title'], 'value' => '编带'];
    Db::name('goods')->where('id', $gid)->update(['attrs' => json_encode($a, JSON_UNESCAPED_UNICODE), 'update_time' => $now]);
    $n++;
}

$maxSel = (int) (Db::name('goods_rule_selected')->max('id') ?: 0);
$maxOpt = (int) (Db::name('goods_rule_option')->max('id') ?: 0);
$rollback = "-- crawler_bzdw_rollback_{$batchId}.sql —— 回滚「包装方式默认编带」\n"
    . "START TRANSACTION;\n"
    . "DELETE FROM sp_goods_rule_selected WHERE id BETWEEN $minSel AND $maxSel;\n"
    . "DELETE FROM sp_goods_rule_option WHERE id BETWEEN $minOpt AND $maxOpt;\n"
    . "UPDATE sp_goods g JOIN `$bakTable` b ON b.id = g.id SET g.bzdw = b.bzdw, g.attrs = b.attrs;\n"
    . "COMMIT;\n";
$rbFile = '/tmp/crawler_bzdw_rollback_' . $batchId . '.sql';
file_put_contents($rbFile, $rollback);
file_put_contents($stateDir . 'bzdw_rollback.sql', $rollback);

$out = [
    'bzdw_set' => count($ids), 'options_created' => count($optToCreate),
    'selected_inserted' => count($selRows), 'attrs_updated' => $n,
    'sel_id_range' => [$minSel, $maxSel], 'opt_id_range' => [$minOpt, $maxOpt],
    'backup_table' => $bakTable, 'rollback_file' => $rbFile,
];
file_put_contents($stateDir . 'bzdw_result.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo json_encode($out, JSON_UNESCAPED_UNICODE), "\n";
