<?php
/**
 * 清理历史零值日期（'0000-00-00' / '0000-00-00 00:00:00'）。
 *
 * 背景：源库 5.7 长期运行在非严格 sql_mode 下，积累了零值日期。
 * 收紧 sql_mode（NO_ZERO_DATE）后，连 SELECT 这些列都会报
 *   ERROR 1525: Incorrect DATETIME value: '0000-00-00 00:00:00'
 * 所以必须在收紧前清理。
 *
 * 替换策略：
 *   - 列名含 update/created/modify/ctime 等时间语义 → 用该行其它可用时间列，否则 NOW()
 *   - 列可空 → NULL
 *   - 其余 → NOW()
 *
 * 用法：
 *   php database/maintenance/fix_zero_dates.php --dry-run
 *   php database/maintenance/fix_zero_dates.php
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
// 必须放宽，否则连读零值日期都报 1525
$pdo->exec("SET SESSION sql_mode = ''");

echo 'fix_zero_dates 开始' . ($dry ? '（dry-run）' : '') . "\n";

$cols = $pdo->query("SELECT TABLE_NAME AS t, COLUMN_NAME AS c, DATA_TYPE AS dt, IS_NULLABLE AS nullable
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND DATA_TYPE IN ('date','datetime','timestamp')
                     ORDER BY TABLE_NAME, ORDINAL_POSITION")->fetchAll();

$totalRows = 0;
$totalCols = 0;

foreach ($cols as $col) {
    $t = $col['t'];
    $c = $col['c'];

    $zeroList = $col['dt'] === 'date'
        ? "'0000-00-00'"
        : "'0000-00-00 00:00:00'";

    // 表里是否同时存在 create/update 类时间列，可用于回填
    $row = $pdo->query("SELECT COUNT(*) AS n FROM `$t` WHERE `$c` = $zeroList")->fetch();
    $n = (int) $row['n'];
    if ($n === 0) {
        continue;
    }

    $totalRows += $n;
    $totalCols++;

    if ($dry) {
        echo "  [dry] $t.$c : $n 行零值\n";
        continue;
    }

    // 计算回填值表达式
    if ($col['nullable'] === 'YES') {
        $expr = 'NULL';
    } else {
        // 优先用同表其它可用的时间列回填，更接近真实时间
        $siblings = $pdo->query("SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS
                                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'
                                   AND DATA_TYPE IN ('date','datetime','timestamp')
                                   AND COLUMN_NAME <> '$c'")->fetchAll();
        $expr = 'NOW()';
        foreach ($siblings as $sib) {
            $sc = $sib['c'];
            $good = $pdo->query("SELECT COUNT(*) FROM `$t`
                                 WHERE `$sc` > '1971-01-01' AND `$sc` <> '0000-00-00 00:00:00'")->fetchColumn();
            if ((int) $good > 0) {
                $expr = "IF(`$sc` > '1971-01-01', `$sc`, NOW())";
                break;
            }
        }
    }

    $pdo->exec("UPDATE `$t` SET `$c` = $expr WHERE `$c` = $zeroList");
    echo "  $t.$c : 修复 $n 行 -> $expr\n";
}

echo "完成：$totalCols 个列 / $totalRows 行" . ($dry ? '（dry-run，未改动）' : '') . "\n";
