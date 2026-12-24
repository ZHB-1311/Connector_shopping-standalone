<?php
/**
 * 旧站期刊增量同步：nshop@3306(只读) → nshop_tp8_v2@3307
 *
 * 期刊两张表（sp_journal / sp_journal_cate）新旧站结构完全一致，是纯行拷贝；
 * 差异只在 address/pic 里的绝对域名（旧站 https://legacy_source/storage/...）
 * 需要改写成新站的相对路径 /storage/...，并把引用的图片一起复制过去。
 *
 * 用法（服务器上 root 跑）：
 *   php database/etl/old_to_new/sync_journal.php dry
 *   php database/etl/old_to_new/sync_journal.php run
 *   php database/etl/old_to_new/sync_journal.php dry --since=2026-10-20
 *
 * 判定：期刊按 id 命中即跳过；id 被占但名称相同也算已存在；否则插入（旧 id 空闲则保 id）。
 */

$ROOT = dirname(__DIR__, 3);
require $ROOT . '/vendor/autoload.php';

$app = new \think\App($ROOT . '/');
$app->initialize();

const OLD_DSN  = 'mysql:host=127.0.0.1;port=3306;dbname=nshop;charset=utf8mb4';
const OLD_USER = 'root';
const OLD_PASS = 'huayu2024';
const J_BACKUP_DIR = '/www/wwwroot/backups/connector_shopping/database';

$OLD_PUBLIC = '/www/wwwroot/legacy_source/public';
$NEW_PUBLIC = rtrim($ROOT, '/') . '/public';

// ---------- 参数 ----------
$mode = $argv[1] ?? 'dry';
if (!in_array($mode, ['dry', 'run'], true)) {
    fwrite(STDERR, "用法: php sync_journal.php dry|run [--since=YYYY-MM-DD]\n");
    exit(1);
}
$opts = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z_]+)=(.*)$/', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$since = $opts['since'] ?? '1970-01-01';
$GLOBALS['DRY'] = ($mode === 'dry');

$ts = date('Ymd_His');
$RB = null;
$FILES = null;
if ($mode === 'run') {
    if (!is_dir(J_BACKUP_DIR) || !is_writable(J_BACKUP_DIR)) {
        fwrite(STDERR, "回滚目录不可写: " . J_BACKUP_DIR . "\n");
        exit(1);
    }
    $RB = J_BACKUP_DIR . "/journal_sync_{$ts}.rollback.sql";
    $FILES = J_BACKUP_DIR . "/journal_sync_{$ts}.newfiles.txt";
    file_put_contents($RB, "-- 期刊同步回滚（{$ts}）\nSET FOREIGN_KEY_CHECKS=0;\n");
    file_put_contents($FILES, "# 本次新增的期刊图片\n");
}

// rb：写一行回滚语句（run 模式才有文件句柄）
function rb(string $sql): void
{
    global $RB;
    if ($RB) {
        file_put_contents($RB, $sql . "\n", FILE_APPEND);
    }
}

// logfile：记一条新增文件，供回滚逐条 rm
function logfile(string $path): void
{
    global $FILES;
    if ($FILES) {
        file_put_contents($FILES, $path . "\n", FILE_APPEND);
    }
}

function pj(string $s = ''): void
{
    echo $s . PHP_EOL;
}

