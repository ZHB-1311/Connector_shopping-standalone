<?php
/**
 * 旧站商品增量同步：nshop@3306(只读) → nshop_tp8_v2@3307
 *
 * 按旧站 create_time 圈定批次，把「新站没有的商品」连同分类、商户、文件一起搬过来。
 *
 * 用法（服务器上，root 身份跑，因为要写 /www/wwwroot/backups 和 storage 目录）：
 *   php database/etl/old_to_new/sync_goods.php dry
 *   php database/etl/old_to_new/sync_goods.php dry --since=2026-10-20 --limit=5
 *   php database/etl/old_to_new/sync_goods.php run --dup=copy
 *
 * --dup 三种口径：
 *   skip（默认）新站已有该 sku → 跳过
 *   update      新站已有该 sku → 按旧站值覆盖业务字段
 *   copy        新站已有该 sku → **不覆盖，另插一条副本**，允许同 SKU 并存；
 *               副本的图片落到 public/storage/product/<SKU>_onepiece/，不碰原有目录。
 *               （幂等：同 sku + 同 create_time + Product_Source=1 视为已搬过）
 *
 * 口径：
 *   - 新增判定：默认按 sku 查不到才插；--dup=copy 时按「sku + create_time」判是否已搬
 *   - Product_Source 一律写 1（旧站商品）
 *   - 分类：按「完整名字路径」匹配，缺的按旧站父子关系新建（pid 用新站分类 id）
 *   - 商户：按 sp_seller.id 命中且简码一致 → 复用；否则按 code 查；都没有 → 新建 + 建账号
 *   - 简码冲突：把 product_source != 1 的那一方改成 简码+序号，让旧站商户拿到原简码
 *   - 文件：旧站 storage → 新站 storage/product/<safe_sku>/，按新站命名规范改名
 *   - 已存在的一律不动（幂等：重跑 dry 命中 0）
 */

$ROOT = dirname(__DIR__, 3);
require $ROOT . '/vendor/autoload.php';

$app = new \think\App($ROOT . '/');
$app->initialize();

const OLD_DSN  = 'mysql:host=127.0.0.1;port=3306;dbname=nshop;charset=utf8mb4';
const OLD_USER = 'root';
const OLD_PASS = 'huayu2024';
const BACKUP_DIR = '/www/wwwroot/backups/connector_shopping/database';
const BATCH = 100;

$OLD_STORAGE = '/www/wwwroot/legacy_source/public/storage/';
$NEW_STORAGE = rtrim($ROOT, '/') . '/public/storage/';

// ---------- 参数 ----------
$mode = $argv[1] ?? 'dry';
if (!in_array($mode, ['dry', 'run'], true)) {
    fwrite(STDERR, "用法: php sync_goods.php dry|run [--since=YYYY-MM-DD] [--limit=N]\n");
    exit(1);
}
$opts = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z_]+)=(.*)$/', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$since = $opts['since'] ?? '2026-10-20';
$limit = isset($opts['limit']) ? (int)$opts['limit'] : 0;
$GLOBALS['DRY'] = ($mode === 'dry');

$ts = date('Ymd_His');
$RB = null;
$FILES_LOG = null;
if ($mode === 'run') {
    if (!is_dir(BACKUP_DIR) || !is_writable(BACKUP_DIR)) {
        fwrite(STDERR, "回滚目录不可写: " . BACKUP_DIR . "\n");
        exit(1);
    }
    $RB = BACKUP_DIR . "/old_sync_{$ts}.rollback.sql";
    $FILES_LOG = BACKUP_DIR . "/old_sync_{$ts}.newfiles.txt";
    file_put_contents($RB, "-- 旧站商品同步回滚（$since 起）\n"
        . "-- 执行: docker exec -i mysql8-new mysql -uroot -p*** --default-character-set=utf8mb4 nshop_tp8_v2 < 本文件\n"
        . "SET FOREIGN_KEY_CHECKS=0;\n");
    file_put_contents($FILES_LOG, "# 本次新增的文件（回滚时逐条 rm，不要 rm -rf 目录）\n");
}

// rb(): 边跑边写回滚语句
function rb(string $sql): void
{
    global $RB;
    if ($RB) {
        file_put_contents($RB, $sql . "\n", FILE_APPEND);
    }
}

// logline(): 记一条新增文件
function logfile(string $path): void
{
    global $FILES_LOG;
    if ($FILES_LOG) {
        file_put_contents($FILES_LOG, $path . "\n", FILE_APPEND);
    }
}

function p(string $s = ''): void
{
    echo $s . PHP_EOL;
}

// ---------- 连接 ----------
$old = new PDO(OLD_DSN, OLD_USER, OLD_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$old->exec("SET SESSION TRANSACTION READ ONLY");   // 旧站只读兜底

$new = \think\facade\Db::connect()->connect();
$new->exec("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");   // 与 config/database.php 对齐

// ---------- 工具 ----------
// cols(): 读取表列名
function cols(PDO $pdo, string $table): array
{
    $out = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[] = $r['Field'];
    }
    return $out;
}

// insertRow(): 按关联数组插一行，返回自增 id
function insertRow(PDO $pdo, string $table, array $row): int
{
    $keys = array_keys($row);
    $sql = "INSERT INTO `{$table}` (`" . implode('`,`', $keys) . "`) VALUES ("
        . implode(',', array_fill(0, count($keys), '?')) . ")";
    $st = $pdo->prepare($sql);
    $st->execute(array_values($row));
    return (int)$pdo->lastInsertId();
}

