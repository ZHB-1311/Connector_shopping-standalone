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
namespace app\merchant\controller\user;

use app\merchant\service\MenuService;
use app\merchant\service\RoleService;

class Role extends Base
{
    /**
     * 获取列表
     */
    public function index(RoleService $roleService)
    {
        return json($roleService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(RoleService $roleService, MenuService $menuService)
    {
        if (request()->isPost()) {

            return json($roleService->addRole(input('post.')));
        }

        return jsonReturn(0, 'success', $menuService->getNodeTree());
    }

    /**
     * 编辑
     */
    public function edit(RoleService $roleService, MenuService $menuService)
    {
        if (request()->isPost()) {

            return json($roleService->editRole(input('post.')));
        }

        return jsonReturn(0, 'success', $menuService->getNodeTree());
    }

    /**
     * 删除
     */
    public function del(RoleService $roleService)
    {
        return json($roleService->delRole(input('param.id')));
    }
}
