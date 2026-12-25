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
namespace app\common\traits;

use app\common\model\goods\Goods;
use app\common\service\GoodsSkuService;
use app\common\model\order\Order;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderOverdue;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderStatusChange;
use app\common\model\seller\Seller;
use app\common\model\system\Supply;
use app\common\model\user\User;
use app\common\model\user\UserAddress;
use app\common\model\user\UserSellerRelation;
use app\common\service\OrderService;
use app\common\service\FreightService;
use strategy\stock\StockProvider;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\Exception;
use think\facade\Db;
use think\facade\Log;

trait OrderTrait
{
    use PostageTrait, UserVipTrait, OrderItemsHelper;

    /**
     * 处理试算
     * @param array $param
     * @param int $userId
     * @param int $type
     * @return array
     */
    private function dealTrialType(array $param, int $userId, int $type = 1): array
    {

        try {

            $goodsIds = [];
            $goodsId2Num = [];
            $goodsId2Rule = [];
            $totalNum = 0;


            foreach ($param['goods'] as $vo) {

                if ($vo['num'] <= 0) {
                    return dataReturn(-2, '商品数量有误');
                }
                $totalNum += $vo['num'];
                $goodsIds[] = $vo['goods_id'];



            }



            // 整理用户用的商户优惠券
            $seller2Coupon = array_column($param['seller_coupon'] ?? [], 'coupon', 'seller_id');

            $goodsType = 0;
            // 商品信息
            $goodsModel = new Supply();


            foreach ($goodsIds as $id){

                $sid = $goodsModel->where(['id'=>$id])->value('seller_id');
                if($sid<=1){
                    $ids =  USER::where(['id'=>$userId])->value('seller_id');

                    $goodsList[0] = $goodsModel->where('id',$id )->find()->toArray();

                    $goodsList[0]['seller'] = SELLER::WHERE(['id'=>$ids])->find()->toArray(); // 手动关联


                }else{
                    $goodsList[] = $goodsModel->with('seller')->where('id',$id )->find()->toArray();
                }



            }






            if (empty($goodsList)) {
                return dataReturn(-1, '该商品已下架无法购买');
            }

            // 按照商户聚合商品
            $sellerGoods = [];
            $goodsId2Info = [];
            $sellerIds = [];
            foreach ($goodsList as $k=> $vo) {
                $goodsId2Info[$vo['id']] = $vo;

                $goodsType = $vo['type'];
                $sellerGoods[$vo['seller_id']][] = $vo;
                $sellerIds[] = $vo['seller_id'];

            }
            unset($goodsList);

            $labels = '';
            $totalAmount = 0;
            $totalRealPay = 0;
            $totalVipDiscount = 0;
            $totalSvipDiscount = 0;
            $totalIntegralDiscount = 0;
            $sellerPostage = [];
            $sellerGoodsOrder = []; // 用户存放商户聚合商品信息
            $seller2OrderAmount = []; // 每个商户的支付总额
            $seller2originalAmount = [];
            $seller2GoodsRuleInfo = [];
            $goods2Price = [];
            $couponDiscount = 0; // 店铺优惠券累计优惠
            $totalPostage = 0;
            $ruleModel = null; // 规格数据已并入 sp_goods.skus，见 GoodsSkuService




            // 补全记录参数
            foreach ($sellerGoods as $sellerId => $goods) {
                foreach ($goods as $vo) {


                    $num = $totalNum;
                    $ruleId=0;
                    // 商品的规格


                    // 接住库存不足等错误，避免被吞掉后生成 0 元畸形试算
                    $res = $this->formatGoodsDataType($vo, $sellerId, $sellerPostage, $labels, $ruleId,
                        $ruleModel, $num, $totalAmount, $totalRealPay, $seller2GoodsRuleInfo, $goods2Price,
                        $seller2originalAmount, $seller2OrderAmount, $sellerGoodsOrder);
                    if (is_array($res) && ($res['code'] ?? 0) != 0) {
                        return $res;
                    }

                }
            }

            // 获取付费会员的信息
            $hasVip = 2;

            // 统一运费计算（FreightService）：先按商户生成包裹输入，待商品折扣算完后再按
            // “商品折后应付”判断满额包邮；这里只做输入与结构初始化。
            $freightParcels = [];
            $vipFreeMap = [];
            foreach ($sellerPostage as $sellerId => $vo) {
                $sellerGoodsOrder[$sellerId]['postage_way'] = 1; // 先写死邮寄
                $sellerGoodsOrder[$sellerId]['postage_fee'] = 0;
                $sellerGoodsOrder[$sellerId]['postage_original'] = 0;
                $sellerGoodsOrder[$sellerId]['freight_discount'] = 0;
                $sellerGoodsOrder[$sellerId]['platform_freight_subsidy'] = 0;
                $sellerGoodsOrder[$sellerId]['free_reason'] = null;
                $sellerGoodsOrder[$sellerId]['freight_snapshot'] = [];

                // 付费会员包邮：沿用原逻辑，先算出标记
                $vipFree = false;
                if ($vo['goods_type'] == 1) {
                    $vipPostageRes = event('VipConfig', ['user_id' => $userId])[0]['data'];
                    $hasVip = $vipPostageRes['hasVip'];
                    if ($vipPostageRes['hasVip'] == 1 && $vipPostageRes['freePostage'] == 1) {
                        $vipFree = true;
                    }
                }
                $vipFreeMap[$sellerId] = $vipFree;

                $freightParcels[$sellerId] = [
                    'goods_type' => $vo['goods_type'],
                    'items' => [[
                        'freight' => $vo['freight'],
                        'postage' => $vo['postage'],
                        'shipping_tpl_id' => $vo['shipping_tpl_id'],
                        'num' => $vo['num'],
                        'weight' => $vo['weight'],
                        'volume' => $vo['volume'],
                    ]],
                    'goods_base_amount' => 0,
                    'vip_free' => $vipFree,
                ];

                // 初始化
                $sellerGoodsOrder[$sellerId]['integral_discount'] = 0;
                $sellerGoodsOrder[$sellerId]['svip_discount'] = 0;
                $sellerGoodsOrder[$sellerId]['vip_discount'] = 0;
            }

            // Notice 如果付费会员 和 用户等级会员 同时开启的话，以付费会员的折扣为主，如果该用户没有付费会员，才会采用用户等级会员
            $hasVipDiscount = false;
            $svipDiscountAmount = 0;
            if ($hasVip) {
                // 检测是否有付费会员优惠
                foreach ($seller2GoodsRuleInfo as $sellerId => $goods) {
                    $vipDiscountRes = event('VipDiscount', ['user_id' => $userId, 'goods' => $goods])[0]['data'];
                    if ($vipDiscountRes['hasVip'] == 1) {
                        $hasVipDiscount = true;
                        $svipDiscountAmount = $vipDiscountRes['vipDiscountAmount'];
                    }

                    $totalSvipDiscount = $totalSvipDiscount + $svipDiscountAmount;
                    $sellerGoodsOrder[$sellerId]['svip_discount'] = $svipDiscountAmount;
                    $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $svipDiscountAmount;

                    // 累计总支付
                    $totalRealPay = $totalRealPay - $svipDiscountAmount;
                }
            }

            // 计算vip优惠[用户等级]
            if (!$hasVipDiscount) {
                foreach ($sellerGoodsOrder as $sellerId => $vo) {
                    if ($param['orderType'] == 1) {
                        $vipDiscountAmount = $this->calcUserVip($seller2OrderAmount[$sellerId], $userId)['data'];
                    } else {
                        // 秒杀不参与vip计算
                        $vipDiscountAmount = 0;
                    }

                    $totalVipDiscount = $totalVipDiscount + $vipDiscountAmount;
                    $sellerGoodsOrder[$sellerId]['vip_discount'] = $vipDiscountAmount;
                    $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $vipDiscountAmount;

                    // 累计总支付
                    $totalRealPay = $totalRealPay - $vipDiscountAmount;
                }
            }

            // notice 优惠券优先使用商户券
            if ($totalRealPay > 0) {
                // 计算商户优惠券折扣
                foreach ($sellerGoodsOrder as $sellerId => $vo) {
                    // 优惠券抵扣金额
                    $couponInfo = $this->calcCoupon([
                        'orderType' => $param['orderType'],
                        'coupon' => $seller2Coupon[$sellerId] ?? '',
                        'goods' => $vo['goodsList'],
                        'seller_id' => $sellerId
                    ], $seller2OrderAmount[$sellerId], $goods2Price, $userId)['data'];

                    // 优惠券试算参数
                    $couponParam = [
                        'userId' => $userId,
                        'sellerId' => $sellerId,
                        'orderAmount' => $seller2OrderAmount[$sellerId],
                        'goodsList' => $vo['goodsList']
                    ];

                    $sellerGoodsOrder[$sellerId]['coupon_code'] = $seller2Coupon[$sellerId] ?? ''; // 使用的店铺券
                    $sellerGoodsOrder[$sellerId]['coupon_discount'] = $couponInfo['couponAmount'];
                    $couponDiscount = $couponDiscount + $couponInfo['couponAmount'];
                    $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $couponInfo['couponAmount'];
                    $totalRealPay = $totalRealPay - $couponInfo['couponAmount'];

                    if ($type == 1) {
                        $couponList = event('SellerCouponList', $couponParam)[0]['data'];
                        $sellerGoodsOrder[$sellerId]['coupon_list'] = $couponList;
                    } else {
                        $sellerGoodsOrder[$sellerId]['coupon_list'] = [];
                    }
                    $sellerGoodsOrder[$sellerId]['checkedCouponName'] = $couponInfo['name'] ?? '';
                }
            }

            // 平台优惠券
            $platformCouponList = [];
            $platformCouponDisCountInfo['discount'] = 0;
            if ($totalRealPay > 0) {
                $sellerList = (new Seller())->field('id,type_id')->whereIn('id', $sellerIds)->select()->toArray();
                $sellerType = array_unique(array_column($sellerList, 'type_id'));
                $platFormCouponParam = [
                    'coupon' => $param['platform_coupon'] ?? '',
                    'sellerType' => $sellerType,
                    'sellerAmount' => $seller2OrderAmount,
                    'userId' => $userId,
                    'orderType' => $param['orderType'],
                ];
                $platformCouponList = event('PlatformCouponList', $platFormCouponParam)[0]['data'];
                // 平台优惠券抵扣
                $platformCouponDisCountInfo = event('PlatformDiscount', $platFormCouponParam)['0'];
                // 填入均摊
                if ($platformCouponDisCountInfo['code'] == 0) {
                    $platformCouponDisCountInfo = $platformCouponDisCountInfo['data'];
                    $totalAmount = array_sum($seller2OrderAmount);

                    foreach ($sellerGoodsOrder as $sellerId => $vo) {
                        // 订单金额为 0 时无法按占比分摊，直接记 0，避免除零异常
                        $percent = $totalAmount > 0 ? $seller2OrderAmount[$sellerId] / $totalAmount : 0;
                        $amount = $percent * $platformCouponDisCountInfo['discount'];
                        $sellerGoodsOrder[$sellerId]['platform_coupon_amount'] = $amount;
                        $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $amount; // 减去平台优惠券金额
                    }

                    // 实付金额最低为 0，避免优惠大于订单金额出现负数
                    $totalRealPay = max(0, $totalRealPay - $platformCouponDisCountInfo['discount']);
                } else {
                    $platformCouponDisCountInfo = $platformCouponDisCountInfo['data'];
                }
            }

            // 积分抵扣
            $userInfo = (new User())->find($userId);
            $userIntegral =  $userInfo->integral;

            if ($totalRealPay > 0) {
                if (!empty($param['useIntegral'])) {
                    $orderPrice = $totalRealPay;
                    $res = event('CalcIntegral', compact('userInfo', 'orderPrice'));
                    if (!empty($res)) {
                        $totalIntegralDiscount = $res['0']['data']['integralDiscount'];
                        $userIntegral = $res['0']['data']['userIntegral'];
                    }

                    // 计算各商户的占比
                    foreach ($sellerGoodsOrder as $sellerId => $vo) {
                        $sellerOrderPrice = $seller2OrderAmount[$sellerId];
                        // 实付为 0 时无法按占比分摊积分抵扣，直接记 0，避免除零异常
                        $integralDiscount = $totalRealPay > 0 ? ($sellerOrderPrice / $totalRealPay) * $totalIntegralDiscount : 0;

                        $sellerGoodsOrder[$sellerId]['integral_discount'] = $integralDiscount;
                        $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $integralDiscount;
                    }

                    $totalRealPay = $totalRealPay - $totalIntegralDiscount;
                }
            }

            // 整理一下商户的应付金额
            $platformTotalDiscount = 0;
            foreach ($sellerGoodsOrder as $sellerId => $vo) {
                $sellerGoodsOrder[$sellerId]['total_amount'] = $seller2originalAmount[$sellerId];
                $seller2OrderAmount[$sellerId] = max(0, $seller2OrderAmount[$sellerId]);
                $freightParcels[$sellerId]['goods_base_amount'] = round($seller2OrderAmount[$sellerId], 2);
                $sellerGoodsOrder[$sellerId]['real_pay'] = $seller2OrderAmount[$sellerId] ;
                $totalRealPay = $totalRealPay  ;
                $totalPostage = $totalPostage ;

                $platformTotalDiscount += $vo['platform_coupon_amount'] ?? 0;
            }

            // 统一算运费（此时 goods_base_amount 已是商品折后应付）
            $freightRes = (new FreightService())->calcAll($freightParcels, intval($param['address_id'] ?? 0));
            if ($freightRes['code'] != 0) {
                return dataReturn($freightRes['code'], $freightRes['msg']);
            }
            // 运费口径统一为按所选地址查配送区价格表：整单一笔运费挂到首个商户，其余商户为 0
            $addressPostage = (new FreightService())->calcByAddress(intval($param['address_id'] ?? 0));
            $firstFeeSeller = null;
            foreach ($freightRes['data'] as $sellerId => $fr0) {
                $firstFeeSeller = $sellerId;
                break;
            }
            foreach ($freightRes['data'] as $sellerId => &$frFee) {
                $frFee['postage_original'] = $sellerId === $firstFeeSeller ? $addressPostage : 0;
                $frFee['postage_fee'] = $sellerId === $firstFeeSeller ? $addressPostage : 0;
                $frFee['freight_discount'] = 0;
                $frFee['platform_freight_subsidy'] = 0;
                $frFee['free_reason'] = null;
            }
            unset($frFee);
            // 运费券：只抵扣运费，平台承担；按 freight_coupon 券码找用户生效中的券
            $freightCouponCode = trim((string)($param['freight_coupon'] ?? ''));
            $freightCoupon = '';
            $freightCouponDiscount = 0.0;
            $freightCouponCoupon = $freightCouponCode !== ''
                ? \app\common\service\FreightCouponCodeService::findCoupon($freightCouponCode, $userId)
                : null;
            foreach ($freightRes['data'] as $sellerId => $fr) {
                // 整单只有一张运费券：按各商户实收运费占比分摊抵扣，不超过本商户运费
                if (!empty($freightCouponCoupon)) {
                    $totalFeeAll = 0.0;
                    foreach ($freightRes['data'] as $f) {
                        $totalFeeAll += (float)($f['postage_fee'] ?? 0);
                    }
                    if ($totalFeeAll > 0) {
                        $goodsBase = 0.0;
                        foreach ($freightParcels as $p) {
                            $goodsBase += (float)($p['goods_base_amount'] ?? 0);
                        }
                        $one = \app\common\service\FreightCouponService::discount(
                            $freightCouponCoupon,
                            $goodsBase,
                            $totalFeeAll
                        );
                        if ($one['code'] != 0) {
                            $freightCouponCode = '';
                        } else {
                            $share = round($one['data']['discount'] * ((float)$fr['postage_fee'] / $totalFeeAll), 2);
                            $share = min($share, (float)$fr['postage_fee']);
                            $fr['freight_discount'] = round((float)($fr['freight_discount'] ?? 0) + $share, 2);
                            $fr['postage_fee'] = round((float)$fr['postage_fee'] - $share, 2);
                            $fr['freight_snapshot']['coupon'] = [
                                'code' => $freightCouponCode,
                                'discount' => $share,
                            ];
                            $freightCoupon = $freightCouponCode;
                            $freightCouponDiscount += $share;
                        }
                    }
                }
                $sellerGoodsOrder[$sellerId]['postage_original'] = $fr['postage_original'];
                $sellerGoodsOrder[$sellerId]['postage_fee'] = $fr['postage_fee'];
                $sellerGoodsOrder[$sellerId]['freight_discount'] = $fr['freight_discount'];
                $sellerGoodsOrder[$sellerId]['platform_freight_subsidy'] = $fr['platform_freight_subsidy'];
                $sellerGoodsOrder[$sellerId]['free_reason'] = $fr['free_reason'];
                $sellerGoodsOrder[$sellerId]['freight_snapshot'] = $fr['freight_snapshot'];
                $sellerGoodsOrder[$sellerId]['real_pay'] += $fr['postage_fee'];
                $totalRealPay += $fr['postage_fee'];
                $totalPostage += $fr['postage_fee'];
            }

            // 对金额进行格式化
            foreach ($sellerGoodsOrder as $sellerId => $vo) {
                $sellerGoodsOrder[$sellerId]['real_pay'] = round($vo['real_pay'], 2);
                $sellerGoodsOrder[$sellerId]['coupon_discount'] = isset($vo['coupon_discount'])? round($vo['coupon_discount'], 2):0;
                $sellerGoodsOrder[$sellerId]['platform_coupon_amount'] = round($vo['platform_coupon_amount'] ?? 0, 2);
                $sellerGoodsOrder[$sellerId]['svip_discount'] = round($vo['svip_discount'], 2);
                $sellerGoodsOrder[$sellerId]['vip_discount'] = round($vo['vip_discount'], 2);


                $sellerGoodsOrder[$sellerId]['total_amount'] = round($vo['total_amount'], 2);
            }


            // 结算页可选运费券（与平台优惠券可叠加，无条件返回；门槛按商品折后应付过滤）
            $freightCouponList = \app\common\service\FreightCouponCodeService::listForCheckout(
                $userId,
                array_sum(array_column($sellerGoodsOrder, 'goods_base_amount'))
            );

            $trialParam = [
                'order_list' => array_values($sellerGoodsOrder), // 订单商品明细
                'total_amount' => round($totalAmount, 2), // 累计订单金额
                'total_real_pay' => round($totalRealPay, 2), // 最终实付金额
                'coupon_discount' => round($couponDiscount, 2), // 店铺券总优惠
                'platform_coupon_code' => $param['platform_coupon'], // 使用的平台券
                'platform_coupon_list' => $platformCouponList, // 平台券列表
                'platform_coupon_discount' => round($platformTotalDiscount, 2), // 平台券累计优惠
                'platform_coupon_settle' => ($type == 1) ? [] : $platformCouponDisCountInfo['seller_settle'], // 平台优惠券，商家承担结余部分
                'user_integral' => $userIntegral, // 使用积分
                'hasVip' => $hasVip, // 是有拥有付费会员
                'user_balance' => $userInfo['balance'], // 用户余额
                'total_discount' => bcsub($totalAmount, $totalRealPay, 2), // 累计折扣
                'total_vip_discount' => round($totalVipDiscount, 2), // 普通会员折扣
                'total_svip_discount' => round($totalSvipDiscount, 2), // 超级会员折扣
                'total_integral_discount' => $totalIntegralDiscount, // 累计积分抵扣金额
                'labels' => ($type == 1) ? '' : $labels,
                'goods_type' => $goodsType, // 商品类型
                'goodsId2Info' => ($type == 1) ? [] : $goodsId2Info,
                'total_num' => $totalNum, // 累计数量
                'total_postage' => round($totalPostage, 2), // 累计邮费
                'address_postage' => (new FreightService())->calcByAddress(intval($param['address_id'] ?? 0)), // 按所选地址查配送区价格
                'freight_coupon_list' => $freightCouponList,
                'freight_coupon_code' => $freightCoupon,
                'freight_coupon_discount' => round($freightCouponDiscount, 2)
            ];

            return dataReturn(0, 'success', $trialParam);
        } catch (\Throwable $e) {

            Log::error('创建订单错误: ' . $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());

            return dataReturn(-5, '抱歉，您的订单存在0元价格的商品，管理员尚未维护，请联系我们购买。（邱先生：18988791292）感谢您的惠顾和支持！');
        }
    }

