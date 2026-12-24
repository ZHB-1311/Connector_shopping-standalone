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
namespace app\admin\controller\goods;

use app\admin\service\GoodsAttrService;
use app\common\service\GoodsAttrTplService;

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

        $info = GoodsAttrTplService::find((int) input('param.id'));

        return jsonReturn(0, 'success', [
            'info' => $info,
            'attr' => $info['value'] ?? []
        ]);
    }

    /**
     * 删除
     */
    public function del()
    {
        return json(GoodsAttrTplService::delete((int) input('param.id')));
    }

    /**
     * 商户商品参数列表
     */
    public function sellerGoodsAttr(GoodsAttrService $goodsAttrService)
    {
        return json($goodsAttrService->getSellerGoodsAttrList(input('param.')));
    }
}
