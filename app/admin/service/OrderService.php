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

use app\common\model\goods\Goods;
use app\common\model\order\Order;
use app\common\model\order\OrderExpress;
use app\common\model\order\OrderRefund;
use app\common\model\order\OrderStatusChange;
use app\common\model\system\SetExpress;
use app\common\model\user\User;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;
use think\facade\Log;
use think\Model;
use app\common\traits\OrderItemsHelper;

class OrderService
{
    use OrderItemsHelper;

    protected $orderModel;


    public function __construct()
    {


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

        $orderModel = new Order();
        $config = config('order');
        $payStatus = $config['pay_status'];
        $payWay = $config['pay_way'];
        $orderStatus = $config['order_status'];
        $orderType = $config['order_type'];

        // 每页条数兜底，缺参时 paginate(null) 会 500
        $limit = intval($param['limit'] ?? 20) ?: 20;

        // 先分页取当页订单（不预载 user/sellerInfo 关联，下面统一批量补，
        // 避免 with() 再叠两条 IN 查询之外还有 N 次软删除判定）
        $paginate = $orderModel->with(['user', 'sellerInfo'])->where($where)->order('id desc')->paginate($limit);
        $rows = $paginate->items();

        // 当页订单 id，后续所有批量查询共用一份
        $orderIdList = array_map(function ($item) {
            return intval($item->id);
        }, $rows);

        // 当页所有商品 id 去重后一次性查 sku：原实现每行每件商品都 findOne，100 行会打 200+ 次查询
        $goodsIds = [];
        foreach ($rows as $item) {
            foreach ($item->detail as $vo) {
                $goodsIds[] = intval($vo['goods_id']);
            }
        }
        $goodsIds = array_values(array_unique(array_filter($goodsIds)));

        // goodsId => sku，一次查出所有商品的料号
        $skuMap = [];
        if (!empty($goodsIds)) {
            $skuList = (new Goods())->whereIn('id', $goodsIds)->column('sku', 'id');
            $skuMap = $skuList;
        }

        // 收货人信息直接来自当页订单的 address JSON 列（sp_order_address 表已废弃），
        // 不再额外查库；只把 address 从列表行里去掉，避免和详情里的 address 重复传输
        foreach ($rows as $item) {
            // address 访问器已把 JSON 解成数组，null 表示没地址，兜底空数组
            $addrInfo = $item->address ?: [];
            $item->pay_status = $payStatus[$item->pay_status] ?? $item->pay_status;
            $item->pay_way = $payWay[$item->pay_way] ?? $item->pay_way;
            $item->status_txt = $orderStatus[$item->status] ?? $item->status;
            $item->refunded_price = 0;
            $details = $item->detail;
            foreach ($details as $key => $vo) {
                // 料号来自批量查询结果，查不到时给空串，前端统一显示 '-'
                $vo['sku'] = $skuMap[intval($vo['goods_id'])] ?? '';
                $item->refunded_price += $vo['refunded_price'];
                $details[$key] = $vo;
            }
            $item->detail = $details;
            // ctype=1 是供应产品订单，类型文案固定取「供应订单」
            if ($item->ctype == 1) {
                $item->order_txt = $orderType[5];
            } else {
                $item->order_txt = $orderType[$item->type] ?? '';
            }
            // 收货人扁平到行上，前端表格直接显示、也能看出是不是同一客户
            $item->receiver_name = $addrInfo['user_name'] ?? '';
            $item->receiver_phone = $addrInfo['phone'] ?? '';
            $item->receiver_area = ($addrInfo['province'] ?? '') . ($addrInfo['city'] ?? '') . ($addrInfo['county'] ?? '');
        }

        $refundModel = new OrderRefund();
        $finalList = [];
        if (!empty($orderIdList)) {
            $refundList = $refundModel->getAllList([
                ['order_id', 'in', $orderIdList],
                ['status', '=', 1]
            ], 'id,order_id,user_id,status,refund_type')['data'];

            // 只取最新的状态
            foreach ($refundList as $vo) {
                if (!isset($finalList[$vo['order_id']])) {
                    $finalList[$vo['order_id']] = $vo->toArray();
                }
            }
        }

        foreach ($rows as $item) {
            $item->refund_status = 0;
            if (isset($finalList[$item->id])) {
                // 退款单 id 要取退款记录的 id，不能误填成订单 id，否则审核接口查不到退款单
                $item->refund_id = $finalList[$item->id]['id'];
                $item->refund_status = $finalList[$item->id]['status'];
                $item->refund_type = $finalList[$item->id]['refund_type'];
            }
        }

        // 组装返回：rows 当页数据 + total 总数 + unDelivery 待发货总数
        // 原实现漏了 total，前端读不到总数，分页组件永远只有 1 页
        return dataReturn(0, 'success', [
            'list' => $rows,
            'rows' => $rows,
            'total' => $paginate->total(),
            'current_page' => $paginate->currentPage(),
            'per_page' => $paginate->listRows(),
            'unDelivery' => $orderModel->where('pid', '<>', -1)->where('status', 3)->count('id')
        ]);
    }

