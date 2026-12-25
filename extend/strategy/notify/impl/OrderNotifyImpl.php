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
use app\common\service\FreightNotifyService;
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

            // 幂等：同一支付单号已处理过，重复回调直接返回成功，不重复扣库存。
            // 注意：只认「已支付（2）」为重复；支付异常（5）仍走下面重新核对金额的分支。
            if (empty($originalOrderInfo)) {
                $paidOriginal = $orderOriginalModel->where([
                    'pay_order_no' => $data->out_trade_no,
                    'pay_status' => 2,
                ])->find();
                if (!empty($paidOriginal)) {
                    Db::commit();
                    return dataReturn(0);
                }
            }

            // 运费口径：回调金额与订单/原始单 pay_price（商品应付 + 实付运费）按分比较

            $where[] = ['is_del', '=', 1];
            $where[] = ['status', '=', 2];
            if (empty($originalOrderInfo)) {

                $where[] = ['pay_order_no', '=', $data->out_trade_no];
                $orderInfo = $orderModel->where($where)->find();
                // 支付异常（5）的单已离开 status=2，用宽松条件再找一次，避免异常单永远无法补偿
                if (empty($orderInfo)) {
                    $orderInfo = $orderModel->where([
                        'is_del' => 1,
                        'pay_order_no' => $data->out_trade_no,
                    ])->find();
                }
                if (empty($orderInfo)) {
                    // 补差单（超重/偏远/多次发货）走独立支付单号，不修改原订单金额
                    if (\app\common\service\FreightNotifier::tryFinishAdjust((string)$data->out_trade_no, (string)$thirdCode)) {
                        Db::commit();
                        return dataReturn(0);
                    }
                    throw new \Exception('订单信息错误');
                }

                if (!$tradeRes || !FreightNotifyService::amountMatches($payAmount, $orderInfo['pay_price'])) {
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

                if (!$tradeRes || !FreightNotifyService::amountMatches($payAmount, $originalOrderInfo['pay_price'])) {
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