// normName(): 分类/商户名归一（去空白，便于比对）
function normName(string $s): string
{
    return preg_replace('/\s+/u', '', trim($s));
}

// safeSku(): 与 goods_safe_name 一致，用于目录名
function safeSku(string $s): string
{
    return goods_safe_name($s);
}

// storageRel(): 旧站 URL → /storage 下的相对路径。
// 注意：不能直接用 goods_storage_rel()，它会把 # 当锚点截断，
// 而旧站大量 PDF 文件名里就带 #（如「DP公头 28#排线夹.pdf」）。
function storageRel(string $url): string
{
    $p = trim($url);
    if (preg_match('#^(?:https?:)?//#i', $p)) {
        $p = (string)parse_url($p, PHP_URL_PATH);
    }
    $p = preg_replace('/\?.*$/', '', $p);          // 只去查询串
    if (strpos($p, '/storage/') === 0) {
        return substr($p, strlen('/storage/'));
    }
    if (strpos($p, 'storage/') === 0) {
        return substr($p, strlen('storage/'));
    }
    return '';
}

// looseName(): 公司名去噪（去括号注释、公司后缀、行业词），用于「同名但简码不同」的兜底匹配
function looseName(string $s): string
{
    $s = normName($s);
    $s = preg_replace('/[（(].*?[）)]/u', '', $s);
    $s = str_replace(
        ['有限责任公司', '股份有限公司', '有限公司', '股份公司', '集团', '公司',
         '电子科技', '电子技术', '电子', '科技', '实业', '精密', '制品', '五金', '组件'],
        '',
        $s
    );
    return $s;
}

// copyOne(): 把旧站一个 /storage 资源复制到新站 product/<sub>/ 并按新规范改名，返回新地址
function copyOne(string $url, string $field, int $index, string $sub, string $oldRoot, string $newRoot): array
{
    $url = (string)$url;
    if ($url === '') {
        return ['', ''];
    }
    $rel = storageRel($url);
    if ($rel === '' || strpos($rel, '..') !== false) {
        return [$url, ''];
    }
    $src = '';
    foreach ([rawurldecode($rel), $rel] as $cand) {
        if (is_file($oldRoot . $cand)) {
            $src = $oldRoot . $cand;
            break;
        }
    }
    if ($src === '') {
        return ['', '源文件缺失: ' . $rel];
    }
    $ext = pathinfo($src, PATHINFO_EXTENSION);
    $name = goods_archive_name($field, $index, $sub, $ext);
    $name = preg_replace('/[\/\\\\:*?"<>|\x00-\x1F]/u', '-', $name);
    $url_new = '/storage/product/' . $sub . '/' . $name;
    if (!empty($GLOBALS['DRY'])) {
        return [$url_new, ''];          // dry：只算目标地址，不碰磁盘
    }
    $dir = $newRoot . 'product/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['', '建目录失败: ' . $dir];
    }
    $dst = $dir . '/' . $name;
    if (!(is_file($dst) && filesize($dst) === filesize($src))) {
        $tmp = $dst . '.tmp' . getmypid();
        if (!@copy($src, $tmp)) {
            @unlink($tmp);
            return ['', '复制失败: ' . $rel];
        }
        @rename($tmp, $dst);
        logfile($dst);
    }
    return [$url_new, ''];
}

// ---------- 1. 旧站待同步商品 ----------
// 同时取「新建」和「改过」两种：create_time 命中是新增，update_time 命中是老商品被编辑
$dupUpdate = (($opts['dup'] ?? 'skip') === 'update');
// copy 模式：新站已有该 SKU 时不更新、不跳过，而是另插一条副本，
// 文件落到 product/<SKU>_onepiece/，允许同 SKU 并存（2026-12-07 用户要求）
$copyMode = (($opts['dup'] ?? 'skip') === 'copy');
$stmt = $old->prepare(
    $dupUpdate
        ? "SELECT * FROM sp_goods WHERE create_time >= ? OR update_time >= ? ORDER BY id"
        : "SELECT * FROM sp_goods WHERE create_time >= ? ORDER BY id"
);
$stmt->execute($dupUpdate
    ? [$since . ' 00:00:00', $since . ' 00:00:00']
    : [$since . ' 00:00:00']);
$all = $stmt->fetchAll(PDO::FETCH_ASSOC);
p("旧站 create_time/update_time >= {$since} 商品: " . count($all));
if ($limit > 0) {
    $all = array_slice($all, 0, $limit);
    p("（--limit={$limit} 只处理前 {$limit} 条）");
}

// 新站已有 sku
$skuCheck = $new->prepare("SELECT id FROM sp_goods WHERE sku = ? LIMIT 1");
$todos = [];
$skipped = [];
$existing = [];          // 新站已存在、且本次要按旧站值更新的行
$skuRowStmt = $new->prepare("SELECT * FROM sp_goods WHERE sku = ? ORDER BY id LIMIT 1");
// 同 SKU + 同 create_time + PS=1 视为「这条旧站记录已经搬过」，用于 copy 模式幂等
$sameRowStmt = $new->prepare(
    "SELECT id FROM sp_goods WHERE sku = ? AND create_time = ? AND Product_Source = 1 LIMIT 1"
);
foreach ($all as $g) {
    $skuRowStmt->execute([$g['sku']]);
    $existRow = $skuRowStmt->fetch(PDO::FETCH_ASSOC);

    if ($copyMode) {
        $sameRowStmt->execute([$g['sku'], $g['create_time']]);
        if ($sameRowStmt->fetchColumn()) {
            $skipped[] = $g['sku'];          // 已搬过，重跑不重复插
            continue;
        }
        $g['_sku_exists'] = (bool)$existRow;  // 决定文件目录是否加 _onepiece
        $todos[] = $g;
        continue;
    }

    if ($existRow) {
        $skipped[] = $g['sku'];
        if ($dupUpdate) {
            $existing[] = ['old' => $g, 'new' => $existRow];
        }
        continue;
    }
    $todos[] = $g;
}
p("新站已存在(跳过): " . count($skipped));
p("待插入商品: " . count($todos));
if ($skipped) {
    p("  跳过的 SKU: " . implode(', ', array_slice($skipped, 0, 10)) . (count($skipped) > 10 ? ' …' : ''));
}

