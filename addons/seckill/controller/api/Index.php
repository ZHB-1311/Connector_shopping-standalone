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

namespace addons\seckill\controller\api;

use addons\seckill\service\OrderService;
use addons\seckill\service\SeckillApiService;
use app\api\controller\Base;

class Index extends Base
{
    /**
     * 秒杀商品列表
     */
    public function index()
    {
        $seckillService = new SeckillApiService();
        return json($seckillService->getSeckillList(input('param.')));
    }

    /**
     * 秒杀商品详情
     */
    public function detail()
    {
        $seckillService = new SeckillApiService();
        return json($seckillService->seckillDetail(intval(input('param.seckill_id'))));
    }

    /**
     * 秒杀订单商品信息
     */
    public function goodsInfo()
    {
        $orderService = new OrderService();
        return json($orderService->seckillGoodsInfo(input('post.')));
    }

    /**
     * 订单试算
     */
    public function trail()
    {
        $orderService = new OrderService();
        return json($orderService->trail(input('post.')));
    }

    /**
     * 创建订单
     */
    public function createOrder()
    {
        $param = input('post.');
        $param['platform'] = isset(request()->header()['x-csrf-token']) ? request()->header()['x-csrf-token'] : '';

        $orderService = new OrderService();
        return json($orderService->createorder($param));
    }
}