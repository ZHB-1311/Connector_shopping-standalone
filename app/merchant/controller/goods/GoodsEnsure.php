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
use app\merchant\controller\Base;
namespace app\merchant\controller\goods;

use app\merchant\service\GoodsEnsureService;

class GoodsEnsure extends Base
{
    /**
     * 服务保障列表
     */
    public function index(GoodsEnsureService $service)
    {
        return json($service->getEnsureList(input('param.')));
    }

    /**
     * 添加服务保障
     */
    public function add(GoodsEnsureService $service)
    {
        return json($service->addEnsure(input('post.')));
    }

    /**
     * 编辑服务保障
     */
    public function edit(GoodsEnsureService $service)
    {
        return json($service->editEnsure(input('post.')));
    }

    /**
     * 删除服务保障
     */
    public function del(GoodsEnsureService $service)
    {
        return json($service->delEnsure(input('param.id')));
    }
}