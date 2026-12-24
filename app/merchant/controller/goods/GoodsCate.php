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

use app\merchant\service\GoodsCateService;

class GoodsCate extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsCateService $goodsCateService)
    {
        return json($goodsCateService->getCateList());
    }

    /**
     * 添加
     */
    public function add(GoodsCateService $goodsCateService)
    {
        if (request()->isPost()) {

            return json($goodsCateService->addGoodsCate(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(GoodsCateService $goodsCateService)
    {
        if (request()->isPost()) {

            return json($goodsCateService->editGoodsCate(input('post.')));
        }

        return json($goodsCateService->getEditInfo());
    }

    /**
     * 删除
     */
    public function del(GoodsCateService $goodsCateService)
    {
        return json($goodsCateService->delGoodsCate(input('param.id')));
    }
}
