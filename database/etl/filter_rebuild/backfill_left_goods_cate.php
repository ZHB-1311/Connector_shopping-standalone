<?php
/**
 * 「剩余卡根商品」归类 + 补品牌勾选（Product_Source 2/3，且没有任何规格值的最后一批）。
 *
 * 这批（约 1,222 件）都没有可用的 attrs 参数（空或对不上规格项），因此**无法补规格值**（按规格筛对它们无解），
 * 能做的是：按**证据**把它们从根分类挪到更精确的子类，并写一条品牌勾选（商品参数里显示品牌）。
 * 证据优先级（逐条记录进回滚文件注释，误判可单独回滚）：
 *   1) 料号前缀唯一：同前缀已归类商品全站在**同一个**子类；
 *   2) 料号前缀 + 本商户：同前缀在本商户下众数子类；
 *   3) 本商户在本树内的众数子类（占比 >= 80%）；
 *   4) 名称关键词（手工白名单，只放高置信的）。
 * 依据都拿不到 → **保持不动**（宁可不挪，也不硬猜）。
 *
 * 用法（root 跑，需要往 /www/wwwroot/backups 写回滚文件）：
 *   /www/server/php/82/bin/php backfill_left_goods_cate.php dry|run
 */

require "/www/wwwroot/connector_shopping/vendor/autoload.php";
$app = new \think\App("/www/wwwroot/connector_shopping/");
$app->initialize();
use think\facade\Db;

$mode = $argv[1] ?? 'dry';
$rootCids = [409, 370, 390];
$excludeCids = [369];
$rollbackDir = '/www/wwwroot/backups/connector_shopping/database';

// 高置信名称关键词 -> 子类（只放一眼能定的；「端子」这类泛词不放）
$KW = [
    'RF射频同轴' => ['SMA', 'IPEX', 'MMCX', 'BNC', 'TNC', 'U.FL', '射频连接线', '同轴'],
    'FFC/FPC连接器' => ['FFC', 'FPC'],
    'HDMI连接器' => ['HDMI'],
    'USB连接器' => ['USB'],
    'SD卡/存储卡连接器' => ['TF卡', 'TF/MICRO', 'MICRO SD', 'SD卡'],
    'SIM卡连接器' => ['SIM卡'],
    'D-Sub/VGA连接器' => ['D-SUB', 'VGA'],
    '以太网连接器(RJ45 RJ11)' => ['RJ45', 'RJ11'],
    '排针' => ['排针'],
    '排母' => ['排母'],
    '胶壳(线对板/线对线)' => ['胶壳'],
    '轻触开关' => ['轻触'],
    '拨码开关' => ['拨码'],
    '杜邦线&端子线' => ['端子线'],
];

// ---------- 索引 ----------
$cates = Db::name('goods_cate')->field('id,pid,name')->select()->toArray();
$cateName = [];
foreach ($cates as $c) $cateName[(int) $c['id']] = $c['name'];
$leafByName = [];
foreach ($cates as $c) {
    if (in_array((int) $c['pid'], $rootCids, true)) $leafByName[$c['name']] = (int) $c['id'];
}
$allowed = [];                                        // 只允许归到这三棵树的叶子
foreach ($leafByName as $nm => $cid) $allowed[$cid] = true;

