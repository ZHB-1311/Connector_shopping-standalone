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

namespace addons\seckill\service;

use addons\seckill\model\SeckillActivity;
use addons\seckill\model\SeckillActivityGoods;
use addons\seckill\model\SeckillOrder;
use addons\seckill\model\SeckillTime;
use app\common\model\goods\Goods;
use app\common\model\order\Order;
use app\common\model\order\OrderOverdue;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderStatusChange;
use app\common\model\user\User;
use app\common\model\user\UserAddress;
use strategy\pay\PayProvider;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;
use think\facade\Log;
use utils\SparkTools;

class OrderService
{
    // 秒杀的商品规格key %u: activity_id, %u: sku
    protected $seckillKey = 'seckill:%u:%s';

    // 秒杀限制信息key %u: activity_id
    protected $seckillLimitKey = 'seckill_limit:%u';

    /**
     * 秒杀商品信息
     * @param array $param
     * @return array
     */
    public function seckillGoodsInfo(array $param): array
    {
        $orderData = json_decode($param['order_data'] ?? '', true)[0] ?? [];
        if (empty($orderData['id'])) {
            return dataReturn(-1, '参数错误');
        }
        $res = $this->checkSeckill(intval($orderData['id']));

        if ($res['code'] != 0) {
            return $res;
        }

        // 秒杀信息
        $seckillGoodsModel = new SeckillActivityGoods();
        $where[] = ['activity_id', '=', $orderData['id']];
        if (!empty($orderData['rule'])) {
            $where[] = ['sku', '=', $orderData['rule']];
        }
        $goodsList = $seckillGoodsModel->getAllList($where, 'image,sku,seckill_price as price')['data'];

        foreach ($goodsList as $key => $vo) {
            $goodsList[$key]['name'] = $res['data']['info']['name'];
            $goodsList[$key]['num'] = $orderData['num'];
        }

        $payWayConf = SparkTools::getPayWay();
        $return = [
            'payWayMap' => $payWayConf['payWayMap'],
            'pay_way' => $payWayConf['payWay'],
            'goodsList' => $goodsList
        ];

        return dataReturn(0, 'success', $return);
    }

    /**
     * 订单试算
     * @param array $param
     * @param int $type
     * @return array
     */
    public function trail(array $param, int $type = 1): array
    {
        // 商品信息
        $orderData = json_decode($param['goods'] ?? '', true)[0] ?? [];
        if (empty($orderData['id'])) {
            return dataReturn(-1, '参数错误');
        }

        $seckillGoodsModel = new SeckillActivityGoods();
        $where[] = ['activity_id', '=', $orderData['id']];
        if (!empty($orderData['rule'])) {
            $where[] = ['sku', '=', $orderData['rule']];
        }
        $goodsInfo = $seckillGoodsModel->findOne($where, 'image,sku,seckill_price as price,goods_id,seller_id')['data']->toArray();

        $totalPrice = round($goodsInfo['price'] * $orderData['num'], 2);
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        // 秒杀商品同样走统一运费口径：用原商品（sp_goods）的运费配置计算，虚拟/卡密不计算
        $postage = 0;
        $freightSnapshot = [];
        $freightFreeReason = null;
        $freightError = null;
        $goods = (new Goods())->where('id', intval($goodsInfo['goods_id'] ?? 0))->find();
        if ($goods) {
            $goodsArr = $goods->toArray();
            $goodsType = intval($goodsArr['type'] ?? 1) === 1 ? 1 : 0;
            $isVipFree = false;
            if ($goodsType === 1) {
                $vipRes = event('VipConfig', ['user_id' => intval($userInfo['id'] ?? 0)]);
                $vipData = $vipRes[0]['data'] ?? [];
                $isVipFree = (intval($vipData['hasVip'] ?? 0) === 1 && intval($vipData['freePostage'] ?? 0) === 1);
            }
            $freightRes = (new \app\common\service\FreightService())->calcAll([
                intval($goodsArr['seller_id'] ?? 0) => [
                    'goods_type' => $goodsType,
                    'items' => [[
                        'freight' => intval($goodsArr['freight'] ?? 2),
                        'postage' => $goodsArr['postage'] ?? 0,
                        'shipping_tpl_id' => intval($goodsArr['shipping_tpl_id'] ?? 0),
                        'num' => intval($orderData['num']),
                        'weight' => (float)($goodsArr['weight'] ?? 0) * intval($orderData['num']),
                        'volume' => (float)($goodsArr['volume'] ?? 0) * intval($orderData['num']),
                    ]],
                    'goods_base_amount' => $totalPrice,
                    'vip_free' => $isVipFree,
                ],
            ], intval($param['address_id'] ?? 0));
            if ($freightRes['code'] != 0) {
                $freightError = $freightRes['msg'] ?? '运费计算失败';
            } else {
                foreach ($freightRes['data'] as $fr) {
                    $postage = $fr['postage_fee'];
                    $freightSnapshot = $fr['freight_snapshot'];
                    $freightFreeReason = $fr['free_reason'];
                }
            }
        } else {
            $freightError = '秒杀商品不存在';
        }
        if ($freightError !== null) {
            return dataReturn(-14, $freightError);
        }

        $realPay = round($totalPrice + $postage, 2);

        $userBalance = (new User())->findOne(['id' => $userInfo['id']], 'balance')['data']->balance;
        $price = $goodsInfo['price'];

        return dataReturn(0, 'success', compact('totalPrice', 'postage', 'realPay', 'userBalance', 'price', 'freightSnapshot', 'freightFreeReason'));
    }

