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
namespace app\api\subscribe;

use app\common\model\seller\SellerPreSettle;

class EventSubscribe
{
    /**
     * 注册后事件处理
     * @param $param
     * @return array
     */
    public function onAfterReg($param): array
    {
        // 绑定分销关系
        event('BindAgentUser', $param);

        return dataReturn(0);
    }

    /**
     * 支付回调后事件处理
     * @param $param
     * @return array
     */
    public function onAfterPay($param): array
    {
        // 触发写入分销数据
        event('AddAgentData', $param);
        // 统计事件
        event('GoodsPay', $param);

        return dataReturn(0);
    }

    /**
     * 确认收货后事件处理
     * @param $param
     * @return array
     */
    public function onAfterReceiptOrder($param) : array
    {
        // 触发分销结算
        event('AgentSettlement', $param);
        // 处理积分赠送
        event('IntegralPresent', $param);
        // 处理付费会员的节省记录
        event('VipSave', $param);
        // 进入结算冻结期（待结算金额口径统一到 SettleAmountService）
        $settle = \app\common\service\SettleAmountService::compute($param);
        (new SellerPreSettle())->insertOne([
            'seller_id' => $param['seller_id'],
            'order_id' => $param['id'],
            'amount' => $settle['total'],
            'settle_time' => date('Y-m-d H:i:s', time() + 7 * 86400),
            'create_time' => now(),
        ]);

        return dataReturn(0);
    }

    /**
     * 退款成功后事件处理
     * @param $param
     * @return array
     */
    public function onAfterCancel($param) : array
    {
        // 触发佣金退款
        event('AgentCancel', $param);
        // 触发退款统计
        event('GoodsRefund', $param);

        return dataReturn(0);
    }
}
