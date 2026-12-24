<?php

namespace app\common\service;

use think\facade\Log;
use TCPDF;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * 商品图/PDF 实时水印
 *
 * 思路：对外地址统一使用 /storage/watermark_image_cache/<原 /storage 下的相对路径>。
 * 该目录下磁盘已存在的文件由 Apache 直接当静态资源返回；不存在的由 .htaccess
 * 重写到 index/apiImg/watermark，由本服务现场「读原图 → 打水印 → 落缓存 → 输出」。
 * 因此存量商品无需预先批量重算，只对真正被访问的图片/PDF 生成一次。
 *
 * 命名：缓存文件一律为 <name>_watermark.<ext>（图片、PDF 都加后缀），便于和源目录里的
 * 原文件区分；serve() 会把该后缀去掉后找原图，未加后缀的旧缓存地址 301 到新命名。
 *
 * 只映射「普通用户可见」的字段（列表主图 logoimg、水印版 PDF epdf）；管理员侧的
 * 原图字段（slider_image / ppdf）保持原样，沿用旧站「管理员看无水印原图」的口径。
 */
class WatermarkService
{
    /** 对外缓存 URL 前缀（对应 public/storage/watermark_image_cache） */
    public const CACHE_URL_PREFIX = '/storage/watermark_image_cache';

    /** 原图 URL 前缀 */
    public const STORAGE_URL_PREFIX = '/storage';

    /** 水印算法版本：并入缓存地址的版本令牌，算法变更时改它即可让浏览器放弃旧缓存 */
    public const WM_VERSION = '-w15';

    /**
     * shuiyin.png 图案自身的平铺晶格基向量（单位 px，由图案中水印单元位点测得）。
     * 铺满整图时按这两个向量在所有格点处叠加素材。
     */
    private static $tileV1 = [200, -116];
    private static $tileV2 = [185, 90];

    /** 允许打水印的类型 */
    private static $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    /** 浏览器缓存时长（秒） */
    private static $maxAge = 2592000; // 30 天

    /** PDF 超过该字节数直接回退原文件（避免逐页重绘超时/爆内存） */
    private static $pdfMaxBytes = 20971520; // 20MB

    /**
     * 把原始 /storage 地址映射为水印缓存地址；非本站 storage 资源原样返回。
     * 幂等：已经是缓存地址、或已是水印副本（*_watermark.*）时不再包装，避免二次打水印。
     */
    public static function mapUrl($url)
    {
        $url = (string) $url;
        if ($url === '') {
            return '';
        }
        // 已经是缓存地址（logoimg 现在就存这个）→ 路径原样，但按原图 mtime 重算版本令牌：
        // 令牌不能写死在库里，否则换图后浏览器会一直吃 30 天强缓存里的旧图。
        if (strpos($url, self::CACHE_URL_PREFIX . '/') === 0) {
            return self::refreshCacheUrl($url);
        }
        // 绝对 URL / data URI → 原样
        if (preg_match('#^(https?:)?//#i', $url) || strpos($url, 'data:') === 0) {
            return $url;
        }
        if (strpos($url, self::STORAGE_URL_PREFIX . '/') !== 0) {
            return $url;
        }

        // 拆出查询串 / 片段，只对路径部分做映射
        $suffix = '';
        $rel = ltrim(substr($url, strlen(self::STORAGE_URL_PREFIX)), '/');
        foreach (['?', '#'] as $mark) {
            if (($pos = strpos($rel, $mark)) !== false) {
                $suffix = substr($rel, $pos) . $suffix;
                $rel = substr($rel, 0, $pos);
            }
        }

        if (!self::isWatermarkable($rel)) {
            return $url;
        }

        return self::cacheUrlFor($url) . $suffix . self::versionToken($rel);
    }

    /**
     * 源地址 → 水印缓存地址（**不含版本令牌**）；不可映射时返回空串。
     * 写库时用它（logoimg 直接存缓存地址，见 GoodsService::archiveGoodsImages），
     * 读取时统一走 mapUrl() 补上版本令牌，避免把 mtime 写死进数据库。
     */
    public static function cacheUrlFor($url): string
    {
        $url = (string) $url;
        if ($url === '' || preg_match('#^(https?:)?//#i', $url) || strpos($url, 'data:') === 0) {
            return '';
        }
        if (strpos($url, self::STORAGE_URL_PREFIX . '/') !== 0) {
            return '';
        }
        $rel = ltrim(substr($url, strlen(self::STORAGE_URL_PREFIX)), '/');
        foreach (['?', '#'] as $mark) {
            if (($pos = strpos($rel, $mark)) !== false) {
                $rel = substr($rel, 0, $pos);
            }
        }
        if (!self::isWatermarkable($rel)) {
            return '';
        }
        return self::CACHE_URL_PREFIX . '/' . self::encodePath(self::watermarkName($rel));
    }

