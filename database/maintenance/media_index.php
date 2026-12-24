<?php
/**
 * media_index.php — 商品媒体 ETL
 *
 * 数据来源两路：
 *   A. sp_goods 上的历史字段（slider_image / imglist / img3dlist / logoimg /
 *      img2d / img3d / sgsimg / comimg / epdf / ppdf）
 *   B. public/storage/product/<型号目录> 下的实体文件（取代实时扫目录）
 *
 * 产出：sp_goods.media   （JSON 数组，详情页零磁盘 IO）
 *       sp_goods.aliases （JSON 字符串数组，取代 rsku LIKE '%|x|%'）
 *
 * 用法：
 *   php -d memory_limit=1024M media_index.php            # 全量重建
 *   php -d memory_limit=1024M media_index.php --dry      # 只统计
 *   php -d memory_limit=1024M media_index.php --goods=123 # 只重建单个商品
 *
 * 也可被应用代码 require_once 后调用 media_index_build($public, false, $goodsId)。
 */

function mi_extType(string $ext): string {
    $ext = strtolower($ext);
    if (in_array($ext, ['jpg','jpeg','png','gif','bmp','webp','svg','tif','tiff'], true)) return 'image';
    if ($ext === 'pdf') return 'pdf';
    if (in_array($ext, ['dwg','dxf','stp','step','igs','iges','sat','prt','sldprt','x_t','stl'], true)) return 'cad';
    if (in_array($ext, ['doc','docx','xls','xlsx','ppt','pptx','csv'], true)) return 'doc';
    if (in_array($ext, ['zip','rar','7z','tar','gz'], true)) return 'archive';
    return 'other';
}
function mi_normPath(string $p): string {
    $p = str_replace('\\', '/', $p);
    return preg_replace('#/+#', '/', trim($p));
}
function mi_normKey(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    return preg_replace('/[\s\-_\/]+/u', '', $s);
}
/** 拆分历史字段：JSON 数组 / 竖线分隔 / 单个路径 */
function mi_splitField(?string $raw): array {
    $raw = trim((string)$raw);
    if ($raw === '' || $raw === '[]' || $raw === 'null') return [];
    $j = json_decode($raw, true);
    if (is_array($j)) {
        return array_values(array_filter(array_map(fn($v) => is_string($v) ? trim($v) : '', $j)));
    }
    if (strpos($raw, '|') !== false) {
        return array_values(array_filter(array_map('trim', explode('|', str_replace(["\r", "\n"], '|', $raw)))));
    }
    return [$raw];
}
function mi_matchGoods(string $dir, array $byExact, array $byNorm, array $normKeys): array {
    if (isset($byExact[$dir])) return array_unique($byExact[$dir]);
    $n = mi_normKey($dir);
    if ($n === '') return [];
    if (isset($byNorm[$n])) return array_unique($byNorm[$n]);
    $best = ''; $hits = [];
    foreach ($normKeys as $k) {
        if ($k === '') continue;
        if (strpos($k, $n) !== false || strpos($n, $k) !== false) {
            if (strlen($k) > strlen($best)) { $best = $k; $hits = $byNorm[$k]; }
        }
    }
    return array_unique($hits);
}

/**
 * 重建媒体索引
 * @param string   $public       站点 public 目录绝对路径
 * @param bool     $dry          仅统计不写库
 * @param int|null $onlyGoodsId  仅重建该商品（null=全量）
 * @param PDO|null $pdo          外部连接（可选）
 * @return array  统计信息
 */