    /**
     * 订单概览统计
     * 一次聚合返回「各状态单数 + 金额」与「今日/本月成交」，供列表页顶部 KPI 卡与状态页签徽标使用；
     * 只统计主单（pid=0）且未删除，金额取实付 pay_price，与对账口径一致。
     * @param array $param 与列表相同的筛选条件（日期、商户、来源等），页签徽标不带 status
     * @return array
     */
    public function getSummary(array $param): array
    {
        // 概览用独立的 where：不带 status，否则各状态计数只会剩当前状态
        $summaryParam = $param;
        unset($summaryParam['status'], $summaryParam['pay_status'], $summaryParam['pay_way']);
        $where = $this->buildWhere($summaryParam);
        // 概览只关心主单，拆单产生的子单（pid>0）会在父单里重复计金额
        $where[] = ['pid', '=', 0];

        // 按状态分组的单数与实付金额
        $groupRows = Db::name('order')->where($where)
            ->fieldRaw('status, COUNT(*) AS cnt, SUM(pay_price) AS amount')
            ->group('status')->select()->toArray();

        // 状态 => [单数, 金额]，默认全 0 方便前端直接取值
        $byStatus = [];
        foreach (config('order.order_status') as $status => $text) {
            $byStatus[$status] = ['count' => 0, 'amount' => 0.0, 'text' => $text];
        }
        // 总单数 / 总实付
        $totalCount = 0;
        $totalAmount = 0.0;
        foreach ($groupRows as $row) {
            $status = intval($row['status']);
            if (!isset($byStatus[$status])) {
                continue;
            }
            $byStatus[$status]['count'] = intval($row['cnt']);
            $byStatus[$status]['amount'] = round(floatval($row['amount']), 2);
            $totalCount += intval($row['cnt']);
            $totalAmount += floatval($row['amount']);
        }

        // 今日 / 本月成交：固定以当前时间为准，不受页面日期筛选影响，方便运营看当天进度
        $todayStart = date('Y-m-d 00:00:00');
        $monthStart = date('Y-m-01 00:00:00');
        // 成交口径 = 已支付（pay_status=2）且未删除的主单
        $dealBase = [
            ['pid', '=', 0],
            ['is_del', '!=', 2],
            ['pay_status', '=', 2]
        ];
        $todayRow = Db::name('order')->where($dealBase)
            ->where('pay_time', '>=', $todayStart)
            ->fieldRaw('COUNT(*) AS cnt, SUM(pay_price) AS amount')->find();
        $monthRow = Db::name('order')->where($dealBase)
            ->where('pay_time', '>=', $monthStart)
            ->fieldRaw('COUNT(*) AS cnt, SUM(pay_price) AS amount')->find();

        // 退款中订单数：存在待审批（status=1）退款申请的单子
        $refundingCount = Db::name('order_refund')->where('status', 1)
            ->whereIn('order_id', function ($query) use ($where) {
                // 子查询沿用列表筛选，让「退款中」跟当前筛选口径一致
                $query->name('order')->where($where)->field('id');
            })->count('DISTINCT order_id');

        return dataReturn(0, 'success', [
            'by_status' => $byStatus,
            'total_count' => $totalCount,
            'total_amount' => round($totalAmount, 2),
            'today' => [
                'count' => intval($todayRow['cnt'] ?? 0),
                'amount' => round(floatval($todayRow['amount'] ?? 0), 2)
            ],
            'month' => [
                'count' => intval($monthRow['cnt'] ?? 0),
                'amount' => round(floatval($monthRow['amount'] ?? 0), 2)
            ],
            'refunding_count' => intval($refundingCount),
            'unDelivery' => intval($byStatus[3]['count'] ?? 0)
        ]);
    }

