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

use addons\vip\service\VipCardService;
use app\PluginBaseController;

class Index extends PluginBaseController
{
    /**
     * 会员卡列表
     */
    public function index()
    {
        if (request()->isGet()) {

            $vipCardService = new VipCardService();
            return json($vipCardService->getCardList(input('param.')));
        }
    }

    /**
     * 新增会员卡
     */
    public function add()
    {
        if (request()->isPost()) {
            $vipCardService = new VipCardService();
            return json($vipCardService->addCard(input('post.')));
        }
    }

    /**
     * 编辑会员卡
     */
    public function edit()
    {
        if (request()->isPost()) {
            $vipCardService = new VipCardService();
            return json($vipCardService->editCard(input('post.')));
        }
    }

    /**
     * 删除会员卡
     */
    public function del()
    {
        $vipCardService = new VipCardService();
        return json($vipCardService->delCard(input('param.id')));
    }
}