    /** 能否映射到水印缓存：/storage 下的图片/PDF，且不是缓存地址或已带水印后缀的副本 */
    private static function isWatermarkable(string $rel): bool
    {
        if ($rel === '' || strpos($rel, '..') !== false) {
            return false;
        }
        if (strpos($rel, self::STORAGE_URL_PREFIX . '/') === 0) {
            return false;
        }
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if (!in_array($ext, self::$allowedExt, true)) {
            return false;
        }
        // 已是水印副本 → 不再包装
        return strpos(basename($rel), '_watermark') === false;
    }

    /**
     * 版本令牌：原图 mtime + 代码水印版本 + 运营清缓存后写入的运行时版本。
     * 三者任一变化都会换 URL，让图片 30 天强缓存（max-age=2592000）失效。
     */
    private static function versionToken(string $rel): string
    {
        // 原图 mtime：换图后地址必变
        $ver = @filemtime(self::sourcePath(rawurldecode($rel)));
        // 原图不存在就不带令牌，保持改造前的行为
        if (!$ver) {
            return '';
        }
        // ?v=<原图mtime><代码版本><清缓存版本>
        return '?v=' . $ver . self::WM_VERSION . self::cacheVerSuffix();
    }

    /**
     * cacheVerSuffix：读「清空水印缓存时写入的版本号」，拼成 -c<ver>。
     * 文件固定放 runtime/wm_cache_ver，不会随 runtime/cache 一起被清掉；不存在时返回空串。
     */
    private static function cacheVerSuffix(): string
    {
        // 进程内只读一次，避免列表页对每张图都读文件
        static $suffix = null;
        // 第一次调用时读取版本文件
        if ($suffix === null) {
            // 路径与 bumpCacheVersion 保持一致
            $file = rtrim(app()->getRootPath(), '/\\') . '/runtime/wm_cache_ver';
            // 文件存在才读，读完去掉首尾空白
            $ver = is_file($file) ? trim((string) @file_get_contents($file)) : '';
            // 只保留安全字符，防止文件被写坏后拼出非法 URL
            $ver = preg_replace('/[^0-9A-Za-z]/', '', $ver);
            // 有值拼 -c<ver>，没有就空串（未清理过时与改造前完全一致）
            $suffix = $ver !== '' ? '-c' . $ver : '';
        }
        // 返回本次请求内复用的后缀
        return $suffix;
    }

    /**
     * bumpCacheVersion：运营清空水印缓存后调用，写一个新版本号。
     * 写入后所有水印图/PDF/缩略图 URL 都会变化，用户浏览器不会再命中 30 天旧缓存。
     */
    public static function bumpCacheVersion(): string
    {
        // 时间戳天然递增且可读
        $ver = (string) time();
        // 与 cacheVerSuffix 使用同一个路径
        $file = rtrim(app()->getRootPath(), '/\\') . '/runtime/wm_cache_ver';
        // 写失败也不抛异常：清缓存本身已完成，最多是旧图多留一会儿
        @file_put_contents($file, $ver);
        // 返回版本号，便于写进清理结果给运营看
        return $ver;
    }

    /**
     * 缓存地址 → 按原图 mtime 重算版本令牌（路径与编码保持不变，丢掉旧令牌/片段）。
     */
    private static function refreshCacheUrl(string $url): string
    {
        $path = substr($url, strlen(self::CACHE_URL_PREFIX) + 1);
        foreach (['?', '#'] as $mark) {
            if (($pos = strpos($path, $mark)) !== false) {
                $path = substr($path, 0, $pos);
            }
        }
        // 缓存名带 _watermark 后缀，剥掉后才是原图相对路径（可能被百分号编码）
        $srcRel = self::stripWatermarkName(rawurldecode($path));
        // 存量 logoimg 可能带裸 `+` / 裸 `%`（SKU 含 + 或 % 的商品），统一按 URL 规范编码输出；
        // encodePath 对已是 `%xx` 的序列幂等，不会二次编码。
        $base = self::CACHE_URL_PREFIX . '/' . self::encodePath($path);
        $ver = @filemtime(self::sourcePath($srcRel));
        // 令牌同样带清缓存版本，保证存量 logoimg 地址也会换代
        return $ver ? $base . '?v=' . $ver . self::WM_VERSION . self::cacheVerSuffix() : $base;
    }

