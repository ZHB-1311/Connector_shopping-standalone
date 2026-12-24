<?php
/**
 * 清掉「全站没有商品勾选」的规格值，以及值被清空后剩下的空规格项。
 *
 * 背景：立创/华秋的筛选面是**整份搬进来**的（2026-10-13），于是大量规格值在本站从来没有商品勾选过，
 * 表现为分类页筛选里「恒灰、点不动」的选项、以及整栏全灰的筛选项（封装/规格、参考系列、认证信息…）。
 * 用户口径（2026-10-16）：这些值不要留在库里 —— 删值，并把删完没有值的规格项一并删掉。
 *
 * 判定：`sp_goods_rule_option` 里**没有任何 `sp_goods_rule_selected` 引用**（val_id）即为「没商品用」；
 * 删除不影响任何商品（凡是被商品勾过的值一律不动）。
 *
 * ⚠ 副作用（用户已确认接受）：后台「商品规格」页与商品编辑器的可选值会一起少掉这些 ——
 *   运营以后要给商品勾这些值，得先在「商品规格」里手工补回。找回只能靠 --rollback 或整表备份。
 *
 * 用法（项目根目录，以 www 身份跑）：
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php -d memory_limit=512M \
 *        database/etl/filter_rebuild/prune_dead_options.php dry'
 *   … 看清楚后把 dry 换成 run，并指定回滚文件路径
 *
 * 回滚：run 时把删掉的每一行写成 INSERT（先写回滚再删库），跑完挪到
 *       /www/wwwroot/backups/connector_shopping/database/ 保存。
 */

namespace think;

$root = __DIR__;
while (!is_file($root . '/vendor/autoload.php') && dirname($root) !== $root) {
    $root = dirname($root);
}
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "找不到项目根的 vendor/autoload.php —— 请在项目目录内执行（可临时拷到项目根）\n");
    exit(1);
}
require $root . '/vendor/autoload.php';

$app = new App();
$app->initialize();

use think\facade\Db;

function pdInsertSql(string $table, array $row): string
{
    $cols = array_map(function ($c) {
        return '`' . $c . '`';
    }, array_keys($row));
    $vals = array_map(function ($v) {
        return is_null($v) ? 'NULL' : "'" . addslashes((string) $v) . "'";
    }, array_values($row));
    return "INSERT INTO {$table} (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");";
}

$mode = $argv[1] ?? 'dry';
$run = ($mode === 'run');
$batch = 2000;
$rollbackFile = $argv[2] ?? (sys_get_temp_dir() . '/prune_dead_options_' . date('Ymd_His') . '.rollback.sql');

$rollbackFp = null;
if ($run) {
    $rollbackFp = fopen($rollbackFile, 'w');
    if (!$rollbackFp) {
        fwrite(STDERR, "无法写回滚文件: {$rollbackFile}\n");
        exit(1);
    }
    fwrite($rollbackFp, "-- 回滚 prune_dead_options.php（恢复被删的规格值与空规格项）\n");
    fwrite($rollbackFp, "-- 用法: docker exec -i mysql8-new mysql -uroot -p'***' nshop_tp8_v2 < 本文件\n\n");
}

$optTotal = Db::name('goods_rule_option')->count();
$selTotal = Db::name('goods_rule_selected')->count();

/**
 * 判定「没商品用」的口径（与分类页面板统计口径一致）：
 * 分类页面板把**同规格项名 + 同值文本**的选项归为一类统计（CateService::ruleOptionClasses / ruleClassKey），
 * 所以「父模板」里的值（父类目页面的筛选面）虽然自己一条商品勾选都没有，
 * 但同名的子模板值有商品 → 面板上它是有计数的、可点的，不能删。
 * 因此：值只有在「自己没勾选，且同（项名+归一值）的其它值也都没勾选」时才算没商品用。
 *
 * 归一规则与 CateService::ruleClassKey 保持一致：项名「总PIN位数」≡「总PIN数」，
 * 该名下的值去尾 Pin 后小写比较（19Pin == 19P）。
 */
echo "模式: {$mode}\n";
echo "规格值 {$optTotal} 个，商品勾选记录 {$selTotal} 条\n";

$titleOf = Db::name('goods_rule_item')->column('title', 'id');
$selIds = array_flip(Db::name('goods_rule_selected')->group('val_id')->column('val_id'));
$opts = Db::name('goods_rule_option')->field('id,rule_item_id,value')->select()->toArray();

