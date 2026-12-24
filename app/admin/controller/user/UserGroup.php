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
namespace app\admin\controller\user;

use app\admin\service\UserGroupService;
use app\common\model\user\UserGroup as UserGroupModel;

class UserGroup extends Base
{
    /**
     * 获取列表
     */
    public function index(UserGroupService $userGroupService)
    {
        return json($userGroupService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(UserGroupService $userGroupService)
    {
        if (request()->isPost()) {

            return json($userGroupService->addUserGroup(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(UserGroupService $userGroupService)
    {
        if (request()->isPost()) {

            return json($userGroupService->editUserGroup(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(UserGroupModel $userGroupModel)
    {
        return json($userGroupModel->delById(input('param.id')));
    }
}
