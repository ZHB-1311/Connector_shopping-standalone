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
namespace app\merchant\controller\user;

use app\merchant\service\UserService;

class User extends Base
{
    /**
     * 商家用户列表
     */
    public function index(UserService $service)
    {
        return json($service->getUserList(input('param.')));
    }

    /**
     * 发放优惠券
     */
    public function sendCoupon(UserService $service)
    {
        return json($service->sendCoupon(input('post.')));
    }

    /**
     * 用户详情
     */
    public function detail(UserService $service)
    {
        return json($service->getUserDetail(input('param.')));
    }
}