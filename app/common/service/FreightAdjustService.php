<?php
// +----------------------------------------------------------------------
// | 运费补差记录（二期收尾）
// | 超重 / 偏远 / 多次发货时由运营或仓库补录；补收单独生成支付单号，
// | 不修改已支付订单的 pay_price，避免破坏支付回调与原单对账。
// +----------------------------------------------------------------------

namespace app\common\service;

use think\facade\Db;

class FreightAdjustService
{
    /**
     * create：创建一条补差记录（待支付/待处理），返回 id 与支付单号。
     * @param array $data original_id/order_id/seller_id/user_id/adjust_type/amount/reason/remark
     */
    public static function create(array $data): array
    {
        $amount = round((float)($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            return dataReturn(-1, '补差金额必须大于0');
        }
        $adjustType = intval($data['adjust_type'] ?? 1) === 2 ? 2 : 1;
        $payOrderNo = $adjustType === 1 ? makeOrderNo('F') : makeOrderNo('R');
        $res = Db::name('order_freight_adjust')->insertGetId([
            'original_id' => intval($data['original_id'] ?? 0),
            'order_id' => intval($data['order_id'] ?? 0),
            'seller_id' => intval($data['seller_id'] ?? 0),
            'user_id' => intval($data['user_id'] ?? 0),
            'adjust_type' => $adjustType,
            'amount' => $amount,
            'reason' => trim((string)($data['reason'] ?? '')),
            'status' => 1,
            'pay_order_no' => $payOrderNo,
            'operator_id' => intval($data['operator_id'] ?? 0),
            'operator_name' => (string)($data['operator_name'] ?? ''),
            'remark' => (string)($data['remark'] ?? ''),
            'create_time' => date('Y-m-d H:i:s'),
        ]);
        return dataReturn(0, 'success', ['id' => $res, 'pay_order_no' => $payOrderNo]);
    }

    /**
     * finish：按支付单号完成补差（支付回调/运营确认），幂等。
     */
    public static function finish(string $payOrderNo, string $thirdCode = ''): array
    {
        $row = Db::name('order_freight_adjust')->where('pay_order_no', $payOrderNo)->lock(true)->find();
        if (empty($row)) {
            return dataReturn(-1, '补差记录不存在');
        }
        if (intval($row['status']) === 2) {
            return dataReturn(0, '已处理');
        }
        Db::name('order_freight_adjust')->where('id', $row['id'])->update([
            'status' => 2,
            'third_code' => $thirdCode,
            'finish_time' => date('Y-m-d H:i:s'),
        ]);
        return dataReturn(0, 'success');
    }

    /**
     * cancel：取消补差（幂等）。
     */
    public static function cancel(int $id, string $remark = ''): array
    {
        $row = Db::name('order_freight_adjust')->where('id', $id)->find();
        if (empty($row)) {
            return dataReturn(-1, '补差记录不存在');
        }
        if (intval($row['status']) === 1) {
            Db::name('order_freight_adjust')->where('id', $id)->update([
                'status' => 3,
                'remark' => $remark,
                'finish_time' => date('Y-m-d H:i:s'),
            ]);
        }
        return dataReturn(0, 'success');
    }

    /**
     * list：按订单查补差记录（订单详情/后台可见）。
     */
    public static function listByOrder(int $orderId): array
    {
        return Db::name('order_freight_adjust')->where('order_id', $orderId)->order('id desc')->select()->toArray();
    }
}
