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
namespace app\command;

use addons\integral\model\IntegralOrder;
use app\common\model\BaseModel;
use app\common\model\order\Order;
use app\common\model\order\OrderOverdue;
use app\common\model\user\UserBalanceRecharge;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class OrderTimer extends Command
{
    protected function configure()
    {
        $this->setName('orderTimer')
            ->setDescription('SparkShop商城各种订单超时定时器');
    }

    protected function execute(Input $input, Output $output)
    {
        $overTimeOrderModel = new OrderOverdue();
        $overTimeOrderList = $overTimeOrderModel->field('order_id,type')->where([
            ['overdue_time', '<', now()]
        ])->select();
        // 日志标记
        echo $overTimeOrderModel->getLastSql() . PHP_EOL;

        if (!empty($overTimeOrderList)) {

            $orderModel = new Order();
            $balanceRechargeModel = new UserBalanceRecharge();
            $integralOrderModel = new IntegralOrder();

            foreach ($overTimeOrderList as $vo) {

                // 移除快检表的数据
                $overTimeOrderModel->delByWhere(['order_id' => $vo['order_id'], 'type' => $vo['type']]);
                switch ($vo['type']) {
                    case 1:
                        $this->dealOrder($vo, $orderModel);
                        break;
                    case 3:
                        $this->dealSeckillOrder($vo, $orderModel);
                        break;
                    case 5:
                        $this->dealBalanceOrder($vo, $balanceRechargeModel);
                        break;
                    case 6:
                        $this->dealIntegralOrder($vo, $integralOrderModel);
                        break;
                }
            }
        }
    }

    /**
     * 处理普通订单
     * @param $orderInfo
     * @param Order $orderModel
     * @return array
     */
    protected function dealOrder($orderInfo, Order $orderModel) : array
    {
        return $orderModel->updateByWhere([
            'status' => 8, // 已关闭
            'close_time' => now()
        ], [
            ['original_id', '=', $orderInfo['order_id']],
            ['status', 'in', [1, 2]],
        ]);
    }

    /**
     * 处理秒杀订单
     * @param $orderInfo
     * @param Order $orderModel
     * @return array
     */
    protected function dealSeckillOrder($orderInfo, Order $orderModel) : array
    {
        return $orderModel->updateById([
            'status' => 8, // 已关闭
            'close_time' => now()
        ], $orderInfo['order_id']);
    }

    /**
     * 处理余额充值订单
     * @param $orderInfo
     * @param UserBalanceRecharge $balanceRechargeModel
     * @return array
     */
    protected function dealBalanceOrder($orderInfo, UserBalanceRecharge $balanceRechargeModel) : array
    {
        return $balanceRechargeModel->updateById([
            'status' => 4
        ], $orderInfo['order_id']);
    }

    /**
     * 维护积分订单
     * @param $orderInfo
     * @param IntegralOrder $integralOrderModel
     * @return array
     */
    protected function dealIntegralOrder($orderInfo, IntegralOrder $integralOrderModel) : array
    {
        return $integralOrderModel->updateById([
            'status' => 8, // 已关闭
            'close_time' => now()
        ], $orderInfo['order_id']);
    }
}