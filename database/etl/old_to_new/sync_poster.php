<?php
/**
 * 旧站海报同步：nshop@3306(只读) → nshop_tp8_v2@3307
 *
 * 《海报》由两块组成：
 *   A. sp_sys_setting type='poster' —— 后台「设置-海报」的 18 个配置项（默认模板/公司名/logo/二维码/联系方式…）
 *   B. sp_poster 表 —— 旧站的海报条目（旧站目前 0 行；新站没有这张表，缺表时只报告不建表）
 *
 * 口径：默认「插入缺失 + 更新已有」（值不同就覆盖旧站值），--mode=insert 可只插不改。
 * 图片：把 value 里的 /storage/ 路径去域名后按原相对路径复制过去。
 *
 * 用法（服务器上 root 跑）：
 *   php database/etl/old_to_new/sync_poster.php dry
 *   php database/etl/old_to_new/sync_poster.php run
 */

$ROOT = dirname(__DIR__, 3);
require $ROOT . '/vendor/autoload.php';

$app = new \think\App($ROOT . '/');
$app->initialize();

const OLD_DSN  = 'mysql:host=127.0.0.1;port=3306;dbname=nshop;charset=utf8mb4';
const OLD_USER = 'root';
const OLD_PASS = 'huayu2024';
const P_BACKUP_DIR = '/www/wwwroot/backups/connector_shopping/database';

$OLD_PUBLIC = '/www/wwwroot/legacy_source/public';
$NEW_PUBLIC = rtrim($ROOT, '/') . '/public';

$mode = $argv[1] ?? 'dry';
if (!in_array($mode, ['dry', 'run'], true)) {
    fwrite(STDERR, "用法: php sync_poster.php dry|run [--mode=insert]\n");
    exit(1);
}
$opts = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z_]+)=(.*)$/', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$doUpdate = (($opts['mode'] ?? 'all') !== 'insert');
$GLOBALS['DRY'] = ($mode === 'dry');

$ts = date('Ymd_His');
$RB = null;
$FILES = null;
if ($mode === 'run') {
    if (!is_dir(P_BACKUP_DIR) || !is_writable(P_BACKUP_DIR)) {
        fwrite(STDERR, "回滚目录不可写: " . P_BACKUP_DIR . "\n");
        exit(1);
    }
    $RB = P_BACKUP_DIR . "/poster_sync_{$ts}.rollback.sql";
    $FILES = P_BACKUP_DIR . "/poster_sync_{$ts}.newfiles.txt";
    file_put_contents($RB, "-- 海报同步回滚（{$ts}）\n");
    file_put_contents($FILES, "# 本次新增的海报图片\n");
}

// rb：写一行回滚语句（run 才有句柄）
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

function pp(string $s = ''): void
{
    echo $s . PHP_EOL;
}

