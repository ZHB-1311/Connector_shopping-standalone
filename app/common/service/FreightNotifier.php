<?php
// +----------------------------------------------------------------------
// | 运费补差支付回调入口（的接入说明占位）
// | 说明：补差单独立支付单号（前缀 F/R），订单支付回调里先走
// | OrderNotifyImpl，未命中订单时再由本服务尝试完成补差。
// +----------------------------------------------------------------------

namespace app\common\service;

class FreightNotifier
{
    /**
     * tryFinishAdjust：尝试把补差支付单标记完成；找不到返回 false。
     */
    public static function tryFinishAdjust(string $payOrderNo, string $thirdCode = ''): bool
    {
        if ($payOrderNo === '') {
            return false;
        }
        $res = FreightAdjustService::finish($payOrderNo, $thirdCode);
        return $res['code'] == 0;
    }
}
