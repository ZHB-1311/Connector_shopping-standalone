<?php
/**
 * 把「华秋并入」（2026-10-13 16:00，见 merge_hq_excel.py）遗留的重复规格项并进立创项 / 统一命名。
 *
 * 背景：华秋筛选面并入用的是「纯追加」口径，只有同名项才并进立创项，**叫法不同但指同一件事**的
 * 项被当成两项各建一份（都在同一模块里），于是分类页筛选面板里出现「立创那栏有商品、华秋那栏全站 0
 * 商品恒灰」的重复栏，或者干脆两栏并存（如 HDMI 连接器：总PIN数 19P 有 261 个商品，总PIN位数 19Pin 全灰）。
 *
 * 处理规则（按 MERGES 白名单，逐模板）：
 *   · 同一模板里「华秋名（sort_order>=1000）」与「立创名（sort_order<1000）」同时存在
 *     → 华秋项的选项值改挂到立创项下（重名值直接去重，option 表有 uk_rule_item_value 唯一键），
 *       再删掉空掉的华秋项；
 *   · 只有华秋项、没有立创项 → 把华秋项的**标题**改成立创叫法（统一命名；值原样保留）；
 *   · 华秋项若有商品勾选（>0）则一律跳过并提示，绝不静默动有数据的项。
 * 值层面的同义写法（如立创 19P ⇄ 华秋 19Pin）由 CateService::ruleClassKey() 归一。
 *
 * ⚠ MERGES 是**人工白名单**，每对都用两边的选项值核对过（数值/单位/枚举同类）；
 *   不要用字符串相似度自动配对——「高度 vs 长度/宽度」「额定电流 vs 额定电压」「触头镀层厚度 vs 触头镀层」
 *   都会被相似度错配。
 *
 * 用法（项目根目录，以 www 身份跑，避免 runtime/ 留 root 属主文件）：
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php -d memory_limit=512M \
 *        database/etl/filter_rebuild/merge_hq_dup_items.php dry'
 *   … dry 看清楚后把第二参数换成 run，并指定回滚文件路径
 *
 * 回滚：脚本先写回滚再改库（改挂 = UPDATE 回原 item；改名 = UPDATE title 回原值；
 *       删除 = INSERT 整行还原）。跑完请把回滚文件挪到 /www/wwwroot/backups/connector_shopping/database/。
 */

namespace think;

// 允许脚本放在任意位置执行：向上找项目根的 vendor/autoload.php（think\App 以它为准推导应用根目录）
$root = __DIR__;
while (!is_file($root . '/vendor/autoload.php') && dirname($root) !== $root) {
    $root = dirname($root);
}
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "找不到项目根的 vendor/autoload.php —— 请在项目目录内执行本脚本（可临时拷到项目根）\n");
    exit(1);
}
require $root . '/vendor/autoload.php';

$app = new App();
$app->initialize();

use think\facade\Db;

/** 生成一行 INSERT（回滚文件里还原被删除的整行） */
function hqInsertSql(string $table, array $row): string
{
    $cols = array_map(function ($c) {
        return '`' . $c . '`';
    }, array_keys($row));
    $vals = array_map(function ($v) {
        return is_null($v) ? 'NULL' : "'" . addslashes((string) $v) . "'";
    }, array_values($row));
    return "INSERT INTO {$table} (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");";
}

/**
 * 华秋项名 => 立创项名（人工白名单，逐对核对过选项值）。
 * 值可以是**候选名数组**：同一件事在立创里因类目不同叫法不同（开关叫「开关高度」、连接器叫「板上高度」
 * /「Z轴-板上高度」/「本体最大高度」），数组时按顺序取该模板里**第一个存在**的项合并；
 * 一个都没有就跳过（不猜、不硬并）。数组形式只做「合并」，不做「改名」。
 */
