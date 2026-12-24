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

use addons\vip\model\VipCardUser;
use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCard;
use app\common\model\goods\GoodsRuleExtend;
use app\common\model\order\Order;
use app\common\model\order\OrderDetail;
use app\common\model\order\OrderRefund;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderOverdue;
use app\common\model\order\OrderStatusChange;
use app\common\model\system\Cart;
use app\common\model\system\SysSetting;
use app\common\model\user\User;
use app\common\model\user\UserIntegralLog;
use app\common\traits\OrderTrait;
use strategy\pay\PayProvider;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\Exception;
use think\facade\Db;
use think\facade\Log;
use utils\SparkTools;

class OrderService
{
    use OrderTrait;

    /**
     * 获取用户的订单列表
     * @param array $param
     * @param int $userId
     * @return array
     * @throws DbException
     */
    public function getUserOrderList(array $param, int $userId): array
    {
        $limit = intval($param['limit'] ?? 10);
        $status = $param['status'];
        $keywords = $param['keywords'];

        $where[] = ['pid', '>=', 0];
        // status = 0 表示待评价（兼容历史端入口）
        if ($status == 0) {
            $where[] = ['status', '=', 6];
            $where[] = ['user_comments', '=', 1];
        } else if ($status > 0) {
            $where[] = ['status', 'in', $status];
        }

        if (!empty($keywords)) {
            $where[] = ['order_no', '=', $keywords];
        }

        $orderStatus = config('order.order_status');
        $payWay = config('order.pay_way');
        $refundStatus = config('order.refund_status');

        $orderIdList = [];
        $orderModel = new Order();
        $orderList = $orderModel->with(['refund', 'sellerInfo'])
            ->field('id,seller_id,type,status,order_no,pay_way,pay_price,pay_status,user_comments,refund_status,create_time,ctype,details,delivery_no,delivery_name')
            ->where('user_id', $userId)
            ->where('is_del', 1)
            ->where('user_del', 1)
            ->where($where)->order('id desc')->paginate($limit)->each(function ($item) use ($orderStatus, $payWay, &$orderIdList, $refundStatus) {
                if ($item->refund_status > 1) {
                    $item->status_txt = $refundStatus[$item->refund_status] ?? '未知';
                } else {
                    $item->status_txt = $orderStatus[$item->status] ?? '未知';
                }

                $item->pay_txt = $payWay[$item->pay_way] ?? '未知';
                $item->pay_price = number_format($item->pay_price, 2);

                $applyMap = [];
                if (!empty($item->refund)) {
                    $applyData = json_decode($item->refund->apply_refund_data, true)['order_num_data'];
                    foreach ($applyData as $vo) {
                        $applyMap[$vo['order_detail_id']] = $vo['num'];
                    }
                }

                $orderIdList[] = $item->id;
                $details = $item->detail;
                foreach ($details as $key => $vo) {
                    if (isset($applyMap[$vo['id']])) {
                        $vo['apply_refund_num'] = $applyMap[$vo['id']];
                        $details[$key] = $vo;
                    }
                }
                $item->detail = $this->mapDetailImages($details);

                return $item;
            });

        return dataReturn(0, 'success', $orderList);
    }

    /**
     * 订单商品明细里的商品图（logo 快照）映射到实时水印缓存地址
     */
    private function mapDetailImages(array $details): array
    {
        foreach ($details as $key => $vo) {
            $logo = $vo['logo'] ?? '';
            if (!empty($logo)) {
                $vo['logo'] = \app\common\service\WatermarkService::mapUrlFor((string)$logo, 'image');
            }
            $details[$key] = $vo;
        }
        return $details;
    }

