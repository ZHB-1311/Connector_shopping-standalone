<?php
// +----------------------------------------------------------------------
// | 商户待结算金额口径（一期）
// | 结算 total = 商品应付（含平台券结算补差）+ 实收运费；
// | 注意 pay_price 已包含实收运费，商品部分 = pay_price - pay_postage + settle_amount，
// | 不能再沿用旧的 settle_amount + pay_price 直接当分项。
// +----------------------------------------------------------------------

namespace app\common\service;

class SettleAmountService
{
    /**
     * 计算订单进入商户待结算的分项金额。
     * 商品部分 = pay_price - pay_postage + settle_amount（平台券结算补差）；
     * 运费部分 = pay_postage（实收运费，平台补贴/活动免邮不计入商户收入）；
     * 合计 = 商品部分 + 运费部分（等价于 pay_price + settle_amount，保持既有结算总额不变）。
     * @param array $orderInfo
     * @return array ['goods' => 商品及平台券补差, 'postage' => 实收运费, 'total' => 合计]
     */
    public static function compute(array $orderInfo): array
    {
        $payPrice = (float)($orderInfo['pay_price'] ?? 0);
        $payPostage = (float)($orderInfo['pay_postage'] ?? 0);
        $settleAmount = (float)($orderInfo['settle_amount'] ?? 0);
        $goods = round($payPrice - $payPostage + $settleAmount, 2);
        $postage = round($payPostage, 2);
        $total = round($payPrice + $settleAmount, 2);
        return ['goods' => $goods, 'postage' => $postage, 'total' => $total];
    }

    /**
     * 兼容旧调用：直接返回合计金额。
     */
    public static function total(array $orderInfo): float
    {
        return self::compute($orderInfo)['total'];
    }
}
