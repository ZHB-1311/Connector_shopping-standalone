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

use app\admin\controller\Base;
namespace app\admin\controller\order;

use app\admin\service\OrderService;
use app\common\model\order\OrderStatusChange;
use app\common\model\system\SetExpress;
use think\facade\Db;

class Order extends Base
{
    /**
     * 订单列表
     */
    public function index(OrderService $orderService)
    {
        return json($orderService->getList(input('param.')));
    }
    /**
     * 发货
     */
    public function express(OrderService $orderService)
    {
        if (request()->isPost()) {

            return json($orderService->doExpress(input('post.')));
        }

        return json($orderService->getExpressInfo(input('param.id')));
    }

    /**
     * 展示物流信息
     */
    public function showExpress(OrderService $orderService)
    {
        if (request()->isPost()) {

            return json($orderService->showExpress(input('post.')));
        }

        return json($orderService->getShowExpressInfo(input('param.id')));
    }

    /**
     * 订单详情
     */
    public function detail(OrderService $orderService)
    {
        return json($orderService->showDetail(input('param.id')));
    }

    /**
     * 支付日志
     */
    public function log(OrderStatusChange $orderStatusModel)
    {
        return json($orderStatusModel->getAllList([
            'order_id' => input('param.id')
        ]));
    }

    /**
     * 删除订单
     */
    public function del(OrderService $orderService)
    {
        // 支持单个 id 与批量 ids（逗号串/数组），状态校验统一放在 service
        return json($orderService->delOrder(input('param.id'), input('param.ids')));
    }


    /**
     * 统计订单
     */
    public function census()
    {
        $orderParam = array_fill(0, 6, 0);

        $list = Db::name('order')->fieldRaw('type,count(*) as `total`')->where('pid', '=', 0)->where('status', 3)
            ->where('is_del', 1)->group('type')->select();

        if (!empty($list)) {
            foreach ($list as $vo) {
                $orderParam[$vo['type']] = $vo['total'];
            }
        }

        $orderParam[0] = Db::name('order')->where('pid', '=', 0)->where('status', 3)->where('is_del', 1)->count();
        $orderParam[5] = Db::name('order')->where('is_del', 2)->count();
        return jsonReturn(0, 'success', $orderParam);
    }

    /**
     * 订单概览统计（KPI 卡 + 状态页签徽标）
     */
    public function summary(OrderService $orderService)
    {
        return json($orderService->getSummary(input('param.')));
    }

    /**
     * 批量发货
     */
    public function batchExpress(OrderService $orderService)
    {
        return json($orderService->batchExpress(input('post.')));
    }

    /**
     * 导出订单
     */
    public function export(OrderService $orderService)
    {
        return json($orderService->dealExport(input('param.')));
    }
    /**
     * 完成订单
     */
    public function complete(OrderService $orderService)
    {
        return json($orderService->completeOrder(input('param.id')));
    }
}