    /**
     * 获取待付款订单信息
     * @param array $param
     * @param array $type
     * @return array
     */
    public function prepareOrderParam(array $param, int $type = 1): array
    {

        try {

            // 平台支付方式
            $payWayConf = SparkTools::getPayWay();
            $orderData = json_decode($param['order_data'], true);
            // 试算基础数据结构
            $trail = [
                'address_id' => 0,
                'cart_id' => '',
                'goods' => [],
                'orderType' => 1, // 普通订单
                'other_order_param' => [],
                'pay_way' => '',
                'platform_coupon' => '', // 平台优惠券
                'remark' => [], // 商户的备注
                'seller_coupon' => [], // 商户的优惠券
                'useIntegral' => false, // 使用积分，这个版本暂不支持积分抵扣 v1.1.0
                'type'=>''  //是否为供应商品
            ];

            $cartId = [];


            foreach ($orderData as $vo) {
                if (isset($vo['cart_id'])) {
                    $cartId[] = $vo['cart_id'];
                }

                $trail['goods'][] = [
                    'goods_id' => $vo['id'],
                    'rule_id' => $vo['rule_id'],
                    'num' => $vo['num'],
                    'pinname' => isset($vo['pinname'])?$vo['pinname']:'',
                    'wprice'=>isset($vo['wprice'])?$vo['wprice']:0,
                ];
                // 订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单
                $trail['orderType'] = !isset($vo['order_type']) ? 1 : $vo['order_type'];
            }
            $trail['cart_id'] = implode(",", $cartId);
            $trail['pay_way'] = $payWayConf['payWay'];

            // 是否拥有超级会员
            if ($type == 1) {
                $userInfo = getUserInfo();
            } else {
                $userInfo = getFrontUserInfo();
            }

            $vipCardUserModel = new VipCardUser();
            $vipUserInfo = $vipCardUserModel->field('id')->where([
                'user_id' => $userInfo['id'],
                'status' => 1
            ])->find();

            return dataReturn(0, 'success', [
                'trail' => $trail,
                'payWayMap' => $payWayConf['payWayMap'],
                'vipConf' => getConfByType('shop_user_level'),
                'svip' => !empty($vipUserInfo),
            ]);
        } catch (\Exception $e) {

            Log::error('PC端订单进入异常: ' . formatError($e));
            return dataReturn(-2, '订单异常');
        }
    }



    /**
     * 获取待付款供应订单信息
     * @param array $param
     * @param array $type
     * @return array
     */
    public function prepareOrderParamSupply(array $param, int $type = 1): array
    {

        try {

            // 平台支付方式
            $payWayConf = SparkTools::getPayWay();
            $orderData = json_decode($param['order_data'], true);
            // 试算基础数据结构
            $trail = [
                'address_id' => 0,
                'cart_id' => '',
                'goods' => [],
                'orderType' => 1, // 普通订单
                'other_order_param' => [],
                'pay_way' => '',
                'platform_coupon' => '', // 平台优惠券
                'remark' => [], // 商户的备注
                'seller_coupon' => [], // 商户的优惠券
                'useIntegral' => false, // 使用积分，这个版本暂不支持积分抵扣 v1.1.0
                'type'=>''  //是否为供应商品
            ];

            $cartId = [];


            foreach ($orderData as $vo) {
                if (isset($vo['cart_id'])) {
                    $cartId[] = $vo['cart_id'];
                }

                $trail['goods'][] = [
                    'goods_id' => $vo['id'],
                    'num' => $vo['num'],
                ];
                // 订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单
                $trail['orderType'] = !isset($vo['order_type']) ? 1 : $vo['order_type'];
            }
            $trail['cart_id'] = implode(",", $cartId);
            $trail['pay_way'] = $payWayConf['payWay'];
            $trail['typey']='supplyType';

            // 是否拥有超级会员
            if ($type == 1) {
                $userInfo = getUserInfo();
            } else {
                $userInfo = getFrontUserInfo();
            }

            $vipCardUserModel = new VipCardUser();
            $vipUserInfo = $vipCardUserModel->field('id')->where([
                'user_id' => $userInfo['id'],
                'status' => 1
            ])->find();

            return dataReturn(0, 'success', [
                'trail' => $trail,
                'payWayMap' => $payWayConf['payWayMap'],
                'vipConf' => getConfByType('shop_user_level'),
                'svip' => !empty($vipUserInfo),
            ]);
        } catch (\Exception $e) {

            Log::error('PC端订单进入异常: ' . formatError($e));
            return dataReturn(-2, '订单异常');
        }
    }