// ---------- 2. 分类 ----------
$oldCates = [];
foreach ($old->query("SELECT * FROM sp_goods_cate")->fetchAll(PDO::FETCH_ASSOC) as $c) {
    $oldCates[(int)$c['id']] = $c;
}
$oldPath = function (int $id) use ($oldCates): string {
    $parts = [];
    $guard = 0;
    while (isset($oldCates[$id]) && $guard++ < 10) {
        array_unshift($parts, normName($oldCates[$id]['name']));
        $id = (int)$oldCates[$id]['pid'];
    }
    return implode('/', $parts);
};

$newCates = [];
$newByPath = [];
foreach ($new->query("SELECT * FROM sp_goods_cate ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $c) {
    $newCates[(int)$c['id']] = $c;
}
$newPath = function (int $id) use ($newCates): string {
    $parts = [];
    $guard = 0;
    while (isset($newCates[$id]) && $guard++ < 10) {
        array_unshift($parts, normName($newCates[$id]['name']));
        $id = (int)$newCates[$id]['pid'];
    }
    return implode('/', $parts);
};
foreach ($newCates as $id => $_) {
    $newByPath[$newPath($id)] = $id;
}

// 商品 → 旧站 (父, 子) 分类对
$relStmt = $old->prepare("SELECT cate_id, cate_pid FROM sp_goods_cate_relation WHERE goods_id = ?");
$goodsCates = [];
$needCateIds = [];
$todoIds = [];
foreach ($todos as $t) {
    $todoIds[(int)$t['id']] = true;
}
foreach ($all as $g) {
    $relStmt->execute([$g['id']]);
    $rows = $relStmt->fetchAll(PDO::FETCH_ASSOC);
    $tops = $leaves = [];
    foreach ($rows as $r) {
        $cid = (int)$r['cate_id'];
        $pid = (int)$r['cate_pid'];
        $needCateIds[$cid] = true;
        if ($pid > 0) {
            $needCateIds[$pid] = true;
        }
        if ($pid > 0) {
            $leaves[] = $cid;
        } else {
            $tops[] = $cid;
        }
    }
    $leaf = $leaves ? $leaves[0] : ($tops ? $tops[0] : 0);
    $top = 0;
    if ($leaf) {
        $top = isset($oldCates[$leaf]) ? (int)$oldCates[$leaf]['pid'] : 0;
        if ($top === 0) {
            $top = $leaf;   // 一级分类：cate_pid 取自身（与全库口径一致）
        }
    }
    $goodsCates[(int)$g['id']] = ['top' => $top, 'leaf' => $leaf];
}

// 按层级从浅到深建映射
$cateMap = [];
$createCates = [];
$cateIds = array_keys($needCateIds);
usort($cateIds, function ($a, $b) use ($oldCates) {
    return ((int)($oldCates[$a]['level'] ?? 0)) <=> ((int)($oldCates[$b]['level'] ?? 0))
        ?: ($a <=> $b);
});
foreach ($cateIds as $cid) {
    if (!isset($oldCates[$cid])) {
        continue;
    }
    $path = $oldPath($cid);
    if (isset($newByPath[$path])) {
        $cateMap[$cid] = $newByPath[$path];
        continue;
    }
    $oldPid = (int)$oldCates[$cid]['pid'];
    $newPid = $oldPid > 0 ? ($cateMap[$oldPid] ?? (isset($newByPath[$oldPath($oldPid)]) ? $newByPath[$oldPath($oldPid)] : 0)) : 0;
    $src = $oldCates[$cid];
    $row = [
        'pid' => $newPid,
        'level' => (int)($src['level'] ?? ($newPid === 0 ? 1 : 2)),
        'path' => '',
        'name' => $src['name'],
        'sub_name' => $src['sub_name'] ?? '',
        'desc' => $src['desc'] ?? '',
        'icon' => $src['icon'] ?? '',
        'big_pic' => $src['big_pic'] ?? '',
        'sort' => (int)($src['sort'] ?? 0),
        'is_recommend' => (int)($src['is_recommend'] ?? 2),
        'status' => (int)($src['status'] ?? 1),
        'seo_title' => $src['seo_title'] ?? '',
        'seo_desc' => $src['seo_desc'] ?? '',
        'seo_keywords' => $src['seo_keywords'] ?? '',
        'language' => $src['language'] ?? 'cn',
        'amount' => 0,
        'enname' => $src['enname'] ?? '',
        'bmount' => 0,
        'create_time' => date('Y-m-d H:i:s'),
        'update_time' => date('Y-m-d H:i:s'),
    ];
    $createCates[] = ['old_id' => $cid, 'path' => $path, 'row' => $row];
}
p("需新建分类: " . count($createCates));
foreach ($createCates as $c) {
    p("   + {$c['path']}  (旧 #{$c['old_id']} → pid=" . $c['row']['pid'] . ")");
}

// ---------- 3. 商户 ----------
$oldSellers = [];
foreach ($old->query("SELECT * FROM sp_seller")->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $oldSellers[(int)$s['id']] = $s;
}
$newSellers = [];
$newByCode = [];
$newByName = [];
$newLoose = [];          // 去噪公司名 => [id, ...]
foreach ($new->query("SELECT * FROM sp_seller ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $newSellers[(int)$s['id']] = $s;
    $newByCode[strtolower($s['code'])] = (int)$s['id'];
    $newByName[normName($s['name'])] = (int)$s['id'];
    $lk = looseName((string)$s['name']);
    if ($lk !== '') {
        $newLoose[$lk][] = (int)$s['id'];
    }
}
// 2026-11-06 起商户登录改用 sp_seller.login_account（唯一索引），sp_seller_user 已停用
$newLoginAcc = [];
foreach ($new->query("SELECT id, login_account FROM sp_seller")->fetchAll(PDO::FETCH_ASSOC) as $s) {
    if ((string)$s['login_account'] !== '') {
        $newLoginAcc[strtolower($s['login_account'])] = (int)$s['id'];
    }
}

$needSellerIds = [];
foreach ($todos as $g) {
    $needSellerIds[(int)$g['seller_id']] = true;
}

$sellerMap = [];
$createSellers = [];
foreach (array_keys($needSellerIds) as $sid) {
    if (!isset($oldSellers[$sid])) {
        continue;                       // 旧站本身没有这个商户 → seller_id 落 0
    }
    $os = $oldSellers[$sid];
    $code = (string)$os['code'];
    // 1) 新站同 id 且简码一致
    if (isset($newSellers[$sid]) && strtolower($newSellers[$sid]['code']) === strtolower($code)) {
        $sellerMap[$sid] = $sid;
        continue;
    }
    // 2) 新站同名（公司名完全一致）→ 复用。新站有 10 家是「同 id 同公司、简码不同」，不能重复建
    $nm = normName($os['name']);
    if (isset($newByName[$nm])) {
        $sellerMap[$sid] = $newByName[$nm];
        continue;
    }
    // 2.5) 去噪后同名且唯一 → 复用（如「惠州亨盛电子科技有限公司」vs「亨盛电子科技」）
    $lk = looseName((string)$os['name']);
    if ($lk !== '' && !empty($newLoose[$lk]) && count($newLoose[$lk]) === 1) {
        $sellerMap[$sid] = $newLoose[$lk][0];
        continue;
    }
    // 2.6) 去噪后互为包含且唯一 → 复用（「亨盛」⊂「惠州亨盛」）
    if (mb_strlen($lk) >= 2) {
        $hits = [];
        foreach ($newLoose as $nk => $ids) {
            if (mb_strlen($nk) < 2) {
                continue;
            }
            if (mb_strpos($lk, $nk) !== false || mb_strpos($nk, $lk) !== false) {
                $hits = array_merge($hits, $ids);
            }
        }
        $hits = array_values(array_unique($hits));
        if (count($hits) === 1) {
            $sellerMap[$sid] = $hits[0];
            continue;
        }
    }
    // 3) 新站按简码命中
    if (isset($newByCode[strtolower($code)])) {
        $sellerMap[$sid] = $newByCode[strtolower($code)];
        continue;
    }
    // 4) 都不存在 → 新建。简码冲突规则：优先改动 product_source != 1 的那一方
    $finalCode = $code;
    $rename = null;
    $holder = $newByCode[strtolower($finalCode)] ?? null;              // 简码占用者（卖家）
    if ($holder === null) {
        $holder = $newLoginAcc[strtolower($finalCode)] ?? null;        // 或登录账号占用者
    }
    if ($holder !== null) {
        $ps = (int)($newSellers[$holder]['product_source'] ?? 0);
        if ($ps !== 1) {
            $suffix = 1;
            $to = $code . 'X' . $suffix;
            while (isset($newByCode[strtolower($to)]) || isset($newLoginAcc[strtolower($to)])) {
                $to = $code . 'X' . (++$suffix);
            }
            $rename = ['id' => $holder, 'from' => $newSellers[$holder]['code'], 'to' => $to];
            $newByCode[strtolower($to)] = $holder;
            unset($newByCode[strtolower($finalCode)]);
        } else {
            // 占用者是自营 → 让旧站商户改名
            $suffix = 1;
            $finalCode = $code . 'N' . $suffix;
            while (isset($newByCode[strtolower($finalCode)]) || isset($newLoginAcc[strtolower($finalCode)])) {
                $finalCode = $code . 'N' . (++$suffix);
            }
        }
    }
    $newByCode[strtolower($finalCode)] = -1;   // 占位，避免本批次内部重复
    $createSellers[] = ['old_id' => $sid, 'row' => $os, 'rename_existing' => $rename, 'code' => $finalCode];
}
p("需新建商户: " . count($createSellers));
foreach ($createSellers as $c) {
    $extra = $c['rename_existing']
        ? "  [占用者 #{$c['rename_existing']['id']} 简码 {$c['rename_existing']['from']} → {$c['rename_existing']['to']}]"
        : '';
    p("   + #{$c['old_id']} {$c['row']['code']} {$c['row']['name']}{$extra}");
}

// ---------- 4. 商品行 ----------
$oldGoodsCols = cols($old, 'sp_goods');
$newGoodsCols = cols($new, 'sp_goods');
$GENERATED = ['composite_score', 'search_text', 'search_norm'];
$HANDLED = ['id', 'code', 'listprice', 'logoimg', 'epdf', 'cate_id', 'seller_id', 'brand_id', 'gid',
    'shipping_tpl_id', 'slider_image', 'imglist', 'img3dlist', 'ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg',
    'media', 'aliases', 'skus', 'ensure_ids',
    'create_time', 'update_time'];
$copyKeys = array_values(array_diff(array_intersect($oldGoodsCols, $newGoodsCols), $GENERATED, $HANDLED));

// 内容表
$contentStmt = $old->prepare("SELECT content FROM sp_goods_content WHERE goods_id = ? LIMIT 1");
// 运费模板存在性
$tplExists = $new->prepare("SELECT id FROM sp_shipping_templates WHERE id = ? LIMIT 1");

$failures = [];
$plan = [];
foreach ($todos as $g) {
    $gid = (int)$g['id'];
    $sku = (string)$g['sku'];
    $sub = safeSku($sku);
    if (!empty($g['_sku_exists'])) {
        // copy 模式：同 SKU 已在库，副本的图片单独放 <SKU>_onepiece，绝不覆盖原有目录
        $sub .= '_onepiece';
    }
    $gc = $goodsCates[$gid] ?? ['top' => 0, 'leaf' => 0];

    $row = [];
    foreach ($copyKeys as $k) {
        $row[$k] = $g[$k];
    }
    $row['sku'] = $sku;
    $row['unit'] = 'PCS';
    $row['status'] = 2;
    $row['is_del'] = 2;
    $row['Product_Source'] = 1;
    $row['code'] = getEnFirstChars($sku);
    $row['seller_id'] = $sellerMap[(int)$g['seller_id']] ?? 0;
    $row['brand_id'] = 0;
    $row['gid'] = 0;

    // 分类必须映射成**新站 id**（旧站 470 线材 → 新站 587，旧站 475 → 新站 594）
    $mLeaf = $cateMap[$gc['leaf']] ?? 0;
    $mTop = $cateMap[$gc['top']] ?? 0;
    if ($mTop === 0) {
        $mTop = $mLeaf;
    }
    $row['cate_id'] = $mLeaf;
    $row['cate_pid'] = $mTop;
    $row['cate_ids'] = json_encode(array_values(array_unique(array_filter([$mTop, $mLeaf]))), JSON_UNESCAPED_SLASHES);

    $tplId = (int)($g['shipping_tpl_id'] ?? 0);
    if ($tplId > 0) {
        $tplExists->execute([$tplId]);
        if (!$tplExists->fetchColumn()) {
            $tplId = 0;
        }
    }
    $row['shipping_tpl_id'] = $tplId;

    $row['listprice'] = json_encode(
        dataPrice(['price' => (float)$g['price'], 'highest_price' => (float)$g['highest_price']]),
        JSON_UNESCAPED_UNICODE
    );

    // 文件
    $slider = [];
    $rawSlider = (string)($g['slider_image'] ?? '');
    $arr = json_decode($rawSlider, true);
    if (!is_array($arr)) {
        $arr = $rawSlider === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $rawSlider))));
    }
    foreach ($arr as $i => $u) {
        [$nu, $err] = copyOne($u, 'slider_image', $i, $sub, $OLD_STORAGE, $NEW_STORAGE);
        if ($err) {
            $failures[] = "$sku 轮播图: $err";
            continue;
        }
        if ($nu !== '') {
            $slider[] = $nu;
        }
    }
    $row['slider_image'] = json_encode($slider, JSON_UNESCAPED_SLASHES);

    $i3 = [];
    $raw3 = (string)($g['img3dlist'] ?? '');
    $a3 = json_decode($raw3, true);
    if (is_array($a3)) {
        foreach ($a3 as $i => $u) {
            [$nu, $err] = copyOne($u, 'img3dlist', $i, $sub, $OLD_STORAGE, $NEW_STORAGE);
            if ($err) {
                $failures[] = "$sku 3D图集: $err";
                continue;
            }
            if ($nu !== '') {
                $i3[] = $nu;
            }
        }
    }
    $row['img3dlist'] = json_encode($i3, JSON_UNESCAPED_SLASHES);

    $il = [];
    $rawIl = (string)($g['imglist'] ?? '');
    $aIl = json_decode($rawIl, true);
    if (is_array($aIl)) {
        foreach ($aIl as $i => $u) {
            [$nu, $err] = copyOne($u, 'imglist', $i, $sub, $OLD_STORAGE, $NEW_STORAGE);
            if ($err) {
                $failures[] = "$sku 备注图: $err";
                continue;
            }
            if ($nu !== '') {
                $il[] = $nu;
            }
        }
    }
    $row['imglist'] = json_encode($il, JSON_UNESCAPED_SLASHES);

    foreach (['ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg'] as $f) {
        [$nu, $err] = copyOne((string)($g[$f] ?? ''), $f, 0, $sub, $OLD_STORAGE, $NEW_STORAGE);
        if ($err) {
            $failures[] = "$sku $f: $err";
        }
        $row[$f] = $nu;
    }
    $row['epdf'] = $row['ppdf'];
    if ($slider) {
        $row['logoimg'] = \app\common\service\WatermarkService::cacheUrlFor($slider[0]);
    } elseif (trim((string)($g['logoimg'] ?? '')) !== '') {
        // 旧站有 logoimg 但没轮播图（3 条），把它当主图搬过来
        [$nu, $err] = copyOne((string)$g['logoimg'], 'slider_image', 0, $sub, $OLD_STORAGE, $NEW_STORAGE);
        if ($err) {
            $failures[] = "$sku logoimg: $err";
            $row['logoimg'] = '';
        } else {
            $row['slider_image'] = json_encode([$nu], JSON_UNESCAPED_SLASHES);
            $row['logoimg'] = \app\common\service\WatermarkService::cacheUrlFor($nu);
        }
    } else {
        $row['logoimg'] = '';
    }

    // 内容
    $contentStmt->execute([$gid]);
    $content = $contentStmt->fetchColumn();
    $row['content'] = ($content === false || trim((string)$content) === '') ? null : $content;

    // attrs：包装方式(bzdw) + 品牌(seller 名)
    $attrs = [];
    $bzdw = trim((string)($g['bzdw'] ?? ''));
    if ($bzdw !== '' && $bzdw !== '--' && $bzdw !== '-') {
        $attrs[] = ['name' => '包装/方式', 'value' => $bzdw];
    }
    if ($row['seller_id'] > 0 && isset($newSellers[$row['seller_id']])) {
        $attrs[] = ['name' => '品牌', 'value' => $newSellers[$row['seller_id']]['name']];
    } elseif (isset($oldSellers[(int)$g['seller_id']])) {
        $attrs[] = ['name' => '品牌', 'value' => $oldSellers[(int)$g['seller_id']]['name']];
    }
    $row['attrs'] = $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null;

    $row['create_time'] = $g['create_time'] ?: date('Y-m-d H:i:s');
    $row['update_time'] = date('Y-m-d H:i:s');

    $plan[] = [
        'old_id' => $gid,
        'sku' => $sku,
        'old_seller_id' => (int)$g['seller_id'],
        'old_top' => $gc['top'],
        'old_leaf' => $gc['leaf'],
        'row' => $row,
    ];
}