    /**
     * 创建订单
     * @param array $param
     * @param int $userId
     * @return mixed
     */
    private function dealCreateOrderType(array $param, int $userId)
    {
        Db::startTrans();
        try {

            // 费用计算
            $calcRes = $this->dealTrialType($param, $userId, 2);
            if (empty($calcRes['data'])) {
                throw new \Exception($calcRes['msg'] ?? '费用计算失败');
            }
            $calcParam = $calcRes['data'];
            if ($param['pay_way'] == 'balance' && $calcParam['total_real_pay'] > $calcParam['user_balance']) {

                return dataReturn(-5, '您的余额不足以支付该订单，请更换其他支付方式');
            }

            if ($calcParam['goods_type'] == 1 && empty($param['address_id'])) {
                return dataReturn(-5, '请选择收货地址');
            }

            $userAddressModel = new UserAddress();
            $addressInfo = $userAddressModel->where('id', $param['address_id'])->where('user_id', $userId)->find();
            if (empty($addressInfo)) {
                return dataReturn(-5, '收货地址异常');
            }

            $originalPayOrderNo = makeOrderNo('P');
            $originalOrderNo = makeOrderNo('D');
            $payType = config('pay.pay_type');

            // 写原始订单
            $originalId = (new OrderOriginal())->insertGetId([
                'type' => $param['orderType'],
                'user_id' => $userId,
                'order_no' => $originalOrderNo,
                'pay_order_no' => $originalPayOrderNo,
                'order_price' => $calcParam['total_amount'],
                'pay_way' => $payType[$param['pay_way']],
                'pay_price' => $calcParam['total_real_pay'],
                'pay_status' => 1, // 待支付
                'total_discount' => $calcParam['total_discount'],
                'platform_coupon_discount' => $calcParam['platform_coupon_discount'],
                'has_vip' => $calcParam['hasVip'],
                'total_vip_discount' => $calcParam['total_vip_discount'],
                'total_svip_discount' => $calcParam['total_svip_discount'],
                'total_integral_discount' => $calcParam['total_integral_discount'],
                'create_time' => now()
            ]);

            $payLog = [];
            $orderAddressMap = []; // order_id => 地址 JSON（合并进 sp_order.address）
            $orderDetailMap = []; // order_id => 明细 JSON（合并进 sp_order.details）
            $orderDetailFlat = []; // census 统计用平铺明细
            $sellerIds = [];
            $orderModel = new Order();
            $orderStatusModel = new OrderStatusChange();

            // 给对应的商户创建订单
            foreach ($calcParam['order_list'] as $sellerOrder) {
                $orderNo = makeOrderNo('D');
                // 商户id
                $sellerId = $sellerOrder['seller_info']['id'];
                $sellerIds[] = $sellerId;
                $vipDiscount = ($calcParam['hasVip'] == 1) ? $sellerOrder['svip_discount'] : $sellerOrder['vip_discount'];

                // 1、创建订单
                $order = [
                    'original_id' => $originalId,
                    'pid' => 0,
                    'seller_id' => $sellerId,
                    'type' => $param['orderType'],
                    'order_no' => $orderNo,
                    'pay_order_no' => $originalPayOrderNo,
                    'user_id' => $userId,
                    'total_num' => $sellerOrder['total_num'],
                    'postage' => $sellerOrder['postage_fee'],
                    'order_price' => $sellerOrder['total_amount'],
                    'pay_way' => $payType[$param['pay_way']],
                    'pay_price' => $sellerOrder['real_pay'],
                    'pay_postage' => $sellerOrder['postage_fee'],
                    'freight_snapshot' => json_encode($sellerOrder['freight_snapshot'] ?? [], JSON_UNESCAPED_UNICODE),
                    'vip_discount' => $vipDiscount, // vip折扣
                    'integral_discount' => $sellerOrder['integral_discount'] ?? 0, // 积分抵扣
                    'coupon_amount' => $sellerOrder['coupon_discount'], // 优惠券金额
                    'platform_coupon_amount' => $sellerOrder['platform_coupon_amount'], // 均分的平台券优惠
                    'pay_status' => 1,
                    'status' => 2, // 已确认/待支付
                    'source' => $param['platform'],
                    'remark' => $param['remark'] ?? '',
                    'settle_amount' => $calcParam['platform_coupon_settle'][$sellerId] ?? 0, // 结算金额
                    'create_time' => now()
                ];

                $orderId = $orderModel->insertGetId($order);

                // 记录支付记录
                $payLog[] = [
                    'order_id' => $orderId,
                    'seller_id' => $sellerId,
                    'pay_way' => $payType[$param['pay_way']],
                    'pay_order_no' => $originalPayOrderNo,
                    'status' => 1,
                    'create_time' => now()
                ];

                // 判断是否使用了店铺券，并将店铺券设置为使用
                if ($sellerOrder['coupon_discount'] > 0) {
                    event('CouponUsed', [
                        'coupon' => $sellerOrder['coupon_code'],
                        'user_id' => $userId,
                        'order_id' => $orderId
                    ]);
                }


                $orderAddressMap[$orderId] = json_encode([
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
                ], JSON_UNESCAPED_UNICODE);


                // 写入订单商品详情（合并进 sp_order.details JSON 列）
                $items = [];
                $index = 1;
                foreach ($sellerOrder['goodsList'] as $vo) {



                    $percent = $vo['price'] * $vo['num'] / $sellerOrder['total_amount'];
                    $orderCouponDiscount = round($sellerOrder['coupon_discount'] * $percent, 2);
                    $orderVipDiscount = round($vipDiscount * $percent, 2);
                    //  $orderIntegralDiscount = round($sellerOrder['integral_discount'] * $percent, 2);
                    $settleAmount = round($order['settle_amount'] * $percent, 2);
                    $platformCouponAmount = round($order['platform_coupon_amount'] * $percent, 2);

                    $item = [
                        'id' => $orderId * 100 + $index, // 明细条目id，退款/评价按此引用
                        'goods_id' => $vo['goods_id'], // 截取
                        'seller_id' => $sellerId,
                        'goods_name' => $vo['name'],
                        'price' => $vo['price'],
                        'logo' => $vo['pic'],
                        'rule_id' => $vo['rule_id'], // 截取
                        'rule' => $vo['rule'], // 规格
                        'cart_num' => $vo['num'],
                        'coupon_amount' => $orderCouponDiscount, // 均摊的优惠券金额
                        'platform_coupon_amount' => $platformCouponAmount, // 均摊的平台优惠券金额
                        'vip_discount' => $orderVipDiscount, // 均摊的会员折扣金额
                        //   'integral_discount' => $orderIntegralDiscount, // 均摊的积分折扣金额
                        'integral_discount' => 0,
                        'settle_amount' => $settleAmount, // 均摊的结算金额
                        'refunded_num' => 0,
                        'refunded_flag' => 1,
                        'refunded_price' => 0,
                        'user_comments' => 1,
                        'create_time' => now()
                    ];
                    $items[] = $item;
                    $orderDetailFlat[] = $item;
                    $index++;
                }
                $orderDetailMap[$orderId] = json_encode($items, JSON_UNESCAPED_UNICODE);


                // 维护订单状态记录
                $orderStatusModel->insert([
                    'order_id' => $orderId,
                    'seller_id' => $sellerId,
                    'original_status' => 1,
                    'new_status' => 2,
                    'msg' => '订单创建',
                    'create_time' => now()
                ]);
            }

            // 检测是否使用了平台券，标记平台券已使用
            if ($calcParam['platform_coupon_discount'] > 0) {
                event('PlatformCouponUsed', [
                    'coupon' => $calcParam['platform_coupon_code'],
                    'user_id' => $userId,
                    'order_id' => $originalId
                ]);
            }

            // 运费券核销：走独立事件，只记录领取日志与使用次数，不参与商品券结算
            if (!empty($calcParam['freight_coupon_code']) && (float)$calcParam['freight_coupon_discount'] > 0) {
                event('FreightCouponUsed', [
                    'coupon' => $calcParam['freight_coupon_code'],
                    'user_id' => $userId,
                    'order_id' => $originalId
                ]);
            }

            // 2、记录订单快检表
            $overduePayType = config('pay.overdue_pay_type');
            if (isset($overduePayType[$param['pay_way']])) {
                $this->writeOverdueData($originalId, $param['orderType']);
            }

            // 3、记录支付记录
            $orderPayLogModel = new OrderPayLog();
            $orderPayLogModel->insertAll($payLog);

            // 4、写入收货地址与订单明细（合并进 sp_order 的 address / details JSON 列）
            foreach ($orderAddressMap as $orderId => $addressJson) {
                $orderModel->where('id', $orderId)->update(['address' => $addressJson]);
            }
            foreach ($orderDetailMap as $orderId => $detailsJson) {
                $orderModel->where('id', $orderId)->update(['details' => $detailsJson]);
            }

            // 6、用户标签维护
            if (!empty($labels)) {
                $this->linkUserLabel($labels, $userId);
            }

            // 触发census插件统计
            event('GoodsOrder', [
                'order_data' => $orderDetailFlat
            ]);

            Db::commit();

        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('创建订单错误: ' . $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());


            return dataReturn(-5, '抱歉，您的订单存在0元价格的商品，管理员尚未维护，请联系我们购买。（邱先生：18988791292）感谢您的惠顾和支持！');
        }

        $orderGoodsList = $calcParam['goodsId2Info'] ?? [];
        $oneGoodsId = $orderGoodsList ? array_keys($orderGoodsList)[0] : 0;
        return dataReturn(0, "success", compact('originalId', 'originalPayOrderNo', 'originalOrderNo', 'calcParam', 'oneGoodsId', 'orderGoodsList', 'sellerIds'));
    }

