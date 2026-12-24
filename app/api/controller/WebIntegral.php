<?php
// +----------------------------------------------------------------------
// | 积分商城
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\IntegralService;
use app\common\service\IntegralOrderService;

class WebIntegral extends WebBase
{
    public function index(IntegralService $int)
    {
        return json($int->getIntegral(input('param.')));
    }

    // goods：积分商品详情（兑换页读取介绍/限购/库存，仅 is_show=1 可见）
    public function goods(IntegralService $int)
    {
        return json($int->getGoodsDetail(intval(input('param.id'))));
    }

    // myOrders：我的积分兑换订单列表（page/limit/status，status 3待发货 4待收货 6已完成，不传=全部）
    public function myOrders(IntegralOrderService $orderService)
    {
        $this->needLogin();
        return json($orderService->getUserOrderList(input('param.'), $this->uid));
    }

    // orderDetail：积分订单详情（含下单地址快照与快递单号，只能看自己的订单）
    public function orderDetail(IntegralOrderService $orderService)
    {
        $this->needLogin();
        return json($orderService->getOrderDetail(intval(input('param.id')), $this->uid));
    }

    // doReceived：积分订单确认收货（仅待收货 status=4 可操作，完成后 status=6）
    public function doReceived(IntegralOrderService $orderService)
    {
        $this->needLogin();
        return json($orderService->doReceived(intval(input('param.id')), $this->uid, ''));
    }

    public function sign(IntegralService $int)
    {
        $this->needLogin();
        return json($int->sign());
    }

    public function myList(IntegralService $int)
    {
        $this->needLogin();
        $param = input('param.');
        $param['user_id'] = $this->uid;
        return json($int->getIntegralList($param));
    }

    public function exchange(IntegralService $int)
    {
        $this->needLogin();
        $param = input('param.');
        $param['user_id'] = $this->uid;
        return json($int->exchange($param));
    }
}