p("待插入商品行: " . count($plan));
p("文件问题: " . count($failures));
foreach (array_slice($failures, 0, 10) as $f) {
    p("   ! $f");
}

// ---------- 4.5 已存在商品的字段更新计划（--dup=update 才生效） ----------
// 白名单：包装数量/包装单位/单价/最高价/交期/起订量。不动上下架、库存、销量、分类、图片。
const UPDATE_FIELDS = ['bzs', 'bzdw', 'price', 'highest_price', 'original_price', 'moq'];
const NUMERIC_FIELDS = ['price', 'highest_price'];

$updates = [];
$updateFieldStat = [];
foreach ($existing as $item) {
    $o = $item['old'];
    $n = $item['new'];
    $set = [];
    foreach (UPDATE_FIELDS as $f) {
        $ov = $o[$f] ?? '';
        $nv = $n[$f] ?? '';
        $same = in_array($f, NUMERIC_FIELDS, true)
            ? (abs((float)$ov - (float)$nv) < 0.0000001)
            : (trim((string)$ov) === trim((string)$nv));
        if ($same) {
            continue;
        }
        $set[$f] = $ov;
        $updateFieldStat[$f] = ($updateFieldStat[$f] ?? 0) + 1;
    }
    if ($set) {
        $updates[] = ['id' => (int)$n['id'], 'sku' => $o['sku'], 'set' => $set, 'new_row' => $n];
    }
}
p("已存在商品需更新: " . count($updates));
if ($updateFieldStat) {
    $parts = [];
    foreach ($updateFieldStat as $f => $c) {
        $parts[] = "{$f}={$c}";
    }
    p("   字段分布: " . implode(' / ', $parts));
}
foreach (array_slice($updates, 0, 10) as $u) {
    $kv = [];
    foreach ($u['set'] as $k => $v) {
        $kv[] = "{$k}: {$u['new_row'][$k]} → {$v}";
    }
    p("   ~ {$u['sku']}  " . implode('; ', $kv));
}

