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

use addons\wechat\service\ImageTextService;
use app\PluginBaseController;

class ImageText extends PluginBaseController
{
    /**
     * 图文列表
     */
    public function index()
    {
        if (request()->isGet()) {

            $imageTextService = new ImageTextService();
            return json($imageTextService->getImageTextList(input('param.')));
        }
    }

    /**
     * 添加图文信息
     */
    public function add()
    {
        if (request()->isPost()) {
            $imageTextService = new ImageTextService();
            return json($imageTextService->addImageText(input('post.')));
        }
    }

    /**
     * 编辑图文信息
     */
    public function edit()
    {
        $imageTextService = new ImageTextService();

        if (request()->isPost()) {
            return json($imageTextService->editImageText(input('post.')));
        }

        if (request()->isGet()) {
            $id = input('param.id');
            return json($imageTextService->getImageText($id));
        }
    }

    /**
     * 删除图文信息
     */
    public function del()
    {
        $imageTextService = new ImageTextService();
        return json($imageTextService->delImageText(input('param.id')));
    }
}