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
namespace addons\vip\service;

use addons\vip\model\VipCard;
use addons\vip\model\VipCardUser;
use addons\vip\model\VipOrder;
use addons\vip\model\VipSaveLog;
use app\common\model\user\User;
use app\common\model\user\UserBalanceLog;
use strategy\pay\PayProvider;
use think\facade\Db;
use utils\SparkTools;

class VipOrderService
{
    /**
     * 获取会员卡基础信息
     * @param int $type
     * @return array
     */
    public function getBaseInfo(int $type = 1) : array
    {
        $payWay = SparkTools::getPayWay(); // 支付方式
        $cardList = []; // 可购买的会员卡
        $equityInfo = []; // 拥有的权益
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        // 游客兜底:未登录也允许浏览会员页,只出卡列表;会员状态/余额/累计节省等登录后才有真实值
        $isGuest = empty($userInfo['id']);
        if ($isGuest) {
            $userInfo = ['id' => 0, 'name' => ''];
        }

        // 可用的全部的会员卡列表
        $validCardList = (new VipCard())->getAllList(['status' => 1], '*', 'price asc')['data'];
        foreach ($validCardList as $key => $vo) {
            if ($key == 0) {
                $equityInfo = [
                    'free_postage' => $vo['free_postage'],
                    'discount' => $vo['discount'],
                    'integral' => $vo['integral']
                ];
            }

            $cardList[] = [
                'id' => $vo['id'],
                'icon' => request()->domain() . '/static/images/card-icon.png',
                'title' => $vo['title'],
                'price' => $vo['price'],
                // 附带有效天数,PC 会员页要展示「有效期 X 天」与折算日均价;纯新增字段不影响 H5
                'valid_day' => (int)$vo['valid_day'],
                // 开卡赠送的优惠券 id 串(逗号分隔),PC 会员页按它显示券包权益
                'give_coupon_ids' => (string)$vo['give_coupon_ids']
            ];
        }

        // 统一标注过期:先取「本次刚过期」的持卡用户名单(必须在置失效之前拿,置完就查不到了),再批量置 2
        $vipUserCardModel = new VipCardUser();
        $justExpiredUserIds = array_unique($vipUserCardModel->where([
            ['status', '=', 1],
            ['end_time', '<', now()]
        ])->column('user_id'));

        $vipUserCardModel->updateByWhere(['status' => 2], [
            ['end_time', '<', now()]
        ]);

        // 会员到期降级:刚过期的用户里,已是会员分组(3)且无任何生效卡的降回注册分组(4)
        if (!empty($justExpiredUserIds)) {
            $this->downgradeExpiredMembers($justExpiredUserIds);
        }

        // vip信息
        $vipInfo = $vipUserCardModel->findOne([
            'status' => 1,
            'user_id' => $userInfo['id']
        ], 'end_time')['data'];

        // 累计节省
        $totalSave = (new VipSaveLog())->where('user_id', $userInfo['id'])->sum('amount');

        // 游客没有用户行,查余额会在 null 上取属性报错,置 0 兜底
        $userInfo['balance'] = 0;
        if (!$isGuest) {
            $userInfo['balance'] = (new User())->findOne(['id' => $userInfo['id']])['data']->balance;
        }

        return dataReturn(0, 'success', compact('vipInfo', 'totalSave', 'payWay', 'cardList', 'equityInfo', 'userInfo'));
    }

    /**
     * 购买vip订单试算
     * @param array $param
     * @return array
     */
    public function trail(array $param) : array
    {
        $cardInfo = (new VipCard())->findOne([
            'id' => $param['card_id'],
            'status' => 1
        ], 'id,price,valid_day,free_postage,discount,integral,give_coupon_ids')['data'];

        return dataReturn(0, 'success', $cardInfo);
    }

