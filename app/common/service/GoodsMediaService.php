<?php
// +----------------------------------------------------------------------
// | 商品素材服务
// |
// | 主路径：读取 sp_goods.media（JSON 列，单次查询零磁盘扫描）
// | 兜底：  若该商品尚无媒体记录，回退到「扫 storage/public 目录」逻辑，
// |         保证未入库的商品依旧可展示。
// |
// | 设计见 docs/db/README.md；ETL 见 database/maintenance/media_index.php
// +----------------------------------------------------------------------
namespace app\common\service;

use think\facade\Db;

class GoodsMediaService
{
    /** 素材根目录（相对 public），仅兜底逻辑使用 */
    protected string $baseDir = 'storage/public';

    /** 目录名列表缓存秒数（仅兜底逻辑使用） */
    protected int $cacheTtl = 600;

    /** 最多返回的图片 / PDF 数量 */
    protected int $maxImages = 24;
    protected int $maxPdfs = 12;

    /**
     * 按商品匹配图片与 PDF
     * @param array $goods 商品数据（至少含 id，兜底需要 name）
     * @return array{images: array, pdfs: array, dir: string}
     */
    public function matchForGoods(array $goods): array
    {
        $id = (int) ($goods['id'] ?? 0);
        if ($id > 0) {
            $rows = $this->fromTable($id);
            if ($rows !== null) {
                return $rows;
            }
        }

        return $this->fromDir((string) ($goods['name'] ?? ''));
    }

    /**
     * 从 sp_goods.media（JSON 列）读取；无记录返回 null（触发兜底）
     *
     * 元素形如：{"type":"image","name":"1.JPG","path":"storage/public/xxx/1.JPG","main":1,"sort":0}
     * 由 database/maintenance/media_index.php 一次性生成。
     */
    protected function fromTable(int $goodsId): ?array
    {
        try {
            $json = Db::name('goods')->where('id', $goodsId)->value('media');
        } catch (\Throwable $e) {
            return null;
        }

        if (empty($json)) {
            return null;
        }
        $rows = json_decode((string) $json, true);
        if (!is_array($rows) || empty($rows)) {
            return null;
        }

        $images = [];
        $pdfs = [];
        $dir = '';
        foreach ($rows as $r) {
            $type = (string) ($r['type'] ?? '');
            if ($type !== 'image' && $type !== 'pdf') {
                continue;
            }
            $path = (string) ($r['path'] ?? '');
            if ($path === '') {
                continue;
            }
            if ($dir === '' && strpos($path, 'storage/public/') === 0) {
                $rest = substr($path, strlen('storage/public/'));
                $dir = explode('/', $rest)[0];
            }
            $item = ['name' => (string) ($r['name'] ?? ''), 'url' => $this->viewerUrl($path)];
            if ($type === 'image') {
                $images[] = $item;
            } else {
                $pdfs[] = $item;
            }
        }

        if (empty($images) && empty($pdfs)) {
            return null;
        }

        $this->rankSort($images);
        $this->rankSort($pdfs);

        return [
            'images' => array_slice($images, 0, $this->maxImages),
            'pdfs' => array_slice($pdfs, 0, $this->maxPdfs),
            'dir' => $dir,
        ];
    }

    /**
     * 兜底：实时扫目录（旧逻辑）
     */
    protected function fromDir(string $name): array
    {
        $empty = ['images' => [], 'pdfs' => [], 'dir' => ''];
        $name = trim($name);
        if ($name === '') {
            return $empty;
        }

        $dirs = $this->listDirs();
        if (empty($dirs)) {
            return $empty;
        }

        $hit = $this->matchDir($name, $dirs);
        if ($hit === null) {
            return $empty;
        }

        $abs = $this->basePath() . DIRECTORY_SEPARATOR . $hit;
        if (!is_dir($abs)) {
            return $empty;
        }

        $images = [];
        $pdfs = [];
        foreach (@scandir($abs) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $path = $abs . DIRECTORY_SEPARATOR . $f;
            if (!is_file($path) || filesize($path) <= 0) {
                continue;
            }
            if (preg_match('/副本|调整/u', $f)) {
                continue;
            }
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            $url = $this->viewerUrl('storage/public/' . $hit . '/' . $f);
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                $images[] = ['name' => $f, 'url' => $url];
            } elseif ($ext === 'pdf') {
                $pdfs[] = ['name' => $f, 'url' => $url];
            }
        }

