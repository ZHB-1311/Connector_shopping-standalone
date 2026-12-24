<?php
// +----------------------------------------------------------------------
// | 商城自营清仓：配置读取 + 唯一价格入口
// | 文档：docs/prd/二手市场-PRD.md 第 5 章
// | 规则：清仓价 = 梯度价 × discount_rate（4 位），单价 3 位 half-up，
// |       最低 0.001（原价 > 0 时），面议（0）不参与折扣。
// +----------------------------------------------------------------------
namespace app\common\service;

use think\facade\Db;

class ClearanceService
{
    /** @var array<int,array|null> 请求内缓存 */
    private static $configCache = [];
    /** @var bool 已批量预载 */
    private static $preloaded = false;

    /** 折扣最少保留（避免 0 元订单） */
    const MIN_UNIT_PRICE = 0.001;

    /**
     * 单条配置（含已软删除的也返回 null）
     */
    public static function config(int $goodsId): ?array
    {
        if ($goodsId <= 0) {
            return null;
        }
        if (array_key_exists($goodsId, self::$configCache)) {
            return self::$configCache[$goodsId];
        }
        $row = Db::name('clearance')
            ->where('goods_id', $goodsId)
            ->whereNull('deleted_at')
            ->find();
        self::$configCache[$goodsId] = $row ?: null;
        return self::$configCache[$goodsId];
    }