    /**
     * 创建订单
     * @param array $param
     * @param int $type
     * @return array
     */
    public function createOrder(array $param, int $type = 1) : array
    {
        $param['platform'] = isset(request()->header()['x-csrf-token']) ? request()->header()['x-csrf-token'] : '';

        $cardInfo = $this->trail($param)['data'];
        if (empty($cardInfo)) {
            return dataReturn(-2, '会员卡有误');
        }

        Db::startTrans();
        try {

            if ($type == 1) {
                $userInfo = getUserInfo();
            } else {
                $userInfo = getFrontUserInfo();
            }

            // 下单必须登录:游客的会员接口已放行用于浏览,这里兜底拦截空用户下单
            if (empty($userInfo['id'])) {
                Db::rollback();
                return dataReturn(-1, '请先登录后再开通会员');
            }
            $orderNo = makeOrderNo('C');

            $userVipCard = (new VipCardUser())->where([
                'user_id' => $userInfo['id'],
                'status' => 1
            ])->find();
            if (!empty($userVipCard)) {
                throw new \Exception('您的会员卡尚未过期');
            }

            $payType = config('pay.pay_type');
            // 创建订单
            $orderId = (new VipOrder())->insertGetId([
                'card_id' => $param['card_id'],
                'order_no' => $orderNo,
                'price' => $cardInfo['price'],
                'pay_way' => $payType[$param['pay_way']],
                'user_id' => $userInfo['id'],
                'username' => $userInfo['name'],
                'status' => 1, // 待支付
                'create_time' => now()
            ]);

            // 无需实际支付的
            if ($cardInfo['price'] == 0) {
                $this->completeOrder([
                    'order_id' => $orderId,
                    'user_info' => $userInfo,
                    'card_info' => $cardInfo,
                    'third_code' => ''
                ]);
                Db::commit();

                return dataReturn(0, '支付成功');
            }

            // 如果采用余额支付
            if ($param['pay_way'] == 'balance') {

                $userModel = new User();
                $userBalance = $userModel->where('id', $userInfo['id'])->lock(true)->find()->balance;
                if ($userBalance < $cardInfo['price']) {
                    throw new \Exception('余额不足');
                }

                $this->completeOrder([
                    'order_id' => $orderId,
                    'user_info' => $userInfo,
                    'card_info' => $cardInfo,
                    'third_code' => ''
                ]);

                // 记录余额变动记录
                (new UserBalanceLog())->insert([
                    'type' => 1,
                    'user_id' => $userInfo['id'],
                    'balance' => 0 - $cardInfo['price'],
                    'order_id' => $orderId,
                    'order_no' => $orderNo,
                    'remark' => '购买超级会员',
                    'create_time' => now()
                ]);

                $userModel->where('id', $userInfo['id'])->dec('balance', $cardInfo['price'])->update();
                $res = [];
            } else {
                $config = getConfByType('base');
                // 发起支付
                $payProvider = new PayProvider($param['pay_way']);
                $payParam = [
                    'out_trade_no' => $orderNo,
                    'total_amount' => $cardInfo['price'],
                    'subject' => '购买会员卡',
                    'user_id' => $userInfo['id'],
                    'return_url' => rtrim($config['h5_domain'], '/') . '/vip'
                ];

                $platform = $param['platform'] ?? '';
                $res = $payProvider->payByPlatform($platform, $param['pay_way'], $payParam);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, $e->getMessage());
        }

        // 微信 Native 等数组响应附带订单号(PC 扫码后轮询支付状态要用);收银台 URL 字符串与余额支付的空数组保持原样,避免影响 H5 端
        if (is_array($res) && !empty($res)) {
            $res['order_no'] = $orderNo;
        }

        return dataReturn(0, '创建成功', $res);
    }

    /**
     * 完成会员卡订单
     * @param array $param
     * @return array
     */
    public function completeOrder(array $param) : array
    {
        // 完成订单状态
        (new VipOrder())->where('id', $param['order_id'])->update([
            'status' => 2, // 已支付
            'third_code' => $param['third_code'],
            'update_time' => now()
        ]);

        $cardInfo = $param['card_info'];
        $userInfo = $param['user_info'];

        // 发放会员卡
        (new VipCardUser())->insert([
            'card_id' => $cardInfo['id'],
            'order_id' => $param['order_id'],
            'user_id' => $userInfo['id'],
            'username' => $userInfo['name'],
            'free_postage' => $cardInfo['free_postage'],
            'discount' => $cardInfo['discount'],
            'integral' => $cardInfo['integral'],
            'start_time' => now(),
            'end_time' => date('Y-m-d H:i:s', time() + $cardInfo['valid_day'] * 86400),
            'status' => 1, // 生效中
            'create_time' => now()
        ]);

        // 开通会员:升级用户分组(仅注册分组 4 → 会员分组 3)
        self::upgradeToMember((int)$userInfo['id']);

        // 开卡送券包:按卡配置发放优惠券,失败不阻断开卡
        $this->grantCouponPackage((int)$userInfo['id'], (string)($cardInfo['give_coupon_ids'] ?? ''));

        return dataReturn(0);
    }

