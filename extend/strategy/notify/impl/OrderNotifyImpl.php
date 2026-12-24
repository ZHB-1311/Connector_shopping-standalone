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

namespace strategy\notify\impl;

use app\common\model\order\Order;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderOverdue;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderStatusChange;
use app\common\model\user\UserSellerRelation;
use app\common\service\OrderService;
use strategy\notify\NotifyInterface;
use strategy\stock\StockProvider;
use think\facade\Db;
use Yansongda\Pay\Log;

class OrderNotifyImpl implements NotifyInterface
{
    public function dealOrder($data, $way)
    {
        Db::startTrans();
        try {

            // 开始校验
            $orderModel = new Order();
            $payLogModel = new OrderPayLog();
            $orderOriginalModel = new OrderOriginal();
            $userSellerRelationModel = new UserSellerRelation();

            if ($way == 2) {
                $payAmount = $data->total_fee / 100;
                $tradeRes = $data->result_code == 'SUCCESS';
                $thirdCode = $data->transaction_id;
            } else {
                $payAmount = $data->total_amount;
                $tradeRes = ($data->trade_status == 'TRADE_SUCCESS' || $data->trade_status == 'TRADE_FINISHED');
                $thirdCode = $data->trade_no;
            }

            $originalOrderInfo = $orderOriginalModel->where([
                'pay_order_no' => $data->out_trade_no,
                'pay_status' => 1, // 待支付
            ])->find();

            $where[] = ['is_del', '=', 1];
            $where[] = ['status', '=', 2];
            if (empty($originalOrderInfo)) {

                $where[] = ['pay_order_no', '=', $data->out_trade_no];
                $orderInfo = $orderModel->where($where)->find();
                if (empty($orderInfo)) {
                    throw new \Exception('订单信息错误');
                }

                if (!$tradeRes || $payAmount != $orderInfo['pay_price']) {
                    $orderModel->where('id', $orderInfo['id'])->update([
                        'pay_status' => 5,
                        'third_code' => $thirdCode,
                        'return_msg' => json_encode($data->all()),
                        'pay_time' => now(),
                        'update_time' => now()
                    ]);

                    Db::commit();
                    return dataReturn(0);
                }

                // 子订单信息
                $orderList = [$orderInfo->toArray()];
            } else {

                if (!$tradeRes || $payAmount != $originalOrderInfo['pay_price']) {
                    $orderOriginalModel->where('id', $originalOrderInfo['id'])->update([
                        'pay_status' => 5,
                        'update_time' => now()
                    ]);

                    Db::commit();
                    return dataReturn(0);
                }

                // 维护总订单状态
                $orderOriginalModel->where('id', $originalOrderInfo['id'])->update([
                    'pay_status' => 2,
                    'update_time' => now()
                ]);

                $where[] = ['original_id', '=', $originalOrderInfo['id']];
                // 子订单信息
                $orderList = $orderModel->where($where)->select()->toArray();
            }

            if (empty($orderList)) {
                throw new \Exception('订单信息错误2');
            }

            // 处理每一个商户的订单
            foreach ($orderList as $orderInfo) {
                if (1 != $orderInfo['pay_status']) {
                    $orderModel->where('id', $orderInfo['id'])->update([
                        'pay_status' => 6,
                        'third_code' => $data->trade_no,
                        'return_msg' => json_encode($data->all()),
                        'pay_time' => now(),
                        'update_time' => now()
                    ]);

                    $payLogModel->where('order_id', $orderInfo['id'])->update([
                        'status' => 6,
                        'update_time' => now()
                    ]);
                    Db::commit();

                    return dataReturn(0);
                }

                $orderInfo['orderIds'] = [$orderInfo['id']];
                // 扣减商品库存 、维护销量
                $stockProvider = new StockProvider($orderInfo['type']);
                $stockNotEnough = $stockProvider->getStrategy()->dealStockAndSales($orderInfo);
                $status = 3;
                if ($stockNotEnough) {
                    $status = 9;
                }

                // 维护订单状态
                $orderModel->where('id', $orderInfo['id'])->update([
                    'pay_status' => 2,
                    'status' => $status,
                    'third_code' => $thirdCode,
                    'return_msg' => json_encode($data->all()),
                    'pay_time' => now(),
                    'update_time' => now()
                ]);

                // 记录日志
                $payLogModel->where('order_id', $orderInfo['id'])->update([
                    'status' => 2,
                    'update_time' => now()
                ]);

                // 维护状态变更日志
                $orderStatusModel = new OrderStatusChange();
                $orderStatusModel->insert([
                    'order_id' => $orderInfo['id'],
                    'original_status' => 2,
                    'new_status' => $status,
                    'msg' => '订单支付成功',
                    'create_time' => now()
                ]);

                // 删除快检表的数据，防止过多的扫描
                $overdueModel = new OrderOverdue();
                $overdueModel->delByWhere([
                    'order_id' => $orderInfo['id'],
                    'type' => $orderInfo['type']
                ]);

                $orderService = new OrderService();
                // 特殊商品
                $orderInfo['goods_id'] = $orderInfo['detail'][0]['goods_id'];
                $res = $orderService->dealCardGoods($orderInfo);
                if ($res['code'] != 0) {
                    Db::rollback();
                    return dataReturn(-15, $res['msg']);
                }

                // 处理积分抵扣
                if (!empty($orderInfo['integral_discount'])) {
                    $orderService->decIntegral([
                        'id' => $orderInfo['id'],
                        'order_no' => $orderInfo['pay_order_no'],
                        'user_id' => $orderInfo['user_id'],
                        'integralDiscount' => $orderInfo['integral_discount'],
                    ]);
                }

                // 绑定商户和用户
                $sellerId = $orderInfo['seller_id'];
                $hasBind = $userSellerRelationModel->where('seller_id', $sellerId)
                    ->where('user_id', $orderInfo['user_id'])->find();

                if (empty($hasBind)) {
                    $userSellerRelationModel->insert([
                        'seller_id' => $sellerId,
                        'user_id' => $orderInfo['user_id'],
                        'order_id' => $orderInfo['id'],
                        'last_buy_time' => now(),
                        'create_time' => now()
                    ]);
                }

                // 触发支付后事件
                event('AfterPay', $orderInfo);
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::error('支付回调异常：' . formatError($e));
            Db::rollback();
        }

        return dataReturn(0);
    }
}