if ($mode === 'dry') {
    p();
    p("=== DRY 结束，未写库、未复制文件 ===");
    if ($plan) {
        $s = $plan[0];
        p("样例: 旧#{$s['old_id']} {$s['sku']} → cate {$s['row']['cate_pid']}/{$s['row']['cate_id']} "
            . "seller {$s['row']['seller_id']} price {$s['row']['price']} "
            . "listprice " . substr((string)$s['row']['listprice'], 0, 60));
    }
    exit(0);
}

// ---------- 5. RUN ----------
p();
p("=== RUN 开始 ===");

// 5.1 分类
$createdCate = 0;
$idPath = [];   // new_id => [根, ..., 自己]
foreach ($createCates as $c) {
    $newId = insertRow($new, 'sp_goods_cate', $c['row']);
    $pid = (int)$c['row']['pid'];
    $parentIds = $pid > 0 ? ($idPath[$pid] ?? [$pid]) : [];
    $idPath[$newId] = array_merge($parentIds, [$newId]);
    $new->prepare("UPDATE sp_goods_cate SET path = ? WHERE id = ?")
        ->execute([',' . implode(',', $idPath[$newId]) . ',', $newId]);
    $cateMap[$c['old_id']] = $newId;
    rb("DELETE FROM sp_goods_cate WHERE id = {$newId};");
    $createdCate++;
    p("   分类 +{$newId} {$c['path']}");
}