    /**
     * 处理试算
     * @param array $param
     * @param int $userId
     * @param int $type
     * @return array
     */
    private function dealTrial(array $param, int $userId, int $type = 1): array
    {

 
        try {

            $goodsIds = [];
            $goodsId2Num = [];
            $goodsId2Rule = [];
            $totalNum = 0;


            foreach ($param['goods'] as $vo) {

                if ($vo['num'] <= 0) {
                    return dataReturn(-2, '商品数量有误');
                }

                $totalNum += $vo['num'];
                $goodsIds[] = $vo['goods_id'];
                $pins[]=$vo['pinname'];

                $goodsId2Num[$vo['goods_id']][$vo['rule_id']] = $vo['num'];
                $goodsId2Rule[$vo['goods_id']][$vo['rule_id']] = $vo['rule_id'];

            }



            // 整理用户用的商户优惠券
            $seller2Coupon = array_column($param['seller_coupon'] ?? [], 'coupon', 'seller_id');

            $goodsType = 0;
            // 商品信息
            $goodsModel = new Goods();

            foreach ($goodsIds as $id){
                $goodsList[] = $goodsModel->with(['seller'])->where('id',$id )->find()->toArray();

            }
   //array_unique
            //  $goodsList = $goodsModel->with(['seller'])->whereIn('id',  $goodsIds )->select();



            if (empty($goodsList)) {
                return dataReturn(-1, '该商品已下架无法购买');
            }

            //   $goodsList = $goodsList->toArray();



            // 按照商户聚合商品
            $sellerGoods = [];
            $goodsId2Info = [];
            $sellerIds = [];
            foreach ($goodsList as $k=> $vo) {
                $goodsId2Info[$vo['id']] = $vo;
                $vo['pinname'] = $pins[$k];
                $goodsType = $vo['type'];
                $sellerGoods[$vo['seller_id']][] = $vo;
                $sellerIds[] = $vo['seller_id'];


            }





            unset($goodsList);

            $labels = '';
            $totalAmount = 0;
            $totalRealPay = 0;
            $totalVipDiscount = 0;
            $totalSvipDiscount = 0;
            $totalIntegralDiscount = 0;
            $sellerPostage = [];
            $sellerGoodsOrder = []; // 用户存放商户聚合商品信息
            $seller2OrderAmount = []; // 每个商户的支付总额
            $seller2originalAmount = [];
            $seller2GoodsRuleInfo = [];
            $goods2Price = [];
            $couponDiscount = 0; // 店铺优惠券累计优惠
            $totalPostage = 0;
            $ruleModel = null; // 规格数据已并入 sp_goods.skus，见 GoodsSkuService

            // 补全记录参数
            foreach ($sellerGoods as $sellerId => $goods) {
                foreach ($goods as $vo) {




                    $goodsNumData = $goodsId2Num[$vo['id']];
                    // 处理同规格多件的情况
                    if (count($goodsNumData) > 1) {

                        foreach ($goodsNumData as $ruleId => $numDataVal) {
                            $num = $goodsId2Num[$vo['id']][$ruleId];
                            // 商品的规格
                            $ruleId = $goodsId2Rule[$vo['id']][$ruleId];

                            // 接住库存不足/清仓停售等错误，避免被吞掉后生成 0 元畸形试算
                            $res = $this->formatGoodsData($vo, $sellerId, $sellerPostage, $labels, $ruleId,
                                $ruleModel, $num, $totalAmount, $totalRealPay, $seller2GoodsRuleInfo, $goods2Price,
                                $seller2originalAmount, $seller2OrderAmount, $sellerGoodsOrder);
                            if (is_array($res) && ($res['code'] ?? 0) != 0) {
                                return $res;
                            }
                        }
                    } else {
                        $num = array_values($goodsId2Num[$vo['id']])[0];
                        // 商品的规格
                        $ruleId = array_values($goodsId2Rule[$vo['id']])[0];

                        // 接住库存不足/清仓停售等错误，避免被吞掉后生成 0 元畸形试算
                        $res = $this->formatGoodsData($vo, $sellerId, $sellerPostage, $labels, $ruleId,
                            $ruleModel, $num, $totalAmount, $totalRealPay, $seller2GoodsRuleInfo, $goods2Price,
                            $seller2originalAmount, $seller2OrderAmount, $sellerGoodsOrder);
                        if (is_array($res) && ($res['code'] ?? 0) != 0) {
                            return $res;
                        }
                    }
                }
            }

            // 获取付费会员的信息
            $hasVip = 2;

            // 统一运费计算（FreightService）：先按商户生成包裹输入，待商品折扣算完后再按
            // “商品折后应付”判断满额包邮；这里只做输入与结构初始化。
            $freightParcels = [];
            $vipFreeMap = [];
            foreach ($sellerPostage as $sellerId => $vo) {
                $sellerGoodsOrder[$sellerId]['postage_way'] = 1; // 先写死邮寄
                $sellerGoodsOrder[$sellerId]['postage_fee'] = 0;
                $sellerGoodsOrder[$sellerId]['postage_original'] = 0;
                $sellerGoodsOrder[$sellerId]['freight_discount'] = 0;
                $sellerGoodsOrder[$sellerId]['platform_freight_subsidy'] = 0;
                $sellerGoodsOrder[$sellerId]['free_reason'] = null;
                $sellerGoodsOrder[$sellerId]['freight_snapshot'] = [];

                // 付费会员包邮：沿用原逻辑，先算出标记
                $vipFree = false;
                if ($vo['goods_type'] == 1) {
                    $vipPostageRes = event('VipConfig', ['user_id' => $userId])[0]['data'];
                    $hasVip = $vipPostageRes['hasVip'];
                    if ($vipPostageRes['hasVip'] == 1 && $vipPostageRes['freePostage'] == 1) {
                        $vipFree = true;
                    }
                }
                $vipFreeMap[$sellerId] = $vipFree;

                $freightParcels[$sellerId] = [
                    'goods_type' => $vo['goods_type'],
                    'items' => [[
                        'freight' => $vo['freight'],
                        'postage' => $vo['postage'],
                        'shipping_tpl_id' => $vo['shipping_tpl_id'],
                        'num' => $vo['num'],
                        'weight' => $vo['weight'],
                        'volume' => $vo['volume'],
                    ]],
                    'goods_base_amount' => 0,
                    'vip_free' => $vipFree,
                ];

                // 初始化
                $sellerGoodsOrder[$sellerId]['integral_discount'] = 0;
                $sellerGoodsOrder[$sellerId]['svip_discount'] = 0;
                $sellerGoodsOrder[$sellerId]['vip_discount'] = 0;
            }


            // Notice 如果付费会员 和 用户等级会员 同时开启的话，以付费会员的折扣为主，如果该用户没有付费会员，才会采用用户等级会员
            $hasVipDiscount = false;
            $svipDiscountAmount = 0;
            if ($hasVip) {
                // 检测是否有付费会员优惠
                foreach ($seller2GoodsRuleInfo as $sellerId => $goods) {
                    $vipDiscountRes = event('VipDiscount', ['user_id' => $userId, 'goods' => $goods])[0]['data'];
                    if ($vipDiscountRes['hasVip'] == 1) {
                        $hasVipDiscount = true;
                        $svipDiscountAmount = $vipDiscountRes['vipDiscountAmount'];
                    }

                    $totalSvipDiscount = $totalSvipDiscount + $svipDiscountAmount;
                    $sellerGoodsOrder[$sellerId]['svip_discount'] = $svipDiscountAmount;
                    $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $svipDiscountAmount;

                    // 累计总支付
                    $totalRealPay = $totalRealPay - $svipDiscountAmount;
                }
            }

            // 计算vip优惠[用户等级]
            if (!$hasVipDiscount) {
                foreach ($sellerGoodsOrder as $sellerId => $vo) {
                    if ($param['orderType'] == 1) {
                        $vipDiscountAmount = $this->calcUserVip($seller2OrderAmount[$sellerId], $userId)['data'];
                    } else {
                        // 秒杀不参与vip计算
                        $vipDiscountAmount = 0;
                    }

                    $totalVipDiscount = $totalVipDiscount + $vipDiscountAmount;
                    $sellerGoodsOrder[$sellerId]['vip_discount'] = $vipDiscountAmount;
                    $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $vipDiscountAmount;

                    // 累计总支付
                    $totalRealPay = $totalRealPay - $vipDiscountAmount;
                }
            }

            // notice 优惠券优先使用商户券
            if ($totalRealPay > 0) {
                // 计算商户优惠券折扣
                foreach ($sellerGoodsOrder as $sellerId => $vo) {
                    // 优惠券抵扣金额
                    $couponInfo = $this->calcCoupon([
                        'orderType' => $param['orderType'],
                        'coupon' => $seller2Coupon[$sellerId] ?? '',
                        'goods' => $vo['goodsList'],
                        'seller_id' => $sellerId
                    ], $seller2OrderAmount[$sellerId], $goods2Price, $userId)['data'];

                    // 优惠券试算参数
                    $couponParam = [
                        'userId' => $userId,
                        'sellerId' => $sellerId,
                        'orderAmount' => $seller2OrderAmount[$sellerId],
                        'goodsList' => $vo['goodsList']
                    ];

                    $sellerGoodsOrder[$sellerId]['coupon_code'] = $seller2Coupon[$sellerId] ?? ''; // 使用的店铺券
                    $sellerGoodsOrder[$sellerId]['coupon_discount'] = $couponInfo['couponAmount'];
                    $couponDiscount = $couponDiscount + $couponInfo['couponAmount'];
                    $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $couponInfo['couponAmount'];
                    $totalRealPay = $totalRealPay - $couponInfo['couponAmount'];

                    if ($type == 1) {
                        $couponList = event('SellerCouponList', $couponParam)[0]['data'];
                        $sellerGoodsOrder[$sellerId]['coupon_list'] = $couponList;
                    } else {
                        $sellerGoodsOrder[$sellerId]['coupon_list'] = [];
                    }
                    $sellerGoodsOrder[$sellerId]['checkedCouponName'] = $couponInfo['name'] ?? '';
                }
            }

            // 平台优惠券
            $platformCouponList = [];
            $platformCouponDisCountInfo['discount'] = 0;
            if ($totalRealPay > 0) {
                $sellerList = (new Seller())->field('id,type_id')->whereIn('id', $sellerIds)->select()->toArray();
                $sellerType = array_unique(array_column($sellerList, 'type_id'));
                $platFormCouponParam = [
                    'coupon' => $param['platform_coupon'] ?? '',
                    'sellerType' => $sellerType,
                    'sellerAmount' => $seller2OrderAmount,
                    'userId' => $userId,
                    'orderType' => $param['orderType'],
                ];
            
                $platformCouponList = event('PlatformCouponList', $platFormCouponParam)[0]['data'];
           
                // 平台优惠券抵扣
                $platformCouponDisCountInfo = event('PlatformDiscount', $platFormCouponParam)['0'];
                // 填入均摊
                if ($platformCouponDisCountInfo['code'] == 0) {
                    $platformCouponDisCountInfo = $platformCouponDisCountInfo['data'];
                    $totalAmount = array_sum($seller2OrderAmount);

                    foreach ($sellerGoodsOrder as $sellerId => $vo) {
                        // 订单金额为 0 时无法按占比分摊，直接记 0，避免除零异常
                        $percent = $totalAmount > 0 ? $seller2OrderAmount[$sellerId] / $totalAmount : 0;
                        $amount = $percent * $platformCouponDisCountInfo['discount'];
                        $sellerGoodsOrder[$sellerId]['platform_coupon_amount'] = $amount;
                        $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $amount; // 减去平台优惠券金额
                    }

                    // 实付金额最低为 0，避免优惠大于订单金额出现负数
                    $totalRealPay = max(0, $totalRealPay - $platformCouponDisCountInfo['discount']);
                } else {
                    $platformCouponDisCountInfo = $platformCouponDisCountInfo['data'];
                }
            }

            // 积分抵扣
            $userInfo = (new User())->find($userId);
            $userIntegral =  $userInfo->integral;

            if ($totalRealPay > 0) {
                if (!empty($param['useIntegral'])) {
                    $orderPrice = $totalRealPay;
                    $res = event('CalcIntegral', compact('userInfo', 'orderPrice'));
                    if (!empty($res)) {
                        $totalIntegralDiscount = $res['0']['data']['integralDiscount'];
                        $userIntegral = $res['0']['data']['userIntegral'];
                    }

                    // 计算各商户的占比
                    foreach ($sellerGoodsOrder as $sellerId => $vo) {
                        $sellerOrderPrice = $seller2OrderAmount[$sellerId];
                        // 实付为 0 时无法按占比分摊积分抵扣，直接记 0，避免除零异常
                        $integralDiscount = $totalRealPay > 0 ? ($sellerOrderPrice / $totalRealPay) * $totalIntegralDiscount : 0;

                        $sellerGoodsOrder[$sellerId]['integral_discount'] = $integralDiscount;
                        $seller2OrderAmount[$sellerId] = $seller2OrderAmount[$sellerId] - $integralDiscount;
                    }

                    $totalRealPay = $totalRealPay - $totalIntegralDiscount;
                }
            }

            // 整理一下商户的应付金额
            $platformTotalDiscount = 0;
            foreach ($sellerGoodsOrder as $sellerId => $vo) {
                $sellerGoodsOrder[$sellerId]['total_amount'] = $seller2originalAmount[$sellerId];
                $seller2OrderAmount[$sellerId] = max(0, $seller2OrderAmount[$sellerId]);
                $freightParcels[$sellerId]['goods_base_amount'] = round($seller2OrderAmount[$sellerId], 2);
                $sellerGoodsOrder[$sellerId]['real_pay'] = $seller2OrderAmount[$sellerId];
                $totalRealPay = $totalRealPay;

                $platformTotalDiscount += $vo['platform_coupon_amount'] ?? 0;
            }

            // 统一算运费（此时 goods_base_amount 已是商品折后应付）
            $freightRes = (new FreightService())->calcAll($freightParcels, intval($param['address_id'] ?? 0));
            if ($freightRes['code'] != 0) {
                return dataReturn($freightRes['code'], $freightRes['msg']);
            }
            // 运费口径统一为按所选地址查配送区价格表：整单一笔运费挂到首个商户，其余商户为 0
            $addressPostage = (new FreightService())->calcByAddress(intval($param['address_id'] ?? 0));
            $firstFeeSeller = null;
            foreach ($freightRes['data'] as $sellerId => $fr0) {
                $firstFeeSeller = $sellerId;
                break;
            }
            foreach ($freightRes['data'] as $sellerId => &$frFee) {
                $frFee['postage_original'] = $sellerId === $firstFeeSeller ? $addressPostage : 0;
                $frFee['postage_fee'] = $sellerId === $firstFeeSeller ? $addressPostage : 0;
                $frFee['freight_discount'] = 0;
                $frFee['platform_freight_subsidy'] = 0;
                $frFee['free_reason'] = null;
            }
            unset($frFee);
            // 运费券：只抵扣运费，平台承担；按 freight_coupon 券码找用户生效中的券
            $freightCouponCode = trim((string)($param['freight_coupon'] ?? ''));
            $freightCoupon = '';
            $freightCouponDiscount = 0.0;
            $freightCouponCoupon = $freightCouponCode !== ''
                ? \app\common\service\FreightCouponCodeService::findCoupon($freightCouponCode, $userId)
                : null;
            foreach ($freightRes['data'] as $sellerId => $fr) {
                // 整单只有一张运费券：按各商户实收运费占比分摊抵扣，不超过本商户运费
                if (!empty($freightCouponCoupon)) {
                    $totalFeeAll = 0.0;
                    foreach ($freightRes['data'] as $f) {
                        $totalFeeAll += (float)($f['postage_fee'] ?? 0);
                    }
                    if ($totalFeeAll > 0) {
                        $goodsBase = 0.0;
                        foreach ($freightParcels as $p) {
                            $goodsBase += (float)($p['goods_base_amount'] ?? 0);
                        }
                        $one = \app\common\service\FreightCouponService::discount(
                            $freightCouponCoupon,
                            $goodsBase,
                            $totalFeeAll
                        );
                        if ($one['code'] != 0) {
                            $freightCouponCode = '';
                        } else {
                            $share = round($one['data']['discount'] * ((float)$fr['postage_fee'] / $totalFeeAll), 2);
                            $share = min($share, (float)$fr['postage_fee']);
                            $fr['freight_discount'] = round((float)($fr['freight_discount'] ?? 0) + $share, 2);
                            $fr['postage_fee'] = round((float)$fr['postage_fee'] - $share, 2);
                            $fr['freight_snapshot']['coupon'] = [
                                'code' => $freightCouponCode,
                                'discount' => $share,
                            ];
                            $freightCoupon = $freightCouponCode;
                            $freightCouponDiscount += $share;
                        }
                    }
                }
                $sellerGoodsOrder[$sellerId]['postage_original'] = $fr['postage_original'];
                $sellerGoodsOrder[$sellerId]['postage_fee'] = $fr['postage_fee'];
                $sellerGoodsOrder[$sellerId]['freight_discount'] = $fr['freight_discount'];
                $sellerGoodsOrder[$sellerId]['platform_freight_subsidy'] = $fr['platform_freight_subsidy'];
                $sellerGoodsOrder[$sellerId]['free_reason'] = $fr['free_reason'];
                $sellerGoodsOrder[$sellerId]['freight_snapshot'] = $fr['freight_snapshot'];
                $sellerGoodsOrder[$sellerId]['real_pay'] += $fr['postage_fee'];
                $totalRealPay += $fr['postage_fee'];
                $totalPostage += $fr['postage_fee'];
            }

            // 对金额进行格式化
            foreach ($sellerGoodsOrder as $sellerId => $vo) {
                $sellerGoodsOrder[$sellerId]['real_pay'] = round($vo['real_pay'], 2);
                $sellerGoodsOrder[$sellerId]['coupon_discount'] = isset($vo['coupon_discount'])? round($vo['coupon_discount'], 2):0;
                $sellerGoodsOrder[$sellerId]['platform_coupon_amount'] = round($vo['platform_coupon_amount'] ?? 0, 2);
                $sellerGoodsOrder[$sellerId]['svip_discount'] = round($vo['svip_discount'], 2);
                $sellerGoodsOrder[$sellerId]['vip_discount'] = round($vo['vip_discount'], 2);
                $sellerGoodsOrder[$sellerId]['integral_discount'] = round($vo['integral_discount'], 2);
                $sellerGoodsOrder[$sellerId]['postage_fee'] = round($vo['postage_fee'], 2);
                $sellerGoodsOrder[$sellerId]['total_amount'] = round($vo['total_amount'], 2);
            }


            // 结算页可选运费券（与平台优惠券可叠加，无条件返回；门槛按商品折后应付过滤）
            $freightCouponList = \app\common\service\FreightCouponCodeService::listForCheckout(
                $userId,
                array_sum(array_column($sellerGoodsOrder, 'goods_base_amount'))
            );

            $trialParam = [
                'order_list' => array_values($sellerGoodsOrder), // 订单商品明细
                'total_amount' => round($totalAmount, 2), // 累计订单金额
                'total_real_pay' => round($totalRealPay, 2), // 最终实付金额
                'coupon_discount' => round($couponDiscount, 2), // 店铺券总优惠
                'platform_coupon_code' => $param['platform_coupon'], // 使用的平台券
                'platform_coupon_list' => $platformCouponList, // 平台券列表
                'platform_coupon_discount' => round($platformTotalDiscount, 2), // 平台券累计优惠
                'platform_coupon_settle' => ($type == 1) ? [] : $platformCouponDisCountInfo['seller_settle'], // 平台优惠券，商家承担结余部分
                'user_integral' => $userIntegral, // 使用积分
                'hasVip' => $hasVip, // 是有拥有付费会员
                'user_balance' => $userInfo['balance'], // 用户余额
                'total_discount' => bcsub($totalAmount, $totalRealPay, 2), // 累计折扣
                'total_vip_discount' => round($totalVipDiscount, 2), // 普通会员折扣
                'total_svip_discount' => round($totalSvipDiscount, 2), // 超级会员折扣
                'total_integral_discount' => $totalIntegralDiscount, // 累计积分抵扣金额
                'labels' => ($type == 1) ? '' : $labels,
                'goods_type' => $goodsType, // 商品类型
                'goodsId2Info' => ($type == 1) ? [] : $goodsId2Info,
                'total_num' => $totalNum, // 累计数量
                'total_postage' => round($totalPostage, 2), // 累计邮费
                'address_postage' => (new FreightService())->calcByAddress(intval($param['address_id'] ?? 0)), // 按所选地址查配送区价格
                'freight_coupon_list' => $freightCouponList,
                'freight_coupon_code' => $freightCoupon,
                'freight_coupon_discount' => round($freightCouponDiscount, 2)
            ];

            return dataReturn(0, 'success', $trialParam);
        } catch (\Throwable $e) {

            Log::error('创建订单错误: ' . $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());

            return dataReturn(-5, '抱歉，您的订单存在0元价格的商品，管理员尚未维护，请联系我们购买。（邱先生：18988791292）感谢您的惠顾和支持！');
        }
    }