    /**
     * 在原图相对路径的文件名后插入 _watermark：
     * product/303254/datasheet.pdf → product/303254/datasheet_watermark.pdf
     */
    private static function watermarkName(string $rel): string
    {
        [$dir, $base, $ext] = self::splitRel($rel);
        $name = $base . '_watermark' . ($ext !== '' ? '.' . $ext : '');
        return $dir === '' ? $name : $dir . '/' . $name;
    }

    /**
     * 反过来：按缓存名（可能带 _watermark 后缀）还原原图相对路径。
     * 不带后缀时原样返回。
     */
    private static function stripWatermarkName(string $rel): string
    {
        $suffix = '_watermark';
        [$dir, $base, $ext] = self::splitRel($rel);
        if (strlen($base) <= strlen($suffix) || substr($base, -strlen($suffix)) !== $suffix) {
            return $rel;
        }
        $name = substr($base, 0, -strlen($suffix)) . ($ext !== '' ? '.' . $ext : '');
        return $dir === '' ? $name : $dir . '/' . $name;
    }

    /** [目录, 去扩展名的文件名, 扩展名] */
    private static function splitRel(string $rel): array
    {
        $dir = strpos($rel, '/') !== false ? rtrim(dirname($rel), '/') : '';
        return [$dir, pathinfo($rel, PATHINFO_FILENAME), pathinfo($rel, PATHINFO_EXTENSION)];
    }

    /**
     * 路径百分号编码：空格/非 ASCII/其他不安全字符按字节转 %XX，
     * 保留 `/` 与已是合法 `%xx` 的序列（避免二次编码成 %25xx）。
     * 字面量的 `%`（如 SKU `...PA66+30%`，后面不是两位十六进制）必须编码成 %25——
     * 裸 `%` 出现在 URL 路径里会被 Apache 直接判 400。
     * `+` 不进白名单——路径里的 `+` 虽合法，但经 urldecode 语义的下游会被当成空格，
     * 统一编码成 %2B 最稳（服务端 rawurldecode 会还原）。
     */
    private static function encodePath(string $path): string
    {
        return preg_replace_callback(
            '/%(?![0-9A-Fa-f]{2})|[^A-Za-z0-9\-_.~!$&\'()*,;=:@\/%]/',
            static function ($m) {
                return $m[0][0] === '%' ? '%25' : rawurlencode($m[0]);
            },
            $path
        );
    }

    /**
     * 后台「系统设置 → 水印设置」的开关是否打开（true=打水印，false=用户直接看原图/原 PDF）。
     * $kind: image（图片）或 pdf。配置在 sp_sys_setting 的 type='watermark' 分组：
     * wm_image_open / wm_pdf_open，值 1=开启、2=关闭；**缺配置按开启处理**，与上线前行为一致。
     * 同一次请求内静态缓存，避免列表逐条渲染时反复查库。
     */
    public static function switchOpen(string $kind): bool
    {
        // 每个请求只查一次整个 watermark 分组，后面复用
        static $conf = null;
        if ($conf === null) {
            $conf = getConfByType('watermark');
        }
        // 图片/PDF 各对应一个配置键
        $key = $kind === 'pdf' ? 'wm_pdf_open' : 'wm_image_open';
        // 只有显式存成 2 才算关闭，其余（空/缺键/1）一律开启
        return (string) ($conf[$key] ?? '1') !== '2';
    }

