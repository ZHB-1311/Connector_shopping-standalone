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

use addons\vip\service\VipPriceService;
use app\PluginBaseController;

class Price extends PluginBaseController
{
    /**
     * 获取svip价格设置
     */
    public function getPrice()
    {
        $vipPriceService = new VipPriceService();
        return json($vipPriceService->getPrice(input('param.')));
    }

    /**
     * 设置svip价格
     */
    public function setPrice()
    {
        $vipPriceService = new VipPriceService();
        return json($vipPriceService->setPrice(input('post.')));
    }
}