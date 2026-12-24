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
namespace app\index\controller\order;

use app\common\service\OrderService;
use think\facade\View;

class Order extends Base
{
    public function initialize()
    {
        parent::initialize();
        pcLoginCheck();
    }

    /**
     * 订单
     * @return string
     */
    public function index(OrderService $orderService)
    {
        $post = input('post.');

        $orderData = json_decode($post['order_data'], true);

       if( isset($orderData[0]['typey']) &&   $orderData[0]['typey']== 'supplyType'){

           $res = $orderService->prepareOrderParamSupply($post, 2);

       }else{
           $res = $orderService->prepareOrderParam($post, 2);
       }


        if ($res['code'] != 0) {
            return build404($res);
        }
        View::assign('type',8);
        View::assign($res['data']);

        return View::fetch();
    }

    /**
     * 试算
     */
    public function trial(OrderService $orderService)
    {
        return json($orderService->doTrial(json_decode(input('post.order_data'), true), session('home_user_id')));
    }

    /**
     * 试算
     */
    public function trialType(OrderService $orderService)
    {
        return json($orderService->doTrialType(json_decode(input('post.order_data'), true), session('home_user_id')));
    }

    /**
     * 创建订单
     */
    public function createOrder(OrderService $orderService)
    {
        $param = input('post.order_data');

        $param = json_decode($param, true);
        $param['platform'] = ''; // PC端不设置平台

       if(isset($param['typey']) && $param['typey']== 'supplyType'){

           return json($orderService->createOrderType($param, session('home_user_id')));
       }else{

           return json($orderService->createOrder($param, session('home_user_id')));
       }

    }

    /**
     * 检测订单的状态
     */
    public function checkOrderStatus(OrderService $orderService)
    {
        return json($orderService->getOrderStatus(input('param.order')));
    }
}