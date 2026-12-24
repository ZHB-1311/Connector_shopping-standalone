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

use addons\coupon\service\CouponService;
use app\PluginBaseController;

class Index extends PluginBaseController
{
    /**
     * 优惠券列表
     */
    public function index()
    {
        $couponService = new CouponService();
        return json($couponService->getList(input('param.')));
    }

    /**
     * 查看优惠券详情
     */
    public function detail()
    {
        $couponService = new CouponService();
        return json($couponService->getDetail(input('param.id')));
    }

    /**
     * 作废优惠券
     */
    public function close()
    {
        $couponService = new CouponService();
        return json($couponService->closeCoupon(input('param.id')));
    }

    /**
     * 领取记录
     */
    public function log()
    {
        $couponService = new CouponService();
        return json($couponService->getCouponLog(input('param.')));
    }
}