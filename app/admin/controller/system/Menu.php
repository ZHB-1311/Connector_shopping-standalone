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

use app\admin\service\MenuService;

class Menu extends Base
{
    /**
     * 菜单列表
     */
    // index：菜单列表；管理页 mode=disabled 时只返回禁用项，便于单独查找恢复
    public function index(MenuService $menuService)
    {
        $mode = input('post.mode') === 'disabled' ? 'disabled' : 'normal';
        return json($menuService->getMenuTree($mode));
    }

    /**
     * 新增菜单
     */
    public function add(MenuService $menuService)
    {
        if (request()->isPost()) {

            return json($menuService->addMenu(input('post.')));
        }
    }

    /**
     * 编辑菜单
     */
    public function edit(MenuService $menuService)
    {
        if (request()->isPost()) {

            return json($menuService->editMenu(input('post.')));
        }
    }

    /**
     * 删除菜单
     */
    public function del(MenuService $menuService)
    {
        return json($menuService->delMenu(input('param.id')));
    }
}