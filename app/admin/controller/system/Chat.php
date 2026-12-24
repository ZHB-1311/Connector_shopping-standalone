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
use app\admin\controller\Base;
namespace app\admin\controller\system;

use app\admin\service\ChatService;
use addons\chat\model\ChatCustomer;
use addons\chat\model\ChatNowService;

class Chat extends Base
{
    /**
     * 获取访客列表
     */
    public function getCustomerList(ChatService $service)
    {
        return json($service->getCustomerList(input('param.type')));
    }

    /**
     * 获取聊天记录
     */
    public function getChatLog(ChatService $service)
    {
        return json($service->getChatLog(input('param.')));
    }

    /**
     * 获取访客信息
     */
    public function getCustomerInfo(ChatService $service)
    {

        return json($service->getCustomerInfo(input('param.customer_id')));
    }

    public function del(ChatService $service)
    {
       $customerId  = input('param.customer_id');

        (new ChatNowService()) ->delByWhere(['customer_id'=>$customerId]);
        return json( (new ChatCustomer())
            ->delByWhere(['customer_id'=>$customerId]) );


    }

}