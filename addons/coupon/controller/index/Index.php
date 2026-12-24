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

namespace addons\coupon\controller\index;

use addons\coupon\service\CouponReceiveService;
use addons\coupon\service\CouponService;
use app\BaseController;

class Index extends BaseController
{
    /**
     * 获取可用的优惠券
     */
    public function getMyValid()
    {
        $couponReceiveService = new CouponReceiveService();
        return json($couponReceiveService->getMyCoupon(input('post.'), 2));
    }

    /**
     * 领取优惠券
     */
    public function receive()
    {
        $couponReceiveService = new CouponReceiveService();
        return json($couponReceiveService->userReceive(input('post.'), 2));
    }

    /**
     * 获取我的优惠券
     */
    public function myCoupon()
    {
        $couponService = new CouponService();
        return json($couponService->getMyCouponList(input('param.'), 2));
    }

    /**
     * 获取可领取的优惠券
     */
    public function getCouponList()
    {
        $couponService = new CouponService();
        return json($couponService->getCanReceiveList(input('param.'), 2));
    }
}