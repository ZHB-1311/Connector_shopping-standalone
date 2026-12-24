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
namespace addons\wechat\controller\admin;

use addons\wechat\service\RelyService;
use app\PluginBaseController;

class Reply extends PluginBaseController
{
    /**
     * 自动回复
     */
    public function index()
    {
        if (request()->isPost()) {

            $relayService = new RelyService();
            return json($relayService->saveReply(input('post.')));
        }
    }

    /**
     * 关键词
     */
    public function keyword()
    {
        if (request()->isGet()) {

            $relayService = new RelyService();
            return json($relayService->getReplyList(input('param.')));
        }
    }

    /**
     * 新增关键词
     */
    public function add()
    {
        if (request()->isPost()) {

            $relayService = new RelyService();
            return json($relayService->addReply(input('post.')));
        }
    }

    /**
     * 编辑关键词
     */
    public function edit()
    {
        $relayService = new RelyService();
        if (request()->isPost()) {

            return json($relayService->editReply(input('post.')));
        }

        if (request()->isGet()) {

            return json($relayService->getReplyInfo(input('param.id')));
        }
    }

    /**
     * 删除关键词
     */
    public function del()
    {
        $relayService = new RelyService();
        return json($relayService->delReply(input('param.id')));
    }

    /**
     * 根据类型获取信息
     */
    public function getInfoByType()
    {
        $relayService = new RelyService();
        return json($relayService->getInfoByType(input('param.type')));
    }
}