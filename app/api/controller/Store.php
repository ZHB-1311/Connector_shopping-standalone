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

use app\common\service\StoreService;

class Store extends Base
{
    /**
     * 店铺首页
     */
    public function index(StoreService $service)
    {
        return json($service->getHomeData(input('param.id')));
    }

    /**
     * 关注
     */
    public function follow(StoreService $service)
    {
        return json($service->follow(input('param.')));
    }

    /**
     * 商品列表
     */
    public function goodsList(StoreService $service)
    {
        return json($service->getGoodsList(input('param.')));
    }

    /**
     * 获取商户待领取优惠券
     */
    public function couponList(StoreService $service)
    {
        return json($service->getCouponList(input('param.')));
    }

    /**
     * 获取分类列表
     */
    public function cateList(StoreService $service)
    {
        return json($service->getCateList(input('param.')));
    }

    /**
     * 搜搜
     */
    public function search(StoreService $service)
    {
        return json($service->search(input('post.')));
    }

    /**
     * 信息
     */
    public function info(StoreService $service)
    {
        return json($service->getInfo(input('param.')));
    }
}