function pdNormKey(string $title, string $value): string
{
    $title = trim($title);
    $val = trim($value);
    if ($title === '总PIN位数') {
        $title = '总PIN数';
    }
    if ($title === '总PIN数') {
        $val = strtolower((string) preg_replace('/pin$/i', 'p', (string) preg_replace('/\s+/', '', $val)));
    }
    return $title . "\x00" . $val;
}

$groupLive = [];
foreach ($opts as $o) {
    if (!isset($selIds[(int) $o['id']])) {
        continue;
    }
    $groupLive[pdNormKey((string) ($titleOf[(int) $o['rule_item_id']] ?? ''), (string) $o['value'])] = true;
}
$deadIds = [];
foreach ($opts as $o) {
    if (isset($selIds[(int) $o['id']])) {
        continue;
    }
    $key = pdNormKey((string) ($titleOf[(int) $o['rule_item_id']] ?? ''), (string) $o['value']);
    if (!isset($groupLive[$key])) {
        $deadIds[] = (int) $o['id'];
    }
}
$deadOpts = count($deadIds);
echo "待删（自己没商品、同类同名的值也都没商品）: {$deadOpts} 个"
    . "（总无勾选 " . ($optTotal - count($selIds)) . " 个，其中 " . (($optTotal - count($selIds)) - $deadOpts) . " 个被同类同名的值救下）\n";

// ---- 1) 删值（分批，避免一次锁太多行）----
$deletedOpts = 0;
if ($run) {
    foreach (array_chunk($deadIds, $batch) as $ids) {
        $rows = Db::name('goods_rule_option')->whereIn('id', $ids)->select()->toArray();
        Db::startTrans();
        try {
            foreach ($rows as $r) {
                fwrite($rollbackFp, pdInsertSql('sp_goods_rule_option', $r));
            }
            fwrite($rollbackFp, "\n");
            Db::name('goods_rule_option')->whereIn('id', $ids)->delete();
            Db::commit();
            $deletedOpts += count($ids);
            if ($deletedOpts % 10000 < $batch) {
                echo "  … 已删值 {$deletedOpts}\n";
            }
        } catch (\Throwable $e) {
            Db::rollback();
            fwrite(STDERR, "删值失败：" . $e->getMessage() . "\n");
            exit(1);
        }
    }
} else {
    $deletedOpts = $deadOpts;
}
echo "✔ 删掉无商品勾选的规格值 {$deletedOpts} 个\n";

// ---- 2) 删值被清空后剩下的空规格项 ----
// 删完值才会变空，故 dry 时按「该规格项下没有任何被保留的值」预测（保留 = 有勾选 或 被同类同名的值救下）
$emptySql = 'NOT EXISTS (SELECT 1 FROM sp_goods_rule_option o WHERE o.rule_item_id = sp_goods_rule_item.id)';
if ($run) {
    $emptyItems = Db::name('goods_rule_item')->whereRaw($emptySql)->count();
} else {
    $deadSet = array_flip($deadIds);
    $itemAll = Db::name('goods_rule_item')->column('id');
    $itemKept = [];
    foreach ($opts as $o) {
        if (!isset($deadSet[(int) $o['id']])) {
            $itemKept[(int) $o['rule_item_id']] = true;
        }
    }
    $emptyItems = max(0, count($itemAll) - count($itemKept));
}
echo "删完值为空、待删的规格项: {$emptyItems} 个\n";
$deletedItems = 0;
if ($run && $emptyItems) {
    $rows = Db::name('goods_rule_item')->whereRaw($emptySql)->select()->toArray();
    foreach ($rows as $r) {
        fwrite($rollbackFp, pdInsertSql('sp_goods_rule_item', $r));
    }
    fwrite($rollbackFp, "\n");
    $deletedItems = Db::name('goods_rule_item')->whereRaw($emptySql)->delete();
    echo "✔ 删掉空规格项 {$deletedItems} 个\n";
} else {
    $deletedItems = $emptyItems;
}

if ($run && $rollbackFp) {
    fclose($rollbackFp);
    echo "\n剩余：规格值 " . Db::name('goods_rule_option')->count() .
        " 个、规格项 " . Db::name('goods_rule_item')->count() .
        " 个、商品勾选 " . Db::name('goods_rule_selected')->count() . " 条（应保持不变）\n";
    echo "回滚文件: {$rollbackFile}\n";
    bumpCateCache();
    echo "已 bumpCateCache()\n";
} else {
    echo "\n[dry] 未改库。加参数 run 执行。\n";
}