    /**
     * 检查秒杀数据
     * @param int $seckillId
     * @return array
     */
    public function checkSeckill(int $seckillId = 0): array
    {
        if ($seckillId <= 0) {
            return dataReturn(-1, '该活动已结束');
        }
        // 获取秒杀信息
        $seckillActivity = new SeckillActivity();
        $info = $seckillActivity->findOne([
            ['id', '=', $seckillId],
            ['status', '=', 2],
            ['is_show', '=', 1],
            ['check_status', '=', 2],
            ['start_time', '<', now()],
            ['end_time', '>', now()]
        ])['data'];

        if (empty($info)) {
            return dataReturn(-1, '该活动已结束');
        }

        // 检测活动时间
        $activityTime = (new SeckillTime())->findOne([
            'id' => $info['seckill_time_id'],
            'status' => 1
        ])['data'];
        if (empty($activityTime)) {
            return dataReturn(-2, '活动信息异常');
        }

        $nowHour = date('H');
        if ($nowHour < $activityTime['start_hour']) {
            return dataReturn(-3, '活动尚未开始');
        }

        if ($nowHour > ($activityTime['start_hour'] + $activityTime['continue_hour'])) {
            return dataReturn(-4, '活动已经开始');
        }

        return dataReturn(0, 'success', compact('info', 'activityTime'));
    }