function media_index_build(string $public, bool $dry = false, ?int $onlyGoodsId = null, ?PDO $pdo = null): array
{
    $storageDir = $public . '/storage/product';

    if ($pdo === null) {
        $pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=nshop_tp8_v2;charset=utf8mb4', 'root', 'huayu2024', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    $FIELD_TYPE_HINT = [
        'slider_image' => 'image', 'imglist' => 'image', 'img3dlist' => 'cad',
        'logoimg' => 'image', 'img2d' => 'cad', 'img3d' => 'cad',
        'sgsimg' => 'pdf', 'comimg' => 'pdf', 'epdf' => 'pdf', 'ppdf' => 'pdf',
    ];

    $sql = "SELECT id, seller_id, name, sku, osku, rsku, glm,
        slider_image, imglist, img3dlist, logoimg, img2d, img3d, sgsimg, comimg, epdf, ppdf
        FROM sp_goods";
    if ($onlyGoodsId !== null) {
        $st = $pdo->prepare($sql . ' WHERE id = ?');
        $st->execute([$onlyGoodsId]);
        $goods = $st->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $goods = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    $media = [];
    $alias = [];
    $stat = ['db_ok' => 0, 'db_dead' => 0, 'dir_ok' => 0, 'dir_skip' => 0];

    // ---------- A. 历史字段 ----------
    foreach ($goods as $g) {
        $gid = (int)$g['id'];
        foreach ($FIELD_TYPE_HINT as $f => $hint) {
            $vals = mi_splitField($g[$f]);
            $sort = 0;
            foreach ($vals as $v) {
                $rel = ltrim(mi_normPath($v), '/');
                if ($rel === '') continue;
                $abs = $public . '/' . $rel;
                $exists = is_file($abs);
                if (!$exists) { $stat['db_dead']++; continue; }
                $size = (int)@filesize($abs);
                if ($size <= 0) { $stat['db_dead']++; continue; }
                $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                $media[] = [$gid, (int)$g['seller_id'], mi_extType($ext) ?: $hint, 'db', $f,
                    basename($rel), $rel, '/' . $rel, $ext, $size,
                    ($f === 'slider_image' && $sort === 0) ? 1 : 0, $sort];
                $stat['db_ok']++;
                $sort++;
            }
        }
        foreach (['rsku' => 'rsku', 'osku' => 'osku'] as $col => $type) {
            $i = 0;
            foreach (mi_splitField($g[$col]) as $a) {
                $a = trim($a);
                if ($a === '') continue;
                $alias[] = [$gid, mb_substr($a, 0, 191), $type, $i++];
            }
        }
        if (trim((string)$g['glm']) !== '') {
            $alias[] = [$gid, mb_substr(trim($g['glm']), 0, 191), 'glm', 0];
        }
    }

    // ---------- B. storage/public 目录 ----------
    $dirs = [];
    if (is_dir($storageDir)) {
        foreach (scandir($storageDir) as $d) {
            if ($d === '.' || $d === '..') continue;
            if (is_dir($storageDir . '/' . $d)) $dirs[] = $d;
        }
    }

    $byExact = [];
    $byNorm = [];
    foreach ($goods as $g) {
        foreach ([$g['name'], $g['sku'], $g['glm']] as $k) {
            $k = trim((string)$k);
            if ($k === '') continue;
            $byExact[$k][] = (int)$g['id'];
            $byNorm[mi_normKey($k)][] = (int)$g['id'];
        }
    }
    $normKeys = array_keys($byNorm);

    $sellerOf = [];
    foreach ($goods as $g) { $sellerOf[(int)$g['id']] = (int)$g['seller_id']; }

    $dirMatch = 0; $dirUnmatched = 0;
    foreach ($dirs as $d) {
        $ids = mi_matchGoods($d, $byExact, $byNorm, $normKeys);
        if (!$ids) { $dirUnmatched++; continue; }
        if ($onlyGoodsId !== null && !in_array($onlyGoodsId, $ids, true)) continue;
        $dirMatch++;
        $gid = in_array($onlyGoodsId, $ids, true) ? $onlyGoodsId : $ids[0];
        $sellerId = $sellerOf[$gid] ?? 0;
        $files = [];
        foreach (scandir($storageDir . '/' . $d) as $f) {
            if ($f === '.' || $f === '..') continue;
            $abs = $storageDir . '/' . $d . '/' . $f;
            if (!is_file($abs)) continue;
            if (preg_match('/副本|调整/u', $f)) { $stat['dir_skip']++; continue; }
            $size = (int)@filesize($abs);
            if ($size <= 0) { $stat['dir_skip']++; continue; }
            $files[] = [$f, $abs, $size];
        }
        usort($files, function ($a, $b) {
            $pri = function ($n) {
                $l = mb_strtolower($n, 'UTF-8');
                if (mb_strpos($l, '产品图') !== false) return 0;
                if (mb_strpos($l, '工程图') !== false) return 1;
                if (mb_strpos($l, '承认书') !== false) return 2;
                if (mb_strpos($l, 'sgs') !== false) return 3;
                return 4;
            };
            $p = $pri($a[0]) <=> $pri($b[0]);
            return $p !== 0 ? $p : strcmp($a[0], $b[0]);
        });
        $sort = 0; $mainSet = false;
        foreach ($files as $f) {
            $ext = strtolower(pathinfo($f[0], PATHINFO_EXTENSION));
            $type = mi_extType($ext);
            $rel = 'storage/product/' . $d . '/' . $f[0];
            $isMain = (!$mainSet && $type === 'image') ? 1 : 0;
            if ($isMain) $mainSet = true;
            $media[] = [$gid, $sellerId, $type, 'dir', '', $f[0], $rel, '/' . $rel, $ext, $f[2], $isMain, $sort++];
            $stat['dir_ok']++;
        }
    }

    $stat['dir_matched'] = $dirMatch;
    $stat['dir_unmatched'] = $dirUnmatched;
    $stat['total_media_rows'] = count($media);
    $stat['goods_total'] = count($goods);

    if ($dry) { return $stat; }

    $mediaMap = [];
    foreach ($media as $r) {
        $mediaMap[(int) $r[0]][] = [
            'type' => (string) $r[2],
            'name' => (string) $r[5],
            'path' => (string) $r[6],
            'main' => (int) $r[10],
            'sort' => (int) $r[11],
        ];
    }
    $aliasMap = [];
    foreach ($alias as $r) {
        $gid = (int) $r[0];
        $a   = (string) $r[1];
        if ($a === '') continue;
        if (isset($aliasMap[$gid]) && in_array($a, $aliasMap[$gid], true)) continue;
        $aliasMap[$gid][] = $a;
    }

    $pdo->beginTransaction();
    $st = $pdo->prepare('UPDATE sp_goods SET media = ? WHERE id = ?');
    foreach ($mediaMap as $gid => $list) {
        $st->execute([json_encode($list, JSON_UNESCAPED_UNICODE), $gid]);
    }
    $st2 = $pdo->prepare('UPDATE sp_goods SET aliases = ? WHERE id = ?');
    foreach ($aliasMap as $gid => $list) {
        $st2->execute([json_encode($list, JSON_UNESCAPED_UNICODE), $gid]);
    }
    // 单商品重建且无任何媒体时，清空以便前台走目录兜底
    if ($onlyGoodsId !== null && !isset($mediaMap[$onlyGoodsId])) {
        $pdo->prepare('UPDATE sp_goods SET media = NULL WHERE id = ?')->execute([$onlyGoodsId]);
    }
    $pdo->commit();

    $stat['media_goods'] = count($mediaMap);
    $stat['alias_goods'] = count($aliasMap);
    $stat['aliases'] = count($alias);
    return $stat;
}

// ---------- CLI 入口 ----------
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $public = '/www/wwwroot/connector_shopping/public';
    $dry = in_array('--dry', $argv, true);
    $onlyGoodsId = null;
    foreach ($argv as $a) {
        if (preg_match('/^--goods=(\d+)$/', $a, $m)) $onlyGoodsId = (int)$m[1];
    }
    $stat = media_index_build($public, $dry, $onlyGoodsId);
    echo json_encode($stat, JSON_UNESCAPED_UNICODE) . "\n";
    if ($dry) echo "--dry, 未写入\n";
}