    /**
     * 批量预取配置，避免列表 N+1
     */
    public static function preload(array $goodsIds): void
    {
        $ids = array_values(array_filter(array_unique(array_map('intval', $goodsIds))));
        $ids = array_values(array_filter($ids, function ($id) {
            return $id > 0 && !array_key_exists($id, self::$configCache);
        }));
        if (!$ids) {
            return;
        }
        try {
            $rows = Db::name('clearance')
                ->whereIn('goods_id', $ids)
                ->whereNull('deleted_at')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            $rows = [];
        }
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['goods_id']] = $r;
        }
        foreach ($ids as $id) {
            self::$configCache[$id] = $map[$id] ?? null;
        }
        self::$preloaded = true;
    }

    public static function clearCache(): void
    {
        self::$configCache = [];
        self::$preloaded = false;
    }

    /** 配置是否在前台生效（可展示） */
    public static function isPresent(?array $cfg): bool
    {
        return !empty($cfg)
            && intval($cfg['is_enabled'] ?? 0) === 1
            && intval($cfg['is_show'] ?? 0) === 1;
    }

    /** 配置是否启用（含暂停展示） */
    public static function isEnabled(?array $cfg): bool
    {
        return !empty($cfg) && intval($cfg['is_enabled'] ?? 0) === 1;
    }

    /** 商品自身是否可售（与清仓无关） */
    public static function goodsSellable(array $goods): bool
    {
        $isDel = intval($goods['is_del'] ?? 2);
        $isShow = intval($goods['is_show'] ?? 1);
        $status = $goods['status'] ?? null;
        $statusOk = $status === null || intval($status) === 2;
        return $isDel === 2 && $isShow === 1 && $statusOk;
    }

    /**
     * 可展示谓词：商品可售 + 清仓启用且展示
     */
    public static function isDisplayable(array $goods): bool
    {
        if (!self::goodsSellable($goods)) {
            return false;
        }
        $cfg = self::config(intval($goods['id'] ?? 0));
        return self::isPresent($cfg);
    }

    /**
     * 可购买谓词：可展示 + 允许购买 + 库存 > 0
     */
    public static function isPurchasable(array $goods): bool
    {
        if (!self::isDisplayable($goods)) {
            return false;
        }
        $cfg = self::config(intval($goods['id'] ?? 0));
        if (intval($cfg['allow_purchase'] ?? 0) !== 1) {
            return false;
        }
        return intval($goods['stock'] ?? 0) > 0;
    }

    /**
     * 清仓单价（字符串，3 位小数）。原价 <= 0 或配置不生效时原样返回。
     */
    public static function unitPrice(?array $cfg, $basePrice)
    {
        $base = (float) $basePrice;
        if ($base <= 0 || !self::isPresent($cfg)) {
            return $basePrice;
        }
        $rate = (float) ($cfg['discount_rate'] ?? 1);
        if ($rate <= 0 || $rate > 1) {
            return $basePrice;
        }
        $v = self::calc($base, $rate);
        return $v;
    }

    /**
     * 3 位小数 half-up，最低 0.001（原价 > 0 时）
     */
    public static function calc($base, $rate): float
    {
        $base = (float) $base;
        $rate = (float) $rate;
        if ($base <= 0) {
            return 0.0;
        }
        if (function_exists('bcmul')) {
            $s = bcmul((string) $base, (string) $rate, 6);
            $s = bcadd($s, '0.0005', 6);
            $s = bcdiv($s, '1', 3);
            $v = (float) $s;
        } else {
            $v = round($base * $rate, 3, PHP_ROUND_HALF_UP);
        }
        if ($v < self::MIN_UNIT_PRICE) {
            $v = self::MIN_UNIT_PRICE;
        }
        return $v;
    }

    /** 折扣文案：0.7 → 7折；0.75 → 7.5折 */
    public static function discountText($rate): string
    {
        $r = (float) $rate;
        if ($r <= 0 || $r > 1) {
            return '';
        }
        $s = rtrim(rtrim(number_format($r * 10, 1, '.', ''), '0'), '.');
        return $s . '折';
    }

    /**
     * 对一组价格梯度套用清仓价：保留原价到 price_original。
     */
    public static function applyLadder(array $tiers, ?array $cfg): array
    {
        if (!self::isPresent($cfg)) {
            return $tiers;
        }
        $rate = (float) ($cfg['discount_rate'] ?? 1);
        foreach ($tiers as $k => $t) {
            $p = (float) ($t['price'] ?? 0);
            if ($p > 0) {
                $tiers[$k]['price_original'] = self::trimPrice($p);
                $tiers[$k]['price'] = self::trimPrice(self::calc($p, $rate));
            }
        }
        return $tiers;
    }

    /** 3 位小数去尾零（与站点展示口径一致） */
    public static function trimPrice($v): string
    {
        $s = number_format((float) $v, 3, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');
        return $s === '' ? '0' : $s;
    }

    /**
     * 清仓原价基数及其对应的价格梯度档位。
     * highest_price 有值取其（等于梯度末档 10000+ 的展示价）；
     * 否则用 price × price1（等于梯度首档 10+ 的展示价）。
     *
     * @return array{0: float, 1: string} [原价基数, 梯度档位文案]
     */
    public static function basePrice(array $goods): array
    {
        $highest = (float) ($goods['highest_price'] ?? 0);
        if ($highest > 0) {
            return [$highest, '10000+'];
        }
        $base = getConfByType('base');
        $price1 = (float) ($base['price1'] ?? 1);
        return [(float) ($goods['price'] ?? 0) * $price1, '10+'];
    }

    /**
     * 详情页清仓区块。
     *
     * @param array $goods  商品行（需 id/price/highest_price/stock 等）
     * @param array|null $cfg
     * @param array $tiers  已套用清仓价的梯度
     */
    public static function detailBlock(array $goods, ?array $cfg, array $tiers = []): array
    {
        if (!self::isPresent($cfg)) {
            return ['active' => false];
        }
        [$original, $quantityText] = self::basePrice($goods);
        $rate = (float) ($cfg['discount_rate'] ?? 1);
        $clearance = $original > 0 ? self::calc($original, $rate) : 0;

        // 售后规则：json 解码，空项由前端过滤
        $afterSales = $cfg['after_sales'] ?? null;
        if (is_string($afterSales)) {
            $afterSales = json_decode($afterSales, true) ?: [];
        }
        if (!is_array($afterSales)) {
            $afterSales = [];
        }

        return [
            'active' => true,
            'id' => (int) $cfg['id'],
            'goods_id' => (int) ($goods['id'] ?? 0),
            'discount_rate' => number_format($rate, 4, '.', ''),
            'discount_text' => self::discountText($rate),
            'reason' => (string) ($cfg['reason'] ?? ''),
            'condition_desc' => (string) ($cfg['condition_desc'] ?? ''),
            'defect_desc' => (string) ($cfg['defect_desc'] ?? ''),
            'after_sales' => $afterSales,
            'is_featured' => intval($cfg['is_featured'] ?? 0),
            'allow_purchase' => intval($cfg['allow_purchase'] ?? 0),
            'is_enabled' => intval($cfg['is_enabled'] ?? 0),
            'is_show' => intval($cfg['is_show'] ?? 0),
            'original_price' => $original > 0 ? self::trimPrice($original) : '0',
            'clearance_price' => $original > 0 ? self::trimPrice($clearance) : '0',
            'saved' => $original > 0 ? self::trimPrice($original - $clearance) : '0',
            'quantity_text' => $original > 0 ? $quantityText : '',
            'stock' => intval($goods['stock'] ?? 0),
            'sold_out' => intval($goods['stock'] ?? 0) <= 0,
            'purchasable' => self::isPurchasable($goods),
        ];
    }

    /**
     * 列表装配：把 price/pricex 换成清仓价，并附 clearance 摘要。
     *
     * @param array|iterable $rows 行集合（会就地修改）
     * @param string $idKey 商品 id 字段
     * @param array $priceKeys 需要同步折后价的字段
     */
    public static function decorateList($rows, string $idKey = 'id', array $priceKeys = ['price', 'pricex']): array
    {
        $rows = is_array($rows) ? $rows : iterator_to_array($rows);
        $ids = [];
        foreach ($rows as $r) {
            $gid = intval($r[$idKey] ?? ($r['goods_id'] ?? 0));
            if ($gid > 0) {
                $ids[] = $gid;
            }
        }
        self::preload($ids);

        foreach ($rows as $k => $r) {
            $gid = intval($r[$idKey] ?? ($r['goods_id'] ?? 0));
            $cfg = self::config($gid);
            if (!self::isPresent($cfg)) {
                continue;
            }
            $rate = (float) $cfg['discount_rate'];
            $info = [
                'rate' => number_format($rate, 4, '.', ''),
                'discount_text' => self::discountText($rate),
                'is_featured' => intval($cfg['is_featured'] ?? 0),
                'allow_purchase' => intval($cfg['allow_purchase'] ?? 0),
            ];
            foreach ($priceKeys as $pk) {
                if (!isset($rows[$k][$pk])) {
                    continue;
                }
                $p = (float) $rows[$k][$pk];
                if ($p <= 0) {
                    continue;
                }
                if (!isset($rows[$k][$pk . '_original'])) {
                    $rows[$k][$pk . '_original'] = self::trimPrice($p);
                }
                $rows[$k][$pk] = self::trimPrice(self::calc($p, $rate));
                $info['original_price'] = $rows[$k][$pk . '_original'];
                $info['clearance_price'] = $rows[$k][$pk];
            }
            // 梯度也同步（列表快速查看/详情弹层会用到）
            if (!empty($rows[$k]['listprice'])) {
                $tiers = $rows[$k]['listprice'];
                if (is_string($tiers)) {
                    $tiers = json_decode($tiers, true) ?: [];
                }
                if (is_array($tiers) && $tiers) {
                    $hasOriginal = false;
                    $hasPrice = false;
                    foreach ($tiers as $t) {
                        if (isset($t['price'])) {
                            $hasPrice = true;
                        }
                        if (isset($t['price_original'])) {
                            $hasOriginal = true;
                        }
                    }
                    if ($hasPrice && !$hasOriginal) {
                        $rows[$k]['listprice'] = self::applyLadder($tiers, $cfg);
                    }
                }
            }
            $rows[$k]['clearance'] = $info;
        }
        return $rows;
    }

    /**
     * 清仓列表查询（公开 / 入口页共用）。
     *
     * 只返回「可展示」配置：goods.is_del=2 AND is_show=1 AND status=2
     *                       AND clearance.is_enabled=1 AND is_show=1
     */
    public static function query(array $param): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = intval($param['limit'] ?? 24);
        $limit = max(1, min(60, $limit));
        $sort = (string) ($param['sort'] ?? '');
        $keyword = trim((string) ($param['keyword'] ?? ''));
        $cateId = intval($param['cate_id'] ?? ($param['cid'] ?? 0));
        $brandId = intval($param['brand_id'] ?? 0);
        $stockState = (string) ($param['stock'] ?? '');
        $featured = intval($param['featured'] ?? 0);
        $priceMin = isset($param['price_min']) && $param['price_min'] !== '' ? (float) $param['price_min'] : null;
        $priceMax = isset($param['price_max']) && $param['price_max'] !== '' ? (float) $param['price_max'] : null;

        $query = Db::name('clearance')->alias('c')
            ->join('goods g', 'g.id = c.goods_id')
            ->whereNull('c.deleted_at')
            ->where('c.is_enabled', 1)
            ->where('c.is_show', 1)
            ->where('g.is_del', 2)
            ->where('g.is_show', 1)
            ->where('g.status', 2);

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->whereLike('g.name', '%' . $keyword . '%')
                    ->whereOr('g.sku', 'like', '%' . $keyword . '%');
            });
        }
        if ($cateId > 0) {
            $childIds = Db::name('goods_cate')->where('pid', $cateId)->column('id');
            $cateIds = array_merge([$cateId], array_map('intval', $childIds ?: []));
            $query->whereIn('g.cate_id', $cateIds);
        }
        if ($brandId > 0) {
            $query->where('g.brand_id', $brandId);
        }
        if ($stockState === 'in') {
            $query->where('g.stock', '>', 0);
        } elseif ($stockState === 'out') {
            $query->where('g.stock', '<=', 0);
        }
        if ($featured === 1) {
            $query->where('c.is_featured', 1);
        }

        // 价格区间按清仓价过滤：原价基数与详情页同口径（highest_price 优先，否则 price × price1）
        $base = getConfByType('base');
        $price1 = (float) ($base['price1'] ?? 1);
        $baseExpr = 'IF(g.highest_price > 0, g.highest_price, g.price * ' . number_format($price1, 5, '.', '') . ')';
        if ($priceMin !== null) {
            $query->whereRaw($baseExpr . ' * c.discount_rate >= ?', [$priceMin]);
        }
        if ($priceMax !== null) {
            $query->whereRaw($baseExpr . ' * c.discount_rate <= ?', [$priceMax]);
        }

        $total = (clone $query)->count();

        $order = 'c.created_at desc, c.id desc';
        if ($sort === 'featured') {
            $order = 'c.is_featured desc, c.created_at desc, c.id desc';
        } elseif ($sort === 'price_asc') {
            $order = $baseExpr . ' * c.discount_rate asc, c.id desc';
        } elseif ($sort === 'price_desc') {
            $order = $baseExpr . ' * c.discount_rate desc, c.id desc';
        } elseif ($sort === 'new') {
            $order = 'c.created_at desc, c.id desc';
        }

        $rows = $query->field('c.id as clearance_id,c.goods_id,c.discount_rate,c.reason,c.condition_desc,c.defect_desc,c.after_sales,c.is_featured,c.is_enabled,c.is_show,c.allow_purchase,c.created_at as clearance_created_at,'
            . 'g.id,g.name,g.sku,g.price,g.highest_price,g.stock,g.moq,g.unit,g.bzs,g.bzdw,g.slider_image,g.logoimg,g.cate_id,g.brand_id,g.sales,g.collects,g.sub_name')
            ->orderRaw($order)
            ->page($page, $limit)
            ->select()
            ->toArray();
        $cateMap = [];
        $cateIds = array_values(array_unique(array_filter(array_map(function ($r) {
            return intval($r['cate_id'] ?? 0);
        }, $rows))));
        if ($cateIds) {
            $cateMap = Db::name('goods_cate')->whereIn('id', $cateIds)->column('name', 'id');
        }

        $out = [];
        foreach ($rows as $r) {
            $rate = (float) $r['discount_rate'];
            [$original, $quantityText] = self::basePrice($r);
            $clear = $original > 0 ? self::calc($original, $rate) : 0;

            $after = $r['after_sales'];
            if (is_string($after)) {
                $after = json_decode($after, true) ?: [];
            }
            $img = goods_display_img($r['logoimg'] ?? '', $r['slider_image'] ?? '');

            $out[] = [
                'id' => (int) $r['goods_id'],
                'clearance_id' => (int) $r['clearance_id'],
                'name' => $r['name'],
                'sku' => $r['sku'],
                'image' => $img,
                'cate_id' => (int) $r['cate_id'],
                'cate_name' => $cateMap[intval($r['cate_id'])] ?? '',
                'unit' => $r['unit'],
                'moq' => (int) $r['moq'],
                'stock' => (int) $r['stock'],
                'sold_out' => intval($r['stock']) <= 0,
                'allow_purchase' => intval($r['allow_purchase']),
                'discount_rate' => number_format($rate, 4, '.', ''),
                'discount_text' => self::discountText($rate),
                'original_price' => $original > 0 ? self::trimPrice($original) : '0',
                'clearance_price' => $original > 0 ? self::trimPrice($clear) : '0',
                'saved' => $original > 0 ? self::trimPrice($original - $clear) : '0',
                'quantity_text' => $original > 0 ? $quantityText : '',
                'is_featured' => intval($r['is_featured']),
                'reason' => (string) $r['reason'],
                'condition_desc' => (string) $r['condition_desc'],
                'defect_desc' => (string) $r['defect_desc'],
                'after_sales' => is_array($after) ? $after : [],
                'created_at' => (string) $r['clearance_created_at'],
            ];
        }

        // 分类筛选：清仓在售商品的一级分类聚合（最多 12 项）
        $cateAgg = Db::name('clearance')->alias('c')
            ->join('goods g', 'g.id = c.goods_id')
            ->join('goods_cate gc', 'gc.id = g.cate_id')
            ->whereNull('c.deleted_at')
            ->where('c.is_enabled', 1)
            ->where('c.is_show', 1)
            ->where('g.is_del', 2)
            ->where('g.is_show', 1)
            ->where('g.status', 2)
            ->field('IF(gc.pid = 0, gc.id, gc.pid) AS top_id, COUNT(*) AS num')
            ->group('top_id')
            ->limit(12)
            ->select()
            ->toArray();

        $cates = [];
        if ($cateAgg) {
            $topIds = array_map(function ($r) {
                return intval($r['top_id']);
            }, $cateAgg);
            $names = Db::name('goods_cate')->whereIn('id', $topIds)->column('name', 'id');
            foreach ($cateAgg as $r) {
                $pid = intval($r['top_id']);
                if ($pid <= 0) {
                    continue;
                }
                $cates[] = ['id' => $pid, 'name' => $names[$pid] ?? '', 'num' => (int) $r['num']];
            }
        }

        return [
            'list' => $out,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / $limit),
            'filters' => ['cates' => $cates],
        ];
    }
}