    /**
     * 创建订单
     * @param array $param
     * @param int $type
     * @return array
     */
    public function createOrder(array $param, int $type = 1): array
    {
        // 商品信息
        $orderData = json_decode($param['goods'] ?? '', true)[0] ?? [];
        if (empty($orderData['id'])) {
            return dataReturn(-1, '参数错误');
        }
        $redis = getRedisHandler();

        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        if (empty($userInfo)) {
            return dataReturn(-13, '请先登陆');
        }

        // 检测下单条件
        $checkRes = $this->preCheck($redis, $orderData, $userInfo);
        if ($checkRes['code'] != 0) {
            return $checkRes;
        }

        $seckillActivityInfo = (new SeckillActivity())->findOne(['id' => $orderData['id']])['data'];
        if (empty($seckillActivityInfo)) {
            return dataReturn(-9, '活动信息异常');
        }

        $seckillGoodsInfo = (new SeckillActivityGoods())->findOne([
            'activity_id' => $orderData['id'],
            'goods_id' => $seckillActivityInfo['goods_id'],
            'sku' => $orderData['rule']
        ], 'image,seckill_price')['data'];
        if (empty($seckillGoodsInfo)) {
            return dataReturn(-10, '活动商品异常');
        }
        $seckillActivityInfo['image'] = $seckillGoodsInfo['image'];
        $seckillActivityInfo['seckill_price'] = $seckillGoodsInfo['seckill_price'];
        $param['seller_id'] = $sellerId = $seckillActivityInfo['seller_id'];

        Db::startTrans();
        try {

            // 执行创建订单
            $orderCreateRes = $this->dealCreateOrder($param, $orderData, $seckillActivityInfo, $type);
            if ($orderCreateRes['code'] != 0) {
                $key = sprintf($this->seckillKey, $orderData['id'], $orderData['rule']);
                $redis->incrby($key, $orderData['num']); // 还原redis库存
                Db::rollback();
                return $orderCreateRes;
            }

            // 无需实际支付的
            if ($orderCreateRes['data']['calcParam']['realPay'] <= 0) {
                // 删除快检表的数据，防止过多的扫描
                $overdueModel = new OrderOverdue();
                $overdueModel->delById($orderCreateRes['data']['orderId'], 'order_id');

                $res =  $this->completeOrder([
                    'seller_id' => $sellerId,
                    'seckill_id' => $orderData['id'],
                    'sku' => $orderData['rule'],
                    'id' => $orderCreateRes['data']['orderId'],
                    'pay_order_no' => $orderCreateRes['data']['payOrderNo'],
                    'num' => $orderData['num'],
                    'type' => 3 // 秒杀
                ]);
                Db::commit();

                return $res;
            }

            $config = getConfByType('base');
            // 站内一个在线支付都没开启时：只落单、不发起支付。
            // 否则 PayProvider 会拿空配置去调微信/支付宝，直接抛异常把刚创建好的订单一起回滚掉
            $payWayConf = SparkTools::getPayWay();
            if (empty($payWayConf['payWay'])) {
                Db::commit();
                return dataReturn(0, $orderCreateRes['data']['orderNo'], [
                    // 订单 id：前端用它跳「我的订单」
                    'order_id' => $orderCreateRes['data']['orderId'],
                    // 打标：这笔单是「只下单未支付」，前端据此提示
                    'waiting_pay' => 1
                ]);
            }
            // 发起支付
            $payProvider = new PayProvider($param['pay_way']);
            $payParam = [
                'out_trade_no' => $orderCreateRes['data']['payOrderNo'],
                'total_amount' => $orderCreateRes['data']['calcParam']['realPay'],
                'subject' => $seckillActivityInfo['name'],
                'user_id' => $userInfo['id'],
                'return_url' => rtrim($config['h5_domain'], '/')
            ];

            $platform = $param['platform'] ?? '';
            $res = $payProvider->payByPlatform($platform, $param['pay_way'], $payParam);

            Db::commit();
            return dataReturn(0, $orderCreateRes['data']['orderNo'], $res);
         } catch (\Throwable $e) {
            $key = sprintf($this->seckillKey, $orderData['id'], $orderData['rule']);
            $redis->incrby($key, $orderData['num']); // 还原redis库存
            Db::rollback();
            Log::error('秒杀下单错误: ' . formatError($e));
            return dataReturn(-12, '系统错误');
        }
    }

