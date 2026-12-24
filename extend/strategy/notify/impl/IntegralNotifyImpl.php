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

use addons\integral\model\IntegralActivity;
use addons\integral\model\IntegralActivityGoods;
use addons\integral\model\IntegralOrder;
use app\common\model\order\OrderOverdue;
use strategy\notify\NotifyInterface;
use think\facade\Db;
use Yansongda\Pay\Log;

class IntegralNotifyImpl implements NotifyInterface
{
    public function dealOrder($data, $way)
    {
        Db::startTrans();
        try {

            // 开始校验
            $orderModel = new IntegralOrder();
            $orderInfo = $orderModel->findOne([
                'pay_order_no' => $data->out_trade_no,
            ])['data'];

            if (empty($orderInfo)) {
                throw new \Exception('订单信息有误');
            }

            if ($way == 2) {
                $payAmount = $data->total_fee / 100;
                $thirdCode = $data->transaction_id;
                $tradeRes = $data->result_code == 'SUCCESS';
            } else {
                $payAmount = $data->total_amount;
                $thirdCode = $data->trade_no;
                $tradeRes = ($data->trade_status == 'TRADE_SUCCESS' || $data->trade_status == 'TRADE_FINISHED');
            }

            if (!$tradeRes) {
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

            if ($payAmount != $orderInfo['price']) {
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

            // 扣减商品库存 、维护销量
            $this->dealIntegralStockAndSales($orderInfo['activity_id'], $orderInfo['activity_goods_id'], $orderInfo['num']);

            // 维护订单状态
            $orderModel->where('id', $orderInfo['id'])->update([
                'pay_status' => 2,
                'status' => 3,
                'third_code' => $thirdCode,
                'return_msg' => json_encode($data->all()),
                'pay_time' => now(),
                'update_time' => now()
            ]);

            $overdueModel = new OrderOverdue();
            $overdueModel->delByWhere([
                'order_id' => $orderInfo['id'],
                'type' => 6
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('积分兑换订单失败: ' . $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return  dataReturn(0);
    }

    /**
     * 维护销量和库存
     * @param int $activityId
     * @param int $num
     * @param int $activityGoodsId
     * @return array
     */
    protected function dealIntegralStockAndSales(int $activityId, int $activityGoodsId, int $num) : array
    {
        $activityModel = new IntegralActivity();
        $activityGoodModel = new IntegralActivityGoods();

        $activityModel->field('id')->where('id', $activityId)->lock(true)->find();
        $activityModel->where('id', $activityId)->dec('stock', $num)->inc('sales', $num)->update();

        $activityGoodModel->field('id')->where('id', $activityGoodsId)->lock(true)->find();
        $activityGoodModel->where('id', $activityGoodsId)->dec('stock', $num)->inc('sales', $num)->update();

        return dataReturn(0);
    }
}