    /**
     * 查询订单详情
     * @param int $id
     * @param int $userId
     * @return array
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    public function getOrderDetail(int $id, int $userId): array
    {
        $orderStatus = config('order.order_status');
        $payWay = config('order.pay_way');
        $orderModel = new Order();

        // 订单信息
        $field = 'id,seller_id,pid,type,coupon_amount,create_time,order_no,order_price,pay_order_no,pay_postage,pay_price,pay_status,
        pay_time,pay_way,refund_status,received_time,status,vip_discount,delivery_time,delivery_name,delivery_no,
        integral_discount,third_code,platform_coupon_amount,ctype,details,address,
        user_comments,total_num,remark,cancel_time';
        $orderInfo = $orderModel->with(['refund', 'sellerInfo'])->field($field)
            ->where('id', $id)->where('user_id', $userId)->where('user_del', 1)->find();



        if (empty($orderInfo)) {
            return dataReturn(-11, '订单信息错误');
        }

        $applyMap = [];
        if (!empty($orderInfo['refund'])) {
            $applyData = json_decode($orderInfo['refund']->apply_refund_data, true)['order_num_data'];
            foreach ($applyData as $vo) {
                $applyMap[$vo['order_detail_id']] = $vo['num'];
            }
        }

        $details = $orderInfo->detail;
        foreach ($details as $key => $vo) {
            if (isset($applyMap[$vo['id']])) {
                $vo['apply_refund_num'] = $applyMap[$vo['id']];
                $details[$key] = $vo;
            }
        }
        $orderInfo->detail = $this->mapDetailImages($details);

        if (empty($orderInfo)) {
            return dataReturn(-1, '订单信息错误');
        }

        $totalRefundAmount = 0;
        foreach ($details as $vo) {
            $totalRefundAmount += $vo['refunded_price'];
        }

        $orderInfo['status_txt'] = $orderStatus[$orderInfo['status']] ?? '未知';
        $orderInfo['pay_txt'] = $payWay[$orderInfo['pay_way']] ?? '未知';

        $orderInfo['can_refund'] = true;
        if (!empty($orderInfo['received_time'])) {
            $refundValidateDay = getConfByType('shop_refund')['refund_validate_day'];
            if ((time() - strtotime($orderInfo['received_time'])) > $refundValidateDay * 86400) {
                $orderInfo['can_refund'] = false;
            }
        }

        // 确认订单商品性质
        $goodsModel = new Goods();
        $goodsInfo = $goodsModel->field('type')->where([
            'id' => $details[0]['goods_id'] ?? 0
        ])->find();
        if (!empty($goodsInfo) && $goodsInfo['type'] == 3) {

            $cardInfo = (new GoodsCard())->where('goods_id', $details[0]['goods_id'])->find();
            $goodsInfo['card_no'] = $cardInfo['card_no'];
            $goodsInfo['card_secret'] = $cardInfo['card_secret'];
        }
        
      $rlist=  OrderRefund::where('order_id',$id)->select();
      

        return dataReturn(0, 'success', [
            'order' => $orderInfo,
              'rlist' => $rlist??[],
            'goodsInfo' => $goodsInfo,
            'totalRefundAmount' => $totalRefundAmount
        ]);
    }

    /**
     * 试算
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function doTrial(array $param, int $userId): array
    {
        return $this->dealTrial($param, $userId);
    }

    /**
     * 试算
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function doTrialType(array $param, int $userId): array
    {
        return $this->dealTrialType($param, $userId);
    }

    /**
     * 创建订单
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function createOrderType(array $param, int $userId): array
    {

        if (empty($param['goods'])) {
            return dataReturn(-11, "购买商品信息错误");
        }

        if (empty($param['pay_way'])) {
            return dataReturn(-10, "请先开启支付");
        }


        Db::startTrans();
        try {

            // 处理订单数据
            $orderParam = $this->dealCreateOrderType($param, $userId);

            if ($orderParam['code'] != 0) {
                throw new Exception($orderParam['msg'], $orderParam['code']);
            }
            $orderParam = $orderParam['data'];
            $orderParam['orderGoodsList'] = array_values($orderParam['orderGoodsList']);

            // 处理购物车
            if (!empty($param['cart_id'])) {
                (new Cart())->whereIn('id', $param['cart_id'])->where('user_id', $userId)->delete();
            }

            // 无需实际支付的
            if ($orderParam['calcParam']['total_real_pay'] <= 0) {

                // 删除快检表的数据，防止过多的扫描
                $overdueModel = new OrderOverdue();
                $overdueModel->delById($orderParam['originalId'], 'order_id');

                $orderModel = new Order();
                $orderIds = $orderModel->where('original_id', $orderParam['originalId'])->column('id');

                $res = $this->completeOrder([
                    'seller_ids' => $orderParam['sellerIds'],
                    'id' => $orderParam['originalId'],
                    'orderIds' => $orderIds,
                    'pay_order_no' => $orderParam['originalPayOrderNo'],
                    'goods_id' => $orderParam['oneGoodsId'], // 其中一个商品id，用于处理卡密商品，卡密商品无法加入购物车购买，因此只有一个
                    'user_id' => $userId,
                    'order_price' => $orderParam['calcParam']['total_amount'],
                    'pay_price' => $orderParam['calcParam']['total_real_pay'],
                    'type' => 1, // 普通订单
                    'typey'=>$param['typey']
                ]);

                // 处理积分抵扣
                if (!empty($param['useIntegral'])) {
                    $this->decIntegral([
                        'id' => $orderParam['originalId'],
                        'order_no' => $orderParam['originalPayOrderNo'],
                        'user_id' => $userId,
                        'integralDiscount' => $orderParam['calcParam']['total_integral_discount'],
                    ]);
                }

                Db::commit();
                return $res;
            }

            $config = getConfByType('base');

            // 发起支付
            $payProvider = new PayProvider($param['pay_way']);
            $payParam = [
                'out_trade_no' => $orderParam['originalPayOrderNo'],
                'total_amount' => $orderParam['calcParam']['total_real_pay'],
                'subject' => count($orderParam['orderGoodsList']) >= 2 ?
                    $config['website_title'] . '合并订单共' .  $orderParam['calcParam']['total_num'] . '件'
                    : $orderParam['orderGoodsList'][0]['name'],
                'user_id' => $userId,
                'return_url' => rtrim($config['h5_domain'], '/')
            ];

            $platform = $param['platform'] ?? '';
            $ty=0;
            if(isset($param['typey'])){
                $ty=1;
            }

            $res = $payProvider->payByPlatform($platform, $param['pay_way'], $payParam,$ty);

            Db::commit();
            return dataReturn(0, $orderParam['originalOrderNo'], $res);
        } catch (\Exception $e) {


            Db::rollback();
            Log::error('订单创建失败:' . formatError($e));
            return dataReturn(-11, $e->getMessage());
        }
    }

    /**
     * 创建订单
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function createOrder(array $param, int $userId): array
    {
        if (empty($param['goods'])) {
            return dataReturn(-11, "购买商品信息错误");
        }

        if (empty($param['pay_way'])) {
            return dataReturn(-10, "请先开启支付");
        }


        Db::startTrans();
        try {

            // 处理订单数据
            $orderParam = $this->dealCreateOrder($param, $userId);
            if ($orderParam['code'] != 0) {
                throw new Exception($orderParam['msg'], $orderParam['code']);
            }
            $orderParam = $orderParam['data'];
            $orderParam['orderGoodsList'] = array_values($orderParam['orderGoodsList']);

            // 处理购物车
            if (!empty($param['cart_id'])) {
                (new Cart())->whereIn('id', $param['cart_id'])->where('user_id', $userId)->delete();
            }

            // 无需实际支付的
            if ($orderParam['calcParam']['total_real_pay'] <= 0) {
                // 删除快检表的数据，防止过多的扫描
                $overdueModel = new OrderOverdue();
                $overdueModel->delById($orderParam['originalId'], 'order_id');

                $orderModel = new Order();
                $orderIds = $orderModel->where('original_id', $orderParam['originalId'])->column('id');

                $res = $this->completeOrder([
                    'seller_ids' => $orderParam['sellerIds'],
                    'id' => $orderParam['originalId'],
                    'orderIds' => $orderIds,
                    'pay_order_no' => $orderParam['originalPayOrderNo'],
                    'goods_id' => $orderParam['oneGoodsId'], // 其中一个商品id，用于处理卡密商品，卡密商品无法加入购物车购买，因此只有一个
                    'user_id' => $userId,
                    'order_price' => $orderParam['calcParam']['total_amount'],
                    'pay_price' => $orderParam['calcParam']['total_real_pay'],
                    'type' => 1 // 普通订单
                ]);

                // 处理积分抵扣
                if (!empty($param['useIntegral'])) {
                    $this->decIntegral([
                        'id' => $orderParam['originalId'],
                        'order_no' => $orderParam['originalPayOrderNo'],
                        'user_id' => $userId,
                        'integralDiscount' => $orderParam['calcParam']['total_integral_discount'],
                    ]);
                }

                Db::commit();
                return $res;
            }

            $config = getConfByType('base');
            
         

            // 发起支付
            $payProvider = new PayProvider($param['pay_way']);
            $payParam = [
                'out_trade_no' => $orderParam['originalPayOrderNo'],
                'total_amount' => $orderParam['calcParam']['total_real_pay'],
                'subject' => count($orderParam['orderGoodsList']) >= 2 ?
                    $config['website_title'] . '合并订单共' .  $orderParam['calcParam']['total_num'] . '件'
                    : $orderParam['orderGoodsList'][0]['name'],
                'user_id' => $userId,
                'return_url' => rtrim($config['h5_domain'], '/')
            ];

            $platform = $param['platform'] ?? '';

            $res = $payProvider->payByPlatform($platform, $param['pay_way'], $payParam);

            Db::commit();
            return dataReturn(0, $orderParam['originalOrderNo'], $res);
        } catch (\Exception $e) {


            Db::rollback();
            Log::error('订单创建失败:' . formatError($e));
            return dataReturn(-11, $e->getMessage());
        }
    }

    /**
     * 获取订单信息
     * @param array $param
     * @return array
     */
    public function getOrderInfoByOrderNo(array $param): array
    {
        // 普通订单
        if ($param['type'] == 1) {
            $orderModel = new OrderOriginal();
            $info = $orderModel->findOne([
                'order_no' => $param['order_no']
            ], 'id,type,order_no,create_time,pay_way,pay_price,pay_status')['data'];
        } else {
            $info = (new Order())->findOne(['order_no' => $param['order_no']], 'id,type,order_no,create_time,pay_way,pay_price,pay_status')['data'];
        }

        return dataReturn(0, 'success', $info);
    }

