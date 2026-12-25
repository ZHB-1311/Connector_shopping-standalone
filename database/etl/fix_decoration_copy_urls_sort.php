<?php
/**
 * fix_decoration_copy_urls_sort.php：修整上一次从 position=3 复制到 position=2 的 64 条（id 551..613）
 *   1. 排序：这 64 条 copy 的 sort 统一改成比原有 position=2 最高分（999）更大的值，保证排在最前；
 *      同 sort 并列时按 id 升序（原 position=3 的 id 顺序）。
 *   2. 跳转链接：把 14 条「百度推广 / 第三方信息站 / 错误域名」链接改成品牌官网首页，去掉跟踪参数。
 *
 * 用法（服务器 root 跑；备份目录 /www/wwwroot/backups/... 是 root 权限）：
 *   php fix_decoration_copy_urls_sort.php dry
 *   php fix_decoration_copy_urls_sort.php backup
 *   php fix_decoration_copy_urls_sort.php run
 */

// 统一入口：dry / backup / run
$cmd = $argv[1] ?? 'dry';

// 数据库连接：容器 mysql8-new 映射在宿主 3307 端口，库 nshop_tp8_v2
$dsn = 'mysql:host=127.0.0.1;port=3307;dbname=nshop_tp8_v2;charset=utf8mb4';
$pdo = new PDO($dsn, 'root', 'huayu2024', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// 备份目录（服务器规范路径）
define('BACKUP_DIR', rtrim(getenv('FIX_BACKUP_DIR') ?: '/www/wwwroot/backups/new.dzyjzj.com/database/', '/') . '/');

// URL_FIX：id => 新官网链接（14 条：百度推广/第三方站/错误域名）
$URL_FIX = [
    553 => 'https://www.ipexconn.com/',
    555 => 'https://www.belden.com/',
    556 => 'https://www.3m.com.cn/',
    558 => 'https://www.smk.co.jp/',
    561 => 'https://www.kyocera.com.cn/',
    565 => 'https://www.lemo.com/',
    566 => 'https://www.jae.com/',
    572 => 'https://www.phoenixcontact.com/zh-cn/',
    574 => 'https://www.aptiv.com/',
    580 => 'https://www.hirose.com/',
    581 => 'https://www.harting.com/zh-CN',
    582 => 'https://www.jst-mfg.com/',
    588 => 'https://www.samtec.com/',
    591 => 'https://www.te.com/zh-cn/home.html',
];
// SORT_BASE：起点 1000，copy 的 64 条依次 1000..1063，大的在前，全部大于原有最大 999
$SORT_BASE = 1000;

// sortedCopyIds：取 copy 的 64 条 id，按 position=3 的原 id 顺序（即原 sort 从大到小）排列
function sortedCopyIds(PDO $pdo): array
{
    $st = $pdo->query("SELECT id FROM sp_decoration WHERE position = 2 AND id BETWEEN 551 AND 613 ORDER BY id ASC");
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    // 复制的 64 条里 id=597..613 这 17 条是后来补进去的（sort=0），也要一起排到最前
    return $ids;
}

// sqlQuote：把字符串安全写成 SQL 字面量
function sqlQuote(PDO $pdo, $s): string
{
    return str_replace("\\'", "''", $pdo->quote((string)$s));
}

// ---------- dry ----------
if ($cmd === 'dry') {
    // 先看原有 position=2 的最大 sort，确认 1000 足够排最前
    $maxOld = (int)$pdo->query("SELECT MAX(sort) FROM sp_decoration WHERE position=2 AND id < 551")->fetchColumn();
    echo "原有 position=2 的 sort 最大值：{$maxOld}\n";
    $ids = sortedCopyIds($pdo);
    echo "copy 的 64 条 id：" . min($ids) . " .. " . max($ids) . "，共 " . count($ids) . " 条\n";
    echo "将把 64 条 sort 改为 " . ($SORT_BASE + count($ids) - 1) . " .. {$SORT_BASE}（降序：排位第 1 条 sort=" . ($SORT_BASE + count($ids) - 1) . "）\n";
    echo "\n跳转链接将改为：\n";
    foreach ($URL_FIX as $id => $url) {
        $st = $pdo->prepare("SELECT name, target_url FROM sp_decoration WHERE id = ? AND position = 2");
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            echo "  ⚠ id={$id} 不存在\n";
            continue;
        }
        $cur = (string)$r['target_url'];
        echo "  id={$id} {$r['name']}\n     旧：{$cur}\n     新：{$url}\n";
    }
    echo "\n(dry-run 未修改任何数据)\n";
    exit(0);
}

