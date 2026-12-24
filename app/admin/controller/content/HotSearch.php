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
namespace app\admin\controller\content;

use app\admin\service\HotSearchService;

class HotSearch extends Base
{
    /**
     * 热搜列表
     */
    public function index(HotSearchService $service)
    {
        return json($service->getList(input('param.')));
    }

    /**
     * 添加热搜
     */
    public function add(HotSearchService $service)
    {
        return json($service->addHotSearch(input('post.')));
    }

    /**
     * 编辑热搜
     */
    public function edit(HotSearchService $service)
    {
        return json($service->editHotSearch(input('post.')));
    }

    /**
     * 删除热搜
     */
    public function del(HotSearchService $service)
    {
        return json($service->delHotSearch(input('param.id')));
    }
}