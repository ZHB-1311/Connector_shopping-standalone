<?php
/**
 * 日志保留：按时间列批量删除过期行，并维护 RANGE(id) 分区。
 *
 * 用法：
 *   php database/maintenance/prune_logs.php            # 实际执行
 *   php database/maintenance/prune_logs.php --dry-run  # 只统计不删除
 *
 * crontab（每日 04:00）：
 *   0 4 * * * cd /www/wwwroot/connector_shopping && php -d memory_limit=512M database/maintenance/prune_logs.php >> runtime/prune_logs.log 2>&1
 *
 * 说明见 docs/db/README.md §日志保留
 */

$dry = in_array('--dry-run', $argv ?? [], true);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3307';
$db   = getenv('DB_NAME') ?: 'nshop_tp8_v2';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: 'huayu2024';

$pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
$pdo->exec('SET SESSION sql_mode = NO_ENGINE_SUBSTITUTION');

$ts = date('Y-m-d H:i:s');
echo "[$ts] prune_logs 开始" . ($dry ? '（dry-run）' : '') . "\n";

/* ============================================================
 * 1. 按时间列清理
 *    [表 => [时间列, 保留天数]]
 *    只清理「纯日志/统计」表；订单、资金、消息正文等业务数据不动。
 * ============================================================ */
$targets = [
    'sp_user_pv'             => ['create_time', 180],  // 商品浏览流水
    'sp_user_search'         => ['create_time', 90],   // 搜索词流水
    'sp_census_goods_detail' => ['create_time', 365],  // 商品统计明细
    'sp_census_goods'        => ['create_time', 365],  // 商品统计汇总
    'sp_chat_log'            => ['create_time', 365],  // 客服会话记录
    'sp_seller_log'          => ['ctime', 365],        // 商户操作日志
];

$batch = 5000;
foreach ($targets as $table => [$col, $days]) {
    // 表/列不存在则跳过（便于本脚本跨库复用）
    $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns
                          WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $chk->execute([$table, $col]);
    if (!$chk->fetchColumn()) {
        echo "  跳过 {$table}（表或列 {$col} 不存在）\n";
        continue;
    }

    if ($dry) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$col` < (NOW() - INTERVAL ? DAY)");
        $st->execute([$days]);
        echo "  [dry] $table: 过期 " . $st->fetchColumn() . " 行（保留 $days 天）\n";
        continue;
    }

    $total = 0;
    do {
        $st = $pdo->prepare("DELETE FROM `$table` WHERE `$col` < (NOW() - INTERVAL ? DAY) LIMIT $batch");
        $st->execute([$days]);
        $n = $st->rowCount();
        $total += $n;
        // 大批量删除时让出一点时间，避免长时间占用
        if ($n >= $batch) {
            usleep(100000);
        }
    } while ($n >= $batch);

    echo "  $table: 删除 $total 行（保留 $days 天）\n";
}

/* ============================================================
 * 2. 维护 RANGE(id) 分区
 *    保证 pmax 之前始终留有空闲分区（pmax 本身不可 DROP）。
 *    当最大 id 逼近最后一个具名分区上界时，把 pmax 拆分出一个新分区。
 * ============================================================ */
$partitioned = ['sp_user_pv', 'sp_census_goods_detail'];

foreach ($partitioned as $table) {
    // 注意：information_schema 里这些列名是大写
    $parts = $pdo->query("SELECT PARTITION_NAME AS partition_name,
                                 PARTITION_DESCRIPTION AS partition_description
                          FROM information_schema.PARTITIONS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table'
                            AND PARTITION_NAME IS NOT NULL
                          ORDER BY PARTITION_ORDINAL_POSITION")->fetchAll();
    if (empty($parts)) {
        echo "  跳过 {$table}（未分区）\n";
        continue;
    }

    $named = array_values(array_filter($parts, fn($p) => $p['partition_name'] !== 'pmax'));
    if (empty($named)) {
        echo "  跳过 {$table}（只有 pmax）\n";
        continue;
    }
    $lastBound = (int) end($named)['partition_description'];
    $maxId = (int) $pdo->query("SELECT IFNULL(MAX(id),0) FROM `$table`")->fetchColumn();

    if ($maxId < $lastBound * 0.8) {
        echo "  {$table}: 分区充足（max_id={$maxId} / 上界={$lastBound}）\n";
        continue;
    }

    $newBound = $lastBound * 5;
    $newName  = 'p' . count($named);
    $sql = "ALTER TABLE `$table` REORGANIZE PARTITION pmax INTO (
              PARTITION `$newName` VALUES LESS THAN ($newBound),
              PARTITION pmax VALUES LESS THAN MAXVALUE)";
    if ($dry) {
        echo "  [dry] $table: $sql\n";
        continue;
    }
    try {
        $pdo->exec($sql);
        echo "  $table: 新增分区 $newName (< $newBound)\n";
    } catch (\Throwable $e) {
        // 分区维护失败不应中断整个清理任务
        echo "  $table: 分区维护失败 - " . $e->getMessage() . "\n";
    }
}

echo "[$ts] prune_logs 完成\n";
