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
namespace app\common\service;

use app\common\model\order\Order;
use app\common\model\order\OrderItem;
use app\common\model\order\OrderRefund;
use app\common\traits\OrderItemsHelper;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class OrderRefundService
{
    use OrderItemsHelper;

    /**
     * 售后订单列表
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getRefundList(array $param, int $type = 1): array
    {
        $userInfo = getUserInfo();
        if ($type == 2) {
            $userInfo = getFrontUserInfo();
        }

        $where[] = ['user_id', '=', $userInfo['id']];
        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        $orderRefundModel = new OrderRefund();
        $field = 'id,seller_id,order_id,refund_type,status,apply_refund_data,refund_price,refund_num,create_time';
        $list = $orderRefundModel->field($field)->where($where)->with(['sellerInfo'])->order('id desc')->paginate(intval($param['limit'] ?? 10));

        $refundStatus = config('order.refund_order_status');
        $list->each(function ($item) use ($refundStatus) {
            $data = json_decode($item->apply_refund_data, true);
            $detailIds = array_column($data['order_num_data'], 'order_detail_id');
            // 明细来自对应订单的 details JSON
            $item->goodsList = $this->itemsSnapshot($item->order_id, $detailIds);

            if ($item->refund_type == 2 && $item->step == 3) {
                $item->status_txt = '待退货';
            } else {
                $item->status_txt = $refundStatus[$item->status];
            }

            return $item;
        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 售后订单详情
     * @param int $refundId
     * @param int $userId
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getRefundDetail(int $refundId, int $userId): array
    {
        // 退款申请详情（地址在订单 address JSON 列）
        $orderRefundModel = new OrderRefund();
        $info = $orderRefundModel->with(['orderInfo'])->where('id', $refundId)->where('user_id', $userId)->find();

        if (empty($info) || empty($info['orderInfo'])) {
            return dataReturn(-1, '退款信息不存在');
        }

        $applyDetailData = json_decode($info['apply_refund_data'], true);
        if (!is_array($applyDetailData) || empty($applyDetailData['order_num_data'])) {
            return dataReturn(-1, '退款信息异常');
        }
        $detailIds = [];
        $id2Num = [];
        foreach ($applyDetailData['order_num_data'] as $vo) {
            $detailIds[] = $vo['order_detail_id'];
            $id2Num[$vo['order_detail_id']] = $vo['num'];
        }

        $payWay = config('order.pay_way');
        $orderStatus = config('order.pay_status');

        $orderInfo = $info['orderInfo'];
        $orderInfo['pay_status'] = $orderStatus[$orderInfo['pay_status']];
        $orderInfo['pay_way'] = $payWay[$orderInfo['pay_way']];

        // 订单明细（sp_order.details JSON）
        $totalAmount = 0;
        $detailList = [];
        foreach ($this->getOrderItemsByIds($orderInfo['id'], $detailIds) as $vo) {
            $arr = $vo->toArray();
            $arr['apply_refund_num'] = $id2Num[$vo['id']] ?? 0;
            $totalAmount = round(($totalAmount + $vo['price'] * ($id2Num[$vo['id']] ?? 0)), 2);
            $detailList[] = $arr;
        }

        $info['order_detail'] = $detailList;
        $info['order_price'] = $totalAmount;

        // 退货地址
        $info['refund_address'] = getConfByType('shop_refund');

        return dataReturn(0, 'success', $info);
    }

    /**
     * 快递信息查询
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function doRefundExpress(array $param, int $userId): array
    {
        if (empty($param['refund_express_name']) || empty($param['refund_express'])) {
            return dataReturn(-2, '快递名或快递单号不能为空');
        }

        $refundModel = new OrderRefund();
        $refundInfo = $refundModel->findOne([
            'id' => $param['id'],
            'user_id' => $userId
        ])['data'];

        if (empty($refundInfo)) {
            return dataReturn(-1, '订单信息异常');
        }

        $param['step'] = $refundInfo['step'] + 1;
        return $refundModel->updateById($param, $param['id']);
    }
}