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

use addons\integral\service\IntegralSignService;
use app\api\controller\Base;

class Sign extends Base
{
    /**
     * 签到数据
     */
    public function index()
    {
        $integralSignService = new IntegralSignService();
        return json($integralSignService->getSignInfo());
    }

    /**
     * 处理签到
     */
    public function sign()
    {
        $integralSignService = new IntegralSignService();
        return json($integralSignService->sign());
    }
}