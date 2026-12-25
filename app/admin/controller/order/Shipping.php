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
namespace app\admin\controller\order;

use app\admin\service\ShippingService;

class Shipping extends Base
{
    /**
     * index：获取配送区价格列表与可选地区
     */
    public function index(ShippingService $shippingService)
    {
        return json($shippingService->getList(input('param.')));
    }

    /**
     * info：获取单条配送区价格
     */
    public function info(ShippingService $shippingService)
    {
        return json($shippingService->getShippingInfo(intval(input('param.id'))));
    }

    /**
     * save：批量保存各配送区价格
     */
    public function save(ShippingService $shippingService)
    {
        if (request()->isPost()) {
            return json($shippingService->savePrices(input('post.')));
        }
    }

    /**
     * edit：编辑单条配送区的地区与价格
     */
    public function edit(ShippingService $shippingService)
    {
        if (request()->isPost()) {
            return json($shippingService->updateRow(input('post.')));
        }
    }

    /**
     * del：删除单条配送区
     */
    public function del(ShippingService $shippingService)
    {
        if (request()->isPost()) {
            return json($shippingService->deleteRow(intval(input('post.id'))));
        }
    }
}
