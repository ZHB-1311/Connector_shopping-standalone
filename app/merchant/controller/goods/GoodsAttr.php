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

use app\merchant\service\GoodsAttrService;

class GoodsAttr extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsAttrService $goodsAttrService)
    {
        return json($goodsAttrService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(GoodsAttrService $goodsAttrService)
    {
        if (request()->isPost()) {

            return json($goodsAttrService->addGoodsAttr(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(GoodsAttrService $goodsAttrService)
    {
        if (request()->isPost()) {

            return json($goodsAttrService->editGoodsAttr(input('post.')));
        }

        return json($goodsAttrService->getEditInfo(input('param.id')));
    }

    /**
     * 删除
     */
    public function del(GoodsAttrService $goodsAttrService)
    {
        return json($goodsAttrService->delAttr(input('param.id')));
    }
}