    /**
     * 创建订单
     * @param array $param
     * @param int $userId
     * @return mixed
     */
    private function dealCreateOrder(array $param, int $userId)
    {

        Db::startTrans();
        try {

            // 费用计算
            $calcRes = $this->dealTrial($param, $userId, 2);
            if (empty($calcRes['data'])) {
                throw new \Exception($calcRes['msg'] ?? '费用计算失败');
            }
            $calcParam = $calcRes['data'];
            if ($param['pay_way'] == 'balance' && $calcParam['total_real_pay'] > $calcParam['user_balance']) {
                throw new \Exception('您的余额不足以支付该订单，请更换其他支付方式');
            }

            if ($calcParam['goods_type'] == 1 && empty($param['address_id'])) {

                return dataReturn(-5, '请选择收货地址');
            }

            $userAddressModel = new UserAddress();
            $addressInfo = $userAddressModel->where('id', $param['address_id'])->where('user_id', $userId)->find();
            if (empty($addressInfo)) {
                throw new \Exception('收货地址异常');
            }

            $originalPayOrderNo = makeOrderNo('P');
            $originalOrderNo = makeOrderNo('D');
            $payType = config('pay.pay_type');

            // 写原始订单
            $originalId = (new OrderOriginal())->insertGetId([
                'type' => $param['orderType'],
                'user_id' => $userId,
                'order_no' => $originalOrderNo,
                'pay_order_no' => $originalPayOrderNo,
                'order_price' => $calcParam['total_amount'],
                'pay_way' => $payType[$param['pay_way']],
                'pay_price' => $calcParam['total_real_pay'],
                'pay_status' => 1, // 待支付
                'total_discount' => $calcParam['total_discount'],
                'platform_coupon_discount' => $calcParam['platform_coupon_discount'],
                'has_vip' => $calcParam['hasVip'],
                'total_vip_discount' => $calcParam['total_vip_discount'],
                'total_svip_discount' => $calcParam['total_svip_discount'],
                'total_integral_discount' => $calcParam['total_integral_discount'],
                'create_time' => now()
            ]);

            $payLog = [];
            $orderAddressMap = []; // order_id => 地址 JSON（合并进 sp_order.address）
            $orderDetailMap = []; // order_id => 明细 JSON（合并进 sp_order.details）
            $orderDetailFlat = []; // census 统计用平铺明细
            $sellerIds = [];
            $orderModel = new Order();
            $orderStatusModel = new OrderStatusChange();

            // 给对应的商户创建订单
            foreach ($calcParam['order_list'] as $sellerOrder) {
                $orderNo = makeOrderNo('D');
                // 商户id
                $sellerId = $sellerOrder['seller_info']['id'];
                $sellerIds[] = $sellerId;
                $vipDiscount = ($calcParam['hasVip'] == 1) ? $sellerOrder['svip_discount'] : $sellerOrder['vip_discount'];

                // 1、创建订单
                $order = [
                    'original_id' => $originalId,
                    'pid' => 0,
                    'seller_id' => $sellerId,
                    'type' => $param['orderType'],
                    'order_no' => $orderNo,
                    'pay_order_no' => $originalPayOrderNo,
                    'user_id' => $userId,
                    'total_num' => $sellerOrder['total_num'],
                    'postage' => $sellerOrder['postage_fee'],
                    'order_price' => $sellerOrder['total_amount'],
                    'pay_way' => $payType[$param['pay_way']],
                    'pay_price' => $sellerOrder['real_pay'],
                    'pay_postage' => $sellerOrder['postage_fee'],
                    'freight_snapshot' => json_encode($sellerOrder['freight_snapshot'] ?? [], JSON_UNESCAPED_UNICODE),
                    'vip_discount' => $vipDiscount, // vip折扣
                    'integral_discount' => $sellerOrder['integral_discount'] ?? 0, // 积分抵扣
                    'coupon_amount' => $sellerOrder['coupon_discount'], // 优惠券金额
                    'platform_coupon_amount' => $sellerOrder['platform_coupon_amount'], // 均分的平台券优惠
                    'pay_status' => 1,
                    'status' => 2, // 已确认/待支付
                    'source' => $param['platform'],
                    'remark' => $param['remark'] ?? '',
                    'settle_amount' => $calcParam['platform_coupon_settle'][$sellerId] ?? 0, // 结算金额
                    'create_time' => now()
                ];

                $orderId = $orderModel->insertGetId($order);

                // 记录支付记录
                $payLog[] = [
                    'order_id' => $orderId,
                    'seller_id' => $sellerId,
                    'pay_way' => $payType[$param['pay_way']],
                    'pay_order_no' => $originalPayOrderNo,
                    'status' => 1,
                    'create_time' => now()
                ];

                // 判断是否使用了店铺券，并将店铺券设置为使用
                if ($sellerOrder['coupon_discount'] > 0) {
                    event('CouponUsed', [
                        'coupon' => $sellerOrder['coupon_code'],
                        'user_id' => $userId,
                        'order_id' => $orderId
                    ]);
                }

                if ($calcParam['goods_type'] == 1) {
                    $orderAddressMap[$orderId] = json_encode([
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
                    ], JSON_UNESCAPED_UNICODE);
                }

                // 写入订单商品详情（合并进 sp_order.details JSON 列）
                $items = [];
                $index = 1;
                foreach ($sellerOrder['goodsList'] as $vo) {



                    $percent = $vo['price'] * $vo['num'] / $sellerOrder['total_amount'];
                    $orderCouponDiscount = round($sellerOrder['coupon_discount'] * $percent, 2);
                    $orderVipDiscount = round($vipDiscount * $percent, 2);
                    $orderIntegralDiscount = round($sellerOrder['integral_discount'] * $percent, 2);
                    $settleAmount = round($order['settle_amount'] * $percent, 2);
                    $platformCouponAmount = round($order['platform_coupon_amount'] * $percent, 2);

                    $item = [
                        'id' => $orderId * 100 + $index, // 明细条目id，退款/评价按此引用
                        'goods_id' => $vo['goods_id'], // 截取
                        'seller_id' => $sellerId,
                        'goods_name' => $vo['name'],
                        'price' => $vo['price'],
                        'logo' => $vo['pic'],
                        'rule_id' => $vo['rule_id'], // 截取
                        'rule' => $vo['rule'], // 规格
                        'cart_num' => $vo['num'],
                        'coupon_amount' => $orderCouponDiscount, // 均摊的优惠券金额
                        'platform_coupon_amount' => $platformCouponAmount, // 均摊的平台优惠券金额
                        'vip_discount' => $orderVipDiscount, // 均摊的会员折扣金额
                        'integral_discount' => $orderIntegralDiscount, // 均摊的积分折扣金额
                        'settle_amount' => $settleAmount, // 均摊的结算金额
                        'refunded_num' => 0,
                        'refunded_flag' => 1,
                        'refunded_price' => 0,
                        'user_comments' => 1,
                        'create_time' => now()
                    ];
                    $items[] = $item;
                    $orderDetailFlat[] = $item;
                    $index++;
                }
                $orderDetailMap[$orderId] = json_encode($items, JSON_UNESCAPED_UNICODE);


                // 维护订单状态记录
                $orderStatusModel->insert([
                    'order_id' => $orderId,
                    'seller_id' => $sellerId,
                    'original_status' => 1,
                    'new_status' => 2,
                    'msg' => '订单创建',
                    'create_time' => now()
                ]);
            }

            // 检测是否使用了平台券，标记平台券已使用
            if ($calcParam['platform_coupon_discount'] > 0) {
                event('PlatformCouponUsed', [
                    'coupon' => $calcParam['platform_coupon_code'],
                    'user_id' => $userId,
                    'order_id' => $originalId
                ]);
            }

            // 运费券核销：走独立事件，只记录领取日志与使用次数，不参与商品券结算
            if (!empty($calcParam['freight_coupon_code']) && (float)$calcParam['freight_coupon_discount'] > 0) {
                event('FreightCouponUsed', [
                    'coupon' => $calcParam['freight_coupon_code'],
                    'user_id' => $userId,
                    'order_id' => $originalId
                ]);
            }

            // 2、记录订单快检表
            $overduePayType = config('pay.overdue_pay_type');
            if (isset($overduePayType[$param['pay_way']])) {
                $this->writeOverdueData($originalId, $param['orderType']);
            }

            // 3、记录支付记录
            $orderPayLogModel = new OrderPayLog();
            $orderPayLogModel->insertAll($payLog);

            // 4、写入收货地址与订单明细（合并进 sp_order 的 address / details JSON 列）
            foreach ($orderAddressMap as $orderId => $addressJson) {
                $orderModel->where('id', $orderId)->update(['address' => $addressJson]);
            }
            foreach ($orderDetailMap as $orderId => $detailsJson) {
                $orderModel->where('id', $orderId)->update(['details' => $detailsJson]);
            }

            // 6、用户标签维护
            if (!empty($labels)) {
                $this->linkUserLabel($labels, $userId);
            }

            // 触发census插件统计
            event('GoodsOrder', [
                'order_data' => $orderDetailFlat
            ]);

            Db::commit();

        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('创建订单错误: ' . $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());


            return dataReturn(-5, '抱歉，您的订单存在0元价格的商品，管理员尚未维护，请联系我们购买。（邱先生：18988791292）感谢您的惠顾和支持！');
        }

        $orderGoodsList = $calcParam['goodsId2Info'] ?? [];
        $oneGoodsId = $orderGoodsList ? array_keys($orderGoodsList)[0] : 0;
        return dataReturn(0, "success", compact('originalId', 'originalPayOrderNo', 'originalOrderNo', 'calcParam', 'oneGoodsId', 'orderGoodsList', 'sellerIds'));
    }