$old = new PDO(OLD_DSN, OLD_USER, OLD_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$old->exec("SET SESSION TRANSACTION READ ONLY");
$new = \think\facade\Db::connect()->connect();
$new->exec("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");

// absToRel：海报配置里可能带旧站绝对域名，统一改成相对路径
function absToRel(string $s): string
{
    $s = str_replace('\\/', '/', $s);
    return preg_replace('#https?://(?:www\.|test\.)?legacy_source#i', '', $s);
}

// copyAsset：按原相对路径复制文件，失败返回错误文案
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

// ---------- A. 海报配置（sp_sys_setting type=poster） ----------
$oldSet = $old->query("SELECT * FROM sp_sys_setting WHERE type = 'poster' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$newSetRows = $new->query("SELECT * FROM sp_sys_setting WHERE type = 'poster' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$newSetByKey = [];
foreach ($newSetRows as $r) {
    $newSetByKey[$r['key']] = $r;
}

$setInsert = [];
$setUpdate = [];
$failures = [];
foreach ($oldSet as $r) {
    $val = absToRel((string)$r['value']);
    // 复制 value 里引用的图片
    if (preg_match_all('#(/storage/[^\s"\'<>\\\\]+)#', $val, $m)) {
        foreach (array_unique($m[1]) as $u) {
            $err = copyAsset($u);
            if ($err !== '') {
                $failures[] = "配置 {$r['key']} 图片 {$u}: {$err}";
            }
        }
    }
    $exist = $newSetByKey[$r['key']] ?? null;
    if (!$exist) {
        $setInsert[] = ['old' => $r, 'value' => $val];
        continue;
    }
    if ($doUpdate && (string)$exist['value'] !== $val) {
        $setUpdate[] = ['old' => $r, 'new' => $exist, 'value' => $val];
        continue;
    }
}

pp("海报配置：旧 " . count($oldSet) . " / 新 " . count($newSetRows)
    . " / 待插入 " . count($setInsert) . " / 待更新 " . count($setUpdate));
foreach ($setInsert as $x) {
    pp("   + {$x['old']['key']}");
}
foreach ($setUpdate as $x) {
    pp("   ~ {$x['old']['key']}（值不同）");
}

// ---------- B. sp_poster 表 ----------
$hasOldPoster = (bool)$old->query("SHOW TABLES LIKE 'sp_poster'")->fetchColumn();
$hasNewPoster = (bool)$new->query("SHOW TABLES LIKE 'sp_poster'")->fetchColumn();
$posterInsert = [];
$posterUpdate = [];
if ($hasOldPoster) {
    $oldPosters = $old->query("SELECT * FROM sp_poster ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    if (!$hasNewPoster) {
        pp("海报条目表：旧站 " . count($oldPosters) . " 行，**新站没有 sp_poster 表** —— 跳过（需先在后台/迁移脚本建表）");
    } else {
        $newPosters = $new->query("SELECT * FROM sp_poster ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        $newPById = [];
        foreach ($newPosters as $r) {
            $newPById[(int)$r['id']] = $r;
        }
        foreach ($oldPosters as $r) {
            $exist = $newPById[(int)$r['id']] ?? null;
            if (!$exist) {
                $posterInsert[] = $r;
                continue;
            }
            $oldTs = strtotime((string)$r['update_time']) ?: 0;
            $newTs = strtotime((string)$exist['update_time']) ?: 0;
            if ($doUpdate && $oldTs > $newTs) {
                $posterUpdate[] = ['old' => $r, 'new' => $exist];
            }
        }
        pp("海报条目：旧 " . count($oldPosters) . " / 新 " . count($newPosters)
            . " / 待插入 " . count($posterInsert) . " / 待更新 " . count($posterUpdate));
    }
} else {
    pp("海报条目表：旧站也不存在 sp_poster —— 跳过");
}

pp("文件问题：" . count($failures));
foreach (array_slice($failures, 0, 10) as $f) {
    pp("   ! {$f}");
}

if ($mode === 'dry') {
    pp();
    pp("=== DRY 结束，未写库、未复制文件 ===");
    exit(0);
}

// ---------- RUN ----------
$now = date('Y-m-d H:i:s');
$insSet = 0;
$updSet = 0;
$new->beginTransaction();
try {
    foreach ($setInsert as $x) {
        $r = $x['old'];
        $row = [
            'type' => 'poster',
            'key' => $r['key'],
            'value' => $x['value'],
            'create_time' => $r['create_time'] ?? $now,
            'update_time' => $now,
        ];
        $cols = array_keys($row);
        $st = $new->prepare("INSERT INTO sp_sys_setting (`" . implode('`,`', $cols) . "`) VALUES ("
            . implode(',', array_fill(0, count($cols), '?')) . ")");
        $st->execute(array_values($row));
        $nid = (int)$new->lastInsertId();
        rb("DELETE FROM sp_sys_setting WHERE id = {$nid};");
        $insSet++;
    }
    foreach ($setUpdate as $x) {
        $nid = (int)$x['new']['id'];
        rb("UPDATE sp_sys_setting SET `value` = " . $new->quote((string)$x['new']['value']) . " WHERE id = {$nid};");
        $new->prepare("UPDATE sp_sys_setting SET `value` = ?, update_time = ? WHERE id = ?")
            ->execute([$x['value'], $now, $nid]);
        $updSet++;
    }
    // 海报条目（仅当新站有 sp_poster 表时才处理）
    if ($hasNewPoster) {
        $pCols = [];
        foreach ($new->query("SHOW COLUMNS FROM sp_poster")->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $pCols[] = $c['Field'];
        }
        foreach ($posterInsert as $r) {
            $row = [];
            foreach (array_intersect(array_keys($r), $pCols) as $k) {
                $row[$k] = $r[$k];
            }
            $keys = array_keys($row);
            $st = $new->prepare("INSERT INTO sp_poster (`" . implode('`,`', $keys) . "`) VALUES ("
                . implode(',', array_fill(0, count($keys), '?')) . ")");
            $st->execute(array_values($row));
            $nid = (int)$new->lastInsertId();
            rb("DELETE FROM sp_poster WHERE id = {$nid};");
        }
        foreach ($posterUpdate as $x) {
            $nid = (int)$x['new']['id'];
            $row = [];
            foreach (array_intersect(array_keys($x['old']), $pCols) as $k) {
                $row[$k] = $x['old'][$k];
            }
            $cols = array_keys($row);
            $set = implode(', ', array_map(fn ($k) => "`{$k}` = ?", $cols));
            $vals = array_values($row);
            $vals[] = $nid;
            $rbSet = [];
            foreach ($cols as $k) {
                $rbSet[] = "`{$k}` = " . $new->quote((string)($x['new'][$k] ?? ''));
            }
            rb("UPDATE sp_poster SET " . implode(', ', $rbSet) . " WHERE id = {$nid};");
            $new->prepare("UPDATE sp_poster SET {$set} WHERE id = ?")->execute($vals);
        }
    }
    $new->commit();
} catch (\Throwable $e) {
    $new->rollBack();
    fwrite(STDERR, "海报配置写入失败: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

pp();
pp("=== RUN 完成 ===");
pp("配置插入 {$insSet} / 配置更新 {$updSet}"
    . ($hasNewPoster ? " / 海报条目插入 " . count($posterInsert) . " 更新 " . count($posterUpdate) : ""));
pp("回滚脚本: {$RB}");
pp("新增文件清单: {$FILES}");
