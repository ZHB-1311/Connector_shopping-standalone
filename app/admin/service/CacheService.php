<?php

namespace app\admin\service;

/**
 * 后台「缓存设置」服务：只暴露白名单缓存项，负责盘点体积、按项清理。
 * 安全原则：清理路径全部来自本类定义，绝不接受前端传入路径。
 */
class CacheService
{
    /**
     * cacheDefs：可勾选清理的缓存清单。新增缓存项只改这里。
     * mode: dir=递归删目录内容 | old_files=只删超时旧文件 | opcache=重置PHP代码缓存 | version=提升分类版本号
     * level: safe / caution / danger
     */
    private static function cacheDefs(): array
    {
        return [
            'runtime_cache' => [
                'name'   => '接口数据缓存（ThinkPHP 文件缓存）',
                'desc'   => '首页、分类面板、商品列表、搜索、品牌、店铺、商户页等接口结果的缓存文件',
                'impact' => '清空后下次访问自动重建，首次访问相关页面会慢数秒；短信验证码缓存会失效（用户需重新获取），后台权限节点会自动重建。',
                'path'   => 'runtime/cache',
                'mode'   => 'dir',
                'level'  => 'safe',
            ],
            'cate_version' => [
                'name'   => '分类/首页缓存版本号',
                'desc'   => '只提升版本号让旧缓存立即失效，不删除文件',
                'impact' => '后台改完分类、商品、隐藏分类后让前台立即用新数据；不会影响业务。',
                'mode'   => 'version',
                'level'  => 'safe',
            ],
            'template_cache' => [
                'name'   => 'PC 模板编译缓存',
                'desc'   => '旧 PC 模板（app/index/view/default）编译后的临时 PHP 文件',
                'impact' => '清空后模板会自动重新编译；改过模板但前台仍显示旧页面时清理它。',
                'path'   => 'runtime/index/temp',
                'mode'   => 'dir',
                'level'  => 'safe',
            ],
            'watermark_cache' => [
                'name'   => '水印图片/PDF 缓存',
                'desc'   => '普通用户看到的商品图与 PDF 水印副本（约 81G、23 万+ 文件）',
                'impact' => '清空后按需重新生成，首次访问会慢；勾选「同时更换图片地址」后全站图片/PDF 地址会变化，用户浏览器不会再用旧图（会重新下载，流量增加）。',
                'path'   => 'public/storage/watermark_image_cache',
                'mode'   => 'dir',
                'level'  => 'caution',
                // 支持按分类只清理该分类商品下的缓存
                'cate'   => true,
            ],
            'thumb_cache' => [
                'name'   => '商品列表缩略图缓存',
                'desc'   => '列表卡片使用的 220/400 宽 WebP 缩略图（约 2.1G）',
                'impact' => '清空后按需重新生成，首次列表加载会慢一些；缩略图地址带内容哈希，重建后会自动换新地址。',
                'path'   => 'public/storage/thumb',
                'mode'   => 'dir',
                'level'  => 'safe',
                // 支持按分类只清理该分类商品下的缓存
                'cate'   => true,
            ],
            'img_cache' => [
                'name'   => '期刊/店铺缩略图（img_cache）',
                'desc'   => '期刊封面、店铺 logo 等 220/50 宽 WebP（约 37M）',
                'impact' => '高风险：这些地址是静态直出，删除后不会自动重建，期刊/店铺页会 404；必须重跑 database/etl/old_to_new/gen_journal_thumbs.php 等生成脚本。',
                'path'   => 'public/img_cache',
                'mode'   => 'dir',
                'level'  => 'danger',
            ],
            'storage_temp' => [
                'name'   => '上传临时文件',
                'desc'   => 'public/storage/temp 下的上传中间文件（约 89M）',
                'impact' => '只删除 24 小时前的文件，正在上传的文件不受影响。',
                'path'   => 'public/storage/temp',
                'mode'   => 'old_files',
                'older'  => 86400,
                'level'  => 'safe',
            ],
            'gs_tmp' => [
                'name'   => 'PDF 转码临时文件',
                'desc'   => '水印 PDF 批量脚本在 runtime/gs_tmp 留下的 Ghostscript 中间文件（约 1.5G）',
                'impact' => '只删除 30 分钟前的文件，正在转码的任务不受影响。',
                'path'   => 'runtime/gs_tmp',
                'mode'   => 'old_files',
                'older'  => 1800,
                'level'  => 'safe',
            ],
            'runtime_log' => [
                'name'   => '系统运行日志',
                'desc'   => 'runtime/log 与各应用目录下的 log（约 20M）',
                'impact' => '不影响业务，但会丢失排查线索；只建议日志过大时清理。',
                'paths'  => ['runtime/log', 'runtime/admin/log', 'runtime/api/log', 'runtime/index/log', 'runtime/merchant/log'],
                'mode'   => 'dir',
                'level'  => 'caution',
            ],
            'session_cache' => [
                'name'   => '用户会话缓存',
                'desc'   => 'runtime 下各应用的 session 文件',
                'impact' => '会让旧前台用户退出登录；后台与商户端使用 JWT，不受影响。',
                'paths'  => ['runtime/admin/session', 'runtime/api/session', 'runtime/index/session', 'runtime/merchant/session'],
                'mode'   => 'dir',
                'level'  => 'caution',
            ],
            'crawler_import' => [
                'name'   => '采集导入中间文件',
                'desc'   => '商品采集/批量导入的断点与中间文件（约 82M）',
                'impact' => '高风险：导入任务未完成时清理会丢失进度；确认没有导入任务在跑再使用。',
                'path'   => 'runtime/crawler_import',
                'mode'   => 'dir',
                'level'  => 'danger',
            ],
            'opcache' => [
                'name'   => 'PHP 代码缓存（opcache）',
                'desc'   => 'PHP 8.2 的 opcache 共享内存',
                'impact' => '改过 PHP 代码但页面仍是旧逻辑时使用；重置后下一次请求重新编译，瞬时变慢。',
                'mode'   => 'opcache',
                'level'  => 'safe',
            ],
        ];
    }

