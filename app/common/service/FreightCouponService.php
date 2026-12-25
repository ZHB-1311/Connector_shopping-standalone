<?php
// +----------------------------------------------------------------------
// | 运费券（二期收尾）
// | 运费券是标准优惠券的一种：sp_coupon.is_freight=1；
// | 规则：门槛按商品折后应付判断；只抵扣运费；面额/单笔最高抵扣封顶；
// | 可限定快递 code；平台承担，不进入商户结算；不可叠加商品券门槛。
// +----------------------------------------------------------------------

namespace app\common\service;

class FreightCouponService
{
    /**
     * discount：计算一张运费券对本单运费的抵扣金额。
     * @param array $coupon            sp_coupon 行（is_freight=1）
     * @param float $goodsBase         商品折后应付（门槛基数）
     * @param float $postage           本单实收运费
     * @param string $carrier          本单快递 code（默认 default）
     * @return array ['code'=>0,'discount'=>x,'msg'=>'']
     */
    public static function discount(array $coupon, float $goodsBase, float $postage, string $carrier = 'default', bool $ignoreZeroPostage = false): array
    {
        if (intval($coupon['is_freight'] ?? 0) !== 1) {
            return dataReturn(-1, '不是运费券', ['discount' => 0]);
        }
        if ($postage <= 0 && !$ignoreZeroPostage) {
            return dataReturn(-1, '当前订单没有运费可抵扣', ['discount' => 0]);
        }
        $limitCarrier = trim((string)($coupon['freight_carrier'] ?? ''));
        if ($limitCarrier !== '' && $limitCarrier !== $carrier) {
            return dataReturn(-1, '该运费券不适用于当前快递', ['discount' => 0]);
        }
        $threshold = (float)($coupon['threshold_amount'] ?? 0);
        if (intval($coupon['is_threshold'] ?? 1) === 1 && $threshold > 0 && $goodsBase < $threshold) {
            return dataReturn(-1, '未达到运费券使用门槛', ['discount' => 0]);
        }
        if ($ignoreZeroPostage) {
            // 仅做门槛/快递校验（结算页列表用），不计算抵扣金额
            return dataReturn(0, 'success', ['discount' => 0]);
        }
        $amount = round((float)($coupon['amount'] ?? 0), 2);
        $max = round((float)($coupon['max_freight_discount'] ?? 0), 2);
        $discount = $max > 0 ? min($amount, $max) : $amount;
        $discount = min($discount, round($postage, 2));
        if ($discount <= 0) {
            return dataReturn(-1, '运费券抵扣金额为0', ['discount' => 0]);
        }
        return dataReturn(0, 'success', ['discount' => round($discount, 2)]);
    }

    /**
     * apply：把运费券抵扣应用到已算好的运费结果（postage_fee 调低，记录平台补贴）。
     * 返回结果结构与 FreightService::calcAll 的单商户结果一致。
     */
    public static function apply(array $freightResult, array $coupon, float $goodsBase, string $carrier = 'default'): array
    {
        $res = self::discount($coupon, $goodsBase, (float)($freightResult['postage_fee'] ?? 0), $carrier);
        if ($res['code'] == 0) {
            $freightResult['freight_discount'] = round((float)($freightResult['freight_discount'] ?? 0) + $res['data']['discount'], 2);
            $freightResult['postage_fee'] = round((float)$freightResult['postage_fee'] - $res['data']['discount'], 2);
            $freightResult['platform_freight_subsidy'] = round((float)($freightResult['platform_freight_subsidy'] ?? 0) + $res['data']['discount'], 2);
        }
        return $freightResult;
    }
}
