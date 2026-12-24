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

use addons\coupon\service\CouponReceiveService;
use app\PluginBaseController;

class ReceiveLog extends PluginBaseController
{
    /**
     * 商家优惠券领取记录
     */
    public function index()
    {
        $couponService = new CouponReceiveService();
        $param = input('param.');
        $param['type'] = 1; // 商家券
        return json($couponService->getCouponReceiveLog($param));
    }

    /**
     * 平台优惠券领取记录
     */
    public function platform()
    {
        $couponService = new CouponReceiveService();
        $param = input('param.');
        $param['type'] = 2; // 平台券
        return json($couponService->getCouponReceiveLog($param));
    }
}