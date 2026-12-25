<?php
/**
 * fix_decoration_pos1_links.php：把 sp_decoration 里 position=1（热门店铺）的 /store/xxx 链接
 *   改成对应商户的官网外链（sp_seller.web 归一化：补协议、去尾部垃圾路径、去重 http、www 小写）。
 *   - 只改原本是 /store/数字 的行；商户 web 为空或无效（空 / 'http://'）的跳过，保持原样。
 *   - 幂等：处理过的行不再是 /store/ 开头，重跑命中 0 条。
 *
 * 用法（服务器 root 跑）：
 *   php fix_decoration_pos1_links.php dry
 *   php fix_decoration_pos1_links.php backup
 *   php fix_decoration_pos1_links.php run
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

// normalizeWeb：把 sp_seller.web 归一化成可点的完整官网链接；无效返回空串
function normalizeWeb(string $web): string
{
    // 去首尾空白
    $w = trim($web);
    // 空值 / 只有协议头 → 无效
    if ($w === '' || $w === 'http://' || $w === 'https://') {
        return '';
    }
    // 去掉重复协议（库里出现过 http://Http://xxx）
    $w = preg_replace('~^https?://(https?://)~i', '$1', $w);
    // 没有协议就补 http://（nginx 会自动跳 https）
    if (!preg_match('~^https?://~i', $w)) {
        $w = 'http://' . $w;
    }
    // 域名部分转小写（Http://www.xxx → http://www.xxx）
    $w = preg_replace_callback('~^(https?://)([^/]+)~i', fn($m) => strtolower($m[1] . $m[2]), $w);
    // 被截断的尾巴：去掉结尾的 /index-c、/index.ph、/inde、/home.ht、/sy 等半截路径
    // 只处理「明显截断」（长度 < 8 的纯字母路径段）；非截断的正常路径（如 /p-about、/about/）保留
    $before = $w;
    $w = preg_replace('~/(index-c|index\.ph|inde|home\.ht|sy)$~i', '/', $w);
    // 去掉截断尾巴后已经是 / 结尾；正常子路径（/p-about、/about/）保持原样
    return $w;
}

// collectTargets：取 position=1 里所有 /store/数字 的行，并带上对应商户官网
function collectTargets(PDO $pdo): array
{
    $sql = "SELECT d.id AS did, d.name AS dname, d.target_url AS url, s.id AS sid, s.name AS sname, s.web AS web
            FROM sp_decoration d
            JOIN sp_seller s ON d.target_url = CONCAT('/store/', s.id)
            WHERE d.position = 1 AND d.target_url LIKE '/store/%'
            ORDER BY d.id";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $r) {
        $new = normalizeWeb((string)$r['web']);
        $out[] = [
            'did' => (int)$r['did'],
            'dname' => $r['dname'],
            'old' => $r['url'],
            'sid' => (int)$r['sid'],
            'web' => (string)$r['web'],
            'new' => $new,
        ];
    }
    return $out;
}

// sqlQuote：把字符串安全写成 SQL 字面量
function sqlQuote(PDO $pdo, $s): string
{
    return str_replace("\\'", "''", $pdo->quote((string)$s));
}

// ---------- dry ----------
if ($cmd === 'dry') {
    $rows = collectTargets($pdo);
    $ok = array_filter($rows, fn($r) => $r['new'] !== '');
    $no = array_filter($rows, fn($r) => $r['new'] === '');
    echo "position=1 中 /store/ 链接共 " . count($rows) . " 条；可改 " . count($ok) . " 条，无官网跳过 " . count($no) . " 条\n";
    echo "\n将修改：\n";
    foreach ($ok as $r) {
        echo "  d{$r['did']} {$r['dname']}: {$r['old']} -> {$r['new']}\n";
    }
    if ($no) {
        echo "\n无官网（保持 /store/ 不变）：\n";
        foreach ($no as $r) {
            echo "  d{$r['did']} {$r['dname']} (seller {$r['sid']} web='" . $r['web'] . "')\n";
        }
    }
    echo "\n(dry-run 未修改任何数据)\n";
    exit(0);
}

// ---------- backup ----------
if ($cmd === 'backup') {
    $rows = collectTargets($pdo);
    $ok = array_values(array_filter($rows, fn($r) => $r['new'] !== ''));
    if (!$ok) {
        echo "没有需要修改的行，无需备份\n";
        exit(0);
    }
    $ids = implode(',', array_map(fn($r) => $r['did'], $ok));
    $ts = date('Ymd_His');
    $out = BACKUP_DIR . "sp_decoration_pos1_before_links_{$ts}.sql";
    $fh = fopen($out, 'w');
    fwrite($fh, "-- 备份：sp_decoration position=1 将改链接的 " . count($ok) . " 行（显式 id IN 取数）\nSET NAMES utf8mb4;\n");
    $st = $pdo->query("SELECT * FROM sp_decoration WHERE id IN ({$ids}) ORDER BY id");
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $cols = '`' . implode('`,`', array_keys($r)) . '`';
        $vals = implode(',', array_map(fn($v) => $v === null ? 'NULL' : sqlQuote($pdo, $v), array_values($r)));
        fwrite($fh, "REPLACE INTO `sp_decoration` ({$cols}) VALUES ({$vals});\n");
    }
    fclose($fh);
    $rb = BACKUP_DIR . "sp_decoration_pos1_links_rollback_{$ts}.sql";
    $fh2 = fopen($rb, 'w');
    fwrite($fh2, "-- 回滚：把 position=1 的 target_url 改回 /store/xxx\nSTART TRANSACTION;\n");
    foreach ($ok as $r) {
        // 只回滚仍是我们写入的新链接的行，避免覆盖别人后来改的
        fwrite($fh2, "UPDATE `sp_decoration` SET `target_url`=" . sqlQuote($pdo, $r['old']) . " WHERE `id`={$r['did']} AND `target_url`=" . sqlQuote($pdo, $r['new']) . ";\n");
    }
    fwrite($fh2, "COMMIT;\n");
    fclose($fh2);
    echo "备份：{$out}（" . count($ok) . " 行）\n回滚：{$rb}\nTS={$ts}\n";
    exit(0);
}

// ---------- run ----------
if ($cmd === 'run') {
    $rbs = glob(BACKUP_DIR . "sp_decoration_pos1_links_rollback_" . date('Ymd') . "*.sql");
    if (!$rbs) {
        fwrite(STDERR, "未找到今日回滚文件，请先跑 backup\n");
        exit(3);
    }
    $rows = collectTargets($pdo);
    $ok = array_values(array_filter($rows, fn($r) => $r['new'] !== ''));
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("UPDATE sp_decoration SET target_url = ?, update_time = ? WHERE id = ? AND position = 1 AND target_url = ?");
        $now = time();
        $done = 0;
        foreach ($ok as $r) {
            $st->execute([$r['new'], $now, $r['did'], $r['old']]);
            $done += $st->rowCount();
        }
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, "执行失败已整体回滚：" . $e->getMessage() . "\n");
        exit(5);
    }
    echo "完成：position=1 链接更新 {$done} 条\n";
    exit(0);
}

fwrite(STDERR, "未知命令：{$cmd}\n");
exit(2);
