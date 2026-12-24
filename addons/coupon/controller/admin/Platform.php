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

namespace addons\coupon\controller\admin;

use addons\coupon\service\CouponPlatformService;
use app\PluginBaseController;

class Platform extends PluginBaseController
{
    /**
     * 平台优惠券列表
     */
    public function index()
    {
        $platformService = new CouponPlatformService();
        return json($platformService->getCouponList(input('param.')));
    }

    /**
     * 添加平台优惠券
     */
    public function add()
    {
        $platformService = new CouponPlatformService();

        if (request()->isPost()) {
            return json($platformService->addCoupon(input('post.')));
        }

        return json($platformService->getSellerType());
    }

    /**
     * 作废平台优惠券
     */
    public function close()
    {
        $platformService = new CouponPlatformService();
        return json($platformService->closeCoupon(input('param.id')));
    }

     /**
     * 平台券详情
     */
    public function detail()
    {
        $platformService = new CouponPlatformService();
        return json($platformService->detail(input('param.id')));
    }

    /**
     * 删除平台优惠券（仅已作废券可删，级联清理关联表）
     */
    public function delete()
    {
        $platformService = new CouponPlatformService();
        return json($platformService->deleteCoupon(input('param.id')));
    }

    /**
     * 编辑平台券
     */
    public function edit()
    {
        $platformService = new CouponPlatformService();
        return json($platformService->editCoupon(input('post.')));
    }
}