    /**
     * 前置订单检测
     * @param \Redis $redis
     * @param array $orderData
     * @param array $userInfo
     * @return array
     * @throws DbException
     */
    protected function preCheck(\Redis $redis, array $orderData, array $userInfo): array
    {
        // 用户过往买过的该秒杀商品
        $orderModel = new SeckillOrder();
        $seckillInfo = $orderModel->getAllList([
            'seckill_id' => $orderData['id'],
            'user_id' => $userInfo['id']
        ], 'order_id')['data'];

        if (empty($seckillInfo)) {
            $buyNum = 0;
        } else {
            $orderIds = [];
            foreach ($seckillInfo as $vo) {
                $orderIds[] = $vo['order_id'];
            }
            $buyNum = (new Order())->whereIn('id', $orderIds)->where('pay_status', 2)->count('id');
        }
        $limitKey = sprintf($this->seckillLimitKey, $orderData['id']);
        $limitInfo = json_decode($redis->get($limitKey), true);
        // 兜底：活动创建时若 redis 不可用（历史上扩展没装过），限购键会缺失，
        // 这里按库里的活动 + 场次重建一次，否则老活动恒判「已达累计限购」
        if (empty($limitInfo)) {
            $actInfo = (new SeckillActivity())->findOne(['id' => $orderData['id']])['data'];
            if (empty($actInfo)) {
                return dataReturn(-9, '活动信息异常');
            }
            $timeInfo = (new SeckillTime())->findOne(['id' => $actInfo['seckill_time_id']])['data'];
            if (empty($timeInfo)) {
                return dataReturn(-9, '秒杀场次异常');
            }
            // 把场次拆成「逐小时」数组，与 addSeckillGoods 写入时的结构保持一致
            $startHours = [];
            for ($i = 0; $i < $timeInfo['continue_hour']; $i++) {
                $startHours[] = $timeInfo['start_hour'] + $i;
            }
            $limitInfo = [
                'once_buy_num' => $actInfo['once_buy_num'],
                'total_buy_num' => $actInfo['total_buy_num'],
                'start_time' => $actInfo['start_time'],
                'end_time' => $actInfo['end_time'],
                'start_hour' => $startHours
            ];
            // 回写 redis，过期时间 = 活动结束 + 5 分钟，至少留 60 秒
            $redis->setex($limitKey, max(60, strtotime($actInfo['end_time']) - time() + 300), json_encode($limitInfo));
        }

        if ($buyNum >= $limitInfo['total_buy_num']) {
            return dataReturn(-1, '每人累计限购'. $limitInfo['total_buy_num'] . ',无法再次购买。');
        }

        if ($limitInfo['start_time'] > now()) {
            return dataReturn(-2, '活动尚未开始');
        }

        if (now() > $limitInfo['end_time']) {
            return dataReturn(-3, '活动已经结束');
        }

        if (!in_array(date('H'), $limitInfo['start_hour'])) {
            return dataReturn(-4, '活动尚未开始');
        }

        if ($orderData['num'] > $limitInfo['once_buy_num']) {
            return dataReturn(-5, '每人单次限购'. $limitInfo['once_buy_num']);
        }

        // 扣除redis库存
        $key = sprintf($this->seckillKey, $orderData['id'], $orderData['rule']);
        $canBuy = SparkTools::luaDecStock($redis, $key, $orderData['num']);
        if ($canBuy == -1) {
            return dataReturn(-6, '很遗憾，您来晚了，该商品已经卖完了！');
        }

        if ($canBuy == -2) {
            return dataReturn(-7, '剩余库存不足');
        }

        return dataReturn(0, 'success', $seckillInfo);
    }

