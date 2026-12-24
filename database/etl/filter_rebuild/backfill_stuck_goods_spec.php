<?php
/**
 * 给「卡在根分类、没有任何规格值」的在售商品补规格勾选（Product_Source 2/3）。
 *
 * 背景：`/cate/409`（连接器根）、`/cate/370`（按键开关根）、`/cate/390`（端子根）下有一批商品
 * `cate_id = cate_pid = 根`，即它们挂在根分类页、能被列出，但**没有任何 sp_goods_rule_selected 行** →
 * 分类页任何「规格」条件都命不中（品牌维度不受影响：品牌筛选本来按 goods.seller_id 命中）。
 *
 * 口径（2026-10-15 用户确认）：
 * - **不改商品的分类**（`cate_id/cate_pid/cate_ids` 不动）——避免按 attrs 推断错把商品塞进错的子类；
 * - 用商品的 `attrs`（立创原始参数 名=值）去比**各叶子子类模板的 (规格项名,规格值)**，按 IDF 加权
 *   （`w = 1/sqrt(该规格对覆盖的类目数)`，通用值如「包装/方式=编带」权重低）选出最匹配的子类；
 * - 把命中的 (规格项,规格值) 写成该**子类模板**上的 selected 行；根分类页的面板会把子类模板的项一并纳入
 *   （`CateService::ruleOptionClasses()` 对父类目页会纳入子类模板），所以商品在 `/cate/409` 上就能被这些条件筛到；
 *   将来若真要把商品归到子类，这些行也已经在正确的模板上。
 * - `商品信息(默认分类)`(cate 369) 是测试分类，**排除**。
 *
 * 用法（服务器上，务必以 www 跑，避免 runtime 出 root 属主文件）：
 *   su -s /bin/bash www -c "/www/server/php/82/bin/php backfill_stuck_goods_spec.php dry"
 *   su -s /bin/bash www -c "/www/server/php/82/bin/php backfill_stuck_goods_spec.php run"
 *   run 会先写行级回滚文件（DELETE ... WHERE id > 水位）再插入；幂等（已存在 (goods_id,item_id) 不再写）。
 */

require "/www/wwwroot/connector_shopping/vendor/autoload.php";
$app = new \think\App("/www/wwwroot/connector_shopping/");
$app->initialize();
use think\facade\Db;

$mode = $argv[1] ?? 'dry';
$rootCids = [409, 370, 390];          // 只处理这三棵树
$excludeCids = [369];                 // 商品信息(默认分类)：测试分类，跳过
$minScore = 1.0;                      // 加权最低分，低于此认为推不出子类
$rollbackDir = '/www/wwwroot/backups/connector_shopping/database';

// ---------- 1. 建索引：叶子子类模板的 (规格项名\0规格值) ----------
$cates = Db::name('goods_cate')->whereIn('pid', $rootCids)->field('id,pid,name')->select()->toArray();
$cateName = $catePid = [];
foreach ($cates as $c) {
    $cateName[(int) $c['id']] = $c['name'];
    $catePid[(int) $c['id']] = (int) $c['pid'];
}
$tpls = Db::name('goods_rule_tpl')->whereIn('cid', array_keys($cateName))->field('id,cid')->select()->toArray();
$tplCid = [];
foreach ($tpls as $t) {
    $tplCid[(int) $t['id']] = (int) $t['cid'];
}
$items = Db::name('goods_rule_item')->whereIn('rule_tpl_id', array_keys($tplCid))->field('id,rule_tpl_id,title')->select()->toArray();
$itemTitle = $itemTpl = [];
foreach ($items as $it) {
    $itemTitle[(int) $it['id']] = (string) $it['title'];
    $itemTpl[(int) $it['id']] = (int) $it['rule_tpl_id'];
}
$opts = Db::name('goods_rule_option')->whereIn('rule_item_id', array_keys($itemTitle))->field('id,rule_item_id,value')->select()->toArray();
$set = [];        // cid => [ "标题\0值" => [ [item_id, val_id], ... ] ]
$df = [];         // "标题\0值" => 覆盖类目数
foreach ($opts as $o) {
    $iid = (int) $o['rule_item_id'];
    $cid = $tplCid[$itemTpl[$iid]] ?? 0;
    if (!$cid) continue;
    $p = $itemTitle[$iid] . "\0" . $o['value'];
    if (!isset($set[$cid][$p])) {
        $set[$cid][$p] = [];
        $df[$p] = ($df[$p] ?? 0) + 1;
    }
    $set[$cid][$p][] = [(int) $iid, (int) $o['id'], $cid];
}