    /**
     * 批量发货
     * 逐单复用 doExpress（各自事务、各自校验售后），单条失败不影响其余订单；
     * 返回成功/失败明细，前端据此展示「成功 N 单，失败 M 单」并列出失败原因。
     * @param array $param order_ids(逗号串或数组)、以及 delivery_code/delivery_name/delivery_no/type
     * @return array
     */
    public function batchExpress(array $param): array
    {
        // 兼容前端传数组或被字符串化的 "1,2,3"
        $ids = $param['order_ids'] ?? [];
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
        if (empty($ids)) {
            return dataReturn(-1, '请先选择要发货的订单');
        }
        // 一次最多 200 单，避免一键把整库待发货订单刷出去、也避免请求超时
        if (count($ids) > 200) {
            return dataReturn(-1, '单次最多批量发货 200 单，请分批操作');
        }

        // 成功 / 失败明细
        $success = [];
        $failed = [];
        foreach ($ids as $orderId) {
            $single = $param;
            $single['order_id'] = $orderId;
            // 批量只支持整单发货，拆单必须进单条发货弹窗逐件选择
            $single['split_order'] = 0;
            $res = $this->doExpress($single);
            if (intval($res['code']) === 0) {
                $success[] = $orderId;
            } else {
                $failed[] = ['order_id' => $orderId, 'msg' => $res['msg']];
            }
        }

        $msg = '成功 ' . count($success) . ' 单';
        if (!empty($failed)) {
            $msg .= '，失败 ' . count($failed) . ' 单';
        }

        return dataReturn(empty($success) ? -1 : 0, $msg, [
            'success' => $success,
            'failed' => $failed
        ]);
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



        $orderInfo = (new Order())->findOne([
            'id' => $orderId
        ])['data'];
        $firstItem = $orderInfo ? ($orderInfo->detail[0] ?? null) : null;
        $orderInfoArr = ['order_id' => $orderId, 'goods_id' => $firstItem ? $firstItem['goods_id'] : 0];
        $order = new Order();
        $ctype =  $order->where(['id'=>$orderId])->value('ctype');

        if(isset($ctype) && $ctype  == 1 ){  //供应产品
            $goodsInfo['type'] =1;
        }else{

            $goodsModel = new Goods();

            $goodsInfo = $goodsModel->findOne([
                'id' => $orderInfoArr['goods_id']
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

            $orderModel = new Order();
            $orderInfo = $orderModel->findOne([
                'id' => $param['order_id'],
                'status' => 4,
                'is_del' => 1
            ], 'id')['data'];
            if (empty($orderInfo)) {
                return dataReturn(-3, "该订单未发货，不可操作。");
            }

            $orderModel->updateById([
                'delivery_name' => $param['delivery_name'],
                'delivery_code' => $param['delivery_code'],
                'delivery_no' => $param['delivery_no'],
                'update_time' => now()
            ], $param['order_id']);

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
        $orderModel = new Order();
        $orderEntity = $orderModel->with(['user'])->where('id', $orderId)->find();
        if (empty($orderEntity)) {
            return dataReturn(-1, '订单不存在');
        }
        // ⚠ toArray() 只输出真实列，不带 getDetailAttr/getAddressAttr 访问器的产物：
        // 直接取 toArray() 会得到原始 details/address 字符串，前端 detail.info.detail 取到 undefined。
        // 这里先取访问器结果（OrderItem 数组），再补进数组。
        $detailItems = $orderEntity->detail;
        $info = $orderEntity->toArray();
        $info['detail'] = $detailItems;
        // 地址同理，供前端直接读 info.address.xxx
        $info['address'] = $orderEntity->address;



        // 商品是否有退款信息
        $refundMap = [
            'goods' => [],
            'price' => 0,
            'num' => 0
        ];
        $refundAmount = 0;
 $goodsModel = new Goods();
// 先把 OrderItem 对象统一转成数组：后面既要读 goods_id 又要回写 sku，混用对象/数组容易踩坑
$detailRows = array_map(function ($vo) {
    return is_object($vo) ? $vo->toArray() : (array)$vo;
}, $info['detail']);
// 一次查出本单所有商品 id 的 sku，避免逐件 findOne（原实现每件一次查询，且商品不存在时取 ['data']['sku'] 会报错）
$detailGoodsIds = array_values(array_unique(array_filter(array_map(function ($vo) {
    return intval($vo['goods_id'] ?? 0);
}, $detailRows))));
$detailSkuMap = empty($detailGoodsIds) ? [] : $goodsModel->whereIn('id', $detailGoodsIds)->column('sku', 'id');
foreach ($detailRows as $key => $vo) {
    // 料号查不到时给空串，前端显示 '-'
    $vo['sku'] = $detailSkuMap[intval($vo['goods_id'] ?? 0)] ?? '';
    $detailRows[$key] = $vo;

    if ($vo['refunded_price'] > 0) {
        $refundMap['goods'][] = $vo;
        $refundMap['price'] = $refundAmount += $vo['refunded_price'];
        $refundMap['num'] += $vo['refunded_num'];
    }
}
// 回写到 info 里，前端从 detail.info.detail 取明细
$info['detail'] = $detailRows;

        $orderExpressModel = new OrderExpress();
        $expressInfo = $orderExpressModel->findOne([
            'order_id' => $orderId,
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

        // 每页导出条数；前端拿到 code=-100 后按 total_page 循环拉取
        $excelLineSize = 5000;
        if (intval($param['step'] ?? 0) == 1) {
            $totalNum = $orderModel->where($where)->count('id');
            // 数据量超过单页时告诉前端总页数，让它循环拉，避免只导出第一页被静默截断
            if ($totalNum > $excelLineSize) {
                return dataReturn(-100, 'success', [
                    'total' => $totalNum,
                    'total_page' => intval(ceil($totalNum / $excelLineSize))
                ]);
            }
        }

        // 未传页码时默认第一页（空串/undefined 会让 offset 算出负数）
        $excelPage = intval($param['excel_page'] ?? 1) ?: 1;
        $orderData = $this->getExportData($orderModel, $where, $payStatus, $orderStatus, $excelPage);
        return dataReturn(0, 'success', $orderData);
    }

    /**
     * 删除订单（软删除 is_del=2）
     * 已发货、待收货、部分发货以及有进行中退款申请的订单不允许删除，
     * 原实现任何状态都能删，发货中的单被删掉后对账找不到。
     * @param mixed $id   单个订单 id
     * @param mixed $ids  批量 id（逗号串或数组）
     * @return array
     */
    public function delOrder($id = 0, $ids = []): array
    {
        // 合并单个 / 批量入参
        $list = [];
        if (is_string($ids)) {
            $list = explode(',', $ids);
        } elseif (is_array($ids)) {
            $list = $ids;
        }
        if (!empty($id)) {
            $list[] = $id;
        }
        $list = array_values(array_unique(array_filter(array_map('intval', $list))));
        if (empty($list)) {
            return dataReturn(-1, '请选择要删除的订单');
        }

        // 只处理列表里可见的订单（主单、未删除）
        $orderRows = Db::name('order')->whereIn('id', $list)
            ->where('is_del', '!=', 2)
            ->field('id,order_no,status')->select()->toArray();
        if (empty($orderRows)) {
            return dataReturn(-1, '订单不存在或已删除');
        }

        // 有进行中退款申请（status=1 待审批）的订单一并拦截
        $refundIds = Db::name('order_refund')->whereIn('order_id', array_column($orderRows, 'id'))
            ->where('status', 1)->column('order_id');
        $refundIds = array_map('intval', $refundIds);

        // 状态文案用于提示
        $statusText = config('order.order_status');

        // 可删 / 被拦截
        $allowIds = [];
        $blocked = [];
        foreach ($orderRows as $row) {
            $status = intval($row['status']);
            if (in_array($status, [3, 4, 5])) {
                $blocked[] = $row['order_no'] . '（' . ($statusText[$status] ?? $status) . '）';
                continue;
            }
            if (in_array(intval($row['id']), $refundIds)) {
                $blocked[] = $row['order_no'] . '（退款处理中）';
                continue;
            }
            $allowIds[] = intval($row['id']);
        }

        if (!empty($allowIds)) {
            Db::name('order')->whereIn('id', $allowIds)->update(['is_del' => 2, 'update_time' => now()]);
        }

        // 部分成功：返回被拦截原因，前端逐条提示
        if (empty($allowIds)) {
            return dataReturn(-1, '以下订单不能删除：' . implode('、', array_slice($blocked, 0, 5))
                . (count($blocked) > 5 ? ' 等 ' . count($blocked) . ' 单' : ''));
        }

        $msg = '已删除 ' . count($allowIds) . ' 单';
        if (!empty($blocked)) {
            $msg .= '，' . count($blocked) . ' 单因已发货或退款中已跳过';
        }

        return dataReturn(0, $msg, ['deleted' => $allowIds, 'blocked' => $blocked]);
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
        $payWay = config('order.pay_way');
        // 对账要用的列补齐：含税/不含税、优惠、退款、商户、来源、快递，原表只有 13 列对不上财务账
        $orderData[] = [
            '订单号', '商户ID', '用户ID', '收货人姓名', '收货人电话', '收货地址', '商品信息',
            '订单金额', '优惠合计', '邮费', '实际支付', '已退款', '支付方式', '支付状态', '支付时间',
            '订单状态', '快递公司', '快递单号', '下单时间', '来源', '用户备注'
        ];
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

            // 地址可能缺失（虚拟订单/拆单），逐级兜底避免 undefined index
            $addr = $vo['address'] ?? [];
            // 优惠合计 = 会员 + 店铺券 + 平台券 + 积分抵扣
            $discount = round(floatval($vo['vip_discount']) + floatval($vo['coupon_amount'])
                + floatval($vo['platform_coupon_amount']) + floatval($vo['integral_discount']), 2);

            $orderData[] = [
                $vo['order_no'],
                $vo['seller_id'],
                $vo['user_id'],
                $addr['user_name'] ?? '',
                $addr['phone'] ?? '',
                ($addr['province'] ?? '') . ($addr['city'] ?? '') . ($addr['county'] ?? '') . ($addr['detail'] ?? ''),
                $nameStr,
                $vo['order_price'],
                $discount,
                $vo['pay_postage'],
                $vo['pay_price'],
                $vo['refunded_price'],
                $payWay[$vo['pay_way']] ?? $vo['pay_way'],
                $payStatus[$vo['pay_status']] ?? $vo['pay_status'],
                $vo['pay_time'],
                $orderStatus[$vo['status']] ?? $vo['status'],
                $vo['delivery_name'],
                $vo['delivery_no'],
                $vo['create_time'],
                $vo['source'],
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

            ['id', '=', $orderId]
        ])['data'];

        // 只有「待收货 / 部分发货」才能手动完成；原实现不校验状态，
        // 待支付、已取消的单也能被标成交易完成，会污染成交统计
        if (empty($orderInfo)) {
            return dataReturn(-1, '订单不存在');
        }
        if (!in_array(intval($orderInfo['status']), [4, 5])) {
            return dataReturn(-1, '当前状态（' . (config('order.order_status')[$orderInfo['status']] ?? $orderInfo['status']) . '）不能标记为完成');
        }

        $res = $this->orderModel->updateByWhere([
            'status' => 6,
            'received_time' => now(),
            'update_time' => now()
        ], [
            'id' => $orderId,

        ]);

        if ($res['code'] != 0) {
            return $res;
        }

        // 记录日志
        $orderStatusModel = new OrderStatusChange();
        // 操作人取 JWT 身份（后台无 PHP 会话，原来读 session 恒为空）
        $operator = admin_operator();

        $orderStatusModel->insertOne([
            'order_id' => $orderId,
            
            'original_status' => $orderInfo['status'],
            'new_status' => 6,
            'msg' => '订单完成',
            'operator_id' => $operator['id'],
            'operator_name' => $operator['name'],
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
        $where[] = ['pid', '>=', 0];
          $where[] = ['is_del', '!=', 2];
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

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }

        // 订单来源（PC / 移动端 h5），对账时按渠道分开看
        if (!empty($param['source'])) {
            $where[] = ['source', '=', $param['source']];
        }

        // 只看有进行中退款申请（status=1 待审批）的订单，售后人员专用筛选
        if (!empty($param['refunding'])) {
            // 子查询必须用闭包传入，直接传 Query 对象会报「could not be converted to string」
            $where[] = ['id', 'in', function ($query) {
                $query->name('order_refund')->where('status', 1)->field('order_id');
            }];
        }

        // 关键词：一次兼容订单号前缀 / 收货人姓名 / 收货手机号，客服只记得住其中一个
        // 地址存在 sp_order.address 这个 JSON 列里（sp_order_address 表已废弃），
        // 用 MySQL 的 JSON 取值做 LIKE 匹配，与列表里「收货人 / 手机」的显示口径一致
        if (!empty($param['keyword'])) {
            $kw = trim($param['keyword']);
            // 转义 LIKE 通配符，避免用户输入 % 或 _ 变成「匹配全部」
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kw) . '%';
            // 订单号用前缀匹配（走 idx_order_no），姓名/手机用包含匹配
            $prefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kw) . '%';
            // 绑定参数而非字符串拼接，防止 SQL 注入
            $sql = "(`order_no` LIKE :kw_no OR JSON_UNQUOTE(JSON_EXTRACT(`address`, '$.user_name')) LIKE :kw_name"
                . " OR JSON_UNQUOTE(JSON_EXTRACT(`address`, '$.phone')) LIKE :kw_phone)";
            // ⚠ TP8 的数组 where 不认识 exp/raw 形式（直接塞 Raw 会被整条丢弃，
            // ['id','exp',...] 会抛 where express error）。闭包是数组写法原生支持的，
            // 用闭包 + whereRaw 承载这一条，调用方 where($where) 时会被正确展开。
            $where[] = function ($query) use ($sql, $prefix, $like) {
                $query->whereRaw($sql, ['kw_no' => $prefix, 'kw_name' => $like, 'kw_phone' => $like]);
            };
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
        $this->orderModel->where('id', $param['order_id']) ->update([
                'delivery_name' => $param['delivery_name'],
                'delivery_code' => $param['delivery_code'],
                'delivery_no' => $param['delivery_no'],
                'status' => 4,
                'delivery_time' => now()
            ]);

        // 记录订单状态
        $orderStatusModel = new OrderStatusChange();
        // 操作人取 JWT 身份，发货记录要能追到人
        $operator = admin_operator();

        $orderStatusModel->insert([
            'order_id' => $param['order_id'],

            'original_status' => 3,
            'new_status' => 4,
            'msg' => '该订单已经发货',
            'operator_id' => $operator['id'],
            'operator_name' => $operator['name'],
            'create_time' => now()
        ]);

        if ($param['type'] == 1) {
            // 记录物流表
            $orderExpressModel = new OrderExpress();
            $orderExpressModel->insert([
                'order_id' => $param['order_id'],

                'type' => 1,
                'end_flag' => 2,
                'create_time' => now()
            ]);
        }

        return dataReturn(0);
    }

    /**
     * 拆单发货（明细为 sp_order.details JSON，按条目拆分到两个新订单）
     * @param array $param
     * @param Order $orderInfo
     * @return array
     */
    protected function splitOrder(array $param, Order $orderInfo) : array
    {
        $items = $this->getOrderItems($param['order_id']);

        // 发全部
        if (count($items) == count($param['order_detail_ids'])) {
            return $this->expressAll($param);
        }

        // 开始拆单
        $sendId2Num = [];
        foreach ($param['order_detail_ids'] as $vo) {
            $sendId2Num[$vo['id']] = $vo['num'];
        }

        $sendDetail = [];
        $notSendDetail = [];
        $totalSendAmount = 0;
        foreach ($items as $vo) {
            if (isset($sendId2Num[$vo['id']])) {
                $sendDetail[] = $vo->toArray();
                $totalSendAmount += round($vo['price'] * $vo['cart_num'], 2);
            } else {
                $notSendDetail[] = $vo->toArray();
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

        $rawAddress = $orderInfo->getData('address');

        // 写发货订单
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
        $sendOrder['details'] = json_encode($sendDetail, JSON_UNESCAPED_UNICODE);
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
        $notSendOrder['details'] = json_encode($notSendDetail, JSON_UNESCAPED_UNICODE);
        $notSendOrder['address'] = $rawAddress;

        $notSendOrderId = $this->orderModel->insertGetId($notSendOrder);

        // 记录订单状态
        $orderStatusModel = new OrderStatusChange();
        // 操作人取 JWT 身份，拆单记录同样要能追到人
        $operator = admin_operator();

        $orderStatusModel->insert([
            'order_id' => $notSendOrderId,
            'seller_id' => $orderInfo->seller_id,
            'original_status' => $orderInfo->status,
            'new_status' => $orderInfo->status,
            'msg' => '该订单待发货',
            'operator_id' => $operator['id'],
            'operator_name' => $operator['name'],
            'create_time' => now()
        ]);

        // 旧订单关闭
        $this->orderModel->where('id', $orderInfo->id)->where('seller_id', $orderInfo->seller_id)->update([
            'pid' => -1,
            'is_del' => 2,
            'update_time' => now()
        ]);

        return dataReturn(0);
    }
}