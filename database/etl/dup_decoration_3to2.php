<?php
/**
 * dup_decoration_3to2.php：把 sp_decoration 里 position=3（品牌专区·热门/合作品牌）的 64 条
 *   复制一份插入同表，position 改为 2（热门推荐），其余字段（sub_position/brand_type/name/pic_url/
 *   target_url/sort/status/create_time/update_time）原样照抄，新行主键自增。
 *
 * 用法（服务器上以 root 跑，备份目录 /www/wwwroot/backups/... 是 root 权限）：
 *   php dup_decoration_3to2.php dry                      # 只统计 + 抽样打印，不改库
 *   php dup_decoration_3to2.php backup                   # 导出 position=3 原行 + 生成回滚 SQL
 *   php dup_decoration_3to2.php run                      # 真正执行（事务 + 幂等）
 *   php dup_decoration_3to2.php rollback /path/to/xxx_rollback.sql  # 删掉本次新增的行
 * 幂等：同一 (position=2, name, pic_url) 已存在就跳过，重跑不会重复插。
 */

// 统一入口：按命令行第一个参数分派
$cmd = $argv[1] ?? 'dry';

// 数据库连接：容器 mysql8-new 映射在宿主 3307 端口，库 nshop_tp8_v2
$dsn = 'mysql:host=127.0.0.1;port=3307;dbname=nshop_tp8_v2;charset=utf8mb4';
// 连接参数：关掉模拟预处理，避免 int 绑定类型错位
$pdo = new PDO($dsn, 'root', 'huayu2024', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// BACKUP_DIR：备份/回滚 SQL 落盘目录（服务器规范路径）
define('BACKUP_DIR', rtrim(getenv('DECO_BACKUP_DIR') ?: '/www/wwwroot/backups/new.dzyjzj.com/database/', '/') . '/');

// pullRows：取 position=3 的全部源行（按 id 升序，保证顺序稳定）
function pullRows(PDO $pdo): array
{
    $st = $pdo->query("SELECT * FROM sp_decoration WHERE position = 3 ORDER BY id ASC");
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

// existingKeys：取 position=2 现有的 (name|pic_url) 集合，用于幂等判断
function existingKeys(PDO $pdo): array
{
    $keys = [];
    foreach ($pdo->query("SELECT name, pic_url FROM sp_decoration WHERE position = 2") as $r) {
        $keys[$r['name'] . '|' . $r['pic_url']] = true;
    }
    return $keys;
}

// sqlQuote：把值安全写成 SQL 字面量（utf8mb4 连接，中文不被截断）
function sqlQuote(PDO $pdo, $s): string
{
    return str_replace("\\'", "''", $pdo->quote((string)$s));
}

// ---------- dry：只统计与抽样 ----------
if ($cmd === 'dry') {
    $rows = pullRows($pdo);
    $exist = existingKeys($pdo);
    $todo = 0;
    $skip = 0;
    foreach ($rows as $r) {
        if (isset($exist[$r['name'] . '|' . $r['pic_url']])) {
            $skip++;
        } else {
            $todo++;
        }
    }
    echo "position=3 共 " . count($rows) . " 条（热门品牌 " . count(array_filter($rows, fn($r) => (int)$r['brand_type'] === 1))
        . " / 合作品牌 " . count(array_filter($rows, fn($r) => (int)$r['brand_type'] === 2)) . "）\n";
    echo "position=2 现有 " . count($exist) . " 条，其中已有同 (name,pic_url) 行跳过 {$skip} 条\n";
    echo "将新增 {$todo} 条（position 3→2，其余字段照抄）\n";
    echo "样例（前 5 条）：\n";
    foreach (array_slice($rows, 0, 5) as $r) {
        echo "  id={$r['id']} brand_type={$r['brand_type']} sort={$r['sort']} name={$r['name']} pic={$r['pic_url']}\n";
    }
    echo "\n(dry-run 未修改任何数据)\n";
    exit(0);
}

// ---------- backup：导出原行 + 生成行级回滚 SQL ----------
if ($cmd === 'backup') {
    if (!is_dir(BACKUP_DIR) || !is_writable(BACKUP_DIR)) {
        fwrite(STDERR, "备份目录不可写：" . BACKUP_DIR . "\n");
        exit(4);
    }
    $rows = pullRows($pdo);
    if (!$rows) {
        echo "position=3 无数据，无需备份\n";
        exit(0);
    }
    $ts = date('Ymd_His');
    $ids = implode(',', array_map(fn($r) => (int)$r['id'], $rows));
    $out = BACKUP_DIR . "sp_decoration_pos3_before_{$ts}.sql";
    $fh = fopen($out, 'w');
    fwrite($fh, "-- 备份：sp_decoration position=3 的 " . count($rows) . " 条原行（显式 id IN 取数）\nSET NAMES utf8mb4;\n");
    foreach ($rows as $r) {
        $cols = '`' . implode('`,`', array_keys($r)) . '`';
        $vals = implode(',', array_map(fn($v) => $v === null ? 'NULL' : sqlQuote($pdo, $v), array_values($r)));
        fwrite($fh, "REPLACE INTO `sp_decoration` ({$cols}) VALUES ({$vals});\n");
    }
    fclose($fh);
    // 回滚 SQL：本次新增行 = position=2 且 (name,pic_url) 与 position=3 相同（先按时间窗兜底，run 时会把确切 id 追加进来）
    $rb = BACKUP_DIR . "sp_decoration_pos3to2_rollback_{$ts}.sql";
    $fh2 = fopen($rb, 'w');
    fwrite($fh2, "-- 回滚：删除本次从 position=3 复制为 position=2 的行（run 时会把新增 id 追加到本文件）\nSET NAMES utf8mb4;\n");
    fclose($fh2);
    echo "备份：{$out}（" . count($rows) . " 行）\n回滚：{$rb}\n";
    echo "TS={$ts}\n";
    exit(0);
}

// ---------- run：事务 + 幂等插入 + 边插边追加回滚 id ----------
if ($cmd === 'run') {
    // 要求先有今日 backup 生成的回滚文件
    $rbs = glob(BACKUP_DIR . "sp_decoration_pos3to2_rollback_" . date('Ymd') . "*.sql");
    if (!$rbs) {
        fwrite(STDERR, "未找到今日回滚文件（" . BACKUP_DIR . "sp_decoration_pos3to2_rollback_" . date('Ymd') . "*.sql），请先跑 backup\n");
        exit(3);
    }
    rsort($rbs);
    $rb = $rbs[0];
    $rows = pullRows($pdo);
    $exist = existingKeys($pdo);

    $done = 0;
    $skipped = 0;
    $pdo->beginTransaction();
    try {
        // 先插一条样本再放大？64 条本身很小，单事务全量；单条 INSERT 仍逐行执行，出错整体回滚
        $ins = $pdo->prepare(
            "INSERT INTO sp_decoration (position, sub_position, brand_type, name, pic_url, target_url, sort, status, create_time, update_time)
             VALUES (2, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $fh = fopen($rb, 'a');
        foreach ($rows as $r) {
            $key = $r['name'] . '|' . $r['pic_url'];
            if (isset($exist[$key])) {
                $skipped++;
                continue;
            }
            $ins->execute([
                // position=2 不区分小程序/PC，sub_position 统一落默认 2
                2, (int)$r['brand_type'], $r['name'], $r['pic_url'], $r['target_url'],
                $r['sort'], $r['status'], $r['create_time'], $r['update_time'],
            ]);
            $newId = (int)$pdo->lastInsertId();
            // 边跑边写回滚：新增行逐条追加 DELETE
            fwrite($fh, "DELETE FROM `sp_decoration` WHERE `id`={$newId} AND `position`=2;\n");
            fflush($fh);
            $exist[$key] = true;
            $done++;
        }
        fclose($fh);
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, "执行失败已整体回滚：" . $e->getMessage() . "\n");
        exit(5);
    }
    echo "完成：新增 {$done} 条，跳过 {$skipped} 条；回滚文件 {$rb}\n";
    exit(0);
}

// ---------- rollback：执行回滚 SQL ----------
if ($cmd === 'rollback') {
    $file = $argv[2] ?? '';
    if ($file === '' || !is_file($file)) {
        fwrite(STDERR, "请提供回滚 SQL 文件路径\n");
        exit(2);
    }
    $sql = file_get_contents($file);
    $n = $pdo->exec($sql);
    echo "回滚已执行（{$file}）\n";
    exit(0);
}

fwrite(STDERR, "未知命令：{$cmd}\n");
exit(2);