    /**
     * 把水印缓存地址还原成原图地址：
     * /storage/watermark_image_cache/product/303254/img_1_watermark.jpg?v=1-w15 → /storage/product/303254/img_1.jpg
     * 非缓存地址（含源目录里预烘焙的 *_watermark.* 副本）原样返回——后者由 isWatermarkable 排除，
     * 关闭开关后出口本就会拿到它的原图路径。供「水印关闭」时各出口统一使用。
     */
    public static function unmapUrl($url): string
    {
        $url = (string) $url;
        // 已剥离版本令牌后的路径
        $path = $url;
        // 先切掉查询串（版本令牌），保留一份稍后原样拼回
        $suffix = '';
        if (($pos = strpos($path, '?')) !== false) {
            $suffix = substr($path, $pos);
            $path = substr($path, 0, $pos);
        }
        // 再切掉片段（#），同样不参与路径判断
        if (($pos = strpos($path, '#')) !== false) {
            $suffix = substr($path, $pos) . $suffix;
            $path = substr($path, 0, $pos);
        }
        // 不是水印缓存地址 → 原样返回（含空串、绝对 URL、data URI）
        if (strpos($path, self::CACHE_URL_PREFIX . '/') !== 0) {
            return $url;
        }
        // 剥出原图地址（含防目录穿越校验）；异常时退回原值，优先保证页面不裂
        $srcUrl = self::sourceUrlFor($path);
        if ($srcUrl === '') {
            return $url;
        }
        // 令牌原样拼回，避免换图后浏览器吃旧缓存
        return $srcUrl . $suffix;
    }

    /**
     * 水印缓存地址 → 原图对外地址（不含查询串/片段）；传入的可以是完整 URL 或纯路径。
     * 非缓存地址、含 `..` 的路径一律返回空串，由调用方决定回退。
     * 例：/storage/watermark_image_cache/product/A/img_1_watermark.jpg → /storage/product/A/img_1.jpg
     */
    public static function sourceUrlFor(string $urlOrPath): string
    {
        // 只取路径部分，丢掉查询串与片段（调用方需要令牌的话自己拼回）
        $path = (string) $urlOrPath;
        foreach (['?', '#'] as $mark) {
            if (($pos = strpos($path, $mark)) !== false) {
                $path = substr($path, 0, $pos);
            }
        }
        // 不是缓存地址 → 交给调用方回退
        if (strpos($path, self::CACHE_URL_PREFIX . '/') !== 0) {
            return '';
        }
        // 去掉前缀，得到「带编码」的缓存相对路径
        $rel = self::encodePath(substr($path, strlen(self::CACHE_URL_PREFIX) + 1));
        // 缓存名带 _watermark 后缀，剥掉后才是原图相对路径（rawurldecode 还原中文/空格/+/%）
        $srcRel = self::stripWatermarkName(rawurldecode($rel));
        // 防目录穿越与空路径
        if ($srcRel === '' || strpos($srcRel, '..') !== false) {
            return '';
        }
        // 按 URL 规范重新编码后拼成原图地址
        return self::STORAGE_URL_PREFIX . '/' . self::encodePath($srcRel);
    }

    /**
     * 按「水印开关」决定的映射：开着走 mapUrl（水印缓存地址），关着走 unmapUrl（原图地址）。
     * 所有面向普通用户的图片/PDF 出口都应调它而不是直接调 mapUrl，
     * 这样后台一个开关就能整体控制，且关闭后不再请求/生成 watermark_image_cache。
     * 注意 mapUrl 保持原语义不动——后台写库（cacheUrlFor）等链路依赖它。
     */
    public static function mapUrlFor($url, string $kind = 'image')
    {
        // 开关打开：照旧映射到水印缓存地址
        if (self::switchOpen($kind)) {
            return self::mapUrl($url);
        }
        // 开关关闭：还原成原图地址，用户直接看原图
        return self::unmapUrl($url);
    }

