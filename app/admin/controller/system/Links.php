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

use app\admin\service\LinksService;
use app\common\model\system\WebsiteLinks;

class Links extends Base
{
    /**
     * 获取列表
     */
    public function index(LinksService $linksService)
    {
        return json($linksService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(LinksService $linksService)
    {
        if (request()->isPost()) {

            return json($linksService->addLinks(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(LinksService $linksService, WebsiteLinks $websiteLinksModel)
    {
        if (request()->isPost()) {

            return json($linksService->editLinks(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(WebsiteLinks $websiteLinksModel)
    {
        return json($websiteLinksModel->delById(input('param.id')));
    }
}

