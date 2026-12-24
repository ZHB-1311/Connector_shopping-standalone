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

use addons\integral\service\IntegralGoodsService;
use addons\integral\service\IntegralService;
use app\BaseController;

class Index extends BaseController
{
    /**
     * 获取积分商城首页
     */
    public function index()
    {
        $integralService = new IntegralService();
        return json($integralService->getHomeData(input('param.')));
    }

    /**
     * 积分明细
     */
    public function detail()
    {
        $integralService = new IntegralService();
        return json($integralService->getIntegralDetail(input('param.')));
    }

    /**
     * 积分上商品详情
     */
    public function goods()
    {
        $integralGoodsService = new IntegralGoodsService();
        return json($integralGoodsService->getGoodsDetail(input('param.id')));
    }
}