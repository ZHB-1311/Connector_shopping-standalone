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
namespace addons\vip\controller\admin;

use addons\vip\service\VipOrderService;
use app\PluginBaseController;

class Order extends PluginBaseController
{
    public function index()
    {
        if (request()->isGet()) {

            $vipOrderService = new VipOrderService();
            return json($vipOrderService->getOrderList(input('param.')));
        }
    }
}