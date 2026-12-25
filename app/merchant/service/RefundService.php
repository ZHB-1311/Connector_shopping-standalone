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

use addons\coupon\model\CouponReceiveLog;
use app\common\model\order\Order;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderRefund;
use app\common\model\order\OrderStatusChange;
use app\common\model\user\User;
use app\common\model\user\UserExperienceLog;
use app\common\model\user\UserLevel;
use app\common\traits\OrderTrait;
use strategy\pay\PayProvider;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\Exception;
use think\facade\Db;
use think\facade\Log;

class RefundService
{
    use OrderTrait;

    protected $orderRefundModel;
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->orderRefundModel = new OrderRefund();
    }

    /**
     * 退款列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $status = $param['status'];
        $creatTime = $param['create_time'] ?? '';

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($status)) {
            $where[] = ['status', '=', $status];
        }

        if (!empty($creatTime)) {
            $where[] = ['create_time', 'between', [$creatTime[0] . ' 00:00:00', $creatTime[1] . ' 23:59:59']];
        }

        if (!empty($param['order_no'])) {
            $where[] = ['refund_order_no', '=', trim($param['order_no'])];
        }

        $refundPass = config('shop.refund_pass');
        $refundStep = config('shop.refund_step');
        $refundGoodsStep = config('shop.refund_goods_step');

        $orderList = $this->orderRefundModel->where($where)->order('id desc')->paginate($limit)
            ->each(function ($item) use ($refundPass, $refundStep, $refundGoodsStep) {
                $item->status_txt = $refundPass[$item->status] ?? '';
                if ($item->refund_type == 1) {
                    $item->step_txt = $refundStep[$item->step] ?? '';
                } else if ($item->refund_type == 2) {
                    $item->step_txt = $refundGoodsStep[$item->step] ?? '';
                }

                $applyRefundData = json_decode($item->apply_refund_data, true);
                $orderDetailIds = [];
                $ids2Num = [];
                foreach ($applyRefundData['order_num_data'] as $vo) {
                    $orderDetailIds[] = $vo['order_detail_id'];
                    $ids2Num[$vo['order_detail_id']] = $vo['num'];
                }

                // 明细来自对应订单的 details JSON
                $detailList = $this->itemsSnapshot($item->order_id, $orderDetailIds);
                foreach ($detailList as $key => $vo) {
                    $detailList[$key]['apply_refund_num'] = $ids2Num[$vo['id']] ?? 0;
                }

                $item->detail = $detailList;
            });

        $orderList = $orderList->toArray();
        // 待审批
        $orderList['unCheck'] = $this->orderRefundModel->where('seller_id', $this->sellerBase['seller_id'])->where('status', 1)->count('id');

        return dataReturn(0, 'success', $orderList);
    }

    /**
     * 获取详情
     * @param int $orderId
     * @param int $refundId
     * @return array
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    public function getDetail(int $orderId, int $refundId): array
    {
        $orderModel = new Order();
        $info = $orderModel->with(['user'])
            ->where('seller_id', $this->sellerBase['seller_id'])
            ->where('id', $orderId)->find()->toArray();
        $info['detail'] = array_map(function ($vo) {
            return $vo instanceof \app\common\model\order\OrderItem ? $vo->toArray() : (array)$vo;
        }, $info['detail'] ?? []);

        // 退款信息
        $refundOrder = $this->orderRefundModel->findOne([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', '=', $refundId]
        ])['data'];
        $refundOrder['refund_img'] = array_filter(explode(',', $refundOrder['refund_img']));
        $refundStep = config('shop.refund_step');
        $refundGoodsStep = config('shop.refund_goods_step');
        $refundPass = config('shop.refund_pass');
        if ($refundOrder['refund_type'] == 1) {
            $refundOrder['step_txt'] = $refundStep[$refundOrder['step']];
        } else {
            $refundOrder['step_txt'] = $refundGoodsStep[$refundOrder['step']];
        }

        $refundOrder['status_txt'] = $refundPass[$refundOrder['status']];

        return dataReturn(0, 'success', [
            'info' => $info,
            'status' => config('order.order_status'),
            'payWay' => config('order.pay_way'),
            'refund' => $refundOrder,
            'imgJson' => $refundOrder['refund_img']
        ]);
    }

    /**
     * 审核退货
     * @param array $param
     * @return array
     */
    public function checkRefundGoods(array $param): array
    {
        // 退款信息
        $refundInfo = $this->orderRefundModel->findOne([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', '=', $param['id']]
        ])['data'];

        if (empty($refundInfo)) {
            return dataReturn(-1, "该退款申请不存在");
        }

        if ($refundInfo['status'] != 1) {
            return dataReturn(-2, "该订单状态异常");
        }

        // 同意退款退货
        if ($param['status'] == 1) {
            $this->orderRefundModel->updateByWhere([
                'step' => $refundInfo['step'] + 1,
                'update_time' => now()
            ], [
                'seller_id' => $this->sellerBase['seller_id'],
                'id' => $param['id']
            ]);
        } else { // 不同意退款退货
            $this->orderRefundModel->updateByWhere([
                'status' => 3,
                'update_time' => now()
            ], [
                'seller_id' => $this->sellerBase['seller_id'],
                'id' => $param['id']
            ]);
        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 审核退款
     * @param array $param
     * @return array
     */
    public function checkRefundMoney(array $param): array
    {
        // 退款信息
        $refundInfo = $this->orderRefundModel->findOne([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', '=', $param['id']]
        ])['data'];

        if (empty($refundInfo)) {
            return dataReturn(-1, "该退款申请不存在");
        }

        if ($refundInfo['status'] != 1) {
            return dataReturn(-2, "该退款申请状态异常无法完成退款");
        }

        // 同意退款
        if ($param['status'] == 1) {
            $res = $this->agreeRefund($param, $refundInfo, $this->orderRefundModel);
        } else { // 不同意退款
            $res = $this->denyRefund($param, $refundInfo, $this->orderRefundModel);
        }

        if ($res['code'] != 0) {
            return $res;
        }
        return dataReturn(0, '操作成功', $res);
    }

    /**
     * 不同意退款
     * @param $param
     * @param $refundInfo
     * @param $refundModel
     * @return array
     */
    private function denyRefund($param, $refundInfo, $refundModel): array
    {
        if (empty($param['refund_reason'])) {
            return dataReturn(-1, "拒绝原因不能为空");
        }

        // 更新订单退款状态
        (new Order())->updateById([
            'refund_status' => 1,
            'update_time' => now()
        ], $refundInfo['order_id']);

        // 更新退款订单
        $res = $refundModel->updateById([
            'status' => 3,
            'step' => $refundInfo['step'] + 1,
            'unrefund_reason' => $param['refund_reason'],
            'refunded_time' => now(),
            'update_time' => now()
        ], $refundInfo['id']);
        if ($res['code'] != 0) {
            return $res;
        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 同意退款
     * @param $param
     * @param $refundInfo
     * @param $refundModel
     * @return array
     */
    private function agreeRefund($param, $refundInfo, $refundModel): array
    {
        // 查询对应的订单信息
        $orderModel = new Order();
        $orderInfo = $orderModel->findOne([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', '=', $refundInfo['order_id']]
        ])['data'];

        $orderClose = false;
        if ($refundInfo['refund_way'] == 1) { // 整单退
            $orderClose = true;
            // 整单退必须退实付全额（含 pay_postage）；部分退只退商品金额，运费不退
            $param['refund_price'] = \app\common\service\FreightRefundService::wholeOrderRefund($orderInfo);
        } else {
            $param['refund_price'] = $refundInfo['refund_price'];
        }

        Db::startTrans();
        try {

            // 更新退款订单
            $refundOrder = [
                'step' => $refundInfo['step'] + 1,
                'refunded_price' => $param['refund_price'], // 申请退款金额
                'refunded_time' => now(),
                'status' => 2,
                'update_time' => now()
            ];
            $res = $refundModel->updateById($refundOrder, $refundInfo['id']);
            if ($res['code'] != 0) {
                throw new Exception($res['msg']);
            }

            // 更新订单 3:已退款 4:部分退款
            $orderParam = [
                'refunded_price' => $param['refund_price'],
                'refunded_num' => $refundInfo['refund_num'],
                'pay_status' => $orderClose ? 3 : 4,
                'refund_status' => 3,
                'update_time' => now()
            ];

            // 如果订单全部关闭
            if ($orderClose) {
                $orderParam['close_time'] = now(); // 关闭时间
                $orderParam['status'] = 8; // 关闭
            }

            // 如果是部分退款
            if ($refundInfo['refund_way'] == 2) {
                // 开始拆单
                $res = $this->splitOrder($orderInfo, $refundInfo);
                if ($res['code'] != 0) {
                    throw new Exception($res['msg']);
                }
            } else { // 退整体
                // 经验值体系已停用
                $orderParam['experience'] = 0;

                // 减去订单赠送积分
                if ($orderInfo['integral'] > 0 && $orderInfo['status'] == 6) {
                    event('DecIntegral', $orderInfo);
                    $orderParam['integral'] = 0; // 把赠送的积分值全部清空
                }

                // 返还抵扣的积分
                if ($orderInfo['integral_discount'] > 0) {
                    event('IncIntegral', [
                        'integral' => $refundInfo['refund_integral'],
                        'user_id' => $refundInfo['user_id'],
                        'id' => $refundInfo['id'],
                        'order_no' => $refundInfo['order_no']
                    ]);
                }

                $res = $orderModel->updateById($orderParam, $refundInfo['order_id']);
                if ($res['code'] != 0) {
                    throw new Exception($res['msg']);
                }

                // 如果全部关闭 -- 订单更新后在检测
                if ($orderClose) {
                    $this->changeStatusAndUpdateCoupon($orderInfo);
                }

                // 更新退款详情（写回 sp_order.details JSON）
                $orderDetailList = $this->getOrderItems($refundInfo['order_id']);
                $detailCount = count($orderDetailList);

                $newDetails = [];
                foreach ($orderDetailList as $key => $vo) {
                    // 仅有一个种类的商品
                    if ($detailCount == 1) {
                        $refundedPrice = $param['refund_price'];
                    } else {
                        // 如果是最后一个
                        if (($key + 1) == $detailCount) {
                            $refundedPrice = $vo['price'] * $vo['cart_num'] - $vo['coupon_amount'] - $vo['vip_discount'] + $orderInfo['pay_postage'];
                        } else {
                            $refundedPrice = $vo['price'] * $vo['cart_num'] - $vo['coupon_amount'] - $vo['vip_discount'];
                        }
                    }

                    $vo['refunded_price'] = $refundedPrice;
                    $vo['refunded_num'] = $vo['cart_num'];
                    $newDetails[] = $vo->toArray();
                }
                $this->saveOrderItems($refundInfo['order_id'], $newDetails);
            }

            // 记录支付记录
            $orderPayLogModel = new OrderPayLog();
            $res = $orderPayLogModel->insertOne([
                'order_id' => $refundInfo['order_id'],
                'seller_id' => $this->sellerBase['seller_id'],
                'pay_way' => $orderInfo['pay_way'],
                'pay_order_no' => $orderInfo['pay_order_no'],
                'status' => $orderClose ? 3 : 4,
                'create_time' => now()
            ]);
            if ($res['code'] != 0) {
                throw new Exception($res['msg']);
            }

            // 原路退回金额
            if ($param['refund_price'] > 0) {
                $payId2Way = config('pay.pay_id_type');
                $provider = new PayProvider($payId2Way[$orderInfo['pay_way']]);
                $payPrice = $orderInfo['pay_price'];
                if ($orderInfo['pid'] != 0) {
                    $payPrice = $orderModel->where('id', $orderInfo['pid'])->find()->pay_price;
                }

                $res = $provider->getStrategy()->refund([
                    'order_no' => $orderInfo['pay_order_no'],
                    'refund_order_no' => $refundInfo['refund_order_no'],
                    'pay_price' => $payPrice,
                    'refund_price' => $param['refund_price'],
                    'user_id' => $orderInfo['user_id']
                ]);
                if ($res['code'] != 0) {
                    throw new Exception($res['msg']);
                }
            }

            $refundModel->updateById([
                'third_return_msg' => json_encode($res['data'])
            ], $refundInfo['id']);

            // 退还库存
            $this->giveBackSaleAndStore($refundInfo, $orderInfo);

            // 处理退款后事件
            event('AfterCancel', [
                'id' => $refundInfo['id'],
                'order_id' => $refundInfo['order_id'],
                'user_id' => $orderInfo['user_id'],
                'order_close' => $orderClose
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error($e);
            return dataReturn(-10, $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '操作成功', $res['data']);
    }

    /**
     * 记录订单状态并且更新优惠券状态
     * @param $orderInfo
     */
    private function changeStatusAndUpdateCoupon($orderInfo)
    {
        // 维护状态变更日志
        $orderStatusModel = new OrderStatusChange();
        $orderStatusModel->insert([
            'order_id' => $orderInfo['id'],
            'original_status' => $orderInfo['status'],
            'new_status' => 8,
            'msg' => '订单退款',
            'create_time' => now()
        ]);

        // 店铺券退还
        if ($orderInfo['coupon_amount'] > 0) {
            event('CouponCancel', ['order_id' => $orderInfo['id']]);
        }

        // 平台券退还
        if ($orderInfo['platform_coupon_amount'] > 0) {
            event('PlatformCouponCancel', ['order_id' => $orderInfo['id']]);
        }

        // 整单退款时退回运费券
        if (!empty($orderInfo['freight_snapshot'])) {
            $snapshot = is_array($orderInfo['freight_snapshot']) ? $orderInfo['freight_snapshot'] : json_decode($orderInfo['freight_snapshot'], true);
            if (!empty($snapshot['coupon']['code'])) {
                event('FreightCouponCancel', [
                    'order_id' => $orderInfo['original_id'] ?? $orderInfo['id'],
                    'coupon' => $snapshot['coupon']['code']
                ]);
            }
        }
    }

    /**
     * 拆单
     * @param $orderInfo
     * @param $refundInfo
     * @return array
     */
    private function splitOrder($orderInfo, $refundInfo): array
    {
        try {
            // 原订单所有的子订单数据（sp_order.details JSON）
            $detailList = $this->getOrderItems($orderInfo['id']);

            // 设置父订单（原订单）pid 为 -1,则可个关闭
            $orderModel = new Order();
            $res = $orderModel->updateById([
                'pid' => -1,
                'refunded_price' => $refundInfo['refund_price'],
                'refunded_num' => $refundInfo['refund_num'],
                'refund_status' => 3,
                'update_time' => now()
            ], $orderInfo['id']);
            if ($res['code'] < 0) {
                return $res;
            }

            // 重新生成订单
            $this->rebuildOrder($orderInfo, $detailList, $refundInfo);
        } catch (\Exception $e) {
            return dataReturn(-11, $e->getMessage());
        }

        return dataReturn(0, '操作成功');
    }

    /**
     * 重新生成订单
     * @param $orderInfo
     * @param $detailList
     * @param $refundInfo
     * @return array
     * @throws DbException
     */
    private function rebuildOrder($orderInfo, $detailList, $refundInfo): array
    {
        $orderModel = new Order();

        // 退款总件数
        $applyRefundData = json_decode($refundInfo['apply_refund_data'], true)['order_num_data'];
        $detailId2Data = [];
        $totalRefundNum = 0;
        foreach ($applyRefundData as $vo) {
            $totalRefundNum += $vo['num'];
            $detailId2Data[$vo['order_detail_id']] = $vo['num'];
        }

        $totalRefundOrderPrice = 0; // 累计订单金额
        $totalRefundVipDiscount = 0; // 累计会员打折金额
        $totalRefundCouponAmount = 0; // 累计店铺券优惠金额
        $totalRefundPlatformCouponAmount = 0; // 累计平台券优惠金额
        $totalRefundIntegralDiscount = 0; // 累计积分抵扣金额
        $totalRefundSettleAmount = 0; // 累计结算金额
        $newOrderDetail = []; // 新订单详情
        $refundOrderDetail = []; // 退款订单详情
        foreach ($detailList as $vo) {

            $id = intval($vo['id']);
            $arr = $vo->toArray();
            if (isset($detailId2Data[$id])) {

                $totalRefundOrderPrice += $arr['price'] * $detailId2Data[$id];

                // 全退了
                if ($arr['cart_num'] == $detailId2Data[$id]) {
                    $arr['refunded_flag'] = 2;
                    $arr['refunded_num'] = $arr['cart_num'];
                    $arr['refunded_price'] = $arr['price'] * $arr['cart_num'] - $arr['coupon_amount']
                        - $arr['platform_coupon_amount'] - $arr['vip_discount'];
                    $refundOrderDetail[] = $arr;
                    $totalRefundVipDiscount += $arr['vip_discount'];
                    $totalRefundCouponAmount += $arr['coupon_amount'];
                    $totalRefundPlatformCouponAmount += $arr['platform_coupon_amount'];
                    $totalRefundIntegralDiscount += $arr['integral_discount'];
                    $totalRefundSettleAmount += $arr['settle_amount'];
                } else { // 若未全退

                    $percent = ($arr['cart_num'] - $detailId2Data[$id]) / $arr['cart_num'];
                    $refundVipDiscount = round($percent * $arr['vip_discount'], 2);
                    $refundCouponAmount = round($percent * $arr['coupon_amount'], 2);
                    $refundPlatformCouponAmount = round($percent * $arr['platform_coupon_amount'], 2);
                    $refundIntegralDiscount = round($percent * $arr['integral_discount'], 2);
                    $refundSettleAmount = round($percent * $arr['settle_amount'], 2);

                    $totalRefundVipDiscount += $refundVipDiscount;
                    $totalRefundCouponAmount += $refundCouponAmount;
                    $totalRefundPlatformCouponAmount += $refundPlatformCouponAmount;
                    $totalRefundIntegralDiscount += $refundIntegralDiscount;
                    $totalRefundSettleAmount += $refundSettleAmount;

                    // 退款订单详情
                    $refundData = $arr;
                    $refundData['cart_num'] = $detailId2Data[$id];
                    $refundData['coupon_amount'] = $refundCouponAmount;
                    $refundData['platform_coupon_amount'] = $refundPlatformCouponAmount;
                    $refundData['vip_discount'] = $refundVipDiscount;
                    $refundData['integral_discount'] = $refundIntegralDiscount;
                    $refundData['refunded_flag'] = 2;
                    $refundData['refunded_price'] = $arr['price'] * $detailId2Data[$id] - $refundCouponAmount -
                        $refundPlatformCouponAmount - $refundVipDiscount;
                    $refundData['refunded_num'] = $detailId2Data[$id];
                    $refundData['settle_amount'] = $refundSettleAmount;
                    $refundOrderDetail[] = $refundData;

                    // 剩下的订单详情
                    $newData = $arr;
                    $newData['cart_num'] = $arr['cart_num'] - $detailId2Data[$id];
                    $newData['coupon_amount'] = $arr['coupon_amount'] - $refundCouponAmount;
                    $newData['platform_coupon_amount'] = $arr['platform_coupon_amount'] - $refundPlatformCouponAmount;
                    $newData['vip_discount'] = $arr['vip_discount'] - $refundVipDiscount;
                    $newData['integral_discount'] = $arr['integral_discount'] - $refundIntegralDiscount;
                    $newData['refunded_flag'] = 1;
                    $newData['refunded_price'] = 0;
                    $newData['refunded_num'] = 0;
                    $newData['settle_amount'] = $arr['settle_amount'] - $refundSettleAmount;
                    $newOrderDetail[] = $newData;
                }
            } else {
                $newOrderDetail[] = $arr;
            }
        }

        // 累计支付金额
        $totalRefundPayPrice = $totalRefundOrderPrice - $totalRefundVipDiscount - $totalRefundCouponAmount
            - $totalRefundPlatformCouponAmount - $totalRefundIntegralDiscount;

        // 记录两笔订单（明细/地址以 JSON 合并在订单行上）
        $rawAddress = $orderInfo->getData('address');

        // 退款订单
        $refundSubOrder = $orderInfo->getData();
        unset($refundSubOrder['id']);
        $refundSubOrder['pid'] = $orderInfo->id;
        $refundSubOrder['order_no'] = makeOrderNo('D');
        $refundSubOrder['total_num'] = $totalRefundNum;
        $refundSubOrder['order_price'] = $totalRefundOrderPrice;
        $refundSubOrder['pay_price'] = $totalRefundPayPrice;
        $refundSubOrder['vip_discount'] = $totalRefundVipDiscount;
        $refundSubOrder['coupon_amount'] = $totalRefundCouponAmount;
        $refundSubOrder['platform_coupon_amount'] = $totalRefundPlatformCouponAmount;
        $refundSubOrder['integral_discount'] = $totalRefundIntegralDiscount;
        $refundSubOrder['postage'] = 0; // 不全退，不退邮费
        $refundSubOrder['pay_postage'] = 0;
        $refundSubOrder['refund_status'] = 3;
        $refundSubOrder['pay_status'] = 3;
        $refundSubOrder['status'] = 8;
        $refundSubOrder['refunded_price'] = $totalRefundPayPrice;
        $refundSubOrder['refunded_num'] = $totalRefundNum;
        $refundSubOrder['settle_amount'] = $totalRefundSettleAmount;
        $refundSubOrder['create_time'] = now();
        $refundSubOrder['details'] = '[]';
        $refundSubOrder['address'] = $rawAddress;
        $refundOrderId = $orderModel->insertGetId($refundSubOrder);

        foreach ($refundOrderDetail as $key => $vo) {
            $refundOrderDetail[$key]['id'] = $refundOrderId * 100 + ($key + 1);
        }
        $this->saveOrderItems($refundOrderId, $refundOrderDetail);

        // 新订单
        $newSubOrder = $orderInfo->getData();
        unset($newSubOrder['id']);
        $newSubOrder['pid'] = $orderInfo->id;
        $newSubOrder['order_no'] = makeOrderNo('D');
        $newSubOrder['total_num'] = $orderInfo->total_num - $totalRefundNum;
        $newSubOrder['order_price'] = $orderInfo->order_price - $totalRefundOrderPrice;
        $newSubOrder['pay_price'] = $orderInfo->pay_price - $totalRefundPayPrice;
        $newSubOrder['vip_discount'] = $orderInfo->vip_discount - $totalRefundVipDiscount;
        $newSubOrder['coupon_amount'] = $orderInfo->coupon_amount - $totalRefundCouponAmount;
        $newSubOrder['platform_coupon_amount'] = $orderInfo->platform_coupon_amount - $totalRefundPlatformCouponAmount;
        $newSubOrder['integral_discount'] = $orderInfo->integral_discount - $totalRefundIntegralDiscount;
        $newSubOrder['refund_status'] = 1;
        $newSubOrder['settle_amount'] = $orderInfo->settle_amount - $totalRefundSettleAmount;
        $newSubOrder['create_time'] = now();
        $newSubOrder['details'] = '[]';
        $newSubOrder['address'] = $rawAddress;
        $newOrderId = $orderModel->insertGetId($newSubOrder);

        foreach ($newOrderDetail as $key => $vo) {
            $newOrderDetail[$key]['id'] = $newOrderId * 100 + ($key + 1);
        }
        $this->saveOrderItems($newOrderId, $newOrderDetail);

        // 将原退款申请，绑定到已经退款的订单上
        $this->orderRefundModel->where('id', $refundInfo->id)->update([
            'order_id' => $refundOrderId
        ]);

        // 将优惠券绑定到新的订单上
        if ($orderInfo['coupon_amount'] > 0) {
            (new CouponReceiveLog())->where('order_id', $orderInfo->id)
                ->where('type', 1)->update([
                'order_id' => $newOrderId
            ]);
        }

        // 减去订单赠送积分
        if ($orderInfo['status'] == 6) {
            event('DecIntegral', [
                'user_id' => $orderInfo->user_id,
                'integral' => $totalRefundIntegralDiscount,
                'id' => $orderInfo->id,
                'order_no' => $orderInfo->order_no
            ]);
        }

        // 返还抵扣的积分
        if ($refundInfo['refund_integral'] > 0) {
            event('IncIntegral', [
                'integral' => $refundInfo['refund_integral'],
                'user_id' => $refundInfo['user_id'],
                'id' => $refundInfo['id'],
                'order_no' => $refundInfo['order_no']
            ]);
        }

        return dataReturn(0, '订单重建成功', $newOrderId);
    }

    /**
     * 重新计算会员等级
     * @param $orderParam
     * @param $experience
     */
    private function calcUserVip($orderParam, $experience)
    {
        // 记录变更日志
        $userExperienceModel = new UserExperienceLog();
        $userExperienceModel->insertOne([
            'user_id' => $orderParam['user_id'],
            'experience' => 0 - $orderParam['experience'],
            'order_id' => $orderParam['id'],
            'order_code' => $orderParam['order_no'],
            'remark' => '退款收回',
            'create_time' => now()
        ]);

        // 等级梯度（用户等级功能已下线，空数组兼容）
        $userLevelInfo = [];

        // 用户基础信息
        $userModel = new User();
        $userInfo = $userModel->findOne([
            'id' => $orderParam['user_id']
        ], 'experience,vip_level')['data'];

        // 计算此次后的等级
        $nowExperience = $userInfo['experience'] - $experience;
        $nowExperience = ($nowExperience < 0) ? 0 : $nowExperience;
        $level = 0;
        foreach ($userLevelInfo as $vo) {
            if ($nowExperience > $vo['experience']) {
                $level = $vo['level'];
            }
        }

        $userModel = new User();
        if ($level < $userInfo['vip_level']) { // 如果等级下降
            $param = [
                'experience' => $nowExperience,
                'vip_level' => $level
            ];
        } else {
            $param = [
                'experience' => $nowExperience
            ];
        }

        $userModel->updateById($param, $orderParam['user_id']);
    }
}