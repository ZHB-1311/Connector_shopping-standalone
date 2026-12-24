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
namespace app\merchant\service;

use addons\integral\model\IntegralOrder;
use addons\integral\model\IntegralOrderExpress;
use think\facade\Db;

class IntegralOrderService
{
    protected $orderModel;
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->orderModel = new IntegralOrder();
    }

    /**
     * 获取订单列表
     * @param array $param
     * @return array
     */
    public function getOrderList(array $param) : array
    {
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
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

        $orderStatus = config('order.order_status');
        $list = $this->orderModel->where($where)->order('id desc')->paginate($param['limit'])->each(function ($item) use($orderStatus) {
            $item->status_txt = $orderStatus[$item->status] ?? '未知';
            // 明细来自 sp_order.details JSON，附加商品信息
            $goodsIds = [];
            foreach ($item->detail as $vo) { $goodsIds[] = intval($vo['goods_id']); }
            $goodsMap = [];
            if (!empty($goodsIds)) {
                foreach ((new Goods())->whereIn('id', array_unique($goodsIds))->select() as $g) {
                    $goodsMap[$g['id']] = $g;
                }
            }
            $details = [];
            foreach ($item->detail as $vo) {
                $arr = $vo->toArray();
                $arr['goods'] = $goodsMap[intval($arr['goods_id'])] ?? null;
                $details[] = $arr;
            }
            $item->detail = $details;
        });

        return dataReturn(0, 'success', $list);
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

        Db::startTrans();
        try {

            $this->orderModel->where('id', $param['order_id'])->where('seller_id', $this->sellerBase['seller_id'])->update([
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
                    'seller_id' => $this->sellerBase['seller_id'],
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
     * 订单详情
     * @param array $param
     * @return array
     */
    public function getOrderDetail(array $param) : array
    {
        try {

            $orderInfo = $this->orderModel->where('id', $param['id'])
                ->where('seller_id', $this->sellerBase['seller_id'])->find();
            // 明细来自 sp_order.details JSON，附加商品信息
            $goodsIds = [];
            foreach ($orderInfo->detail as $vo) { $goodsIds[] = intval($vo['goods_id']); }
            $goodsMap = [];
            if (!empty($goodsIds)) {
                foreach ((new Goods())->whereIn('id', array_unique($goodsIds))->select() as $g) {
                    $goodsMap[$g['id']] = $g;
                }
            }
            $details = [];
            foreach ($orderInfo->detail as $vo) {
                $arr = $vo->toArray();
                $arr['goods'] = $goodsMap[intval($arr['goods_id'])] ?? null;
                $details[] = $arr;
            }
            $orderInfo->detail = $details;
            $orderInfo['address_info'] = json_decode($orderInfo['address_info'], true);
            $orderStatus = config('order.order_status');
            $orderInfo['status_txt'] = $orderStatus[$orderInfo['status']] ?? '未知';

            return dataReturn(0, 'success', $orderInfo);
        } catch (\Exception $e) {
            return dataReturn(-10, $e->getMessage());
        }
    }

    /**
     * 完成订单
     * @param int $orderId
     * @return array
     */
    public function completeOrder(int $orderId) : array
    {
        return $this->orderModel->updateByWhere([
            'status' => 6,
            'received_time' => now(),
            'update_time' => now()
        ], [
            'id' => $orderId,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }
}