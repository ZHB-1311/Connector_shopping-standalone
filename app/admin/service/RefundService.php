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
namespace app\admin\service;

use app\common\model\order\Order;
use app\common\model\order\OrderOriginal;
use app\common\model\order\OrderPayLog;
use app\common\model\order\OrderRefund;
use app\common\model\order\OrderStatusChange;
use app\common\model\user\User;
use app\common\model\user\UserExperienceLog;
use app\common\model\user\UserLevel;
use app\common\traits\OrderTrait;
use app\common\traits\OrderItemsHelper;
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
    use OrderItemsHelper;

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

        $where = [];
        if (!empty($status)) {
            $where[] = ['status', '=', $status];
        }

        if (!empty($param['user_id'])) {
            $where[] = ['user_id', '=', $param['user_id']];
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

        $orderRefundModel = new OrderRefund();
        $orderList = $orderRefundModel->where($where)->order('id desc')->paginate($limit)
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
        $orderList['unCheck'] = $orderRefundModel->where('status', 1)->count('id');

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
        $info = $orderModel->with(['user'])->where('id', $orderId)->find()->toArray();
        $info['detail'] = array_map(function ($vo) {
            return $vo instanceof \app\common\model\order\OrderItem ? $vo->toArray() : (array)$vo;
        }, $info['detail'] ?? []);

        // 退款信息
        $refundOrderModel = new OrderRefund();
        $refundOrder = $refundOrderModel->findOne([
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
        $refundModel = new OrderRefund();
        $refundInfo = $refundModel->findOne([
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
            $refundModel->updateById([
                'step' => $refundInfo['step'] + 1,
                'update_time' => now()
            ], $param['id']);
        } else { // 不同意退款退货
            $refundModel->updateById([
                'status' => 3,
                'update_time' => now()
            ], $param['id']);
        }

        return dataReturn(0);
    }

    /**
     * 审核退款
     * @param array $param
     * @return array
     */
    public function checkRefundMoney(array $param): array
    {
        // 退款信息
        $refundModel = new OrderRefund();
        $refundInfo = $refundModel->findOne([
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
            $res = $this->agreeRefund($param, $refundInfo, $refundModel);
        } else { // 不同意退款
            $res = $this->denyRefund($param, $refundInfo, $refundModel);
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
     * 后台取消已支付订单并原路退款（待发货 / 待收货 / 部分发货）
     * 复用同意退款流程：生成整单退款单 → 调起原路退款 → 退还库存/销量/优惠券 → 订单置为已关闭
     * @param int $orderId
     * @param string $reason
     * @return array
     */
    public function cancelPaidOrder(int $orderId, string $reason = ''): array
    {
        // 参数校验
        if ($orderId <= 0) {
            return dataReturn(-1, '请选择要取消的订单');
        }

        $orderModel = new Order();
        // 查询订单（带出 details 等访问器）
        $orderInfo = $orderModel->findOne([
            ['id', '=', $orderId]
        ])['data'] ?? [];
        // findOne 返回的是 Order 模型对象，后续运费退款服务强类型要求 array，统一转成数组
        if (!empty($orderInfo) && is_object($orderInfo)) {
            $orderInfo = $orderInfo->toArray();
        }
        // 订单不存在直接返回
        if (empty($orderInfo)) {
            return dataReturn(-1, '订单不存在');
        }
        // 已删除订单不允许再操作
        if (intval($orderInfo['is_del']) === 2) {
            return dataReturn(-1, '订单已删除，无法取消');
        }
        // 只有已支付（pay_status=2）的订单才能原路退款；已退款/部分退款/待支付都不行
        if (intval($orderInfo['pay_status']) !== 2) {
            return dataReturn(-1, '仅已支付订单支持取消退款');
        }
        // 只允许在待发货(3) / 待收货(4) / 部分发货(5) 期间取消；交易完成(6)、已关闭(8)等状态不可取消
        if (!in_array(intval($orderInfo['status']), [3, 4, 5], true)) {
            $statusText = config('order.order_status')[$orderInfo['status']] ?? $orderInfo['status'];
            return dataReturn(-1, '当前状态（' . $statusText . '）不支持取消退款');
        }
        // 有进行中的退款申请时先走退款管理处理，避免重复退款
        $pendingRefund = (new OrderRefund())->where('order_id', $orderId)->where('status', 1)->find();
        if (!empty($pendingRefund)) {
            return dataReturn(-1, '该订单有进行中的退款申请，请先在退款管理中处理');
        }
        // 用户在退款申请中（refund_status=2）也不允许直接取消
        if (intval($orderInfo['refund_status']) === 2) {
            return dataReturn(-1, '该订单正在退款审批中，无法重复取消');
        }

        // 取订单商品明细，用于构造整单退款的 apply_refund_data
        $orderItems = $this->getOrderItems($orderId);
        // 没有明细属于脏数据，拒绝退款避免金额对不上
        if (empty($orderItems)) {
            return dataReturn(-1, '订单商品明细为空，无法退款');
        }
        // 构造 order_num_data：每行明细全部数量都要退还
        $orderNumData = [];
        // 退回数量小计（兜底用）
        $refundNum = 0;
        foreach ($orderItems as $vo) {
            // 明细数量
            $num = intval($vo['cart_num'] ?? 0);
            // 非正数跳过
            if ($num <= 0) {
                continue;
            }
            // 记录明细 id 与数量，giveBackSaleAndStore 依赖这个结构回滚库存
            $orderNumData[] = [
                'order_detail_id' => intval($vo['id']),
                'num' => $num
            ];
            // 累加数量
            $refundNum += $num;
        }
        // 明细里都没有数量时兜底用订单总数量
        if (!empty($orderNumData)) {
            $refundNum = intval($orderInfo['total_num']) > 0 ? intval($orderInfo['total_num']) : $refundNum;
        }

        // 取用户昵称填退款单
        $userName = (new User())->where('id', $orderInfo['user_id'])->value('nickname') ?: '';
        // 取消原因默认文案
        $cancelReason = trim($reason) !== '' ? trim($reason) : '后台取消订单退款';
        // 整单退款金额（含运费，口径与退款管理一致）
        $refundPrice = \app\common\service\FreightRefundService::wholeOrderRefund($orderInfo);

        // 生成整单退款记录（refund_way=1 整单退），后续交给 agreeRefund 原路退款
        $refundModel = new OrderRefund();
        $insertRes = $refundModel->insertOne([
            'order_id' => $orderId,
            'seller_id' => $orderInfo['seller_id'] ?? 0,
            'order_no' => $orderInfo['order_no'],
            'refund_order_no' => makeOrderNo('T'),
            'user_id' => $orderInfo['user_id'],
            'user_name' => $userName,
            'step' => 2,
            'refund_type' => 1,
            'refund_way' => 1,
            'refund_price' => $refundPrice,
            'refund_num' => $refundNum,
            'apply_refund_reason' => $cancelReason,
            'refund_img' => '',
            'apply_refund_data' => json_encode(['order_num_data' => $orderNumData]),
            'remark' => $cancelReason,
            'status' => 1,
            'create_time' => now()
        ]);
        // 建单失败直接返回
        if (($insertRes['code'] ?? -1) != 0) {
            return dataReturn(-1, $insertRes['msg'] ?? '创建退款单失败');
        }

        // 读取刚生成的退款单，交同意退款流程执行实际退款
        $refundInfo = $refundModel->findOne([
            ['id', '=', $insertRes['data']]
        ])['data'] ?? [];
        // 读不到说明数据异常
        if (empty($refundInfo)) {
            return dataReturn(-1, '退款单创建异常');
        }

        // 标记订单进入退款审批中，避免并发重复点击
        $orderModel->updateById([
            'refund_status' => 2,
            'update_time' => now()
        ], $orderId);

        // 走同意退款：整单原路退款、退回库存/优惠券、订单状态置为已关闭(8)、pay_status=3
        $agreeRes = $this->agreeRefund([
            'id' => $refundInfo['id'],
            'status' => 1
        ], $refundInfo, $refundModel);
        // 渠道退款失败时把订单 refund_status 还原，并把本次退款单置为已取消，避免卡在待审批无法再次取消
        if (($agreeRes['code'] ?? -1) != 0) {
            $orderModel->updateById([
                'refund_status' => 1,
                'update_time' => now()
            ], $orderId);
            $refundModel->updateById([
                'status' => 4,
                'remark' => ($refundInfo['remark'] ?? '') . '（退款失败，自动取消）',
                'update_time' => now()
            ], $refundInfo['id']);
        }

        return $agreeRes;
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
            ['id', '=', $refundInfo['order_id']]
        ])['data'];
        // findOne 返回的是 Order 模型对象，后续运费退款服务强类型要求 array，统一转成数组
        if (!empty($orderInfo) && is_object($orderInfo)) {
            $orderInfo = $orderInfo->toArray();
        }

        // 口径兜底：整单退必须退实付全额（含 pay_postage）；部分退只退商品金额、运费不退
        if ($refundInfo['refund_way'] == 1) {
            $param['refund_price'] = \app\common\service\FreightRefundService::wholeOrderRefund($orderInfo);
            $param['refund_freight'] = \app\common\service\FreightRefundService::refundedPostage($orderInfo, 1);
        } else {
            $param['refund_price'] = $refundInfo['refund_price'];
            $param['refund_freight'] = 0;
        }

        $orderClose = false;
        if ($refundInfo['refund_way'] == 1) { // 整单退
            $orderClose = true;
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
                // $orderParam['pay_price'] = 0;
                $this->changeStatusAndUpdateCoupon($orderInfo);
            }

            // 如果是部分退款
            if ($refundInfo['refund_way'] == 2) {
                // 开始拆单
                $res = $this->splitOrder($orderInfo, $refundInfo);
                if ($res['code'] != 0) {
                    throw new Exception($res['msg']);
                }
            } else { // 退整体
                // $orderParam['pay_price'] = $orderInfo['pay_price'] - $param['refund_price'];
                // 经验值体系已停用
                $orderParam['experience'] = 0;

                // 减去订单赠送积分
                if ($orderInfo['integral'] > 0 && $orderInfo['status'] == 6) {
                    if (hasInstalled('integral')) {
                        event('DecIntegral', $orderInfo);
                    }
                    $orderParam['integral'] = 0; // 把赠送的积分值全部清空
                }

                $res = $orderModel->updateById($orderParam, $refundInfo['order_id']);
                if ($res['code'] != 0) {
                    throw new Exception($res['msg']);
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
                            $refundedPrice = $vo['price'] * $vo['cart_num'] - $vo['coupon_amount'] - $vo['vip_discount'] + ($orderInfo['pay_postage'] ?? 0);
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
                // 原始支付金额
                $payPrice = (new OrderOriginal())->where('id', $orderInfo['original_id'])->value('pay_price');

                $payId2Way = config('pay.pay_id_type');
                
                
                $provider = new PayProvider($payId2Way[$orderInfo['pay_way']]);
     
                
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

            // 记录本次退款金额（退款模型已有 refund_price，便于对账）
            $refundModel->updateById([
                'refund_price' => $param['refund_price'],
                'update_time' => now(),
            ], $refundInfo['id']);

            // 记录渠道返回（退款可能为 0 元时不经过上面的支付调用，$res 可能未定义）
            $refundModel->updateById([
                'third_return_msg' => json_encode($res['data'] ?? ''),
                'update_time' => now()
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

        $couponInstalled = hasInstalled('coupon');
        // 如果存在消耗的优惠券，则退回优惠券 TODO V1.1.3改造事件机制
        if ($couponInstalled) {
            event('CouponCancel', ['order_id' => $orderInfo['id']]);
        }

        // 整单退款时退回运费券（记录订单在 original 维度，这里传订单 id）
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
        $orderRefundModel = new OrderRefund();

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
        $totalRefundCouponAmount = 0; // 累计优惠券优惠金额
        $totalRefundIntegralDiscount = 0; // 累计积分抵扣金额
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
                    $arr['refunded_price'] = $arr['price'] * $arr['cart_num'] - $arr['coupon_amount'] - $arr['vip_discount'];
                    $refundOrderDetail[] = $arr;
                    $totalRefundVipDiscount += $arr['vip_discount'];
                    $totalRefundCouponAmount += $arr['coupon_amount'];
                    $totalRefundIntegralDiscount += $arr['integral_discount'];
                } else { // 若未全退

                    $percent = ($arr['cart_num'] - $detailId2Data[$id]) / $arr['cart_num'];
                    $refundVipDiscount = round($percent * $arr['vip_discount'], 2);
                    $refundCouponAmount = round($percent * $arr['coupon_amount'], 2);
                    $refundIntegralDiscount = round($percent * $arr['integral_discount'], 2);

                    $totalRefundVipDiscount += $refundVipDiscount;
                    $totalRefundCouponAmount += $refundCouponAmount;
                    $totalRefundIntegralDiscount += $refundIntegralDiscount;

                    // 退款订单详情
                    $refundData = $arr;
                    $refundData['cart_num'] = $detailId2Data[$id];
                    $refundData['coupon_amount'] = $refundCouponAmount;
                    $refundData['vip_discount'] = $refundVipDiscount;
                    $refundData['integral_discount'] = $refundIntegralDiscount;
                    $refundData['refunded_flag'] = 2;
                    $refundData['refunded_price'] = $arr['price'] * $detailId2Data[$id] - $refundCouponAmount - $refundVipDiscount;
                    $refundData['refunded_num'] = $detailId2Data[$id];
                    $refundOrderDetail[] = $refundData;

                    // 剩下的订单详情
                    $newData = $arr;
                    $newData['cart_num'] = $arr['cart_num'] - $detailId2Data[$id];
                    $newData['coupon_amount'] = $arr['coupon_amount'] - $refundCouponAmount;
                    $newData['vip_discount'] = $arr['vip_discount'] - $refundVipDiscount;
                    $newData['integral_discount'] = $arr['integral_discount'] - $refundIntegralDiscount;
                    $newData['refunded_flag'] = 1;
                    $newData['refunded_price'] = 0;
                    $newData['refunded_num'] = 0;
                    $newOrderDetail[] = $newData;
                }
            } else {
                $newOrderDetail[] = $arr;
            }
        }

        // 累计支付金额
        $totalRefundPayPrice = $totalRefundOrderPrice - $totalRefundVipDiscount - $totalRefundCouponAmount - $totalRefundIntegralDiscount;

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
        $refundSubOrder['integral_discount'] = $totalRefundIntegralDiscount;
        $refundSubOrder['postage'] = 0; // 不全退，不退邮费
        $refundSubOrder['pay_postage'] = 0;
        $refundSubOrder['refund_status'] = 3;
        $refundSubOrder['pay_status'] = 3;
        $refundSubOrder['status'] = 8;
        $refundSubOrder['refunded_price'] = $totalRefundPayPrice;
        $refundSubOrder['refunded_num'] = $totalRefundNum;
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
        $newSubOrder['integral_discount'] = $orderInfo->integral_discount - $totalRefundIntegralDiscount;
        $newSubOrder['refund_status'] = 1;
        $newSubOrder['create_time'] = now();
        $newSubOrder['details'] = '[]';
        $newSubOrder['address'] = $rawAddress;
        $newOrderId = $orderModel->insertGetId($newSubOrder);

        foreach ($newOrderDetail as $key => $vo) {
            $newOrderDetail[$key]['id'] = $newOrderId * 100 + ($key + 1);
        }
        $this->saveOrderItems($newOrderId, $newOrderDetail);

        // 将原退款申请，绑定到已经退款的订单上
        $orderRefundModel->where('id', $refundInfo->id)->update([
            'order_id' => $refundOrderId
        ]);

        // 记录退还的积分
        if (hasInstalled('integral')) {
            event('DecIntegral', [
                'user_id' => $orderInfo->user_id,
                'integral' => $totalRefundIntegralDiscount,
                'id' => $orderInfo->id,
                'order_no' => $orderInfo->order_no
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