// 5.2 商户
$createdSeller = 0;
$newSellerCols = cols($new, 'sp_seller');
foreach ($createSellers as $c) {
    if (!empty($c['rename_existing'])) {
        $r = $c['rename_existing'];
        $oldCode = $newSellers[$r['id']]['code'];
        $oldLogin = $newSellers[$r['id']]['login_account'];
        // 2026-11-06 起「简码即登录账号」，改简码必须同步改 login_account（密码不动）
        $new->prepare("UPDATE sp_seller SET code = ?, login_account = ? WHERE id = ?")
            ->execute([$r['to'], $r['to'], $r['id']]);
        rb("UPDATE sp_seller SET code = " . $new->quote($oldCode)
            . ", login_account = " . $new->quote($oldLogin) . " WHERE id = {$r['id']};");
        p("   简码改名 #{$r['id']} {$r['from']} → {$r['to']}");
    }
    $src = $c['row'];
    $row = [];
    foreach (array_intersect(array_keys($src), $newSellerCols) as $k) {
        if ($k === 'id') continue;
        $row[$k] = $src[$k];
    }
    // NOT NULL 无默认值兜底
    foreach (['web', 'tel', 'fax', 'code', 'brand_id', 'qq', 'email', 'cdate', 'ys', 'shop_pic', 'cate_id_name', 'brand_id_name'] as $k) {
        if (!isset($row[$k]) || $row[$k] === null) $row[$k] = '';
    }
    $row['Product_quantity'] = 0;
    $row['product_source'] = 1;
    $row['update_time'] = date('Y-m-d H:i:s');
    if (empty($row['create_time'])) $row['create_time'] = date('Y-m-d H:i:s');
    // 简码以最终值为准；登录账号=简码，初始密码=简码+'123'（2026-11-06 起的统一规则）
    $row['code'] = $c['code'] ?? $row['code'];
    $row['login_account'] = $row['code'];
    $row['password'] = makePassword($row['login_account'] . '123');
    $row['salt'] = '';

    $newId = insertRow($new, 'sp_seller', $row);
    rb("DELETE FROM sp_seller WHERE id = {$newId};");
    $sellerMap[$c['old_id']] = $newId;
    $createdSeller++;
    p("   商户 +{$newId} {$row['code']} {$row['name']}  （账号 {$row['login_account']}，初始密码 {$row['login_account']}123）");
}
// 说明：sp_seller_user 自 2026-11-06 起停用（仅存档不再读写），本批不再创建账号行。

