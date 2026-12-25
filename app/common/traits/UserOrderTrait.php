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
namespace app\common\traits;

use app\common\model\order\Order;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderRefund;
use app\common\traits\OrderItemsHelper;
use strategy\pay\PayProvider;
use think\facade\Db;

trait UserOrderTrait
{
    use OrderItemsHelper;

    /**
     * 处理再次支付
     * @param array $param
     * @param $orderInfo
     * @param Order $orderModel
     * @param int $userId
     * @return array
     */
    private function dealGoPay(array $param, $orderInfo, Order $orderModel, int $userId): array
    {
        $payOrderNo = makeOrderNo('P');
        $config = getConfByType('base');
        // 兼容两种入参：PC/移动端详情页传 'wechat_pay' 等类型名，
        // 订单列表页传数字 1/2/3；统一算出写库用的数字 ID 和策略用的类型名，
        // 否则 new PayProvider(数字) 匹配不到分支会导致 strategy 为 null。
        $payType2Id = config('pay.pay_type');
        $payId2Type = config('pay.pay_id_type');
        if (is_numeric($param['pay_way'])) {
            $payWayId = intval($param['pay_way']);
            $typeName = $payId2Type[$payWayId] ?? '';
        } else {
            $typeName = $param['pay_way'];
            $payWayId = $payType2Id[$typeName] ?? 0;
        }
        if (empty($typeName) || empty($payWayId)) {
            return dataReturn(-5, '支付方式不存在');
        }

        // 支付详情（sp_order.details JSON）
        $detailInfo = $this->getOrderItems($param['order_id']);

        Db::startTrans();
        try {

            $orderPayLogModel = new OrderPayLog();
            // 旧的记录重新支付
            $orderPayLogModel->where('order_id', $param['order_id'])
                ->where('pay_order_no', $orderInfo['pay_order_no'])->update([
                    'status' => 7,
                    'update_time' => now()
                ]);
            // 写入支付记录
            $orderPayLogModel->insert([
                'order_id' => $param['order_id'],
                'pay_way' => $payWayId,
                'pay_order_no' => $payOrderNo,
                'status' => 1,
                'create_time' => now()
            ]);

            // 更新订单信息
            $orderModel->where('id', $param['order_id'])->update([
                'pay_way' => $payWayId,
                'pay_order_no' => $payOrderNo,
                'update_time' => now()
            ]);

            $count = 0;
            foreach ($detailInfo as $vo) {
                $count += $vo['cart_num'];
            }

            // 发起支付：构造须传类型名字符串，传数字会导致 strategy 为 null
            $payProvider = new PayProvider($typeName);
            $payParam = [
                'out_trade_no' => $payOrderNo,
                'total_amount' => $orderInfo['pay_price'],
                'subject' => count($detailInfo) >= 2 ?
                    $config['website_title'] . '合并订单共' .  $count . '件'
                    : $detailInfo[0]['goods_name'],
                'user_id' => $userId,
                'return_url' => rtrim($config['h5_domain'], '/')
            ];

            $platform = $param['platform'] ?? '';
            // 支付策略按 'wechat_pay' 等类型名判断
            $res = $payProvider->payByPlatform($platform, $typeName, $payParam);
            // PC端需要显示支付金额
            if (empty($platform)) {
                $res['pay_price'] = $orderInfo['pay_price'];
            }

            Db::commit();
            return dataReturn(0, $orderInfo['order_no'], $res);
        } catch (\Throwable $e) {
            Db::rollback();
            return dataReturn(-6, $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }
    }

    /**
     * 处理退款
     * @param array $param
     * @param int $userId
     * @param string $userName
     * @return array
     */
    private function dealRefundOrder(array $param, int $userId, string $userName): array
    {
        $param['apply_param'] = $param;
        $param['apply_param']['order_num_data'] = json_decode($param['apply_param']['order_num_data'], true);
        if (isset($param['refund_img']) && !empty($param['refund_img'])) {
            $refundImg = explode(',', $param['refund_img']);
            if (count($refundImg) > 3) {
                return dataReturn(-1, "最多上传3张凭证");
            }
        }

        if (isset($param['refund_num']) && $param['refund_num'] <= 0) {
            return dataReturn(-10, "退款数量需大于0");
        }

        $orderModel = new Order();
        $orderInfo = $orderModel->findOne([
            ['id', 'in', $param['order_id']],
            ['status', 'in', [3, 4, 5, 6]],
            ['user_id', '=', $userId]
        ])['data'];

        if (empty($orderInfo)) {
            return dataReturn(-1, "订单异常无法退款");
        }

        if ($orderInfo['refund_status'] == 2) {
            return dataReturn(-2, "该订单已经申请了退款,请耐心等待审批");
        }

        if ($orderInfo['refund_status'] == 3) {
            return dataReturn(-3, "该订单无法再次申请退款");
        }

        // 看是否已过了申请有效期
        if (!empty($orderInfo['received_time'])) {
            $validateDay = getConfByType('shop_refund')['refund_validate_day'] ?? 7;
            if ((time() - strtotime($orderInfo['received_time'])) > $validateDay * 86400) {
                $orderModel->updateById(['refund_status' => 3], $param['order_id']); // 设置为不可退款
                return dataReturn(-4, "抱歉，该订单已过售后申请时效");
            }
        }

        $param['seller_id'] = $orderInfo['seller_id']; // 商户id
        $param['order_no'] = $orderInfo['order_no'];
        $param['order_info'] = $orderInfo;

        // 判断是否是全部退款还是部分退款（明细来自 sp_order.details JSON）
        $orderDetailList = array_values(array_filter(
            $this->getOrderItems($param['order_id']),
            function ($vo) {
                return intval($vo['refunded_flag']) == 1;
            }
        ));

        // 订单详情一致且数量一致，则是全部退款
        $param['order_num_data'] = $postRefundOrderDetail = json_decode($param['order_num_data'], true);
        if (count($orderDetailList) == count($postRefundOrderDetail)) {
            $postRefundOrderDetailMap = [];
            foreach ($postRefundOrderDetail as $vo) {
                $postRefundOrderDetailMap[$vo['order_detail_id']] = $vo['num'];
            }

            $orderDetailListTmp = $orderDetailList;
            foreach ($orderDetailListTmp as $key => $vo) {

                if (isset($postRefundOrderDetailMap[$vo['id']])) {
                    if ($postRefundOrderDetailMap[$vo['id']] > $vo['cart_num']) {
                        return dataReturn(-11, '退款数量异常');
                    }

                    if ($vo['cart_num'] == $postRefundOrderDetailMap[$vo['id']]) {
                        unset($orderDetailListTmp[$key]);
                    }
                }
            }

            if (empty($orderDetailListTmp)) {
                // 整体退款
                return $this->refundMainOrder($param, $userId, $userName, $orderInfo);
            } else {
                // 部分退款
                return $this->refundSubOrder($param, $userId, $userName, $orderDetailList);
            }
        } else {
            // 部分退款
            return $this->refundSubOrder($param, $userId, $userName, $orderDetailList);
        }
    }

    /**
     * 退主订单
     * @param array $param
     * @param int $userId
     * @param string $userName
     * @param $orderInfo
     * @return array
     */
    private function refundMainOrder(array $param, int $userId, string $userName, $orderInfo): array
    {
        $orderModel = new Order();
        $orderRefundModel = new OrderRefund();

        // 更新已经申请退款了
        $orderModel->updateById([
            'refund_status' => 2, // 审批中
            'update_time' => now()
        ], $param['order_id']);

        $res = $orderRefundModel->insertOne([
            'order_id' => $param['order_id'],
            'seller_id' => $param['seller_id'],
            'order_no' => $orderInfo['order_no'],
            'refund_order_no' => makeOrderNo('T'),
            'user_id' => $userId,
            'user_name' => $userName,
            'step' => 2,
            'refund_type' => $param['refund_type'],
            'refund_way' => 1,
            'refund_price' => \app\common\service\FreightRefundService::wholeOrderRefund($orderInfo),
            'refund_num' => $orderInfo['total_num'],
            'apply_refund_reason' => $param['apply_refund_reason'],
            'refund_img' => $param['refund_img'] ?? '',
            'apply_refund_data' => json_encode($param['apply_param']),
            'remark' => $param['remark'],
            'status' => 1, // 待审批
            'create_time' => now()
        ]);

        return dataReturn(0, "申请成功，请耐心等待审批。", $res['data']);
    }

    /**
     * 部分退款
     * @param array $param
     * @param int $userId
     * @param string $userName
     * @param  $orderDetailList
     * @return array
     */
    private function refundSubOrder(array $param, int $userId, string $userName, $orderDetailList): array
    {
        Db::startTrans();
        try {

            $orderModel = new Order();
            $orderRefundModel = new OrderRefund();

            // 更新已经申请退款了
            $orderModel->updateById([
                'refund_status' => 2, // 审批中
                'update_time' => now()
            ], $param['order_id']);

            $detailId2Num = [];
            $refundNum = 0;
            foreach ($param['order_num_data'] as $vo) {
                $refundNum += $vo['num'];
                $detailId2Num[$vo['order_detail_id']] = $vo['num'];
            }

            // 本次需要退款商品的金额
            $totalAmount = 0;
            $refundIntegral = 0;
            foreach ($orderDetailList as $vo) {
                if (!isset($detailId2Num[$vo['id']])) {
                    continue;
                }

                // 本次申请的商品的总金额
                $nowRefundNum = $detailId2Num[$vo['id']];
                $totalAmount += round($nowRefundNum * $vo['price'], 2);
                $percent = ($nowRefundNum / $vo['cart_num']);
                $refundIntegral += round($percent * $vo['integral_discount'], 2);
            }

            $orderInfo = $param['order_info'];
            unset($param['order_info']);
            // 本次实际要退的金额 (实际支付 - 邮费) * (申请的商品的金额 / 订单总金额)
            // 部分退不退运费：走 FreightRefundService::partOrderRefund
            $refundPrice = \app\common\service\FreightRefundService::partOrderRefund($orderInfo, (float)$totalAmount);

            if ($refundIntegral > 0) {
                $ratio = getConfByType('integral')['deduction_ratio'];
                $refundIntegral = $refundIntegral * $ratio;
            }

            $res = $orderRefundModel->insertOne([
                'order_id' => $param['order_id'],
                'seller_id' => $param['seller_id'],
                'order_no' => $param['order_no'],
                'refund_order_no' => makeOrderNo('T'),
                'user_id' => $userId,
                'user_name' => $userName,
                'step' => 2,
                'refund_type' => $param['refund_type'],
                'refund_integral' => $refundIntegral,
                'refund_price' => $refundPrice,
                'refund_way' => 2, // 部分退
                'refund_num' => $refundNum,
                'apply_refund_reason' => $param['apply_refund_reason'],
                'refund_img' => $param['refund_img'] ?? '',
                'apply_refund_data' => json_encode($param['apply_param']),
                'remark' => $param['remark'],
                'status' => 1, // 待审批
                'create_time' => now()
            ]);
            Db::commit();

            return dataReturn(0, "申请成功，请耐心等待审批。", $res['data']);
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }
    }
}