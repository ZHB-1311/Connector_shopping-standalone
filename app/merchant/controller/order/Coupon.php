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
use app\merchant\controller\Base;
namespace app\merchant\controller\order;

use app\merchant\service\CouponService;

class Coupon extends Base
{
    /**
     * 优惠券列表
     */
    public function index(CouponService $couponService)
    {
        return json($couponService->getList(input('param.')));
    }

    /**
     * 添加优惠券
     */
    public function add(CouponService $couponService)
    {
        if (request()->isPost()) {
            return json($couponService->addCoupon(input('post.')));
        }

        return json($couponService->getCouponGoodsList(input('param.id')));
    }

    /**
     * 作废优惠券
     */
    public function close(CouponService $couponService)
    {
        return json($couponService->close(input('param.id')));
    }

    /**
     * 领取记录
     */
    public function log(CouponService $couponService)
    {
        return json($couponService->getReceiveLog(input('param.')));
    }

    /**
     * 所有优惠券的领取记录
     */
    public function receiveLog(CouponService $couponService)
    {
        return json($couponService->getReceiveLogList(input('param.')));
    }
}