    /**
     * 获取营销插件配置
     * @param int $goodsId
     * @return array
     */
    public function getMarketingConfig(int $goodsId): array
    {
        // 会员等级折扣
        $vipConf = getConfByType('shop_user_level');
        $config['userVip'] = ($vipConf['user_level_open'] == 1) ? 1 : 0;

        // 优惠券是否开启
        $config['coupon'] = hasInstalled('coupon') ? 1 : 0;

        // 分销检测
        $config['agent'] = 0;
        if (hasInstalled('agent')) {
            $userInfo = getUserInfo();
            $userInfo['goods_id'] = $goodsId;
            $agentConfig = event('CheckNowUserCanShare', $userInfo)[0];
            $config['agent'] = $agentConfig['data'] ? 1 : 0;
        }

        // 检测积分抵扣的开关
        $config['integral'] = 0;
        if (hasInstalled('integral')) {
            $config['integral'] = (getConfByType('integral')['exchange_open'] == 1) ? 1 : 0;
        }

        // 是否安装了客服
        $config['chat'] = hasInstalled('chat') ? 1 : 0;

        return dataReturn(0, 'success', $config);
    }

    /**
     * 获取支付基础配置
     * @param int $userId
     * @return array
     */
    public function getPayConfig(int $userId): array
    {
        $sysSettingModel = new SysSetting();
        $config = $sysSettingModel->getOpenWay();

        return dataReturn(0, 'success', [
            'config' => $config['data'],
            'balance' => User::where('id', $userId)->find()->balance
        ]);
    }

