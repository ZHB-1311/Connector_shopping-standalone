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

            // 运费券不能当商品券用：只允许由运费券服务按运费抵扣
            if (intval($couponInfo['is_freight'] ?? 0) === 1) {
                $returnCouponInfo['name'] = $couponInfo['name'];
                return dataReturn(-10, 'success', $returnCouponInfo);
            }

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

            // 开始计算优惠券扣减金额（抵扣不超过订单金额，避免实付出现负数）
            if ($couponInfo['type'] == 1) {
                $returnCouponInfo['couponAmount'] = min($couponInfo['amount'], $totalPrice); // 抵扣金额
            } else {
                $coupon = round($totalPrice - $totalPrice * $couponInfo['discount'], 2);
                if ($couponInfo['max_discount_amount'] > 0 && $coupon > $couponInfo['max_discount_amount']) {
                    $returnCouponInfo['couponAmount'] = min($couponInfo['max_discount_amount'], $totalPrice); // 超过最大限额，则为最大限额
                } else {
                    $returnCouponInfo['couponAmount'] = min($coupon, $totalPrice);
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
        // 运费券必须走独立的 FreightCouponUsed 事件，不能误当普通平台券核销
        if (!empty($myCouponInfo)) {
            $couponRow = (new Coupon())->where('id', $myCouponInfo['coupon_id'])->field('is_freight')->find();
            if (!empty($couponRow) && intval($couponRow['is_freight']) === 1) {
                return;
            }
        }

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
     * 运费券使用日志（独立事件，避免被当成商品平台券核销/结算）
     */
    public function onFreightCouponUsed($param) : void
    {
        $couponReceivedModel = new CouponReceiveLog();
        $myCouponInfo = $couponReceivedModel->findOne([
            'code' => $param['coupon'] ?? '',
            'user_id' => $param['user_id'] ?? 0,
            'status' => 1
        ], 'id,coupon_id')['data'];
        if (empty($myCouponInfo)) {
            return;
        }
        // 仅运费券允许走此事件
        $couponRow = (new Coupon())->where('id', $myCouponInfo['coupon_id'])->field('is_freight')->find();
        if (empty($couponRow) || intval($couponRow['is_freight']) !== 1) {
            return;
        }
        $couponReceivedModel->updateById([
            'order_id' => $param['order_id'] ?? 0,
            'status' => 2,
            'used_time' => now(),
            'update_time' => now()
        ], $myCouponInfo['id']);
        try {
            Db::startTrans();
            $couponModel = new Coupon();
            $couponModel->where('id', $myCouponInfo['coupon_id'])->where('is_freight', 1)->lock(true)->find();
            $couponModel->where('id', $myCouponInfo['coupon_id'])->where('is_freight', 1)->inc('used_num', 1)->update();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
        }
    }

    /**
     * 运费券取消退回（订单全额退款/取消时，未过期退回，已过期置过期）
     */
    public function onFreightCouponCancel($param) : void
    {
        $couponReceivedModel = new CouponReceiveLog();
        // 运费券靠 is_freight=1 识别，领取记录 type 可能是 1（线上）或 2，故不按 type 过滤
        $where = [
            'order_id' => $param['order_id'] ?? 0,
        ];
        if (!empty($param['coupon'])) {
            $where['code'] = $param['coupon'];
        }
        if (!empty($param['user_id'])) {
            $where['user_id'] = $param['user_id'];
        }
        $usedCoupon = $couponReceivedModel->findOne($where, 'id,coupon_id,end_time')['data'];
        if (empty($usedCoupon)) {
            return;
        }
        $couponReceivedModel->updateById([
            'order_id' => 0,
            'status' => (now() > $usedCoupon['end_time']) ? 3 : 1,
            'update_time' => now()
        ], $usedCoupon['id']);
        try {
            Db::startTrans();
            $couponModel = new Coupon();
            $couponModel->where('id', $usedCoupon['coupon_id'])->where('is_freight', 1)->lock(true)->find();
            $couponModel->where('id', $usedCoupon['coupon_id'])->where('is_freight', 1)->dec('used_num')->update();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('运费券退回出错: ' . formatError($e));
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
                // 平台券与运费券可同单叠加，退还时排除运费券记录，避免误退
                $freightIds = (new Coupon())->where('is_freight', 1)->column('id');
                $cancelQuery = $receivedCouponModel->field('id,coupon_id,end_time')->where('order_id', $orderInfo['original_id']);
                if (!empty($freightIds)) {
                    $cancelQuery->where('coupon_id', 'not in', $freightIds);
                }
                $info = $cancelQuery->find();
                if (!empty($info)) {
                    $receivedCouponModel->updateById([
                        'order_id' => 0,
                        'status' => (now() > $info['end_time']) ? 3 : 1,
                        'update_time' => now()
                    ], $info['id']);

                    $platformModel = new Coupon();
                    $platformModel->where('id', $info['coupon_id'])->where('coupon_type', 1)->lock(true)->find();
                    $platformModel->where('id', $info['coupon_id'])->where('coupon_type', 1)->dec('used_num')->update();
                }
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
        // 领取记录 type 兼容 1/2，平台券身份由 sp_coupon.coupon_type=1 保证
        $list = $couponReceiveLogModel->field('code,coupon_id,coupon_name name,start_time,end_time,status')->where([
            ['user_id', '=', $param['userId']],
            ['status', '=', 1],
            ['end_time', '>', now()],
        ])->whereIn('type', [1, 2])->order('end_time asc')->select()->toArray();

        $couponIds = array_unique(array_column($list, 'coupon_id'));

        $couponModel = new Coupon();
        // 平台券恒为全场券(use_type=1)，且线上库无 sp_coupon_use_type 表，不能预加载 sellerType 关联，否则直接 SQL 报错
        $couponList = $couponModel->whereIn('id', $couponIds)->where('coupon_type', 1)->select()->toArray();
        // 只保留未作废/未过期、且固定有效期已开始未结束的平台券
        $couponList = array_values(array_filter($couponList, function ($vo) {
            if (in_array(intval($vo['status'] ?? 1), [2, 3], true)) {
                return false;
            }
            if (intval($vo['validity_type'] ?? 1) === 1) {
                if (!empty($vo['start_time']) && strtotime($vo['start_time']) > time()) {
                    return false;
                }
                if (!empty($vo['end_time']) && strtotime($vo['end_time']) < time()) {
                    return false;
                }
            }
            return true;
        }));
        $couponInfo = array_column($couponList, null, 'id');

        // 运费券是运费专用的平台券，不出现在商品券可选列表里
        $couponList = array_values(array_filter($couponList, function ($vo) {
            return intval($vo['is_freight'] ?? 0) !== 1;
        }));
        $couponIds = array_unique(array_column($couponList, 'id'));
        $list = array_values(array_filter($list, function ($vo) use ($couponIds) {
            return in_array($vo['coupon_id'], $couponIds, true);
        }));

        // 平台券恒为全场券(use_type=1)，无商户类型限制，原 sellerType 过滤逻辑随 sp_coupon_use_type 表缺失一并移除

        // 补全优惠券信息
        foreach ($list as $key => $vo) {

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
        // 平台券恒为全场券(use_type=1)，且线上库无 sp_coupon_use_type 表，不能预加载 sellerType 关联
        $couponInfo = $couponModel->where('id', $myCouponInfo['coupon_id'])->where('coupon_type', 1)->find();
        if (empty($couponInfo)) {
            return dataReturn(-13, 'success', $returnCouponInfo);
        }
        $couponInfo = $couponInfo->toArray();

        // 券已作废/过期或不在固定有效期内，不允许参与计价
        if (in_array(intval($couponInfo['status'] ?? 1), [2, 3], true)) {
            return dataReturn(-17, 'success', $returnCouponInfo);
        }
        if (intval($couponInfo['validity_type'] ?? 1) === 1) {
            if (!empty($couponInfo['start_time']) && strtotime($couponInfo['start_time']) > time()) {
                return dataReturn(-17, 'success', $returnCouponInfo);
            }
            if (!empty($couponInfo['end_time']) && strtotime($couponInfo['end_time']) < time()) {
                return dataReturn(-17, 'success', $returnCouponInfo);
            }
        }

        // 运费券不走商品满减逻辑，由 FreightCouponService 在运费阶段抵扣
        if (intval($couponInfo['is_freight'] ?? 0) === 1) {
            return dataReturn(-16, 'success', $returnCouponInfo);
        }

        // 平台券恒为全场券(use_type=1)，不再按商户类型限制拦截（原逻辑既依赖缺失的 sp_coupon_use_type 表，条件方向也反了）

        // 是否满足使用门槛,判断金额的问题
        if ($couponInfo['is_threshold'] == 1 && ($couponInfo['threshold_amount'] > $param['orderAmount']) ) {
            return dataReturn(-15, 'success', $returnCouponInfo);
        }

        // 开始计算优惠券扣减金额（抵扣不超过订单金额，避免实付为负导致负数订单/除零）
        if ($couponInfo['type'] == 1) {
            $returnCouponInfo['discount'] = min($couponInfo['amount'], $param['orderAmount']); // 抵扣金额
        } else {
            $coupon = round($param['orderAmount'] - $param['orderAmount'] * $couponInfo['discount'], 2);
            if ($couponInfo['max_discount_amount'] > 0 && $coupon > $couponInfo['max_discount_amount']) {
                $returnCouponInfo['discount'] = min($couponInfo['max_discount_amount'], $param['orderAmount']); // 超过最大限额，则为最大限额
            } else {
                $returnCouponInfo['discount'] = min($coupon, $param['orderAmount']);
            }
        }

        // 计算商户结余结算金额
        $leftAmount = ((100 - $couponInfo['share_percent']) / 100) * $returnCouponInfo['discount'];
        $sellerPlatformLeftAmount  = [];
        foreach ($param['sellerAmount'] as $key => $vo) {
            // 订单金额为 0 时无法按占比分摊，直接记 0，避免除零异常
            $percent = $param['orderAmount'] > 0 ? $vo / $param['orderAmount'] : 0;
            $sellerPlatformLeftAmount[$key] = round($percent * $leftAmount, 2);
        }
        $returnCouponInfo['seller_settle'] = $sellerPlatformLeftAmount;

        return dataReturn(0, 'success', $returnCouponInfo);
    }
}