$old = new PDO(OLD_DSN, OLD_USER, OLD_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$old->exec("SET SESSION TRANSACTION READ ONLY");

$new = \think\facade\Db::connect()->connect();
$new->exec("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");

// ---------- 工具 ----------
// absToRel：把旧站绝对地址 / JSON 里的转义斜杠统一成新站相对路径
function absToRel(string $s): string
{
    $s = str_replace('\\/', '/', $s);
    $s = preg_replace('#https?://(?:www\.|test\.)?legacy_source#i', '', $s);
    return $s;
}

// collectStoragePaths：从一段文本里抽出所有 /storage/ 路径
function collectStoragePaths(string $s): array
{
    preg_match_all('#/storage/[^\s"\'<>\\\\]+#', str_replace('\\/', '/', $s), $m);
    return array_values(array_unique($m[0]));
}

// copyAsset：按原相对路径复制（新站沿用 /storage/local/<日期>/ 的目录结构）
function copyAsset(string $urlPath): string
{
    global $OLD_PUBLIC, $NEW_PUBLIC;
    $rel = ltrim($urlPath, '/');
    if ($rel === '' || strpos($rel, '..') !== false) {
        return '路径非法';
    }
    $src = $OLD_PUBLIC . '/' . $rel;
    $dst = $NEW_PUBLIC . '/' . $rel;
    if (!is_file($src)) {
        return '源文件缺失';
    }
    if (is_file($dst) && filesize($dst) === filesize($src)) {
        return '';
    }
    if (!empty($GLOBALS['DRY'])) {
        return '';
    }
    $dir = dirname($dst);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return '建目录失败';
    }
    $tmp = $dst . '.tmp' . getmypid();
    if (!@copy($src, $tmp)) {
        @unlink($tmp);
        return '复制失败';
    }
    @rename($tmp, $dst);
    logfile($dst);
    return '';
}

// normCateIds：把期刊分类 id 数组写成新站格式 ["26"]；旧站 [26] / 空串都兼容
function normCateIds(string $raw, array $cateMap): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return [[], ''];
    }
    $arr = json_decode($raw, true);
    if (!is_array($arr)) {
        $arr = preg_split('/[,\s]+/', trim($raw, '[]'));
    }
    $out = [];
    $lost = [];
    foreach ($arr as $v) {
        $v = (int)trim((string)$v, '[]" ');
        if ($v <= 0) {
            continue;
        }
        if (isset($cateMap[$v])) {
            $out[] = $cateMap[$v];
        } else {
            $lost[] = $v;
        }
    }
    return [array_values(array_unique($out)), $lost ? implode(',', $lost) : ''];
}

