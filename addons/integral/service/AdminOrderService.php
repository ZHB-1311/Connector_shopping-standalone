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
namespace addons\integral\service;

use addons\integral\model\IntegralOrder;
use addons\integral\model\IntegralActivity;
use addons\integral\model\IntegralOrderExpress;
use think\facade\Db;

class AdminOrderService
{
    protected $integralOrderModel;

    public function __construct()
    {


        $this->orderModel = new IntegralOrder();

        $this->integralOrderModel = new IntegralOrder();
    }

    /**
     * 获取订单列表
     * @param array $param
     * @return array
     */
    public function getOrderList(array $param) : array
    {
        $where = [];
        if (!empty($param['order_no'])) {
            $where[] = ['order_no', '=', $param['order_no']];
        }

        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['user_id'])) {
            $where[] = ['user_id', '=', $param['user_id']];
        }

        if (!empty($param['username'])) {
            $where[] = ['username', 'like', '%' . $param['username'] . '%'];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }

        $orderStatus = config('order.order_status');

        $list = $this->integralOrderModel->where($where)->order('id desc')
            ->paginate($param['limit'])->each(function ($item) use($orderStatus) {
            $item->status_txt = $orderStatus[$item->status] ?? '未知';
            $item->image =  (new IntegralActivity())->where(['id'=>$item->activity_id])->value('image');
            $item->name =  (new IntegralActivity())->where(['id'=>$item->activity_id])->value('name');

        });



        return dataReturn(0, 'success', $list);
    }

    /**
     * 订单详情
     * @param array $param
     * @return array
     */
    public function getOrderDetail(array $param) : array
    {
        try {
//            $ia =  new IntegralActivity();
//            $orderInfo = $ia->where('id', $param['id'])->find();
            $orderInfo = $this->integralOrderModel->where('id', $param['id'])->find();
            $orderInfo['address_info'] = json_decode($orderInfo['address_info'], true);
            $orderStatus = config('order.order_status');
            $orderInfo['status_txt'] = $orderStatus[$orderInfo['status']] ?? '未知';

            return dataReturn(0, 'success', $orderInfo);
        } catch (\Exception $e) {
            return dataReturn(-10, $e->getMessage());
        }
    }


    /**
     * 发货
     * @param array $param
     * @return array
     */
    public function doExpress(array $param): array
    {
        if ($param['type'] == 1 && (empty($param['delivery_name']) || empty($param['delivery_no']))) {
            return dataReturn(-1, "快递公司和快递单号不能为空");
        }

        if ($param['type'] == 2) {
            $param['delivery_name'] = '';
            $param['delivery_code'] = '';
            $param['delivery_no'] = '';
        }

        // 发货只允许对待发货(status=3)订单操作，防止重复发货把已完成订单打回待收货
        $orderInfo = $this->orderModel->where('id', $param['order_id'])->find();
        if (empty($orderInfo)) {
            return dataReturn(-1, '订单不存在');
        }
        if ($orderInfo['status'] != 3) {
            return dataReturn(-2, '订单不在待发货状态');
        }

        Db::startTrans();
        try {

            $this->orderModel->where('id', $param['order_id'])->update([
                'delivery_name' => $param['delivery_name'],
                'delivery_code' => $param['delivery_code'],
                'delivery_no' => $param['delivery_no'],
                'status' => 4,
                'delivery_time' => now()
            ]);

            if ($param['type'] == 1) {
                // 记录物流表
                $orderExpressModel = new IntegralOrderExpress();
                $orderExpressModel->insert([
                    'seller_id' =>0,
                    'order_id' => $param['order_id'],
                    'type' => 1,
                    'end_flag' => 2,
                    'create_time' => now()
                ]);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-5, '发货失败', $e->getMessage());
        }

        return dataReturn(0, '发货成功');
    }

    /**
     * 完成订单（后台手动完成，仅待收货 status=4 的订单可完成）
     * @param int $orderId
     * @return array
     */
    public function completeOrder(int $orderId) : array
    {
        $orderInfo = $this->orderModel->where('id', $orderId)->find();
        if (empty($orderInfo)) {
            return dataReturn(-1, '订单不存在');
        }

        if ($orderInfo['status'] != 4) {
            return dataReturn(-2, '订单不在待收货状态');
        }

        $this->orderModel->where('id', $orderId)->update([
            'status' => 6,
            'received_time' => now(),
            'update_time' => now()
        ]);

        return dataReturn(0, '订单已完成');
    }
}