// 已归类商品：料号前缀 -> 子类分布、以及 (前缀,商户) -> 子类分布
$rows = Db::query("SELECT sku, cate_id, seller_id FROM sp_goods g
  WHERE g.is_del=2 AND g.Product_Source IN (2,3) AND g.cate_id NOT IN (409,370,390)
    AND EXISTS (SELECT 1 FROM sp_goods_rule_selected x WHERE x.goods_id=g.id)");
$pref = $prefSeller = $sellerDist = [];
foreach ($rows as $r) {
    $cid = (int) $r['cate_id'];
    if (!isset($allowed[$cid])) continue;
    $p = preg_split('/[-_ .\/]/u', (string) $r['sku'])[0];
    if (strlen($p) >= 3) {
        $pref[$p][$cid] = ($pref[$p][$cid] ?? 0) + 1;
        $prefSeller[$p][(int) $r['seller_id']][$cid] = ($prefSeller[$p][(int) $r['seller_id']][$cid] ?? 0) + 1;
    }
    $sellerDist[(int) $r['seller_id']][$cid] = ($sellerDist[(int) $r['seller_id']][$cid] ?? 0) + 1;
}

// 品牌：每个子类的「品牌规格项」的值 -> 供应商集合（与 CateService 同口径）
$brandItem = [];   // cate_id => item_id
foreach (Db::name('goods_rule_tpl')->whereIn('cid', array_column($cates, 'id'))->field('id,cid')->select()->toArray() as $t) {
    foreach (Db::name('goods_rule_item')->where('rule_tpl_id', (int) $t['id'])->field('id,title')->select()->toArray() as $it) {
        if ($it['title'] === '品牌') $brandItem[(int) $t['cid']] = (int) $it['id'];
    }
}
$sellerNames = Db::name('seller')->column('name', 'id');
function norm($s) { return mb_strtolower((string) preg_replace('/[\s\-_\/（）()]+/u', '', (string) preg_replace('/[（(].*?[)）]/u', '', (string) $s)), 'UTF-8'); }
$nameIdx = [];
foreach ($sellerNames as $sid => $nm) { $n = norm($nm); if ($n !== '') $nameIdx[$n][] = (int) $sid; }

// ---------- 候选 ----------
$left = Db::query("SELECT id, sku, name, seller_id, cate_id, cate_pid, cate_ids FROM sp_goods g
  WHERE g.is_del=2 AND g.Product_Source IN (2,3) AND g.cate_id IN (" . implode(',', $rootCids) . ")
    AND g.cate_id NOT IN (" . implode(',', $excludeCids) . ")
    AND NOT EXISTS (SELECT 1 FROM sp_goods_rule_selected x WHERE x.goods_id=g.id)");
fwrite(STDERR, "剩余候选 " . count($left) . " 件\n");

$plan = [];   // gid => [newCid, why]
$byWhy = [];
foreach ($left as $g) {
    $sku = (string) $g['sku'];
    $name = (string) $g['name'];
    $sid = (int) $g['seller_id'];
    $p = preg_split('/[-_ .\/]/u', $sku)[0];
    $why = null; $newCid = null;

    if (strlen($p) >= 3 && !empty($pref[$p])) {                    // 1) 前缀全站唯一
        $d = $pref[$p];
        if (count($d) === 1) { $newCid = array_key_first($d); $why = "前缀唯一($p)"; }
    }
    if (!$newCid && strlen($p) >= 3 && !empty($prefSeller[$p][$sid])) {   // 2) 前缀+本商户
        $d = $prefSeller[$p][$sid];
        arsort($d);
        $k = array_keys($d);
        if (count($k) === 1 || $d[$k[0]] >= 2 * ($d[$k[1]] ?? 0)) { $newCid = $k[0]; $why = "前缀+商户($p)"; }
    }
    if (!$newCid && !empty($sellerDist[$sid])) {                    // 3) 商户众数(>=80%)
        $d = $sellerDist[$sid];
        arsort($d);
        $k = array_keys($d);
        if (count($k) === 1 || $d[$k[0]] / array_sum($d) >= 0.8) { $newCid = $k[0]; $why = "商户众数"; }
    }
    if (!$newCid) {                                                 // 4) 名称关键词
        $upper = mb_strtoupper($name, 'UTF-8');
        foreach ($KW as $cateNameKw => $kws) {
            $cid = $leafByName[$cateNameKw] ?? null;
            if (!$cid) continue;
            foreach ($kws as $kw) {
                if (mb_stripos($upper, mb_strtoupper($kw, 'UTF-8')) !== false) { $newCid = $cid; $why = "关键词($kw)"; break 2; }
            }
        }
    }
    if (!$newCid) continue;
    $plan[(int) $g['id']] = [$newCid, $why, $g];
    $byWhy[$why] = ($byWhy[$why] ?? 0) + 1;
}

echo "== 可归类 " . count($plan) . " / " . count($left) . " 件 ==\n";
ksort($byWhy);
foreach ($byWhy as $w => $n) echo "   $w: $n\n";
echo "== 归类目标 TOP10 ==\n";
$tc = [];
foreach ($plan as $x) $tc[$cateName[$x[0]] ?? $x[0]] = ($tc[$cateName[$x[0]] ?? $x[0]] ?? 0) + 1;
arsort($tc);
$i = 0;
foreach ($tc as $k => $v) { echo "   $k: $v\n"; if (++$i >= 10) break; }
foreach (array_slice($plan, 0, 5, true) as $gid => $x) {
    echo "   例: $gid {$x[2]['sku']} -> {$cateName[$x[0]]}  [{$x[1]}]\n";
}

if ($mode !== 'run') { echo "dry 模式，未写库。\n"; exit(0); }
if (!$plan) { echo "无可归类，退出。\n"; exit(0); }

$ts = date('Ymd_His');
$rowsSql = [];
$before = (int) Db::query("SELECT IFNULL(MAX(id),0) AS m FROM sp_goods_rule_selected")[0]['m'];
foreach ($plan as $gid => $x) {
    list($newCid, $why, $g) = $x;
    $newPid = (int) $cates[$newCid]['pid'] ?? 0;
    foreach ($cates as $c) if ((int) $c['id'] === $newCid) $newPid = (int) $c['pid'];
    $rowsSql[] = "UPDATE sp_goods SET cate_id={$g['cate_id']}, cate_pid={$g['cate_pid']}, cate_ids='{$g['cate_ids']}' WHERE id={$gid};  -- 回滚($why)";
    // 归类
    Db::execute("UPDATE sp_goods SET cate_id=?, cate_pid=?, cate_ids=? WHERE id=? AND cate_id IN (" . implode(',', $rootCids) . ")",
        [$newCid, $newPid, json_encode([$newPid, $newCid]), $gid]);
    // 品牌勾选（商品参数里有品牌；分类页品牌筛选本来按 seller_id 命中）
    $itemId = $brandItem[$newCid] ?? 0;
    $sid = (int) $g['seller_id'];
    if ($itemId && $sid) {
        $optId = (int) Db::query("SELECT MIN(id) AS v FROM sp_goods_rule_option WHERE rule_item_id=? AND seller_id=?", [$itemId, $sid])[0]['v'];
        if (!$optId) {
            $n = norm($sellerNames[$sid] ?? '');
            foreach (($nameIdx[$n] ?? []) as $cand) {
                $optId = (int) Db::query("SELECT MIN(id) AS v FROM sp_goods_rule_option WHERE rule_item_id=? AND (value=? OR seller_id=?)", [$itemId, $sellerNames[$cand] ?? '', $cand])[0]['v'];
                if ($optId) break;
            }
        }
        if ($optId) {
            $vname = Db::name('goods_rule_option')->where('id', $optId)->value('value');
            Db::execute("INSERT INTO sp_goods_rule_selected (goods_id,item_id,val_id,val_name,tpl_id,category_id)
              SELECT ?,?,?,?,?,? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sp_goods_rule_selected WHERE goods_id=? AND item_id=? AND val_id=?)",
                [$gid, $itemId, $optId, (string) $vname, (int) Db::name('goods_rule_item')->where('id', $itemId)->value('rule_tpl_id'), $newCid, $gid, $itemId, $optId]);
        }
    }
}
$rb = $rollbackDir . "/rollback_left_goods_cate_{$ts}.sql";
file_put_contents($rb, "-- 回滚：剩余卡根商品归类（含依据注释）\n" . implode("\n", $rowsSql) . "\n");
$after = (int) Db::query("SELECT IFNULL(MAX(id),0) AS m FROM sp_goods_rule_selected")[0]['m'];
echo "归类 " . count($plan) . " 件；回滚文件 $rb；新增 selected " . ($after - $before) . " 行\n";
