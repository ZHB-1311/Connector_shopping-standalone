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
namespace app\merchant\controller\common;

use app\merchant\service\AdminService;

class Admin extends Base
{
    /**
     * 管理员列表
     */
    public function index(AdminService $adminService)
    {
        return json($adminService->getList(input('param.')));
    }

    /**
     * 添加管理员
     */
    public function add(AdminService $adminService)
    {
        if (request()->isPost()) {

            return json($adminService->addAdmin(input('post.')));
        }

        return json($adminService->getAdminInfo());
    }

    /**
     * 编辑管理员
     */
    public function edit(AdminService $adminService)
    {
        if (request()->isPost()) {

            return json($adminService->editAdmin(input('post.')));
        }

        return json($adminService->getAdminInfo());
    }

    /**
     * 删除管理员
     */
    public function del(AdminService $adminService)
    {
        return json($adminService->delAdmin(input('param.id')));
    }
}