<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------
use app\index\controller\Base;
namespace app\index\controller\user;

use addons\coupon\service\CouponService;
use think\facade\View;

class Coupon extends Base
{
    /**
     * 领券中心
     */
    public function index(CouponService $service)
    {
        $res = $service->getCanReceiveList(input('param.'), 2);

        View::assign([
            'coupon_type' => input('param.coupon_type') ?? 0,
            'coupon_list' => $res['data'],
        ]);

        return View::fetch();
    }
}