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

use app\common\model\goods\Goods;
use app\common\model\order\Order;
use app\common\model\order\OrderExpress;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderRefund;
use app\common\model\order\OrderStatusChange;
use app\common\model\system\SetExpress;
use app\common\model\user\User;
use app\common\model\system\Supply;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;
use think\facade\Log;
use app\common\traits\OrderItemsHelper;

class OrderService
{
    use OrderItemsHelper;

    protected $orderModel;
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));

        $this->orderModel = new Order();
    }

    /**
     * 获取订单列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $where = $this->buildWhere($param);

        $config = config('order');
        $payStatus = $config['pay_status'];
        $payWay = $config['pay_way'];
        $orderStatus = $config['order_status'];
        $orderType = $config['order_type'];
        $orderIdList = [];

        $orderList = $this->orderModel->with(['user'])->where($where)->order('id desc')->paginate($param['limit'])
            ->each(function ($item) use ($payStatus, $payWay, $orderStatus, $orderType, &$orderIdList) {
                $item->pay_status = $payStatus[$item->pay_status];
                $item->pay_way = $payWay[$item->pay_way];
                $item->status_txt = $orderStatus[$item->status];
                $item->refunded_price = 0;
                foreach ($item->detail as $vo) {
                    $item->refunded_price += $vo['refunded_price'];
                }
                if($item->ctype == 1){
                    $item->order_txt = $orderType[5];
                }else{
                    $item->order_txt = $orderType[$item->type];
                }

                $orderIdList[] = $item->id;
            });

        $refundModel = new OrderRefund();
        $refundList = $refundModel->getAllList([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['order_id', 'in', $orderIdList],
            ['status', '=', 1]
        ], 'id,order_id,user_id,status,refund_type')['data'];

        // 只取最新的状态
        $finalList = [];
        foreach ($refundList as $vo) {
            if (!isset($finalList[$vo['order_id']])) {
                $finalList[$vo['order_id']] = $vo->toArray();
            }
        }

        $orderList = $orderList->each(function ($item) use ($finalList) {
            $item->refund_status = 0;
            if (isset($finalList[$item->id])) {
                $item->refund_id = $item->id;
                $item->refund_status = $finalList[$item->id]['status'];
                $item->refund_type = $finalList[$item->id]['refund_type'];
            }
        });

        // 待发货的订单
        $orderList = $orderList->toArray();
        $orderList['unDelivery'] = $this->orderModel->where('seller_id', $this->sellerBase['seller_id'])
            ->where('pid', '<>', -1)->where('status', 3)->count('id');

        return dataReturn(0, 'success', $orderList);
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

            $orderInfo = $this->orderModel->where([
                'seller_id' => $this->sellerBase['seller_id'],
                'id' => $param['order_id'],
                'status' => 3,
                'is_del' => 1
            ])->find();
            if (empty($orderInfo)) {
                throw new \Exception('该订单异常，发货失败。');
            }

            // 是否有售后未处理
            $orderRefundModel = new OrderRefund();
            $refundInfo = $orderRefundModel->field('id')->where([
                'seller_id' => $this->sellerBase['seller_id'],
                'status' => 1,
                'order_id' => $param['order_id']
            ])->find();
            if (!empty($refundInfo)) {
                throw new \Exception('该订单有售后未处理，请先处理售后订单！');
            }

            // 部分发货
            if ($param['split_order']) {
                $this->splitOrder($param, $orderInfo);
            } else { // 正常发货
                $this->expressAll($param);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-2, $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 获取发货信息
     * @param int $orderId
     * @return array
     */
    public function getExpressInfo(int $orderId): array
    {
        $setExpressModel = new SetExpress();
        $expressList = $setExpressModel->getAllList([
            'status' => 1
        ], 'name,code', 'id asc')['data'];

        $firstItem = $this->getOrderItems($orderId, $this->sellerBase['seller_id'])[0] ?? null;
        $orderInfo = ['order_id' => $orderId, 'goods_id' => $firstItem ? $firstItem['goods_id'] : 0];
       $order = new Order();
      $ctype =  $order->where(['id'=>$orderId])->value('ctype');

     if(isset($ctype) && $ctype  == 1 ){  //供应产品
         $goodsInfo['type'] =1;
     }else{

         $goodsModel = new Goods();

         $goodsInfo = $goodsModel->findOne([
             'id' => $orderInfo['goods_id']
         ], 'type')['data'];


     }




        return dataReturn(0, 'success', [
            'express' => $expressList,
            'order_id' => $orderId,
            'goods_type' => $goodsInfo['type']
        ]);
    }

    /**
     * 获取发货信息
     * @param int $orderId
     * @return array
     */
    public function getShowExpressInfo(int $orderId): array
    {
        $setExpressModel = new SetExpress();
        $expressList = $setExpressModel->getAllList([
            'status' => 1
        ], 'name,code', 'id asc')['data'];

        $orderModel = new Order();
        $info = $orderModel->findOne([
            'id' => $orderId
        ])['data'];

        return dataReturn(0, 'success', [
            'express' => $expressList,
            'order_id' => $orderId,
            'info' => $info
        ]);
    }

    /**
     * 展示物流信息
     * @param array $param
     * @return array
     */
    public function showExpress(array $param): array
    {
        try {

            $orderInfo = $this->orderModel->findOne([
                'id' => $param['order_id'],
                'seller_id' => $this->sellerBase['seller_id'],
                'status' => 4,
                'is_del' => 1
            ], 'id')['data'];
            if (empty($orderInfo)) {
                return dataReturn(-3, "该订单未发货，不可操作。");
            }

            $this->orderModel->updateByWhere([
                'delivery_name' => $param['delivery_name'],
                'delivery_code' => $param['delivery_code'],
                'delivery_no' => $param['delivery_no'],
                'update_time' => now()
            ], [
                'id' => $param['order_id'],
                'seller_id' => $this->sellerBase['seller_id']
            ]);

        } catch (\Exception $e) {
            return dataReturn(-2, $e->getMessage());
        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 获取详情
     * @param int $orderId
     * @return array
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    public function showDetail(int $orderId): array
    {
        $info = $this->orderModel->with(['user'])
            ->where('seller_id', $this->sellerBase['seller_id'])->where('id', $orderId)->find()->toArray();
        $info['detail'] = array_map(function ($vo) {
            return $vo instanceof \app\common\model\order\OrderItem ? $vo->toArray() : (array)$vo;
        }, $info['detail'] ?? []);

        // 商品是否有退款信息
        $refundMap = [
            'goods' => [],
            'price' => 0,
            'num' => 0
        ];
        $refundAmount = 0;

        foreach ($info['detail'] as $vo) {
            if ($vo['refunded_price'] > 0) {
                $refundMap['goods'][] = $vo;
                $refundMap['price'] = $refundAmount += $vo['refunded_price'];
                $refundMap['num'] += $vo['refunded_num'];
            }
        }

        $orderExpressModel = new OrderExpress();
        $expressInfo = $orderExpressModel->findOne([
            'order_id' => $orderId,
            'seller_id' => $this->sellerBase['seller_id'],
            'type' => 1, // TODO 退货暂时不提供物流查询
        ])['data'];

        $detail = [];
        if (!empty($expressInfo)) {
            $detail = json_decode($expressInfo['express'], true);
        }

        return dataReturn(0, 'success', [
            'info' => $info,
            'status' => config('order.order_status'),
            'payWay' => config('order.pay_way'),
            'detail' => $detail,
            'refund' => $refundMap,
            'refund_amount' => $refundAmount
        ]);
    }

    /**
     * 处理导出
     * @param array $param
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function dealExport(array $param): array
    {
        $where = $this->buildWhere($param);

        $orderModel = new Order();
        $payStatus = config('order.pay_status');
        $orderStatus = config('order.order_status');

        if ($param['step'] == 1) {
            $totalNum = $orderModel->where($where)->count('id');
            $excelLineSize = 5000;
            if ($totalNum > $excelLineSize) {
                return dataReturn(-100, 'success', ceil($totalNum / $excelLineSize));
            }
        }

        $orderData = $this->getExportData($orderModel, $where, $payStatus, $orderStatus, $param['excel_page']);
        return dataReturn(0, 'success', $orderData);
    }

    /**
     * 获取导出数据
     * @param Order $orderModel
     * @param $where
     * @param $payStatus
     * @param $orderStatus
     * @param $page
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    private function getExportData(Order $orderModel, $where, $payStatus, $orderStatus, $page): array
    {
        $excelLineSize = 5000;
        $offset = ($page - 1) * $excelLineSize;
        $orderData[] = ['订单号', '收货人姓名', '收货人电话', '收货地址', '商品信息', '总价格', '实际支付', '邮费', '支付状态', '支付时间', '订单状态', '下单时间', '用户备注'];
        $list = $orderModel->with(['user'])->where($where)->order('id desc')->limit($offset, $excelLineSize)->select();

        foreach ($list as $vo) {
            $nameStr = '';
            foreach ($vo['detail'] as $v) {
                if (!empty($v['rule'])) {
                    $nameStr .= $v['goods_name'] . '  [' . $v['cart_num'] . '件 | '. $v['rule'] . "]\r\n";
                } else {
                    $nameStr .= $v['goods_name'] . '  [' . $v['cart_num'] . "件]\r\n";
                }
            }

            $orderData[] = [
                $vo['order_no'],
                $vo['address']['user_name'],
                $vo['address']['phone'],
                $vo['address']['province'] . $vo['address']['city'] . $vo['address']['county'] . $vo['address']['detail'],
                $nameStr,
                $vo['order_price'],
                $vo['pay_price'],
                $vo['pay_postage'],
                $payStatus[$vo['pay_status']],
                $vo['pay_time'],
                $orderStatus[$vo['status']],
                $vo['create_time'],
                $vo['remark']
            ];
        }

        return $orderData;
    }

    /**
     * 完成订单
     * @param int $orderId
     * @return array
     */
    public function completeOrder(int $orderId): array
    {
        $orderInfo = $this->orderModel->findOne([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', '=', $orderId]
        ])['data'];

        $res = $this->orderModel->updateByWhere([
            'status' => 6,
            'received_time' => now(),
            'update_time' => now()
        ], [
            'id' => $orderId,
            'seller_id' => $this->sellerBase['seller_id']
        ]);

        if ($res['code'] != 0) {
            return $res;
        }

        // 记录日志
        $orderStatusModel = new OrderStatusChange();
        $orderStatusModel->insertOne([
            'order_id' => $orderId,
            'seller_id' => $this->sellerBase['seller_id'],
            'original_status' => $orderInfo['status'],
            'new_status' => 6,
            'msg' => '订单完成',
            'operator_id' => session('admin_id'),
            'operator_name' => session('admin_name'),
            'create_time' => now()
        ]);

        return dataReturn(0, '操作成功');
    }

    /**
     * 构建搜索条件
     * @param array $param
     * @return array
     */
    private function buildWhere(array $param): array
    {
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['pid', '>=', 0];
        if (!empty($param['type'])) {
            if ($param['type'] == 5) {
                $where[] = ['is_del', '=', 2];
            }else if($param['type'] == 6){
                $where[] = ['ctype', '=', 1];
            } else {
                $where[] = ['is_del', '=', 1];
                $where[] = ['type', '=', $param['type']];
            }
        }

        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['pay_status'])) {
            $where[] = ['pay_status', '=', $param['pay_status']];
        }

        if (!empty($param['order_no'])) {
            $where[] = ['order_no', '=', $param['order_no']];
        }

        if (!empty($param['pay_order_no'])) {
            $where[] = ['pay_order_no', '=', $param['pay_order_no']];
        }

        if (!empty($param['pay_way'])) {
            $where[] = ['pay_way', '=', $param['pay_way']];
        }

        if (!empty($param['user_id'])) {
            $where[] = ['user_id', '=', $param['user_id']];
        }

        if (!empty($param['create_time'])) {
            $where[] = ['create_time', 'between', [$param['create_time'][0] . ' 00:00:00', $param['create_time'][1] . ' 23:59:59']];
        }

        return $where;
    }

    /**
     * 发送全部
     * @param array $param
     * @return array
     */
    protected function expressAll(array $param) : array
    {
        $this->orderModel->where('id', $param['order_id'])
            ->where('seller_id', $this->sellerBase['seller_id'])->update([
            'delivery_name' => $param['delivery_name'],
            'delivery_code' => $param['delivery_code'],
            'delivery_no' => $param['delivery_no'],
            'status' => 4,
            'delivery_time' => now()
        ]);

        // 记录订单状态
        $orderStatusModel = new OrderStatusChange();
        $orderStatusModel->insert([
            'order_id' => $param['order_id'],
            'seller_id' => $this->sellerBase['seller_id'],
            'original_status' => 3,
            'new_status' => 4,
            'msg' => '该订单已经发货',
            'operator_id' => session('admin_id'),
            'operator_name' => session('admin_name'),
            'create_time' => now()
        ]);

        if ($param['type'] == 1) {
            // 记录物流表
            $orderExpressModel = new OrderExpress();
            $orderExpressModel->insert([
                'order_id' => $param['order_id'],
                'seller_id' => $this->sellerBase['seller_id'],
                'type' => 1,
                'end_flag' => 2,
                'create_time' => now()
            ]);
        }

        return dataReturn(0);
    }

    /**
     * 拆单发货
     * @param array $param
     * @param Order $orderInfo
     * @return array
     */
    protected function splitOrder(array $param, Order $orderInfo) : array
    {
        $orderItems = $this->getOrderItems($param['order_id'], $this->sellerBase['seller_id']);

        $total = count($orderItems);
        // 发全部
        if ($total == count($param['order_detail_ids'])) {
            return $this->expressAll($param);
        }

        // 开始拆单
        $orderDetail = $orderItems;
        $sendId2Num = [];
        foreach ($param['order_detail_ids'] as $vo) {
            $sendId2Num[$vo['id']] = $vo['num'];
        }

        $sendDetail = [];
        $notSendDetail = [];
        $totalSendAmount = 0;
        foreach ($orderDetail as $vo) {
            if (isset($sendId2Num[$vo['id']])) {
                $sendDetail[] = $vo;
                $totalSendAmount += round($vo['price'] * $vo['cart_num'], 2);
            } else {
                $notSendDetail[] = $vo;
            }
        }

        $percent = $totalSendAmount / $orderInfo['order_price'];
        $vipDiscount = round($orderInfo['vip_discount'] * $percent, 2); // vip折扣
        $couponAmount = round($orderInfo['coupon_amount'] * $percent, 2); // 店铺券折扣
        $platformAmount = round($orderInfo['platform_coupon_amount'] * $percent, 2); // 平台券折扣
        $integralDiscount = round($orderInfo['integral_discount'] * $percent, 2); // 积分折扣
        $postage = round($orderInfo['postage'] * $percent, 2); // 邮费
        $experience = round($orderInfo['experience'] * $percent, 2); // 经验值
        $integral = round($orderInfo['integral'] * $percent, 2); // 积分
        $totalSendNum = array_sum($sendId2Num); // 累计发货数量
        $settleAmount = round($orderInfo['settle_amount'] * $percent, 2); // 累计结算金额
        $payPrice = round($orderInfo['pay_price'] * ($totalSendAmount / $orderInfo['order_price']), 2); // 实际支付金额

        // 拆分明细为可序列化数组
        $sendDetailArr = [];
        foreach ($sendDetail as $vo) {
            $sendDetailArr[] = $vo->toArray();
        }
        $notSendDetailArr = [];
        foreach ($notSendDetail as $vo) {
            $notSendDetailArr[] = $vo->toArray();
        }
        $rawAddress = $orderInfo->getData('address');

        // 写发货订单（明细/地址 JSON 合并在订单行上）
        $sendOrder = $orderInfo->getData();
        unset($sendOrder['id']);
        $sendOrder['seller_id'] = $orderInfo->seller_id;
        $sendOrder['pid'] = $orderInfo->id;
        $sendOrder['order_no'] = makeOrderNo('D');
        $sendOrder['total_num'] = $totalSendNum;
        $sendOrder['order_price'] = $totalSendAmount;
        $sendOrder['pay_price'] = $payPrice;
        $sendOrder['vip_discount'] = $vipDiscount;
        $sendOrder['coupon_amount'] = $couponAmount;
        $sendOrder['platform_coupon_amount'] = $platformAmount;
        $sendOrder['integral_discount'] = $integralDiscount;
        $sendOrder['pay_postage'] = $postage;
        $sendOrder['experience'] = $experience;
        $sendOrder['integral'] = $integral;
        $sendOrder['status'] = 4; // 待收货
        $sendOrder['settle_amount'] = $settleAmount;
        $sendOrder['create_time'] = now();
        $sendOrder['details'] = json_encode($sendDetailArr, JSON_UNESCAPED_UNICODE);
        $sendOrder['address'] = $rawAddress;

        $orderId = $this->orderModel->insertGetId($sendOrder);
        $param['order_id'] = $orderId;
        $this->expressAll($param);

        // 写入剩下的未发货订单
        $notSendOrder = $orderInfo->getData();
        unset($notSendOrder['id']);
        $notSendOrder['seller_id'] = $orderInfo->seller_id;
        $notSendOrder['pid'] = $orderInfo->id;
        $notSendOrder['order_no'] = makeOrderNo('D');
        $notSendOrder['total_num'] = $orderInfo->total_num - $totalSendNum;
        $notSendOrder['order_price'] = $orderInfo->order_price - $totalSendAmount;
        $notSendOrder['pay_price'] = $orderInfo->pay_price - $payPrice;
        $notSendOrder['vip_discount'] = $orderInfo->vip_discount - $vipDiscount;
        $notSendOrder['integral_discount'] = $orderInfo->integral_discount - $integralDiscount;
        $notSendOrder['coupon_amount'] = $orderInfo->coupon_amount - $couponAmount;
        $notSendOrder['platform_coupon_amount'] = $orderInfo->platform_coupon_amount - $platformAmount;
        $notSendOrder['pay_postage'] = $orderInfo->pay_postage - $postage;
        $notSendOrder['experience'] = $orderInfo->experience - $experience;
        $notSendOrder['integral'] = $orderInfo->integral - $integral;
        $notSendOrder['status'] = 3; // 待发货
        $notSendOrder['settle_amount'] = $orderInfo->settle_amount - $settleAmount;
        $notSendOrder['create_time'] = now();
        $notSendOrder['details'] = json_encode($notSendDetailArr, JSON_UNESCAPED_UNICODE);
        $notSendOrder['address'] = $rawAddress;

        $notSendOrderId = $this->orderModel->insertGetId($notSendOrder);

        // 记录订单状态
        $orderStatusModel = new OrderStatusChange();
        $orderStatusModel->insert([
            'order_id' => $notSendOrderId,
            'seller_id' => $orderInfo->seller_id,
            'original_status' => $orderInfo->status,
            'new_status' => $orderInfo->status,
            'msg' => '该订单待发货',
            'operator_id' => session('admin_id'),
            'operator_name' => session('admin_name'),
            'create_time' => now()
        ]);

        // 就得订单关闭
        $this->orderModel->where('id', $orderInfo->id)->where('seller_id', $orderInfo->seller_id)->update([
            'pid' => -1,
            'is_del' => 2,
            'update_time' => now()
        ]);

        return dataReturn(0);
    }
}