const MERGES = [
    '总PIN位数'      => '总PIN数',       // 19Pin == 19P（值层面由 ruleClassKey 归一到一起）
    '每排针脚数'     => '每排PIN数',      // 每排脚数，值都是 1/2/3…（华秋多 18/20/25/32/40/45）
    '线规或范围-AWG' => '线规 - AWG',     // 同一条线规范围，值都是 "10~22" 这种
    '触头数'         => '触点数量',       // 触点数量，值都是 2P/10P/…
    '触头额定电流'   => '触点电流',       // 触点额定电流，值都是 25mA/300mA/…
    '操作寿命'       => '工作寿命',       // 寿命（万次），值同型
    '机械寿命'       => '工作寿命',       // 华秋全库没有「工作寿命」项，这两个模板里它是唯一寿命项
    '操作力'         => '作用力',         // 按压力，值都是 30gf/1.2N
    '插针结构'       => '结构',           // 排布结构，值都是 1x3P/2x10P
    '配接行距'       => '行距',           // 行距（mm）
    '排距'           => '行距',           // 排距 == 行距
    '本体材料'       => '本体材质',       // 材料/材质，值都是黄铜/磷青铜…
    '系列'           => '参考系列',       // 连接器系列，值都是 MX 系列名/2510 等
    '高度'           => ['板上高度', 'Z轴-板上高度', '本体最大高度', '开关高度'], // 同一条「高多少 mm」，
    //                    只是立创按类目叫法不同；逐模板取存在的那个（实测每个模板只会命中一个）
    '颜色'           => ['外壳颜色', '塑胶颜色'],  // 都是颜色名（黑/白/透明/红…）
];

$mode = $argv[1] ?? 'dry';
$run = ($mode === 'run');
$rollbackFile = $argv[2] ?? (sys_get_temp_dir() . '/merge_hq_dup_items_' . date('Ymd_His') . '.rollback.sql');

$rollbackFp = null;
if ($run) {
    $rollbackFp = fopen($rollbackFile, 'w');
    if (!$rollbackFp) {
        fwrite(STDERR, "无法写回滚文件: {$rollbackFile}\n");
        exit(1);
    }
    fwrite($rollbackFp, "-- 回滚 merge_hq_dup_items.php（华秋重复项并进立创项 / 统一命名）\n");
    fwrite($rollbackFp, "-- 用法: docker exec -i mysql8-new mysql -uroot -p'***' nshop_tp8_v2 < 本文件\n\n");
}

echo "模式: {$mode}\n";
$stat = ['merged' => 0, 'values' => 0, 'dropped' => 0, 'renamed' => 0, 'skipped' => 0];