    /**
     * 直接完成订单
     * @param $orderInfo
     * @return array
     */
    private function completeOrder($orderInfo): array
    {

        try {

            $orderOriginalModel = new OrderOriginal();
            $orderModel = new Order();
            $payLogModel = new OrderPayLog();

            // 扣减商品库存 、维护销量
            $stockProvider = new StockProvider($orderInfo['type']);
            $stockNotEnough = $stockProvider->getStrategy()->dealStockAndSales($orderInfo);
            $status = 3;
            if ($stockNotEnough) {
                $status = 9;
            }

            // 普通订单走以下的逻辑
            if ($orderInfo['type'] == 1) {
                // 维护原始订单状态
                $orderOriginalModel->where('id', $orderInfo['id'])->update([
                    'pay_status' => 2,
                    'update_time' => now()
                ]);

                // 维护状态
                $orderModel->where('original_id', $orderInfo['id'])->update([
                    'pay_status' => 2,
                    'status' => $status,
                    'third_code' => '',
                    'return_msg' => '',
                    'pay_time' => now(),
                    'update_time' => now()
                ]);
            }

            // 记录日志
            $payLogModel->where('pay_order_no', $orderInfo['pay_order_no'])->update([
                'status' => 2,
                'update_time' => now()
            ]);

            $userSellerRelationModel = new UserSellerRelation();

            // 维护状态变更日志
            $orderStatusModel = new OrderStatusChange();
            foreach ($orderInfo['orderIds'] as $vo) {
                $orderStatusModel->insert([
                    'order_id' => $vo,
                    'original_status' => 2,
                    'new_status' => $status,
                    'msg' => '订单支付成功',
                    'create_time' => now()
                ]);

                // 绑定跟商户的关系
                foreach ($orderInfo['seller_ids'] as $sellerId) {
                    $hasBind = $userSellerRelationModel->where('seller_id', $sellerId)
                        ->where('user_id', $orderInfo['user_id'])->find();

                    if (empty($hasBind)) {
                        $userSellerRelationModel->insert([
                            'seller_id' => $sellerId,
                            'user_id' => $orderInfo['user_id'],
                            'order_id' => $vo,
                            'last_buy_time' => now(),
                            'create_time' => now()
                        ]);
                    }
                }
            }

            // 卡密特殊商品
            $res = (new OrderService())->dealCardGoods($orderInfo);
            if ($res['code'] != 0) {
                throw new Exception($res['msg']);
            }

            // 触发支付后事件
            event('AfterPay', $orderInfo);

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0);
    }

