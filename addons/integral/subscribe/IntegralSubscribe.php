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

namespace addons\integral\subscribe;

use app\common\model\order\Order;
use app\common\model\user\User;
use app\common\model\user\UserIntegralLog;

class IntegralSubscribe
{
    /**
     * 处理积分赠送
     * @param $orderInfo
     * @return array
     */
    public function onIntegralPresent($orderInfo) : array
    {
        try {

            $config = getConfByType('integral');
            $sendIntegral = empty($config['order_send_integral']) ? 0 : $config['order_send_integral'];
            if (!empty($sendIntegral)) {
                $userModel = new User();
                $userInfo = $userModel->where('id', $orderInfo['user_id'])->lock(true)->find();
                $integral = ceil($sendIntegral * $orderInfo['pay_price']);

                // 是否开通了付费会员的积分赠送加倍
                if (hasInstalled('vip')) {
                    $vipConfig = event('VipConfig', ['user_id' => $orderInfo['user_id']])[0]['data'];
                    if ($vipConfig['hasVip'] == 1) {
                        $integral = $integral * $vipConfig['integral']; // 积分加倍
                    }
                }

                $userModel->where('id', $orderInfo['user_id'])->inc('integral', $integral)
                    ->update();

                // 记录积分变动记录
                (new UserIntegralLog())->insert([
                    'type' => 2,
                    'user_id' => $userInfo['id'],
                    'username' => $userInfo['nickname'],
                    'integral' => $integral,
                    'order_id' => $orderInfo['id'],
                    'order_no' => $orderInfo['order_no'],
                    'remark' => '购物赠送',
                    'create_time' => now()
                ]);

                // 记录积分赠送
                (new Order())->where('id', $orderInfo['id'])->update([
                    'integral' => $integral,
                    'update_time' => now()
                ]);
            }

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 扣减积分
     * @param $orderInfo
     * @return array
     */
    public function onDecIntegral($orderInfo) : array
    {
        try {

            $userModel = new User();
            $userInfo = $userModel->where('id', $orderInfo['user_id'])->lock(true)->find();
            $userModel->where('id', $orderInfo['user_id'])->dec('integral', $orderInfo['integral'])->update();

            // 记录积分变动记录
            (new UserIntegralLog())->insert([
                'type' => 8,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => 0 - $orderInfo['integral'],
                'order_id' => $orderInfo['id'],
                'order_no' => $orderInfo['order_no'],
                'remark' => '退款扣除',
                'create_time' => now()
            ]);

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 加积分
     * @param $orderInfo
     * @return array
     */
    public function onIncIntegral($orderInfo): array
    {
        if ($orderInfo['integral'] < 0) {
            return dataReturn(0);
        }

        try {

            $userModel = new User();
            $userInfo = $userModel->where('id', $orderInfo['user_id'])->lock(true)->find();
            $userModel->where('id', $orderInfo['user_id'])->inc('integral', $orderInfo['integral'])->update();

            // 记录积分变动记录
            (new UserIntegralLog())->insert([
                'type' => 10,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => $orderInfo['integral'],
                'order_id' => $orderInfo['id'],
                'order_no' => $orderInfo['order_no'],
                'remark' => '退款返还',
                'create_time' => now()
            ]);

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0);
    }

    /**
     * 积分抵扣试算
     * @param $param
     * @return array
     */
    public function onCalcIntegral($param) : array
    {
        try {

            $config = getConfByType('integral');
            // 未开启积分兑换
            if ($config['exchange_open'] == 2) {
                return [];
            }

            $userInfo = $param['userInfo'];
            $orderPrice = $param['orderPrice'];
            $userIntegral = $userInfo['integral'];

            // 兑换比例
            $ratio = $config['deduction_ratio'];
            $changeLimit = $config['deduction_limit']; // 兑换限制

            // 用户目前的积分换成rmb
            if ($changeLimit == -1) {
                $canUseIntegral = $userIntegral;
            } else {
                $canUseIntegral = ($changeLimit > $userIntegral) ? $userIntegral : $changeLimit;
            }

            $money = round($canUseIntegral / $ratio, 2);
            if ($orderPrice > $money) {
                $integralDiscount = $money;
            } else {
                $integralDiscount = $orderPrice;
            }

            $userIntegral = round($userIntegral - $integralDiscount * $ratio, 2);
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage(), 0);
        }

        return dataReturn(0, 'success', compact('integralDiscount', 'userIntegral'));
    }
}