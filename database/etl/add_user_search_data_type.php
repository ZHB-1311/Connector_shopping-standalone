<?php
/**
 * add_user_search_data_type.php：给 sp_user_search 加 data_type 字段（int，1=商品数据 2=商户数据，默认 1）
 *   已有历史记录一律按「商品数据」(1) 回填（加列时 DEFAULT 1 自动完成）。
 * 用法（服务器 root 跑）：
 *   php add_user_search_data_type.php dry       # 只检查列是否存在、统计行数
 *   php add_user_search_data_type.php backup    # 备份表结构 + 全表数据（小表 199 行）
 *   php add_user_search_data_type.php run       # ALTER TABLE 加列（列已存在则跳过）
 */
$cmd = $argv[1] ?? 'dry';
$dsn = 'mysql:host=127.0.0.1;port=3307;dbname=nshop_tp8_v2;charset=utf8mb4';
$pdo = new PDO($dsn, 'root', 'huayu2024', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
define('BACKUP_DIR', rtrim(getenv('DECO_BACKUP_DIR') ?: '/www/wwwroot/backups/new.dzyjzj.com/database/', '/') . '/');

// hasCol：检查 sp_user_search 是否已有 data_type 列
function hasCol(PDO $pdo): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sp_user_search' AND COLUMN_NAME = 'data_type'");
    $st->execute();
    return (int)$st->fetchColumn() > 0;
}

if ($cmd === 'dry') {
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM sp_user_search")->fetchColumn();
    echo "sp_user_search 现有 {$cnt} 行；data_type 列" . (hasCol($pdo) ? "已存在（无需改动）" : "不存在（将新增，历史行默认 1=商品数据）") . "\n";
    echo "(dry-run 未修改任何数据)\n";
    exit(0);
}

if ($cmd === 'backup') {
    $ts = date('Ymd_His');
    $out = BACKUP_DIR . "sp_user_search_before_data_type_{$ts}.sql";
    // 备份：建表语句 + 全部行（表只有几百行）
    $sql = "-- 备份：sp_user_search 加 data_type 列之前的结构与全部数据\nSET NAMES utf8mb4;\n";
    $create = $pdo->query("SHOW CREATE TABLE sp_user_search")->fetch(PDO::FETCH_NUM)[1];
    $sql .= "DROP TABLE IF EXISTS `sp_user_search`;\n" . $create . ";\n";
    foreach ($pdo->query("SELECT * FROM sp_user_search ORDER BY id") as $r) {
        $cols = '`' . implode('`,`', array_keys($r)) . '`';
        $vals = implode(',', array_map(fn($v) => $v === null ? 'NULL' : str_replace("\\'", "''", $pdo->quote((string)$v)), array_values($r)));
        $sql .= "REPLACE INTO `sp_user_search` ({$cols}) VALUES ({$vals});\n";
    }
    file_put_contents($out, $sql);
    echo "备份：{$out}\n";
    // 回滚 SQL：删掉新增的列（数据恢复用上面的备份文件）
    $rb = BACKUP_DIR . "sp_user_search_data_type_rollback_{$ts}.sql";
    file_put_contents($rb, "-- 回滚：删除 data_type 列（先停用相关 PHP 代码，否则旧代码 INSERT 不受影响、新代码会报错）\nALTER TABLE `sp_user_search` DROP COLUMN `data_type`;\n");
    echo "回滚：{$rb}\n";
    echo "TS={$ts}\n";
    exit(0);
}

if ($cmd === 'run') {
    if (hasCol($pdo)) {
        echo "data_type 列已存在，跳过\n";
        exit(0);
    }
    // 用 ALTER 前校验今日备份是否存在
    $baks = glob(BACKUP_DIR . "sp_user_search_before_data_type_" . date('Ymd') . "*.sql");
    if (!$baks) {
        fwrite(STDERR, "未找到今日备份，请先跑 backup\n");
        exit(3);
    }
    $pdo->exec("ALTER TABLE `sp_user_search` ADD COLUMN `data_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '数据类型:1商品数据 2商户数据' AFTER `has_result`");
    $dist = $pdo->query("SELECT data_type, COUNT(*) c FROM sp_user_search GROUP BY data_type")->fetchAll(PDO::FETCH_ASSOC);
    echo "已新增 data_type 列；当前分布：" . json_encode($dist, JSON_UNESCAPED_UNICODE) . "\n";
    exit(0);
}

fwrite(STDERR, "未知命令：{$cmd}\n");
exit(2);