    /**
     * 获取订单状态
     * @param string $payOrder
     * @return array
     */
    public function getOrderStatus(string $payOrder): array
    {
        $orderModel = new Order();
        return $orderModel->findOne([
            'pay_order_no' => $payOrder
        ], 'pay_status');
    }

    /**
     * 处理卡密商品
     * @param $param
     * @return array
     */
    public function dealCardGoods($param) : array
    {
        try {

            $orderModel = new Order();
            $goodsModel = new Goods();
            $orderStatusModel = new OrderStatusChange();
            $goodCardModel = new GoodsCard();

            $orderList = $orderModel->where('pay_order_no', $param['pay_order_no'])->select()->toArray();

            foreach ($orderList as $orderInfo) {
                // 确定商品类型（明细来自 sp_order.details JSON）
                $items = $this->getOrderItems($orderInfo['id']);
                $orderDetailInfo = $items[0] ?? null;
                if (empty($orderDetailInfo)) {
                    return dataReturn(0);
                }

                $goodsInfo = $goodsModel->field('type')->where([
                    'id' => $orderDetailInfo['goods_id']
                ])->find();

                // 非卡密不处理
                if ($goodsInfo['type'] != 3) {
                    return dataReturn(0);
                }

                // 设置为已发货
                $orderModel->where('id', $orderInfo['id'])->update([
                    'status' => 4,
                    'delivery_time' => now()
                ]);

                // 记录订单状态
                $orderStatusModel->insert([
                    'order_id' => $orderInfo['id'],
                    'original_status' => 3,
                    'new_status' => 4,
                    'msg' => '该订单已经发货',
                    'create_time' => now()
                ]);

                // 检测卡密数据
                $info = $goodCardModel->where('goods_id', $orderInfo['goods_id'])->where('status', 1)->lock(true)->find();
                if (empty($info)) {
                    return dataReturn(-10, '卡密商品库存不足');
                }

                $goodCardModel->where('id', $info['id'])->update([
                    'status' => 2, // 已使用
                    'order_id' => $orderInfo['id'],
                    'update_time' => now()
                ]);
            }

        } catch (\Exception $e) {
            Log::error('维护卡密错误: ' . formatError($e));
            return dataReturn(-11, $e->getMessage());
        }

        return dataReturn(0);
    }

    /**
     * 处理积分抵扣扣减
     * @param $orderInfo
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function decIntegral($orderInfo) : array
    {
        $config = getConfByType('integral');
        $ratio = $config['deduction_ratio'];
        $integral = $orderInfo['integralDiscount'] * $ratio;
        if ($integral <= 0) {
            return dataReturn(0);
        }

        $userModel = new User();
        $userInfo = $userModel->where('id', $orderInfo['user_id'])->lock(true)->find();

        // 记录积分变动记录
        (new UserIntegralLog())->insert([
            'type' => 9,
            'user_id' => $userInfo['id'],
            'username' => $userInfo['nickname'],
            'integral' => 0 - $integral,
            'order_id' => $orderInfo['id'],
            'order_no' => $orderInfo['order_no'],
            'remark' => '购物抵扣',
            'create_time' => now()
        ]);

        $userModel->where('id', $orderInfo['user_id'])->dec('integral', $integral)->update();
        return dataReturn(0);
    }
}