    /**
     * 创建订单
     * @param array $param
     * @param array $orderData
     * @param $seckillActivityInfo
     * @param int $type
     * @return array
     */
    private function dealCreateOrder(array $param, array $orderData, $seckillActivityInfo, int $type): array
    {
        try {
            // 开始下单
            if ($type == 1) {
                $userInfo = getUserInfo();
            } else {
                $userInfo = getUserInfoInPlugin();
            }

            $payOrderNo = makeOrderNo('P');
            $orderNo = makeOrderNo('D');
            $payType = config('pay.pay_type');

            // 试算（含运费，口径与普通订单一致）
            $calcParam = $this->trail($param, $type)['data'];

            // 1、创建订单
            $order = [
                'seller_id' => $param['seller_id'],
                'pid' => 0,
                'type' => 3, // 秒杀订单
                'order_no' => $orderNo,
                'pay_order_no' => $payOrderNo,
                'user_id' => $userInfo['id'],
                'total_num' => $orderData['num'],
                'postage' => $calcParam['postage'] ?? 0,
                'order_price' => $calcParam['totalPrice'], // 商品金额（不含运费）
                'pay_way' => $payType[$param['pay_way']],
                'pay_price' => $calcParam['realPay'], // 应付 = 商品金额 + 运费
                'pay_postage' => $calcParam['postage'] ?? 0,
                'freight_snapshot' => json_encode($calcParam['freightSnapshot'] ?? [], JSON_UNESCAPED_UNICODE),
                'vip_discount' => 0,
                'coupon_amount' => 0,
                'pay_status' => 1,
                'status' => 2, // 已确认/待支付
                'source' => $param['platform'],
                'remark' => $param['remark'],
                'create_time' => now()
            ];

            $orderModel = new Order();
            $orderId = $orderModel->insertGetId($order);

            // 2、记录订单快检表
            $overduePayType = config('pay.overdue_pay_type');
            if (isset($overduePayType[$param['pay_way']])) {
                $this->writeOverdueData($orderId, $orderData['num']);
            }

            // 3、记录支付记录
            $payLog = [
                'order_id' => $orderId,
                'seller_id' => $param['seller_id'],
                'pay_way' => $payType[$param['pay_way']],
                'pay_order_no' => $payOrderNo,
                'status' => 1,
                'create_time' => now()
            ];

            $orderPayLogModel = new OrderPayLog();
            $orderPayLogModel->insert($payLog);

            // 4、处理用户的货地址表
            $userAddressModel = new UserAddress();
            $addressInfo = $userAddressModel->where('id', $param['address_id'])->where('user_id', $userInfo['id'])->find();
            if (empty($addressInfo)) {
                return dataReturn(-3, "收货地址异常");
            }

            // 收货地址合并进 sp_order.address JSON（原 sp_order_address 表已废弃）
            $orderModel->where('id', $orderId)->update([
                'address' => json_encode([
                    'address_id' => $param['address_id'],
                    'user_name' => $addressInfo['real_name'],
                    'phone' => $addressInfo['phone'],
                    'province' => $addressInfo['province'],
                    'city' => $addressInfo['city'],
                    'county' => $addressInfo['county'],
                    'detail' => $addressInfo['detail'],
                    'post_code' => $addressInfo['post_code'],
                    'longitude' => $addressInfo['longitude'],
                    'latitude' => $addressInfo['latitude'],
                ], JSON_UNESCAPED_UNICODE),
                'update_time' => now()
            ]);

            // 订单商品明细合并进 sp_order.details JSON（原 sp_order_detail 表已废弃）
            $orderModel->where('id', $orderId)->update([
                'details' => json_encode([[
                    'id' => $orderId * 100 + 1,
                    'goods_id' => $seckillActivityInfo['goods_id'],
                    'seller_id' => $param['seller_id'],
                    'goods_name' => $seckillActivityInfo['name'],
                    'price' => $seckillActivityInfo['seckill_price'],
                    'logo' => $seckillActivityInfo['image'],
                    'rule_id' => 0,
                    'rule' => $orderData['rule'],
                    'cart_num' => $orderData['num'],
                    'coupon_amount' => 0,
                    'platform_coupon_amount' => 0,
                    'vip_discount' => 0,
                    'integral_discount' => 0,
                    'settle_amount' => 0,
                    'refunded_num' => 0,
                    'refunded_flag' => 1,
                    'refunded_price' => 0,
                    'user_comments' => 1,
                    'create_time' => now()
                ]], JSON_UNESCAPED_UNICODE),
                'update_time' => now()
            ]);

            // 8、维护状态变更日志
            $orderStatusModel = new OrderStatusChange();
            $orderStatusModel->insert([
                'order_id' => $orderId,
                'seller_id' => $param['seller_id'],
                'original_status' => 1,
                'new_status' => 2,
                'msg' => '订单创建',
                'create_time' => now()
            ]);

            // 维护关联订单
            $seckillOrderModel = new SeckillOrder();
            $seckillOrderModel->insert([
                'order_id' => $orderId,
                'seller_id' => $param['seller_id'],
                'user_id' => $userInfo['id'],
                'seckill_id' => $orderData['id'],
                'create_time' => now()
            ]);
        } catch (\Exception $e) {
            return dataReturn(-11, '下单异常' . $e->getMessage() . '>>>' . $e->getFile() . '>>>' . $e->getLine());
        }

        return dataReturn(0, 'success', [
            'calcParam' => $calcParam,
            'orderId' => $orderId,
            'payOrderNo' => $payOrderNo,
            'orderNo' => $orderNo
        ]);
    }

