<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------

namespace strategy\stock\impl;

use app\common\model\goods\Goods;
use app\common\service\GoodsSkuService;
use app\common\model\order\Order;
use app\common\model\order\OrderItem;
use strategy\stock\StockInterface;

class ComOrderStockImpl implements StockInterface
{
    public function dealStockAndSales($param)
    {
        $stockNotEnough = false;

        // 明细合并在各订单的 details JSON 列
        $buyGoodsList = [];
        $orders = (new Order())->whereIn('id', $param['orderIds'])->field('id,details')->select();
        foreach ($orders as $o) {
            foreach (OrderItem::hydrate($o->getData('details')) as $vo) {
                $buyGoodsList[] = $vo;
            }
        }
        $goods2Num = [];
        $goods2Rule = [];
        $rule2Num = [];
        foreach ($buyGoodsList as $vo) {
            $goods2Num[$vo['goods_id']] = $vo['cart_num'];
            $goods2Rule[$vo['goods_id']][] = $vo['rule_id'];
            $rule2Num[$vo['rule_id']] = $vo['cart_num'];
        }

        $goodsModel = new Goods();
        $goodsList = $goodsModel->field('id,sales,spec,stock')->whereIn('id', array_keys($goods2Num))->select();
        foreach ($goodsList as $vo) {
            // 单规格
            if ($vo['spec'] == 1) {

                if ($vo['stock'] < $goods2Num[$vo['id']]) {
                    $stockNotEnough = true;
                    break;
                } else {
                    $goodsModel->where('id', $vo['id'])->update([
                        'stock' => $vo['stock'] - $goods2Num[$vo['id']],
                        'sales' => $vo['sales'] + $goods2Num[$vo['id']],
                        'update_time' => now()
                    ]);
                }
            } else { // 多规格（规格已并入 sp_goods.skus）

                $skuMap = [];
                foreach (GoodsSkuService::listByGoods((int) $vo['id']) as $i => $item) {
                    $skuMap[(int) ($item['id'] ?? $i)] = $item;
                }

                $totalSale = 0;
                foreach ($goods2Rule[$vo['id']] as $ruleId) {
                    $ruleId = (int) $ruleId;
                    if (!isset($skuMap[$ruleId], $rule2Num[$ruleId])) {
                        continue;
                    }

                    $totalSale += $rule2Num[$ruleId];

                    if ($skuMap[$ruleId]['stock'] < $rule2Num[$ruleId]) {
                        $stockNotEnough = true;
                        break;
                    } else {
                        GoodsSkuService::adjustStock((int) $vo['id'], $ruleId,
                            -$rule2Num[$ruleId], $rule2Num[$ruleId]);
                    }
                }

                $goodsModel->where('id', $vo['id'])->update([
                    'stock' => $vo['stock'] - $totalSale,
                    'sales' => $vo['sales'] + $totalSale,
                    'update_time' => now()
                ]);
            }
        }

        return $stockNotEnough;
    }
}