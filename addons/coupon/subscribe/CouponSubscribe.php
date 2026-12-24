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

namespace addons\coupon\subscribe;

use addons\coupon\model\Coupon;
use addons\coupon\model\CouponReceiveLog;
use app\common\model\order\Order;
use think\facade\Db;
use think\facade\Log;

class CouponSubscribe
{
    /**
     * 优惠券折扣计算
     * @param $couponData
     * @return array
     */
    public function onCoupon($couponData) : array
    {
        try {

            $param = $couponData['param'];
            $userId = $couponData['userId'];
            $goods2Price = $couponData['goods2Price'];
            $totalPrice = $couponData['totalPrice'];

            $returnCouponInfo = [
                'code' => '',
                'name' => '',
                'couponAmount' => 0,
                'type' => 0, // 券的类型 1:通用券 2:商品券
                'goods_id' => [], // 关联的商品id
            ];

            if (empty($param['coupon'])) {
                return dataReturn(-10, 'success', $returnCouponInfo);
            }

            // 2:拼团订单 3:秒杀订单 4:砍价订单 不参与优惠券
            if ($param['orderType'] != 1) {
                return dataReturn(-10, 'success', $returnCouponInfo);
            }

            // 校验优惠券的合法性
            $couponReceivedModel = new CouponReceiveLog();
            $myCouponInfo = $couponReceivedModel->findOne([
                'code' => $param['coupon'],
                'user_id' => $userId,
                'status' => 1
            ])['data'];

            if (empty($myCouponInfo)) {
                return dataReturn(-10, 'success', $returnCouponInfo);
            }

            // 已过期
            if ($myCouponInfo['end_time'] < now()) {
                $couponReceivedModel->updateById([
                    'status' => 3,
                    'update_time' => now()
                ], $myCouponInfo['id']);

                return dataReturn(-10, 'success', $returnCouponInfo);
            }

            // 查询该优惠券的具体数据
            $couponModel = new Coupon();
            $couponInfo = $couponModel->with('goods')->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 2)->find();
            if (empty($couponInfo)) {
                return dataReturn(0, 'success', $returnCouponInfo);
            }
            $couponInfo = $couponInfo->toArray();

            $returnCouponInfo['code'] = $param['coupon'];
            $returnCouponInfo['name'] = $couponInfo['name'];
            $returnCouponInfo['type'] = $couponInfo['join_goods'];

            $goodsMap = array_column($couponInfo['goods'], 'goods_id');
            $inputGoods = array_column($param['goods'], 'goods_id');

            // 该券是否限制商品
            $returnCouponInfo['goods_id'] = $validGoods = array_intersect($inputGoods, $goodsMap);
            if ($couponInfo['join_goods'] == 2 && !empty($couponGoods)) {
                // 如果满足商品券条件，再去看门槛是否满足
                if ($couponInfo['is_threshold'] == 1) {
                    $canUse = false;
                    foreach ($validGoods as $v) {
                        if ($goods2Price[$v] > $couponInfo['threshold_amount']) {
                            $canUse = true;
                        }
                    }

                    // 如果均不满足门槛的话
                    if (!$canUse) {
                        return dataReturn(-10, 'success', $returnCouponInfo);
                    }
                }
            }

            // 是否满足使用门槛,判断金额的问题
            if ($couponInfo['is_threshold'] == 1 && ($couponInfo['threshold_amount'] > $totalPrice) ) {
                return dataReturn(-10, 'success', $couponInfo);
            }

            // 开始计算优惠券扣减金额
            if ($couponInfo['type'] == 1) {
                $returnCouponInfo['couponAmount'] = $couponInfo['amount']; // 抵扣金额
            } else {
                $coupon = round($totalPrice - $totalPrice * $couponInfo['discount'], 2);
                if ($couponInfo['max_discount_amount'] > 0 && $coupon > $couponInfo['max_discount_amount']) {
                    $returnCouponInfo['couponAmount'] = $couponInfo['max_discount_amount']; // 超过最大限额，则为最大限额
                } else {
                    $returnCouponInfo['couponAmount'] = $coupon;
                }
            }

        } catch (\Exception $e) {
            return dataReturn(-1, formatError($e), 0);
        }