    /**
     * 退还库存
     * @param  $refundInfo
     * @param  $orderInfo
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function giveBackSaleAndStore($refundInfo, $orderInfo): array
    {
        // 普通订单
        if ($orderInfo['type'] == 1) {

            $applyRefundData = json_decode($refundInfo['apply_refund_data'], true)['order_num_data'];

            $detailId2Num = [];
            foreach ($applyRefundData as $vo) {
                $detailId2Num[$vo['order_detail_id']] = $vo['num'];
            }

            $orderDetailList = $this->getOrderItemsByIds($orderInfo['id'] ?? 0, array_keys($detailId2Num));

            $goodsModel = new Goods();
            foreach ($orderDetailList as $vo) {
                if (!empty($vo['rule_id'])) {

                    // 回滚规格库存/销量（规格已并入 sp_goods.skus）
                    GoodsSkuService::adjustStock((int) $vo['goods_id'], (int) $vo['rule_id'],
                        (int) $detailId2Num[$vo['id']], -(int) $detailId2Num[$vo['id']]);

                    $goodsModel->where('id', $vo['goods_id'])->lock(true)->find();
                    $goodsModel->where('id', $vo['goods_id'])->inc('stock', $detailId2Num[$vo['id']])
                        ->dec('sales', $detailId2Num[$vo['id']])->update();
                } else {

                    $goodsModel->where('id', $vo['goods_id'])->lock(true)->find();
                    $goodsModel->where('id', $vo['goods_id'])->inc('stock', $detailId2Num[$vo['id']])
                        ->dec('sales', $detailId2Num[$vo['id']])->update();
                }
            }
        } else if ($orderInfo['type'] == 2) { // 拼团订单

        } else if ($orderInfo['type'] == 3) { // 秒杀订单
            event('RefundSeckillStock', $refundInfo);
        } else if ($orderInfo['type'] == 4) { // 砍价订单

        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 计算优惠券折扣金额
     * @param array $param
     * @param int $totalPrice
     * @param array $goods2Price
     * @param int $userId
     * @return array
     */
    private function calcCoupon(array $param, int $totalPrice, array $goods2Price, int $userId): array
    {
        $couponParam = event('Coupon', compact('param', 'totalPrice', 'goods2Price', 'userId'))['0'];
        if (empty($couponParam)) {
            return dataReturn(-10, 'success', [
                'code' => '',
                'name' => '',
                'couponAmount' => 0,
                'type' => 0, // 券的类型 1:通用券 2:商品券
                'goods_id' => [], // 关联的商品id
            ]);
        }

        return $couponParam;
    }