    /**
     * grantCouponPackage:开卡成功后发放该卡配置的优惠券包(give_coupon_ids 逗号分隔券 id);
     * 逐张调 giftToUser(平台赠送),单张失败只记日志不回滚开卡——券问题不影响会员开通主链路
     */
    public function grantCouponPackage(int $userId, ?string $couponIds): void
    {
        // 未配置券包直接跳过
        if (empty($couponIds)) {
            return;
        }

        $couponIds = array_filter(array_map('intval', explode(',', $couponIds)));
        foreach ($couponIds as $cid) {
            $res = (new \addons\coupon\service\CouponReceiveService())->giftToUser((int)$cid, $userId);
            if (($res['code'] ?? -1) != 0) {
                // 记录失败原因便于排查;主事务不回滚
                \think\facade\Log::error('会员开卡送券失败: user=' . $userId . ' coupon=' . $cid . ' res=' . json_encode($res, JSON_UNESCAPED_UNICODE));
            }
        }
    }

    /**
     * upgradeToMember:开通会员后升级用户分组,仅把「注册分组(4)」升到「会员分组(3)」;
     * 幂等(已是 3 再执行无效果),管理员(1)/旧 VIP(2)等其它身份一律不动
     */
    public static function upgradeToMember(int $userId): void
    {
        (new User())->where([
            ['id', '=', $userId],
            ['group_id', '=', 4]
        ])->update([
            'group_id' => 3,
            'update_time' => now()
        ]);
    }

    /**
     * downgradeExpiredMembers:会员到期降级,把「本次卡刚过期且已无任何生效卡」的会员分组用户降回注册分组;
     * 传参必须来自本次刚过期的卡名单(getBaseInfo 扫描得出),从未买卡的老用户(分组 3 无卡)不在名单里,不会被误降
     */
    public function downgradeExpiredMembers(array $userIds): void
    {
        foreach ($userIds as $uid) {
            // 还有一张生效卡(如先买季卡又买了年卡)则不降级
            $hasActive = (new VipCardUser())->where([
                ['user_id', '=', $uid],
                ['status', '=', 1]
            ])->count();
            if ($hasActive > 0) {
                continue;
            }

            // 只动会员分组(3),其它分组一律不碰
            (new User())->where([
                ['id', '=', $uid],
                ['group_id', '=', 3]
            ])->update([
                'group_id' => 4,
                'update_time' => now()
            ]);
        }
    }

    /**
     * getUserOrderList:当前用户的会员开通记录(带卡名/有效天数,倒序取 20 条),PC 会员页「我的会员记录」用
     */
    public function getUserOrderList(int $userId): array
    {
        // 未登录(uid=0)返回空列表,不报错
        if ($userId <= 0) {
            return dataReturn(0, 'success', []);
        }

        // with(card) 经 bind 映射出 card_name/duration 两个展示字段
        $list = (new VipOrder())->where('user_id', $userId)->with(['card'])->order('id desc')->limit(20)->select();
        return dataReturn(0, 'success', $list);
    }

    /**
     * checkOrderStatus:查询会员订单支付状态(PC 扫码支付后轮询用);已支付时顺带返回本次发放卡的到期时间
     */
    public function checkOrderStatus(string $orderNo): array
    {
        // 未登录拿不到用户身份,直接拒绝
        $userInfo = getUserInfo();
        if (empty($userInfo)) {
            return dataReturn(-1, '请先登录');
        }

        // 带登录态 user_id 一起查,防止越权探测他人订单
        $orderInfo = (new VipOrder())->where([
            ['order_no', '=', $orderNo],
            ['user_id', '=', $userInfo['id']]
        ])->find();

        if (empty($orderInfo)) {
            return dataReturn(-1, '订单不存在');
        }

        $endTime = '';
        if ($orderInfo['status'] == 2) {
            // 已支付:取本订单发出的会员卡到期时间
            $endTime = (string)(new VipCardUser())->where('order_id', $orderInfo['id'])->value('end_time');
        }

        return dataReturn(0, 'success', [
            'status' => $orderInfo['status'],
            'end_time' => $endTime
        ]);
    }

    /**
     * vip订单记录
     * @param array $param
     * @return array
     */
    public function getOrderList(array $param) : array
    {
        $where = [];
        if (!empty($param['username'])) {
            $where[] = ['username', '=', $param['username']];
        }

        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['time'])) {
            $where[] = ['create_time', 'between', [$param['time'][0] . ' 00:00:00', $param['time'][1] . ' 23:59:59']];
        }

        $list = (new VipOrder())->where($where)->with(['card'])->paginate($param['limit']);
        return dataReturn(0, 'success', $list);
    }
}