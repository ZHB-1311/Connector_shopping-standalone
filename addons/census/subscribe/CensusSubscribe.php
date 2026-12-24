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
namespace addons\census\subscribe;

use addons\census\model\CensusGoods;
use addons\census\model\CensusGoodsDetail;
use app\common\model\goods\Goods;
use app\common\model\order\OrderRefund;
use app\common\model\user\UserPv;
use app\common\service\GoodsSkuService;

class CensusSubscribe
{
    /**
     * 商品浏览
     * @param $param
     * @return array
     */
    public function onGoodsVisit($param) : array
    {
        try {
            // 该用户该用户今日是否访问过
            $userPvModel = new UserPv();
            $censusGoodsModel = new CensusGoods();
            $censusGoodsDetailModel = new CensusGoodsDetail();

            $userInfo = $param['userInfo'];
            $hasVisitor = $userPvModel->field('id,ip')->where('user_id', $userInfo['id'])
                ->where('goods_id', $param['goods_id'])->where('date', date('Y-m-d'))->find();
            // 锁定商户
            $goodsInfo = (new Goods())->field('seller_id')->where(['id' => $param['goods_id']])->find();

            // 今日未访问过
            if (empty($hasVisitor)) {
                $userPvModel->insert([
                    'ip' => $param['ip'],
                    'seller_id' => $goodsInfo['seller_id'],
                    'goods_id' => $param['goods_id'],
                    'user_agent' => $param['user_agent'],
                    'user_id' => $userInfo['id'],
                    'user_name' => $userInfo['name'],
                    'visitor' => 2,
                    'count' => 1,
                    'date' => date('Y-m-d'),
                    'create_time' => now()
                ]);
            } else { // 今日访问过了
                $userPvModel->where('id', $hasVisitor['id'])->inc('count', 1)->update([
                    'user_agent' => $param['user_agent'],
                    'update_time' => now()
                ]);
            }

            $today = date('Y-m-d');
            $has = $censusGoodsModel->field('id')->where('census_date', $today)
                ->where('seller_id', $goodsInfo['seller_id'])->find();
            if (empty($has)) {
                $censusGoodsModel->insert([
                    'seller_id' => $goodsInfo['seller_id'],
                    'goods_views' => 1,
                    'visitor_num' => 1,
                    'census_date' => $today,
                    'create_time' => now()
                ]);
            } else {
                $censusGoodsModel->where('id', $has['id'])->where('seller_id', $goodsInfo['seller_id'])
                    ->inc('goods_views', 1)->inc('visitor_num', 1)->update([
                        'update_time' => now()
                    ]);
            }

            $has = $censusGoodsDetailModel->field('id')->where('census_date', $today)
                ->where('seller_id', $goodsInfo['seller_id'])
                ->where('goods_id', $param['goods_id'])->find();
            if (empty($has)) {
                $censusGoodsDetailModel->insert([
                    'seller_id' => $goodsInfo['seller_id'],
                    'goods_id' => $param['goods_id'],
                    'goods_name' => $param['goods_name'],
                    'views' => 1,
                    'visitor_num' => 1,
                    'census_date' => $today,
                    'create_time' => now()
                ]);
            } else {
                $censusGoodsDetailModel->where('id', $has['id'])
                    ->where('seller_id', $goodsInfo['seller_id'])
                    ->inc('views', 1)->inc('visitor_num', 1)->update([
                        'update_time' => now()
                    ]);
            }
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 商品下单
     * @param $param
     * @return array
     */
    public function onGoodsOrder($param) : array
    {
        try {

            $orderDetailList = $param['order_data'];

            $sellerGoods = [];
            $sellerGoodsDetail = [];
            foreach ($orderDetailList as $vo) {
                $sellerGoodsDetail[$vo['seller_id']][] = [
                    'goods_id' => $vo['goods_id'],
                    'name' => $vo['goods_name']
                ];

                if (isset($sellerGoods[$vo['seller_id']])) {
                    $sellerGoods[$vo['seller_id']] += 1;
                } else {
                    $sellerGoods[$vo['seller_id']] = 1;
                }
            }
            $today = date('Y-m-d');

            $censusGoodsModel = new CensusGoods();
            foreach ($sellerGoods as $sellerId => $num) {

                $has = $censusGoodsModel->field('id')->where('census_date', $today)->where('seller_id', $sellerId)->find();
                if (empty($has)) {
                    $censusGoodsModel->insert([
                        'seller_id' => $sellerId,
                        'order_num' => $num,
                        'census_date' => $today,
                        'create_time' => now()
                    ]);
                } else {
                    $censusGoodsModel->where('census_date', $today)->where('seller_id', $sellerId)
                        ->inc('order_num', $num)->update();
                }
            }

            $censusGoodsDetailModel = new CensusGoodsDetail();
            foreach ($sellerGoodsDetail as $sellerId => $val) {
                foreach ($val as $vo) {
                    $has = $censusGoodsDetailModel->field('id')->where('census_date', $today)->where('seller_id', $sellerId)
                        ->where('goods_id', $vo['goods_id'])->find();

                    if (empty($has)) {
                        $censusGoodsDetailModel->insert([
                            'seller_id' => $sellerId,
                            'goods_id' => $vo['goods_id'],
                            'goods_name' => $vo['name'],
                            'census_date' => $today,
                            'order_num' => 1,
                            'create_time' => now()
                        ]);
                    } else {
                        $censusGoodsDetailModel->where('census_date', $today)->where('goods_id', $vo['goods_id'])
                            ->where('seller_id', $sellerId)
                            ->inc('order_num', 1)->update([
                                'update_time' => now()
                            ]);
                    }
                }
            }
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 商品支付
     * @param $param
     * @return array
     */
    public function onGoodsPay($param) : array
    {
        try {

            $today = date('Y-m-d');
            $censusGoodsModel = new CensusGoods();
            $censusGoodsDetailModel = new CensusGoodsDetail();
            $goodsModel = new Goods();
            $sellerId = $param['seller_id'];

            $orderInfo = [];
            $orderDetailList = [];
            $orderInfo['pay_amount'] = $param['pay_price'];

            $costAmount = 0;
            foreach ($param['detail'] as $vo) {

                // 单规格
                if ($vo['rule_id'] == 0) {
                    $costPrice = $goodsModel->field('cost_price')->where('id', $vo['goods_id'])->find()->cost_price;
                } else { // 多规格
                    $ruleInfo = GoodsSkuService::findById((int) $vo['goods_id'], (int) $vo['rule_id']);
                    $costPrice = $ruleInfo['cost_price'] ?? 0;
                }
                
              // if(!$costPrice){
                  $costPrice = 1; 
            //   }

                $goodsCost = $costPrice * $vo['cart_num'];
                $payAmount = $vo['price'] * $vo['cart_num'] - $vo['coupon_amount'] - $vo['vip_discount'];

                $orderDetailList[$vo['goods_id']]['seller_id'] = $vo['seller_id'];
                $orderDetailList[$vo['goods_id']]['pay_num'] = 1;

                if (isset($orderDetailList[$vo['goods_id']]['cost_amount'])) {
                    $orderDetailList[$vo['goods_id']]['cost_amount'] += $costPrice;
                    $orderDetailList[$vo['goods_id']]['pay_amount'] += $payAmount;
                } else {
                    $orderDetailList[$vo['goods_id']]['cost_amount'] = $costPrice;
                    $orderDetailList[$vo['goods_id']]['pay_amount'] = $payAmount;
                }

                $costAmount += $goodsCost;
            }

            $orderInfo['cost_amount'] = $costAmount;

            // 订单总体统计
            $info = $censusGoodsModel->field('visitor_num,pay_num')->where('seller_id', $sellerId)
                ->where('census_date', $today)->find();
            if (empty($info)) {
                $payRatio = 1;
            } else {
                $payRatio = ($info['visitor_num'] == 0) ? 0 : round(($info['pay_num'] + 1) / $info['visitor_num'], 2);
            }

            if (empty($info)) {
                $censusGoodsModel->insert([
                    'seller_id' => $sellerId,
                    'pay_num' => 1,
                    'pay_amount' => $orderInfo['pay_amount'],
                    'cost_amount' => round($orderInfo['cost_amount'], 2),
                    'visitor_pay_ratio' => $payRatio,
                    'census_date' => $today,
                    'create_time' => now()
                ]);
            } else {

                $censusGoodsModel->where('census_date', $today)
                    ->where('seller_id', $sellerId)
                    ->inc('pay_num', 1)
                    ->inc('pay_amount', $orderInfo['pay_amount'])
                    ->inc('cost_amount', round($orderInfo['cost_amount'], 2))
                    ->update([
                        'visitor_pay_ratio' => $payRatio,
                        'update_time' => now()
                    ]);
            }

            // 订单详情统计
            foreach ($orderDetailList as $goodsId => $vo) {
                $info = $censusGoodsDetailModel->field('pay_num,visitor_num,pay_amount,cost_amount')
                    ->where('seller_id', $sellerId)
                    ->where('census_date', $today)
                    ->where('goods_id', $goodsId)->find();
                if (empty($info)) {
                    $payRatio = 1;
                } else {
                    $payRatio = ($info['visitor_num'] == 0 ) ? 0 : round(($info['pay_num'] + 1) / $info['visitor_num'], 2);
                }

                if (empty($info)) {
                    $grossMargin = ($vo['pay_amount'] == 0) ? 0 : round(($vo['pay_amount'] - $vo['cost_amount']) / $vo['pay_amount'], 2);
                    $censusGoodsDetailModel->insert([
                        'seller_id' => $sellerId,
                        'goods_id' => $goodsId,
                        'goods_name' => $vo['goods_name'],
                        'pay_num' => 1,
                        'pay_amount' => $vo['pay_amount'],
                        'cost_amount' => $vo['cost_amount'],
                        'gross_margin' => $grossMargin,
                        'visitor_pay_ratio' => $payRatio,
                        'census_date' => $today,
                        'create_time' => now()
                    ]);
                } else {

                    $grossMargin = round((($vo['pay_amount'] + $info['pay_amount']) - ($vo['cost_amount'] + $info['cost_amount']))
                        / ($vo['pay_amount'] + $info['pay_amount']), 2);
                    $censusGoodsDetailModel->where('census_date', $today)->where('goods_id', $goodsId)
                        ->where('seller_id', $sellerId)
                        ->inc('pay_num', 1)
                        ->inc('pay_amount', $vo['pay_amount'])
                        ->update([
                            'gross_margin' => $grossMargin,
                            'visitor_pay_ratio' => $payRatio,
                            'update_time' => now()
                        ]);
                }
            }

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage() . $e->getFile() . $e->getLine(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 商品退款
     * @param $param
     * @return array
     */
    public function onGoodsRefund($param) : array
    {
        try {

            $censusGoodsModel = new CensusGoods();
            $today = date('Y-m-d');
            $refundInfo = (new OrderRefund())->field('id,seller_id,refund_num,refund_price')->where('id', $param['id'])->find();

            $has = $censusGoodsModel->field('id')->where('census_date', $today)->where('seller_id', $refundInfo['seller_id'])->find();
            if (empty($has)) {
                $censusGoodsModel->insert([
                    'seller_id' => $refundInfo['seller_id'],
                    'refund_num' => $refundInfo['refund_num'],
                    'refund_amount' => $refundInfo['refund_price'],
                    'census_date' => $today,
                    'create_time' => now()
                ]);
            } else {
                $censusGoodsModel->where('id', $has['id'])->inc('refund_num', $refundInfo['refund_num'])
                    ->inc('refund_amount', $refundInfo['refund_price'])->update([
                        'update_time' => now()
                    ]);
            }
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 商品加购
     * @param $param
     * @return array
     */
    public function onAddCartNum($param) : array
    {
        try {

            // 锁定商户
            $goodsInfo = (new Goods())->field('seller_id')->where(['id' => $param['goods_id']])->find();

            $censusGoodsModel = new CensusGoods();
            $censusGoodsDetailModel = new CensusGoodsDetail();
            $today = date('Y-m-d');

            $has = $censusGoodsModel->field('id')->where('seller_id', $goodsInfo['seller_id'])->where('census_date', $today)->find();
            if (empty($has)) {
                $censusGoodsModel->insert([
                    'seller_id' => $goodsInfo['seller_id'],
                    'add_cart_num' => 1,
                    'census_date' => $today,
                    'create_time' => now()
                ]);
            } else {
                $censusGoodsModel->where('census_date', $today)->where('seller_id', $goodsInfo['seller_id'])
                    ->inc('add_cart_num', 1)->update([
                    'update_time' => now()
                ]);
            }

            $has = $censusGoodsDetailModel->field('id')->where('seller_id', $goodsInfo['seller_id'])
                ->where('census_date', $today)->where('goods_id', $param['goods_id'])->find();
            if (empty($has)) {
                $censusGoodsDetailModel->insert([
                    'seller_id' => $goodsInfo['seller_id'],
                    'goods_id' => $param['goods_id'],
                    'goods_name' => $param['goods_name'],
                    'census_date' => $today,
                    'add_cart_num' => 1,
                    'create_time' => now()
                ]);
            } else {
                $censusGoodsDetailModel->where('census_date', $today)->where('seller_id', $goodsInfo['seller_id'])
                    ->where('goods_id', $param['goods_id'])->inc('add_cart_num', 1)->update([
                        'update_time' => now()
                    ]);
            }
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 商品收藏
     * @param $param
     * @return array
     */
    public function onGoodsCollect($param) : array
    {
        try {
            // 锁定商户
            $goodsInfo = (new Goods())->field('seller_id')->where(['id' => $param['goods_id']])->find();

            $censusGoodsDetailModel = new CensusGoodsDetail();
            $today = date('Y-m-d');

            $has = $censusGoodsDetailModel->field('id')->where('census_date', $today)->where('seller_id', $goodsInfo['seller_id'])
                ->where('goods_id', $param['goods_id'])->find();
            if (empty($has)) {
                $censusGoodsDetailModel->insert([
                    'seller_id' => $goodsInfo['seller_id'],
                    'goods_id' => $param['goods_id'],
                    'goods_name' => $param['goods_name'],
                    'census_date' => $today,
                    'collection_num' => 1,
                    'create_time' => now()
                ]);
            } else {
                $censusGoodsDetailModel->where('census_date', $today)->where('seller_id', $goodsInfo['seller_id'])
                    ->where('goods_id', $param['goods_id'])->inc('collection_num', 1)->update([
                        'update_time' => now()
                    ]);
            }

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }
}