    /**
     * 订单快检表，方便处理订单过期未处理问题
     * @param int $orderId
     * @param int $orderType
     * @return void
     */
    private function writeOverdueData(int $orderId, int $orderType)
    {
        $overdueModel = new OrderOverdue();
        $baseConf = getConfByType('shop_base');

        $confTime = 0;
        if ($orderType == 1) {
            $confTime = $baseConf['com_unpaid_cancel_time'] ?? 2;
        } else if ($orderType == 2) {
            $confTime = $baseConf['collage_unpaid_cancel_time'] ?? 1;
        } else if ($orderType == 3) {
            $confTime = $baseConf['seckill_unpaid_cancel_time'] ?? 1;
        } else if ($orderType == 4) {
            $confTime = $baseConf['cut_unpaid_cancel_time'] ?? 1;
        } else if ($orderType == 6) {
            $confTime = $baseConf['integral_unpaid_cancel_time'] ?? 1;
        }

        $overdueTime = date('Y-m-d H:i:s', time() + $confTime * 3600);
        $overdueModel->insertOne([
            'order_id' => $orderId,
            'type' => $orderType,
            'overdue_time' => $overdueTime
        ]);
    }

    /**
     * 计算优惠券均摊
     * @param array $calcParam
     * @param array $orderGoodsList
     * @param array $goods2Num
     * @return array
     */
    protected function calcDivideCoupon(array $calcParam, array $orderGoodsList, array $goods2Num): array
    {
        $goods2Amount = [];
        // 通用券
        if ($calcParam['coupon']['type'] == 1) {
            $hasDivideAmount = 0;
            $i = 0;
            $total = count($orderGoodsList);
            foreach ($orderGoodsList as $key => $vo) {
                $i++;
                if ($i == $total) {
                    $goods2Amount[$key] = $calcParam['coupon']['couponAmount'] - $hasDivideAmount; // 最后一个防止比例不对
                } else {

                    $goods2Amount[$key] = round((($vo['price'] * $goods2Num[$key]) / $calcParam['totalPrice'])
                        * $calcParam['coupon']['couponAmount'], 2);
                    $hasDivideAmount += $goods2Amount[$key];
                }
            }
        } else { // 指定商品券
            $hasDivideAmount = 0;
            $i = 0;
            $total = count($calcParam['coupon']['goods_id']);
            // 查出商品下全部的规格（规格已并入 sp_goods.skus）
            $goodsRuleMap = GoodsSkuService::idMapByGoodsIds(array_unique($calcParam['coupon']['goods_id']));

            $tempRuleMap = $goodsRuleMap;
            // 找出符合券的商品总额
            $totalPrice = 0;
            foreach ($calcParam['coupon']['goods_id'] as $vo) {
                if (isset($tempRuleMap[$vo])) { // 多规格
                    foreach ($tempRuleMap[$vo] as $mk => $v) {
                        $tmpKey = $vo . '_' . $v;
                        if (isset($goods2Num[$tmpKey])) {
                            $key = $tmpKey;
                            unset($tempRuleMap[$vo][$mk]);
                            break;
                        }
                    }
                } else {
                    $key = $vo . '_0'; // 单规格
                }

                $totalPrice += $orderGoodsList[$key]['price'] * $goods2Num[$key];
            }

            $tempRuleMap = $goodsRuleMap;
            foreach ($calcParam['coupon']['goods_id'] as $vo) {
                $i++;

                if (isset($tempRuleMap[$vo])) { // 多规格
                    foreach ($tempRuleMap[$vo] as $mk => $v) {
                        $tmpKey = $vo . '_' . $v;
                        if (isset($goods2Num[$tmpKey])) {
                            $key = $tmpKey;
                            unset($tempRuleMap[$vo][$mk]);
                            break;
                        }
                    }
                } else {
                    $key = $vo . '_0'; // 单规格
                }

                if ($i == $total) {
                    $goods2Amount[$key] = $calcParam['coupon']['couponAmount'] - $hasDivideAmount;
                } else {
                    $goods2Amount[$key] = round((($orderGoodsList[$key]['price'] * $goods2Num[$key]) / $totalPrice)
                        * $calcParam['coupon']['couponAmount'], 2);
                    $hasDivideAmount += $goods2Amount[$key] ;
                }
            }
        }

        return $goods2Amount;
    }