        $this->rankSort($images);
        $this->rankSort($pdfs);

        return [
            'images' => array_slice($images, 0, $this->maxImages),
            'pdfs' => array_slice($pdfs, 0, $this->maxPdfs),
            'dir' => $hit,
        ];
    }

    /** 图片/PDF 排序：产品图 > 工程图 > 承认书 > 其他 */
    protected function rankSort(array &$list): void
    {
        $rank = function (array $a): int {
            if (mb_strpos($a['name'], '产品图') !== false) return 0;
            if (mb_strpos($a['name'], '工程图') !== false) return 1;
            if (mb_strpos($a['name'], '承认书') !== false) return 2;
            return 3;
        };
        usort($list, fn($a, $b) => $rank($a) <=> $rank($b) ?: strcmp($a['name'], $b['name']));
    }

    /** 路径 → URL（逐段编码，保留 /） */
    protected function encodeUrl(string $path): string
    {
        $path = '/' . ltrim(str_replace('\\', '/', $path), '/');
        $parts = array_filter(explode('/', $path), fn($p) => $p !== '');
        return '/' . implode('/', array_map('rawurlencode', $parts));
    }

    /**
     * 素材出口地址：普通用户/游客走实时水印缓存，管理员/员工保持源文件。
     * 素材（产品图/工程图/承认书）本身是原图，直接返回等于给匿名调用方一个绕过水印的地址。
     * 先逐段编码再映射：路径里可能有裸 `#`（SKU 含 #），mapUrl 会把它当成锚点截断。
     */
    protected function viewerUrl(string $path): string
    {
        $encoded = $this->encodeUrl($path);
        try {
            if (!\goods_viewer_is_staff()) {
                // 按扩展名判定类型：PDF 素材走 PDF 开关，图片素材走图片开关
                // （原来这里写死 'image'，导致关掉 PDF 水印后素材工程图仍被映射成水印版）
                $kind = \app\common\service\WatermarkService::kindOf($encoded, 'image');
                // 按对应开关映射；已是缓存地址/不可水印的地址原样返回
                $mapped = \app\common\service\WatermarkService::mapUrlFor($encoded, $kind);
                // mapUrl 对不可映射的地址原样返回，此时保持逐段编码的结果
                if ($mapped !== '' && $mapped !== $encoded) {
                    return $mapped;
                }
            }
        } catch (\Throwable $e) {
            // 映射异常时退回源地址，优先保证页面不裂
        }
        return $encoded;
    }

    /**
     * 列出素材根目录下的型号目录（带文件缓存）
     */
    protected function listDirs(): array
    {
        $cacheFile = app()->getRuntimePath() . 'goods_media_dirs.json';
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $this->cacheTtl) {
            $cached = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $base = $this->basePath();
        $dirs = [];
        foreach (@scandir($base) ?: [] as $it) {
            if ($it === '.' || $it === '..') {
                continue;
            }
            if (is_dir($base . DIRECTORY_SEPARATOR . $it)) {
                $dirs[] = $it;
            }
        }

        @file_put_contents($cacheFile, json_encode($dirs, JSON_UNESCAPED_UNICODE));
        return $dirs;
    }

    /**
     * 商品名 → 目录名：精确 > 去空格归一化 > 子串（取最长）
     */
    protected function matchDir(string $name, array $dirs): ?string
    {
        if (in_array($name, $dirs, true)) {
            return $name;
        }

        $nn = $this->norm($name);
        if ($nn === '') {
            return null;
        }
        foreach ($dirs as $d) {
            if ($this->norm($d) === $nn) {
                return $d;
            }
        }

        if (mb_strlen($nn) < 6) {
            return null;
        }
        $best = null;
        $bestLen = 0;
        foreach ($dirs as $d) {
            $nd = $this->norm($d);
            if (mb_strlen($nd) < 4) {
                continue;
            }
            if (mb_strpos($nn, $nd) !== false || mb_strpos($nd, $nn) !== false) {
                if (mb_strlen($nd) > $bestLen) {
                    $best = $d;
                    $bestLen = mb_strlen($nd);
                }
            }
        }
        return $best;
    }

    protected function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        return (string) preg_replace('/[\s\x{3000}（）()，,、]/u', '', $s);
    }

    protected function basePath(): string
    {
        return app()->getRootPath() . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $this->baseDir);
    }
}
