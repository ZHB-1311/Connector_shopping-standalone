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
namespace app\admin\controller\seller;

use app\admin\service\SellerTypeService;

class SellerType extends Base
{
    /**
     * 商户类型列表
     */
    public function index(SellerTypeService $sellerTypeService)
    {
        return json($sellerTypeService->getTypeList(input('param.')));
    }

    /**
     * 添加商户类型
     */
    public function add(SellerTypeService $sellerTypeService)
    {
        return json($sellerTypeService->addType(input('post.')));
    }

    /**
     * 编辑商户类型
     */
    public function edit(SellerTypeService $sellerTypeService)
    {
        return json($sellerTypeService->editType(input('post.')));
    }

    /**
     * 删除商户类型
     */
    public function del(SellerTypeService $sellerTypeService)
    {
        return json($sellerTypeService->delType(input('param.id')));
    }
}