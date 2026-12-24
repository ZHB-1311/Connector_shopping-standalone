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

use addons\vip\model\VipCard;
use addons\vip\model\VipCardUser;
use addons\vip\model\VipOrder;
use addons\vip\service\VipOrderService;
use app\common\model\user\User;
use strategy\notify\NotifyInterface;
use think\facade\Db;
use Yansongda\Pay\Log;

class VipNotifyImpl implements NotifyInterface
{
    public function dealOrder($data, $way)
    {
        Db::startTrans();
        try {

            // 开始校验
            $vipOrderModel = new VipOrder();
            $orderInfo = $vipOrderModel->where([
                'order_no' => $data->out_trade_no
            ])->find();

            if (empty($orderInfo)) {
                throw new \Exception('订单信息异常');
            }

            if ($orderInfo['status'] != 1) {
                throw new \Exception('订单不可支付');
            }

            // 金额对比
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
                throw new \Exception('订单失败');
            }

            if ($payAmount != $orderInfo['price']) {
                throw new \Exception('订单金额异常');
            }

            // 完成订单状态
            $vipOrderModel->where('id', $orderInfo['id'])->update([
                'status' => 2, // 已支付
                'third_code' => $thirdCode,
                'update_time' => now()
            ]);

            $cardInfo = (new VipCard())->where('id', $orderInfo['card_id'])->find();
            $userInfo = (new User())->field('id,nickname as name')->where('id', $orderInfo['user_id'])->find();

            // 发放会员卡
            (new VipCardUser())->insert([
                'card_id' => $orderInfo['card_id'],
                'order_id' => $orderInfo['id'],
                'user_id' => $userInfo['id'],
                'username' => $userInfo['name'],
                'free_postage' => $cardInfo['free_postage'],
                'discount' => $cardInfo['discount'],
                'integral' => $cardInfo['integral'],
                'start_time' => now(),
                'end_time' => date('Y-m-d H:i:s', time() + $cardInfo['valid_day'] * 86400),
                'status' => 1, // 生效中
                'create_time' => now()
            ]);

            // 开通会员:升级用户分组(仅注册分组 4 → 会员分组 3),与余额/0 元支付的 completeOrder 行为保持一致
            VipOrderService::upgradeToMember((int)$userInfo['id']);

            // 开卡送券包:按卡配置发放优惠券(平台赠送),失败不阻断开卡
            (new VipOrderService())->grantCouponPackage((int)$userInfo['id'], (string)($cardInfo['give_coupon_ids'] ?? ''));

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('vip购买错误: ' . formatError($e));
            return dataReturn(-100, $e->getMessage());
        }

        return  dataReturn(0);
    }
}