        return dataReturn(0, 'success', $returnCouponInfo);
    }

    /**
     * 店铺券记录使用日志
     * @param $param
     * @return void
     */
    public function onCouponUsed($param) : void
    {
        $couponReceivedModel = new CouponReceiveLog();
        $myCouponInfo = $couponReceivedModel->findOne([
            'code' => $param['coupon'],
            'user_id' => $param['user_id'],
            'status' => 1
        ])['data'];

        if (!empty($myCouponInfo)) {
            $couponReceivedModel->updateById([
                'order_id' => $param['order_id'],
                'status' => 2,
                'used_time' => now(),
                'update_time' => now()
            ], $myCouponInfo['id']);

            // 累计使用数量
            Db::startTrans();
            try {

                $couponModel = new Coupon();
                $couponModel->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 2)->lock(true)->find();
                $couponModel->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 2)->inc('used_num', 1)->update();
                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
            }
        }
    }

    /**
     * 平台券记录使用日志
     * @param $param
     * @return void
     */
    public function onPlatformCouponUsed($param) : void
    {
        $couponReceivedModel = new CouponReceiveLog();
        $myCouponInfo = $couponReceivedModel->findOne([
            'code' => $param['coupon'],
            'user_id' => $param['user_id'],
            'status' => 1
        ])['data'];

        if (!empty($myCouponInfo)) {
            $couponReceivedModel->updateById([
                'order_id' => $param['order_id'],
                'status' => 2,
                'used_time' => now(),
                'update_time' => now()
            ], $myCouponInfo['id']);

            // 累计使用数量
            Db::startTrans();
            try {

                $couponModel = new Coupon();
                $couponModel->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 1)->lock(true)->find();
                $couponModel->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 1)->inc('used_num', 1)->update();
                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
            }
        }
    }

    /**
     * 取消使用店铺券
     * @param $param
     * @return void
     */
    public function onCouponCancel($param) : void
    {
        $receivedCouponModel = new CouponReceiveLog();
        $usedCoupon = $receivedCouponModel->findOne([
            'order_id' => $param['order_id'],
        ], 'id,coupon_id,end_time,order_id')['data'];
        if (!empty($usedCoupon)) {
            $receivedCouponModel->updateById([
                'order_id' => 0,
                'status' => (now() > $usedCoupon['end_time']) ? 3 : 1,
                'update_time' => now()
            ], $usedCoupon['id']);

            // 减少对应的使用
            Db::startTrans();
            try {

                $couponModel = new Coupon();
                $couponModel->where('id', $usedCoupon['coupon_id'])->where('coupon_type', 2)->lock(true)->find();
                $couponModel->where('id', $usedCoupon['coupon_id'])->where('coupon_type', 2)->dec('used_num')->update();

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                Log::error('处理店铺券取消出错了: ' . formatError($e));
            }
        }
    }

    /**
     * 取消使用平台券
     * @param $param
     * @return void
     */
    public function onPlatformCouponCancel($param): void
    {
        Db::startTrans();
        try {

            $receivedCouponModel = new CouponReceiveLog();
            // 看看平台券要退吗
            $orderModel = new Order();
            $orderInfo = $orderModel->field('original_id')->where('id', $param['order_id'])->find();
            $unRefundOrderNum = $orderModel->where('original_id', $orderInfo['original_id'])
                ->where('pay_status', '<>', 3)->where('pid', '<>', -1)->count('id');

            // 全部的订单都退了,退平台券
            if ($unRefundOrderNum == 0) {
                $info = $receivedCouponModel->field('id,coupon_id,end_time')->where('order_id', $orderInfo['original_id'])->find();

                $receivedCouponModel->updateById([
                    'order_id' => 0,
                    'status' => (now() > $info['end_time']) ? 3 : 1,
                    'update_time' => now()
                ], $info['id']);

                $platformModel = new Coupon();
                $platformModel->where('id', $info['coupon_id'])->where('coupon_type', 1)->lock(true)->find();
                $platformModel->where('id', $info['coupon_id'])->where('coupon_type', 1)->dec('used_num')->update();
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('处理平台券取消出错了: ' . formatError($e));
        }
    }
    /**
     * 获取商户的优惠券列表
     * @param $param
     * @return array
     */
    public function onSellerCouponList($param): array
    {
        $couponReceiveLogModel = new CouponReceiveLog();
        $list = $couponReceiveLogModel->field('code,seller_id,coupon_id,coupon_name name,start_time,end_time,status')->where([
            ['user_id', '=', $param['userId']],
            ['seller_id', '=', $param['sellerId']],
            ['type', '=', 1],
            ['status', '=', 1]
        ])->order('end_time asc')->select()->toArray();

        $couponIds = array_unique(array_column($list, 'coupon_id'));

        $couponModel = new Coupon();
        $couponList = $couponModel->whereIn('id', $couponIds)->with(['couponGoods'])->where('coupon_type', 2)->select()->toArray();
        $couponInfo = array_column($couponList, null, 'id');

        // 优惠券商品限制
        $couponGoodsLimit = [];
        foreach ($couponList as $vo) {
            if (!empty($vo['couponGoods'])) {
                foreach ($vo['couponGoods'] as $v) {
                    $couponGoodsLimit[$vo['id']][] = $v['goods_id'];
                }
            }
        }

        // 商品限制
        $goodsLimit = array_column($param['goodsList'], null, 'goods_id');

        // 查出因商品限制不可使用的优惠券
        $cannotUse = [];
        foreach ($couponGoodsLimit as $key => $vo) {

            $has = false;
            foreach ($vo as $v) {
                if (isset($goodsLimit[$v])) {
                    $has = true;
                    break;
                }
            }

            if (!$has) {
                $cannotUse[$key] = 1;
            }
        }

        // 删掉我手上不可使用的优惠券,补全优惠券信息
        foreach ($list as $key => $vo) {

            if (isset($cannotUse[$vo['coupon_id']])) {
                unset($list[$key]);
                continue;
            }

            $info = $couponInfo[$vo['coupon_id']];
            // 判断门槛
            if ($info['is_threshold'] == 1 && $param['orderAmount'] < $info['threshold_amount']) {
                unset($list[$key]);
                continue;
            }

            if (!empty($vo['start_time'])) {
                $list[$key]['start_time'] = date('Y-m-d', strtotime($vo['start_time']));
            }

            if (!empty($vo['end_time'])) {
                $list[$key]['end_time'] = date('Y-m-d', strtotime($vo['end_time']));
            }

            $list[$key]['type'] = $info['type'];
            $list[$key]['amount'] = $info['amount'];
            $list[$key]['max_receive_num'] = $info['max_receive_num'];
            $list[$key]['validity_type'] = $info['validity_type'];
            $list[$key]['receive_useful_day'] = $info['receive_useful_day'];
            $list[$key]['is_threshold'] = $info['is_threshold'];
            $list[$key]['threshold_amount'] = $info['threshold_amount'];
            $list[$key]['discount'] = $info['discount'];
        }

        return dataReturn(0, 'success', $list);
    }

    /**
     * 平台优惠券列表
     * @param $param
     * @return array
     */
    public function onPlatformCouponList($param): array
    {
        $param['orderAmount'] = array_sum($param['sellerAmount']);
        $couponReceiveLogModel = new CouponReceiveLog();
        $list = $couponReceiveLogModel->field('code,coupon_id,coupon_name name,start_time,end_time,status')->where([
            ['user_id', '=', $param['userId']],
            ['seller_id', '=', 0],
            ['type', '=', 2],
            ['status', '=', 1],
             ['end_time', '>', now()]
            
        ])->order('end_time asc')->select()->toArray();

        $couponIds = array_unique(array_column($list, 'coupon_id'));

        $couponModel = new Coupon();
        $couponList = $couponModel->whereIn('id', $couponIds)->with(['sellerType'])->where('coupon_type', 1)->select()->toArray();
        $couponInfo = array_column($couponList, null, 'id');

        // 优惠券商户类型限制
        $couponSellerTypeLimit = [];
        foreach ($couponList as $vo) {
            if (!empty($vo['sellerType'])) {
                foreach ($vo['sellerType'] as $v) {
                    $couponSellerTypeLimit[$vo['id']][] = $v['seller_type_id'];
                }
            }
        }

        // 查出因商户类型限制不可使用的优惠券
        $cannotUse = [];
        foreach ($couponSellerTypeLimit as $key => $vo) {

            $has = false;
            foreach ($vo as $v) {
                if (in_array($v, $param['sellerType'])) {
                    $has = true;
                    break;
                }
            }

            if (!$has) {
                $cannotUse[$key] = 1;
            }
        }

        // 删掉我手上不可使用的优惠券,补全优惠券信息
        foreach ($list as $key => $vo) {

            if (isset($cannotUse[$vo['coupon_id']])) {
                unset($list[$key]);
                continue;
            }

            $info = $couponInfo[$vo['coupon_id']];
            // 判断门槛
            if ($info['is_threshold'] == 1 && $param['orderAmount'] < $info['threshold_amount']) {
                unset($list[$key]);
                continue;
            }

            if (!empty($vo['start_time'])) {
                $list[$key]['start_time'] = date('Y-m-d', strtotime($vo['start_time']));
            }

            if (!empty($vo['end_time'])) {
                $list[$key]['end_time'] = date('Y-m-d', strtotime($vo['end_time']));
            }

            $list[$key]['type'] = $info['type'];
            $list[$key]['amount'] = $info['amount'];
            $list[$key]['max_receive_num'] = $info['max_receive_num'];
            $list[$key]['validity_type'] = $info['validity_type'];
            $list[$key]['receive_useful_day'] = $info['receive_useful_day'];
            $list[$key]['is_threshold'] = $info['is_threshold'];
            $list[$key]['threshold_amount'] = $info['threshold_amount'];
            $list[$key]['discount'] = $info['discount'];
        }

        return dataReturn(0, 'success', $list);
    }

    /**
     * 平台有优惠券折扣
     * @param $param
     * @return array
     */
    public function onPlatformDiscount($param): array
    {
        $param['orderAmount'] = array_sum($param['sellerAmount']);
        $returnCouponInfo = [
            'discount' => 0,
            'seller_settle' => []
        ];

        if (empty($param['coupon'])) {
            return dataReturn(-10, 'success', $returnCouponInfo);
        }

        // 2:拼团订单 3:秒杀订单 4:砍价订单 不参与优惠券
        if ($param['orderType'] != 1) {
            return dataReturn(-10, 'success', $returnCouponInfo);
        }

        // 校验优惠券的合法性
        $couponReceivedModel = new CouponReceiveLog();
        $myCouponInfo = $couponReceivedModel->findOne([
            'code' => $param['coupon'],
            'user_id' => $param['userId'],
            'status' => 1
        ])['data'];

        if (empty($myCouponInfo)) {
            return dataReturn(-11, 'success', $returnCouponInfo);
        }

        // 已过期
        if ($myCouponInfo['end_time'] < now()) {
            $couponReceivedModel->updateById([
                'status' => 3,
                'update_time' => now()
            ], $myCouponInfo['id']);

            return dataReturn(-12, 'success', $returnCouponInfo);
        }

        // 查询该优惠券的具体数据
        $couponModel = new Coupon();
        $couponInfo = $couponModel->with(['sellerType'])->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 1)->find();
        if (empty($couponInfo)) {
            return dataReturn(-13, 'success', $returnCouponInfo);
        }
        $couponInfo = $couponInfo->toArray();

        // 该优惠券是否有商户类型限制
        if (!empty($couponInfo['sellerType'])) {
            $couponSellerTypeLimit = array_values(array_column($couponInfo['sellerType'], 'seller_type_id'));
            if (!empty(array_intersect($param['sellerType'], $couponSellerTypeLimit))){
                return dataReturn(-14, 'success', $returnCouponInfo);
            }
        }

        // 是否满足使用门槛,判断金额的问题
        if ($couponInfo['is_threshold'] == 1 && ($couponInfo['threshold_amount'] > $param['orderAmount']) ) {
            return dataReturn(-15, 'success', $returnCouponInfo);
        }

        // 开始计算优惠券扣减金额
        if ($couponInfo['type'] == 1) {
            $returnCouponInfo['discount'] = $couponInfo['amount']; // 抵扣金额
        } else {
            $coupon = round($param['orderAmount'] - $param['orderAmount'] * $couponInfo['discount'], 2);
            if ($couponInfo['max_discount_amount'] > 0 && $coupon > $couponInfo['max_discount_amount']) {
                $returnCouponInfo['discount'] = $couponInfo['max_discount_amount']; // 超过最大限额，则为最大限额
            } else {
                $returnCouponInfo['discount'] = $coupon;
            }
        }

        // 计算商户结余结算金额
        $leftAmount = ((100 - $couponInfo['share_percent']) / 100) * $returnCouponInfo['discount'];
        $sellerPlatformLeftAmount  = [];
        foreach ($param['sellerAmount'] as $key => $vo) {
            $percent = $vo / $param['orderAmount'];
            $sellerPlatformLeftAmount[$key] = round($percent * $leftAmount, 2);
        }
        $returnCouponInfo['seller_settle'] = $sellerPlatformLeftAmount;

        return dataReturn(0, 'success', $returnCouponInfo);
    }
}