    /**
     * infoDefs：只展示、不可勾选的说明项，避免运营误以为这些也能从服务器清掉。
     */
    private static function infoDefs(): array
    {
        return [
            'nuxt_cache' => [
                'name'   => '前台 Nuxt（SSR）服务端缓存',
                'desc'   => 'Nuxt 前台没有服务端数据缓存，页面响应已统一 no-store，无需清理',
                'impact' => '改前台代码后需要重启服务器上的 web 服务（运维操作，不在本页范围）',
                'level'  => 'info',
            ],
            'browser_cache' => [
                'name'   => '用户浏览器缓存',
                'desc'   => '用户电脑/手机上缓存的页面与图片，服务器无法直接删除',
                'impact' => '清理水印缓存时会自动更换图片地址，用户下次打开页面即拿到新图；只有已经打开且没刷新的页面需要刷新一次。',
                'level'  => 'info',
            ],
            'admin_menu_cache' => [
                'name'   => '后台菜单/权限缓存',
                'desc'   => '登录时下发并存放在浏览器 localStorage，新增后台菜单后需重新登录才可见',
                'impact' => '无需清理；重新登录即可刷新',
                'level'  => 'info',
            ],
        ];
    }

    /**
     * inventory：返回缓存清单 + 体积/文件数。
     * $fresh=true 时跳过体积缓存，强制重新扫描（运营点「刷新状态」时用）。
     */
    public static function inventory(bool $fresh = false): array
    {
        // 体积缓存 10 分钟，避免每次打开页面都扫 81G 水印目录
        $sizes = $fresh ? [] : cache('admin_cache_sizes_v1');
        if (!is_array($sizes)) {
            $sizes = [];
        }
        $out = [];
        foreach (self::cacheDefs() as $key => $def) {
            $stat = $sizes[$key] ?? null;
            if ($stat === null) {
                $stat = self::measure($def);
                $sizes[$key] = $stat;
            }
            $out[] = self::toItem($key, $def, $stat);
        }
        foreach (self::infoDefs() as $key => $def) {
            $out[] = self::toItem($key, $def, null);
        }
        cache('admin_cache_sizes_v1', $sizes, 600);
        return $out;
    }

