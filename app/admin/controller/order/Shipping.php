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
use app\common\model\system\ShippingTemplates;

class Shipping extends Base
{
    /**
     * 获取列表
     */
    public function index(ShippingService $shippingService)
    {
        return json($shippingService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(ShippingService $shippingService)
    {
        if (request()->isPost()) {

            return json($shippingService->addShipping(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(ShippingService $shippingService)
    {
        if (request()->isPost()) {

            return json($shippingService->editShipping(input('post.')));
        }

        return json($shippingService->getShippingInfo(input('param.id')));
    }

    /**
     * 删除
     */
    public function del(ShippingTemplates $shippingTemplatesModel)
    {
        $info = $shippingTemplatesModel->updateById([
            'is_del' => 2
        ], input('param.id'));
        $info['msg'] = '删除成功';
        return json($info);
    }
}