    /**
     * 处理可能是 JSON 字符串 / 数组 / 纯字符串的字段值，递归映射。
     */
    public static function mapValue($value)
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::mapValue($v);
            }
            return $value;
        }
        if (is_string($value) && $value !== '' && $value[0] === '[') {
            $arr = json_decode($value, true);
            if (is_array($arr)) {
                return json_encode(self::mapValue($arr), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        return self::mapUrl($value);
    }

    /**
     * mapValue 的开关版：数组 / JSON 数组字符串逐个转换，单值走 mapUrlFor()。
     * $kind = pdf 时按 PDF 开关判断，其余按图片开关；JSON 数组里混有 PDF 时按每个元素的扩展名分别判断。
     */
    public static function mapValueFor($value, string $kind = 'image')
    {
        // 数组：逐个元素递归处理
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::mapValueFor($v, $kind);
            }
            return $value;
        }
        // JSON 数组字符串：解码后递归，再编码回字符串
        if (is_string($value) && $value !== '' && $value[0] === '[') {
            $arr = json_decode($value, true);
            if (is_array($arr)) {
                return json_encode(self::mapValueFor($arr, $kind), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        // 单值：非字符串原样返回
        if (!is_string($value)) {
            return $value;
        }
        return self::mapUrlFor($value, self::kindOf($value, $kind));
    }

    /**
     * 按地址扩展名判定类型：pdf → 'pdf'，其余跟随 $default。
     * ⚠ 只按**扩展名**判断，不能只拿最后一个路径段比 ".pdf"——缩略图/编码路径也要正确识别。
     */
    public static function kindOf($url, string $default = 'image'): string
    {
        // 只取路径部分（去掉 ?v= 令牌与 # 片段）
        $path = (string) parse_url((string) $url, PHP_URL_PATH);
        // 扩展名转小写比较（.PDF / .Pdf 也算 PDF）
        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : $default;
    }

    /**
     * 缓存文件绝对路径
     */
    public static function cachePath(string $rel): string
    {
        return self::rootPath() . '/storage/watermark_image_cache/' . $rel;
    }

    /**
     * 原图绝对路径
     */
    public static function sourcePath(string $rel): string
    {
        return self::rootPath() . '/storage/' . $rel;
    }

    private static function rootPath(): string
    {
        return rtrim(app()->getRootPath(), '/\\') . '/public';
    }

    private static function shuiyinPath(): string
    {
        return self::rootPath() . '/statics/home/default/image/shuiyin.png';
    }

    /**
     * 合成并输出。$rel 为 /storage/ 下的相对路径（如 product/2929/img_1.jpg）。
     */
    public static function serve(string $rel): void
    {
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        // 去掉可能附带的前缀/查询串，防目录穿越
        if (($pos = strpos($rel, '?')) !== false) {
            $rel = substr($rel, 0, $pos);
        }
        if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, self::STORAGE_URL_PREFIX . '/') === 0) {
            self::abort404();
        }

        $cacheAbs  = self::cachePath($rel);
        // 缓存名可能是 <name>_watermark.<ext>（PDF）；原图用去掉后缀的名字
        $sourceRel = $rel;
        if (!is_file(self::sourcePath($sourceRel))) {
            $stripped = self::stripWatermarkName($rel);
            if ($stripped !== $rel) {
                $sourceRel = $stripped;
            }
        }
        $sourceAbs = self::sourcePath($sourceRel);

        // PDF/大图合成可能较慢（ghostscript 逐页重绘），放宽脚本时限
        @set_time_limit(180);

        // 命中缓存才输出；但缓存比源图旧（源图被替换过）必须重建，
        // 否则同路径的静态文件会一直把旧图发出去（「换了图页面不变」的根因）
        if (is_file($cacheAbs)) {
            if (!is_file($sourceAbs) || @filemtime($cacheAbs) >= @filemtime($sourceAbs)) {
                self::output($cacheAbs);
            }
            @unlink($cacheAbs);
        }

        // 旧地址（未带 _watermark 后缀）：301 到新命名，避免在缓存里重建未加后缀的副本
        // （这些响应带 30 天强缓存，旧页面/浏览器可能仍持有旧地址）
        if (in_array(strtolower(pathinfo($rel, PATHINFO_EXTENSION)), self::$allowedExt, true)
            && stripos(basename($rel), '_watermark') === false
            && is_file(self::sourcePath($rel))) {
            header('Location: ' . self::CACHE_URL_PREFIX . '/' . self::encodePath(self::watermarkName($rel)), true, 301);
            exit;
        }

        // 原图不存在 → 404（前端有 onerror 兜底）
        if (!is_file($sourceAbs)) {
            Log::warning('watermark source missing: ' . $sourceAbs);
            self::abort404();
        }

        try {
            self::ensureDir(dirname($cacheAbs));
            self::generate($sourceAbs, $cacheAbs);
        } catch (\Throwable $e) {
            // 生成失败（如 PDF 免费解析器不支持压缩/加密格式）：
            // 回退为「原文件复制进缓存」，让后续请求走静态返回，避免每次下载都重复解析并刷日志。
            // 装了可用的 PDF 工具后，清空 watermark_image_cache 即可重新生成。
            Log::warning('watermark generate failed, fallback to original: ' . $e->getMessage(), ['rel' => $rel]);
            try {
                self::ensureDir(dirname($cacheAbs));
                copy($sourceAbs, $cacheAbs);
            } catch (\Throwable $e2) {
                self::output($sourceAbs);
            }
        }

        self::output($cacheAbs);
    }

    /**
     * 确保某张原图的水印缓存文件存在（只落盘、不输出），返回缓存文件绝对路径。
     * 源图不存在时返回 null。供 ThumbService 生成缩略图前调用——缩略图要基于带水印的版本，
     * 否则列表页会绕过水印链路露出无水印原图。
     *
     * ⚠ $rel 期望是「原图相对路径」（如 product/xxx/img_1.jpg），内部会做 rawurldecode
     * （线上调用方传的是 URL 里的编码路径）并自行追加 _watermark 缓存后缀。
     * 传已是缓存名（img_1_watermark.jpg）的路径会二次加后缀找不到源图 → 返回 null。
     * 批量脚本请用 ensureCacheFileRaw()，传原始文件系统路径即可。
     */
    public static function ensureCacheFile(string $rel)
    {
        return self::ensureCacheFileRaw(rawurldecode(ltrim(str_replace('\\', '/', (string) $rel), '/')));
    }

    /**
     * ensureCacheFile 的原始路径版本：$rel 为未编码的 /storage 相对路径（原图名），
     * 不做 rawurldecode（避免把文件名里的字面 % 解码坏），直接按原图名找源、加后缀落缓存。
     * 行为与 ensureCacheFile 相同：缓存已存在直接返回；源图缺失返回 null；生成失败回退复制原文件。
     */
    public static function ensureCacheFileRaw(string $rel)
    {
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, self::STORAGE_URL_PREFIX . '/') === 0) {
            return null;
        }
        $cacheAbs = self::cachePath(self::watermarkName($rel));
        $sourceAbs = self::sourcePath($rel);
        // 缓存存在且不比源图旧 → 直接命中；源图被换过 → 删旧缓存重建
        if (is_file($cacheAbs)) {
            if (!is_file($sourceAbs) || @filemtime($cacheAbs) >= @filemtime($sourceAbs)) {
                return $cacheAbs;
            }
            @unlink($cacheAbs);
        }
        if (!is_file($sourceAbs)) {
            return null;
        }

        @set_time_limit(180);
        try {
            self::ensureDir(dirname($cacheAbs));
            self::generate($sourceAbs, $cacheAbs);
        } catch (\Throwable $e) {
            Log::warning('watermark generate failed (ensureCacheFileRaw): ' . $e->getMessage(), ['rel' => $rel]);
            try {
                self::ensureDir(dirname($cacheAbs));
                copy($sourceAbs, $cacheAbs);
            } catch (\Throwable $e2) {
                return $sourceAbs;
            }
        }
        return is_file($cacheAbs) ? $cacheAbs : $sourceAbs;
    }

    /**
     * 生成水印文件到 $cacheAbs
     */
    private static function generate(string $sourceAbs, string $cacheAbs): void
    {
        $ext = strtolower(pathinfo($sourceAbs, PATHINFO_EXTENSION));
        $tmp = $cacheAbs . '.tmp' . getmypid();

        try {
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                self::watermarkImage($sourceAbs, $tmp);
            } elseif ($ext === 'pdf') {
                // 超大 PDF 逐页重绘既慢又可能超内存/超时，直接走回退（缓存原文件）
                if (filesize($sourceAbs) > self::$pdfMaxBytes) {
                    throw new \RuntimeException('PDF 过大，跳过水印: ' . filesize($sourceAbs));
                }
                self::pdfWatermark($sourceAbs, $tmp);
            } elseif ($ext === 'webp') {
                // think-image 对 webp 支持取决于 GD 版本，失败则退回原图
                if (is_file(self::shuiyinPath())) {
                    self::watermarkImage($sourceAbs, $tmp);
                } else {
                    copy($sourceAbs, $tmp);
                }
            } else {
                copy($sourceAbs, $tmp);
            }

            // 原子落位
            if (!@rename($tmp, $cacheAbs)) {
                copy($tmp, $cacheAbs);
                @unlink($tmp);
            }
        } catch (\Throwable $e) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
            throw $e;
        }
    }

    /**
     * 给图片打水印：在内存里完成「源图 + 平铺水印层」合成，按源图类型落盘。
     *
     * 旧实现先把平铺水印层编码成全尺寸 PNG 落盘，再交给 think-image（water() 内部：
     * 白底缓冲 → 复制源图区域 → 叠水印 → imagecopymerge(alpha=100) 合回），
     * 大图上 PNG 编解码占掉一半以上耗时（实测 1.8MP 图 2.25s、11MP 图 10.8s）。
     * 现改为 GD 内存内「目标图开混合 + imagecopy」：imagecopy 在目标图
     * imagealphablending=true 时按 overlay 的 alpha 做 src-over 合成，与 think-image
     * water()（左上角定位、alpha=100）产物逐字节一致（1300×1300 实测 md5 相同、0 像素差）。
     * ⚠ 不能用 imagecopymerge(...,100) 一步替代：它按 pct 混 RGB 通道、无视源 alpha，
     * 透明底会把整图覆盖成白图（2026-11-14 线上事故，已回滚）。
     * 输出参数与 think-image save() 相同（JPEG q80 / PNG q8 / GIF / WebP），缓存外观不变。
     */
    private static function watermarkImage(string $sourceAbs, string $outputPath): void
    {
        $size = @getimagesize($sourceAbs);
        if (!$size || $size[0] < 1 || $size[1] < 1) {
            throw new \RuntimeException('无法读取图片尺寸: ' . $sourceAbs);
        }
        $w = (int) $size[0];
        $h = (int) $size[1];
        // 源图类型（jpeg/png/gif/webp）：输出格式跟随源图，与 think-image save() 的类型推断一致
        $type = image_type_to_extension($size[2], false);

        // 按类型创建源图 GD 资源；损坏图抛异常 → 上层回退为「缓存原文件」
        $im = self::imageCreateFromType($type, $sourceAbs);

        // 内存内构建与图等大的平铺水印层（不再经过 PNG 落盘/回读），一次合成到源图
        $overlay = self::buildTiledOverlay($w, $h);
        try {
            // 目标图打开像素混合，imagecopy 即按水印层 alpha 正常叠加（见方法注释，勿改 imagecopymerge）
            imagealphablending($im, true);
            imagecopy($im, $overlay, 0, 0, 0, 0, $w, $h);
        } finally {
            imagedestroy($overlay);
        }

        // 按 think-image save() 同参数落盘：JPEG q80 / PNG q8 / GIF / WebP q80
        switch ($type) {
            case 'jpeg':
                imageinterlace($im, true);
                imagejpeg($im, $outputPath, 80);
                break;
            case 'png':
                imagesavealpha($im, true);
                imagepng($im, $outputPath, 8);
                break;
            case 'gif':
                imagegif($im, $outputPath);
                break;
            default:
                // webp 及其它 GD 支持的类型：think-image save() 的 else 分支即 image{type}()
                imagewebp($im, $outputPath, 80);
                break;
        }
        imagedestroy($im);
    }

    /**
     * 按源图类型创建 GD 资源；类型不受支持或图损坏时抛异常（上层回退为缓存原文件）。
     * 与 think-image open() 的创建方式一致（imagecreatefrom{type}）。
     */
    private static function imageCreateFromType(string $type, string $sourceAbs)
    {
        $fun = 'imagecreatefrom' . $type;
        if (!function_exists($fun)) {
            throw new \RuntimeException('GD 不支持该图片类型: ' . $type);
        }
        $im = @$fun($sourceAbs);
        if (!$im) {
            throw new \RuntimeException('图片无法解码: ' . $sourceAbs);
        }
        return $im;
    }

    /**
     * 生成与目标图等尺寸的「铺满水印」GD 资源：在所有晶格点处平铺 shuiyin.png。
     * 返回 GD 资源（调用方负责 imagedestroy）。
     *
     * 关键：必须用「直接覆盖」（`imagealphablending=false`）而不是正常叠加。GD 的 over 混合
     * 会把每张瓦片的透明度累加到饱和（一张瓦片覆盖约 15 个晶格单元，叠十几张整幅就糊成一片）；
     * 直接覆盖则是后画的瓦片整体覆盖先画的，每像素最终只保留一张瓦片的内容 → 透明度回到素材
     * 原生强度（≈0.35），且覆盖均匀。瓦片顺序按 (m,n) 简单递增，实测分块覆盖率 8–13% 均匀。
     */
    private static function buildTiledOverlay(int $w, int $h)
    {
        $shuiyin = self::shuiyinPath();
        if (!is_file($shuiyin)) {
            throw new \RuntimeException('水印素材缺失: ' . $shuiyin);
        }
        $wm = @imagecreatefrompng($shuiyin);
        if (!$wm) {
            throw new \RuntimeException('水印素材无法读取: ' . $shuiyin);
        }
        $ww = imagesx($wm);
        $wh = imagesy($wm);

        [$dx1, $dy1] = self::$tileV1;
        [$dx2, $dy2] = self::$tileV2;

        $overlay = imagecreatetruecolor($w, $h);
        if (!$overlay) {                             // 超大图分配失败 → 走 serve() 的回退（缓存原图）
            throw new \RuntimeException("水印画布分配失败: {$w}x{$h}");
        }
        imagesavealpha($overlay, true);
        imagealphablending($overlay, false);         // 直接覆盖，避免透明度累加饱和
        imagefill($overlay, 0, 0, imagecolorallocatealpha($overlay, 0, 0, 0, 127));

        // 瓦片锚点须落在 [-ww, w] × [-wh, h]；由向量跨度反推 m/n 上界即可覆盖
        $lim = (int) ceil(max(($w + $ww) / (abs($dx1) + abs($dx2)), ($h + $wh) / (abs($dy1) + abs($dy2)))) + 2;
        for ($m = -$lim; $m <= $lim; $m++) {
            for ($n = -$lim; $n <= $lim; $n++) {
                $px = $m * $dx1 + $n * $dx2;
                $py = $m * $dy1 + $n * $dy2;
                if ($px + $ww <= 0 || $px >= $w || $py + $wh <= 0 || $py >= $h) {
                    continue;
                }
                imagecopy($overlay, $wm, $px, $py, 0, 0, $ww, $wh);
            }
        }
        imagedestroy($wm);

        // 直接返回 GD 资源（旧实现在这里 imagepng 落盘、由 think-image 再解码回读，
        // 大图上 encode+decode 要多花 1 秒上下；内存内合并后这一步整个省掉）
        return $overlay;
    }

    /**
     * PDF 打水印：统一用 FPDI+TCPDF 把 fr_watermark.png 叠上去（与旧站同一张水印图）。
     * 免费版 FPDI 解析不了的 PDF 由运行时回退（缓存原文件）标记，再由 root 定时任务
     * database/etl/watermark_pdf_gs.sh（gs 修复 + PHP CLI 盖图）补成水印版。
     */
    private static function pdfWatermark(string $sourceAbs, string $outputPath): void
    {
        self::pdfWatermarkByFpdi($sourceAbs, $outputPath);
    }

    /**
     * 用 FPDI+TCPDF 把旧站的水印图（fr_watermark.png，源自 fr工程图水印.psd）逐页盖上去
     *
     * 不再用字体/角度/字号去"生成"水印——直接把图片叠上去，保证与旧站同款。
     * 图片 1871x1323（A4 横向比例）RGBA、带 alpha，盖上去不会遮住图纸。
     * 铺法：以页宽为基准等比缩放、纵向重复铺满（A4 横向正好一张 = 两行水印，与旧站一致）。
     */
    private static function pdfWatermarkByFpdi(string $sourceAbs, string $outputPath): void
    {
        $pdf = new Fpdi();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $overlay = self::overlayPath();
        if (!is_file($overlay)) {
            throw new \RuntimeException('水印图片缺失: ' . $overlay);
        }

        $pageCount = $pdf->setSourceFile($sourceAbs);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);

            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height'], true);

            // 以页宽为基准缩放水印图，纵向循环铺满整页（1871:1323 是原图比例）
            $tileW = $size['width'];
            $tileH = $tileW * 1323 / 1871;
            for ($ty = 0; $ty < $size['height']; $ty += $tileH) {
                $pdf->Image($overlay, 0, $ty, $tileW, $tileH, 'PNG', '', '', false, 300, '', false, false, 0);
            }
        }

        $pdf->Output($outputPath, 'F');
    }

    /** 水印覆盖图（RGBA PNG）的绝对路径；随仓库放在 database/etl/watermark/ 下 */
    private static function overlayPath(): string
    {
        return rtrim(app()->getRootPath(), '/' . '\\') . '/database/etl/watermark/fr_watermark.png';
    }

    private static function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    private static function output(string $file): void
    {
        if (!is_file($file)) {
            self::abort404();
        }
        $mime = function_exists('mime_content_type') ? (mime_content_type($file) ?: 'application/octet-stream') : 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: public, max-age=' . self::$maxAge);
        readfile($file);
        exit;
    }

    private static function abort404(): void
    {
        http_response_code(404);
        exit;
    }
}