    /**
     * clear：按 key 清理，返回逐项结果；不在白名单里的 key 直接忽略。
     * $bumpWmVer=true 时，清空水印缓存后提升图片 URL 版本号，使用户浏览器立即换新图。
     */
    public static function clear(array $keys, bool $bumpWmVer = true): array
    {
        $defs = self::cacheDefs();
        $results = [];
        $touchedData = false;
        foreach ($keys as $key) {
            if (!isset($defs[$key])) {
                continue;
            }
            $def = $defs[$key];
            $t0 = microtime(true);
            $item = ['key' => $key, 'name' => $def['name'], 'ok' => true, 'msg' => ''];
            try {
                $mode = $def['mode'] ?? 'dir';
                if ($mode === 'opcache') {
                    $ok = function_exists('opcache_reset') && @opcache_reset();
                    $item['ok'] = (bool) $ok;
                    $item['msg'] = $ok ? 'PHP 代码缓存已重置' : 'opcache 未启用或重置失败';
                } elseif ($mode === 'version') {
                    bumpCateCache();
                    $item['msg'] = '分类缓存版本号已提升';
                } elseif ($mode === 'old_files') {
                    $deleted = 0;
                    $limit = time() - (int) ($def['older'] ?? 1800);
                    foreach (self::defPaths($def) as $rel) {
                        self::deleteOldFiles(self::absPath($rel), $limit, $deleted);
                    }
                    $item['msg'] = "已删除 {$deleted} 个超时旧文件";
                } else {
                    $deleted = 0;
                    foreach (self::defPaths($def) as $rel) {
                        self::clearDir(self::absPath($rel), $deleted);
                    }
                    // 水印缓存清理后同步换 URL，否则浏览器 30 天强缓存会继续显示旧图
                    if ($key === 'watermark_cache' && $bumpWmVer) {
                        // 写入 runtime/wm_cache_ver，全站图片/PDF/缩略图地址随之变化
                        $newVer = \app\common\service\WatermarkService::bumpCacheVersion();
                        $item['msg'] = "已删除 {$deleted} 个文件；图片版本号已更新为 {$newVer}，用户端会重新拉取";
                    } else {
                        $item['msg'] = "已删除 {$deleted} 个文件";
                    }
                    $touchedData = true;
                }
            } catch (\Throwable $e) {
                $item['ok'] = false;
                $item['msg'] = '清理失败：' . $e->getMessage();
            }
            $item['seconds'] = round(microtime(true) - $t0, 2);
            $results[] = $item;
        }
        // 体积统计缓存失效，下次打开页面重新计算
        cache('admin_cache_sizes_v1', null);
        // 数据类缓存清完后提升版本号，确保分类/首页/商品列表立即用新数据（自动更新）
        if ($touchedData) {
            bumpCateCache();
        }
        clearstatcache(true);
        return $results;
    }

    /** toItem：把定义 + 体积统计组装成前端表格需要的 DTO */
    private static function toItem(string $key, array $def, ?array $stat): array
    {
        $item = [
            'key'        => $key,
            'name'       => $def['name'],
            'desc'       => $def['desc'],
            'impact'     => $def['impact'],
            'level'      => $def['level'] ?? 'info',
            'mode'       => $def['mode'] ?? 'info',
            'selectable' => ($def['mode'] ?? 'info') !== 'info',
            // 是否支持「按分类清理」（水印缓存、缩略图缓存）
            'cate'       => !empty($def['cate']),
            'size'       => $stat['size'] ?? 0,
            'files'      => $stat['files'] ?? 0,
            'extra'      => '',
        ];
        if ($item['mode'] === 'opcache') {
            $st = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
            $item['extra'] = (is_array($st) && !empty($st['opcache_enabled'])) ? '已启用' : '未启用';
        }
        return $item;
    }