    /**
     * 计算vip均摊
     * @param array $calcParam
     * @param array $orderGoodsList
     * @param array $goods2Num
     * @return array
     */
    protected function calcDivideUserVip(array $calcParam, array $orderGoodsList, array $goods2Num): array
    {
        $vip2Amount = [];
        $hasDivideAmount = 0;
        $i = 0;
        $total = count($orderGoodsList);
        foreach ($orderGoodsList as $key => $vo) {
            $i++;
            if ($i == $total) {
                $vip2Amount[$key] = $calcParam['vipDiscount'] - $hasDivideAmount; // 最后一个防止比例不对
            } else {

                $vip2Amount[$key] = round((($vo['price'] * $goods2Num[$key]) / $calcParam['totalPrice'])
                    * $calcParam['vipDiscount'], 2);
                $hasDivideAmount += $vip2Amount[$key];
            }
        }

        return $vip2Amount;
    }

    /**
     * 计算积分折扣均摊
     * @param array $calcParam
     * @param array $orderGoodsList
     * @param array $goods2Num
     * @return array
     */
    protected function calcDivideIntegral(array $calcParam, array $orderGoodsList, array $goods2Num) : array
    {
        $integral2Amount = [];
        $hasDivideAmount = 0;
        $i = 0;
        $total = count($orderGoodsList);
        foreach ($orderGoodsList as $key => $vo) {
            $i++;
            if ($i == $total) {
                $integral2Amount[$key] = $calcParam['integralDiscount'] - $hasDivideAmount; // 最后一个防止比例不对
            } else {

                $integral2Amount[$key] = round((($vo['price'] * $goods2Num[$key]) / $calcParam['totalPrice'])
                    * $calcParam['integralDiscount'], 2);
                $hasDivideAmount += $integral2Amount[$key];
            }
        }

        return $integral2Amount;
    }

    /**
     * 格式化处理订单基础信息
     * @param $vo
     * @param $sellerId
     * @param $sellerPostage
     * @param $labels
     * @param $ruleId
     * @param $ruleModel
     * @param $num
     * @param $totalAmount
     * @param $totalRealPay
     * @param $seller2GoodsRuleInfo
     * @param $goods2Price
     * @param $seller2originalAmount
     * @param $seller2OrderAmount
     * @param $sellerGoodsOrder
     * @return array|void
     */
    private function formatGoodsData($vo, $sellerId, &$sellerPostage, &$labels, $ruleId,
                                     $ruleModel, $num, &$totalAmount, &$totalRealPay,
                                     &$seller2GoodsRuleInfo, &$goods2Price, &$seller2originalAmount,
                                     &$seller2OrderAmount, &$sellerGoodsOrder)
    {


        $rule = '';
        // 默认取主图
        $pic = json_decode($vo['slider_image'], true) != null ? json_decode($vo['slider_image'], true)[0] : '';

        if($vo['wprice']> 0 && $num >= $vo['min_quantity'] && $vo['is_wholesale'] == 1 && now() < $vo['promotion_ctime'] && now() > $vo['promotion_dtime']   ){
            $name = $vo['name'];
            $price =  dataPriceType($num,$vo['wprice']);
         }else{
            // 其余情况统一走 goodsLadderPrice：与前台详情、加入购物车同一套规则
            // （pin 位按 pin 自身梯度，该 pin 一档没填则退回商品自身梯度；梯度空/整列 0 按「最高价优先」算法补出）
            $pinName = (string)($vo['pinname'] ?? '');
            $name = $vo['name'] . $pinName;
            $price = goodsLadderPrice($vo, intval($num), $pinName);
        }


        if (!isset($sellerPostage[$sellerId])) {
            $sellerPostage[$sellerId] = [
                'num' => 0,
                'weight' => 0,
                'volume' => 0,
                'goods_type' => $vo['type'],
                'freight' => $vo['freight'],
                'postage' => $vo['postage'],
                'shipping_tpl_id' => $vo['shipping_tpl_id']
            ];
        }

        if (!isset($seller2OrderAmount[$sellerId])) {
            $seller2OrderAmount[$sellerId] = 0;
            $seller2originalAmount[$sellerId] = 0;
        }

        // 用户标签
        if (!empty($vo['user_label'])) {
            $labels .= $vo['user_label'] . ',';
        }

        // 取规格图片（规格已并入 sp_goods.skus）
        if ($ruleId > 0) {
            $ruleInfo = GoodsSkuService::findById((int) $vo['id'], (int) $ruleId);

            $sellerPostage[$sellerId]['num'] += $num;
            $sellerPostage[$sellerId]['weight'] += $ruleInfo['weight'] * $num;
            $sellerPostage[$sellerId]['volume'] += $ruleInfo['volume'] * $num;

            $price = $ruleInfo['price'];
            $pic = $ruleInfo['image'];
            $rule = str_replace('※', ' ', $ruleInfo['sku']);

            // 库存不足
            if ($num > $ruleInfo['stock']) {
                return dataReturn(-5, $vo['name'] . $rule . '库存不足');
            }
        } else {
            // 库存不足
            if ($num > $vo['stock']) {
                return dataReturn(-5, $vo['name'] . '库存不足');
            }

            $sellerPostage[$sellerId]['num'] += $num;
            $sellerPostage[$sellerId]['weight'] += $vo['weight'] * $num;
            $sellerPostage[$sellerId]['volume'] += $vo['volume'] * $num;
        }

        // 自营清仓：试算/下单统一重算（不信任购物车落库价），并执行暂停销售/售罄判定
        $clearanceCfg = \app\common\service\ClearanceService::config((int) $vo['id']);
        if (\app\common\service\ClearanceService::isEnabled($clearanceCfg) && intval($clearanceCfg['is_show'] ?? 0) !== 1) {
            return dataReturn(-10, $vo['name'] . '商品不存在');
        }
        if (\app\common\service\ClearanceService::isPresent($clearanceCfg)) {
            if (intval($clearanceCfg['allow_purchase'] ?? 0) !== 1) {
                return dataReturn(1003, $vo['name'] . '（清仓）暂停销售');
            }
            if (intval($vo['stock']) <= 0) {
                return dataReturn(1004, $vo['name'] . '已售罄');
            }
            $price = \app\common\service\ClearanceService::unitPrice($clearanceCfg, $price);
        }

        // 单价定到 2 位再参与金额累加，用 price2 与前端 money() 的 toFixed(2) 同口径（阶梯价 0.075 按 0.07，而非 round 的 0.08）
        $price = price2($price);

        $sellerGoodsOrder[$sellerId]['goodsList'][] = [
            'goods_id' => $vo['id'],
            'num' => $num,
            'price' => $price,
            'pic' => $pic,
            'name' => $name,
            'rule_id' => $ruleId,
            'rule' => $rule,
        ];

        // 补全商户信息
        if (!isset($sellerGoodsOrder[$sellerId]['seller_info'])) {
            $sellerGoodsOrder[$sellerId]['seller_info'] = $vo['seller'];
        }

        if (!isset($sellerGoodsOrder[$sellerId]['total_num'])) {
            $sellerGoodsOrder[$sellerId]['total_num'] = $num;
        } else {
            $sellerGoodsOrder[$sellerId]['total_num'] += $num;
        }

        $seller2OrderAmount[$sellerId] += $price * $num;
        $seller2originalAmount[$sellerId] += $price * $num;
        $totalAmount += $price * $num;
        $totalRealPay += $price * $num;

        $seller2GoodsRuleInfo[$sellerId][] = [
            'spec' => $vo['spec'],
            'num' => $num,
            'price' => $price,
            'rule_id' => $ruleId,
            'goods_id' => $vo['id']
        ];

        if (isset($goods2Price[$vo['id']])) {
            $goods2Price[$vo['id']] += $price;
        } else {
            $goods2Price[$vo['id']] = $price;
        }
    }


    private function formatGoodsDataType($vo, $sellerId, &$sellerPostage, &$labels, $ruleId,
                                         $ruleModel, $num, &$totalAmount, &$totalRealPay,
                                         &$seller2GoodsRuleInfo, &$goods2Price, &$seller2originalAmount,
                                         &$seller2OrderAmount, &$sellerGoodsOrder)
    {



        $rule = '';
        // 默认取主图
        $pic = json_decode($vo['pics'], true)!=null?json_decode($vo['pics'], true)[0]:'';

        $name = $vo['title'];
        $price =  round(  $vo['price'],2);

        if (!isset($seller2OrderAmount[$sellerId])) {
            $seller2OrderAmount[$sellerId] = 0;
            $seller2originalAmount[$sellerId] = 0;
        }

        // 用户标签
        if (!empty($vo['user_label'])) {
            $labels .= $vo['user_label'] . ',';
        }


        // 库存不足
        if ($num > $vo['num']) {
            return dataReturn(-5, $vo['name'] . '库存不足');
        }



        $sellerGoodsOrder[$sellerId]['goodsList'][] = [
            'goods_id' => $vo['id'],
            'num' => $num,
            'price' => $price,
            'pic' => $pic,
            'name' => $name,
            'rule_id' => $ruleId,
            'rule' => $rule,
        ];

        // 补全商户信息
        if (!isset($sellerGoodsOrder[$sellerId]['seller_info'])) {
            $sellerGoodsOrder[$sellerId]['seller_info'] = $vo['seller'];
        }

        if (!isset($sellerGoodsOrder[$sellerId]['total_num'])) {
            $sellerGoodsOrder[$sellerId]['total_num'] = $num;
        } else {
            $sellerGoodsOrder[$sellerId]['total_num'] += $num;
        }

        $seller2OrderAmount[$sellerId] += $price * $num;
        $seller2originalAmount[$sellerId] += $price * $num;
        $totalAmount += $price * $num;
        $totalRealPay += $price * $num;

        $seller2GoodsRuleInfo[$sellerId][] = [

            'num' => $num,
            'price' => $price,

            'goods_id' => $vo['id']
        ];

        if (isset($goods2Price[$vo['id']])) {
            $goods2Price[$vo['id']] += $price;
        } else {
            $goods2Price[$vo['id']] = $price;
        }
    }
}