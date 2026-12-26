<?php
// +----------------------------------------------------------------------
// | 宣传栏（新款 / 热卖商品）前台数据
// +----------------------------------------------------------------------

namespace app\common\service;

use think\facade\Db;

class PromoService
{
    /**
     * 新款商品列表：只按 sp_goods.is_new = 1，最近修改的排前面
     */
    public static function newGoods(array $param = []): array
    {
        return self::queryList(
            ['is_new' => 1],
            [['update_time', 'desc'], ['id', 'desc']],
            $param,
            60,
            '新款商品'
        );
    }

    /**
     * 热卖商品列表：只按 sp_goods.is_hot = 1，销量高的排前面
     */
    public static function hotGoods(array $param = []): array
    {
        return self::queryList(
            ['is_hot' => 1],
            [['sales', 'desc'], ['id', 'desc']],
            $param,
            24,
            '热卖商品'
        );
    }

    /**
     * 宣传栏卡片列表：读 sp_promo（后台「宣传栏管理」维护的标题 / 描述 / 图片组）
     */
    public static function promoList(array $param = []): array
    {
        // 页码，最小 1
        $page = max(1, intval($param['page'] ?? 1));
        // 每页条数，默认 60，上限 100
        $limit = intval($param['limit'] ?? 60);
        // 非法条数回退默认值
        if ($limit <= 0) {
            $limit = 60;
        }
        // 防止一次拉全表
        if ($limit > 100) {
            $limit = 100;
        }

        try {
            // 总条数（供前台显示）
            $total = (int) Db::name('promo')->count();
            // 按 id 倒序取本页数据
            $rows = Db::name('promo')
                ->order('id', 'desc')
                ->page($page, $limit)
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            // 表不存在等异常记日志，返回可读错误
            \think\facade\Log::record('[promo] ' . $e->getMessage(), 'error');

            return dataReturn(-1, '宣传内容加载失败，请稍后重试');
        }

        // 格式化后的列表
        $list = [];
        foreach ($rows as $row) {
            // 库里的 images 是 JSON 字符串
            $images = $row['images'] ?? '';
            // 字符串就按 JSON 解
            if (is_string($images)) {
                // 解析结果可能是 null / 数组
                $decoded = json_decode($images, true);
                // 只接受数组形态
                $images = is_array($decoded) ? $decoded : [];
            }
            // 非数组兜底空数组
            if (!is_array($images)) {
                $images = [];
            }
            // 逐项去空白并过滤空串，重新编号；同时换成 800 宽 WebP 缩略图，避免几 MB 原图拖慢宣传栏首屏
            $images = array_values(array_filter(array_map(function ($u) {
                return self::promoImageUrl(trim((string) $u));
            }, $images)));

            $list[] = [
                'id' => intval($row['id']),
                'title' => (string) ($row['title'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'images' => $images,
            ];
        }

        return dataReturn(0, 'success', [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'has_more' => $page * $limit < $total,
            'list' => $list,
        ]);
    }

    /**
     * promoImageUrl：宣传栏图片地址；$width>0 转成指定宽度的 WebP 缩略图，$width=0 只归一本站地址、返回原图；
     * 本站绝对地址先归一成 /storage 相对路径（后台可能存完整域名），外链与非图片地址原样返回
     */
    private static function promoImageUrl(string $url, int $width = 800): string
    {
        // 空地址直接返回，交给前端过滤
        if ($url === '') {
            return '';
        }
        // 解析绝对地址：仅当 host 是本站且路径在 /storage/ 下时才归一
        $parts = parse_url($url);
        if (!empty($parts['host']) && !empty($parts['path'])) {
            // host 不区分大小写，先转小写
            $host = strtolower((string) $parts['host']);
            // 本站 host 白名单：只认当前请求 host（独立站点不固定写死任何域名）
            $selfHosts = [(string) request()->host()];
            // 逐个比对，命中即认为是本站图片
            $ok = false;
            foreach ($selfHosts as $h) {
                // 去掉 request()->host() 可能带的 :port 再比较
                $h = strtolower(preg_replace('/:\d+$/', '', (string) $h));
                if ($h !== '' && $host === $h) {
                    $ok = true;
                    break;
                }
            }
            // 本站 storage 图片转成站内路径；查询串（版本令牌）保留
            if ($ok && strpos($parts['path'], '/storage/') === 0) {
                $url = $parts['path'] . (isset($parts['query']) ? '?' . $parts['query'] : '');
            }
        }
        // 统一走缩略图链路：磁盘已有静态返回，不存在时由 ThumbService 现场生成并缓存；宽度传 0 表示要原图（详情页）
        return $width > 0 ? ThumbService::url($url, $width) : $url;
    }

    /**
     * promoDetail：按 id 取单条宣传栏详情；图片走原图（宽度传 0），供 /promo/:id 详情页完整大图展示
     */
    public static function promoDetail(array $param = []): array
    {
        // 路由里的 id 是字符串，转整数，非法得 0
        $id = intval($param['id'] ?? 0);
        // id 非法直接返回不存在
        if ($id <= 0) {
            return dataReturn(-1, '宣传内容不存在');
        }

        try {
            // 按主键查一条，查不到时为 null
            $row = Db::name('promo')->where('id', $id)->find();
        } catch (\Throwable $e) {
            // 表异常记日志，返回可读错误
            \think\facade\Log::record('[promo] ' . $e->getMessage(), 'error');

            return dataReturn(-1, '宣传内容加载失败，请稍后重试');
        }

        // 查不到就返回不存在
        if (!$row) {
            return dataReturn(-1, '宣传内容不存在');
        }

        // 库里的 images 是 JSON 字符串
        $images = $row['images'] ?? '';
        // 字符串就按 JSON 解
        if (is_string($images)) {
            // 解析结果可能是 null / 数组
            $decoded = json_decode($images, true);
            // 只接受数组形态
            $images = is_array($decoded) ? $decoded : [];
        }
        // 非数组兜底空数组
        if (!is_array($images)) {
            $images = [];
        }
        // 逐项去空白、过滤空串并重新编号；宽度传 0 表示要原图
        $images = array_values(array_filter(array_map(function ($u) {
            return self::promoImageUrl(trim((string) $u), 0);
        }, $images)));

        return dataReturn(0, 'success', [
            'id' => intval($row['id']),
            'title' => (string) ($row['title'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'images' => $images,
        ]);
    }

    /**
     * 通用的「按标记位取商品」查询
     * 不做响应缓存：后台勾选/取消后刷新前台立即生效（查询本身很轻）。
     */
    private static function queryList(array $where, array $orders, array $param, int $defaultLimit, string $label): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = intval($param['limit'] ?? $defaultLimit);
        if ($limit <= 0) {
            $limit = $defaultLimit;
        }
        if ($limit > 100) {
            $limit = 100;
        }

        try {
            $total = (int) Db::name('goods')->where($where)->count();
            $query = Db::name('goods')->where($where);
            foreach ($orders as $order) {
                $query->order($order[0], $order[1]);
            }
            $rows = $query
                ->page($page, $limit)
                ->field('id,name,sku,logoimg,slider_image,price,listprice,bzs,bzdw,brand_id,sales,update_time')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            \think\facade\Log::record('[promo] ' . $e->getMessage(), 'error');

            return dataReturn(-1, $label . '加载失败，请稍后重试');
        }

        return dataReturn(0, 'success', [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'has_more' => $page * $limit < $total,
            'list' => self::formatList($rows),
        ]);
    }

    /**
     * 商品行 → 卡片数据
     */
    private static function formatList(array $rows): array
    {
        if (!$rows) {
            return [];
        }

        $base = getConfByType('base');
        $rate = floatval($base['price10000'] ?? 0);
        if ($rate <= 0) {
            $rate = 1;
        }

        $brandIds = [];
        foreach ($rows as $row) {
            $bid = intval($row['brand_id'] ?? 0);
            if ($bid > 0) {
                $brandIds[$bid] = $bid;
            }
        }
        $brandMap = $brandIds
            ? Db::name('goods_brands')->whereIn('id', array_values($brandIds))->column('name', 'id')
            : [];

        $list = [];
        foreach ($rows as $row) {
            $price = self::cardPrice($row, $rate);
            $bzs = intval($row['bzs'] ?? 0);
            $bzdw = trim((string) ($row['bzdw'] ?? ''));
            $pack = ($bzs > 0 && $bzdw !== '' && $bzdw !== '--' && $bzdw !== '-')
                ? $bzs . '个/' . $bzdw
                : '';
            $brandId = intval($row['brand_id'] ?? 0);

            $list[] = [
                'id' => intval($row['id']),
                'name' => (string) $row['name'],
                'sku' => (string) ($row['sku'] ?? ''),
                'pic' => goods_display_img($row['logoimg'] ?? '', $row['slider_image'] ?? ''),
                'price' => $price['price'],
                'price_text' => $price['price_text'],
                'bzs' => $bzs,
                'bzdw' => $bzdw,
                'pack_text' => $pack,
                'sales' => intval($row['sales'] ?? 0),
                'brand_id' => $brandId,
                'brand_name' => (string) ($brandMap[$brandId] ?? ''),
                'href' => '/goods/' . intval($row['id']),
            ];
        }

        return $list;
    }

    /**
     * 卡片价：梯度里最后一个有价档，否则 售价 × price10000；都为 0 视为面议
     */
    private static function cardPrice(array $row, float $rate): array
    {
        $highest = 0.0;
        $listprice = $row['listprice'] ?? '';
        if (is_string($listprice)) {
            $listprice = json_decode($listprice, true);
        }
        if (is_array($listprice)) {
            foreach ($listprice as $tier) {
                $p = floatval($tier['price'] ?? 0);
                if ($p > 0) {
                    $highest = $p;
                }
            }
        }
        if ($highest <= 0) {
            $highest = floatval($row['price'] ?? 0) * $rate;
        }
        if ($highest <= 0) {
            return ['price' => 0, 'price_text' => '面议'];
        }

        $text = rtrim(rtrim(sprintf('%.3f', $highest), '0'), '.');

        return ['price' => $text, 'price_text' => $text];
    }
}
