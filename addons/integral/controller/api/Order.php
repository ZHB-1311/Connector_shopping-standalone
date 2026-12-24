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
namespace addons\integral\controller\api;

use addons\integral\service\IntegralOrderService;
use app\api\controller\Base;

class Order extends Base
{
    /**
     * 获取订单基础信息
     */
    public function info()
    {
        $integralOrderService = new IntegralOrderService();
        return json($integralOrderService->getOrderInfo(input('post.')));
    }

    /**
     * 创建订单
     */
    public function createOrder()
    {
        $integralOrderService = new IntegralOrderService();
        return json($integralOrderService->createOrder(input('post.')));
    }

    /**
     * 获取积分订单记录
     */
    public function log()
    {
        $integralOrderService = new IntegralOrderService();
        return json($integralOrderService->getIntegralLog(input('param.')));
    }

    /**
     * 订单详情
     */
    public function detail()
    {
        $integralOrderService = new IntegralOrderService();
        return json($integralOrderService->orderDetail(input('param.')));
    }

    /**
     * 物流详情
     */
    public function express()
    {
        $integralOrderService = new IntegralOrderService();
        return json($integralOrderService->getExpressInfo(input('param.id')));
    }

    /**
     * 确认收货
     */
    public function received()
    {
        $integralOrderService = new IntegralOrderService();
        return json($integralOrderService->received(input('param.id')));
    }
}