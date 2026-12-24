<?php
// +----------------------------------------------------------------------
// | 商品多规格 SKU 访问层
// |
// | 规格数据已从独立表 sp_goods_rule_extend 并入 sp_goods.skus（JSON 数组）。
// | 数组元素形如：
// |   {"id":0,"sku":"红色※XL","price":"9.90","cost_price":"","original_price":"",
// |    "stock":100,"sales":3,"weight":0,"volume":0,"bar_code":"","spu":"","image":""}
// |
// | id 缺省时以数组下标代替（历史表为空，尚无真实数据）。
// | 详见 docs/db/README.md
// +----------------------------------------------------------------------
namespace app\common\service;

use think\facade\Db;

class GoodsSkuService
{
    /** 解码 skus 列 */
    public static function decode($json): array
    {
        if (empty($json)) {
            return [];
        }
        $arr = is_array($json) ? $json : json_decode((string) $json, true);
        return is_array($arr) ? $arr : [];
    }

    /** 取单个商品的全部规格 */
    public static function listByGoods(int $goodsId): array
    {
        if ($goodsId <= 0) {
            return [];
        }
        return self::decode(Db::name('goods')->where('id', $goodsId)->value('skus'));
    }

    /** 批量：goods_id => 规格数组 */
    public static function listByGoodsIds(array $goodsIds): array
    {
        $goodsIds = array_values(array_filter(array_map('intval', $goodsIds)));
        if (empty($goodsIds)) {
            return [];
        }
        $rows = Db::name('goods')->whereIn('id', $goodsIds)->field('id,skus')->select()->toArray();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = self::decode($r['skus']);
        }
        return $map;
    }

    /** 按规格 id（缺省为下标）取一条 */
    public static function findById(int $goodsId, int $ruleId): ?array
    {
        foreach (self::listByGoods($goodsId) as $i => $item) {
            if ((int) ($item['id'] ?? $i) === $ruleId) {
                return $item;
            }
        }
        return null;
    }

    /** 按规格串（sku）取一条 */
    public static function findBySku(int $goodsId, string $sku): ?array
    {
        foreach (self::listByGoods($goodsId) as $item) {
            if ((string) ($item['sku'] ?? '') === $sku) {
                return $item;
            }
        }
        return null;
    }

    /** 批量：goods_id => [规格id,...] */
    public static function idMapByGoodsIds(array $goodsIds): array
    {
        $map = [];
        foreach (self::listByGoodsIds($goodsIds) as $gid => $list) {
            foreach ($list as $i => $item) {
                $map[$gid][] = (int) ($item['id'] ?? $i);
            }
        }
        return $map;
    }

    /**
     * 增减某个规格的库存/销量（必须在事务内调用）。
     * 返回 false 表示商品或规格不存在。
     */
    public static function adjustStock(int $goodsId, int $ruleId, int $stockDelta, int $salesDelta): bool
    {
        if ($goodsId <= 0) {
            return false;
        }
        $row = Db::name('goods')->where('id', $goodsId)->lock(true)->find();
        if (empty($row)) {
            return false;
        }
        $list = self::decode($row['skus']);
        if (empty($list)) {
            return false;
        }
        $changed = false;
        foreach ($list as $i => &$item) {
            if ((int) ($item['id'] ?? $i) === $ruleId) {
                $item['stock'] = (int) ($item['stock'] ?? 0) + $stockDelta;
                $item['sales'] = (int) ($item['sales'] ?? 0) + $salesDelta;
                $changed = true;
                break;
            }
        }
        unset($item);
        if (!$changed) {
            return false;
        }
        Db::name('goods')->where('id', $goodsId)
            ->update(['skus' => json_encode($list, JSON_UNESCAPED_UNICODE)]);
        return true;
    }
}