    /**
     * 订单快检表，方便处理订单过期未处理问题
     * @param int $orderId
     * @param int $num
     * @return void
     */
    private function writeOverdueData(int $orderId, int $num)
    {
        $overdueModel = new OrderOverdue();
        $baseConf = getConfByType('shop_base');
        $confTime = $baseConf['seckill_unpaid_cancel_time'] ?? 1;

        $overdueTime = date('Y-m-d H:i:s', time() + $confTime * 3600);
        $overdueModel->insert([
            'order_id' => $orderId,
            'type' => 3,
            'overdue_time' => $overdueTime
        ]);
    }

    /**
     * 直接完成订单
     * @param  $orderInfo
     * @return array
     */
    private function completeOrder($orderInfo): array
    {
        try {

            $orderModel = new Order();
            $payLogModel = new OrderPayLog();

            // 扣减商品库存 、维护销量
            $stockNotEnough = $this->dealStockAndSales($orderInfo);
            $status = 3;
            if ($stockNotEnough) {
                $status = 9;
            }

            // 维护状态
            $orderModel->where('id', $orderInfo['id'])->update([
                'pay_status' => 2,
                'status' => $status,
                'third_code' => '',
                'return_msg' => '',
                'pay_time' => now(),
                'update_time' => now()
            ]);

            // 记录日志
            $payLogModel->where('order_id', $orderInfo['id'])->where('pay_order_no', $orderInfo['pay_order_no'])->update([
                'status' => 2,
                'update_time' => now()
            ]);

            // 维护状态变更日志
            $orderStatusModel = new OrderStatusChange();
            $orderStatusModel->insert([
                'order_id' => $orderInfo['id'],
                'seller_id' => $orderInfo['seller_id'],
                'original_status' => 2,
                'new_status' => $status,
                'msg' => '订单支付成功',
                'create_time' => now()
            ]);

        } catch (\Exception $e) {
            Log::error('秒杀无需支付错误:' . formatError($e));
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0);
    }

    /**
     * 维护销量
     * @param  $orderInfo
     * @return bool
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    public function dealStockAndSales($orderInfo): bool
    {
        $seckillActivityGoodsModel = new SeckillActivityGoods();
        $info = $seckillActivityGoodsModel->where('activity_id', $orderInfo['seckill_id'])->where('sku', $orderInfo['sku'])->lock(true)->find();
        if ($info['stock'] <= 0) {
            return true;
        }

        $seckillActivityGoodsModel->where('activity_id', $orderInfo['seckill_id'])
            ->where('sku', $orderInfo['sku'])->inc('sales', $orderInfo['num'])->dec('stock', $orderInfo['num'])
            ->update();

        $seckillActivityModel = new SeckillActivity();
        $info = $seckillActivityModel->where('id', $orderInfo['seckill_id'])->lock(true)->find();
        if ($info['stock'] <= 0) {
            return true;
        }

        $seckillActivityModel->where('id', $orderInfo['seckill_id'])->inc('sales', $orderInfo['num'])->dec('stock', $orderInfo['num'])
            ->update();

        return false;
    }

    /**
     * 退款返还库存和销量
     * @param  $orderInfo
     * @return bool
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws \RedisException
     */
    public function refundStockAndSales($orderInfo): bool
    {
        $seckillActivityGoodsModel = new SeckillActivityGoods();
        $seckillActivityGoodsModel->where('activity_id', $orderInfo['seckill_id'])->where('sku', $orderInfo['sku'])->lock(true)->find();

        $seckillActivityGoodsModel->where('activity_id', $orderInfo['seckill_id'])
            ->where('sku', $orderInfo['sku'])->dec('sales', $orderInfo['num'])->inc('stock', $orderInfo['num'])
            ->update();

        $seckillActivityModel = new SeckillActivity();
        $seckillActivityModel->where('id', $orderInfo['seckill_id'])->lock(true)->find();

        $seckillActivityModel->where('id', $orderInfo['seckill_id'])->dec('sales', $orderInfo['num'])->inc('stock', $orderInfo['num'])
            ->update();

        $key = sprintf($this->seckillKey, $orderInfo['seckill_id'], $orderInfo['sku']);
        $redis = getRedisHandler();
        $redis->incrby($key, $orderInfo['num']); // 还原redis库存

        return false;
    }
}