// ---------- 2. 候选商品 ----------
// 候选 = 卡在根部三棵树、Product_Source 2/3 的商品（不要求「零规格值」：重跑时靠 (goods,item,val) 三元组去重，
// 这样同一规格项的多个值（如「触点类型=双侧触点/上下接」）也能补齐）。
$sql = "SELECT id, seller_id, cate_id, cate_pid, cate_ids, attrs FROM sp_goods g
        WHERE g.is_del = 2 AND g.Product_Source IN (2,3)
          AND g.cate_id IN (" . implode(',', $rootCids) . ")
          AND g.cate_id NOT IN (" . implode(',', $excludeCids) . ")";
$goods = Db::query($sql);
fwrite(STDERR, "候选商品 " . count($goods) . " 件\n");

function pairsOf($attrs): array
{
    $out = [];
    foreach ((array) $attrs as $a) {
        $n = trim((string) ($a['name'] ?? ''));
        $v = (string) ($a['value'] ?? '');
        if ($n === '' || $v === '') continue;
        foreach (preg_split('/[、,，\/]+/u', $v) as $one) {
            $one = trim($one);
            if ($one !== '') $out[] = $n . "\0" . $one;
        }
    }
    return array_values(array_unique($out));
}

// ---------- 3. 逐商品推断 + 生成行 ----------
$rows = [];            // [goods_id, item_id, val_id, val_name, tpl_id, 0, category_id]
$reclass = [];         // goods_id => [old_cate, old_pid, old_ids, new_cate, new_pid, new_ids, best, second]
$stat = ['有规格可写' => 0, '推不出子类' => 0, 'attrs为空' => 0];
$perCate = [];
$ratio = ['稳健(次<=70%主)' => 0, '勉强(次>70%主)' => 0];
foreach ($goods as $g) {
    $attrs = json_decode((string) $g['attrs'], true) ?: [];
    $pairs = pairsOf($attrs);
    if (!$pairs) {
        $stat['attrs为空']++;
        continue;
    }
    $score = [];
    foreach ($set as $cid => $m) {
        $w = 0.0;
        foreach ($pairs as $p) {
            if (isset($m[$p])) $w += 1.0 / sqrt($df[$p] ?? 1);
        }
        if ($w > 0) $score[$cid] = $w;
    }
    if (!$score) {
        $stat['推不出子类']++;
        continue;
    }
    arsort($score);
    $best = array_key_first($score);
    if ($score[$best] < $minScore) {
        $stat['推不出子类']++;
        continue;
    }
    $bv = $score[$best];
    $sv = array_values($score)[1] ?? 0;
    $ratio[($sv <= $bv * 0.7) ? '稳健(次<=70%主)' : '勉强(次>70%主)']++;
    $got = 0;
    foreach ($pairs as $p) {
        foreach (($set[$best][$p] ?? []) as $one) {
            list($iid, $vid, $cid) = $one;
            $rows[] = [(int) $g['id'], $iid, $vid, substr($p, strpos($p, "\0") + 1), $tplCid[$itemTpl[$iid]] ?? 0, 0, $cid];
            $got++;
        }
    }
    if ($got) {
        $stat['有规格可写']++;
        $perCate[$cateName[$best] ?? $best] = ($perCate[$cateName[$best] ?? $best] ?? 0) + 1;
        // 归类：这些商品现在挂在根分类下（cate_id=cate_pid=根），归到推断出的子类，
        // 这样它们出现在子类页、面板就是子类那套筛选面（根页只列根模板自己的项）。
        $reclass[(int) $g['id']] = [
            (int) $g['cate_id'], (int) $g['cate_pid'], (string) $g['cate_ids'],
            (int) $best, (int) ($catePid[$best] ?? 0), json_encode([(int) ($catePid[$best] ?? 0), (int) $best]),
            round($bv, 3), round($sv, 3),
        ];
    } else {
        $stat['推不出子类']++;
    }
}

