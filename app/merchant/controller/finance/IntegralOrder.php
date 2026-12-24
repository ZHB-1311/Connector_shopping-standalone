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
use app\merchant\controller\Base;
namespace app\merchant\controller\finance;

use app\merchant\service\IntegralOrderService;
use app\common\model\system\SetExpress;

class IntegralOrder extends Base
{
    /**
     * 订单列表
     */
    public function index(IntegralOrderService $adminOrderService)
    {
        return json($adminOrderService->getOrderList(input('param.')));
    }

    /**
     * 订单发货
     */
    public function express(IntegralOrderService $adminOrderService)
    {
        if (request()->isPost()) {
            return json($adminOrderService->doExpress(input('post.')));
        }

        if (request()->isGet()) {
            $setExpressModel = new SetExpress();
            $expressList = $setExpressModel->getAllList([
                'status' => 1
            ], 'name,code', 'id asc')['data'];

            return jsonReturn(0, 'success', $expressList);
        }
    }

    /**
     * 完成订单
     */
    public function complete(IntegralOrderService $adminOrderService)
    {
        return json($adminOrderService->completeOrder(input('param.id')));
    }

    /**
     * 订单详情
     */
    public function detail(IntegralOrderService $adminOrderService)
    {
        return json($adminOrderService->getOrderDetail(input('param.')));
    }
}