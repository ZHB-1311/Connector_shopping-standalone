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
namespace strategy\pay\impl;

use app\common\model\order\Order;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderRefund;
use app\common\model\order\OrderStatusChange;
use app\common\model\user\User;
use app\common\model\user\UserBalanceLog;
use app\common\model\user\UserSellerRelation;
use app\common\service\OrderService;
use app\common\model\system\Supply;
use strategy\pay\PayInterface;
use strategy\stock\StockProvider;
use think\facade\Db;
use think\facade\Log;

class BalanceImpl implements PayInterface
{
    public function pay($param,$ty=0)
    {

        Db::startTrans();
        try {

            // 查询订单
            $orderModel = new Order();
            $orderList = $orderModel->where([
                'pay_order_no' => $param['out_trade_no'],
                'user_id' => $param['user_id'],
                'is_del' => 1,
                'status' => 2
            ])->select()->toArray();



            if (empty($orderList)) {
                throw new \Exception('订单信息异常');
            }

            // 订单为已支付
            (new OrderOriginal())->where('pay_order_no', $param['out_trade_no'])->update([
                'pay_status' => 2,
                'update_time' => now()
            ]);

            $userModel = new User();
            $userInfo = $userModel->where('id', $param['user_id'])->lock(true)->find();
            if ($param['total_amount'] > $userInfo['balance']) {
                throw new \Exception('您的余额不足以支付该订单');
            }


            $payLogModel = new OrderPayLog();
            $orderStatusModel = new OrderStatusChange();
            $orderService = new OrderService();
            $balanceLogModel = new UserBalanceLog();
            $userSellerRelationModel = new UserSellerRelation();

            foreach ($orderList as $orderInfo) {
                // 1、扣减商品库存 、维护销量
                $stockProvider = new StockProvider($orderInfo['type']);
                $orderInfo['orderIds'] = [$orderInfo['id']];
                $stockNotEnough = $stockProvider->getStrategy()->dealStockAndSales($orderInfo);
                $status = 3;
                if ($stockNotEnough) {
                    $status = 9;
                }

                // 2、维护订单状态
                $orderModel->where('id', $orderInfo['id'])->update([
                    'pay_status' => 2,
                    'status' => $status,
                    'third_code' => '',
                    'return_msg' => '',
                    'pay_time' => now(),
                    'update_time' => now(),
                    'ctype'=>$ty
                ]);

                // 3、记录日志
                $payLogModel->where('order_id', $orderInfo['id'])->where('pay_order_no', $param['out_trade_no'])->update([
                    'status' => 2,
                    'update_time' => now()
                ]);

                // 4、维护状态变更日志
                $orderStatusModel->insert([
                    'order_id' => $orderInfo['id'],
                    'original_status' => 2,
                    'new_status' => $status,
                    'msg' => '订单支付成功',
                    'create_time' => now()
                ]);

                // 5、扣除自己的余额
                $userModel->where('id', $param['user_id'])->dec('balance', $orderInfo['pay_price'])->update();

                // 6、记录余额记录
                $balanceLogModel->insert([
                    'type' => 1,
                    'user_id' => $param['user_id'],
                    'balance' => 0 - $orderInfo['pay_price'],
                    'order_id' => $orderInfo['id'],
                    'order_no' => $orderInfo['order_no'],
                    'remark' => '购买消耗',
                    'create_time' => now()
                ]);

                if( $ty == 1 ){

                    if (!isset($orderInfo['detail'][0]['goods_id'], $orderInfo['detail'][0]['cart_num'])) {
                        return dataReturn(0,  '订单详情数据不完整');
                    }

                    $sid = (int)$orderInfo['detail'][0]['goods_id'];    // 商品ID
                    $purchaseNum = (int)$orderInfo['detail'][0]['cart_num']; // 购买数量

                    // 验证商品ID和购买数量
                    if ($sid <= 0) {
                        return dataReturn(0,'商品ID无效');
                    }

                    if ($purchaseNum <= 0) {
                        return dataReturn(0,'购买数量必须大于0');
                    }

                    // 获取当前库存
                    $supply = new Supply();
                    $currentStock = $supply->where(['id' => $sid])->value('num');

                    if ($currentStock === null) {
                        return dataReturn(0,'找不到该商品库存信息');
                    }

                    // 检查库存是否充足
                    if ($purchaseNum > $currentStock) {
                        return dataReturn(0,'库存不足，当前库存：'.$currentStock.'，购买数量：'.$purchaseNum);
                    }

                    // 执行库存扣减
                    $result = $supply->where(['id' => $sid])->dec('num', $purchaseNum)->update();

                    if ($result === false) {
                        return dataReturn(0,'库存扣减失败');
                    }


                }


                if($ty != 1 ){

                    // 特殊商品
                    $orderInfo['goods_id'] = $orderInfo['detail'][0]['goods_id'];
                    $res = $orderService->dealCardGoods($orderInfo);
                    if ($res['code'] != 0) {
                        throw new \Exception($res['msg']);
                    }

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

                // 绑定跟商户的关系
                $hasBind = $userSellerRelationModel->where('seller_id', $orderInfo['seller_id'])
                    ->where('user_id', $orderInfo['user_id'])->find();

                if (empty($hasBind)) {
                    $userSellerRelationModel->insert([
                        'seller_id' => $orderInfo['seller_id'],
                        'user_id' => $orderInfo['user_id'],
                        'order_id' => $orderInfo['id'],
                        'last_buy_time' => now(),
                        'create_time' => now()
                    ]);
                }

                $orderInfo['orderIds'] = [$orderInfo['id']];

                // 触发支付后事件
                event('AfterPay', $orderInfo);

            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('余额支付异常: ' . $param['out_trade_no'] . PHP_EOL . $e);
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0, '支付成功');
    }

    public function web($param)
    {
        return $this->pay($param);
    }

    public function app($param)
    {
        return $this->pay($param);
    }

    public function refund($param)
    {
        Db::startTrans();
        try {

            $userModel = new User();
            $userModel->where('id', $param['user_id'])->lock(true)->find();

            // 增加该用户的余额
            $userModel->where('id', $param['user_id'])->inc('balance', $param['refund_price'] )->update();

            // 写入余额记录
            $refundOrderInfo = (new OrderRefund())->where('refund_order_no', $param['refund_order_no'])->find();
            // 没查到则不是通过退款途径来了的，有可能是 1、拼团取消订单
            if (empty($refundOrderInfo)) {
                (new UserBalanceLog())->insert([
                    'type' => 1,
                    'user_id' => $param['user_id'],
                    'balance' => $param['refund_price'],
                    'order_id' => 0,
                    'order_no' => $param['refund_order_no'],
                    'remark' => '退款退回',
                    'create_time' => now()
                ]);
            } else {
                (new UserBalanceLog())->insert([
                    'type' => 1,
                    'user_id' => $param['user_id'],
                    'balance' => $param['refund_price'],
                    'order_id' => $refundOrderInfo['id'],
                    'order_no' => $refundOrderInfo['order_no'],
                    'remark' => '退款退回',
                    'create_time' => now()
                ]);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('系统退款异常: ' . $param['refund_order_no'] . PHP_EOL . $e);
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0, '退款成功');
    }

    public function close($param)
    {

    }

    public function getObject()
    {

    }

    public function setNotifyUrl($url)
    {
        return $this;
    }
}