// ---------- 1. 期刊分类 ----------
$oldCates = $old->query("SELECT * FROM sp_journal_cate ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$newCates = $new->query("SELECT * FROM sp_journal_cate ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$newCateById = [];
$newCateByName = [];
foreach ($newCates as $c) {
    $newCateById[(int)$c['id']] = $c;
    $newCateByName[trim($c['name'])] = (int)$c['id'];
}
$cateMap = [];
$createCates = [];
foreach ($oldCates as $c) {
    $id = (int)$c['id'];
    $name = trim($c['name']);
    if (isset($newCateById[$id]) && trim($newCateById[$id]['name']) === $name) {
        $cateMap[$id] = $id;
        continue;
    }
    if (isset($newCateByName[$name])) {
        $cateMap[$id] = $newCateByName[$name];
        continue;
    }
    $createCates[] = $c;
}
pj("期刊分类：旧 " . count($oldCates) . " / 新 " . count($newCates) . " / 需新建 " . count($createCates));
foreach ($createCates as $c) {
    pj("   + 分类 {$c['id']} {$c['name']}");
}

// ---------- 2. 期刊 ----------
// 默认「插入缺失 + 更新已有」：旧站 update_time 比新站晚就覆盖（--mode=insert 可关掉更新）
$doUpdate = (($opts['mode'] ?? 'all') !== 'insert');

$oldJournals = $old->query("SELECT * FROM sp_journal ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$newJournals = $new->query("SELECT * FROM sp_journal ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$newById = [];
$newByName = [];
foreach ($newJournals as $j) {
    $newById[(int)$j['id']] = $j;
    $newByName[trim($j['name'])] = (int)$j['id'];
}

$todos = [];       // 需要插入
$updates = [];     // 需要更新（旧站更新更晚）
$skipped = 0;
foreach ($oldJournals as $j) {
    $id = (int)$j['id'];
    $name = trim($j['name']);
    $ot = (string)$j['create_time'];
    if ($since !== '1970-01-01' && $ot !== '' && $ot < $since) {
        continue;                    // 早于批次的直接不看（--since 未指定则全量比对）
    }
    $exist = $newById[$id] ?? (isset($newByName[$name]) ? $newById[$newByName[$name]] : null);
    if (!$exist) {
        $todos[] = $j;
        continue;
    }
    // 字符串时间戳按秒比较；空值当 0 处理
    $oldTs = strtotime((string)$j['update_time']) ?: 0;
    $newTs = strtotime((string)$exist['update_time']) ?: 0;
    if ($doUpdate && $oldTs > $newTs) {
        $updates[] = ['old' => $j, 'new' => $exist];
        continue;
    }
    $skipped++;
}
pj("期刊：旧 " . count($oldJournals) . " / 已存在且无需更新 {$skipped} / 待插入 " . count($todos)
    . " / 待更新 " . count($updates));

// ---------- 3. 组装 + 复制图片 ----------
$oldCols = [];
foreach ($old->query("SHOW COLUMNS FROM sp_journal")->fetchAll(PDO::FETCH_ASSOC) as $c) {
    $oldCols[] = $c['Field'];
}
$newCols = [];
foreach ($new->query("SHOW COLUMNS FROM sp_journal")->fetchAll(PDO::FETCH_ASSOC) as $c) {
    $newCols[] = $c['Field'];
}
$copyKeys = array_values(array_diff(array_intersect($oldCols, $newCols), ['id', 'cate_id', 'pic', 'address']));

$failures = [];

// buildJournalRow：把一条旧站期刊转成新站行（分类映射成新站 id、图片复制并改相对路径）
$buildJournalRow = function (array $j) use ($copyKeys, $cateMap, &$failures): array {
    $row = [];
    foreach ($copyKeys as $k) {
        $row[$k] = $j[$k];
    }
    // cate_id → 新站 id，写成 ["26"] 形式（新站编辑器就是这个格式）
    [$cids, $lost] = normCateIds((string)$j['cate_id'], $cateMap);
    $row['cate_id'] = json_encode(array_map('strval', $cids), JSON_UNESCAPED_SLASHES);
    if ($lost !== '') {
        $failures[] = "{$j['name']} 的期刊分类 {$lost} 在新站不存在";
    }

    // pic / address：去域名 + 复制图片
    $row['pic'] = absToRel((string)$j['pic']);
    $row['address'] = absToRel((string)$j['address']);

    foreach (array_merge([$row['pic']], collectStoragePaths($row['address'])) as $u) {
        if ($u === '' || strpos($u, '/storage/') !== 0) {
            continue;
        }
        $err = copyAsset($u);
        if ($err !== '') {
            $failures[] = "{$j['name']} 图片 {$u}: {$err}";
        }
    }
    return $row;
};

$plan = [];
foreach ($todos as $j) {
    $plan[] = ['old_id' => (int)$j['id'], 'name' => $j['name'], 'row' => $buildJournalRow($j)];
}

$updPlan = [];
foreach ($updates as $u) {
    $row = $buildJournalRow($u['old']);
    // 海报图（address / pic）由 sync_journal_address.php「只补缺图」单独维护，
    // 这里更新期刊行时不动它们，否则会把新站整理过的 /storage/new_poster/ 路径覆盖回旧站路径
    unset($row['address'], $row['pic']);
    $updPlan[] = [
        'new_id' => (int)$u['new']['id'],
        'old_id' => (int)$u['old']['id'],
        'name' => $u['old']['name'],
        'row' => $row,
        'before' => $u['new'],
        'old_update_time' => (string)$u['old']['update_time'],
        'new_update_time' => (string)$u['new']['update_time'],
    ];
}

pj("待插入期刊行：" . count($plan) . "，待更新：" . count($updPlan) . "，文件问题：" . count($failures));
foreach (array_slice($failures, 0, 10) as $f) {
    pj("   ! {$f}");
}
foreach ($plan as $x) {
    pj("   + #{$x['old_id']} {$x['name']}  cate={$x['row']['cate_id']}");
}
foreach ($updPlan as $x) {
    pj("   ~ #{$x['new_id']} {$x['name']}  {$x['new_update_time']} → {$x['old_update_time']}");
}

if ($mode === 'dry') {
    pj();
    pj("=== DRY 结束，未写库、未复制文件 ===");
    exit(0);
}

// ---------- 4. RUN ----------
$createdCate = 0;
foreach ($createCates as $c) {
    $r = [
        'pid' => (int)$c['pid'],
        'name' => $c['name'],
        'seo_title' => $c['seo_title'] ?? '',
        'seo_key' => $c['seo_key'] ?? '',
        'seo_desc' => $c['seo_desc'] ?? '',
        'status' => (int)($c['status'] ?? 1),
        'sort' => (int)($c['sort'] ?? 0),
        'create_time' => $c['create_time'] ?? date('Y-m-d H:i:s'),
        'level' => (int)($c['level'] ?? 1),
    ];
    $keys = array_keys($r);
    $st = $new->prepare("INSERT INTO sp_journal_cate (`" . implode('`,`', $keys) . "`) VALUES ("
        . implode(',', array_fill(0, count($keys), '?')) . ")");
    $st->execute(array_values($r));
    $nid = (int)$new->lastInsertId();
    $cateMap[(int)$c['id']] = $nid;
    rb("DELETE FROM sp_journal_cate WHERE id = {$nid};");
    $createdCate++;
    pj("   分类 +{$nid} {$c['name']}");
}

$created = 0;
$updated = 0;
$new->beginTransaction();
try {
    foreach ($plan as $item) {
        $row = $item['row'];
        // 分类 id 可能刚被重映射
        [$cids, ] = normCateIds((string)$row['cate_id'], $cateMap);
        $row['cate_id'] = json_encode(array_map('strval', $cids), JSON_UNESCAPED_SLASHES);
        // 旧 id 空闲则保 id（两站 id 目前一一对应）
        $st = $new->prepare("SELECT id FROM sp_journal WHERE id = ?");
        $st->execute([$item['old_id']]);
        if (!$st->fetchColumn()) {
            $row = ['id' => $item['old_id']] + $row;
        }
        $keys = array_keys($row);
        $ins = $new->prepare("INSERT INTO sp_journal (`" . implode('`,`', $keys) . "`) VALUES ("
            . implode(',', array_fill(0, count($keys), '?')) . ")");
        $ins->execute(array_values($row));
        $nid = (int)$new->lastInsertId();
        rb("DELETE FROM sp_journal WHERE id = {$nid};");
        $created++;
    }

    // 5.3 更新已有期刊（旧站 update_time 更晚）
    $updated = 0;
    foreach ($updPlan as $u) {
        $row = $u['row'];
        [$cids, ] = normCateIds((string)$row['cate_id'], $cateMap);
        $row['cate_id'] = json_encode(array_map('strval', $cids), JSON_UNESCAPED_SLASHES);

        $cols = array_keys($row);
        $set  = implode(', ', array_map(fn ($k) => "`{$k}` = ?", $cols));
        $vals = array_values($row);
        $vals[] = $u['new_id'];

        // 回滚：把这批列逐条还原成更新前的值
        $rbSet = [];
        foreach ($cols as $k) {
            $rbSet[] = "`{$k}` = " . $new->quote((string)($u['before'][$k] ?? ''));
        }
        rb("UPDATE sp_journal SET " . implode(', ', $rbSet) . " WHERE id = {$u['new_id']};");

        $new->prepare("UPDATE sp_journal SET {$set} WHERE id = ?")->execute($vals);
        $updated++;
    }
    $new->commit();
} catch (\Throwable $e) {
    $new->rollBack();
    fwrite(STDERR, "期刊插入失败: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

@exec('chown -R www:www ' . escapeshellarg($NEW_PUBLIC . '/storage/local') . ' 2>/dev/null');

pj();
pj("=== RUN 完成 ===");
pj("新建分类 {$createdCate} / 插入期刊 {$created} / 更新期刊 {$updated}");
pj("回滚脚本: {$RB}");
pj("新增文件清单: {$FILES}");