    /** measure：统计缓存目录总体积与文件数；opcache/version/info 没有磁盘文件 */
    private static function measure(array $def): array
    {
        $mode = $def['mode'] ?? 'info';
        if (in_array($mode, ['opcache', 'version', 'info'], true)) {
            return ['size' => 0, 'files' => 0];
        }
        $size = 0;
        $files = 0;
        foreach (self::defPaths($def) as $rel) {
            $abs = self::absPath($rel);
            if (!is_dir($abs)) {
                continue;
            }
            try {
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($abs, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($it as $f) {
                    if ($f->isFile()) {
                        $size += $f->getSize();
                        $files++;
                    }
                }
            } catch (\Throwable $e) {
                // 目录不可读时跳过，不影响其它项
            }
        }
        return ['size' => $size, 'files' => $files];
    }

    /** clearDir：递归删除目录内容并保留目录本身（避免下次写入还要重建权限） */
    private static function clearDir(string $dir, int &$deleted, ?int &$bytes = null): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $path = $f->getPathname();
            if ($f->isDir()) {
                @rmdir($path);
                continue;
            }
            // 删除前先累计字节数，供「按分类清理」返回实际释放量
            if ($bytes !== null) {
                $bytes += (int) @filesize($path);
            }
            if (@unlink($path)) {
                $deleted++;
            }
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    /**
     * cateCache：按分类统计/清理水印缓存与缩略图缓存。
     * 只删商品目录 product/<sub>/ 下的派生缓存，源图与数据库不动；缓存会按需自动重建。
     * $dry=true 只统计不删除；$bumpWmVer=true 时同时提升全站图片 URL 版本（影响所有用户）。
     */
    public static function cateCache(array $cateIds, array $keys, bool $dry = true, bool $bumpWmVer = false): array
    {
        // 只允许这两个缓存项走分类清理，避免误删接口缓存/日志
        $allow = ['watermark_cache', 'thumb_cache'];
        $keys = array_values(array_intersect($keys, $allow));
        // 分类或缓存项为空时直接返回可读错误
        if (!$keys) {
            return ['ok' => false, 'msg' => '请选择要清理的缓存类型'];
        }
        if (!$cateIds) {
            return ['ok' => false, 'msg' => '请选择分类'];
        }

        // 展开所选分类的全部子孙分类（选父分类即包含子分类）
        $ids = self::expandCateIds($cateIds);
        // 从这些分类的商品记录里解析出缓存子目录 product/<sub>，同时记录命中商品数
        $goods = 0;
        $subs = self::collectCateSubDirs($ids, $goods);

        // 缩略图宽度目录（220/400/...）
        $thumbRoot = self::absPath('public/storage/thumb');
        $widths = [];
        if (is_dir($thumbRoot)) {
            foreach ((array) @scandir($thumbRoot) as $d) {
                if ($d === '.' || $d === '..' || !ctype_digit((string) $d)) {
                    continue;
                }
                if (is_dir($thumbRoot . '/' . $d)) {
                    $widths[] = (string) $d;
                }
            }
        }

        // 统计/删除共用同一套目录遍历，避免先物化几十万个路径占用内存
        $files = 0;
        $bytes = 0;
        $dirs = 0;
        $sample = [];
        $root = rtrim(app()->getRootPath(), '/\\') . '/public';

        // 单个目录的处理：dry 只统计，run 直接删除
        $handle = function (string $dir) use ($dry, &$files, &$bytes, &$dirs, &$sample, $root): void {
            if (!is_dir($dir)) {
                return;
            }
            // 命中目录计数（运营可据此判断清理范围）
            $dirs++;
            // 预览时给前 5 个样例，方便核对子目录是否对得上
            if ($dry && count($sample) < 5) {
                $sample[] = ltrim(str_replace('\\', '/', substr($dir, strlen($root))), '/');
            }
            if ($dry) {
                $st = self::dirStats($dir);
                $files += $st['files'];
                $bytes += $st['bytes'];
                return;
            }
            self::clearDir($dir, $files, $bytes);
            // 商品缓存子目录空了就删掉，避免留下大量空目录；下次访问会自动重建
            @rmdir($dir);
        };

        foreach (array_keys($subs) as $sub) {
            // 水印缓存：product/<sub>
            if (in_array('watermark_cache', $keys, true)) {
                $handle($root . '/storage/watermark_image_cache/product/' . $sub);
            }
            // 缩略图：每个宽度下都可能有「水印图缩略图」和「原图缩略图」两套
            if (in_array('thumb_cache', $keys, true)) {
                foreach ($widths as $w) {
                    $handle($thumbRoot . '/' . $w . '/watermark_image_cache/product/' . $sub);
                    $handle($thumbRoot . '/' . $w . '/product/' . $sub);
                }
            }
        }

        // 真正删除时才需要提升版本号 / 清体积统计缓存
        if (!$dry) {
            if ($bumpWmVer && in_array('watermark_cache', $keys, true)) {
                \app\common\service\WatermarkService::bumpCacheVersion();
                // 版本号变了，含图片 URL 的接口缓存也要一起失效
                bumpCateCache();
            }
            cache('admin_cache_sizes_v1', null);
            clearstatcache(true);
        }

        return [
            'ok'    => true,
            'dry'   => $dry,
            'goods' => $goods,
            'subs'  => count($subs),
            'dirs'  => $dirs,
            'files' => $files,
            'bytes' => $bytes,
            'sample' => $sample,
        ];
    }

    /** expandCateIds：把选中分类展开为自身 + 全部子孙分类 id */
    private static function expandCateIds(array $cateIds): array
    {
        // 一次取全部分类，在内存里建 pid → children 索引
        $rows = \think\facade\Db::name('goods_cate')->field('id,pid')->select()->toArray();
        $children = [];
        foreach ($rows as $r) {
            $children[(int) $r['pid']][] = (int) $r['id'];
        }
        // BFS 展开，用 id 作键天然去重
        $seen = [];
        $queue = array_map('intval', $cateIds);
        while ($queue) {
            $id = array_pop($queue);
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach ($children[$id] ?? [] as $cid) {
                $queue[] = $cid;
            }
        }
        return array_keys($seen);
    }

    /** collectCateSubDirs：分块扫描分类下商品，解析出 /storage/(watermark_image_cache/)?product/<sub>/ 的子目录名 */
    private static function collectCateSubDirs(array $ids, int &$goods = 0): array
    {
        $subs = [];
        // 分类 id 全部转整数后拼 IN，避免注入
        $in = implode(',', array_map('intval', $ids));
        // 只取可能带 /storage/product/ 路径的字段，避免拉 attrs/content 等大字段
        $fields = 'id,logoimg,slider_image,imglist,img3dlist,img2d,img3d,sgsimg,comimg,epdf,ppdf';
        \think\facade\Db::name('goods')
            ->field($fields)
            ->whereRaw("(cate_id IN ($in) OR cate_pid IN ($in))")
            ->order('id asc')
            ->chunk(1000, function ($rows) use (&$subs, &$goods) {
                foreach ($rows as $row) {
                    // 每行代表一个商品，只计一次
                    $goods++;
                    foreach ($row as $k => $v) {
                        // id 是数字，其余字段都可能是单值/JSON 数组
                        if ($k === 'id' || $v === null || $v === '') {
                            continue;
                        }
                        self::collectSubsFromValue($v, $subs);
                    }
                }
            });
        return $subs;
    }

    /** collectSubsFromValue：从单值 / JSON 数组里提取 product/<sub> 子目录（递归） */
    private static function collectSubsFromValue($value, array &$subs): void
    {
        if (is_array($value)) {
            foreach ($value as $v) {
                self::collectSubsFromValue($v, $subs);
            }
            return;
        }
        if (!is_string($value) || $value === '') {
            return;
        }
        $value = trim($value);
        // JSON 数组字符串先解码再递归
        if ($value !== '' && $value[0] === '[') {
            $arr = json_decode($value, true);
            if (is_array($arr)) {
                self::collectSubsFromValue($arr, $subs);
                return;
            }
        }
        // 同时兼容水印缓存地址与源图地址（用 ~ 作分隔符，避免和字符类里的 # 冲突）
        if (preg_match('~/storage/(?:watermark_image_cache/)?product/([^/?#]+)/~i', $value, $m)) {
            // DB 里可能是 %23/%28 编码，磁盘目录是解码后的 #/(
            $sub = rawurldecode($m[1]);
            // 拒绝空值与目录穿越
            if ($sub !== '' && strpos($sub, '..') === false && strpos($sub, '/') === false) {
                $subs[$sub] = true;
            }
        }
    }

    /** dirStats：统计单个目录的文件数与字节数（只统计文件，不含目录本身） */
    private static function dirStats(string $dir): array
    {
        $files = 0;
        $bytes = 0;
        try {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($it as $f) {
                if ($f->isFile()) {
                    $files++;
                    $bytes += $f->getSize();
                }
            }
        } catch (\Throwable $e) {
            // 目录不可读时按 0 处理，不阻断其它目录
        }
        return ['files' => $files, 'bytes' => $bytes];
    }

    /** deleteOldFiles：只删除 mtime 早于 $limit 的文件，水印转码/上传不受影响 */
    private static function deleteOldFiles(string $dir, int $limit, int &$deleted): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($it as $f) {
            if (!$f->isFile()) {
                continue;
            }
            if (@filemtime($f->getPathname()) > $limit) {
                continue;
            }
            if (@unlink($f->getPathname())) {
                $deleted++;
            }
        }
    }

    /** defPaths：兼容单 path 与多 paths 两种定义 */
    private static function defPaths(array $def): array
    {
        if (!empty($def['paths']) && is_array($def['paths'])) {
            return $def['paths'];
        }
        return isset($def['path']) ? [$def['path']] : [];
    }

    /** absPath：把项目内相对路径转成服务器绝对路径 */
    private static function absPath(string $rel): string
    {
        return rtrim(app()->getRootPath(), '/\\') . '/' . ltrim($rel, '/');
    }
}
