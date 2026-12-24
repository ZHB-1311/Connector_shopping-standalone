<?php
// +----------------------------------------------------------------------
// | 首页 / 协议 / 商户入驻类目
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\index\service\HomeService;

class Home extends WebBase
{
    public function index(HomeService $homeService)
    {
        return json($homeService->getHomeData());
    }

    public function agreement(HomeService $homeService)
    {
        return json($homeService->getAgreement($this->param('type', 1)));
    }

    public function sellerCate(HomeService $homeService)
    {
        return json($homeService->getSellerCate());
    }

    public function sellerType(HomeService $homeService)
    {
        return json($homeService->getSellerType());
    }

    public function partner(HomeService $homeService)
    {
        return json($homeService->partner($this->param('type', 1)));
    }
}
