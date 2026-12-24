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
namespace addons\vip\controller\api;

use addons\vip\service\VipOrderService;
use app\api\controller\Base;

class Index extends Base
{
    /**
     * 重写父类 initialize:放行游客访问会员接口(PC 会员页价格需未登录可见);
     * 只做跨域与用户识别,不强制登录;下单/查单等动作内部再各自校验登录态
     */
    public function initialize()
    {
        crossDomain();

        $this->user = getJWT(getHeaderToken());
        // JWT → session 桥接,保持与父类一致的登录态识别
        if (!empty($this->user['id'])) {
            session('home_user_id', intval($this->user['id']));
        }
    }

    /**
     * 会员基础信息
     */
    public function index()
    {
        $vipOrderService = new VipOrderService();
        return json($vipOrderService->getBaseInfo());
    }

    /**
     * 订单试算
     */
    public function trail()
    {
        $vipOrderService = new VipOrderService();
        return json($vipOrderService->trail(input('param.')));
    }

    /**
     * 创建订单
     */
    public function createOrder()
    {
        $vipOrderService = new VipOrderService();
        return json($vipOrderService->createOrder(input('post.')));
    }

    /**
     * 订单支付状态查询(PC 扫码支付后前端轮询)
     */
    public function checkOrderStatus()
    {
        $vipOrderService = new VipOrderService();
        return json($vipOrderService->checkOrderStatus(input('param.order_no')));
    }

    /**
     * 我的会员开通记录(PC 会员页展示)
     */
    public function orderList()
    {
        $vipOrderService = new VipOrderService();
        return json($vipOrderService->getUserOrderList((int)(getUserInfo()['id'] ?? 0)));
    }
}