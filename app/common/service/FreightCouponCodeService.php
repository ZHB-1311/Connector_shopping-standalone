<?php
// +----------------------------------------------------------------------
// | 运费券领取记录查询（二期收尾）
// | 统一从 sp_coupon_receive_log 取当前用户的运费券，校验状态/有效期/门槛，
// | 供试算与下单共用，避免前端传金额或绕过校验。
// +----------------------------------------------------------------------

namespace app\common\service;

use addons\coupon\model\Coupon;
use addons\coupon\model\CouponReceiveLog;

class FreightCouponCodeService
{
    /**
     * findCoupon：按券码查用户生效中的运费券，返回券行或 null。
     */
    public static function findCoupon(string $code, int $userId): ?array
    {
        $code = trim($code);
        if ($code === '' || $userId <= 0) {
            return null;
        }
        $log = (new CouponReceiveLog())->findOne([
            'code' => $code,
            'user_id' => $userId,
            'status' => 1
        ], 'id,coupon_id,start_time,end_time,status')['data'];
        if (empty($log)) {
            return null;
        }
        if (!empty($log['start_time']) && strtotime($log['start_time']) > time()) {
            return null;
        }
        if (!empty($log['end_time']) && strtotime($log['end_time']) < time()) {
            return null;
        }
        $coupon = (new Coupon())->where('id', intval($log['coupon_id']))->where('status', 'not in', [2, 3])->find();
        if (empty($coupon)) {
            return null;
        }
        $coupon = $coupon->toArray();
        if (intval($coupon['is_freight'] ?? 0) !== 1) {
            return null;
        }
        return $coupon;
    }

    /**
     * listForCheckout：结算页可选运费券列表（只返回满足门槛的），带 code。
     * 运费金额在运费阶段计算，这里只按商品折后应付过滤门槛。
     */
    public static function listForCheckout(int $userId, float $goodsBase): array
    {
        // 运费券靠 sp_coupon.is_freight=1 识别，领取记录 type 兼容 1/2（线上运费券为 type=1）
        $logs = (new CouponReceiveLog())->where([
            ['user_id', '=', $userId],
            ['status', '=', 1],
        ])->whereIn('type', [1, 2])->where('end_time', '>', now())
            ->field('code,coupon_id,start_time,end_time')->order('end_time asc')->select()->toArray();
        if (empty($logs)) {
            return [];
        }
        $couponIds = array_column($logs, 'coupon_id');
        // 排除已作废(2)/已过期(3)的券，只保留生效中的运费券
        $coupons = (new Coupon())->whereIn('id', $couponIds)->where('is_freight', 1)
            ->where('status', 'not in', [2, 3])->select()->toArray();
        $map = array_column($coupons, null, 'id');
        $out = [];
        foreach ($logs as $log) {
            $c = $map[$log['coupon_id']] ?? null;
            if (empty($c)) {
                continue;
            }
            // 门槛按商品折后应付判断；结算页此时还没有算运费，只做门槛/快递校验
            $res = FreightCouponService::discount($c, $goodsBase, 0, '', true);
            if ($res['code'] != 0) {
                continue;
            }
            $out[] = [
                'code' => $log['code'],
                'coupon_id' => $c['id'],
                'name' => $c['name'],
                'amount' => $c['amount'],
                'max_freight_discount' => $c['max_freight_discount'] ?? 0,
                'freight_carrier' => $c['freight_carrier'] ?? '',
                'threshold_amount' => $c['threshold_amount'] ?? 0,
                'is_threshold' => $c['is_threshold'] ?? 1,
                'end_time' => $log['end_time'],
            ];
        }
        return $out;
    }
}
