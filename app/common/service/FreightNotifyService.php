<?php
// +----------------------------------------------------------------------
// | 支付回调金额校验辅助（一期）
// | 支付金额口径 = 商品应付 + 实付运费，回调按原始订单 pay_price 比较到分。
// +----------------------------------------------------------------------

namespace app\common\service;

class FreightNotifyService
{
    /**
     * amountMatches：渠道金额与订单/原始单 pay_price（含实付运费）按分比较。
     */
    public static function amountMatches($payAmount, $orderPayPrice): bool
    {
        $paid = (int)round((float)$payAmount * 100);
        $expect = (int)round((float)$orderPayPrice * 100);
        return $paid === $expect;
    }
}