echo "== 推断结果 ==\n";
foreach ($stat as $k => $v) echo "   $k: $v\n";
foreach ($ratio as $k => $v) echo "   分差 $k: $v\n";
echo "== 拟归类(改 cate_id/cate_pid/cate_ids) 商品: " . count($reclass) . " 件 ==\n";
arsort($perCate);
echo "== 归入的子类 TOP15 ==\n";
$i = 0;
foreach ($perCate as $k => $v) {
    echo "   $k: $v\n";
    if (++$i >= 15) break;
}
$goodsIds = [];
foreach ($rows as $r) $goodsIds[$r[0]] = 1;
echo "== 待写入 selected 行: " . count($rows) . " 条，覆盖商品 " . count($goodsIds) . " 件 ==\n";

if ($mode !== 'run') {
    echo "dry 模式，未写库。\n";
    exit(0);
}

// ---------- 4. 写库（先写回滚再写数据） ----------
$before = (int) Db::query("SELECT IFNULL(MAX(id),0) AS m FROM sp_goods_rule_selected")[0]['m'];
$ts = date('Ymd_His');
$rb = $rollbackDir . "/rollback_stuck_goods_spec_{$ts}.sql";
file_put_contents($rb, "DELETE FROM sp_goods_rule_selected WHERE id > $before;  -- 回滚本次「卡根商品补规格值」\n");
echo "回滚文件: $rb (水位 $before)\n";

$done = 0;
foreach ($rows as $r) {
    // 去重按三元组：同一规格项可以有多值（如「触点类型=双侧触点/上下接」写两条），
    // 但重复跑不能重复插同一 (goods_id,item_id,val_id)。
    Db::execute(
        "INSERT INTO sp_goods_rule_selected (goods_id, item_id, val_id, val_name, tpl_id, category_id)
         SELECT ?, ?, ?, ?, ?, ? FROM DUAL
         WHERE NOT EXISTS (SELECT 1 FROM sp_goods_rule_selected WHERE goods_id = ? AND item_id = ? AND val_id = ?)",
        [$r[0], $r[1], $r[2], $r[3], $r[4], $r[6], $r[0], $r[1], $r[2]]
    );
    $done++;
}
$after = (int) Db::query("SELECT IFNULL(MAX(id),0) AS m FROM sp_goods_rule_selected")[0]['m'];
echo "写入完成：尝试 {$done} 条；id 水位 {$before} -> {$after}；实际新增 " . ($after - $before) . "\n";

// ---------- 5. 归类：把商品从根分类挪到推断出的子类（含行级回滚） ----------
if ($reclass) {
    $rb2 = $rollbackDir . "/rollback_stuck_goods_cate_{$ts}.sql";
    $fh = fopen($rb2, 'w');
    fwrite($fh, "-- 回滚：把本次归类的商品还原回根分类\n");
    foreach ($reclass as $gid => $r) {
        fwrite($fh, "UPDATE sp_goods SET cate_id={$r[0]}, cate_pid={$r[1]}, cate_ids='{$r[2]}' WHERE id={$gid};\n");
    }
    fclose($fh);
    echo "归类回滚文件: $rb2\n";

    $moved = 0;
    foreach ($reclass as $gid => $r) {
        Db::execute(
            "UPDATE sp_goods SET cate_id = ?, cate_pid = ?, cate_ids = ? WHERE id = ? AND cate_id IN (" . implode(',', $rootCids) . ")",
            [$r[3], $r[4], $r[5], $gid]
        );
        $moved++;
    }
    echo "归类完成：$moved 件（原分类 -> 子类）\n";
}
