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

use app\admin\service\SellerMenuService;

class SellerMenu extends Base
{
    /**
     * 菜单列表
     */
    public function index(SellerMenuService $menuService)
    {
        return json($menuService->getMenuTree());
    }

    /**
     * 新增菜单
     */
    public function add(SellerMenuService $menuService)
    {
        return json($menuService->addMenu(input('post.')));
    }

    /**
     * 编辑菜单
     */
    public function edit(SellerMenuService $menuService)
    {
        return json($menuService->editMenu(input('post.')));
    }

    /**
     * 删除菜单
     */
    public function del(SellerMenuService $menuService)
    {
        return json($menuService->delMenu(input('param.id')));
    }
}