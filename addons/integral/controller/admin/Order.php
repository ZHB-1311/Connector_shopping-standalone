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
namespace addons\integral\controller\admin;

use addons\integral\service\AdminOrderService;
use app\common\model\system\SetExpress;
use app\PluginBaseController;
use think\response\Json;

class Order extends PluginBaseController
{
    /**
     * 订单列表
     */
    public function index()
    {
        $adminOrderService = new AdminOrderService();
        return json($adminOrderService->getOrderList(input('param.')));
    }

    /**
     * 订单详情
     */
    public function detail()
    {
        $param = input('param.');

        $adminOrderService = new AdminOrderService();
        return json($adminOrderService->getOrderDetail($param));
    }
    /**
     * 订单发货
     */
    public function express()
    {
        $adminOrderService = new AdminOrderService();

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
    public function complete()
    {
        $adminOrderService = new AdminOrderService();
        return json($adminOrderService->completeOrder(input('param.id')));
    }
}