// ---------- backup ----------
if ($cmd === 'backup') {
    if (!is_dir(BACKUP_DIR) || !is_writable(BACKUP_DIR)) {
        fwrite(STDERR, "备份目录不可写：" . BACKUP_DIR . "\n");
        exit(4);
    }
    $ids = sortedCopyIds($pdo);
    $in = implode(',', $ids);
    $ts = date('Ymd_His');
    $out = BACKUP_DIR . "sp_decoration_copy64_before_fix_{$ts}.sql";
    $fh = fopen($out, 'w');
    fwrite($fh, "-- 备份：sp_decoration id IN ({$in}) 的 64 行（sort 与 target_url 修改前）\nSET NAMES utf8mb4;\n");
    $st = $pdo->query("SELECT * FROM sp_decoration WHERE id IN ({$in}) ORDER BY id");
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $cols = '`' . implode('`,`', array_keys($r)) . '`';
        $vals = implode(',', array_map(fn($v) => $v === null ? 'NULL' : sqlQuote($pdo, $v), array_values($r)));
        fwrite($fh, "REPLACE INTO `sp_decoration` ({$cols}) VALUES ({$vals});\n");
    }
    fclose($fh);

    // 回滚 SQL：逐行把 sort 与 target_url 改回旧值
    $rb = BACKUP_DIR . "sp_decoration_copy64_fix_rollback_{$ts}.sql";
    $fh2 = fopen($rb, 'w');
    fwrite($fh2, "-- 回滚：把 copy 的 64 条 sort 与 target_url 改回修改前\nSTART TRANSACTION;\n");
    $rows = $pdo->query("SELECT id, sort, target_url FROM sp_decoration WHERE id IN ({$in}) ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        fwrite($fh2, "UPDATE `sp_decoration` SET `sort`=" . (int)$r['sort'] . ", `target_url`=" . sqlQuote($pdo, $r['target_url']) . " WHERE `id`=" . (int)$r['id'] . ";\n");
    }
    fwrite($fh2, "COMMIT;\n");
    fclose($fh2);
    echo "备份：{$out}（" . count($ids) . " 行）\n回滚：{$rb}\nTS={$ts}\n";
    exit(0);
}

// ---------- run ----------
if ($cmd === 'run') {
    // 要求先跑 backup 生成回滚文件
    $rbs = glob(BACKUP_DIR . "sp_decoration_copy64_fix_rollback_" . date('Ymd') . "*.sql");
    if (!$rbs) {
        fwrite(STDERR, "未找到今日回滚文件，请先跑 backup\n");
        exit(3);
    }
    $ids = sortedCopyIds($pdo);
    if (count($ids) < 60) {
        fwrite(STDERR, "copy 条数异常（实际 " . count($ids) . " 条），已中止\n");
        exit(5);
    }
    // 降序赋值：第 1 条 sort 最大（排最前）
    $n = count($ids);
    $pdo->beginTransaction();
    try {
        $stSort = $pdo->prepare("UPDATE sp_decoration SET sort = ?, update_time = ? WHERE id = ? AND position = 2");
        $stUrl = $pdo->prepare("UPDATE sp_decoration SET target_url = ?, update_time = ? WHERE id = ? AND position = 2");
        $now = time();
        $doneSort = 0;
        $doneUrl = 0;
        foreach ($ids as $i => $id) {
            $stSort->execute([$SORT_BASE + ($n - 1 - $i), $now, $id]);
            $doneSort += $stSort->rowCount();
        }
        foreach ($URL_FIX as $id => $url) {
            $stUrl->execute([$url, $now, $id]);
            $doneUrl += $stUrl->rowCount();
        }
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, "执行失败已整体回滚：" . $e->getMessage() . "\n");
        exit(5);
    }
    echo "完成：sort 更新 {$doneSort} 条，target_url 更新 {$doneUrl} 条\n";
    exit(0);
}

fwrite(STDERR, "未知命令：{$cmd}\n");
exit(2);