// 5.3 商品
$createdGoods = 0;
$newIds = [];
$new->beginTransaction();
try {
    foreach ($plan as $item) {
        // 重新解析 seller_id / 分类（新建的商户与分类在上一步才拿到新 id）
        $row = $item['row'];
        $row['seller_id'] = $sellerMap[$item['old_seller_id']] ?? 0;
        $leaf = $cateMap[$item['old_leaf']] ?? 0;
        $top = $cateMap[$item['old_top']] ?? 0;
        if ($top === 0) {
            $top = $leaf;
        }
        $row['cate_id'] = $leaf;
        $row['cate_pid'] = $top;
        $row['cate_ids'] = json_encode(array_values(array_unique(array_filter([$top, $leaf]))), JSON_UNESCAPED_SLASHES);
        $newId = insertRow($new, 'sp_goods', $row);
        rb("DELETE FROM sp_goods WHERE id = {$newId};");
        $newIds[] = $newId;
        $createdGoods++;
        if ($createdGoods % BATCH === 0) {
            $new->commit();
            $new->beginTransaction();
            p("   ... 已插入 {$createdGoods}");
        }
    }
    $new->commit();
} catch (\Throwable $e) {
    $new->rollBack();
    fwrite(STDERR, "商品插入失败: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

// 提交后补「包装/方式」筛选勾选（放在事务外，避免读不到未提交行）
foreach ($newIds as $nid) {
    syncGoodsPackRule($nid);
}

// 5.3b 已存在商品的字段更新（--dup=update）；改 bzdw 时同步 attrs 与「包装/方式」勾选
$updatedRows = 0;
foreach ($updates as $u) {
    $set = $u['set'];
    $rbSet = [];
    foreach ($set as $k => $v) {
        $rbSet[$k] = $u['new_row'][$k] ?? null;
    }
    if (isset($set['price']) || isset($set['highest_price'])) {
        $price = isset($set['price']) ? (float)$set['price'] : (float)$u['new_row']['price'];
        $high = isset($set['highest_price']) ? (float)$set['highest_price'] : (float)$u['new_row']['highest_price'];
        $set['listprice'] = json_encode(dataPrice(['price' => $price, 'highest_price' => $high]), JSON_UNESCAPED_UNICODE);
        $rbSet['listprice'] = $u['new_row']['listprice'] ?? null;
    }
    $cols = [];
    $vals = [];
    foreach ($set as $k => $v) {
        $cols[] = "`{$k}` = ?";
        $vals[] = $v;
    }
    $cols[] = "`update_time` = ?";
    $vals[] = date('Y-m-d H:i:s');
    $vals[] = $u['id'];

    // 先写回滚（恢复新站原值），再改库
    $rbCols = [];
    foreach ($rbSet as $k => $v) {
        $rbCols[] = "`{$k}` = " . ($v === null ? 'NULL' : $new->quote((string)$v));
    }
    rb("UPDATE sp_goods SET " . implode(', ', $rbCols) . " WHERE id = {$u['id']};");

    $new->prepare("UPDATE sp_goods SET " . implode(', ', $cols) . " WHERE id = ?")->execute($vals);
    $updatedRows++;

    if (isset($set['bzdw'])) {
        // attrs 是「规格派生投影」，bzdw 变了要重算；同时镜像到 sp_goods_rule_selected 供筛选
        $attrMap = goodsAttrRows([$u['id']], [], true, true);
        $attrsJson = json_encode($attrMap[$u['id']] ?? [], JSON_UNESCAPED_UNICODE);
        rb("UPDATE sp_goods SET attrs = " . $new->quote((string)($u['new_row']['attrs'] ?? '')) . " WHERE id = {$u['id']};");
        $new->prepare("UPDATE sp_goods SET attrs = ? WHERE id = ?")->execute([$attrsJson, $u['id']]);
        syncGoodsPackRule($u['id']);
    }
}

// 5.4 补漏：已存在的商品若没图、而旧站有 logoimg，补主图（幂等，已有图跳过）
$fixedLogo = 0;
$findNew = $new->prepare("SELECT id, logoimg FROM sp_goods WHERE sku = ? LIMIT 1");
$cntSku  = $new->prepare("SELECT COUNT(*) FROM sp_goods WHERE sku = ?");
$updLogo = $new->prepare("UPDATE sp_goods SET slider_image = ?, logoimg = ?, update_time = ? WHERE id = ?");
foreach ($all as $g) {
    if (trim((string)($g['logoimg'] ?? '')) === '') continue;
    if (trim((string)($g['slider_image'] ?? '')) !== '') continue;
    $cntSku->execute([(string)$g['sku']]);
    if ((int)$cntSku->fetchColumn() > 1) {
        continue;   // 同 SKU 多行（copy 模式）无法确定补哪一行，跳过避免误改
    }
    $findNew->execute([(string)$g['sku']]);
    $r = $findNew->fetch(PDO::FETCH_ASSOC);
    if (!$r || trim((string)$r['logoimg']) !== '') continue;
    [$nu, $err] = copyOne((string)$g['logoimg'], 'slider_image', 0, safeSku((string)$g['sku']), $OLD_STORAGE, $NEW_STORAGE);
    if ($err || $nu === '') {
        p("   ! 补图失败 {$g['sku']}: {$err}");
        continue;
    }
    $updLogo->execute([
        json_encode([$nu], JSON_UNESCAPED_SLASHES),
        \app\common\service\WatermarkService::cacheUrlFor($nu),
        date('Y-m-d H:i:s'),
        (int)$r['id'],
    ]);
    rb("UPDATE sp_goods SET slider_image='[]', logoimg='' WHERE id=" . (int)$r['id'] . ";");
    $fixedLogo++;
}

// 5.5 修正分类：把已插入商品的 cate_* 校正为新站 id（幂等，一致则跳过）
$fixedCate = 0;
$findNewC = $new->prepare("SELECT id, cate_id, cate_pid, cate_ids FROM sp_goods WHERE sku = ? LIMIT 1");
$updCate = $new->prepare("UPDATE sp_goods SET cate_id = ?, cate_pid = ?, cate_ids = ?, update_time = ? WHERE id = ?");
foreach ($all as $g) {
    $gc = $goodsCates[(int)$g['id']] ?? null;
    if (!$gc || !$gc['leaf']) {
        continue;
    }
    $leaf = $cateMap[$gc['leaf']] ?? 0;
    if ($leaf === 0) {
        continue;
    }
    $top = $cateMap[$gc['top']] ?? $leaf;
    if ($top === 0) {
        $top = $leaf;
    }
    $cids = json_encode(array_values(array_unique(array_filter([$top, $leaf]))), JSON_UNESCAPED_SLASHES);
    // 同 SKU 多行时无法确定改哪一条（copy 模式会并存），跳过避免误改已存在的行
    $cntSku->execute([(string)$g['sku']]);
    if ((int)$cntSku->fetchColumn() > 1) {
        continue;
    }
    $findNewC->execute([(string)$g['sku']]);
    $r = $findNewC->fetch(PDO::FETCH_ASSOC);
    if (!$r) {
        continue;
    }
    // cate_ids 是 JSON 列，MySQL 读回会规范化成带空格的 [587, 594]，
    // 不能和 json_encode 的 [587,594] 做字符串比较——必须解码成数组比语义
    $storedCids = json_decode((string)$r['cate_ids'], true);
    $wantCids = array_values(array_unique(array_filter([$top, $leaf])));
    if ((int)$r['cate_id'] === $leaf && (int)$r['cate_pid'] === $top && $storedCids === $wantCids) {
        continue;
    }
    rb("UPDATE sp_goods SET cate_id={$r['cate_id']}, cate_pid={$r['cate_pid']}, cate_ids="
        . $new->quote($r['cate_ids']) . " WHERE id={$r['id']};");
    $updCate->execute([$leaf, $top, $cids, date('Y-m-d H:i:s'), (int)$r['id']]);
    $fixedCate++;
}

p();
p("=== RUN 完成 ===");
p("新建分类 {$createdCate} / 新建商户 {$createdSeller} / 插入商品 {$createdGoods} / 更新商品 {$updatedRows} / 补主图 {$fixedLogo} / 修正分类 {$fixedCate}");
p("回滚脚本: {$RB}");
p("新增文件清单: {$FILES_LOG}");

// 属主修正（root 跑会留下 root 文件）
@exec('chown -R www:www ' . escapeshellarg($NEW_STORAGE . 'product') . ' 2>/dev/null');

if (function_exists('bumpCateCache')) {
    bumpCateCache();
    p("已 bumpCateCache()");
}
