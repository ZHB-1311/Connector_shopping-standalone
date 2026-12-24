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
namespace app\api\controller;

use app\common\service\OrderService;

class Order extends Base
{
    /**
     * 准备下单
     */
    public function index(OrderService $orderService)
    {
        $param = input('post.');
        $param['user_id'] = $this->user['id'];
        return json($orderService->prepareOrderParam($param));
    }

    /**
     * 试算
     */
    public function trail(OrderService $orderService)
    {
        return json($orderService->doTrial(input('post.'), $this->user['id']));
    }

    /**
     * 创建订单
     */
    public function createOrder(OrderService $orderService)
    {
        $param = input('post.');
        if (!isset(request()->header()['x-csrf-token'])) {
            return jsonReturn(-13, "请求信息错误");
        }

        $param['platform'] = isset(request()->header()['x-csrf-token']) ? request()->header()['x-csrf-token'] : '';

        return json($orderService->createOrder($param, $this->user['id']));
    }

    /**
     * 获取订单信息
     */
    public function getOrderInfo(OrderService $orderService)
    {
        return json($orderService->getOrderInfoByOrderNo(input('param.')));
    }

    /**
     * 获取支付基础配置
     */
    public function getPayConf(OrderService $orderService)
    {
        return json($orderService->getPayConfig($this->user['id']));
    }
}