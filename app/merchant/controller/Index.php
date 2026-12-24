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
namespace app\merchant\controller;

use app\merchant\service\HomeService;

class Index extends Base
{
    public function home(HomeService $homeService)
    {
        // 销售数据
        $sellData = $homeService->sellAmountData()['data'];
        // 订单量
        $orderData = $homeService->orderData()['data'];
        // 订单统计图
        $orderChartsData = $homeService->fifteenDayOrderData()['data'];

        return jsonReturn(0, 'success', compact('sellData', 'orderData', 'orderChartsData'));
    }

    public function password(HomeService $homeService)
    {
        return json($homeService->editPassword(input('post.')));
    }

    public function getPort()
    {
        return jsonReturn(0, 'success', config('chat.ws_port'));
    }
}