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

use addons\integral\model\IntegralActivity;
use addons\integral\model\IntegralActivityGoods;
use addons\integral\model\IntegralOrder;
use addons\integral\model\IntegralOrderExpress;
use app\common\model\goods\Goods;
use app\common\model\user\User;
use app\common\model\user\UserAddress;
use app\common\model\user\UserBalanceLog;
use app\common\model\user\UserIntegralLog;
use app\common\traits\OrderTrait;
use strategy\express\ExpressProvider;
use strategy\pay\PayProvider;
use think\facade\Db;
use think\facade\Log;
use utils\SparkTools;

class IntegralOrderService
{
    use OrderTrait;

    /**
     * 获取订单基础数据
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getOrderInfo(array $param, int $type = 1) : array
    {
        $orderData = json_decode($param['order_data'], true)[0];
        $goodsInfo = (new IntegralActivityGoods())->findOne([
            'activity_id' => $orderData['integral_id'],
            'goods_id' => $orderData['goods_id'],
            'sku' => $orderData['rule']
        ])['data'];

        $goodsName = (new Goods())->findOne(['id' => $orderData['goods_id']], 'name')['data']->name;
        $goodsInfo['name'] = $goodsName;

        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        $userInfo = (new User())->findOne(['id' => $userInfo['id']])['data'];
        $integral = $userInfo['integral'];
        $balance = $userInfo['balance'];

        $payWayConf = SparkTools::getPayWay();
        if (!empty($goodsInfo['sku'])) {
            $goodsInfo['sku'] = str_replace('※', ' ', $goodsInfo['sku']);
        }

        return dataReturn(0, 'success', [
            'goodsInfo' => $goodsInfo,
            'userInfo' => [
                'integral' => $integral,
                'balance' => $balance
            ],
            'payWayMap' => $payWayConf['payWayMap'],
            'pay_way' => $payWayConf['payWay'],
            'trail' => [
                'integral' => $goodsInfo['integral'] * $orderData['num'],
                'amount' => round($goodsInfo['price'] * $orderData['num'], 2)
            ]
        ]);
    }

    /**
     * 积分订单创建
     * @param array $param
     * @param int $type
     * @return array
     */
    public function createOrder(array $param, int $type = 1) : array
    {
        Db::startTrans();
        try {

            $param['platform'] = isset(request()->header()['x-csrf-token']) ? request()->header()['x-csrf-token'] : '';

            if (empty($param['address_id'])) {
                throw new \Exception('请选择收货地址');
            }

            $integralOrderModel = new IntegralOrder();
            $orderInfo = $param['goods']['0'];
            if ($type == 1) {
                $userInfo = getUserInfo();
            } else {
                $userInfo = getUserInfoInPlugin();
            }

            $goodsInfo = (new IntegralActivityGoods())->where([
                'activity_id' => $orderInfo['integral_id'],
                'goods_id' => $orderInfo['goods_id'],
                'sku' => $orderInfo['rule']
            ])->find();

            // 购买数量限制
            $integralActivityInfo = (new IntegralActivity())->where('id', $orderInfo['integral_id'])->find();
            if ($orderInfo['num'] > $integralActivityInfo['once_buy_limit']) {
                throw new \Exception('一次最多购买' . $integralActivityInfo['once_buy_limit'] . '件');
            }

            $orderPrice = $goodsInfo['price'] * $orderInfo['num'];
            $orderIntegral = $goodsInfo['integral'] * $orderInfo['num'];

            if ($goodsInfo['stock'] < $orderInfo['num']) {
                throw new \Exception('库存不足');
            }

            $userInfo = (new User())->field('integral,id,nickname,balance')->where('id', $userInfo['id'])->find();
            if ($userInfo['integral'] < $orderIntegral) {
                throw new \Exception('您的积分不足');
            }

            $payOrderNo = makeOrderNo('P');
            $orderNo = makeOrderNo('I');
            $payType = config('pay.pay_type');
            $sellerId = $integralActivityInfo['seller_id'];

            $addressInfo = (new UserAddress())->where('id', $param['address_id'])->find();

            $order = [
                'seller_id' => $sellerId,
                'order_no' => $orderNo,
                'pay_order_no' => $payOrderNo,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'activity_id' => $orderInfo['integral_id'],
                'activity_goods_id' => $goodsInfo['id'],
                'integral' => $orderIntegral,
                'price' => $orderPrice,
                'num' => $orderInfo['num'],
                'pay_way' => $payType[$param['pay_way']],
                'pay_status' => 1,
                'status' => 2, // 已确认/待支付
                'remark' => $param['remark'],
                'address_id' => $param['address_id'],
                'address_info' => json_encode($addressInfo),
                'create_time' => now()
            ];

            // 无需额外支付
            if ($goodsInfo['price'] == 0) {

                $order['pay_time'] = now();
                $order['pay_status'] = 2; // 已支付
                $order['status'] = 3; // 待发货

                // 1、写订单
                $orderId = $integralOrderModel->insertGetId($order);
                // 2、扣积分
                $this->decIntegral($userInfo, $orderIntegral, $orderId, $orderNo);
                // 3、维护销量和库存
                $this->dealIntegralStockAndSales($goodsInfo['id'], $orderInfo['integral_id'], $orderInfo['num']);

                Db::commit();
                return dataReturn(0, '下单成功');
            } else {

                // 1、写订单
                $orderId = $integralOrderModel->insertGetId($order);

                // 2、扣积分
                $this->decIntegral($userInfo, $orderIntegral, $orderId, $orderNo);
                $config = getConfByType('base');
                // 3、发起支付
                $payProvider = new PayProvider($param['pay_way']);
                $payParam = [
                    'out_trade_no' => $payOrderNo,
                    'total_amount' => $orderPrice,
                    'subject' => '购买积分商品',
                    'user_id' => $userInfo['id'],
                    'return_url' => rtrim($config['h5_domain'], '/')
                ];

                $platform = $param['platform'] ?? '';
                if ($param['pay_way'] == 'balance') {
                    if ($orderPrice > $userInfo['balance']) {
                        throw new \Exception('余额不足');
                    }

                    $res = $this->balancePay($order, $orderId);
                    // 4、维护销量和库存
                    $this->dealIntegralStockAndSales($goodsInfo['id'], $orderInfo['integral_id'], $orderInfo['num']);
                } else {
                    // 记录订单快检表
                    $overduePayType = config('pay.overdue_pay_type');
                    if (isset($overduePayType[$param['pay_way']])) {
                        $this->writeOverdueData($orderId, 6);
                    }
                    $res = $payProvider->payByPlatform($platform, $param['pay_way'], $payParam);
                }
                
                Db::commit();
                return dataReturn(202, $orderNo, $res);
            }

        } catch (\Exception $e) {
            Db::rollback();
            Log::error('积分下单失败：' . $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
            return dataReturn(-10, $e->getMessage());
        }
    }

    /**
     * 维护销量和库存
     * @param int $activityGoodsId
     * @param int $activityId
     * @param int $num
     * @return array
     */
    protected function dealIntegralStockAndSales(int $activityGoodsId, int $activityId, int $num) : array
    {
        $activityModel = new IntegralActivity();
        $activityGoodModel = new IntegralActivityGoods();

        $activityModel->field('id')->where('id', $activityId)->lock(true)->find();
        $activityModel->where('id', $activityId)->dec('stock', $num)->inc('sales', $num)->update();

        $activityGoodModel->field('id')->where('id', $activityGoodsId)->lock(true)->find();
        $activityGoodModel->where('id', $activityGoodsId)->dec('stock', $num)->inc('sales', $num)->update();

        return dataReturn(0);
    }

    /**
     * 扣除积分
     * @param $userinfo
     * @param int $integral
     * @param int $orderId
     * @param string $orderNo
     * @return void
     */
    protected function decIntegral($userinfo, int $integral, int $orderId, string $orderNo) : void
    {
        $userModel = new User();
        $userModel->field('id')->where('id', $userinfo['id'])->lock(true)->find();
        // 写积分变动日志
        (new UserIntegralLog())->insert([
            'type' => 4,
            'user_id' => $userinfo['id'],
            'username' => $userinfo['nickname'],
            'integral' => 0 - $integral,
            'order_id' => $orderId,
            'order_no' => $orderNo,
            'remark' => '兑换商品消耗',
            'create_time' => now()
        ]);
        $userModel->where('id', $userinfo['id'])->dec('integral', $integral)->update();
    }

    /**
     * 余额支付
     * @param array $order
     * @param int $orderId
     * @return array
     */
    private function balancePay(array $order, int $orderId) : array
    {
        $orderModel = new IntegralOrder();
        $userModel = new User();
        $userModel->where('id', $order['user_id'])->lock(true)->find();

        // 1、维护订单状态
        $orderModel->where('id', $orderId)->update([
            'pay_status' => 2,
            'status' => 3,
            'third_code' => '',
            'return_msg' => '',
            'pay_time' => now(),
            'update_time' => now()
        ]);

        // 2、扣除自己的余额
        $userModel->where('id', $order['user_id'])->dec('balance', $order['price'])->update();

        // 3、记录余额记录
        (new UserBalanceLog())->insert([
            'type' => 1,
            'user_id' => $order['user_id'],
            'balance' => 0 - $order['price'],
            'order_id' => $orderId,
            'order_no' => $order['order_no'],
            'remark' => '购买消耗',
            'create_time' => now()
        ]);

        return dataReturn(0, '下单成功');
    }

    /**
     * 获取积分订单记录
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getIntegralLog(array $param, int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        try {

            $orderStatus = config('order.order_status');
            $list = (new IntegralOrder())->with(['detail.goods'])->where([
                'user_id' => $userInfo['id']
            ])->order('id desc')->paginate($param['limit'])->each(function ($item) use ($orderStatus) {
                $item->status_txt = $orderStatus[$item->status];
                return $item;
            });

        } catch (\Exception $e) {
            return dataReturn(-10, $e->getMessage());
        }

        return dataReturn(0, 'success', $list);
    }

    /**
     * 订单详情
     * @param array $param
     * @param int $type
     * @return array
     */
    public function orderDetail(array $param, int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        try {

            $orderStatus = config('order.order_status');
            $orderInfo = (new IntegralOrder())
                ->field('order_no,activity_id,activity_goods_id,integral,price,num,create_time,pay_status,status,address_info,delivery_name,delivery_no')
                ->where('user_id', $userInfo['id'])
                ->where('id', $param['id'])->find();

            $goodsInfo = (new IntegralActivityGoods())->where([
                'id' => $orderInfo['activity_goods_id']
            ])->find();

            $goodsName = (new Goods())->where(['id' => $goodsInfo['goods_id']], 'name')->find();
            $goodsInfo['name'] = $goodsName['name'];
            $orderInfo['address_info'] = json_decode($orderInfo['address_info'], true);
            $orderInfo['status_txt'] = $orderStatus[$orderInfo['status']] ?? '未知';

        } catch (\Exception $e) {
            return dataReturn(-3, '订单信息错误' . $e->getMessage());
        }

        return dataReturn(0, 'success', [
            'orderInfo' => $orderInfo,
            'goodsInfo' => $goodsInfo
        ]);
    }

    /**
     * 获取物流信息
     * @param int $id
     * @param int $type
     * @return array
     */
    public function getExpressInfo(int $id, int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        $orderModel = new IntegralOrder();
        $orderInfo = $orderModel->findOne([
            'id' => $id,
            'user_id' => $userInfo['id']
        ])['data'];

        $detail = [];
        $addressStr = '';
        if (!empty($orderInfo)) {
            $orderExpressModel = new IntegralOrderExpress();
            $expressInfo = $orderExpressModel->findOne([
                'order_id' => $orderInfo['id'],
                'type' => 1 // TODO 退货暂时不提供路由
            ])['data'];

            // 无发货信息
            if (empty($expressInfo)) {
                return dataReturn(0);
            }

            $addressInfo = json_decode($orderInfo['address_info'], true);
            $addressStr = $addressInfo['province'] . $addressInfo['city'] . $addressInfo['county'] . $addressInfo['detail'];

            // 若查询结束了
            if ($expressInfo['end_flag'] == 1) {
                $detail = json_decode($expressInfo['express'], true);

                return dataReturn(0, 'success', [
                    'express_name' => $orderInfo['delivery_name'],
                    'delivery_no' => $orderInfo['delivery_no'],
                    'detail' => $detail,
                    'address' => $addressStr
                ]);
            }

            $expressProvider = new ExpressProvider('aliyun');
            if (!empty($expressInfo['express'])) {
                $detail = json_decode($expressInfo['express'], true);

                // 2小时查一次
                if ($expressInfo['end_flag'] == 2 && (time() - strtotime($expressInfo['update_time'])) > 7200) {

                    $detail = $expressProvider->getStrategy()->search([
                        'id' => $expressInfo['id'],
                        'order_id' => $orderInfo['id'],
                        'no' => $orderInfo['delivery_no'] . ':' . substr($addressInfo['phone'], 7, 4),
                        'type' => $orderInfo['delivery_code']
                    ])['data'];

                    $detail = json_decode($detail, true);
                }
            } else {

                $detail = $expressProvider->getStrategy()->search([
                    'id' => $expressInfo['id'],
                    'order_id' => $orderInfo['id'],
                    'no' => $orderInfo['delivery_no'] . ':' . substr($addressInfo['phone'], 7, 4),
                    'type' => $orderInfo['delivery_code']
                ])['data'];

                $detail = json_decode($detail, true);
            }

            $endFlag = 2;
            if ($detail['status'] == 0 && isset($detail['result']['deliverystatus'])
                && $detail['result']['deliverystatus'] >= 3) {
                $endFlag = 1;
            }

            $orderExpressModel->updateById([
                'end_flag' => $endFlag,
                'express' => json_encode($detail),
                'update_time' => now()
            ], $expressInfo['id']);
        }

        return dataReturn(0, 'success', [
            'express_name' => $orderInfo['delivery_name'],
            'delivery_no' => $orderInfo['delivery_no'],
            'detail' => $detail,
            'address' => $addressStr
        ]);
    }

    /**
     * 确认收货
     * @param int $id
     * @param int $type
     * @return array
     */
    public function received(int $id, int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        return (new IntegralOrder())->updateById([
            'user_id' => $userInfo['id'],
            'status' => 6,
            'received_time' => now(),
            'update_time' => now()
        ], $id);
    }
}