foreach (MERGES as $hqTitle => $target) {
    $candidates = is_array($target) ? array_values($target) : [$target];
    $allowRename = !is_array($target);   // 候选名数组只合并、不改名（目标名随类目不同，改名会起错名）

    $hqItems = Db::name('goods_rule_item')->alias('i')
        ->join('goods_rule_tpl t', 't.id = i.rule_tpl_id')
        ->where('i.title', $hqTitle)->where('i.sort_order', '>=', 1000)
        ->field('i.*, t.cid, t.name as tpl_name')->order('t.cid')->select()->toArray();

    if (!$hqItems) {
        continue;
    }
    echo "\n=== 「{$hqTitle}」 -> 「" . implode(' / ', $candidates) . "」（华秋项 " . count($hqItems) . " 个）\n";

    foreach ($hqItems as $hqRow) {
        $hqItem = (int) $hqRow['id'];
        $tpl = (int) $hqRow['rule_tpl_id'];
        $sels = Db::name('goods_rule_selected')->where('item_id', $hqItem)->count();

        // 候选名里取该模板实际存在的那个；数组形式且一个都没有 -> 跳过（不猜目标）
        $lcTitle = '';
        $lcRow = null;
        foreach ($candidates as $cand) {
            $found = Db::name('goods_rule_item')->where('rule_tpl_id', $tpl)
                ->where('title', $cand)->where('sort_order', '<', 1000)->find();
            if ($found) {
                $lcTitle = $cand;
                $lcRow = $found;
                break;
            }
        }
        $tag = "  cid={$hqRow['cid']} tpl={$tpl} " . mb_substr((string) $hqRow['tpl_name'], 0, 18, 'UTF-8');

        if (!$lcTitle) {
            if ($allowRename) {
                $lcTitle = $candidates[0];   // 本模板没有同名立创项 -> 改名统一叫法
            } else {
                echo "{$tag} #{$hqItem} 跳过：本模板没有候选项（" . implode(' / ', $candidates) . "）\n";
                $stat['skipped']++;
                continue;
            }
        }

        if ($sels > 0) {
            echo "{$tag} #{$hqItem} ⚠ 有 {$sels} 条商品勾选，跳过（需人工确认）\n";
            $stat['skipped']++;
            continue;
        }

        if (!$lcRow) {
            // 只有华秋项 → 改名到立创叫法
            $taken = Db::name('goods_rule_item')->where('rule_tpl_id', $tpl)->where('title', $lcTitle)->find();
            if ($taken) {
                echo "{$tag} #{$hqItem} ⚠ 目标名「{$lcTitle}」已被占用（#{$taken['id']}），跳过改名\n";
                $stat['skipped']++;
                continue;
            }
            echo "{$tag} #{$hqItem} 改名：{$hqTitle} -> {$lcTitle}\n";
            if ($run) {
                fwrite($rollbackFp, "UPDATE sp_goods_rule_item SET title='" . addslashes($hqTitle) . "' WHERE id={$hqItem};\n");
                Db::name('goods_rule_item')->where('id', $hqItem)->update(['title' => $lcTitle]);
            }
            $stat['renamed']++;
            continue;
        }

        $lcItem = (int) $lcRow['id'];
        $opts = Db::name('goods_rule_option')->where('rule_item_id', $hqItem)->column('id');
        echo "{$tag} #{$hqItem}(" . count($opts) . " 值) -> #{$lcItem}(" .
            Db::name('goods_rule_option')->where('rule_item_id', $lcItem)->count() . " 值)\n";
        if (!$opts) {
            echo "    ⚠ 华秋项没有选项值，只删空项\n";
        }

        if ($run) {
            Db::startTrans();
            try {
                $moved = 0;
                $dropped = 0;
                foreach ($opts as $oid) {
                    $oid = (int) $oid;
                    $optRow = Db::name('goods_rule_option')->where('id', $oid)->find();
                    if (!$optRow) {
                        continue;
                    }
                    $dup = Db::name('goods_rule_option')->where('rule_item_id', $lcItem)
                        ->where('value', $optRow['value'])->find();
                    if ($dup) {
                        $used = Db::name('goods_rule_selected')->where('val_id', $oid)->count();
                        if ($used > 0) {
                            echo "    ⚠ 值「{$optRow['value']}」重复但有 {$used} 条勾选，保留华秋那份\n";
                            continue;
                        }
                        Db::name('goods_rule_option')->where('id', $oid)->delete();
                        fwrite($rollbackFp, hqInsertSql('sp_goods_rule_option', $optRow));
                        $dropped++;
                        continue;
                    }
                    fwrite($rollbackFp, "UPDATE sp_goods_rule_option SET rule_item_id={$hqItem} WHERE id={$oid};\n");
                    Db::name('goods_rule_option')->where('id', $oid)
                        ->update(['rule_item_id' => $lcItem, 'rule_tpl_id' => $tpl]);
                    $moved++;
                }
                fwrite($rollbackFp, hqInsertSql('sp_goods_rule_item', $hqRow) . "\n");
                Db::name('goods_rule_item')->where('id', $hqItem)->delete();
                Db::commit();
                echo "    ✔ 并入 {$moved} 值、去重 {$dropped} 值，删除华秋项\n";
                $stat['merged']++;
                $stat['values'] += $moved;
                $stat['dropped'] += $dropped;
            } catch (\Throwable $e) {
                Db::rollback();
                echo "    ✖ 失败：" . $e->getMessage() . "\n";
                $stat['skipped']++;
            }
        }
    }
}

if ($run && $rollbackFp) {
    fclose($rollbackFp);
    echo "\n合并 {$stat['merged']} 项（并入值 {$stat['values']}、去重 {$stat['dropped']}）、改名 {$stat['renamed']} 项、跳过 {$stat['skipped']} 项\n";
    echo "回滚文件: {$rollbackFile}\n";
    // 分类页面板/列表带缓存，批量改数据后必须 bump
    bumpCateCache();
    echo "已 bumpCateCache()\n";
} else {
    echo "\n[dry] 未改库。加参数 run 执行。\n";
}
