<?php
// +----------------------------------------------------------------------
// | 运费退款口径服务（一期）
// | 整单退：退实付全额（含 pay_postage）；部分退：只退商品金额、不退运费。
// | 拆单/发货时常量：运费归属保持在原订单，拆出的新订单 postage/pay_postage 为 0。
// +----------------------------------------------------------------------

namespace app\common\service;

class FreightRefundService
{
    /**
     * wholeOrderRefund：整单退的退款金额（实付全额，包含实付运费）。
     */
    public static function wholeOrderRefund(array|\ArrayAccess $orderInfo): float
    {
        return round((float)($orderInfo['pay_price'] ?? 0), 2);
    }

    /**
     * partOrderRefund：部分退的退款金额（按商品折后应付比例，不含运费）。
     */
    public static function partOrderRefund(array|\ArrayAccess $orderInfo, float $goodsAmount): float
    {
        $orderPrice = (float)($orderInfo['order_price'] ?? 0);
        if ($orderPrice <= 0) {
            return 0;
        }
        $goodsPay = max(0, (float)($orderInfo['pay_price'] ?? 0) - (float)($orderInfo['pay_postage'] ?? 0));
        $part = round($goodsPay * ($goodsAmount / $orderPrice), 2);
        return min($part, round($goodsPay, 2));
    }

    /**
     * refundedPostage：本次退款里含多少运费。
     */
    public static function refundedPostage(array|\ArrayAccess $orderInfo, int $refundWay): float
    {
        return $refundWay == 1 ? round((float)($orderInfo['pay_postage'] ?? 0), 2) : 0.0;
    }
}
