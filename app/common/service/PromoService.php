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
