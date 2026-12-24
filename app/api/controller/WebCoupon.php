<?php
// +----------------------------------------------------------------------
// | 优惠券（领券中心）
// +----------------------------------------------------------------------
namespace app\api\controller;

use addons\coupon\service\CouponService;

class WebCoupon extends WebBase
{
    public function index(CouponService $service)
    {
        return json($service->getCanReceiveList(input('param.'), 2));
    }

    public function my(CouponService $service)
    {
        $this->needLogin();
        $param = input('param.');
        $param['status'] = $param['status'] ?? 1;
        $param['limit'] = $param['limit'] ?? 50;
        return json($service->getMyCouponList($param, 1));
    }
}
